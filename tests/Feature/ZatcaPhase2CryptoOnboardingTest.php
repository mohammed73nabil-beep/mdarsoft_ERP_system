<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\ZatcaEgsCertificate;
use App\Models\ZatcaEgsUnit;
use App\Services\Zatca\Exceptions\ZatcaApiException;
use App\Services\Zatca\ZatcaApiClient;
use App\Services\Zatca\ZatcaCryptoService;
use App\Services\Zatca\ZatcaCsrData;
use App\Services\Zatca\ZatcaOnboardingService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class ZatcaPhase2CryptoOnboardingTest extends TestCase
{
    use RefreshDatabase;

    private ZatcaCryptoService $cryptoService;
    private ZatcaOnboardingService $onboardingService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cryptoService = app(ZatcaCryptoService::class);
        $this->onboardingService = app(ZatcaOnboardingService::class);
    }

    /**
     * @return array{0: Business, 1: Branch, 2: ZatcaEgsUnit}
     */
    private function createTestEgsUnit(
        string $serial = '1-EliteERP|2-V2|3-EGS-0001',
        string $portalMode = 'developer',
        string $invoiceMask = '1100',
        string $businessName = 'شركة النخبة للاتصالات والتقنية',
        string $vatNumber = '310122393500003',
    ): array {
        $business = Business::create([
            'name'       => $businessName,
            'tax_number' => $vatNumber,
            'address'    => 'الرياض - حي العليا - مبنى 4210',
        ]);

        $branch = Branch::create([
            'business_id' => $business->id,
            'name'        => 'الفرع الرئيسي',
            'code'        => 'BR-' . Str::upper(Str::random(5)),
            'address'     => 'الرياض - شارع العليا العام 4210',
            'is_active'   => true,
        ]);

        $unit = ZatcaEgsUnit::create([
            'business_id'       => $business->id,
            'branch_id'         => $branch->id,
            'name'              => 'كاشير الفرع الرئيسي 1',
            'egs_serial'        => $serial,
            'portal_mode'       => $portalMode,
            'invoice_type_mask' => $invoiceMask,
            'is_active'         => true,
        ]);

        return [$business, $branch, $unit];
    }

    /**
     * @return array<string, string>
     */
    private function validCsrOverrides(
        string $serial = '1-EliteERP|2-V2|3-EGS-0001',
        string $portalMode = 'developer',
        string $invoiceType = '1100',
    ): array {
        return [
            'common_name'             => 'EGS-ELITE-310122393500003',
            'serial_number'           => $serial,
            'organization_identifier' => '310122393500003',
            'organization_unit_name'  => 'الفرع الرئيسي',
            'organization_name'       => 'شركة النخبة للاتصالات والتقنية',
            'country_name'            => 'SA',
            'invoice_type'            => $invoiceType,
            'location_address'        => 'الرياض - شارع العليا العام 4210',
            'business_category'       => 'تجارة الأجهزة الإلكترونية والاتصالات',
            'portal_mode'             => $portalMode,
        ];
    }

    public function test_1_generates_valid_secp256k1_keypair(): void
    {
        $pair = $this->cryptoService->generateKeyPair();

        $this->assertSame('secp256k1', $pair['curve']);
        $this->assertStringContainsString('-----BEGIN PRIVATE KEY-----', $pair['private_key_pem']);
        $this->assertStringContainsString('-----BEGIN PUBLIC KEY-----', $pair['public_key_pem']);

        $pkey = openssl_pkey_get_private($pair['private_key_pem']);
        $this->assertNotFalse($pkey);

        $details = openssl_pkey_get_details($pkey);
        $this->assertIsArray($details);
        $this->assertSame(OPENSSL_KEYTYPE_EC, $details['type']);
        $this->assertSame('secp256k1', $details['ec']['curve_name']);
        $this->assertSame($pair['public_key_pem'], $details['key']);
    }

    public function test_2_generates_valid_zatca_csr_matching_official_fields_and_environment_templates(): void
    {
        $expectedTemplates = [
            'developer'  => 'TSTZATCA-Code-Signing',
            'simulation' => 'PREZATCA-Code-Signing',
            'core'       => 'ZATCA-Code-Signing',
        ];

        foreach ($expectedTemplates as $mode => $expectedTemplate) {
            $csrData = new ZatcaCsrData(
                commonName: 'ELITE-POS-310122393500003',
                serialNumber: '1-EliteERP|2-V2|3-UNIT-' . strtoupper($mode),
                organizationIdentifier: '310122393500003',
                organizationUnitName: 'فرع الرياض الأول',
                organizationName: 'شركة النخبة للاتصالات والتقنية',
                countryName: 'SA',
                invoiceType: '1100',
                locationAddress: 'الرياض - حي العليا 4210',
                businessCategory: 'تجارة الإلكترونيات',
                portalMode: $mode,
            );

            $result = $this->cryptoService->generateCsr($csrData);

            $this->assertSame($expectedTemplate, $result['template_name']);
            $this->assertSame($result['csr_pem'], base64_decode($result['csr_base64'], true));
            $this->assertTrue($result['verification']['valid']);
            $this->assertTrue($result['verification']['public_key_matches']);
            $this->assertTrue($result['verification']['template_oid_present']);
            $this->assertTrue($result['verification']['san_oid_present']);
            $this->assertSame('SA', $result['verification']['subject']['C']);
            $this->assertSame('فرع الرياض الأول', $result['verification']['subject']['OU']);
            $this->assertSame('شركة النخبة للاتصالات والتقنية', $result['verification']['subject']['O']);
            $this->assertSame('ELITE-POS-310122393500003', $result['verification']['subject']['CN']);
        }
    }

    public function test_3_rejects_incomplete_or_invalid_csr_data_and_production_placeholders(): void
    {
        // Missing/empty mandatory field
        try {
            new ZatcaCsrData('', '1-Elite|2-V2|3-01', '310122393500003', 'Main', 'Org', 'SA', '1100', 'Riyadh', 'Retail');
            $this->fail('Expected exception for empty common_name.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('common_name', $e->getMessage());
        }

        // Invalid VAT number (does not start/end with 3 or wrong length)
        try {
            new ZatcaCsrData('CN-1', '1-Elite|2-V2|3-01', '123456789012345', 'Main', 'Org', 'SA', '1100', 'Riyadh', 'Retail');
            $this->fail('Expected exception for invalid VAT number.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('الرقم الضريبي', $e->getMessage());
        }

        // Invalid EGS serial format
        try {
            new ZatcaCsrData('CN-1', 'INVALID-SERIAL-01', '310122393500003', 'Main', 'Org', 'SA', '1100', 'Riyadh', 'Retail');
            $this->fail('Expected exception for invalid EGS serial.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('1-Solution|2-Model|3-Serial', $e->getMessage());
        }

        // VAT Group (11th digit = '1') requires 10-digit TIN in Organization Unit Name
        try {
            new ZatcaCsrData('CN-1', '1-Elite|2-V2|3-01', '310122393510003', 'الفرع الرئيسي', 'Org', 'SA', '1100', 'Riyadh', 'Retail');
            $this->fail('Expected exception when VAT Group OU is not 10-digit TIN.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('TIN', $e->getMessage());
        }

        // Valid VAT Group with 10-digit TIN in OU succeeds
        $vatGroupDto = new ZatcaCsrData('CN-1', '1-Elite|2-V2|3-01', '310122393510003', '3101223935', 'Org', 'SA', '1100', 'Riyadh', 'Retail');
        $this->assertSame('3101223935', $vatGroupDto->organizationUnitName);

        // Non-SA country rejected
        try {
            new ZatcaCsrData('CN-1', '1-Elite|2-V2|3-01', '310122393500003', 'Main', 'Org', 'AE', '1100', 'Dubai', 'Retail');
            $this->fail('Expected exception for non-SA country.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('SA', $e->getMessage());
        }

        // Dummy/placeholder data rejected in Production (core)
        $this->expectException(InvalidArgumentException::class);
        new ZatcaCsrData('TST-886431145', '1-TST|2-TST|3-01', '300000000000003', 'Main', 'Test Co', 'SA', '1100', 'Riyadh', 'Retail', 'core');
    }

    public function test_4_and_5_encrypts_private_key_csid_and_secret_at_rest_and_hides_from_serialization(): void
    {
        Http::fake([
            '*/compliance' => Http::response([
                'requestID'           => 9988776655,
                'dispositionMessage'  => 'ISSUED',
                'binarySecurityToken' => 'MIID3TCCAsWgAwIBAgIGAZMOCKCSIDTOKEN==',
                'secret'              => 'SUPER-SECRET-ZATCA-API-PASS-2026',
                'errors'              => null,
            ], 200),
        ]);

        [, , $unit] = $this->createTestEgsUnit();
        $cert = $this->onboardingService->requestComplianceCsid(
            unit: $unit,
            otp: '123456',
            csrInput: $this->validCsrOverrides($unit->egs_serial)
        );

        // Raw database values MUST be encrypted ciphertexts, never plaintext
        $rawRow = DB::table('zatca_egs_certificates')->where('id', $cert->id)->first();
        $this->assertNotNull($rawRow);

        $this->assertStringNotContainsString('BEGIN PRIVATE KEY', (string) $rawRow->private_key_encrypted);
        $this->assertNotSame($cert->private_key_encrypted, $rawRow->private_key_encrypted);
        $this->assertStringContainsString('-----BEGIN PRIVATE KEY-----', $cert->private_key_encrypted);

        $this->assertNotSame('MIID3TCCAsWgAwIBAgIGAZMOCKCSIDTOKEN==', $rawRow->csid);
        $this->assertStringNotContainsString('MIID3TCCAsWgAwIBAgIGAZMOCKCSIDTOKEN==', (string) $rawRow->csid);
        $this->assertSame('MIID3TCCAsWgAwIBAgIGAZMOCKCSIDTOKEN==', $cert->csid);

        $this->assertNotSame('SUPER-SECRET-ZATCA-API-PASS-2026', $rawRow->secret_encrypted);
        $this->assertStringNotContainsString('SUPER-SECRET-ZATCA-API-PASS-2026', (string) $rawRow->secret_encrypted);
        $this->assertSame('SUPER-SECRET-ZATCA-API-PASS-2026', $cert->secret_encrypted);

        // Model serialization (toArray / toJson) MUST hide private key, csid, and secret
        $serializedArray = $cert->toArray();
        $serializedJson = $cert->toJson();

        $this->assertArrayNotHasKey('private_key_encrypted', $serializedArray);
        $this->assertArrayNotHasKey('csid', $serializedArray);
        $this->assertArrayNotHasKey('secret_encrypted', $serializedArray);

        $this->assertStringNotContainsString('BEGIN PRIVATE KEY', $serializedJson);
        $this->assertStringNotContainsString('MIID3TCCAsWgAwIBAgIGAZMOCKCSIDTOKEN==', $serializedJson);
        $this->assertStringNotContainsString('SUPER-SECRET-ZATCA-API-PASS-2026', $serializedJson);
    }

    public function test_6_and_7_requests_compliance_csid_via_http_fake_and_saves_request_id(): void
    {
        Http::fake([
            'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal/compliance' => Http::response([
                'requestID'           => 173400112233,
                'dispositionMessage'  => 'ISSUED',
                'binarySecurityToken' => 'CCSID-TOKEN-DEV-001',
                'secret'              => 'CCSID-SECRET-DEV-001',
            ], 200),
        ]);

        [$business, $branch, $unit] = $this->createTestEgsUnit();

        $cert = $this->onboardingService->requestComplianceCsid(
            unit: $unit,
            otp: '654321',
            csrInput: $this->validCsrOverrides($unit->egs_serial),
            expectedBusinessId: $business->id,
            expectedBranchId: $branch->id,
        );

        Http::assertSent(function (Request $request) use ($cert): bool {
            return $request->method() === 'POST'
                && $request->url() === 'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal/compliance'
                && $request->hasHeader('Accept-Version', 'V2')
                && $request->hasHeader('OTP', '654321')
                && base64_decode((string) ($request['csr'] ?? ''), true) === $cert->csr;
        });

        $this->assertSame('173400112233', $cert->request_id);
        $this->assertSame(ZatcaEgsCertificate::TYPE_COMPLIANCE, $cert->cert_type);
        $this->assertSame(ZatcaEgsCertificate::STATUS_ACTIVE, $cert->status);
        $this->assertSame('developer', $cert->portal_mode);
        $this->assertTrue($cert->is_current);
        $this->assertSame(ZatcaEgsUnit::STATUS_COMPLIANCE_ISSUED, $unit->fresh()->onboarding_status);
    }

    public function test_8_handles_otp_validation_and_api_otp_rejection_without_leaking_otp(): void
    {
        [, , $unit] = $this->createTestEgsUnit();

        // Register fake once (Laravel Http::fake appends stub callbacks if called twice in same test)
        Http::fake([
            '*/compliance' => Http::response([
                'errors' => [
                    ['code' => 'Invalid-OTP', 'message' => 'The provided OTP 987654 is expired or invalid.'],
                ],
            ], 400),
        ]);

        // Malformed OTP rejected locally before any HTTP request
        try {
            $this->onboardingService->requestComplianceCsid(
                unit: $unit,
                otp: '12AB',
                csrInput: $this->validCsrOverrides($unit->egs_serial)
            );
            $this->fail('Expected InvalidArgumentException for malformed OTP.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('6 أرقام', $e->getMessage());
        }
        Http::assertNothingSent();

        // ZATCA API rejects expired/invalid OTP (HTTP 400), echoing OTP in upstream message

        try {
            $this->onboardingService->requestComplianceCsid(
                unit: $unit,
                otp: '987654',
                csrInput: $this->validCsrOverrides($unit->egs_serial)
            );
            $this->fail('Expected ZatcaApiException for rejected OTP.');
        } catch (ZatcaApiException $e) {
            $this->assertSame(400, $e->httpStatus);
            $this->assertFalse($e->isNetworkOrUncertain);
            $this->assertStringNotContainsString('987654', $e->getMessage());
            $this->assertStringContainsString('[REDACTED]', $e->getMessage());
        }

        $failedCert = ZatcaEgsCertificate::where('egs_unit_id', $unit->id)->latest('id')->first();
        $this->assertNotNull($failedCert);
        $this->assertSame(ZatcaEgsCertificate::STATUS_FAILED, $failedCert->status);
        $this->assertFalse($failedCert->is_current);
        $this->assertStringNotContainsString('987654', (string) $failedCert->last_error);
        $this->assertNull($unit->fresh()->currentComplianceCertificate);
    }

    public function test_9_handles_api_timeout_as_uncertain_preserving_private_key_and_blocking_blind_retry(): void
    {
        Http::fake([
            '*/compliance' => function () {
                throw new ConnectionException('cURL error 28: Operation timed out after 25000 milliseconds');
            },
        ]);

        [, , $unit] = $this->createTestEgsUnit();

        try {
            $this->onboardingService->requestComplianceCsid(
                unit: $unit,
                otp: '112233',
                csrInput: $this->validCsrOverrides($unit->egs_serial)
            );
            $this->fail('Expected ZatcaApiException on network timeout.');
        } catch (ZatcaApiException $e) {
            $this->assertTrue($e->isNetworkOrUncertain);
            $this->assertNull($e->httpStatus);
        }

        $uncertainCert = ZatcaEgsCertificate::where('egs_unit_id', $unit->id)->first();
        $this->assertNotNull($uncertainCert);
        $this->assertSame(ZatcaEgsCertificate::STATUS_UNCERTAIN, $uncertainCert->status);
        $this->assertFalse($uncertainCert->is_current);
        $this->assertStringContainsString('-----BEGIN PRIVATE KEY-----', $uncertainCert->private_key_encrypted);
        $this->assertSame(ZatcaEgsUnit::STATUS_COMPLIANCE_UNCERTAIN, $unit->fresh()->onboarding_status);

        // Automatic / blind retry without explicit resolution MUST be blocked
        try {
            $this->onboardingService->requestComplianceCsid(
                unit: $unit->fresh(),
                otp: '445566',
                csrInput: $this->validCsrOverrides($unit->egs_serial)
            );
            $this->fail('Expected DomainException blocking blind retry over uncertain certificate.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('uncertain', $e->getMessage());
        }
    }

    public function test_10_prevents_mixing_certificates_across_environments_and_blocks_live_production_calls(): void
    {
        // 1. Live production (core) calls blocked by default safety guard
        Config::set('zatca.allow_production_calls', false);
        $apiClient = app(ZatcaApiClient::class);

        try {
            $apiClient->resolveBaseUrl('core');
            $this->fail('Expected RuntimeException when live core calls are disabled.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('ZATCA_ALLOW_PRODUCTION_CALLS=false', $e->getMessage());
        }

        // 2. CSR portal_mode mismatch against EGS unit portal_mode is rejected
        [, , $unit] = $this->createTestEgsUnit('1-EliteERP|2-V2|3-ENV-001', 'developer');

        try {
            $this->onboardingService->requestComplianceCsid(
                unit: $unit,
                otp: '123456',
                csrInput: $this->validCsrOverrides($unit->egs_serial, 'simulation')
            );
            $this->fail('Expected DomainException for CSR/Unit environment mismatch.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('رفض خلط البيئات', $e->getMessage());
        }

        // 3. Issue Compliance CSID in 'developer', then switch unit to 'simulation' -> using developer certificate is blocked!
        Http::fake([
            '*/compliance' => Http::response([
                'requestID'           => 'REQ-DEV-77',
                'binarySecurityToken' => 'DEV-CCSID-77',
                'secret'              => 'DEV-SECRET-77',
            ], 200),
        ]);

        $this->onboardingService->requestComplianceCsid(
            unit: $unit,
            otp: '123456',
            csrInput: $this->validCsrOverrides($unit->egs_serial, 'developer')
        );

        $unit->update(['portal_mode' => 'simulation']);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/صادرة لبيئة \[developer\].*\[simulation\]/');

        $this->onboardingService->submitComplianceCheck($unit->fresh(), 'standard_invoice', [
            'invoiceHash' => 'HASH-1',
            'uuid'        => (string) Str::uuid(),
            'invoice'     => base64_encode('<Invoice/>'),
        ]);
    }

    public function test_11_prevents_bypassing_compliance_checks_before_production_csid_and_succeeds_after_all_pass(): void
    {
        Http::fake([
            '*/compliance' => Http::response([
                'requestID'           => 'REQ-1000-01',
                'binarySecurityToken' => 'CCSID-1000',
                'secret'              => 'CSECRET-1000',
            ], 200),
            '*/compliance/invoices' => Http::response([
                'clearanceStatus'   => 'CLEARED',
                'reportingStatus'   => null,
                'validationResults' => [
                    'status'          => 'PASS',
                    'warningMessages' => [],
                    'errorMessages'   => [],
                ],
            ], 200),
            '*/production/csids' => Http::response([
                'requestID'           => 'PROD-REQ-9001',
                'dispositionMessage'  => 'ISSUED',
                'binarySecurityToken' => 'PCSID-LIVE-TOKEN-9001',
                'secret'              => 'PSECRET-LIVE-9001',
            ], 200),
        ]);

        // Unit configured for Standard B2B invoices only (mask '1000' => 3 required checks)
        [, , $unit] = $this->createTestEgsUnit('1-EliteERP|2-V2|3-STD-001', 'developer', '1000');

        $this->onboardingService->requestComplianceCsid(
            unit: $unit,
            otp: '123456',
            csrInput: $this->validCsrOverrides($unit->egs_serial, 'developer', '1000')
        );

        // Attempt Production CSID with 0 checks -> BLOCKED
        try {
            $this->onboardingService->requestProductionCsid($unit->fresh());
            $this->fail('Expected DomainException when 0 compliance checks completed.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('standard_invoice', $e->getMessage());
            $this->assertStringContainsString('standard_credit_note', $e->getMessage());
            $this->assertStringContainsString('standard_debit_note', $e->getMessage());
        }

        // Complete 2 of 3 checks -> STILL BLOCKED
        foreach (['standard_invoice', 'standard_credit_note'] as $checkType) {
            $res = $this->onboardingService->submitComplianceCheck($unit->fresh(), $checkType, [
                'invoiceHash' => base64_encode(hash('sha256', $checkType, true)),
                'uuid'        => (string) Str::uuid(),
                'invoice'     => base64_encode("<Invoice>{$checkType}</Invoice>"),
            ]);
            $this->assertTrue($res['passed']);
            $this->assertFalse($res['all_required_passed']);
        }

        try {
            $this->onboardingService->requestProductionCsid($unit->fresh());
            $this->fail('Expected DomainException when standard_debit_note is still missing.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('standard_debit_note', $e->getMessage());
        }

        // Complete 3rd required check -> all_required_passed becomes true
        $finalCheck = $this->onboardingService->submitComplianceCheck($unit->fresh(), 'standard_debit_note', [
            'invoiceHash' => base64_encode(hash('sha256', 'standard_debit_note', true)),
            'uuid'        => (string) Str::uuid(),
            'invoice'     => base64_encode('<Invoice>standard_debit_note</Invoice>'),
        ]);
        $this->assertTrue($finalCheck['all_required_passed']);
        $this->assertSame(ZatcaEgsUnit::STATUS_COMPLIANCE_PASSED, $unit->fresh()->onboarding_status);

        // Now Production CSID succeeds!
        $prodCert = $this->onboardingService->requestProductionCsid($unit->fresh());

        $this->assertSame(ZatcaEgsCertificate::TYPE_PRODUCTION, $prodCert->cert_type);
        $this->assertSame(ZatcaEgsCertificate::STATUS_ACTIVE, $prodCert->status);
        $this->assertTrue($prodCert->is_current);
        $this->assertSame('PCSID-LIVE-TOKEN-9001', $prodCert->csid);
        $this->assertSame('PSECRET-LIVE-9001', $prodCert->secret_encrypted);
        $this->assertSame('PROD-REQ-9001', $prodCert->request_id);
        $this->assertSame(ZatcaEgsUnit::STATUS_ACTIVE, $unit->fresh()->onboarding_status);
    }

    public function test_12_isolates_different_egs_units_businesses_and_branches(): void
    {
        Http::fake([
            '*/compliance' => Http::sequence()
                ->push(['requestID' => 'REQ-U1', 'binarySecurityToken' => 'CSID-U1', 'secret' => 'SEC-U1'], 200)
                ->push(['requestID' => 'REQ-U2', 'binarySecurityToken' => 'CSID-U2', 'secret' => 'SEC-U2'], 200),
        ]);

        [$businessA, $branchA, $unitA] = $this->createTestEgsUnit('1-EliteERP|2-V2|3-ISO-A1', 'developer', '1100', 'منشأة أ', '310111111100003');
        [$businessB, $branchB, $unitB] = $this->createTestEgsUnit('1-EliteERP|2-V2|3-ISO-B1', 'developer', '1100', 'منشأة ب', '310222222200003');

        // Cross-business access to unitA from businessB context MUST fail
        try {
            $this->onboardingService->requestComplianceCsid(
                unit: $unitA,
                otp: '123456',
                csrInput: $this->validCsrOverrides($unitA->egs_serial),
                expectedBusinessId: $businessB->id
            );
            $this->fail('Expected DomainException on cross-business EGS onboarding.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('رفض عزل المنشآت', $e->getMessage());
        }

        // Cross-branch access to unitA from branchB context MUST fail
        try {
            $this->onboardingService->requestComplianceCsid(
                unit: $unitA,
                otp: '123456',
                csrInput: $this->validCsrOverrides($unitA->egs_serial),
                expectedBusinessId: $businessA->id,
                expectedBranchId: $branchB->id
            );
            $this->fail('Expected DomainException on cross-branch EGS onboarding.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('رفض عزل الفروع', $e->getMessage());
        }

        // Proper isolated onboarding creates distinct keys, CSRs, and CSIDs per unit
        $certA = $this->onboardingService->requestComplianceCsid(
            unit: $unitA,
            otp: '111222',
            csrInput: $this->validCsrOverrides($unitA->egs_serial),
            expectedBusinessId: $businessA->id,
            expectedBranchId: $branchA->id
        );

        $certB = $this->onboardingService->requestComplianceCsid(
            unit: $unitB,
            otp: '333444',
            csrInput: $this->validCsrOverrides($unitB->egs_serial),
            expectedBusinessId: $businessB->id,
            expectedBranchId: $branchB->id
        );

        $this->assertNotSame($certA->private_key_encrypted, $certB->private_key_encrypted);
        $this->assertNotSame($certA->csr, $certB->csr);
        $this->assertSame('CSID-U1', $unitA->fresh()->currentComplianceCertificate->csid);
        $this->assertSame('CSID-U2', $unitB->fresh()->currentComplianceCertificate->csid);
    }

    public function test_13_renews_production_csid_while_retaining_previous_certificates_and_keys(): void
    {
        Http::fake([
            '*/compliance' => Http::response([
                'requestID'           => 'REQ-RENEW-COMP',
                'binarySecurityToken' => 'CCSID-RENEW-1',
                'secret'              => 'CSEC-RENEW-1',
            ], 200),
            '*/compliance/invoices' => Http::response([
                'reportingStatus'   => 'REPORTED',
                'validationResults' => ['status' => 'PASS', 'warningMessages' => [], 'errorMessages' => []],
            ], 200),
            '*/production/csids' => Http::sequence()
                ->push([
                    'requestID'           => 'PROD-V1-100',
                    'binarySecurityToken' => 'PCSID-V1-OLD',
                    'secret'              => 'PSEC-V1-OLD',
                ], 200)
                ->push([
                    'requestID'           => 'PROD-V2-200',
                    'binarySecurityToken' => 'PCSID-V2-NEW',
                    'secret'              => 'PSEC-V2-NEW',
                ], 200),
        ]);

        // Simplified B2C mask '0100' (3 simplified checks)
        [, , $unit] = $this->createTestEgsUnit('1-EliteERP|2-V2|3-RNW-001', 'developer', '0100');
        $overrides = $this->validCsrOverrides($unit->egs_serial, 'developer', '0100');

        $this->onboardingService->requestComplianceCsid($unit, '123456', $overrides);

        foreach (['simplified_invoice', 'simplified_credit_note', 'simplified_debit_note'] as $checkType) {
            $this->onboardingService->submitComplianceCheck($unit->fresh(), $checkType, [
                'invoiceHash' => base64_encode(hash('sha256', $checkType, true)),
                'uuid'        => (string) Str::uuid(),
                'invoice'     => base64_encode("<Invoice>{$checkType}</Invoice>"),
            ]);
        }

        $initialProdCert = $this->onboardingService->requestProductionCsid($unit->fresh());
        $oldPrivateKey = $initialProdCert->private_key_encrypted;
        $oldCsr = $initialProdCert->csr;

        // Renew Production CSID via PATCH /production/csids with OTP
        $renewedProdCert = $this->onboardingService->renewProductionCsid(
            unit: $unit->fresh(),
            otp: '778899',
            csrInput: $overrides
        );

        Http::assertSent(function (Request $request): bool {
            return $request->method() === 'PATCH'
                && str_ends_with($request->url(), '/production/csids')
                && $request->hasHeader('OTP', '778899')
                && $request->hasHeader('Authorization', 'Basic ' . base64_encode('PCSID-V1-OLD:PSEC-V1-OLD'));
        });

        // Old production certificate MUST still exist in DB, archived with revoked_at and intact encrypted keys
        $archivedOldCert = ZatcaEgsCertificate::find($initialProdCert->id);
        $this->assertNotNull($archivedOldCert);
        $this->assertFalse($archivedOldCert->is_current);
        $this->assertSame(ZatcaEgsCertificate::STATUS_SUPERSEDED, $archivedOldCert->status);
        $this->assertNotNull($archivedOldCert->revoked_at);
        $this->assertSame('PCSID-V1-OLD', $archivedOldCert->csid);
        $this->assertSame($oldPrivateKey, $archivedOldCert->private_key_encrypted);
        $this->assertSame($oldCsr, $archivedOldCert->csr);

        // New production certificate is current, active, and uses a rotated fresh keypair & CSR
        $this->assertTrue($renewedProdCert->is_current);
        $this->assertSame(ZatcaEgsCertificate::STATUS_ACTIVE, $renewedProdCert->status);
        $this->assertSame('PCSID-V2-NEW', $renewedProdCert->csid);
        $this->assertSame('PSEC-V2-NEW', $renewedProdCert->secret_encrypted);
        $this->assertSame('PROD-V2-200', $renewedProdCert->request_id);
        $this->assertNotSame($oldPrivateKey, $renewedProdCert->private_key_encrypted);
        $this->assertNotSame($oldCsr, $renewedProdCert->csr);

        // Unit's currentProductionCertificate points strictly to the renewed certificate
        $this->assertSame($renewedProdCert->id, $unit->fresh()->currentProductionCertificate->id);
        $this->assertSame(
            2,
            ZatcaEgsCertificate::where('egs_unit_id', $unit->id)
                ->where('cert_type', ZatcaEgsCertificate::TYPE_PRODUCTION)
                ->count()
        );
    }
}
