<?php

namespace App\Services;

use App\Exceptions\MissingAccountException;
use App\Models\ContactLedgerEntry;
use App\Models\Discount;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Quotation;
use App\Models\QuotationLine;
use App\Models\SaleDraft;
use App\Models\SaleDraftLine;
use App\Models\SaleLineSerial;
use App\Models\SaleOrder;
use App\Models\SaleOrderLine;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\SaleReturnLine;
use App\Models\SaleReturnLineSerial;
use App\Models\SaleReturnPayment;
use App\Models\Tax;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SaleService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly SerialStateMachine $serialStateMachine,
        private readonly DocumentSequenceService $sequenceService,
        private readonly AccountingService $accountingService,
    ) {}

    /**
     * احتساب الضريبة والمجاميع للسطر من إعدادات الصنف في الخادم مع التقريب لنصف للأعلى لخانتين
     */
    public function computeLineTaxAndTotals(?Product $product, float $netAfterDiscount, ?float $fallbackTax = null, ?int $lineTaxId = null): array
    {
        $tax = 0.0;
        $taxType = 'exclusive';
        $taxId = $product?->tax_id ?? $lineTaxId;

        if ($product && $product->tax_id) {
            $product->loadMissing('tax');
            $taxRate = (float) ($product->tax?->rate ?? 0);
            $taxType = $product->tax_type ?? 'exclusive';

            if ($taxRate > 0) {
                if ($taxType === 'inclusive') {
                    $tax = round($netAfterDiscount * $taxRate / (100 + $taxRate), 2, PHP_ROUND_HALF_UP);
                } else {
                    $tax = round($netAfterDiscount * $taxRate / 100, 2, PHP_ROUND_HALF_UP);
                }
            }
        } elseif ($lineTaxId) {
            $taxModel = Tax::find($lineTaxId);
            $taxRate = (float) ($taxModel?->rate ?? 0);
            $taxType = $product?->tax_type ?? 'exclusive';

            if ($taxRate > 0) {
                if ($taxType === 'inclusive') {
                    $tax = round($netAfterDiscount * $taxRate / (100 + $taxRate), 2, PHP_ROUND_HALF_UP);
                } else {
                    $tax = round($netAfterDiscount * $taxRate / 100, 2, PHP_ROUND_HALF_UP);
                }
            }
        } elseif ($fallbackTax !== null && $fallbackTax > 0) {
            $tax = round($fallbackTax, 2, PHP_ROUND_HALF_UP);
        }

        if ($taxType === 'inclusive') {
            $lineTotal = round($netAfterDiscount, 2, PHP_ROUND_HALF_UP);
            $subtotal  = round($netAfterDiscount - $tax, 2, PHP_ROUND_HALF_UP);
        } else {
            $subtotal  = round($netAfterDiscount, 2, PHP_ROUND_HALF_UP);
            $lineTotal = round($subtotal + $tax, 2, PHP_ROUND_HALF_UP);
        }

        return [
            'tax_id'       => $taxId,
            'tax_amount'   => $tax,
            'subtotal'     => $subtotal,
            'total_amount' => $lineTotal,
        ];
    }

    // ──────────────────────────────────────────────────────────────
    // 1. إنشاء فاتورة مبيعات (Sale Order)
    // ──────────────────────────────────────────────────────────────

    public function create(array $data): SaleOrder
    {
        return DB::transaction(function () use ($data) {
            if (empty($data['lines']) || count($data['lines']) === 0) {
                throw new InvalidArgumentException('فاتورة المبيعات يجب أن تحتوي على سطر واحد على الأقل.');
            }

            $fiscalYearId = $data['fiscal_year_id']
                ?? FiscalYear::where('status', 'open')->first()?->id;

            if (! $fiscalYearId) {
                throw new InvalidArgumentException('لا توجد سنة مالية مفتوحة.');
            }

            $orderNumber = !empty($data['order_number'])
                ? $data['order_number']
                : $this->sequenceService->getNextNumber(
                    $data['branch_id'],
                    $fiscalYearId,
                    'sale_invoice',
                    'INV'
                );

            if (!empty($data['order_number']) && SaleOrder::where('order_number', $orderNumber)->exists()) {
                $orderNumber .= '-' . strtoupper(substr(uniqid(), -4));
            }

            // Process lines
            $user = auth()->user();
            $processedLines = collect($data['lines'])->map(function ($line) use ($user) {
                $qty = (float) $line['quantity'];
                $price = (float) $line['unit_price'];

                if ($qty <= 0) {
                    throw new InvalidArgumentException('الكمية يجب أن تكون أكبر من الصفر.');
                }
                if ($price < 0) {
                    throw new InvalidArgumentException('سعر الوحدة لا يمكن أن يكون سالباً.');
                }

                // فحص الحد الأدنى لسعر البيع min_selling_price
                $product = Product::find($line['product_id']);
                if ($product && $product->min_selling_price && (float) $product->min_selling_price > 0) {
                    $minPrice = (float) $product->min_selling_price;
                    if ($price < $minPrice) {
                        $hasOverride = $user && (
                            $user->can('sales.override_min_price')
                            || $user->can('pos.override_price')
                            || $user->can('pos.override_min_price')
                        );
                        if (! $hasOverride) {
                            $minFormatted = number_format($minPrice, 2);
                            throw new InvalidArgumentException(
                                "سعر بيع المنتج ({$product->name}) أقل من الحد الأدنى المسموح به ({$minFormatted})، ويتطلب صلاحية تجاوز السعر (sales.override_min_price)."
                            );
                        }
                    }
                }

                $lineDiscount = 0.0;
                if (!empty($line['discount_type']) && isset($line['discount_value'])) {
                    $discVal = (float) $line['discount_value'];
                    if ($discVal < 0) {
                        throw new InvalidArgumentException('قيمة الخصم لا يمكن أن تكون سالبة.');
                    }
                    if ($line['discount_type'] === 'percentage') {
                        $lineDiscount = ($price * $qty) * ($discVal / 100);
                    } else {
                        $lineDiscount = $discVal;
                    }
                } elseif (isset($line['discount_amount'])) {
                    $lineDiscount = (float) $line['discount_amount'];
                }

                if ($lineDiscount < 0) {
                    throw new InvalidArgumentException('قيمة الخصم لا يمكن أن تكون سالبة.');
                }

                if ($lineDiscount > ($price * $qty)) {
                    throw new InvalidArgumentException('خصم السطر لا يمكن أن يتجاوز إجمالي قيمة السطر.');
                }

                // ── احتساب الضريبة من إعداد المنتج (مصدر حقيقة واحد في الخادم) ──
                $productForTax = $product ?? Product::find($line['product_id']);
                $netAfterDiscount = ($price * $qty) - $lineDiscount;
                $calc = $this->computeLineTaxAndTotals(
                    $productForTax,
                    $netAfterDiscount,
                    isset($line['tax_amount']) ? (float) $line['tax_amount'] : null,
                    isset($line['tax_id']) ? (int) $line['tax_id'] : null,
                );
                $tax       = $calc['tax_amount'];
                $subtotal  = $calc['subtotal'];
                $lineTotal = $calc['total_amount'];

                return [
                    ...$line,
                    'tax_id'          => $calc['tax_id'],
                    'quantity'        => $qty,
                    'unit_price'      => $price,
                    'discount_amount' => $lineDiscount,
                    'tax_amount'      => $tax,
                    'subtotal'        => $subtotal,
                    'total_amount'    => $lineTotal,
                ];
            });

            $subtotal = $processedLines->sum('subtotal');
            $linesTaxAmount = $processedLines->sum('tax_amount');

            // Header discount
            $headerDiscountAmount = 0.0;
            if (!empty($data['discount_id'])) {
                $discountModel = Discount::find($data['discount_id']);
                if ($discountModel && $discountModel->is_active) {
                    if ($discountModel->branch_id && $discountModel->branch_id != $data['branch_id']) {
                        throw new InvalidArgumentException('الخصم المحدد غير متاح لهذا الفرع.');
                    }
                    $today = $data['date'] ?? now()->toDateString();
                    if ($discountModel->start_date && $today < $discountModel->start_date->toDateString()) {
                        throw new InvalidArgumentException('الخصم المحدد لم يبدأ سريانه بعد.');
                    }
                    if ($discountModel->end_date && $today > $discountModel->end_date->toDateString()) {
                        throw new InvalidArgumentException('الخصم المحدد منتهي الصلاحية.');
                    }
                    if ($discountModel->min_amount && $subtotal < (float) $discountModel->min_amount) {
                        throw new InvalidArgumentException("الخصم يتطلب حداً أدنى للشراء قدره {$discountModel->min_amount}.");
                    }
                    if ($discountModel->type === 'percentage') {
                        $headerDiscountAmount = $subtotal * ((float) $discountModel->value / 100);
                    } else {
                        $headerDiscountAmount = (float) $discountModel->value;
                    }
                }
            } elseif (!empty($data['discount_type']) && isset($data['discount_value'])) {
                $discVal = (float) $data['discount_value'];
                if ($discVal < 0) {
                    throw new InvalidArgumentException('قيمة الخصم لا يمكن أن تكون سالبة.');
                }
                if ($data['discount_type'] === 'percentage') {
                    $headerDiscountAmount = $subtotal * ($discVal / 100);
                } else {
                    $headerDiscountAmount = $discVal;
                }
            } elseif (isset($data['discount_amount'])) {
                $headerDiscountAmount = (float) $data['discount_amount'];
            }

            if ($headerDiscountAmount < 0) {
                throw new InvalidArgumentException('خصم الفاتورة لا يمكن أن يكون سالباً.');
            }
            $headerDiscountAmount = round($headerDiscountAmount, 4);

            // Recalculate line taxes on net AFTER header discount (proportional allocation)
            if ($headerDiscountAmount > 0 && $subtotal > 0) {
                $allocatedDisc = 0.0;
                $lineCount = $processedLines->count();
                $processedLines = $processedLines->values()->map(function ($line, $idx) use ($headerDiscountAmount, $subtotal, &$allocatedDisc, $lineCount) {
                    $lineSub = (float) $line['subtotal'];
                    if ($idx === $lineCount - 1) {
                        $share = round($headerDiscountAmount - $allocatedDisc, 4);
                    } else {
                        $share = round($headerDiscountAmount * ($lineSub / $subtotal), 4);
                        $allocatedDisc += $share;
                    }
                    $taxableNet = max(0, $lineSub - $share);
                    $productForTax = Product::with('tax')->find($line['product_id']);
                    $effectiveTaxId = $productForTax?->tax_id ?? ($line['tax_id'] ?? null);
                    if ($effectiveTaxId) {
                        $taxRate = $productForTax?->tax_id
                            ? (float) ($productForTax->tax?->rate ?? 0)
                            : (float) (Tax::find($effectiveTaxId)?->rate ?? 0);
                        $newTax = $taxRate > 0
                            ? round($taxableNet * $taxRate / 100, 2, PHP_ROUND_HALF_UP)
                            : 0.0;
                    } else {
                        $newTax = (float) $line['tax_amount'];
                    }
                    $line['tax_amount']   = $newTax;
                    $line['total_amount'] = round($lineSub + $newTax, 4);
                    return $line;
                });
                $linesTaxAmount = $processedLines->sum('tax_amount');
            }

            $shippingAmt = (float) ($data['shipping_amount'] ?? 0);
            if ($shippingAmt < 0) {
                throw new InvalidArgumentException('قيمة الشحن لا يمكن أن تكون سالبة.');
            }
            $totalAmount = max(0, $subtotal - $headerDiscountAmount) + $linesTaxAmount + $shippingAmt;

            $order = SaleOrder::create([
                'order_number'        => $orderNumber,
                'date'                => $data['date'],
                'fiscal_year_id'      => $fiscalYearId,
                'pos_session_id'      => $data['pos_session_id'] ?? null,
                'contact_id'          => $data['contact_id'] ?? null,
                'branch_id'           => $data['branch_id'],
                'warehouse_id'        => $data['warehouse_id'],
                'import_batch_id'     => $data['import_batch_id'] ?? null,
                'user_id'             => Auth::id() ?? $data['user_id'] ?? null,
                'representative_id'   => $data['representative_id'] ?? null,
                'shipping_company_id' => $data['shipping_company_id'] ?? null,
                'discount_id'         => $data['discount_id'] ?? null,
                'payment_term_number' => $data['payment_term_number'] ?? null,
                'payment_term_type'   => $data['payment_term_type'] ?? null,
                'cost_center_id'      => $data['cost_center_id'] ?? null,
                'selling_price_group_id' => $data['selling_price_group_id'] ?? null,
                'subtotal'            => round($subtotal, 4),
                'discount_type'       => $data['discount_type'] ?? null,
                'discount_value'      => round((float) ($data['discount_value'] ?? 0), 4),
                'discount_amount'     => round($headerDiscountAmount, 4),
                'tax_amount'          => round($linesTaxAmount, 4),
                'shipping_amount'     => round($shippingAmt, 4),
                'shipping_address'    => $data['shipping_address'] ?? null,
                'total_amount'        => round($totalAmount, 4),
                'paid_amount'         => 0,
                'payment_status'      => 'unpaid',
                'status'              => $data['status'] ?? 'confirmed',
                'source_draft_id'     => $data['source_draft_id'] ?? null,
                'source_quotation_id' => $data['source_quotation_id'] ?? null,
                'notes'               => $data['notes'] ?? null,
                'staff_notes'         => $data['staff_notes'] ?? null,
                'document_path'       => $data['document_path'] ?? null,
            ]);

            foreach ($processedLines as $line) {
                $product = Product::findOrFail($line['product_id']);

                if ($product->isVariable() && empty($line['variation_id'])) {
                    throw new InvalidArgumentException("المنتج المتغير ({$product->name}) يتطلب تحديد variation_id إجبارياً.");
                }

                $orderLine = SaleOrderLine::create([
                    'sale_order_id'       => $order->id,
                    'product_id'          => $product->id,
                    'variation_id'        => $line['variation_id'] ?? null,
                    'discount_id'         => $line['discount_id'] ?? null,
                    'quantity'            => $line['quantity'],
                    'unit_id'             => $line['unit_id'] ?? $product->unit_id,
                    'unit_price'          => round((float) $line['unit_price'], 4),
                    'discount_type'       => $line['discount_type'] ?? null,
                    'discount_value'      => round((float) ($line['discount_value'] ?? 0), 4),
                    'discount_amount'     => round((float) $line['discount_amount'], 4),
                    'tax_id'              => $line['tax_id'] ?? $product->tax_id,
                    'tax_amount'          => round((float) $line['tax_amount'], 4),
                    'total_amount'        => round((float) $line['total_amount'], 4),
                    'cost_price'          => 0,
                    'warranty_expires_at' => $line['warranty_expires_at'] ?? null,
                    'notes'               => $line['notes'] ?? null,
                ]);

                // Inventory deduction if not a service
                if (! $product->isService()) {
                    if ($product->tracking_type === 'serial') {
                        $serialIds = $line['serial_ids'] ?? [];
                        if (count($serialIds) !== (int) $line['quantity']) {
                            throw new InvalidArgumentException(
                                "عدد السيريالات ({$orderLine->id}) لا يتطابق مع الكمية المباعة ({$line['quantity']})."
                            );
                        }

                        foreach ($serialIds as $serialId) {
                            /** @var ProductSerial $serial */
                            $serial = ProductSerial::lockForUpdate()->findOrFail($serialId);

                            if ($serial->status !== 'in_stock') {
                                throw new InvalidArgumentException(
                                    "السيريال ({$serial->serial_number}) ليس بحالة متوفر في المخزن (حالته: {$serial->status})."
                                );
                            }

                            // Transition status in_stock -> sold
                            $this->serialStateMachine->transition(
                                $serial,
                                'sold',
                                [
                                    'event_type'     => 'sold',
                                    'reference_type' => 'SaleOrder',
                                    'reference_id'   => $order->id,
                                    'created_by'     => Auth::id(),
                                ]
                            );

                            // ADR-21: Serial keeps last warehouse_id
                            $serialCost = (float) $serial->cost_price;

                            SaleLineSerial::create([
                                'sale_order_line_id' => $orderLine->id,
                                'serial_id'          => $serialId,
                                'cost_price'         => round($serialCost, 4),
                            ]);

                            $this->stockService->recordOut(
                                productId:     $product->id,
                                variationId:   $line['variation_id'] ?? null,
                                warehouseId:   $order->warehouse_id,
                                quantity:      1,
                                unitCost:      $serialCost,
                                movementType:  'sale_out',
                                referenceType: 'SaleOrder',
                                referenceId:   $order->id,
                                serialId:      $serialId,
                                fiscalYearId:  $order->fiscal_year_id,
                                createdBy:     Auth::id(),
                            );
                        }
                    } else {
                        // Regular product: deduce stock at current avg_cost
                        $movement = $this->stockService->recordOut(
                            productId:     $product->id,
                            variationId:   $line['variation_id'] ?? null,
                            warehouseId:   $order->warehouse_id,
                            quantity:      $line['quantity'],
                            unitCost:      null,
                            movementType:  'sale_out',
                            referenceType: 'SaleOrder',
                            referenceId:   $order->id,
                            fiscalYearId:  $order->fiscal_year_id,
                            createdBy:     Auth::id(),
                        );

                        // ADR-17: Record avg_cost at sale time into line cost_price
                        $orderLine->update([
                            'cost_price' => round((float) $movement->unit_cost, 4),
                        ]);
                    }
                }
            }

            // Sub-ledger: Debit entry for customer (customer owes business)
            if ($order->contact_id) {
                ContactLedgerEntry::create([
                    'contact_id'     => $order->contact_id,
                    'fiscal_year_id' => $order->fiscal_year_id,
                    'date'           => $order->date,
                    'debit'          => $order->total_amount,
                    'credit'         => 0,
                    'reference_type' => 'SaleOrder',
                    'reference_id'   => $order->id,
                    'description'    => "فاتورة مبيعات رقم {$order->order_number}",
                ]);
            }

            // Record initial payments if provided
            if (!empty($data['payments'])) {
                foreach ($data['payments'] as $paymentData) {
                    $this->recordPayment($order, $paymentData);
                }
            }

            // Phase D2: post journal entries (must be inside same transaction)
            $this->accountingService->postSaleInvoice($order->fresh(['lines']));

            return $order->fresh(['lines.serials', 'payments']);
        });
    }

    // ──────────────────────────────────────────────────────────────
    // 2. تسجيل دفعة لمبيعات (Sale Payment)
    // ──────────────────────────────────────────────────────────────

    public function recordPayment(SaleOrder $order, array $data): SalePayment
    {
        return DB::transaction(function () use ($order, $data) {
            $order = SaleOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status === 'cancelled') {
                throw new InvalidArgumentException('لا يمكن إضافة دفعة لفاتورة مبيعات ملغاة.');
            }

            $amount = round((float) $data['amount'], 4);
            if ($amount <= 0) {
                throw new InvalidArgumentException('مبلغ الدفعة يجب أن يكون أكبر من الصفر.');
            }

            $alreadyPaid = round((float) $order->payments()->sum('amount'), 4);
            $total = round((float) $order->total_amount, 4);
            $remaining = round(max(0, $total - $alreadyPaid), 4);
            if ($amount > $remaining + 0.0001) {
                throw new InvalidArgumentException('مبلغ الدفعة يتجاوز الرصيد المتبقي على الفاتورة.');
            }

            $payment = SalePayment::create([
                'sale_order_id'     => $order->id,
                'pos_session_id'    => $data['pos_session_id'] ?? $order->pos_session_id,
                'date'              => $data['date'] ?? $order->date ?? now()->toDateString(),
                'amount'            => $amount,
                'payment_method_id' => $data['payment_method_id'],
                'treasury_id'       => $data['treasury_id'] ?? null,
                'bank_account_id'   => $data['bank_account_id'] ?? null,
                'reference'         => $data['reference'] ?? null,
                'notes'             => $data['notes'] ?? $data['note'] ?? null,
                'created_by'        => Auth::id() ?? $data['created_by'] ?? null,
            ]);

            $paid = (float) $order->payments()->sum('amount');
            $total = (float) $order->total_amount;
            // cap: paid_amount لا يتجاوز total_amount في السجل
            // (الفرق = فكة للعميل، تُعالج خارج السجل)
            $recordedPaid = min($paid, $total);
            $status = match (true) {
                $recordedPaid <= 0     => 'unpaid',
                $recordedPaid < $total => 'partial',
                default                => 'paid',
            };

            $order->update([
                'paid_amount'    => round($recordedPaid, 4),
                'payment_status' => $status,
            ]);

            // Sub-ledger: Credit entry for customer (reduces receivable)
            if ($order->contact_id) {
                ContactLedgerEntry::create([
                    'contact_id'     => $order->contact_id,
                    'fiscal_year_id' => $order->fiscal_year_id,
                    'date'           => $data['date'],
                    'debit'          => 0,
                    'credit'         => $amount,
                    'reference_type' => 'SalePayment',
                    'reference_id'   => $payment->id,
                    'description'    => "سداد دفعة لفاتورة المبيعات رقم {$order->order_number}",
                ]);
            }

            // Phase D2: post customer payment journal entry
            $this->accountingService->postCustomerPayment($payment);

            return $payment;
        });
    }

    public function deletePayment(SalePayment $payment): bool
    {
        return DB::transaction(function () use ($payment) {
            $this->accountingService->reverseForDocument(
                'SalePayment',
                $payment->id,
                "عكس قيد دفعة عميل محذوفة #{$payment->id}"
            );

            return $payment->delete();
        });
    }

    // ──────────────────────────────────────────────────────────────
    // 3. مرتجع مبيعات (Sale Return)
    // ──────────────────────────────────────────────────────────────

    public function createReturn(array $data): SaleReturn
    {
        return DB::transaction(function () use ($data) {
            if (empty($data['lines']) || count($data['lines']) === 0) {
                throw new InvalidArgumentException('مرتجع المبيعات يجب أن يحتوي على سطر واحد على الأقل.');
            }

            $fiscalYearId = $data['fiscal_year_id']
                ?? FiscalYear::where('status', 'open')->first()?->id;

            $originalOrder = SaleOrder::findOrFail($data['original_sale_id']);

            $returnNumber = $this->sequenceService->getNextNumber(
                $data['branch_id'] ?? $originalOrder->branch_id,
                $fiscalYearId,
                'sale_return',
                'SRT'
            );

            $totalAmount = collect($data['lines'])->sum('total_amount');
            $taxAmount = collect($data['lines'])->sum('tax_amount');

            $return = SaleReturn::create([
                'return_number'    => $returnNumber,
                'date'             => $data['date'],
                'fiscal_year_id'   => $fiscalYearId,
                'original_sale_id' => $originalOrder->id,
                'contact_id'       => $data['contact_id'] ?? $originalOrder->contact_id,
                'branch_id'        => $data['branch_id'] ?? $originalOrder->branch_id,
                'warehouse_id'     => $data['warehouse_id'] ?? $originalOrder->warehouse_id,
                'user_id'          => Auth::id() ?? $data['user_id'] ?? null,
                'total_amount'     => round((float) $totalAmount, 4),
                'tax_amount'       => round((float) $taxAmount, 4),
                'status'           => 'confirmed',
                'refund_method'    => $data['refund_method'] ?? 'cash',
                'notes'            => $data['notes'] ?? null,
            ]);

            foreach ($data['lines'] as $lineData) {
                $originalLine = SaleOrderLine::findOrFail($lineData['original_line_id']);
                $product = $originalLine->product;

                // Validate return quantity against sold and previously returned
                $alreadyReturned = (float) SaleReturnLine::where('original_line_id', $originalLine->id)
                    ->whereHas('saleReturn', fn ($q) => $q->where('status', '!=', 'cancelled'))
                    ->sum('quantity');

                $availableToReturn = (float) $originalLine->quantity - $alreadyReturned;
                $returnQty = (float) $lineData['quantity'];

                if ($returnQty <= 0) {
                    throw new InvalidArgumentException("كمية المرتجع يجب أن تكون أكبر من الصفر.");
                }

                if ($returnQty > $availableToReturn) {
                    throw new InvalidArgumentException(
                        "لا يمكن إرجاع كمية ({$returnQty}) أكبر من الكمية المتاحة للإرجاع ({$availableToReturn}) للسطر {$originalLine->id}."
                    );
                }

                // Determine return_cost_price
                // ADR-17: For none-tracked products, uses original_line.cost_price
                $returnCostPrice = (float) ($originalLine->cost_price ?? 0);

                $returnLine = SaleReturnLine::create([
                    'sale_return_id'    => $return->id,
                    'original_line_id'  => $originalLine->id,
                    'product_id'        => $lineData['product_id'],
                    'variation_id'      => $lineData['variation_id'] ?? null,
                    'quantity'          => $returnQty,
                    'unit_id'           => $lineData['unit_id'] ?? $originalLine->unit_id,
                    'unit_price'        => round((float) $lineData['unit_price'], 4),
                    'return_cost_price' => round($returnCostPrice, 4),
                    'tax_amount'        => round((float) ($lineData['tax_amount'] ?? 0), 4),
                    'total_amount'      => round((float) $lineData['total_amount'], 4),
                ]);

                if (! $product->isService()) {
                    if ($product->tracking_type === 'serial') {
                        $serialIds = $lineData['serial_ids'] ?? [];
                        if (count($serialIds) !== (int) $returnQty) {
                            throw new InvalidArgumentException(
                                "عدد السيريالات لا يتطابق مع كمية المرتجع في السطر {$returnLine->id}."
                            );
                        }

                        foreach ($serialIds as $serialId) {
                            /** @var ProductSerial $serial */
                            $serial = ProductSerial::lockForUpdate()->findOrFail($serialId);

                            if ($serial->status !== 'sold') {
                                throw new InvalidArgumentException(
                                    "السيريال ({$serial->serial_number}) ليس بحالة مباع (حالته: {$serial->status})."
                                );
                            }

                            // Transition sold -> returned (ADR-14)
                            $this->serialStateMachine->transition(
                                $serial,
                                'returned',
                                [
                                    'event_type'     => 'returned',
                                    'reference_type' => 'SaleReturn',
                                    'reference_id'   => $return->id,
                                    'created_by'     => Auth::id(),
                                ]
                            );

                            // Find original serial cost at sale time (ADR-16/17)
                            $origSaleSerial = SaleLineSerial::where('sale_order_line_id', $originalLine->id)
                                ->where('serial_id', $serialId)
                                ->first();

                            $serialCost = $origSaleSerial ? (float) $origSaleSerial->cost_price : (float) $serial->cost_price;

                            SaleReturnLineSerial::create([
                                'sale_return_line_id' => $returnLine->id,
                                'serial_id'           => $serialId,
                                'cost_price'          => round($serialCost, 4),
                            ]);

                            // Accept into stock if requested
                            $acceptIntoStock = $data['accept_into_stock'] ?? true;
                            if ($acceptIntoStock) {
                                // Transition returned -> in_stock
                                $this->serialStateMachine->transition(
                                    $serial,
                                    'in_stock',
                                    [
                                        'event_type'     => 'returned',
                                        'reference_type' => 'SaleReturn',
                                        'reference_id'   => $return->id,
                                        'created_by'     => Auth::id(),
                                    ]
                                );

                                $this->stockService->recordIn(
                                    productId:     $product->id,
                                    variationId:   $lineData['variation_id'] ?? null,
                                    warehouseId:   $return->warehouse_id,
                                    quantity:      1,
                                    unitCost:      $serialCost,
                                    movementType:  'sale_return_in',
                                    referenceType: 'SaleReturn',
                                    referenceId:   $return->id,
                                    serialId:      $serialId,
                                    fiscalYearId:  $fiscalYearId,
                                    createdBy:     Auth::id(),
                                );
                            }
                        }
                    } else {
                        // Regular product: recordIn at original cost (ADR-17)
                        $this->stockService->recordIn(
                            productId:     $lineData['product_id'],
                            variationId:   $lineData['variation_id'] ?? null,
                            warehouseId:   $return->warehouse_id,
                            quantity:      $returnQty,
                            unitCost:      $returnCostPrice,
                            movementType:  'sale_return_in',
                            referenceType: 'SaleReturn',
                            referenceId:   $return->id,
                            fiscalYearId:  $fiscalYearId,
                            createdBy:     Auth::id(),
                        );
                    }
                }
            }

            // Sub-ledger: Credit entry for customer on return (reduces customer debt)
            if ($return->contact_id) {
                ContactLedgerEntry::create([
                    'contact_id'     => $return->contact_id,
                    'fiscal_year_id' => $return->fiscal_year_id,
                    'date'           => $return->date,
                    'debit'          => 0,
                    'credit'         => $return->total_amount,
                    'reference_type' => 'SaleReturn',
                    'reference_id'   => $return->id,
                    'description'    => "مرتجع مبيعات رقم {$return->return_number} لفاتورة المبيعات رقم {$originalOrder->order_number}",
                ]);

                if ($return->refund_method === 'cash' && (float) $return->total_amount > 0) {
                    ContactLedgerEntry::create([
                        'contact_id'     => $return->contact_id,
                        'fiscal_year_id' => $return->fiscal_year_id,
                        'date'           => $return->date,
                        'debit'          => $return->total_amount,
                        'credit'         => 0,
                        'reference_type' => 'SaleReturnRefund',
                        'reference_id'   => $return->id,
                        'description'    => "استرداد نقدي لمرتجع مبيعات رقم {$return->return_number}",
                    ]);
                }
            }

            // Phase D2: post sale return journal entries
            $this->accountingService->postSaleReturn($return->fresh(['lines.product']));

            return $return->fresh('lines.serials');
        });
    }

    /**
     * تسجيل قسط استرداد لمرتجع مبيعات مؤكد (آجل) مع القيد المحاسبي ودفتر الأستاذ المساعد.
     */
    public function recordReturnPayment(SaleReturn $saleReturn, array $data): SaleReturnPayment
    {
        return DB::transaction(function () use ($saleReturn, $data) {
            $saleReturn = SaleReturn::whereKey($saleReturn->id)->lockForUpdate()->firstOrFail();

            if ($saleReturn->status !== 'confirmed') {
                throw new InvalidArgumentException('لا يمكن تسجيل قسط استرداد لمرتجع مبيعات غير مؤكد.');
            }

            $hasCashRefundEntry = JournalEntry::where('journalable_type', 'SaleReturn')
                ->where('journalable_id', $saleReturn->id)
                ->where('entry_subtype', 'sale_return_refund')
                ->where('status', 'posted')
                ->exists();

            if ($saleReturn->refund_method === 'cash' || $hasCashRefundEntry) {
                throw new InvalidArgumentException('هذا المرتجع مسدد نقداً بالكامل ولا يقبل أقساط استرداد إضافية.');
            }

            $amount = round((float) $data['amount'], 4);
            if ($amount <= 0) {
                throw new InvalidArgumentException('مبلغ قسط الاسترداد يجب أن يكون أكبر من الصفر.');
            }

            $alreadyPaid = round((float) $saleReturn->payments()->sum('amount'), 4);
            $total = round((float) $saleReturn->total_amount, 4);
            $remaining = round(max(0, $total - $alreadyPaid), 4);
            if ($amount > $remaining + 0.0001) {
                throw new InvalidArgumentException('مبلغ قسط الاسترداد يتجاوز الرصيد المتبقي للمرتجع.');
            }

            $payment = SaleReturnPayment::create([
                'sale_return_id'    => $saleReturn->id,
                'amount'            => $amount,
                'payment_method_id' => $data['payment_method_id'],
                'date'              => $data['date'],
                'reference'         => $data['reference'] ?? ('REF-' . strtoupper(substr(uniqid(), -5))),
                'notes'             => $data['notes'] ?? null,
                'user_id'           => Auth::id() ?? $data['user_id'] ?? null,
            ]);

            if ($saleReturn->contact_id) {
                ContactLedgerEntry::create([
                    'contact_id'     => $saleReturn->contact_id,
                    'fiscal_year_id' => $saleReturn->fiscal_year_id,
                    'date'           => $data['date'],
                    'debit'          => $amount,
                    'credit'         => 0,
                    'reference_type' => 'SaleReturnPayment',
                    'reference_id'   => $payment->id,
                    'description'    => "قسط استرداد مرتجع مبيعات رقم {$saleReturn->return_number}",
                ]);
            }

            $this->accountingService->postSaleReturnRefundPayment($payment);

            return $payment;
        });
    }

    /**
     * حذف قسط استرداد لمرتجع مبيعات مع عكس قيده المحاسبي وحذف أثره من دفتر الأستاذ المساعد.
     */
    public function deleteReturnPayment(SaleReturnPayment $payment): bool
    {
        return DB::transaction(function () use ($payment) {
            $payment = SaleReturnPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            $this->accountingService->reverseForDocument(
                'SaleReturnPayment',
                $payment->id,
                "عكس قيد قسط استرداد مرتجع مبيعات محذوف #{$payment->id}"
            );

            ContactLedgerEntry::where('reference_type', 'SaleReturnPayment')
                ->where('reference_id', $payment->id)
                ->delete();

            return (bool) $payment->delete();
        });
    }

    // ──────────────────────────────────────────────────────────────
    // 4. عروض الأسعار (Quotations)
    // ──────────────────────────────────────────────────────────────

    public function createQuotation(array $data): Quotation
    {
        return DB::transaction(function () use ($data) {
            if (empty($data['lines']) || count($data['lines']) === 0) {
                throw new InvalidArgumentException('عرض السعر يجب أن يحتوي على سطر واحد على الأقل.');
            }

            $fiscalYearId = $data['fiscal_year_id']
                ?? FiscalYear::where('status', 'open')->first()?->id;

            $quoNumber = $this->sequenceService->getNextNumber(
                $data['branch_id'],
                $fiscalYearId,
                'quotation',
                'QUO'
            );

            $processedLines = collect($data['lines'])->map(function ($line) {
                $qty = (float) $line['quantity'];
                $price = (float) $line['unit_price'];
                $disc = (float) ($line['discount_amount'] ?? 0);
                $product = !empty($line['product_id']) ? Product::find($line['product_id']) : null;
                $net = ($price * $qty) - $disc;
                $calc = $this->computeLineTaxAndTotals($product, $net, isset($line['tax_amount']) ? (float)$line['tax_amount'] : null);

                return [
                    ...$line,
                    'quantity'        => $qty,
                    'unit_price'      => $price,
                    'discount_amount' => $disc,
                    'tax_amount'      => $calc['tax_amount'],
                    'tax_id'          => $calc['tax_id'] ?? ($line['tax_id'] ?? null),
                    'subtotal'        => $calc['subtotal'],
                    'total_amount'    => $calc['total_amount'],
                ];
            });

            $subtotal = $processedLines->sum('subtotal');
            $taxAmt = $processedLines->sum('tax_amount');
            $discAmt = (float) ($data['discount_amount'] ?? $processedLines->sum('discount_amount'));
            $totalAmount = $subtotal + $taxAmt;

            $quotation = Quotation::create([
                'quotation_number' => $quoNumber,
                'date'             => $data['date'],
                'expiry_date'      => $data['expiry_date'] ?? null,
                'fiscal_year_id'   => $fiscalYearId,
                'contact_id'       => $data['contact_id'] ?? null,
                'branch_id'        => $data['branch_id'],
                'warehouse_id'     => $data['warehouse_id'] ?? null,
                'user_id'          => Auth::id() ?? $data['user_id'] ?? null,
                'subtotal'         => round($subtotal, 4),
                'discount_amount'  => round($discAmt, 4),
                'tax_amount'       => round($taxAmt, 4),
                'total_amount'     => round($totalAmount, 4),
                'status'           => $data['status'] ?? 'draft',
                'notes'            => $data['notes'] ?? null,
            ]);

            foreach ($processedLines as $line) {
                QuotationLine::create([
                    'quotation_id'    => $quotation->id,
                    'product_id'      => $line['product_id'],
                    'variation_id'    => $line['variation_id'] ?? null,
                    'quantity'        => $line['quantity'],
                    'unit_id'         => $line['unit_id'] ?? Product::find($line['product_id'])?->unit_id,
                    'unit_price'      => round((float) $line['unit_price'], 4),
                    'discount_amount' => round((float) $line['discount_amount'], 4),
                    'tax_amount'      => round((float) $line['tax_amount'], 4),
                    'total_amount'    => round((float) $line['total_amount'], 4),
                    'notes'           => $line['notes'] ?? null,
                ]);
            }

            return $quotation->fresh('lines');
        });
    }

    public function updateQuotation(Quotation $quotation, array $data): Quotation
    {
        return DB::transaction(function () use ($quotation, $data) {
            if ($quotation->status === 'accepted') {
                throw new InvalidArgumentException('لا يمكن تعديل عرض سعر تم قبوله.');
            }

            if (empty($data['lines']) || count($data['lines']) === 0) {
                throw new InvalidArgumentException('عرض السعر يجب أن يحتوي على سطر واحد على الأقل.');
            }

            $processedLines = collect($data['lines'])->map(function ($line) {
                $qty = (float) $line['quantity'];
                $price = (float) $line['unit_price'];
                $disc = (float) ($line['discount_amount'] ?? 0);
                $product = !empty($line['product_id']) ? Product::find($line['product_id']) : null;
                $net = ($price * $qty) - $disc;
                $calc = $this->computeLineTaxAndTotals($product, $net, isset($line['tax_amount']) ? (float)$line['tax_amount'] : null);

                return [
                    ...$line,
                    'quantity'        => $qty,
                    'unit_price'      => $price,
                    'discount_amount' => $disc,
                    'tax_amount'      => $calc['tax_amount'],
                    'tax_id'          => $calc['tax_id'] ?? ($line['tax_id'] ?? null),
                    'subtotal'        => $calc['subtotal'],
                    'total_amount'    => $calc['total_amount'],
                ];
            });

            $subtotal = $processedLines->sum('subtotal');
            $taxAmt = $processedLines->sum('tax_amount');
            $discAmt = (float) ($data['discount_amount'] ?? $processedLines->sum('discount_amount'));
            $totalAmount = $subtotal + $taxAmt;

            $quotation->update([
                'date'            => $data['date'] ?? $quotation->date,
                'expiry_date'     => array_key_exists('expiry_date', $data) ? $data['expiry_date'] : $quotation->expiry_date,
                'contact_id'      => array_key_exists('contact_id', $data) ? $data['contact_id'] : $quotation->contact_id,
                'branch_id'       => $data['branch_id'] ?? $quotation->branch_id,
                'warehouse_id'    => array_key_exists('warehouse_id', $data) ? $data['warehouse_id'] : $quotation->warehouse_id,
                'subtotal'        => round($subtotal, 4),
                'discount_amount' => round($discAmt, 4),
                'tax_amount'      => round($taxAmt, 4),
                'total_amount'    => round($totalAmount, 4),
                'status'          => $data['status'] ?? $quotation->status,
                'notes'           => array_key_exists('notes', $data) ? $data['notes'] : $quotation->notes,
            ]);

            $quotation->lines()->delete();

            foreach ($processedLines as $line) {
                QuotationLine::create([
                    'quotation_id'    => $quotation->id,
                    'product_id'      => $line['product_id'],
                    'variation_id'    => $line['variation_id'] ?? null,
                    'quantity'        => $line['quantity'],
                    'unit_id'         => $line['unit_id'] ?? Product::find($line['product_id'])?->unit_id,
                    'unit_price'      => round((float) $line['unit_price'], 4),
                    'discount_amount' => round((float) $line['discount_amount'], 4),
                    'tax_amount'      => round((float) $line['tax_amount'], 4),
                    'total_amount'    => round((float) $line['total_amount'], 4),
                    'notes'           => $line['notes'] ?? null,
                ]);
            }

            return $quotation->fresh('lines');
        });
    }

    public function deleteQuotation(Quotation $quotation): void
    {
        DB::transaction(function () use ($quotation) {
            if ($quotation->status === 'accepted') {
                throw new InvalidArgumentException('لا يمكن حذف عرض سعر تم قبوله.');
            }

            $quotation->lines()->delete();
            $quotation->delete();
        });
    }

    public function convertQuotationToSale(Quotation $quotation): SaleOrder
    {
        return DB::transaction(function () use ($quotation) {
            if ($quotation->status === 'accepted') {
                throw new InvalidArgumentException('لا يمكن تحويل عرض سعر تم قبوله مسبقاً.');
            }

            if ($quotation->status === 'rejected') {
                throw new InvalidArgumentException('لا يمكن تحويل عرض سعر مرفوض.');
            }

            if ($quotation->status === 'expired' || ($quotation->expiry_date && $quotation->expiry_date->isPast())) {
                throw new InvalidArgumentException('لا يمكن تحويل عرض سعر منتهي الصلاحية.');
            }

            $quotation->loadMissing('lines');

            if ($quotation->lines->isEmpty()) {
                throw new InvalidArgumentException('عرض السعر لا يحتوي على أسطر صالحة للتحويل.');
            }

            $saleData = [
                'source_quotation_id' => $quotation->id,
                'contact_id'          => $quotation->contact_id,
                'branch_id'           => $quotation->branch_id,
                'warehouse_id'        => $quotation->warehouse_id,
                'date'                => now()->toDateString(),
                'discount_amount'     => $quotation->discount_amount,
                'notes'               => $quotation->notes,
                'fiscal_year_id'      => $quotation->fiscal_year_id,
                'lines'               => $quotation->lines->map(function ($line) {
                    return [
                        'product_id'      => $line->product_id,
                        'variation_id'    => $line->variation_id,
                        'quantity'        => $line->quantity,
                        'unit_id'         => $line->unit_id,
                        'unit_price'      => $line->unit_price,
                        'discount_amount' => $line->discount_amount,
                        'tax_amount'      => $line->tax_amount,
                        'total_amount'    => $line->total_amount,
                        'notes'           => $line->notes,
                    ];
                })->toArray(),
            ];

            $saleOrder = $this->create($saleData);

            $quotation->update(['status' => 'accepted']);

            return $saleOrder;
        });
    }

    // ──────────────────────────────────────────────────────────────
    // 5. مسودات البيع (Sale Drafts)
    // ──────────────────────────────────────────────────────────────

    public function createDraft(array $data): SaleDraft
    {
        return DB::transaction(function () use ($data) {
            if (empty($data['lines']) || count($data['lines']) === 0) {
                throw new InvalidArgumentException('مسودة البيع يجب أن تحتوي على سطر واحد على الأقل.');
            }

            $fiscalYearId = $data['fiscal_year_id']
                ?? FiscalYear::where('status', 'open')->first()?->id;

            $draftNumber = $this->sequenceService->getNextNumber(
                $data['branch_id'],
                $fiscalYearId,
                'sale_draft',
                'DFT'
            );

            $processedLines = collect($data['lines'])->map(function ($line) {
                $qty = (float) $line['quantity'];
                $price = (float) $line['unit_price'];
                $disc = (float) ($line['discount_amount'] ?? 0);
                $product = !empty($line['product_id']) ? Product::find($line['product_id']) : null;
                $net = ($price * $qty) - $disc;
                $calc = $this->computeLineTaxAndTotals($product, $net, isset($line['tax_amount']) ? (float)$line['tax_amount'] : null);

                return [
                    ...$line,
                    'quantity'        => $qty,
                    'unit_price'      => $price,
                    'discount_amount' => $disc,
                    'tax_amount'      => $calc['tax_amount'],
                    'tax_id'          => $calc['tax_id'] ?? ($line['tax_id'] ?? null),
                    'subtotal'        => $calc['subtotal'],
                    'total_amount'    => $calc['total_amount'],
                ];
            });

            $subtotal = $processedLines->sum('subtotal');
            $taxAmt = (float) $processedLines->sum('tax_amount');
            if ($taxAmt == 0.0 && isset($data['tax_amount']) && (float) $data['tax_amount'] > 0) {
                $taxAmt = (float) $data['tax_amount'];
            }
            $discAmt = (float) ($data['discount_amount'] ?? 0);
            $totalAmount = $subtotal - $discAmt + $taxAmt;

            $draft = SaleDraft::create([
                'draft_number'    => $draftNumber,
                'date'            => $data['date'],
                'fiscal_year_id'  => $fiscalYearId,
                'contact_id'      => $data['contact_id'] ?? null,
                'branch_id'       => $data['branch_id'],
                'warehouse_id'    => $data['warehouse_id'],
                'user_id'         => Auth::id() ?? $data['user_id'] ?? null,
                'is_held'         => $data['is_held'] ?? false,
                'subtotal'        => round($subtotal, 4),
                'discount_amount' => round($discAmt, 4),
                'tax_amount'      => round($taxAmt, 4),
                'total_amount'    => round($totalAmount, 4),
                'notes'           => $data['notes'] ?? null,
            ]);

            foreach ($processedLines as $line) {
                SaleDraftLine::create([
                    'sale_draft_id'   => $draft->id,
                    'product_id'      => $line['product_id'],
                    'variation_id'    => $line['variation_id'] ?? null,
                    'quantity'        => $line['quantity'],
                    'unit_id'         => $line['unit_id'] ?? Product::find($line['product_id'])?->unit_id,
                    'unit_price'      => round((float) $line['unit_price'], 4),
                    'discount_amount' => round((float) ($line['discount_amount'] ?? 0), 4),
                    'tax_amount'      => round((float) ($line['tax_amount'] ?? 0), 4),
                    'total_amount'    => round((float) $line['total_amount'], 4),
                ]);
            }

            return $draft->fresh('lines');
        });
    }

    public function updateDraft(SaleDraft $draft, array $data): SaleDraft
    {
        return DB::transaction(function () use ($draft, $data) {
            if (empty($data['lines']) || count($data['lines']) === 0) {
                throw new InvalidArgumentException('مسودة البيع يجب أن تحتوي على سطر واحد على الأقل.');
            }

            $processedLines = collect($data['lines'])->map(function ($line) {
                $qty = (float) $line['quantity'];
                $price = (float) $line['unit_price'];
                $disc = (float) ($line['discount_amount'] ?? 0);
                $product = !empty($line['product_id']) ? Product::find($line['product_id']) : null;
                $net = ($price * $qty) - $disc;
                $calc = $this->computeLineTaxAndTotals($product, $net, isset($line['tax_amount']) ? (float)$line['tax_amount'] : null);

                return [
                    ...$line,
                    'quantity'        => $qty,
                    'unit_price'      => $price,
                    'discount_amount' => $disc,
                    'tax_amount'      => $calc['tax_amount'],
                    'tax_id'          => $calc['tax_id'] ?? ($line['tax_id'] ?? null),
                    'subtotal'        => $calc['subtotal'],
                    'total_amount'    => $calc['total_amount'],
                ];
            });

            $subtotal = $processedLines->sum('subtotal');
            $taxAmt = (float) $processedLines->sum('tax_amount');
            if ($taxAmt == 0.0 && isset($data['tax_amount']) && (float) $data['tax_amount'] > 0) {
                $taxAmt = (float) $data['tax_amount'];
            }
            $discAmt = (float) ($data['discount_amount'] ?? 0);
            $totalAmount = $subtotal - $discAmt + $taxAmt;

            $draft->update([
                'date'            => $data['date'] ?? $draft->date,
                'contact_id'      => array_key_exists('contact_id', $data) ? $data['contact_id'] : $draft->contact_id,
                'branch_id'       => $data['branch_id'] ?? $draft->branch_id,
                'warehouse_id'    => $data['warehouse_id'] ?? $draft->warehouse_id,
                'is_held'         => array_key_exists('is_held', $data) ? $data['is_held'] : $draft->is_held,
                'subtotal'        => round($subtotal, 4),
                'discount_amount' => round($discAmt, 4),
                'tax_amount'      => round($taxAmt, 4),
                'total_amount'    => round($totalAmount, 4),
                'notes'           => array_key_exists('notes', $data) ? $data['notes'] : $draft->notes,
            ]);

            $draft->lines()->delete();

            foreach ($processedLines as $line) {
                SaleDraftLine::create([
                    'sale_draft_id'   => $draft->id,
                    'product_id'      => $line['product_id'],
                    'variation_id'    => $line['variation_id'] ?? null,
                    'quantity'        => $line['quantity'],
                    'unit_id'         => $line['unit_id'] ?? Product::find($line['product_id'])?->unit_id,
                    'unit_price'      => round((float) $line['unit_price'], 4),
                    'discount_amount' => round((float) ($line['discount_amount'] ?? 0), 4),
                    'tax_amount'      => round((float) ($line['tax_amount'] ?? 0), 4),
                    'total_amount'    => round((float) $line['total_amount'], 4),
                ]);
            }

            return $draft->fresh('lines');
        });
    }
}
