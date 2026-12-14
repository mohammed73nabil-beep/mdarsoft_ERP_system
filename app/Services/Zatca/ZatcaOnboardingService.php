<?php

namespace App\Services\Zatca;

use App\Models\Branch;
use App\Models\ZatcaEgsCertificate;
use App\Models\ZatcaEgsUnit;
use App\Models\Scopes\BranchScope;
use App\Services\Zatca\Exceptions\ZatcaApiException;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ZatcaOnboardingService
{
    public const ALLOWED_COMPLIANCE_CHECKS = [
        'standard_invoice',
        'standard_credit_note',
        'standard_debit_note',
        'simplified_invoice',
        'simplified_credit_note',
        'simplified_debit_note',
    ];

    public function __construct(
        private readonly ZatcaCryptoService $cryptoService,
        private readonly ZatcaApiClient $apiClient,
    ) {}

    /**
     * Stage A: Generate ECDSA secp256k1 keypair & CSR for the EGS unit, submit CSR + OTP
     * to ZATCA Compliance API, and store encrypted Private Key, BinarySecurityToken (csid),
     * Secret, and Request ID.
     */
    public function requestComplianceCsid(
        ZatcaEgsUnit $unit,
        string $otp,
        ZatcaCsrData|array $csrInput = [],
        ?int $expectedBusinessId = null,
        ?int $expectedBranchId = null,
        bool $forceResolveUncertain = false,
    ): ZatcaEgsCertificate {
        $this->assertUnitScopeIntegrity($unit, $expectedBusinessId, $expectedBranchId);
        $cleanOtp = $this->validateOtp($otp);

        $this->guardAgainstUncertainCertificate(
            unit: $unit,
            certType: ZatcaEgsCertificate::TYPE_COMPLIANCE,
            forceResolve: $forceResolveUncertain
        );

        $csrData = $csrInput instanceof ZatcaCsrData
            ? $csrInput
            : ZatcaCsrData::fromEgsUnit($unit, $csrInput);

        $this->assertCsrMatchesUnit($unit, $csrData);

        $generated = $this->cryptoService->generateCsr($csrData);

        // Persist encrypted private key & CSR in 'pending' (non-current) state BEFORE network call
        // so that if a network timeout occurs after ZATCA accepts the CSR, the private key is never lost.
        $pendingCert = ZatcaEgsCertificate::create([
            'egs_unit_id'           => $unit->id,
            'cert_type'             => ZatcaEgsCertificate::TYPE_COMPLIANCE,
            'portal_mode'           => $unit->portal_mode,
            'invoice_type_mask'     => $csrData->invoiceType,
            'status'                => ZatcaEgsCertificate::STATUS_PENDING,
            'csr'                   => $generated['csr_pem'],
            'private_key_encrypted' => $generated['private_key_pem'],
            'is_current'            => false,
        ]);

        try {
            $response = $this->apiClient->issueComplianceCsid(
                portalMode: $unit->portal_mode,
                csrBase64: $generated['csr_base64'],
                otp: $cleanOtp
            );
        } catch (ZatcaApiException $e) {
            if ($e->isNetworkOrUncertain) {
                $pendingCert->update([
                    'status'     => ZatcaEgsCertificate::STATUS_UNCERTAIN,
                    'last_error' => $e->getMessage(),
                ]);
                $unit->update(['onboarding_status' => ZatcaEgsUnit::STATUS_COMPLIANCE_UNCERTAIN]);
            } else {
                $pendingCert->update([
                    'status'     => ZatcaEgsCertificate::STATUS_FAILED,
                    'last_error' => $e->getMessage(),
                ]);
            }

            throw $e;
        }

        [$binarySecurityToken, $secret, $requestId] = $this->extractCsidResponseFields($response);

        return DB::transaction(function () use ($unit, $pendingCert, $csrData, $binarySecurityToken, $secret, $requestId): ZatcaEgsCertificate {
            $lockedUnit = ZatcaEgsUnit::where('id', $unit->id)->lockForUpdate()->firstOrFail();

            // Archive previous current compliance certificate(s) without deleting history
            ZatcaEgsCertificate::where('egs_unit_id', $lockedUnit->id)
                ->where('cert_type', ZatcaEgsCertificate::TYPE_COMPLIANCE)
                ->where('is_current', true)
                ->update([
                    'is_current' => false,
                    'status'     => ZatcaEgsCertificate::STATUS_SUPERSEDED,
                    'revoked_at' => now(),
                ]);

            $pendingCert->update([
                'csid'                    => $binarySecurityToken,
                'secret_encrypted'        => $secret,
                'request_id'              => $requestId,
                'status'                  => ZatcaEgsCertificate::STATUS_ACTIVE,
                'is_current'              => true,
                'compliance_checks'       => [],
                'compliance_completed_at' => null,
                'last_error'              => null,
                'expires_at'              => $this->extractCertificateExpiry($binarySecurityToken),
            ]);

            $lockedUnit->update([
                'onboarding_status' => ZatcaEgsUnit::STATUS_COMPLIANCE_ISSUED,
                'invoice_type_mask' => $csrData->invoiceType,
                'csr_metadata'      => $csrData->toMetadataArray(),
            ]);

            $unit->refresh();

            return $pendingCert->fresh();
        });
    }

    /**
     * Stage B: Submit a compliance invoice/credit-note/debit-note check to ZATCA
     * using the unit's current Compliance CSID, recording per-check status and errors.
     *
     * @param  array{invoiceHash: string, uuid: string, invoice: string}  $invoicePayload
     * @return array{
     *     check_type: string,
     *     passed: bool,
     *     all_required_passed: bool,
     *     remaining_checks: array<int, string>,
     *     response: array<string, mixed>
     * }
     */
    public function submitComplianceCheck(
        ZatcaEgsUnit $unit,
        string $checkType,
        array $invoicePayload,
        ?int $expectedBusinessId = null,
        ?int $expectedBranchId = null,
    ): array {
        $this->assertUnitScopeIntegrity($unit, $expectedBusinessId, $expectedBranchId);

        if (! in_array($checkType, self::ALLOWED_COMPLIANCE_CHECKS, true)) {
            throw new InvalidArgumentException("نوع فحص الامتثال غير مدعوم: {$checkType}");
        }

        foreach (['invoiceHash', 'uuid', 'invoice'] as $requiredField) {
            if (empty($invoicePayload[$requiredField]) || ! is_string($invoicePayload[$requiredField])) {
                throw new InvalidArgumentException("حقل فحص الامتثال [{$requiredField}] إلزامي.");
            }
        }

        $complianceCert = $this->resolveValidCurrentCertificate($unit, ZatcaEgsCertificate::TYPE_COMPLIANCE);

        try {
            $response = $this->apiClient->checkComplianceInvoice(
                portalMode: $unit->portal_mode,
                complianceCsid: (string) $complianceCert->csid,
                complianceSecret: (string) $complianceCert->secret_encrypted,
                payload: $invoicePayload
            );
        } catch (ZatcaApiException $e) {
            $checks = is_array($complianceCert->compliance_checks) ? $complianceCert->compliance_checks : [];
            $checks[$checkType] = [
                'passed'     => false,
                'uuid'       => $invoicePayload['uuid'],
                'errors'     => $e->zatcaErrors ?: [$e->getMessage()],
                'checked_at' => now()->toIso8601String(),
            ];

            $complianceCert->update([
                'compliance_checks'       => $checks,
                'compliance_completed_at' => null,
                'last_error'              => $e->getMessage(),
            ]);

            throw $e;
        }

        $passed = $this->evaluateComplianceCheckPassed($checkType, $response);
        $warnings = $response['validationResults']['warningMessages'] ?? [];
        $errors = $response['validationResults']['errorMessages'] ?? [];

        $checks = is_array($complianceCert->compliance_checks) ? $complianceCert->compliance_checks : [];
        $checks[$checkType] = [
            'passed'            => $passed,
            'uuid'              => $invoicePayload['uuid'],
            'reporting_status'  => $response['reportingStatus'] ?? null,
            'clearance_status'  => $response['clearanceStatus'] ?? null,
            'validation_status' => $response['validationResults']['status'] ?? null,
            'warnings'          => is_array($warnings) ? $warnings : [],
            'errors'            => is_array($errors) ? $errors : [],
            'checked_at'        => now()->toIso8601String(),
        ];

        $complianceCert->compliance_checks = $checks;
        $remaining = $this->missingComplianceChecks($complianceCert);
        $allPassed = empty($remaining);

        $complianceCert->update([
            'compliance_checks'       => $checks,
            'compliance_completed_at' => $allPassed ? ($complianceCert->compliance_completed_at ?? now()) : null,
            'last_error'              => $passed ? null : 'فشل التحقق الضريبي لفحص الامتثال: ' . $checkType,
        ]);

        if ($allPassed) {
            $unit->update(['onboarding_status' => ZatcaEgsUnit::STATUS_COMPLIANCE_PASSED]);
        } elseif ($unit->onboarding_status === ZatcaEgsUnit::STATUS_COMPLIANCE_PASSED) {
            $unit->update(['onboarding_status' => ZatcaEgsUnit::STATUS_COMPLIANCE_ISSUED]);
        }

        return [
            'check_type'          => $checkType,
            'passed'              => $passed,
            'all_required_passed' => $allPassed,
            'remaining_checks'    => $remaining,
            'response'            => $response,
        ];
    }

    /**
     * Stage C: Request Production CSID after verifying ALL required Compliance Checks
     * have passed for the unit's invoice_type_mask in the exact same environment.
     */
    public function requestProductionCsid(
        ZatcaEgsUnit $unit,
        ?int $expectedBusinessId = null,
        ?int $expectedBranchId = null,
        bool $forceResolveUncertain = false,
    ): ZatcaEgsCertificate {
        $this->assertUnitScopeIntegrity($unit, $expectedBusinessId, $expectedBranchId);

        $this->guardAgainstUncertainCertificate(
            unit: $unit,
            certType: ZatcaEgsCertificate::TYPE_PRODUCTION,
            forceResolve: $forceResolveUncertain
        );

        $complianceCert = $this->resolveValidCurrentCertificate($unit, ZatcaEgsCertificate::TYPE_COMPLIANCE);

        if (empty($complianceCert->request_id)) {
            throw new DomainException('شهادة الامتثال الحالية لا تحتوي على معرف طلب صالح (request_id).');
        }

        $missingChecks = $this->missingComplianceChecks($complianceCert);
        if (! empty($missingChecks)) {
            throw new DomainException(
                'لا يمكن إصدار شهادة الإنتاج (Production CSID) قبل اجتياز جميع فحوص الامتثال الإلزامية. الفحوص المتبقية: '
                . implode(', ', $missingChecks)
            );
        }

        $pendingProdCert = ZatcaEgsCertificate::create([
            'egs_unit_id'           => $unit->id,
            'cert_type'             => ZatcaEgsCertificate::TYPE_PRODUCTION,
            'portal_mode'           => $unit->portal_mode,
            'invoice_type_mask'     => $complianceCert->invoice_type_mask,
            'status'                => ZatcaEgsCertificate::STATUS_PENDING,
            'csr'                   => $complianceCert->csr,
            'private_key_encrypted' => $complianceCert->private_key_encrypted,
            'is_current'            => false,
        ]);

        try {
            $response = $this->apiClient->issueProductionCsid(
                portalMode: $unit->portal_mode,
                complianceCsid: (string) $complianceCert->csid,
                complianceSecret: (string) $complianceCert->secret_encrypted,
                complianceRequestId: (string) $complianceCert->request_id
            );
        } catch (ZatcaApiException $e) {
            if ($e->isNetworkOrUncertain) {
                $pendingProdCert->update([
                    'status'     => ZatcaEgsCertificate::STATUS_UNCERTAIN,
                    'last_error' => $e->getMessage(),
                ]);
                $unit->update(['onboarding_status' => ZatcaEgsUnit::STATUS_PRODUCTION_UNCERTAIN]);
            } else {
                $pendingProdCert->update([
                    'status'     => ZatcaEgsCertificate::STATUS_FAILED,
                    'last_error' => $e->getMessage(),
                ]);
            }

            throw $e;
        }

        [$binarySecurityToken, $secret, $requestId] = $this->extractCsidResponseFields($response);

        return DB::transaction(function () use ($unit, $pendingProdCert, $binarySecurityToken, $secret, $requestId): ZatcaEgsCertificate {
            $lockedUnit = ZatcaEgsUnit::where('id', $unit->id)->lockForUpdate()->firstOrFail();

            ZatcaEgsCertificate::where('egs_unit_id', $lockedUnit->id)
                ->where('cert_type', ZatcaEgsCertificate::TYPE_PRODUCTION)
                ->where('is_current', true)
                ->update([
                    'is_current' => false,
                    'status'     => ZatcaEgsCertificate::STATUS_SUPERSEDED,
                    'revoked_at' => now(),
                ]);

            $pendingProdCert->update([
                'csid'             => $binarySecurityToken,
                'secret_encrypted' => $secret,
                'request_id'       => $requestId,
                'status'           => ZatcaEgsCertificate::STATUS_ACTIVE,
                'is_current'       => true,
                'last_error'       => null,
                'expires_at'       => $this->extractCertificateExpiry($binarySecurityToken),
            ]);

            $lockedUnit->update([
                'onboarding_status' => ZatcaEgsUnit::STATUS_ACTIVE,
            ]);

            $unit->refresh();

            return $pendingProdCert->fresh();
        });
    }

    /**
     * Renew Production CSID (PATCH /production/csids) by generating a fresh keypair & CSR
     * while archiving and retaining all previous Production certificates and keys.
     */
    public function renewProductionCsid(
        ZatcaEgsUnit $unit,
        string $otp,
        ZatcaCsrData|array $csrInput = [],
        ?int $expectedBusinessId = null,
        ?int $expectedBranchId = null,
        bool $forceResolveUncertain = false,
    ): ZatcaEgsCertificate {
        $this->assertUnitScopeIntegrity($unit, $expectedBusinessId, $expectedBranchId);
        $cleanOtp = $this->validateOtp($otp);

        $this->guardAgainstUncertainCertificate(
            unit: $unit,
            certType: ZatcaEgsCertificate::TYPE_PRODUCTION,
            forceResolve: $forceResolveUncertain
        );

        $currentProdCert = $this->resolveValidCurrentCertificate($unit, ZatcaEgsCertificate::TYPE_PRODUCTION);

        $csrData = $csrInput instanceof ZatcaCsrData
            ? $csrInput
            : ZatcaCsrData::fromEgsUnit($unit, $csrInput);

        $this->assertCsrMatchesUnit($unit, $csrData);

        $generated = $this->cryptoService->generateCsr($csrData);

        $pendingRenewalCert = ZatcaEgsCertificate::create([
            'egs_unit_id'           => $unit->id,
            'cert_type'             => ZatcaEgsCertificate::TYPE_PRODUCTION,
            'portal_mode'           => $unit->portal_mode,
            'invoice_type_mask'     => $csrData->invoiceType,
            'status'                => ZatcaEgsCertificate::STATUS_PENDING,
            'csr'                   => $generated['csr_pem'],
            'private_key_encrypted' => $generated['private_key_pem'],
            'is_current'            => false,
        ]);

        try {
            $response = $this->apiClient->renewProductionCsid(
                portalMode: $unit->portal_mode,
                currentProductionCsid: (string) $currentProdCert->csid,
                currentProductionSecret: (string) $currentProdCert->secret_encrypted,
                newCsrBase64: $generated['csr_base64'],
                otp: $cleanOtp
            );
        } catch (ZatcaApiException $e) {
            if ($e->isNetworkOrUncertain) {
                $pendingRenewalCert->update([
                    'status'     => ZatcaEgsCertificate::STATUS_UNCERTAIN,
                    'last_error' => $e->getMessage(),
                ]);
                $unit->update(['onboarding_status' => ZatcaEgsUnit::STATUS_RENEWAL_UNCERTAIN]);
            } else {
                $pendingRenewalCert->update([
                    'status'     => ZatcaEgsCertificate::STATUS_FAILED,
                    'last_error' => $e->getMessage(),
                ]);
            }

            throw $e;
        }

        [$binarySecurityToken, $secret, $requestId] = $this->extractCsidResponseFields($response);

        return DB::transaction(function () use ($unit, $pendingRenewalCert, $csrData, $binarySecurityToken, $secret, $requestId): ZatcaEgsCertificate {
            $lockedUnit = ZatcaEgsUnit::where('id', $unit->id)->lockForUpdate()->firstOrFail();

            // Archive previous current production certificate without deleting it
            ZatcaEgsCertificate::where('egs_unit_id', $lockedUnit->id)
                ->where('cert_type', ZatcaEgsCertificate::TYPE_PRODUCTION)
                ->where('is_current', true)
                ->update([
                    'is_current' => false,
                    'status'     => ZatcaEgsCertificate::STATUS_SUPERSEDED,
                    'revoked_at' => now(),
                ]);

            $pendingRenewalCert->update([
                'csid'             => $binarySecurityToken,
                'secret_encrypted' => $secret,
                'request_id'       => $requestId,
                'status'           => ZatcaEgsCertificate::STATUS_ACTIVE,
                'is_current'       => true,
                'last_error'       => null,
                'expires_at'       => $this->extractCertificateExpiry($binarySecurityToken),
            ]);

            $lockedUnit->update([
                'onboarding_status' => ZatcaEgsUnit::STATUS_ACTIVE,
                'invoice_type_mask' => $csrData->invoiceType,
                'csr_metadata'      => $csrData->toMetadataArray(),
            ]);

            $unit->refresh();

            return $pendingRenewalCert->fresh();
        });
    }

    /**
     * Return required compliance check keys for a 4-bit invoice type mask.
     *
     * @return array<int, string>
     */
    public function requiredComplianceChecks(string $invoiceTypeMask): array
    {
        $configured = config("zatca.compliance_checks_by_mask.{$invoiceTypeMask}");
        if (is_array($configured) && ! empty($configured)) {
            return array_values($configured);
        }

        return match ($invoiceTypeMask) {
            '1000'  => ['standard_invoice', 'standard_credit_note', 'standard_debit_note'],
            '0100'  => ['simplified_invoice', 'simplified_credit_note', 'simplified_debit_note'],
            '1100'  => self::ALLOWED_COMPLIANCE_CHECKS,
            default => throw new InvalidArgumentException("قناع نوع الفاتورة غير صالح: {$invoiceTypeMask}"),
        };
    }

    /**
     * @return array<int, string>
     */
    public function missingComplianceChecks(ZatcaEgsCertificate $complianceCert): array
    {
        $required = $this->requiredComplianceChecks($complianceCert->invoice_type_mask ?: '1100');
        $recorded = is_array($complianceCert->compliance_checks) ? $complianceCert->compliance_checks : [];

        $missing = [];
        foreach ($required as $checkKey) {
            if (empty($recorded[$checkKey]['passed']) || $recorded[$checkKey]['passed'] !== true) {
                $missing[] = $checkKey;
            }
        }

        return $missing;
    }

    public function hasPassedAllComplianceChecks(ZatcaEgsCertificate $complianceCert): bool
    {
        return empty($this->missingComplianceChecks($complianceCert));
    }

    /**
     * Retrieve the active certificate for a unit while strictly enforcing
     * business/branch scope and environment (portal_mode) isolation.
     */
    public function resolveValidCurrentCertificate(
        ZatcaEgsUnit $unit,
        string $certType,
        ?int $expectedBusinessId = null,
        ?int $expectedBranchId = null,
    ): ZatcaEgsCertificate {
        $this->assertUnitScopeIntegrity($unit, $expectedBusinessId, $expectedBranchId);

        $cert = ZatcaEgsCertificate::where('egs_unit_id', $unit->id)
            ->where('cert_type', $certType)
            ->where('is_current', true)
            ->first();

        if (! $cert || $cert->status !== ZatcaEgsCertificate::STATUS_ACTIVE) {
            throw new DomainException("لا توجد شهادة [{$certType}] حالية نشطة لوحدة EGS رقم [{$unit->id}].");
        }

        if ($cert->portal_mode !== $unit->portal_mode) {
            throw new DomainException(
                "رفض أمني: الشهادة الحالية صادرة لبيئة [{$cert->portal_mode}] ولا يجوز استخدامها مع وحدة EGS في بيئة [{$unit->portal_mode}]."
            );
        }

        if (empty($cert->csid) || empty($cert->secret_encrypted)) {
            throw new DomainException("بيانات اعتماد الشهادة [{$certType}] غير مكتملة.");
        }

        return $cert;
    }

    private function assertUnitScopeIntegrity(
        ZatcaEgsUnit $unit,
        ?int $expectedBusinessId = null,
        ?int $expectedBranchId = null,
    ): void {
        if (! $unit->exists) {
            throw new InvalidArgumentException('وحدة EGS غير محفوظة في قاعدة البيانات.');
        }

        if (! $unit->is_active) {
            throw new DomainException('وحدة EGS معطّلة ولا يمكن تنفيذ عمليات تسجيل أو تجديد عليها.');
        }

        if ($expectedBusinessId !== null && (int) $unit->business_id !== $expectedBusinessId) {
            throw new DomainException('رفض عزل المنشآت: وحدة EGS لا تتبع المنشأة الحالية.');
        }

        if ($expectedBranchId !== null && (int) $unit->branch_id !== $expectedBranchId) {
            throw new DomainException('رفض عزل الفروع: وحدة EGS لا تتبع الفرع المحدد.');
        }

        $validBranch = Branch::withoutGlobalScope(BranchScope::class)
            ->where('id', $unit->branch_id)
            ->where('business_id', $unit->business_id)
            ->exists();

        if (! $validBranch) {
            throw new DomainException('تعارض في سلامة البيانات: فرع وحدة EGS لا يتبع نفس المنشأة.');
        }
    }

    private function assertCsrMatchesUnit(ZatcaEgsUnit $unit, ZatcaCsrData $csrData): void
    {
        if ($csrData->portalMode !== $unit->portal_mode) {
            throw new DomainException(
                "رفض خلط البيئات: بيانات CSR مجهزة لبيئة [{$csrData->portalMode}] بينما وحدة EGS مضبوطة على بيئة [{$unit->portal_mode}]."
            );
        }

        if ($csrData->serialNumber !== $unit->egs_serial) {
            throw new DomainException(
                'الرقم التسلسلي داخل CSR لا يطابق الرقم التسلسلي المسجل لوحدة EGS.'
            );
        }
    }

    private function guardAgainstUncertainCertificate(
        ZatcaEgsUnit $unit,
        string $certType,
        bool $forceResolve,
    ): void {
        $uncertain = ZatcaEgsCertificate::where('egs_unit_id', $unit->id)
            ->where('cert_type', $certType)
            ->where('status', ZatcaEgsCertificate::STATUS_UNCERTAIN)
            ->first();

        if (! $uncertain) {
            return;
        }

        if (! $forceResolve) {
            throw new DomainException(
                "توجد محاولة شهادة [{$certType}] سابقة بحالة غير مؤكدة (uncertain) نتيجة انقطاع اتصال؛ يُمنع إعادة الإرسال التلقائي لتفادي فقدان تزامن المفتاح أو استهلاك OTP."
            );
        }

        $uncertain->update([
            'status'     => ZatcaEgsCertificate::STATUS_REVOKED,
            'revoked_at' => now(),
        ]);
    }

    private function validateOtp(string $otp): string
    {
        $clean = trim($otp);
        if (! preg_match('/^\d{6}$/', $clean)) {
            throw new InvalidArgumentException('رمز التحقق لمرة واحدة (OTP) الخاص ببوابة فاتورة ZATCA يجب أن يتكون من 6 أرقام.');
        }

        return $clean;
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array{0: string, 1: string, 2: string}
     */
    private function extractCsidResponseFields(array $response): array
    {
        $token = trim((string) ($response['binarySecurityToken'] ?? ''));
        $secret = trim((string) ($response['secret'] ?? ''));
        $requestId = trim((string) ($response['requestID'] ?? $response['requestId'] ?? ''));

        if ($token === '' || $secret === '' || $requestId === '') {
            throw new ZatcaApiException(
                message: 'استجابة بوابة ZATCA غير مكتملة (ينقصها binarySecurityToken أو secret أو requestID).',
                httpStatus: 502,
                isNetworkOrUncertain: false
            );
        }

        return [$token, $secret, $requestId];
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function evaluateComplianceCheckPassed(string $checkType, array $response): bool
    {
        $validationStatus = strtoupper((string) ($response['validationResults']['status'] ?? ''));
        if ($validationStatus === 'ERROR') {
            return false;
        }

        if (str_starts_with($checkType, 'standard_')) {
            return strtoupper((string) ($response['clearanceStatus'] ?? '')) === 'CLEARED';
        }

        return strtoupper((string) ($response['reportingStatus'] ?? '')) === 'REPORTED';
    }

    private function extractCertificateExpiry(string $binarySecurityToken): ?Carbon
    {
        $decoded = base64_decode($binarySecurityToken, true);
        $candidateBody = ($decoded !== false && $decoded !== '' && preg_match('/^[A-Za-z0-9+\/=\r\n]+$/', $decoded))
            ? trim($decoded)
            : trim($binarySecurityToken);

        $pem = str_contains($candidateBody, 'BEGIN CERTIFICATE')
            ? $candidateBody
            : "-----BEGIN CERTIFICATE-----\n" . chunk_split(preg_replace('/\s+/', '', $candidateBody), 64, "\n") . '-----END CERTIFICATE-----';

        $parsed = @openssl_x509_parse($pem);
        if (is_array($parsed) && ! empty($parsed['validTo_time_t'])) {
            return Carbon::createFromTimestamp((int) $parsed['validTo_time_t']);
        }

        return null;
    }
}
