<?php

namespace App\Services\Zatca;

use App\Models\Branch;
use App\Models\ZatcaBranchConfig;
use App\Models\ZatcaEgsUnit;
use App\Models\Scopes\BranchScope;
use InvalidArgumentException;

final class ZatcaCsrData
{
    public const ALLOWED_PORTAL_MODES = ['developer', 'simulation', 'core'];
    public const ALLOWED_INVOICE_TYPES = ['1000', '0100', '1100'];

    public readonly string $commonName;
    public readonly string $serialNumber;
    public readonly string $organizationIdentifier;
    public readonly string $organizationUnitName;
    public readonly string $organizationName;
    public readonly string $countryName;
    public readonly string $invoiceType;
    public readonly string $locationAddress;
    public readonly string $businessCategory;
    public readonly string $portalMode;

    public function __construct(
        string $commonName,
        string $serialNumber,
        string $organizationIdentifier,
        string $organizationUnitName,
        string $organizationName,
        string $countryName,
        string $invoiceType,
        string $locationAddress,
        string $businessCategory,
        string $portalMode = 'developer',
    ) {
        $this->portalMode = self::validatePortalMode($portalMode);
        $this->commonName = self::sanitizeField('common_name', $commonName, 64);
        $this->serialNumber = self::validateEgsSerial($serialNumber, $this->portalMode);
        $this->organizationIdentifier = self::validateVatNumber($organizationIdentifier, $this->portalMode);
        $this->organizationUnitName = self::validateOrganizationUnit($organizationUnitName, $this->organizationIdentifier);
        $this->organizationName = self::sanitizeField('organization_name', $organizationName, 127);
        $this->countryName = self::validateCountry($countryName);
        $this->invoiceType = self::validateInvoiceType($invoiceType);
        $this->locationAddress = self::sanitizeField('location_address', $locationAddress, 255);
        $this->businessCategory = self::sanitizeField('business_category', $businessCategory, 127);

        if ($this->portalMode === 'core') {
            self::assertNoPlaceholderInProduction($this->commonName, 'common_name');
            self::assertNoPlaceholderInProduction($this->organizationName, 'organization_name');
            self::assertNoPlaceholderInProduction($this->locationAddress, 'location_address');
        }
    }

    /**
     * Build and validate CSR data directly from an EGS unit and explicit overrides,
     * falling back only to stored EGS csr_metadata, branch ZATCA config, and Business record.
     * Never injects fake or placeholder defaults.
     */
    public static function fromEgsUnit(ZatcaEgsUnit $unit, array $input = []): self
    {
        $unit->loadMissing('business');

        $branch = Branch::withoutGlobalScope(BranchScope::class)
            ->where('id', $unit->branch_id)
            ->where('business_id', $unit->business_id)
            ->first();

        if (! $branch) {
            throw new InvalidArgumentException('وحدة EGS غير مرتبطة بفرع صالح تابع لنفس المنشأة.');
        }

        $branchConfig = ZatcaBranchConfig::withoutGlobalScope(BranchScope::class)
            ->where('branch_id', $branch->id)
            ->first();

        $meta = is_array($unit->csr_metadata) ? $unit->csr_metadata : [];
        $business = $unit->business;

        $portalMode = (string) ($input['portal_mode'] ?? $unit->portal_mode ?? 'developer');
        $serialNumber = (string) ($input['serial_number'] ?? $input['egs_serial'] ?? $unit->egs_serial ?? '');
        $commonName = (string) ($input['common_name'] ?? $meta['common_name'] ?? $branchConfig?->common_name ?? '');
        $organizationIdentifier = (string) ($input['organization_identifier'] ?? $input['vat_number'] ?? $meta['organization_identifier'] ?? $branchConfig?->vat_number ?? $business?->tax_number ?? '');
        $organizationUnitName = (string) ($input['organization_unit_name'] ?? $input['organizational_unit'] ?? $meta['organization_unit_name'] ?? $branchConfig?->organizational_unit ?? $branch->name ?? '');
        $organizationName = (string) ($input['organization_name'] ?? $meta['organization_name'] ?? $branchConfig?->organization_name ?? $business?->name ?? '');
        $countryName = (string) ($input['country_name'] ?? $input['country_code'] ?? $meta['country_name'] ?? $branchConfig?->country_code ?? '');
        $invoiceType = (string) ($input['invoice_type'] ?? $meta['invoice_type'] ?? $unit->invoice_type_mask ?? $branchConfig?->invoice_type ?? '');
        $locationAddress = (string) ($input['location_address'] ?? $input['registered_address'] ?? $meta['location_address'] ?? $branchConfig?->registered_address ?? $branch->address ?? $business?->address ?? '');
        $businessCategory = (string) ($input['business_category'] ?? $meta['business_category'] ?? $branchConfig?->business_category ?? '');

        return new self(
            commonName: $commonName,
            serialNumber: $serialNumber,
            organizationIdentifier: $organizationIdentifier,
            organizationUnitName: $organizationUnitName,
            organizationName: $organizationName,
            countryName: $countryName,
            invoiceType: $invoiceType,
            locationAddress: $locationAddress,
            businessCategory: $businessCategory,
            portalMode: $portalMode,
        );
    }

    public function templateName(): string
    {
        $configured = config("zatca.environments.{$this->portalMode}.template_name");
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        return match ($this->portalMode) {
            'developer'  => 'TSTZATCA-Code-Signing',
            'simulation' => 'PREZATCA-Code-Signing',
            'core'       => 'ZATCA-Code-Signing',
            default      => throw new InvalidArgumentException("بيئة ZATCA غير مدعومة: {$this->portalMode}"),
        };
    }

