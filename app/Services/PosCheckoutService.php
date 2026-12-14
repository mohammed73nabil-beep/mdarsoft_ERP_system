<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\SaleOrder;
use App\Models\StockBalance;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PosCheckoutService
{
    public function __construct(
        private readonly SaleService $saleService,
    ) {}

    /**
     * تنفيذ عملية دفع نقطة البيع (POS Checkout)
     *
     * @param array $data بيانات الفاتورة والدفعات
     * @param User|null $user المستخدم المنفذ (الكاشير)
     * @return SaleOrder
     * @throws InvalidArgumentException|InsufficientStockException
     */
    public function checkout(array $data, ?User $user = null): SaleOrder
    {
        $user = $user ?? Auth::user();
        if (! $user) {
            throw new InvalidArgumentException('يجب تسجيل الدخول لإتمام عملية البيع.');
        }

        // 1. التحقق من مفتاح عدم التكرار (Idempotency Key)
        $idempotencyKey = $data['idempotency_key'] ?? null;
        if ($idempotencyKey) {
            $cacheKey = "pos_idempotency_{$idempotencyKey}";
            if (Cache::has($cacheKey)) {
                throw new InvalidArgumentException('تمت معالجة هذه الفاتورة مسبقاً (مفتاح عدم التكرار مستخدم).');
            }
        }

        // 2. التحقق من وجود جلسة كاشير مفتوحة
        $session = null;
        if (!empty($data['pos_session_id'])) {
            $session = PosSession::with(['warehouse', 'branch', 'treasury'])->find($data['pos_session_id']);
            if (! $session || $session->status !== 'open') {
                throw new InvalidArgumentException('جلسة نقطة البيع المحددة غير موجودة أو مغلقة.');
            }
            if ($session->user_id !== $user->id && ! $user->can('pos_sessions.view')) {
                throw new InvalidArgumentException('جلسة نقطة البيع لا تخص هذا الكاشير.');
            }
        } else {
            $session = PosSession::with(['warehouse', 'branch', 'treasury'])
                ->where('user_id', $user->id)
                ->where('status', 'open')
                ->latest()
                ->first();

            if (! $session) {
                throw new InvalidArgumentException('لا توجد جلسة نقطة بيع مفتوحة للكاشير.');
            }
        }

        $branchId     = $session->branch_id;
        $warehouseId  = $session->warehouse_id;
        $fiscalYearId = $session->fiscal_year_id;
        $treasuryId   = $session->treasury_id;

        // التحقق من السنة المالية للجلسة
        $fiscalYear = FiscalYear::find($fiscalYearId);
        if (! $fiscalYear || $fiscalYear->status !== 'open') {
            throw new InvalidArgumentException('السنة المالية المرتبطة بالجلسة مغلقة أو غير صالحة.');
        }

        // 3. التحقق من صلاحيات الخصم العام (Header Discount)
        $hasHeaderDiscount = !empty($data['discount_id'])
            || (!empty($data['discount_value']) && (float) $data['discount_value'] > 0)
            || (!empty($data['discount_amount']) && (float) $data['discount_amount'] > 0);

        if ($hasHeaderDiscount && ! $user->can('pos.discount')) {
            throw new InvalidArgumentException('إضافة خصم على الفاتورة تتطلب صلاحية منح الخصم (pos.discount).');
        }

        // 4. التحقق من أسطر الفاتورة (الأسعار، الخصومات، التتبع، السيريالات، المخزون)
        if (empty($data['lines']) || count($data['lines']) === 0) {
            throw new InvalidArgumentException('فاتورة المبيعات يجب أن تحتوي على سطر واحد على الأقل.');
        }

        $calculatedSubtotal = 0.0;
        $calculatedTax      = 0.0;
        $lineTaxMeta        = [];

        foreach ($data['lines'] as $line) {
            $product = Product::findOrFail($line['product_id']);
            $qty     = (float) $line['quantity'];
            $price   = (float) $line['unit_price'];

            if ($qty <= 0) {
                throw new InvalidArgumentException("الكمية للمنتج ({$product->name}) يجب أن تكون أكبر من الصفر.");
            }

            // فحص الحد الأدنى لسعر البيع min_selling_price
            if ($product->min_selling_price && (float) $product->min_selling_price > 0) {
                if ($price < (float) $product->min_selling_price && ! $user->can('pos.override_price')) {
                    $minFormatted = number_format($product->min_selling_price, 2);
                    throw new InvalidArgumentException(
                        "سعر بيع المنتج ({$product->name}) أقل من الحد الأدنى المسموح به ({$minFormatted})، ويتطلب صلاحية تجاوز السعر (pos.override_price)."
                    );
                }
            }

            // فحص صلاحية خصم السطر
            $hasLineDiscount = (!empty($line['discount_value']) && (float) $line['discount_value'] > 0)
                || (!empty($line['discount_amount']) && (float) $line['discount_amount'] > 0);

            if ($hasLineDiscount && ! $user->can('pos.discount')) {
                throw new InvalidArgumentException(
                    "إضافة خصم على المنتج ({$product->name}) تتطلب صلاحية منح الخصم (pos.discount)."
                );
            }

            // فحص تتبع المنتج والسيريالات
            if ($product->tracking_type === 'serial') {
                $serialIds = $line['serial_ids'] ?? $line['serials'] ?? [];
                if (count($serialIds) !== (int) $qty) {
                    throw new InvalidArgumentException(
                        "المنتج بالسيريال ({$product->name}) يتطلب سيريال لكل وحدة (المحدد: " . count($serialIds) . "، المطلوب: {$qty})."
                    );
                }

                foreach ($serialIds as $serialId) {
                    $serial = ProductSerial::find($serialId);
                    if (! $serial) {
                        throw new InvalidArgumentException("السيريال المحدد للمنتج ({$product->name}) غير موجود.");
                    }

                    if ($serial->product_id !== $product->id) {
                        throw new InvalidArgumentException("السيريال ({$serial->serial_number}) لا يتبع المنتج ({$product->name}).");
                    }

                    if ($serial->warehouse_id !== $warehouseId || $serial->status !== 'in_stock') {
                        throw new InvalidArgumentException(
                            "السيريال ({$serial->serial_number}) للمنتج ({$product->name}) غير متوفر في مخزن الجلسة الحالي أو تم بيعه مسبقاً."
                        );
                    }
                }
            } else {
                // منتج عادي (tracking_type == none): التحقق من رصيد المخزن
                $available = (float) (StockBalance::where('warehouse_id', $warehouseId)
                    ->where('product_id', $product->id)
                    ->where('variation_id', $line['variation_id'] ?? null)
                    ->value('quantity') ?? 0);

                if ($available < $qty) {
                    throw new InsufficientStockException(
                        "الرصيد المتوفر في المخزن للمنتج ({$product->name}) غير كافٍ. المتوفر: {$available}، المطلوب: {$qty}."
                    );
                }
            }

            // احتساب إجمالي السطر التقريبي للمطابقة المالية
            $lineDisc = 0.0;
            if (!empty($line['discount_type']) && isset($line['discount_value'])) {
                $lineDisc = $line['discount_type'] === 'percentage'
                    ? ($price * $qty) * ((float) $line['discount_value'] / 100)
                    : (float) $line['discount_value'];
            } elseif (isset($line['discount_amount'])) {
                $lineDisc = (float) $line['discount_amount'];
            }

            $netAfterDisc = ($price * $qty) - $lineDisc;

            // احتساب الضريبة من إعداد المنتج (server-side، يتطابق مع SaleService)
            $product->loadMissing('tax');
            $taxRate = (float) ($product->tax?->rate ?? 0);
            $taxType = $product->tax_type ?? 'exclusive';
            $lineTax = 0.0;
            if ($product->tax_id && $taxRate > 0) {
                $lineTax = $taxType === 'inclusive'
                    ? round($netAfterDisc * $taxRate / (100 + $taxRate), 2, PHP_ROUND_HALF_UP)
                    : round($netAfterDisc * $taxRate / 100, 2, PHP_ROUND_HALF_UP);
            }

            if ($taxType === 'inclusive') {
                $lineSub = $netAfterDisc - $lineTax;
                $calculatedSubtotal += $lineSub;
            } else {
                $lineSub = $netAfterDisc;
                $calculatedSubtotal += $lineSub;
            }
            $calculatedTax += $lineTax;
            $lineTaxMeta[] = [
                'subtotal' => $lineSub,
                'tax_id'   => $product->tax_id,
                'tax_rate' => $taxRate,
                'tax'      => $lineTax,
            ];
        }

        // احتساب الخصم العام
        $headerDiscAmount = 0.0;
        if (!empty($data['discount_id'])) {
            $discountModel = \App\Models\Discount::find($data['discount_id']);
            if ($discountModel && $discountModel->is_active) {
                if ($discountModel->branch_id && $discountModel->branch_id != $session->branch_id) {
                    throw new InvalidArgumentException('الخصم المحدد غير متاح لهذا الفرع.');
                }
                $today = now()->toDateString();
                if ($discountModel->start_date && $today < $discountModel->start_date->toDateString()) {
                    throw new InvalidArgumentException('الخصم المحدد لم يبدأ سريانه بعد.');
                }
                if ($discountModel->end_date && $today > $discountModel->end_date->toDateString()) {
                    throw new InvalidArgumentException('الخصم المحدد منتهي الصلاحية.');
                }
                if ($discountModel->min_amount && $calculatedSubtotal < (float) $discountModel->min_amount) {
                    throw new InvalidArgumentException("الخصم يتطلب حداً أدنى للشراء قدره {$discountModel->min_amount}.");
                }
                if ($discountModel->type === 'percentage') {
                    $headerDiscAmount = $calculatedSubtotal * ((float) $discountModel->value / 100);
                } else {
                    $headerDiscAmount = (float) $discountModel->value;
                }
            }
        } elseif (!empty($data['discount_type']) && isset($data['discount_value'])) {
            $headerDiscAmount = $data['discount_type'] === 'percentage'
                ? $calculatedSubtotal * ((float) $data['discount_value'] / 100)
                : (float) $data['discount_value'];
        } elseif (isset($data['discount_amount'])) {
            $headerDiscAmount = (float) $data['discount_amount'];
        }

        $shippingAmt = (float) ($data['shipping_amount'] ?? 0);

        // Recalculate tax on net AFTER header discount (matching SaleService)
        if ($headerDiscAmount > 0 && $calculatedSubtotal > 0) {
            $calculatedTax = 0.0;
            $allocatedDisc = 0.0;
            $metaCount = count($lineTaxMeta);
            foreach ($lineTaxMeta as $idx => $meta) {
                $lineSub = (float) $meta['subtotal'];
                if ($idx === $metaCount - 1) {
                    $share = round($headerDiscAmount - $allocatedDisc, 4);
                } else {
                    $share = round($headerDiscAmount * ($lineSub / $calculatedSubtotal), 4);
                    $allocatedDisc += $share;
                }
                $taxableNet = max(0, $lineSub - $share);
                if ($meta['tax_id'] && $meta['tax_rate'] > 0) {
                    $calculatedTax += round($taxableNet * $meta['tax_rate'] / 100, 2, PHP_ROUND_HALF_UP);
                }
            }
        }

        $totalOrderAmount = max(0, $calculatedSubtotal - $headerDiscAmount) + $calculatedTax + $shippingAmt;

        // 5. التحقق من المدفوعات والبيع الآجل وحد الائتمان
        $payments          = $data['payments'] ?? [];
        $totalPaidExpected = 0.0;

        foreach ($payments as $p) {
            $amt = (float) ($p['amount'] ?? 0);
            if ($amt > 0) {
                $totalPaidExpected += $amt;
            }
        }

        // ── منع الدفع الزائد عبر طرق غير كاش ──
        // الكاش يُسمح له بمبلغ أكبر (الباقي = فكة للعميل)
        // أما الشبكة/البطاقة وغيرها فيجب أن تساوي الإجمالي تماماً (±0.05)
        $cashPaymentMethodIds = \App\Models\PaymentMethod::where('type', 'cash')->pluck('id')->map(fn($id) => (string)$id)->toArray();
        $nonCashPaid = 0.0;
        $cashPaid    = 0.0;
        foreach ($payments as $p) {
            $amt = (float) ($p['amount'] ?? 0);
            if ($amt <= 0) continue;
            $methodId = (string) ($p['payment_method_id'] ?? '');
            if (in_array($methodId, $cashPaymentMethodIds)) {
                $cashPaid += $amt;
            } else {
                $nonCashPaid += $amt;
            }
        }
        // غير الكاش: لا يجوز أن يتجاوز الإجمالي
        if ($nonCashPaid > round($totalOrderAmount + 0.05, 4)) {
            throw new InvalidArgumentException(
                sprintf(
                    'مبلغ الدفع غير النقدي (%.2f ر.س) يتجاوز إجمالي الفاتورة (%.2f ر.س).',
                    $nonCashPaid, $totalOrderAmount
                )
            );
        }
        // إجمالي المدفوع لا يتجاوز الإجمالي + 0.05 للتسامح
        // (الكاش: نحتفظ بالمبلغ كاملاً ويُحسب الباقي كفكة)

        $unpaidDifference = round($totalOrderAmount - $totalPaidExpected, 4);
        $isCredit         = $unpaidDifference > 0.0001 || !empty($data['is_credit']);
        $contactId        = $data['contact_id'] ?? null;

        if ($contactId) {
            $selectedContact = Contact::find($contactId);
            if (! $selectedContact || ! $selectedContact->is_active || ! $selectedContact->isCustomer()) {
                throw new InvalidArgumentException('العميل المحدد غير نشط أو غير صالح لعمليات البيع.');
            }
        }

        if ($isCredit) {
            if (! $contactId) {
                throw new InvalidArgumentException('البيع الآجل أو وجود مبلغ متبقٍ يتطلب تحديد عميل مسجل.');
            }

            $contact = Contact::findOrFail($contactId);
            if ($contact->credit_limit && (float) $contact->credit_limit > 0) {
                $currentBalance = (float) $contact->balance; // مدين - دائن
                $creditAttempt  = $unpaidDifference > 0 ? $unpaidDifference : $totalOrderAmount;

                if (($currentBalance + $creditAttempt) > (float) $contact->credit_limit) {
                    $limitFmt   = number_format($contact->credit_limit, 2);
                    $balanceFmt = number_format($currentBalance, 2);
                    $attemptFmt = number_format($creditAttempt, 2);
                    throw new InvalidArgumentException(
                        "تجاوز العميل ({$contact->name}) لحد الائتمان المسموح به ({$limitFmt} ر.س). الرصيد الحالي: {$balanceFmt} ر.س، المبلغ الآجل المطلوب: {$attemptFmt} ر.س."
                    );
                }
            }
        }

        // تجهيز بيانات الدفعات وربطها بالجلسة والخزينة الافتراضية
        // المبلغ المسجل في sale_payments.amount يجب أن يكون المبلغ المطبق فعلياً (<= إجمالي الفاتورة)
        // وما زاد في الكاش هو باقي (فكة) للعميل لا يدخل في إيراد الخزينة ولا في رصيد الفاتورة
        $preparedPayments = [];
        $remainingOrderAmount = $totalOrderAmount;
        $paymentMethodIds = collect($payments)->pluck('payment_method_id')->filter()->unique()->values();
        $methodsMap = $paymentMethodIds->isNotEmpty()
            ? PaymentMethod::whereIn('id', $paymentMethodIds)->get()->keyBy('id')
            : collect();

        foreach ($payments as $p) {
            $tenderedAmt = round((float) ($p['amount'] ?? 0), 4);
            if ($tenderedAmt <= 0) {
                continue;
            }

            $method = $methodsMap->get((int) ($p['payment_method_id'] ?? 0));
            if (! $method || ! $method->is_active) {
                throw new InvalidArgumentException('وسيلة الدفع المحددة غير موجودة أو معطلة.');
            }
            if (in_array($method->type, ['credit', 'check'], true)) {
                throw new InvalidArgumentException('لا يمكن تسجيل طريقة الدفع الآجل أو الشيك كدفعة مسددة في نقطة البيع.');
            }

            // تطبيق المبلغ بما لا يتجاوز المتبقي من إجمالي الفاتورة
            $appliedAmt = min($tenderedAmt, $remainingOrderAmount);
            $changeAmt  = max(0.0, $tenderedAmt - $appliedAmt);
            $remainingOrderAmount = max(0.0, $remainingOrderAmount - $appliedAmt);

            $noteText = $p['notes'] ?? 'دفع نقطة بيع POS';
            if ($changeAmt > 0) {
                $noteText .= sprintf(' (المستلم: %.2f ر.س، الباقي للعميل: %.2f ر.س)', $tenderedAmt, $changeAmt);
            }

            $preparedPayments[] = [
                'amount'            => $appliedAmt,
                'payment_method_id' => $p['payment_method_id'],
                'pos_session_id'    => $session->id,
                'treasury_id'       => $method->type === 'cash' ? ($p['treasury_id'] ?? $treasuryId) : null,
                'bank_account_id'   => $method->type === 'bank' ? ($p['bank_account_id'] ?? null) : null,
                'date'              => $p['date'] ?? $data['date'] ?? now()->toDateString(),
                'reference'         => $p['reference'] ?? null,
                'notes'             => $noteText,
            ];
        }

        // 6. تنفيذ المعاملة داخل Transaction موحدة باستخدام SaleService
        return DB::transaction(function () use ($data, $session, $branchId, $warehouseId, $fiscalYearId, $contactId, $user, $preparedPayments, $idempotencyKey) {
            $normalizedLines = collect($data['lines'])->map(function ($l) {
                return [
                    ...$l,
                    'serial_ids' => $l['serial_ids'] ?? $l['serials'] ?? [],
                ];
            })->toArray();

            $salePayload = [
                ...$data,
                'lines'          => $normalizedLines,
                'pos_session_id' => $session->id,
                'branch_id'      => $branchId,
                'warehouse_id'   => $warehouseId,
                'fiscal_year_id' => $fiscalYearId,
                'contact_id'     => $contactId,
                'user_id'        => $user->id,
                'date'           => $data['date'] ?? now()->toDateString(),
                'payments'       => $preparedPayments,
            ];

            $order = $this->saleService->create($salePayload);

            // تخزين مفتاح عدم التكرار عند النجاح
            if ($idempotencyKey) {
                Cache::put("pos_idempotency_{$idempotencyKey}", $order->id, now()->addDay());
            }

            return $order;
        });
    }
}
