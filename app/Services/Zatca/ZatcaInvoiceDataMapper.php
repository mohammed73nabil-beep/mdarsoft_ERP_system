<?php

namespace App\Services\Zatca;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\SaleOrder;
use App\Models\SaleOrderLine;
use App\Models\SaleReturn;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\ZatcaBranchConfig;
use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsUnit;
use App\Models\Scopes\BranchScope;
use DomainException;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ZatcaInvoiceDataMapper
{
    public const ALLOWED_TYPE_CODES = ['388', '381', '383'];
    public const ALLOWED_VAT_CATEGORIES = ['S', 'Z', 'E', 'O'];

    private const UNIT_CODE_MAP = [
        'قطعة' => 'PCE',
        'حبة'  => 'PCE',
        'عدد'  => 'PCE',
        'جهاز' => 'PCE',
        'pc'   => 'PCE',
        'pcs'  => 'PCE',
        'pce'  => 'PCE',
        'ea'   => 'PCE',
        'box'  => 'BOX',
        'كرتون' => 'BOX',
        'علبة' => 'BOX',
        'kg'   => 'KGM',
        'كجم'  => 'KGM',
        'كيلو' => 'KGM',
        'm'    => 'MTR',
        'متر'  => 'MTR',
        'l'    => 'LTR',
        'لتر'  => 'LTR',
        'hr'   => 'HUR',
        'ساعة' => 'HUR',
        'day'  => 'DAY',
        'يوم'  => 'DAY',
    ];

    /**
     * Map an approved ERP SaleOrder into a ZATCA UBL 2.1 ZatcaInvoiceData DTO
     * (388 Tax Invoice by default, or 383 Debit Note when specified in $context)
     * without modifying accounting figures or creating journal entries.
     *
     * @param  array<string, mixed>  $context
     */
    public function fromSaleOrder(SaleOrder $order, array $context = []): ZatcaInvoiceData
    {
        $order->loadMissing(['lines.product.tax', 'lines.tax', 'lines.unit', 'contact', 'payments.paymentMethod']);

        if (in_array($order->status, ['draft', 'cancelled'], true)) {
            throw new DomainException('لا يمكن توليد مستند ZATCA لفاتورة مبيعات مسودة أو ملغاة.');
        }

        if ($order->lines->isEmpty()) {
            throw new DomainException('فاتورة المبيعات لا تحتوي على أي بنود.');
        }

        $branch = Branch::withoutGlobalScope(BranchScope::class)->find($order->branch_id);
        if (! $branch) {
            throw new DomainException('فرع فاتورة المبيعات غير موجود.');
        }

        $business = Business::find($branch->business_id);
        $branchConfig = ZatcaBranchConfig::withoutGlobalScope(BranchScope::class)
            ->where('branch_id', $branch->id)
            ->first();

        $typeCode = (string) ($context['invoice_type_code'] ?? '388');
        if (! in_array($typeCode, ['388', '383'], true)) {
            throw new InvalidArgumentException("كود نوع المستند [{$typeCode}] غير صالح لفاتورة المبيعات (المسموح: 388 أو 383).");
        }

        $supplier = $this->mapSupplier($business, $branch, $branchConfig, $context['supplier'] ?? []);
        $customer = $this->mapCustomer($order->contact, $context['customer'] ?? []);

        [$invoiceType, $subcode] = $this->determineInvoiceClassification(
            contact: $order->contact,
            customerData: $customer,
            context: $context
        );

        $billingRefId = $context['billing_reference_id'] ?? null;
        $instructionNote = $context['instruction_note'] ?? null;

        if ($typeCode === '383') {
            if (empty($billingRefId) || ! is_string($billingRefId)) {
                throw new InvalidArgumentException('إشعار المدين (383) يتطلب تحديد مرجع الفاتورة الأصلية (billing_reference_id).');
            }
            if (empty($instructionNote) || ! is_string($instructionNote)) {
                throw new InvalidArgumentException('إشعار المدين (383) يتطلب تحديد سبب الإصدار (instruction_note).');
            }
        }

        $mappedLines = [];
        $lineIndex = 1;
        foreach ($order->lines as $line) {
            $mappedLines[] = $this->mapOrderLine($line, $lineIndex++);
        }

        $allowanceCharges = $this->buildOrderAllowanceCharges($order, $mappedLines, $context);
        [$taxSubtotals, $totals] = $this->computeTaxSubtotalsAndMonetaryTotals($mappedLines, $allowanceCharges);

        // Strict Accounting Reconciliation Check (Requirement 8):
        // XML figures MUST match the approved ERP SaleOrder totals without altering accounting records.
        $this->assertReconcilesWithErpTotals(
            expectedTaxInclusive: (string) $order->total_amount,
            expectedTaxAmount: (string) $order->tax_amount,
            actualTaxInclusive: $totals['tax_inclusive_amount'],
            actualTaxAmount: $totals['tax_amount'],
            docLabel: "SaleOrder#{$order->order_number}"
        );

        $issueDate = $order->date ? $order->date->format('Y-m-d') : now()->format('Y-m-d');
        $issueTime = (string) ($context['issue_time'] ?? ($order->created_at ? $order->created_at->format('H:i:s') : '00:00:00'));
        $deliveryDate = (string) ($context['actual_delivery_date'] ?? ($invoiceType === 'standard' && $typeCode === '388' ? $issueDate : ''));

        return new ZatcaInvoiceData(
            invoiceNumber: (string) $order->order_number,
            uuid: (string) ($context['uuid'] ?? $order->zatca_uuid ?: Str::uuid()),
            issueDate: $issueDate,
            issueTime: $issueTime,
            invoiceType: $invoiceType,
            invoiceTypeCode: $typeCode,
            invoiceTypeSubcode: $subcode,
            documentCurrencyCode: 'SAR',
            taxCurrencyCode: 'SAR',
            icv: (int) ($context['icv'] ?? 1),
            pih: (string) ($context['pih'] ?? ZatcaEgsUnit::INITIAL_PIH),
            supplier: $supplier,
            customer: $customer,
            lines: $mappedLines,
            allowanceCharges: $allowanceCharges,
            taxSubtotals: $taxSubtotals,
            lineExtensionAmount: $totals['line_extension_amount'],
            taxExclusiveAmount: $totals['tax_exclusive_amount'],
            taxAmount: $totals['tax_amount'],
            taxInclusiveAmount: $totals['tax_inclusive_amount'],
            allowanceTotalAmount: $totals['allowance_total_amount'],
            chargeTotalAmount: $totals['charge_total_amount'],
            prepaidAmount: '0.00',
            payableAmount: $totals['payable_amount'],
            paymentMeansCode: $this->resolvePaymentMeansCode($order, $context),
            instructionNote: $instructionNote,
            billingReferenceId: $billingRefId,
            actualDeliveryDate: $deliveryDate !== '' ? $deliveryDate : null,
            note: ! empty($order->notes) ? (string) $order->notes : null,
            qrCode: $context['qr_code'] ?? null,
            sourceDocumentType: 'SaleOrder',
            sourceDocumentId: (int) $order->id,
        );
    }

    /**
     * Map a confirmed ERP SaleReturn into a ZATCA 381 Credit Note DTO,
     * inheriting Standard/Simplified classification from the original SaleOrder.
     *
     * @param  array<string, mixed>  $context
     */
    public function fromSaleReturn(SaleReturn $saleReturn, array $context = []): ZatcaInvoiceData
    {
        $saleReturn->loadMissing([
            'lines.originalLine.tax',
            'lines.originalLine.product.tax',
            'lines.product.tax',
            'lines.unit',
            'originalSale.contact',
            'contact',
        ]);

        if ($saleReturn->status !== 'confirmed') {
            throw new DomainException('لا يمكن توليد إشعار دائن ZATCA لمرتجع مبيعات غير مؤكد.');
        }

        if ($saleReturn->lines->isEmpty()) {
            throw new DomainException('مرتجع المبيعات لا تحتوي بنوده على أي أصناف.');
        }

        $branch = Branch::withoutGlobalScope(BranchScope::class)->find($saleReturn->branch_id);
        if (! $branch) {
            throw new DomainException('فرع مرتجع المبيعات غير موجود.');
        }

        $business = Business::find($branch->business_id);
        $branchConfig = ZatcaBranchConfig::withoutGlobalScope(BranchScope::class)
            ->where('branch_id', $branch->id)
            ->first();

        $originalSale = $saleReturn->originalSale;
        $billingRefId = (string) ($context['billing_reference_id'] ?? $originalSale?->order_number ?? '');
        if ($billingRefId === '') {
            throw new DomainException('إشعار الدائن (381) يتطلب ارتباطاً برقم الفاتورة الأصلية (BillingReference).');
        }

        $contact = $saleReturn->contact ?? $originalSale?->contact;
        $supplier = $this->mapSupplier($business, $branch, $branchConfig, $context['supplier'] ?? []);
        $customer = $this->mapCustomer($contact, $context['customer'] ?? []);

        // Inherit invoice_type/subcode from original invoice's ZatcaDocument if already issued (per V3 §5)
        if ($originalSale && empty($context['invoice_type'])) {
            $origZatcaDoc = ZatcaDocument::where('document_type', 'SaleOrder')
                ->where('document_id', $originalSale->id)
                ->latest('attempt_number')
                ->first();
            if ($origZatcaDoc) {
                $context['invoice_type'] = $origZatcaDoc->invoice_type;
                $context['invoice_type_subcode'] = $origZatcaDoc->invoice_type_subcode;
            }
        }

        [$invoiceType, $subcode] = $this->determineInvoiceClassification(
            contact: $contact,
            customerData: $customer,
            context: $context
        );

        $mappedLines = [];
        $lineIndex = 1;
        foreach ($saleReturn->lines as $returnLine) {
            $origLine = $returnLine->originalLine;
            $product = $returnLine->product ?? $origLine?->product;
            $tax = $origLine?->tax ?? $product?->tax;

            [$catCode, $rateStr, $exemptCode, $exemptReason] = $this->resolveTaxMetadata($tax, (string) $returnLine->tax_amount);

            $qty = $this->fmtQty((string) $returnLine->quantity);
            $lineTotalIncl = $this->round2((string) $returnLine->total_amount);
            $lineTax = $this->round2((string) $returnLine->tax_amount);
            $lineExt = bcsub($lineTotalIncl, $lineTax, 2);

            // Derive exact unit_price exclusive of VAT matching lineExtensionAmount
            $storedUnitPrice = $this->round4((string) $returnLine->unit_price);
            $grossAtStoredPrice = $this->round2(bcmul($storedUnitPrice, $qty, 6));

            if (bccomp($grossAtStoredPrice, $lineExt, 2) === 0) {
                $unitPriceExcl = $this->round2($storedUnitPrice);
                $lineAllowance = '0.00';
            } elseif (bccomp($grossAtStoredPrice, $lineExt, 2) > 0 && ($product?->tax_type ?? 'exclusive') !== 'inclusive') {
                // Original line had a discount reflected in return total
                $unitPriceExcl = $this->round2($storedUnitPrice);
                $lineAllowance = bcsub($grossAtStoredPrice, $lineExt, 2);
            } else {
                // Inclusive unit price or adjusted unit price
                $unitPriceExcl = bccomp($qty, '0', 4) > 0 ? $this->round2(bcdiv($lineExt, $qty, 6)) : '0.00';
                $recalcExt = $this->round2(bcmul($unitPriceExcl, $qty, 6));
                $diff = bcsub($recalcExt, $lineExt, 2);
                $lineAllowance = bccomp($diff, '0.00', 2) > 0 ? $diff : '0.00';
            }

            $expectedLineVat = $this->round2(bcdiv(bcmul($lineExt, $rateStr, 6), '100', 6));
            $roundingAmount = bcadd($lineExt, $expectedLineVat, 2);

            $mappedLines[] = [
                'id'                        => (string) $lineIndex++,
                'name'                      => (string) ($product?->name ?? 'صنف مرتجع'),
                'sku'                       => $product?->sku ? (string) $product->sku : null,
                'quantity'                  => $qty,
                'unit_code'                 => $this->resolveUnitCode($returnLine->unit ?? $product?->unit),
                'unit_price'                => $unitPriceExcl,
                'base_quantity'             => '1.0000',
                'allowance_amount'          => $lineAllowance,
                'allowance_reason'          => bccomp($lineAllowance, '0.00', 2) > 0 ? 'خصم بند' : null,
                'charge_amount'             => '0.00',
                'charge_reason'             => null,
                'line_extension_amount'     => $lineExt,
                'tax_category'              => $catCode,
                'tax_percent'               => $rateStr,
                'tax_exemption_reason_code' => $exemptCode,
                'tax_exemption_reason'      => $exemptReason,
                'tax_amount'                => $expectedLineVat,
                'rounding_amount'           => $roundingAmount,
            ];
        }

        $allowanceCharges = [];
        [$taxSubtotals, $totals] = $this->computeTaxSubtotalsAndMonetaryTotals($mappedLines, $allowanceCharges);

        $this->assertReconcilesWithErpTotals(
            expectedTaxInclusive: (string) $saleReturn->total_amount,
            expectedTaxAmount: (string) $saleReturn->tax_amount,
            actualTaxInclusive: $totals['tax_inclusive_amount'],
            actualTaxAmount: $totals['tax_amount'],
            docLabel: "SaleReturn#{$saleReturn->return_number}"
        );

        $issueDate = $saleReturn->date ? $saleReturn->date->format('Y-m-d') : now()->format('Y-m-d');
        $issueTime = (string) ($context['issue_time'] ?? ($saleReturn->created_at ? $saleReturn->created_at->format('H:i:s') : '00:00:00'));
        $instructionNote = trim((string) ($context['instruction_note'] ?? $saleReturn->notes ?? ''));
        if ($instructionNote === '') {
            $instructionNote = 'مرتجع مبيعات وإرجاع أصناف للفاتورة رقم ' . $billingRefId;
        }

        $paymentCode = $saleReturn->refund_method === 'cash' ? '10' : '30';

        return new ZatcaInvoiceData(
            invoiceNumber: (string) $saleReturn->return_number,
            uuid: (string) ($context['uuid'] ?? $saleReturn->zatca_uuid ?: Str::uuid()),
            issueDate: $issueDate,
            issueTime: $issueTime,
            invoiceType: $invoiceType,
            invoiceTypeCode: '381',
            invoiceTypeSubcode: $subcode,
            documentCurrencyCode: 'SAR',
            taxCurrencyCode: 'SAR',
            icv: (int) ($context['icv'] ?? 1),
            pih: (string) ($context['pih'] ?? ZatcaEgsUnit::INITIAL_PIH),
            supplier: $supplier,
            customer: $customer,
            lines: $mappedLines,
            allowanceCharges: $allowanceCharges,
            taxSubtotals: $taxSubtotals,
            lineExtensionAmount: $totals['line_extension_amount'],
            taxExclusiveAmount: $totals['tax_exclusive_amount'],
            taxAmount: $totals['tax_amount'],
            taxInclusiveAmount: $totals['tax_inclusive_amount'],
            allowanceTotalAmount: $totals['allowance_total_amount'],
            chargeTotalAmount: $totals['charge_total_amount'],
            prepaidAmount: '0.00',
            payableAmount: $totals['payable_amount'],
            paymentMeansCode: (string) ($context['payment_means_code'] ?? $paymentCode),
            instructionNote: $instructionNote,
            billingReferenceId: $billingRefId,
            actualDeliveryDate: $context['actual_delivery_date'] ?? null,
            note: ! empty($saleReturn->notes) ? (string) $saleReturn->notes : null,
            qrCode: $context['qr_code'] ?? null,
            sourceDocumentType: 'SaleReturn',
            sourceDocumentId: (int) $saleReturn->id,
        );
    }

    /**
     * Build a validated ZatcaInvoiceData DTO from structured array input (useful for
     * Debit Notes 383, Compliance Check fixtures, and standalone mapping tests).
     *
     * @param  array<string, mixed>  $data
     */
    public function fromArray(array $data): ZatcaInvoiceData
    {
        $invoiceType = (string) ($data['invoice_type'] ?? 'simplified');
        $typeCode = (string) ($data['invoice_type_code'] ?? '388');
        $defaultSubcode = $invoiceType === 'standard' ? '0100000' : '0200000';
        $subcode = (string) ($data['invoice_type_subcode'] ?? $defaultSubcode);

        $mappedLines = [];
        $idx = 1;
        foreach (($data['lines'] ?? []) as $rawLine) {
            $qty = $this->fmtQty((string) ($rawLine['quantity'] ?? '1'));
            $unitPrice = $this->round2((string) ($rawLine['unit_price'] ?? '0'));
            $baseQty = $this->fmtQty((string) ($rawLine['base_quantity'] ?? '1'));
            $allowance = $this->round2((string) ($rawLine['allowance_amount'] ?? '0'));
            $charge = $this->round2((string) ($rawLine['charge_amount'] ?? '0'));

            $gross = bcdiv(bcmul($unitPrice, $qty, 6), $baseQty, 6);
            $lineExt = isset($rawLine['line_extension_amount'])
                ? $this->round2((string) $rawLine['line_extension_amount'])
                : $this->round2(bcadd(bcsub($gross, $allowance, 6), $charge, 6));

            $cat = strtoupper((string) ($rawLine['tax_category'] ?? 'S'));
            $percent = $this->round2((string) ($rawLine['tax_percent'] ?? ($cat === 'S' ? '15.00' : '0.00')));
            $taxAmt = isset($rawLine['tax_amount'])
                ? $this->round2((string) $rawLine['tax_amount'])
                : $this->round2(bcdiv(bcmul($lineExt, $percent, 6), '100', 6));
            $roundingAmt = bcadd($lineExt, $taxAmt, 2);

            $mappedLines[] = [
                'id'                        => (string) ($rawLine['id'] ?? $idx++),
                'name'                      => (string) ($rawLine['name'] ?? 'Item'),
                'sku'                       => isset($rawLine['sku']) ? (string) $rawLine['sku'] : null,
                'quantity'                  => $qty,
                'unit_code'                 => strtoupper((string) ($rawLine['unit_code'] ?? 'PCE')),
                'unit_price'                => $unitPrice,
                'base_quantity'             => $baseQty,
                'allowance_amount'          => $allowance,
                'allowance_reason'          => $rawLine['allowance_reason'] ?? (bccomp($allowance, '0.00', 2) > 0 ? 'Discount' : null),
                'charge_amount'             => $charge,
                'charge_reason'             => $rawLine['charge_reason'] ?? (bccomp($charge, '0.00', 2) > 0 ? 'Charge' : null),
                'line_extension_amount'     => $lineExt,
                'tax_category'              => $cat,
                'tax_percent'               => $percent,
                'tax_exemption_reason_code' => $rawLine['tax_exemption_reason_code'] ?? null,
                'tax_exemption_reason'      => $rawLine['tax_exemption_reason'] ?? null,
                'tax_amount'                => $taxAmt,
                'rounding_amount'           => $roundingAmt,
            ];
        }

        $allowanceCharges = [];
        foreach (($data['allowance_charges'] ?? []) as $ac) {
            $cat = strtoupper((string) ($ac['tax_category'] ?? 'S'));
            $allowanceCharges[] = [
                'charge_indicator'          => (bool) ($ac['charge_indicator'] ?? false),
                'reason'                    => (string) ($ac['reason'] ?? ((bool) ($ac['charge_indicator'] ?? false) ? 'Shipping' : 'Discount')),
                'amount'                    => $this->round2((string) ($ac['amount'] ?? '0')),
                'tax_category'              => $cat,
                'tax_percent'               => $this->round2((string) ($ac['tax_percent'] ?? ($cat === 'S' ? '15.00' : '0.00'))),
                'tax_exemption_reason_code' => $ac['tax_exemption_reason_code'] ?? null,
                'tax_exemption_reason'      => $ac['tax_exemption_reason'] ?? null,
            ];
        }

        [$taxSubtotals, $totals] = $this->computeTaxSubtotalsAndMonetaryTotals($mappedLines, $allowanceCharges);

        return new ZatcaInvoiceData(
            invoiceNumber: (string) ($data['invoice_number'] ?? 'INV-0001'),
            uuid: (string) ($data['uuid'] ?? Str::uuid()),
            issueDate: (string) ($data['issue_date'] ?? '2026-12-13'),
            issueTime: (string) ($data['issue_time'] ?? '12:00:00'),
            invoiceType: $invoiceType,
            invoiceTypeCode: $typeCode,
            invoiceTypeSubcode: $subcode,
            documentCurrencyCode: (string) ($data['document_currency_code'] ?? 'SAR'),
            taxCurrencyCode: (string) ($data['tax_currency_code'] ?? 'SAR'),
            icv: (int) ($data['icv'] ?? 1),
            pih: (string) ($data['pih'] ?? ZatcaEgsUnit::INITIAL_PIH),
            supplier: $data['supplier'],
            customer: $data['customer'] ?? null,
            lines: $mappedLines,
            allowanceCharges: $allowanceCharges,
            taxSubtotals: $taxSubtotals,
            lineExtensionAmount: $totals['line_extension_amount'],
            taxExclusiveAmount: $totals['tax_exclusive_amount'],
            taxAmount: $totals['tax_amount'],
            taxInclusiveAmount: $totals['tax_inclusive_amount'],
            allowanceTotalAmount: $totals['allowance_total_amount'],
            chargeTotalAmount: $totals['charge_total_amount'],
            prepaidAmount: $this->round2((string) ($data['prepaid_amount'] ?? '0.00')),
            payableAmount: bcsub($totals['payable_amount'], $this->round2((string) ($data['prepaid_amount'] ?? '0.00')), 2),
            paymentMeansCode: (string) ($data['payment_means_code'] ?? '10'),
            instructionNote: $data['instruction_note'] ?? null,
            billingReferenceId: $data['billing_reference_id'] ?? null,
            actualDeliveryDate: $data['actual_delivery_date'] ?? null,
            note: $data['note'] ?? null,
            qrCode: $data['qr_code'] ?? null,
            sourceDocumentType: $data['source_document_type'] ?? null,
            sourceDocumentId: isset($data['source_document_id']) ? (int) $data['source_document_id'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function mapOrderLine(SaleOrderLine $line, int $index): array
    {
        $product = $line->product;
        $tax = $line->tax ?? $product?->tax;

        [$catCode, $rateStr, $exemptCode, $exemptReason] = $this->resolveTaxMetadata($tax, (string) $line->tax_amount);

        $qty = $this->fmtQty((string) $line->quantity);
        $rawUnitPrice = (string) $line->unit_price;
        $rawLineDiscount = (string) ($line->discount_amount ?? '0');
        $isInclusive = ($product?->tax_type ?? 'exclusive') === 'inclusive' && bccomp($rateStr, '0.00', 2) > 0;

        if ($isInclusive) {
            $divisor = bcdiv(bcadd('100', $rateStr, 6), '100', 6);
            $unitPriceExcl = $this->round2(bcdiv($rawUnitPrice, $divisor, 6));
            $allowanceExcl = $this->round2(bcdiv($rawLineDiscount, $divisor, 6));
            $grossExcl = $this->round2(bcmul($unitPriceExcl, $qty, 6));
            $lineExt = bcsub($grossExcl, $allowanceExcl, 2);
        } else {
            $unitPriceExcl = $this->round2($rawUnitPrice);
            $allowanceExcl = $this->round2($rawLineDiscount);
            $grossExcl = $this->round2(bcmul($unitPriceExcl, $qty, 6));
            $lineExt = bcsub($grossExcl, $allowanceExcl, 2);
        }

        // Line-level VAT (KSA-11) & RoundingAmount (KSA-12) per ZATCA BR-KSA-50 & BR-KSA-51
        $lineVat = $this->round2(bcdiv(bcmul($lineExt, $rateStr, 6), '100', 6));
        $roundingAmount = bcadd($lineExt, $lineVat, 2);

        return [
            'id'                        => (string) $index,
            'name'                      => (string) ($product?->name ?? "صنف #{$line->product_id}"),
            'sku'                       => $product?->sku ? (string) $product->sku : null,
            'quantity'                  => $qty,
            'unit_code'                 => $this->resolveUnitCode($line->unit ?? $product?->unit),
            'unit_price'                => $unitPriceExcl,
            'base_quantity'             => '1.0000',
            'allowance_amount'          => $allowanceExcl,
            'allowance_reason'          => bccomp($allowanceExcl, '0.00', 2) > 0 ? 'خصم بند' : null,
            'charge_amount'             => '0.00',
            'charge_reason'             => null,
            'line_extension_amount'     => $lineExt,
            'tax_category'              => $catCode,
            'tax_percent'               => $rateStr,
            'tax_exemption_reason_code' => $exemptCode,
            'tax_exemption_reason'      => $exemptReason,
            'tax_amount'                => $lineVat,
            'rounding_amount'           => $roundingAmount,
        ];
    }

    /**
     * Allocate SaleOrder header discount proportionally across VAT categories present on the lines
     * (matching SaleService's proportional header discount allocation) and map shipping charges.
     *
     * @param  array<int, array<string, mixed>>  $mappedLines
     * @param  array<string, mixed>  $context
     * @return array<int, array<string, mixed>>
     */
    private function buildOrderAllowanceCharges(SaleOrder $order, array $mappedLines, array $context): array
    {
        if (! empty($context['allowance_charges']) && is_array($context['allowance_charges'])) {
            return $context['allowance_charges'];
        }

        $result = [];
        $headerDiscount = $this->round2((string) ($order->discount_amount ?? '0'));

        // Group line extension totals by tax bucket
        $buckets = [];
        $totalLineExt = '0.00';
        foreach ($mappedLines as $line) {
            $key = $line['tax_category'] . '|' . $line['tax_percent'] . '|' . ($line['tax_exemption_reason_code'] ?? '');
            if (! isset($buckets[$key])) {
                $buckets[$key] = [
                    'sum'                       => '0.00',
                    'tax_category'              => $line['tax_category'],
                    'tax_percent'               => $line['tax_percent'],
                    'tax_exemption_reason_code' => $line['tax_exemption_reason_code'],
                    'tax_exemption_reason'      => $line['tax_exemption_reason'],
                ];
            }
            $buckets[$key]['sum'] = bcadd($buckets[$key]['sum'], $line['line_extension_amount'], 2);
            $totalLineExt = bcadd($totalLineExt, $line['line_extension_amount'], 2);
        }

        if (bccomp($headerDiscount, '0.00', 2) > 0 && bccomp($totalLineExt, '0.00', 2) > 0) {
            $bucketList = array_values($buckets);
            $allocated = '0.00';
            $count = count($bucketList);

            foreach ($bucketList as $idx => $b) {
                if ($idx === $count - 1) {
                    $share = bcsub($headerDiscount, $allocated, 2);
                } else {
                    $share = $this->round2(bcdiv(bcmul($headerDiscount, $b['sum'], 6), $totalLineExt, 6));
                    $allocated = bcadd($allocated, $share, 2);
                }

                if (bccomp($share, '0.00', 2) > 0) {
                    $result[] = [
                        'charge_indicator'          => false,
                        'reason'                    => 'خصم عام على الفاتورة',
                        'amount'                    => $share,
                        'tax_category'              => $b['tax_category'],
                        'tax_percent'               => $b['tax_percent'],
                        'tax_exemption_reason_code' => $b['tax_exemption_reason_code'],
                        'tax_exemption_reason'      => $b['tax_exemption_reason'],
                    ];
                }
            }
        }

        $shippingAmount = $this->round2((string) ($order->shipping_amount ?? '0'));
        if (bccomp($shippingAmount, '0.00', 2) > 0) {
            // In SaleService, shipping_amount is added without additional VAT unless overridden in context.
            // Determine if lines are all 'O' (use 'O') or otherwise zero-rated/exempt shipping metadata from context.
            $firstBucket = reset($buckets);
            $onlyOutOfScope = count($buckets) === 1 && ($firstBucket['tax_category'] ?? '') === 'O';
            $shipCat = (string) ($context['shipping_tax_category'] ?? ($onlyOutOfScope ? 'O' : 'Z'));
            $shipRate = (string) ($context['shipping_tax_percent'] ?? ($shipCat === 'S' ? '15.00' : '0.00'));
            $shipExemptCode = $context['shipping_exemption_code'] ?? ($shipCat === 'O' ? 'VATEX-SA-OOS' : ($shipCat === 'Z' ? 'VATEX-SA-34-1' : null));
            $shipExemptReason = $context['shipping_exemption_reason'] ?? ($shipCat === 'O' ? 'خارج نطاق الضريبة' : ($shipCat === 'Z' ? 'خدمة نقل وشحن' : null));

            $result[] = [
                'charge_indicator'          => true,
                'reason'                    => 'رسوم الشحن والتوصيل',
                'amount'                    => $shippingAmount,
                'tax_category'              => $shipCat,
                'tax_percent'               => $this->round2($shipRate),
                'tax_exemption_reason_code' => $shipExemptCode,
                'tax_exemption_reason'      => $shipExemptReason,
            ];
        }

        return $result;
    }

    /**
     * @param  array<int, array<string, mixed>>  $mappedLines
     * @param  array<int, array<string, mixed>>  $allowanceCharges
     * @return array{0: array<int, array<string, mixed>>, 1: array<string, string>}
     */
    private function computeTaxSubtotalsAndMonetaryTotals(array $mappedLines, array $allowanceCharges): array
    {
        $lineExtensionTotal = '0.00';
        $allowanceTotal = '0.00';
        $chargeTotal = '0.00';
        $groups = [];

        foreach ($mappedLines as $line) {
            $lineExtensionTotal = bcadd($lineExtensionTotal, $line['line_extension_amount'], 2);
            $key = $this->taxBucketKey($line['tax_category'], $line['tax_percent'], $line['tax_exemption_reason_code'] ?? null);

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'taxable_amount'            => '0.00',
                    'tax_category'              => $line['tax_category'],
                    'tax_percent'               => $line['tax_percent'],
                    'tax_exemption_reason_code' => $line['tax_exemption_reason_code'] ?? null,
                    'tax_exemption_reason'      => $line['tax_exemption_reason'] ?? null,
                ];
            }

            $groups[$key]['taxable_amount'] = bcadd($groups[$key]['taxable_amount'], $line['line_extension_amount'], 2);
        }

        foreach ($allowanceCharges as $ac) {
            $key = $this->taxBucketKey($ac['tax_category'], $ac['tax_percent'], $ac['tax_exemption_reason_code'] ?? null);
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'taxable_amount'            => '0.00',
                    'tax_category'              => $ac['tax_category'],
                    'tax_percent'               => $ac['tax_percent'],
                    'tax_exemption_reason_code' => $ac['tax_exemption_reason_code'] ?? null,
                    'tax_exemption_reason'      => $ac['tax_exemption_reason'] ?? null,
                ];
            }

            if ($ac['charge_indicator'] === true) {
                $chargeTotal = bcadd($chargeTotal, $ac['amount'], 2);
                $groups[$key]['taxable_amount'] = bcadd($groups[$key]['taxable_amount'], $ac['amount'], 2);
            } else {
                $allowanceTotal = bcadd($allowanceTotal, $ac['amount'], 2);
                $groups[$key]['taxable_amount'] = bcsub($groups[$key]['taxable_amount'], $ac['amount'], 2);
            }
        }

        $taxSubtotals = [];
        $totalTaxAmount = '0.00';

        foreach ($groups as $g) {
            $taxable = $g['taxable_amount'];
            $subTax = $this->round2(bcdiv(bcmul($taxable, $g['tax_percent'], 6), '100', 6));
            $totalTaxAmount = bcadd($totalTaxAmount, $subTax, 2);

            $taxSubtotals[] = [
                'taxable_amount'            => $taxable,
                'tax_amount'                => $subTax,
                'tax_category'              => $g['tax_category'],
                'tax_percent'               => $g['tax_percent'],
                'tax_exemption_reason_code' => $g['tax_exemption_reason_code'],
                'tax_exemption_reason'      => $g['tax_exemption_reason'],
            ];
        }

        $taxExclusive = bcadd(bcsub($lineExtensionTotal, $allowanceTotal, 2), $chargeTotal, 2);
        $taxInclusive = bcadd($taxExclusive, $totalTaxAmount, 2);

        return [
            $taxSubtotals,
            [
                'line_extension_amount'  => $lineExtensionTotal,
                'allowance_total_amount' => $allowanceTotal,
                'charge_total_amount'    => $chargeTotal,
                'tax_exclusive_amount'   => $taxExclusive,
                'tax_amount'             => $totalTaxAmount,
                'tax_inclusive_amount'   => $taxInclusive,
                'payable_amount'         => $taxInclusive,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function mapSupplier(
        ?Business $business,
        Branch $branch,
        ?ZatcaBranchConfig $branchConfig,
        array $overrides,
    ): array {
        $regName = trim((string) ($overrides['registration_name'] ?? $branchConfig?->organization_name ?? $business?->name ?? ''));
        $vatNumber = trim((string) ($overrides['vat_number'] ?? $branchConfig?->vat_number ?? $business?->tax_number ?? ''));
        $partyId = trim((string) ($overrides['party_id'] ?? $branchConfig?->crn ?? $business?->commercial_register ?? ''));
        $partyIdScheme = strtoupper(trim((string) ($overrides['party_id_scheme'] ?? 'CRN')));

        $street = trim((string) ($overrides['street_name'] ?? $branchConfig?->street_name ?? $branch->address ?? $business?->address ?? ''));
        $building = trim((string) ($overrides['building_number'] ?? $branchConfig?->building_number ?? ''));
        $plot = trim((string) ($overrides['plot_identification'] ?? $branchConfig?->plot_identification ?? ''));
        $subdivision = trim((string) ($overrides['city_subdivision_name'] ?? $branchConfig?->subdivision ?? ''));
        $city = trim((string) ($overrides['city_name'] ?? $branchConfig?->city_name ?? ''));
        $postalZone = trim((string) ($overrides['postal_zone'] ?? $branchConfig?->postal_zone ?? ''));
        $countryCode = strtoupper(trim((string) ($overrides['country_code'] ?? $branchConfig?->country_code ?? 'SA')));

        return [
            'registration_name'      => $regName,
            'vat_number'             => $vatNumber,
            'party_id'               => $partyId,
            'party_id_scheme'        => $partyIdScheme,
            'street_name'            => $street,
            'additional_street_name' => $overrides['additional_street_name'] ?? null,
            'building_number'        => $building,
            'plot_identification'    => $plot !== '' ? $plot : null,
            'city_subdivision_name'  => $subdivision,
            'city_name'              => $city,
            'postal_zone'            => $postalZone,
            'country_subentity'      => $overrides['country_subentity'] ?? null,
            'country_code'           => $countryCode !== '' ? $countryCode : 'SA',
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>|null
     */
    private function mapCustomer(?Contact $contact, array $overrides): ?array
    {
        if (! $contact && empty($overrides)) {
            return null;
        }

        $regName = trim((string) ($overrides['registration_name'] ?? $contact?->business_name ?? $contact?->name ?? ''));
        $vatNumber = trim((string) ($overrides['vat_number'] ?? $contact?->tax_number ?? ''));
        $partyId = trim((string) ($overrides['party_id'] ?? $contact?->custom_field1 ?? ''));
        $partyIdScheme = strtoupper(trim((string) ($overrides['party_id_scheme'] ?? ($partyId !== '' ? 'CRN' : ''))));

        $rawCountry = trim((string) ($overrides['country_code'] ?? $contact?->country ?? 'SA'));
        $countryCode = strlen($rawCountry) === 2 ? strtoupper($rawCountry) : 'SA';

        return [
            'registration_name'      => $regName !== '' ? $regName : null,
            'vat_number'             => $vatNumber !== '' ? $vatNumber : null,
            'party_id'               => $partyId !== '' ? $partyId : null,
            'party_id_scheme'        => $partyIdScheme !== '' ? $partyIdScheme : null,
            'street_name'            => trim((string) ($overrides['street_name'] ?? $contact?->address ?? '')) ?: null,
            'additional_street_name' => trim((string) ($overrides['additional_street_name'] ?? $contact?->address_line_2 ?? '')) ?: null,
            'building_number'        => trim((string) ($overrides['building_number'] ?? $contact?->custom_field2 ?? '')) ?: null,
            'plot_identification'    => trim((string) ($overrides['plot_identification'] ?? '')) ?: null,
            'city_subdivision_name'  => trim((string) ($overrides['city_subdivision_name'] ?? $contact?->custom_field3 ?? $contact?->state ?? '')) ?: null,
            'city_name'              => trim((string) ($overrides['city_name'] ?? $contact?->city ?? '')) ?: null,
            'postal_zone'            => trim((string) ($overrides['postal_zone'] ?? $contact?->zip_code ?? '')) ?: null,
            'country_subentity'      => trim((string) ($overrides['country_subentity'] ?? $contact?->state ?? '')) ?: null,
            'country_code'           => $countryCode,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $customerData
     * @param  array<string, mixed>  $context
     * @return array{0: string, 1: string}
     */
    private function determineInvoiceClassification(?Contact $contact, ?array $customerData, array $context): array
    {
        if (! empty($context['invoice_type'])) {
            $type = (string) $context['invoice_type'];
            if (! in_array($type, ['standard', 'simplified'], true)) {
                throw new InvalidArgumentException("نوع الفاتورة [{$type}] غير صالح (standard أو simplified).");
            }
            $defaultSub = $type === 'standard' ? '0100000' : '0200000';
            $subcode = (string) ($context['invoice_type_subcode'] ?? $defaultSub);

            return [$type, $subcode];
        }

        // Export customer (non-SA country) requires Standard B2B/Export invoice (0100100)
        $country = $customerData['country_code'] ?? 'SA';
        if ($country !== '' && $country !== 'SA') {
            return ['standard', (string) ($context['invoice_type_subcode'] ?? '0100100')];
        }

        // B2B VAT-registered customer (15-digit Saudi VAT) with address -> Standard (0100000)
        $buyerVat = (string) ($customerData['vat_number'] ?? $contact?->tax_number ?? '');
        if (preg_match('/^3\d{13}3$/', $buyerVat)) {
            return ['standard', (string) ($context['invoice_type_subcode'] ?? '0100000')];
        }

        return ['simplified', (string) ($context['invoice_type_subcode'] ?? '0200000')];
    }

    /**
     * @return array{0: string, 1: string, 2: ?string, 3: ?string}
     */
    private function resolveTaxMetadata(?Tax $tax, string $fallbackLineTaxAmount): array
    {
        if ($tax) {
            $cat = strtoupper(trim((string) ($tax->zatca_category_code ?: 'S')));
            if (! in_array($cat, self::ALLOWED_VAT_CATEGORIES, true)) {
                $cat = 'S';
            }
            $rate = $this->round2((string) $tax->rate);
            if (in_array($cat, ['Z', 'E', 'O'], true)) {
                $rate = '0.00';
            }

            $exemptCode = $cat === 'S' ? null : ($tax->zatca_exemption_reason_code ?: $this->defaultExemptionCode($cat));
            $exemptReason = $cat === 'S' ? null : ($tax->zatca_exemption_reason ?: $this->defaultExemptionReason($cat));

            return [$cat, $rate, $exemptCode, $exemptReason];
        }

        if (bccomp($this->round2($fallbackLineTaxAmount), '0.00', 2) > 0) {
            return ['S', '15.00', null, null];
        }

        return ['Z', '0.00', 'VATEX-SA-35', 'سلعة أو خدمة خاضعة لنسبة الصفر بالمائة'];
    }

    private function defaultExemptionCode(string $category): ?string
    {
        return match ($category) {
            'Z'     => 'VATEX-SA-35',
            'E'     => 'VATEX-SA-29',
            'O'     => 'VATEX-SA-OOS',
            default => null,
        };
    }

    private function defaultExemptionReason(string $category): ?string
    {
        return match ($category) {
            'Z'     => 'توريد خاضع لنسبة الصفر بالمائة وفق نظام ضريبة القيمة المضافة',
            'E'     => 'توريد معفى من ضريبة القيمة المضافة',
            'O'     => 'توريد خارج نطاق ضريبة القيمة المضافة',
            default => null,
        };
    }

    private function resolveUnitCode(?Unit $unit): string
    {
        if (! $unit) {
            return 'PCE';
        }

        foreach ([(string) $unit->symbol, (string) $unit->name] as $candidate) {
            $key = mb_strtolower(trim($candidate), 'UTF-8');
            if ($key !== '' && isset(self::UNIT_CODE_MAP[$key])) {
                return self::UNIT_CODE_MAP[$key];
            }
            if (preg_match('/^[A-Z0-9]{2,3}$/', strtoupper($key))) {
                return strtoupper($key);
            }
        }

        return 'PCE';
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function resolvePaymentMeansCode(SaleOrder $order, array $context): string
    {
        if (! empty($context['payment_means_code'])) {
            return (string) $context['payment_means_code'];
        }

        $firstPayment = $order->payments->first();
        $methodType = $firstPayment?->paymentMethod?->type;

        return match ($methodType) {
            'cash'    => '10',
            'bank'    => '42',
            'network' => '48',
            'check'   => '20',
            default   => ($order->payment_status === 'paid' ? '10' : '30'),
        };
    }

    private function assertReconcilesWithErpTotals(
        string $expectedTaxInclusive,
        string $expectedTaxAmount,
        string $actualTaxInclusive,
        string $actualTaxAmount,
        string $docLabel,
    ): void {
        $expTotal = $this->round2($expectedTaxInclusive);
        $expTax = $this->round2($expectedTaxAmount);

        $diffTotal = abs((float) bcsub($expTotal, $actualTaxInclusive, 2));
        $diffTax = abs((float) bcsub($expTax, $actualTaxAmount, 2));

        // Allow at most 0.01 SAR rounding tolerance when ERP stored 4-decimal intermediates
        if ($diffTotal > 0.01 || $diffTax > 0.01) {
            throw new DomainException(
                "تعارض محاسبي في مطابقة مستند ZATCA مع [{$docLabel}]: "
                . "إجمالي النظام ({$expTotal}) مقابل XML ({$actualTaxInclusive})، "
                . "وضريبة النظام ({$expTax}) مقابل XML ({$actualTaxAmount})."
            );
        }
    }

    private function taxBucketKey(string $category, string $percent, ?string $exemptionCode): string
    {
        return "{$category}|{$percent}|" . ($exemptionCode ?? '');
    }

    private function fmtQty(string $val): string
    {
        return $this->round4($val);
    }

    private function round2(string $val): string
    {
        return number_format(round((float) $val, 2, PHP_ROUND_HALF_UP), 2, '.', '');
    }

    private function round4(string $val): string
    {
        return number_format(round((float) $val, 4, PHP_ROUND_HALF_UP), 4, '.', '');
    }
}
