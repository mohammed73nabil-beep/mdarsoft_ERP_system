<?php

namespace App\Services;

use App\Exceptions\MissingAccountException;
use App\Models\ContactLedgerEntry;
use App\Models\FiscalYear;
use App\Models\PurchaseLineSerial;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\PurchasePayment;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnLine;
use App\Models\PurchaseReturnLineSerial;
use App\Models\ProductSerial;
use App\Models\SerialEvent;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PurchaseService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly SerialStateMachine $serialStateMachine,
        private readonly DocumentSequenceService $sequenceService,
        private readonly AccountingService $accountingService,
    ) {}

    // ──────────────────────────────────────────────────────────────
    // 1. إنشاء أمر شراء (confirmed)
    // ──────────────────────────────────────────────────────────────

    /**
     * Create a new purchase order with its lines (status = confirmed).
     * Does NOT touch stock — stock is updated on receive().
     */
    public function create(array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($data) {
            if (empty($data['lines']) || count($data['lines']) === 0) {
                throw new InvalidArgumentException('أمر الشراء يجب أن يحتوي على سطر واحد على الأقل.');
            }

            $fiscalYearId = $data['fiscal_year_id']
                ?? FiscalYear::where('status', 'open')->first()?->id;

            if (! $fiscalYearId) {
                throw new InvalidArgumentException('لا توجد سنة مالية مفتوحة.');
            }

            $orderNumber = $this->sequenceService->getNextNumber(
                $data['branch_id'],
                $fiscalYearId,
                'PO'
            );

            // ── حساب أسطر الفاتورة ──
            $processedLines = collect($data['lines'])->map(function ($line) {
                $qty  = (float) $line['quantity'];
                $cost = (float) $line['unit_cost'];

                // خصم على مستوى السطر: مبلغ مباشر أو نسبة مئوية
                $lineDiscountPct = (float) ($line['discount_percent'] ?? 0);
                $lineDiscountAmt = (float) ($line['discount_amount'] ?? 0);
                if ($lineDiscountPct > 0 && $lineDiscountAmt == 0) {
                    $lineDiscountAmt = round($cost * $qty * $lineDiscountPct / 100, 4);
                }

                $tax  = (float) ($line['tax_amount'] ?? 0);
                $lineSubtotal = max(0, ($cost * $qty) - $lineDiscountAmt);
                $lineTotal = isset($line['total_amount']) && (float) $line['total_amount'] > 0
                    ? (float) $line['total_amount']
                    : ($lineSubtotal + $tax);

                return [
                    ...$line,
                    'quantity'             => $qty,
                    'unit_cost'            => $cost,
                    'discount_amount'      => $lineDiscountAmt,
                    'discount_percent'     => $lineDiscountPct,
                    'tax_amount'           => $tax,
                    'subtotal'             => $lineSubtotal,
                    'total_amount'         => $lineTotal,
                    'profit_margin'        => (float) ($line['profit_margin'] ?? 0),
                    'selling_price_inc_tax'=> (float) ($line['selling_price_inc_tax'] ?? 0),
                ];
            });

            // ── إجماليات الأسطر ──
            $linesSubtotal = $processedLines->sum('subtotal');
            $linesDiscount = $processedLines->sum('discount_amount');
            $linesTax      = $processedLines->sum('tax_amount');

            // ── خصم على مستوى الفاتورة (ADR-28) ──
            $invoiceDiscountType = $data['discount_type'] ?? 'fixed';   // fixed|percentage
            $invoiceDiscountRate = (float) ($data['discount_rate'] ?? 0);
            if ($invoiceDiscountType === 'percentage') {
                $invoiceDiscountAmt = round($linesSubtotal * $invoiceDiscountRate / 100, 4);
            } else {
                $invoiceDiscountAmt = round($invoiceDiscountRate, 4);
            }

            // ── ضريبة على مستوى الفاتورة (إن وُجدت كحقل منفصل) ──
            $invoiceTaxAmt = (float) ($data['invoice_tax_amount'] ?? 0);

            // ── الشحن ──
            $shippingAmt = (float) ($data['shipping_charges'] ?? $data['shipping_amount'] ?? 0);

            // ── الإجمالي النهائي ──
            $totalDiscount = $linesDiscount + $invoiceDiscountAmt;
            $totalTax      = $linesTax + $invoiceTaxAmt;
            $totalAmount   = max(0, $linesSubtotal - $invoiceDiscountAmt + $totalTax + $shippingAmt);

            $order = PurchaseOrder::create([
                'order_number'        => $orderNumber,
                'purchase_request_id' => $data['purchase_request_id'] ?? null,
                'date'                => $data['date'],
                'fiscal_year_id'     => $fiscalYearId,
                'contact_id'         => $data['contact_id'] ?? null,
                'branch_id'          => $data['branch_id'],
                'warehouse_id'       => $data['warehouse_id'],
                'user_id'            => Auth::id(),
                // المجاميع
                'subtotal'           => round($linesSubtotal, 4),
                'discount_amount'    => round($totalDiscount, 4),
                'tax_amount'         => round($totalTax, 4),
                'shipping_amount'    => round($shippingAmt, 4),
                'total_amount'       => round($totalAmount, 4),
                'paid_amount'        => 0,
                'payment_status'     => 'unpaid',
                'status'             => 'confirmed',
                'notes'              => $data['notes'] ?? null,
                // حقول ADR-28
                'discount_type'      => $invoiceDiscountType,
                'discount_rate'      => $invoiceDiscountRate,
                'shipping_charges'   => round($shippingAmt, 4),
                'shipping_details'   => $data['shipping_details'] ?? null,
                'shipping_address'   => $data['shipping_address'] ?? null,
                'payment_term_number'=> $data['payment_term_number'] ?? null,
                'payment_term_type'  => $data['payment_term_type'] ?? null,
                'cost_center_id'     => $data['cost_center_id'] ?? null,
                'document'           => $data['document'] ?? null,
            ]);

            foreach ($processedLines as $line) {
                PurchaseOrderLine::create([
                    'purchase_order_id'        => $order->id,
                    'purchase_request_line_id' => $line['purchase_request_line_id'] ?? null,
                    'product_id'               => $line['product_id'],
                    'variation_id'         => $line['variation_id'] ?? null,
                    'quantity'             => $line['quantity'],
                    'unit_id'              => $line['unit_id'] ?? \App\Models\Product::find($line['product_id'])?->unit_id,
                    'unit_cost'            => round((float) $line['unit_cost'], 4),
                    'discount_amount'      => round((float) $line['discount_amount'], 4),
                    'discount_percent'     => round((float) $line['discount_percent'], 4),
                    'tax_id'               => $line['tax_id'] ?? null,
                    'tax_amount'           => round((float) $line['tax_amount'], 4),
                    'total_amount'         => round((float) $line['total_amount'], 4),
                    'profit_margin'        => round((float) $line['profit_margin'], 4),
                    'selling_price_inc_tax'=> round((float) $line['selling_price_inc_tax'], 4),
                    'expiry_date'          => $line['expiry_date'] ?? null,
                    'notes'                => $line['notes'] ?? null,
                ]);
            }

            // ── دفعة فورية عند الحفظ (initial_payment) ──
            if (!empty($data['initial_payment']['amount']) && (float) $data['initial_payment']['amount'] > 0) {
                $this->recordPayment($order, $data['initial_payment']);
                $order->refresh();
            }

            // ── تحديث حالة طلبية الشراء المرتبطة (إن وُجدت) ──
            if ($order->purchase_request_id) {
                $purchaseRequest = \App\Models\PurchaseRequest::find($order->purchase_request_id);
                $purchaseRequest?->refreshStatus();
            }

            $freshOrder = $order->fresh(['lines', 'contact', 'branch']);
            DB::afterCommit(function () use ($freshOrder): void {
                event(new \App\Events\ErpDomainEvent(
                    eventKey: 'purchase_order.created',
                    variables: [
                        'supplier_name' => $freshOrder->contact?->name ?? 'مورد',
                        'purchase_number' => $freshOrder->order_number,
                        'total_amount' => number_format((float) $freshOrder->total_amount, 2) . ' ر.س',
                        'purchase_date' => is_string($freshOrder->date) ? $freshOrder->date : $freshOrder->date?->format('Y-m-d'),
                        'branch_name' => $freshOrder->branch?->name ?? '',
                    ],
                    branchId: $freshOrder->branch_id ? (int) $freshOrder->branch_id : null,
                    actionUrl: "/purchases/{$freshOrder->id}",
                    requiredPermission: 'purchases.view',
                    type: 'info',
                    dedupKey: "purchase_order.created:{$freshOrder->id}",
                ));
            });

            return $freshOrder;
        });
    }

    // ──────────────────────────────────────────────────────────────
    // 2. استلام أمر الشراء (received) — يحدث المخزون وحالة السيريال
    // ──────────────────────────────────────────────────────────────

    /**
     * Receive a purchase order:
     *  - Transitions serial devices to 'in_stock'
     *  - Calls StockService::recordIn for each line
     *  - Inserts purchase_line_serials for serial products
     *  - Marks order as 'received'
     *
     * @param array<int, array{serial_ids?: int[]}> $receiveData  keyed by line_id
     */
    public function receive(PurchaseOrder $order, array $receiveData = []): PurchaseOrder
    {
        $originalOrder = $order;

        return DB::transaction(function () use ($originalOrder, $receiveData) {
            $order = PurchaseOrder::with('lines.product')
                ->whereKey($originalOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($order->status, ['received', 'completed'], true)) {
                throw new InvalidArgumentException('أمر الشراء مستلم بالفعل.');
            }
            if ($order->status === 'cancelled') {
                throw new InvalidArgumentException('لا يمكن استلام أمر شراء ملغى.');
            }

            // ── ADR-30: توزيع الشحن والخصم العام على أسطر الفاتورة (landed_unit_cost) ──
            $shipping = (float) ($order->shipping_charges ?: $order->shipping_amount ?: 0);
            $invDiscount = 0.0;
            if ($order->discount_type === 'percentage') {
                $sub = (float) ($order->subtotal ?: 0);
                $invDiscount = $sub * ((float) ($order->discount_rate ?: 0)) / 100;
            } else {
                $invDiscount = (float) ($order->discount_rate ?: 0);
            }
            $netOverhead = round($shipping - $invDiscount, 2);

            $lineSubtotals = [];
            foreach ($order->lines as $l) {
                $qty = (float) $l->quantity;
                $cost = (float) $l->unit_cost;
                $lineDiscAmt = (float) ($l->discount_amount ?: 0);
                if ($lineDiscAmt == 0 && (float) ($l->discount_percent ?: 0) > 0) {
                    $lineDiscAmt = $cost * $qty * ((float) $l->discount_percent) / 100;
                }
                $lineSubtotals[$l->id] = max(0, ($cost * $qty) - $lineDiscAmt);
            }
            $totalLinesSubtotal = array_sum($lineSubtotals);

            $lineCount = $order->lines->count();
            $allocatedSoFar = 0.0;
            $index = 0;

            foreach ($order->lines as $line) {
                $index++;
                $qty = (float) $line->quantity;
                $baseLineCost = $lineSubtotals[$line->id];

                if (abs($netOverhead) < 0.0001 || $totalLinesSubtotal <= 0 || $qty <= 0) {
                    $landedUnitCost = $qty > 0 ? round(max(0, $baseLineCost / $qty), 2) : 0.0;
                } else {
                    if ($index === $lineCount) {
                        // ترحيل فرق الكسر للسطر الأخير (ADR-26)
                        $lineShare = round($netOverhead - $allocatedSoFar, 2);
                    } else {
                        $ratio = $lineSubtotals[$line->id] / $totalLinesSubtotal;
                        $lineShare = round($netOverhead * $ratio, 2);
                        $allocatedSoFar += $lineShare;
                    }
                    $landedUnitCost = round(max(0, ($baseLineCost + $lineShare) / $qty), 2);
                }

                $line->update(['landed_unit_cost' => $landedUnitCost]);
                $effectiveCost = $landedUnitCost;

                $lineData = $receiveData[$line->id] ?? [];
                $product  = $line->product;

                if ($product->tracking_type === 'serial') {
                    $resolvedSerials = $this->resolveLineSerials($order, $line, $lineData, $effectiveCost);

                    foreach ($resolvedSerials as $serial) {
                        $serial->update([
                            'cost_price'   => $effectiveCost,
                            'warehouse_id' => $order->warehouse_id,
                        ]);

                        PurchaseLineSerial::create([
                            'purchase_order_line_id' => $line->id,
                            'serial_id'              => $serial->id,
                        ]);

                        $this->stockService->recordIn(
                            productId:     $product->id,
                            variationId:   $line->variation_id,
                            warehouseId:   $order->warehouse_id,
                            quantity:      1,
                            unitCost:      $effectiveCost,
                            movementType:  'purchase_in',
                            referenceType: 'PurchaseOrder',
                            referenceId:   $order->id,
                            serialId:      $serial->id,
                            fiscalYearId:  $order->fiscal_year_id,
                            createdBy:     Auth::id(),
                        );
                    }
                } else {
                    $this->stockService->recordIn(
                        productId:     $product->id,
                        variationId:   $line->variation_id,
                        warehouseId:   $order->warehouse_id,
                        quantity:      $line->quantity,
                        unitCost:      $effectiveCost,
                        movementType:  'purchase_in',
                        referenceType: 'PurchaseOrder',
                        referenceId:   $order->id,
                        fiscalYearId:  $order->fiscal_year_id,
                        createdBy:     Auth::id(),
                    );
                }
            }

            $order->update(['status' => 'received']);

            // Sub-ledger: Credit entry for supplier (we owe supplier)
            if ($order->contact_id) {
                ContactLedgerEntry::create([
                    'contact_id'     => $order->contact_id,
                    'fiscal_year_id' => $order->fiscal_year_id,
                    'date'           => $order->date,
                    'debit'          => 0,
                    'credit'         => $order->total_amount,
                    'reference_type' => 'PurchaseOrder',
                    'reference_id'   => $order->id,
                    'description'    => "فاتورة شراء رقم {$order->order_number}",
                ]);
            }

            // Phase D2: post purchase invoice journal entry
            $this->accountingService->postPurchaseInvoice($order->fresh(['lines']));

            $originalOrder->refresh();
            $originalOrder->load('lines');

            $freshOrder = $order->fresh(['contact', 'warehouse']);
            DB::afterCommit(function () use ($freshOrder): void {
                event(new \App\Events\ErpDomainEvent(
                    eventKey: 'purchase_order.received',
                    variables: [
                        'supplier_name' => $freshOrder->contact?->name ?? 'مورد',
                        'purchase_number' => $freshOrder->order_number,
                        'total_amount' => number_format((float) $freshOrder->total_amount, 2) . ' ر.س',
                        'received_date' => now()->format('Y-m-d'),
                        'warehouse_name' => $freshOrder->warehouse?->name ?? '',
                    ],
                    branchId: $freshOrder->branch_id ? (int) $freshOrder->branch_id : null,
                    actionUrl: "/purchases/{$freshOrder->id}",
                    requiredPermission: 'purchases.view',
                    type: 'success',
                    dedupKey: "purchase_order.received:{$freshOrder->id}",
                ));
            });

            return $freshOrder;
        });
    }

    // ──────────────────────────────────────────────────────────────
    // 3. تسجيل دفعة للمورد
    // ──────────────────────────────────────────────────────────────

    public function recordPayment(PurchaseOrder $order, array $data): PurchasePayment
    {
        return DB::transaction(function () use ($order, $data) {
            if ($order->status === 'cancelled') {
                throw new InvalidArgumentException('لا يمكن إضافة دفعة لأمر شراء ملغى.');
            }

            $payment = PurchasePayment::create([
                'purchase_order_id' => $order->id,
                'date'              => $data['date'],
                'amount'            => round((float) $data['amount'], 4),
                'payment_method_id' => $data['payment_method_id'],
                'treasury_id'       => $data['treasury_id'] ?? null,
                'bank_account_id'   => $data['bank_account_id'] ?? null,
                'reference'         => $data['reference'] ?? null,
                'notes'             => $data['notes'] ?? null,
                'created_by'        => Auth::id(),
            ]);

            $paid  = (float) $order->payments()->sum('amount');
            $total = (float) $order->total_amount;
            $status = match (true) {
                $paid <= 0     => 'unpaid',
                $paid < $total => 'partial',
                default        => 'paid',
            };

            $order->update([
                'paid_amount'    => round($paid, 4),
                'payment_status' => $status,
            ]);

            // Sub-ledger: Debit entry for supplier payment (reduces payable)
            if ($order->contact_id) {
                ContactLedgerEntry::create([
                    'contact_id'     => $order->contact_id,
                    'fiscal_year_id' => $order->fiscal_year_id,
                    'date'           => $data['date'],
                    'debit'          => round((float) $data['amount'], 4),
                    'credit'         => 0,
                    'reference_type' => 'PurchasePayment',
                    'reference_id'   => $payment->id,
                    'description'    => "سداد دفعة لفاتورة الشراء رقم {$order->order_number}",
                ]);
            }

            // Phase D2: post supplier payment journal entry
            $this->accountingService->postSupplierPayment($payment);

            return $payment;
        });
    }

    /**
     * Delete a purchase payment and atomically update the order's paid amount & ledger.
     */
    public function deletePayment(PurchasePayment $payment): bool
    {
        return DB::transaction(function () use ($payment) {
            $this->accountingService->reverseForDocument(
                'PurchasePayment',
                $payment->id,
                "عكس قيد دفعة مورد محذوفة #{$payment->id}"
            );

            return $payment->delete();
        });
    }

    // ──────────────────────────────────────────────────────────────
    // 4. مرتجع مشتريات (إعادة البضاعة للمورد)
    // ──────────────────────────────────────────────────────────────

    /**
     * Process a purchase return: reduces stock and transitions serials
     * to 'returned_to_supplier'.
     */
    public function createReturn(array $data): PurchaseReturn
    {
        return DB::transaction(function () use ($data) {
            if (empty($data['lines']) || count($data['lines']) === 0) {
                throw new InvalidArgumentException('مرتجع الشراء يجب أن يحتوي على سطر واحد على الأقل.');
            }

            $fiscalYearId = $data['fiscal_year_id']
                ?? FiscalYear::where('status', 'open')->first()?->id;

            /** @var PurchaseOrder $originalOrder */
            $originalOrder = PurchaseOrder::whereKey($data['original_purchase_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($originalOrder->status !== 'received') {
                throw new InvalidArgumentException(
                    "لا يمكن إنشاء مرتجع مشتريات لأمر شراء غير مستلم (الحالة الحالية: {$originalOrder->status})."
                );
            }

            $returnNumber = $this->sequenceService->getNextNumber(
                $data['branch_id'],
                $fiscalYearId,
                'PR'
            );

            $totalAmount = collect($data['lines'])->sum('total_amount');
            $taxAmount   = collect($data['lines'])->sum('tax_amount');

            $return = PurchaseReturn::create([
                'return_number'        => $returnNumber,
                'date'                 => $data['date'],
                'fiscal_year_id'       => $fiscalYearId,
                'original_purchase_id' => $originalOrder->id,
                'contact_id'           => $data['contact_id'] ?? $originalOrder->contact_id,
                'branch_id'            => $data['branch_id'],
                'warehouse_id'         => $data['warehouse_id'],
                'user_id'              => Auth::id(),
                'total_amount'         => round((float) $totalAmount, 4),
                'tax_amount'           => round((float) $taxAmount, 4),
                'status'               => 'confirmed',
                'refund_status'        => $data['refund_status'] ?? 'credited',
                'document'             => $data['document'] ?? null,
                'notes'                => $data['notes'] ?? null,
            ]);

            foreach ($data['lines'] as $lineData) {
                $originalLine = PurchaseOrderLine::with('product')
                    ->where('purchase_order_id', $originalOrder->id)
                    ->whereKey($lineData['original_line_id'])
                    ->lockForUpdate()
                    ->firstOrFail();
                $product      = $originalLine->product;

                // Validate return quantity against purchased and previously returned quantity
                $alreadyReturned = (float) PurchaseReturnLine::where('original_line_id', $originalLine->id)
                    ->whereHas('purchaseReturn', fn ($q) => $q->where('status', '!=', 'cancelled'))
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

                $returnLine = PurchaseReturnLine::create([
                    'purchase_return_id' => $return->id,
                    'original_line_id'   => $originalLine->id,
                    'product_id'         => $lineData['product_id'],
                    'variation_id'       => $lineData['variation_id'] ?? null,
                    'quantity'           => $lineData['quantity'],
                    'unit_cost'          => round((float) $lineData['unit_cost'], 4),
                    'tax_amount'         => round((float) ($lineData['tax_amount'] ?? 0), 4),
                    'total_amount'       => round((float) $lineData['total_amount'], 4),
                ]);

                if ($product->tracking_type === 'serial') {
                    $serialIds = $lineData['serial_ids'] ?? [];
                    if (count($serialIds) !== (int) $lineData['quantity']) {
                        throw new InvalidArgumentException(
                            "عدد السيريالات لا يتطابق مع كمية المرتجع في السطر {$returnLine->id}."
                        );
                    }

                    foreach ($serialIds as $serialId) {
                        $serial = ProductSerial::lockForUpdate()->findOrFail($serialId);

                        $this->serialStateMachine->transition(
                            $serial,
                            'returned_to_supplier',
                            [
                                'reference_type' => 'PurchaseReturn',
                                'reference_id'   => $return->id,
                                'created_by'     => Auth::id(),
                            ]
                        );

                        // Use actual specific serial cost (ADR-16/ADR-24)
                        $serialCost = (float) ($serial->cost_price > 0 ? $serial->cost_price : $lineData['unit_cost']);

                        PurchaseReturnLineSerial::create([
                            'purchase_return_line_id' => $returnLine->id,
                            'serial_id'               => $serialId,
                            'cost_price'              => round($serialCost, 4),
                        ]);

                        $this->stockService->recordOut(
                            productId:     $product->id,
                            variationId:   $lineData['variation_id'] ?? null,
                            warehouseId:   $data['warehouse_id'],
                            quantity:      1,
                            unitCost:      $serialCost,
                            movementType:  'purchase_return_out',
                            referenceType: 'PurchaseReturn',
                            referenceId:   $return->id,
                            serialId:      $serialId,
                            fiscalYearId:  $fiscalYearId,
                            createdBy:     Auth::id(),
                        );
                    }
                } else {
                    // المرتجع يخرج بـ landed_unit_cost (ADR-30)
                    $returnCost = $originalLine->landed_unit_cost !== null
                        ? (float) $originalLine->landed_unit_cost
                        : (float) $lineData['unit_cost'];

                    $this->stockService->recordOut(
                        productId:     $lineData['product_id'],
                        variationId:   $lineData['variation_id'] ?? null,
                        warehouseId:   $data['warehouse_id'],
                        quantity:      $lineData['quantity'],
                        unitCost:      $returnCost,
                        movementType:  'purchase_return_out',
                        referenceType: 'PurchaseReturn',
                        referenceId:   $return->id,
                        fiscalYearId:  $fiscalYearId,
                        createdBy:     Auth::id(),
                    );
                }
            }

            // Sub-ledger: Debit entry for purchase return (reduces supplier payable)
            if ($return->contact_id) {
                ContactLedgerEntry::create([
                    'contact_id'     => $return->contact_id,
                    'fiscal_year_id' => $return->fiscal_year_id,
                    'date'           => $return->date,
                    'debit'          => $return->total_amount,
                    'credit'         => 0,
                    'reference_type' => 'PurchaseReturn',
                    'reference_id'   => $return->id,
                    'description'    => "مرتجع مشتريات رقم {$return->return_number} لفاتورة الشراء رقم {$originalOrder->order_number}",
                ]);
            }

            // Phase D2: post purchase return journal entry
            $this->accountingService->postPurchaseReturn($return->fresh(['lines.product']));

            $freshReturn = $return->fresh(['lines', 'contact', 'purchaseOrder']);
            DB::afterCommit(function () use ($freshReturn): void {
                event(new \App\Events\ErpDomainEvent(
                    eventKey: 'purchase_return.created',
                    variables: [
                        'supplier_name' => $freshReturn->contact?->name ?? 'مورد',
                        'return_number' => $freshReturn->return_number,
                        'purchase_number' => $freshReturn->purchaseOrder?->order_number ?? '',
                        'total_amount' => number_format((float) $freshReturn->total_amount, 2) . ' ر.س',
                        'return_date' => is_string($freshReturn->date) ? $freshReturn->date : $freshReturn->date?->format('Y-m-d'),
                    ],
                    branchId: $freshReturn->branch_id ? (int) $freshReturn->branch_id : null,
                    actionUrl: '/purchases/returns',
                    requiredPermission: 'purchases.returns.view',
                    type: 'warning',
                    dedupKey: "purchase_return.created:{$freshReturn->id}",
                ));
            });

            return $freshReturn;
        });
    }

    /**
     * Resolve, validate, and activate serials for a received purchase order line.
     *
     * @return array<int, ProductSerial>
     */
    private function resolveLineSerials(
        PurchaseOrder $order,
        PurchaseOrderLine $line,
        array $lineData,
        float $effectiveCost,
    ): array {
        $requiredQty = (int) $line->quantity;

        if (!empty($lineData['serials']) && is_array($lineData['serials'])) {
            $entries = array_values($lineData['serials']);
            if (count($entries) !== $requiredQty) {
                throw new InvalidArgumentException(
                    "عدد السيريالات ({$line->id}) لا يتطابق مع الكمية المطلوبة ({$line->quantity})."
                );
            }

            $seenNumbers = [];
            $seenImei1   = [];
            $resolved    = [];

            foreach ($entries as $entry) {
                $serialNumber = trim((string) ($entry['serial_number'] ?? ''));
                $imei1 = isset($entry['imei1']) ? trim((string) $entry['imei1']) : '';
                $imei2 = isset($entry['imei2']) ? trim((string) $entry['imei2']) : '';
                $imei1 = $imei1 !== '' ? $imei1 : null;
                $imei2 = $imei2 !== '' ? $imei2 : null;

                if ($serialNumber === '') {
                    throw new InvalidArgumentException("رقم السيريال مطلوب لجميع القطع في السطر ({$line->id}).");
                }
                if (isset($seenNumbers[$serialNumber])) {
                    throw new InvalidArgumentException("تم تكرار رقم السيريال ({$serialNumber}) في نفس الطلب.");
                }
                $seenNumbers[$serialNumber] = true;

                if ($imei1 !== null) {
                    if (isset($seenImei1[$imei1])) {
                        throw new InvalidArgumentException("تم تكرار رقم IMEI1 ({$imei1}) في نفس الطلب.");
                    }
                    $seenImei1[$imei1] = true;
                }

                $serial = ProductSerial::where('serial_number', $serialNumber)->lockForUpdate()->first();
                if ($serial) {
                    $this->assertSerialReceivable($serial, $line);
                    if ($imei1 !== null && ProductSerial::where('imei1', $imei1)->where('id', '!=', $serial->id)->exists()) {
                        throw new InvalidArgumentException("رقم IMEI1 ({$imei1}) مسجل مسبقاً.");
                    }
                    $serial->update(array_filter([
                        'imei1' => $imei1,
                        'imei2' => $imei2,
                    ], fn ($v) => $v !== null));
                    $this->activateSerialForReceipt($serial, $order, $effectiveCost);
                } else {
                    if ($imei1 !== null && ProductSerial::where('imei1', $imei1)->exists()) {
                        throw new InvalidArgumentException("رقم IMEI1 ({$imei1}) مسجل مسبقاً.");
                    }
                    $serial = ProductSerial::create([
                        'product_id'    => $line->product_id,
                        'variation_id'  => $line->variation_id,
                        'serial_number' => $serialNumber,
                        'imei1'         => $imei1,
                        'imei2'         => $imei2,
                        'status'        => 'in_stock',
                        'warehouse_id'  => $order->warehouse_id,
                        'cost_price'    => $effectiveCost,
                    ]);
                    SerialEvent::create([
                        'serial_id'         => $serial->id,
                        'event_type'        => 'purchased',
                        'from_warehouse_id' => null,
                        'to_warehouse_id'   => $order->warehouse_id,
                        'from_status'       => 'in_stock',
                        'to_status'         => 'in_stock',
                        'reference_type'    => 'PurchaseOrder',
                        'reference_id'      => $order->id,
                        'unit_cost'         => $effectiveCost,
                        'created_by'        => Auth::id(),
                    ]);
                }

                $resolved[] = $serial;
            }

            return $resolved;
        }

        $serialIds = $lineData['serial_ids'] ?? [];
        if (count($serialIds) !== $requiredQty) {
            throw new InvalidArgumentException(
                "عدد السيريالات ({$line->id}) لا يتطابق مع الكمية المطلوبة ({$line->quantity})."
            );
        }
        if (count(array_unique($serialIds)) !== count($serialIds)) {
            throw new InvalidArgumentException("يوجد تكرار في السيريالات المدخلة للسطر ({$line->id}).");
        }

        $resolved = [];
        foreach ($serialIds as $serialId) {
            $serial = ProductSerial::lockForUpdate()->findOrFail($serialId);
            $this->assertSerialReceivable($serial, $line);
            $this->activateSerialForReceipt($serial, $order, $effectiveCost);
            $resolved[] = $serial;
        }

        return $resolved;
    }

    private function assertSerialReceivable(ProductSerial $serial, PurchaseOrderLine $line): void
    {
        if ($serial->status === 'returned_to_supplier') {
            throw new InvalidArgumentException(
                "السيريال ({$serial->serial_number}) مُرجع للمورد ولا يمكن إعادة استلامه (حالة نهائية)."
            );
        }

        if (PurchaseLineSerial::where('serial_id', $serial->id)
            ->where('purchase_order_line_id', '!=', $line->id)
            ->whereHas('purchaseOrderLine.purchaseOrder', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->exists()) {
            throw new InvalidArgumentException(
                "السيريال ({$serial->serial_number}) مسجل في أمر شراء آخر ولا يمكن تكراره."
            );
        }

        if ($serial->status === 'in_stock'
            && StockMovement::where('serial_id', $serial->id)
                ->where('type', 'purchase_in')
                ->exists()) {
            throw new InvalidArgumentException(
                "السيريال ({$serial->serial_number}) موجود بالفعل في المخزون ولا يمكن استلامه مرتين."
            );
        }
    }

    private function activateSerialForReceipt(ProductSerial $serial, PurchaseOrder $order, float $effectiveCost): void
    {
        if ($serial->status !== 'in_stock') {
            $this->serialStateMachine->transition(
                $serial,
                'in_stock',
                [
                    'event_type'     => 'purchased',
                    'reference_type' => 'PurchaseOrder',
                    'reference_id'   => $order->id,
                    'created_by'     => Auth::id(),
                ]
            );
            return;
        }

        SerialEvent::create([
            'serial_id'         => $serial->id,
            'event_type'        => 'purchased',
            'from_warehouse_id' => null,
            'to_warehouse_id'   => $order->warehouse_id,
            'from_status'       => 'in_stock',
            'to_status'         => 'in_stock',
            'reference_type'    => 'PurchaseOrder',
            'reference_id'      => $order->id,
            'unit_cost'         => $effectiveCost,
            'created_by'        => Auth::id(),
        ]);
    }
}
