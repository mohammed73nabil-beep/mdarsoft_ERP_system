<?php

namespace App\Services\Zatca;

final class ZatcaInvoiceData
{
    /**
     * @param  array{
     *     registration_name: string,
     *     vat_number: string,
     *     party_id: string,
     *     party_id_scheme: string,
     *     street_name: string,
     *     additional_street_name?: ?string,
     *     building_number: string,
     *     plot_identification?: ?string,
     *     city_subdivision_name: string,
     *     city_name: string,
     *     postal_zone: string,
     *     country_subentity?: ?string,
     *     country_code: string
     * }  $supplier
     * @param  array{
     *     registration_name?: ?string,
     *     vat_number?: ?string,
     *     party_id?: ?string,
     *     party_id_scheme?: ?string,
     *     street_name?: ?string,
     *     additional_street_name?: ?string,
     *     building_number?: ?string,
     *     plot_identification?: ?string,
     *     city_subdivision_name?: ?string,
     *     city_name?: ?string,
     *     postal_zone?: ?string,
     *     country_subentity?: ?string,
     *     country_code?: ?string
     * }|null  $customer
     * @param  array<int, array{
     *     id: string,
     *     name: string,
     *     sku?: ?string,
     *     quantity: string,
     *     unit_code: string,
     *     unit_price: string,
     *     base_quantity: string,
     *     allowance_amount: string,
     *     allowance_reason?: ?string,
     *     charge_amount: string,
     *     charge_reason?: ?string,
     *     line_extension_amount: string,
     *     tax_category: string,
     *     tax_percent: string,
     *     tax_exemption_reason_code?: ?string,
     *     tax_exemption_reason?: ?string,
     *     tax_amount: string,
     *     rounding_amount: string
     * }>  $lines
     * @param  array<int, array{
     *     charge_indicator: bool,
     *     reason: string,
     *     amount: string,
     *     tax_category: string,
     *     tax_percent: string,
     *     tax_exemption_reason_code?: ?string,
     *     tax_exemption_reason?: ?string
     * }>  $allowanceCharges
     * @param  array<int, array{
     *     taxable_amount: string,
     *     tax_amount: string,
     *     tax_category: string,
     *     tax_percent: string,
     *     tax_exemption_reason_code?: ?string,
     *     tax_exemption_reason?: ?string
     * }>  $taxSubtotals
     */
    public function __construct(
        public readonly string $invoiceNumber,
        public readonly string $uuid,
        public readonly string $issueDate,
        public readonly string $issueTime,
        public readonly string $invoiceType, // 'standard' | 'simplified'
        public readonly string $invoiceTypeCode, // '388' | '381' | '383'
        public readonly string $invoiceTypeSubcode, // '0100000' | '0200000' (7 chars)
        public readonly string $documentCurrencyCode,
        public readonly string $taxCurrencyCode,
        public readonly int $icv,
        public readonly string $pih,
        public readonly array $supplier,
        public readonly ?array $customer,
        public readonly array $lines,
        public readonly array $allowanceCharges,
        public readonly array $taxSubtotals,
        public readonly string $lineExtensionAmount,
        public readonly string $taxExclusiveAmount,
        public readonly string $taxAmount,
        public readonly string $taxInclusiveAmount,
        public readonly string $allowanceTotalAmount,
        public readonly string $chargeTotalAmount,
        public readonly string $prepaidAmount,
        public readonly string $payableAmount,
        public readonly string $paymentMeansCode = '10',
        public readonly ?string $instructionNote = null,
        public readonly ?string $billingReferenceId = null,
        public readonly ?string $actualDeliveryDate = null,
        public readonly ?string $note = null,
        public readonly ?string $qrCode = null,
        public readonly ?string $sourceDocumentType = null,
        public readonly ?int $sourceDocumentId = null,
    ) {}

    public function isStandard(): bool
    {
        return $this->invoiceType === 'standard' || str_starts_with($this->invoiceTypeSubcode, '01');
    }

    public function isSimplified(): bool
    {
        return $this->invoiceType === 'simplified' || str_starts_with($this->invoiceTypeSubcode, '02');
    }

    public function isCreditOrDebitNote(): bool
    {
        return in_array($this->invoiceTypeCode, ['381', '383'], true);
    }

    public function issueTimestampIso(): string
    {
        $cleanTime = rtrim($this->issueTime, 'Z');

        return "{$this->issueDate}T{$cleanTime}";
    }

    public function withChainAndIdentity(int $icv, string $pih, ?string $uuid = null): self
    {
        return new self(
            invoiceNumber: $this->invoiceNumber,
            uuid: $uuid ?? $this->uuid,
            issueDate: $this->issueDate,
            issueTime: $this->issueTime,
            invoiceType: $this->invoiceType,
            invoiceTypeCode: $this->invoiceTypeCode,
            invoiceTypeSubcode: $this->invoiceTypeSubcode,
            documentCurrencyCode: $this->documentCurrencyCode,
            taxCurrencyCode: $this->taxCurrencyCode,
            icv: $icv,
            pih: $pih,
            supplier: $this->supplier,
            customer: $this->customer,
            lines: $this->lines,
            allowanceCharges: $this->allowanceCharges,
            taxSubtotals: $this->taxSubtotals,
            lineExtensionAmount: $this->lineExtensionAmount,
            taxExclusiveAmount: $this->taxExclusiveAmount,
            taxAmount: $this->taxAmount,
            taxInclusiveAmount: $this->taxInclusiveAmount,
            allowanceTotalAmount: $this->allowanceTotalAmount,
            chargeTotalAmount: $this->chargeTotalAmount,
            prepaidAmount: $this->prepaidAmount,
            payableAmount: $this->payableAmount,
            paymentMeansCode: $this->paymentMeansCode,
            instructionNote: $this->instructionNote,
            billingReferenceId: $this->billingReferenceId,
            actualDeliveryDate: $this->actualDeliveryDate,
            note: $this->note,
            qrCode: $this->qrCode,
            sourceDocumentType: $this->sourceDocumentType,
            sourceDocumentId: $this->sourceDocumentId,
        );
    }
}