    public function toMetadataArray(): array
    {
        return [
            'common_name'             => $this->commonName,
            'serial_number'           => $this->serialNumber,
            'organization_identifier' => $this->organizationIdentifier,
            'organization_unit_name'  => $this->organizationUnitName,
            'organization_name'       => $this->organizationName,
            'country_name'            => $this->countryName,
            'invoice_type'            => $this->invoiceType,
            'location_address'        => $this->locationAddress,
            'business_category'       => $this->businessCategory,
        ];
    }

    private static function validatePortalMode(string $mode): string
    {
        $trimmed = trim($mode);
        if (! in_array($trimmed, self::ALLOWED_PORTAL_MODES, true)) {
            throw new InvalidArgumentException("بيئة ZATCA غير صالحة ({$trimmed}). القيم المسموحة: developer, simulation, core.");
        }

        return $trimmed;
    }

    private static function sanitizeField(string $fieldName, string $value, int $maxLength): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            throw new InvalidArgumentException("حقل CSR الإلزامي [{$fieldName}] فارغ أو مفقود.");
        }

        if (preg_match('/[\x00-\x1F\x7F]/u', $trimmed)) {
            throw new InvalidArgumentException("حقل CSR [{$fieldName}] يحتوي على محارف تحكم غير مسموح بها.");
        }

        if (mb_strlen($trimmed, 'UTF-8') > $maxLength) {
            throw new InvalidArgumentException("حقل CSR [{$fieldName}] يتجاوز الطول الأقصى المسموح ({$maxLength} حرفاً).");
        }

        return $trimmed;
    }

    private static function validateEgsSerial(string $serial, string $portalMode): string
    {
        $clean = self::sanitizeField('serial_number', $serial, 191);

        // Official ZATCA EGS Serial Number format: 1-Provider|2-Model|3-UniqueSerial
        if (! preg_match('/^1-[^|]+?\|2-[^|]+?\|3-[^|]+$/u', $clean)) {
            throw new InvalidArgumentException(
                'صيغة الرقم التسلسلي لوحدة EGS غير مطابقة لمواصفات ZATCA (المطلوب: 1-Solution|2-Model|3-Serial).'
            );
        }

        if ($portalMode === 'core' && preg_match('/\b(TST|TEST|FAKE|DUMMY|DEMO)\b/i', $clean)) {
            throw new InvalidArgumentException('يُمنع استخدام رقم تسلسلي تجريبي أو وهمي لوحدة EGS في بيئة الإنتاج (core).');
        }

        return $clean;
    }

    private static function validateVatNumber(string $vatNumber, string $portalMode): string
    {
        $clean = self::sanitizeField('organization_identifier', $vatNumber, 15);

        if (! preg_match('/^3\d{13}3$/', $clean)) {
            throw new InvalidArgumentException(
                'الرقم الضريبي (Organization Identifier) يجب أن يتكون من 15 رقماً ويبدأ وينتهي بالرقم 3.'
            );
        }

        if ($portalMode === 'core' && in_array($clean, ['300000000000003', '399999999900003', '311111111111113'], true)) {
            throw new InvalidArgumentException('يُمنع استخدام رقم ضريبي افتراضي أو تجريبي في بيئة الإنتاج (core).');
        }

        return $clean;
    }

    private static function validateOrganizationUnit(string $ou, string $vatNumber): string
    {
        $clean = self::sanitizeField('organization_unit_name', $ou, 64);

        // Per ZATCA CSR spec: if 11th digit of VAT number (index 10) is '1' (VAT Group),
        // OU MUST be the 10-digit TIN of the group member.
        if (isset($vatNumber[10]) && $vatNumber[10] === '1' && ! preg_match('/^\d{10}$/', $clean)) {
            throw new InvalidArgumentException(
                'عند التسجيل كمجموعة ضريبية (الخانة 11 من الرقم الضريبي = 1)، يجب أن يكون حقل Organization Unit Name مكوناً من الرقم المميز TIN ذي الـ 10 أرقام.'
            );
        }

        return $clean;
    }

    private static function validateCountry(string $country): string
    {
        $clean = strtoupper(self::sanitizeField('country_name', $country, 2));
        if ($clean !== 'SA') {
            throw new InvalidArgumentException('رمز الدولة (Country Name) في شهادة ZATCA يجب أن يكون SA حصراً.');
        }

        return $clean;
    }

    private static function validateInvoiceType(string $invoiceType): string
    {
        $clean = self::sanitizeField('invoice_type', $invoiceType, 4);
        if (! in_array($clean, self::ALLOWED_INVOICE_TYPES, true)) {
            throw new InvalidArgumentException(
                'حقل نوع الفاتورة (Invoice Type) غير صالح؛ القيم الرسمية المعتمدة هي: 1000 (قياسية)، 0100 (مبسطة)، 1100 (كلاهما).'
            );
        }

        return $clean;
    }

    private static function assertNoPlaceholderInProduction(string $value, string $fieldName): void
    {
        if (preg_match('/^(test|tst|dummy|fake|demo|example)\b/i', $value)) {
            throw new InvalidArgumentException("يُمنع تمرير بيانات تجريبية أو وهمية في الحقل [{$fieldName}] داخل بيئة الإنتاج (core).");
        }
    }
}
