<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\FiscalYear;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsCertificate;
use App\Models\ZatcaEgsUnit;
use App\Services\Zatca\ZatcaChainService;
use App\Services\Zatca\ZatcaClearanceService;
use App\Services\Zatca\ZatcaCryptoService;
use App\Services\Zatca\ZatcaCsrData;
use App\Services\Zatca\ZatcaDigitalSignatureService;
use App\Services\Zatca\ZatcaDocumentRouter;
use App\Services\Zatca\ZatcaInvoiceData;
use App\Services\Zatca\ZatcaInvoiceDataMapper;
use App\Services\Zatca\ZatcaQrCodeService;
use App\Services\Zatca\ZatcaReportingService;
use App\Services\Zatca\ZatcaUblXmlBuilder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ZatcaStage4ClearanceReportingRouterTest extends TestCase
{
    use RefreshDatabase;

    private ZatcaInvoiceDataMapper $mapper;
    private ZatcaUblXmlBuilder $xmlBuilder;
    private ZatcaDigitalSignatureService $signatureService;
    private ZatcaQrCodeService $qrService;
    private ZatcaChainService $chainService;
    private ZatcaClearanceService $clearanceService;
    private ZatcaReportingService $reportingService;
    private ZatcaDocumentRouter $router;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->mapper = app(ZatcaInvoiceDataMapper::class);
        $this->xmlBuilder = app(ZatcaUblXmlBuilder::class);
        $this->signatureService = app(ZatcaDigitalSignatureService::class);
        $this->qrService = app(ZatcaQrCodeService::class);
        $this->chainService = app(ZatcaChainService::class);
        $this->clearanceService = app(ZatcaClearanceService::class);
        $this->reportingService = app(ZatcaReportingService::class);
        $this->router = app(ZatcaDocumentRouter::class);
    }

    /**
     * @return array{business: Business, branch: Branch, unit: ZatcaEgsUnit, cert: ZatcaEgsCertificate}
     */
    private function createUnitWithProdCert(
        string $serial = '1-EliteERP|2-V2|3-STG4-01',
        string $portalMode = 'developer',
        string $csidPlain = 'PROD-CSID-STAGE4-TOKEN',
        string $secretPlain = 'PROD-SECRET-STAGE4-PASS',
    ): array {
        $business = Business::create([
            'name'       => 'شركة المرحلة الرابعة التجريبية',
            'tax_number' => '310122393500003',
            'address'    => 'الرياض - طريق الملك فهد',
        ]);

        $branch = Branch::create([
            'business_id' => $business->id,
            'name'        => 'الفرع الرئيسي',
            'code'        => 'BR-' . Str::upper(Str::random(4)),
            'is_active'   => true,
        ]);

        $unit = ZatcaEgsUnit::create([
            'business_id' => $business->id,
            'branch_id'   => $branch->id,
            'name'        => 'EGS Stage 4',
            'egs_serial'  => $serial,
            'portal_mode' => $portalMode,
            'is_active'   => true,
        ]);

        $crypto = app(ZatcaCryptoService::class);
        $csrData = new ZatcaCsrData(
            commonName: 'ELITE-STG4-310122393500003',
            serialNumber: $serial,
            organizationIdentifier: '310122393500003',
            organizationUnitName: 'الفرع الرئيسي',
            organizationName: 'شركة المرحلة الرابعة التجريبية',
            countryName: 'SA',
            invoiceType: '1100',
            locationAddress: 'الرياض 4210',
            businessCategory: 'إلكترونيات',
            portalMode: $portalMode,
        );
        $generated = $crypto->generateCsr($csrData);

        $tempCnf = tempnam(sys_get_temp_dir(), 'z4_cert_');
        file_put_contents($tempCnf, "[req]\ndefault_bits = 2048\ndistinguished_name = dn\n[dn]\n");
        $pkey = openssl_pkey_get_private($generated['private_key_pem']);
        $csrRes = openssl_csr_new(['C' => 'SA', 'O' => 'ZATCA Mock CA', 'CN' => $serial], $pkey, ['digest_alg' => 'sha256', 'config' => $tempCnf]);
        $x509 = openssl_csr_sign($csrRes, null, $pkey, 365, ['digest_alg' => 'sha256', 'config' => $tempCnf], 44556677);
        openssl_x509_export($x509, $certPem);
        @unlink($tempCnf);

        $certBody = preg_replace('/-----BEGIN CERTIFICATE-----|-----END CERTIFICATE-----|\s+/', '', $certPem);

        $cert = ZatcaEgsCertificate::create([
            'egs_unit_id'           => $unit->id,
            'cert_type'             => ZatcaEgsCertificate::TYPE_PRODUCTION,
            'portal_mode'           => $portalMode,
            'invoice_type_mask'     => '1100',
            'status'                => ZatcaEgsCertificate::STATUS_ACTIVE,
            'csr'                   => $generated['csr_pem'],
            'private_key_encrypted' => $generated['private_key_pem'],
            'csid'                  => base64_encode($certBody),
            'secret_encrypted'      => $secretPlain,
            'request_id'            => 'REQ-STG4-1',
            'is_current'            => true,
        ]);

        // For tests verifying Basic Auth redaction/headers cleanly, also expose raw CSID when needed
        // Note: $cert->csid is valid X509 double-encoded base64 so signing & QR both work!
        return ['business' => $business, 'branch' => $branch, 'unit' => $unit, 'cert' => $cert];
    }

    private function commitSampleDocument(
        ZatcaEgsUnit $unit,
        string $invoiceType = 'standard',
        string $typeCode = '388',
        string $docType = 'SaleOrder',
        int $docId = 1,
    ): ZatcaDocument {
        $payload = [
            'invoice_number'       => "DOC-{$typeCode}-{$docId}",
            'invoice_type'         => $invoiceType,
            'invoice_type_code'    => $typeCode,
            'actual_delivery_date' => ($invoiceType === 'standard' && $typeCode === '388') ? '2026-12-13' : null,
            'billing_reference_id' => in_array($typeCode, ['381', '383'], true) ? 'INV-ORIG-001' : null,
            'instruction_note'     => in_array($typeCode, ['381', '383'], true) ? 'تسوية ضريبية معتمدة' : null,
            'supplier'             => [
                'registration_name'     => 'شركة المرحلة الرابعة التجريبية',
                'vat_number'            => '310122393500003',
                'party_id'              => '1010998877',
                'party_id_scheme'       => 'CRN',
                'street_name'           => 'طريق الملك فهد',
                'building_number'       => '4210',
                'city_subdivision_name' => 'حي العليا',
                'city_name'             => 'الرياض',
                'postal_zone'           => '12211',
                'country_code'          => 'SA',
            ],
            'customer' => $invoiceType === 'standard' ? [
                'registration_name'     => 'مؤسسة المشتري التجريبية',
                'vat_number'            => '310987654300003',
                'party_id'              => '1010554433',
                'party_id_scheme'       => 'CRN',
                'street_name'           => 'شارع التخصصي',
                'building_number'       => '7321',
                'city_subdivision_name' => 'حي المعذر',
                'city_name'             => 'الرياض',
                'postal_zone'           => '12331',
                'country_code'          => 'SA',
            ] : null,
            'lines' => [
                ['name' => 'صنف اختبار', 'quantity' => '1', 'unit_price' => '100.00', 'tax_category' => 'S', 'tax_percent' => '15.00'],
            ],
        ];

        $dto = $this->mapper->fromArray($payload);

        return $this->chainService->commitDocumentToChain(
            unit: $unit,
            baseData: $dto,
            documentType: $docType,
            documentId: $docId,
            pipelineCallback: function (ZatcaInvoiceData $data, ZatcaEgsUnit $u, ZatcaEgsCertificate $cert): array {
                $unsigned = $this->xmlBuilder->buildUnsignedXml($data);
                $signed = $this->signatureService->signWithEgsCertificate($unsigned, $cert);
                $qr = $this->qrService->generateFromSignedXml($signed['signed_xml']);
                $finalSigned = $this->qrService->injectQrIntoSignedXml($signed['signed_xml'], $qr);

                return [
                    'unsigned_xml' => $unsigned,
                    'signed_xml'   => $finalSigned,
                    'invoice_hash' => $signed['invoice_hash'],
                    'qr_code'      => $qr,
                ];
            }
        );
    }

    public function test_clearance_clears_standard_invoice_saves_cleared_xml_and_retains_signed_xml(): void
    {
        ['business' => $business, 'branch' => $branch, 'unit' => $unit, 'cert' => $cert] = $this->createUnitWithProdCert();
        $doc = $this->commitSampleDocument($unit, 'standard', '388', 'SaleOrder', 101);
        $signedXml = Storage::disk('local')->get($doc->signed_xml_path);

        // Simulate ZATCA adding a Clearance stamp/comment inside UBLExtensions (not identical to raw signed XML, same invoice hash!)
        $clearedXml = str_replace('</ext:UBLExtensions>', '<ext:ZatcaClearanceStamp>CLEARED-BY-ZATCA</ext:ZatcaClearanceStamp></ext:UBLExtensions>', $signedXml);

        Http::fake([
            'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal/invoices/clearance/single' => Http::response([
                'clearanceStatus'   => 'CLEARED',
                'clearedInvoice'    => base64_encode($clearedXml),
                'validationResults' => [
                    'status'          => 'PASS',
                    'warningMessages' => [],
                    'errorMessages'   => [],
                ],
            ], 200),
        ]);

        $result = $this->router->routeAndSubmit($doc, $business->id, $branch->id);

        Http::assertSent(function (Request $request) use ($doc, $cert): bool {
            $expectedAuth = 'Basic ' . base64_encode("{$cert->csid}:{$cert->secret_encrypted}");

            return $request->method() === 'POST'
                && str_ends_with($request->url(), '/invoices/clearance/single')
                && $request->hasHeader('Accept-Version', 'V2')
                && $request->hasHeader('Clearance-Status', '1')
                && $request->hasHeader('Authorization', $expectedAuth)
                && $request['uuid'] === $doc->uuid
                && $request['invoiceHash'] === $doc->invoice_hash;
        });

        $this->assertSame('cleared', $result->status);
        $this->assertSame(200, $result->last_http_status);
        $this->assertNotNull($result->accepted_at);
        $this->assertNotNull($result->cleared_xml_path);
        $this->assertSame($clearedXml, Storage::disk('local')->get($result->cleared_xml_path));
        $this->assertSame($signedXml, Storage::disk('local')->get($result->signed_xml_path));
    }

    public function test_clearance_rejects_mismatched_cleared_xml_returned_by_gateway(): void
    {
        ['unit' => $unit] = $this->createUnitWithProdCert();
        $doc = $this->commitSampleDocument($unit, 'standard', '388', 'SaleOrder', 102);
        $signedXml = Storage::disk('local')->get($doc->signed_xml_path);

        // Tamper UUID inside returned clearedInvoice
        $wrongClearedXml = str_replace($doc->uuid, (string) Str::uuid(), $signedXml);

        Http::fake([
            '*/invoices/clearance/single' => Http::response([
                'clearanceStatus'   => 'CLEARED',
                'clearedInvoice'    => base64_encode($wrongClearedXml),
                'validationResults' => ['status' => 'PASS', 'warningMessages' => [], 'errorMessages' => []],
            ], 200),
        ]);

        $result = $this->clearanceService->clear($doc);

        $this->assertSame('technical_failed', $result->status);
        $this->assertNull($result->cleared_xml_path);
        $this->assertStringContainsString('عدم تطابق هوية المستند', (string) $result->error_message);
    }

    public function test_reporting_reports_simplified_invoice_and_handles_warnings_and_http_200_not_reported(): void
    {
        ['unit' => $unit] = $this->createUnitWithProdCert();
        $doc1 = $this->commitSampleDocument($unit, 'simplified', '388', 'SaleOrder', 201);
        $doc2 = $this->commitSampleDocument($unit->fresh(), 'simplified', '388', 'SaleOrder', 202);
        $doc3 = $this->commitSampleDocument($unit->fresh(), 'simplified', '388', 'SaleOrder', 203);

        Http::fake([
            '*/invoices/reporting/single' => Http::sequence()
                ->push([
                    'reportingStatus'   => 'REPORTED',
                    'validationResults' => ['status' => 'PASS', 'warningMessages' => [], 'errorMessages' => []],
                ], 200)
                ->push([
                    'reportingStatus'   => 'REPORTED',
                    'validationResults' => [
                        'status'          => 'WARNING',
                        'warningMessages' => [['code' => 'BR-KSA-WARN-1', 'message' => 'تحذير تنسيق اختياري']],
                        'errorMessages'   => [],
                    ],
                ], 200)
                ->push([
                    // HTTP 200 but NOT_REPORTED -> must NOT be treated as accepted!
                    'reportingStatus'   => 'NOT_REPORTED',
                    'validationResults' => [
                        'status'        => 'ERROR',
                        'errorMessages' => [['code' => 'BR-KSA-ERR-9', 'message' => 'فشل قواعد العمل']],
                    ],
                ], 200),
        ]);

        $res1 = $this->router->routeAndSubmit($doc1);
        $this->assertSame('reported', $res1->status);
        $this->assertNotNull($res1->accepted_at);

        $res2 = $this->router->routeAndSubmit($doc2);
        $this->assertSame('accepted_with_warnings', $res2->status);
        $this->assertNotEmpty($res2->zatca_warnings);
        $this->assertNotNull($res2->accepted_at);

        $res3 = $this->router->routeAndSubmit($doc3);
        $this->assertSame('rejected', $res3->status);
        $this->assertNull($res3->accepted_at);
        $this->assertStringContainsString('BR-KSA-ERR-9', (string) $res3->error_message);
    }

    public function test_router_routes_credit_and_debit_notes_by_classification_not_type_code_alone(): void
    {
        ['unit' => $unit] = $this->createUnitWithProdCert();

        $stdCredit = $this->commitSampleDocument($unit, 'standard', '381', 'SaleReturn', 301);
        $simpCredit = $this->commitSampleDocument($unit->fresh(), 'simplified', '381', 'SaleReturn', 302);
        $stdDebit = $this->commitSampleDocument($unit->fresh(), 'standard', '383', 'SaleOrder', 303);
        $simpDebit = $this->commitSampleDocument($unit->fresh(), 'simplified', '383', 'SaleOrder', 304);

        $this->assertSame(ZatcaDocumentRouter::CHANNEL_CLEARANCE, $this->router->resolveChannel($stdCredit));
        $this->assertSame(ZatcaDocumentRouter::CHANNEL_REPORTING, $this->router->resolveChannel($simpCredit));
        $this->assertSame(ZatcaDocumentRouter::CHANNEL_CLEARANCE, $this->router->resolveChannel($stdDebit));
        $this->assertSame(ZatcaDocumentRouter::CHANNEL_REPORTING, $this->router->resolveChannel($simpDebit));

        // Mismatch between invoice_type and invoice_type_subcode is rejected
        $stdCredit->invoice_type_subcode = '0200000';
        $this->expectException(DomainException::class);
        $this->router->resolveChannel($stdCredit);
    }

    public function test_router_enforces_credit_note_classification_matches_original_sale_order(): void
    {
        ['business' => $business, 'branch' => $branch, 'unit' => $unit] = $this->createUnitWithProdCert();
        $fy = FiscalYear::factory()->create(['business_id' => $business->id, 'status' => 'open']);

        $saleOrder = SaleOrder::factory()->create([
            'branch_id'      => $branch->id,
            'fiscal_year_id' => $fy->id,
            'status'         => 'confirmed',
        ]);
        $saleReturn = SaleReturn::factory()->create([
            'branch_id'        => $branch->id,
            'fiscal_year_id'   => $fy->id,
            'original_sale_id' => $saleOrder->id,
            'status'           => 'confirmed',
        ]);

        // Original invoice issued as 'standard'
        $this->commitSampleDocument($unit, 'standard', '388', 'SaleOrder', $saleOrder->id);

        // Return erroneously constructed as 'simplified' -> Router MUST block!
        $mismatchedReturnDoc = $this->commitSampleDocument($unit->fresh(), 'simplified', '381', 'SaleReturn', $saleReturn->id);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/تعارض تصنيف الإشعار/');
        $this->router->resolveChannel($mismatchedReturnDoc);
    }

    public function test_handles_http_400_401_500_without_leaking_secrets_and_allows_reissue_on_rejected(): void
    {
        ['unit' => $unit, 'cert' => $cert] = $this->createUnitWithProdCert();
        $doc400 = $this->commitSampleDocument($unit, 'simplified', '388', 'SaleOrder', 401);
        $doc401 = $this->commitSampleDocument($unit->fresh(), 'simplified', '388', 'SaleOrder', 402);
        $doc500 = $this->commitSampleDocument($unit->fresh(), 'simplified', '388', 'SaleOrder', 403);

        $secret = (string) $cert->secret_encrypted;

        Http::fake([
            '*/invoices/reporting/single' => Http::sequence()
                ->push([
                    'reportingStatus'   => 'NOT_REPORTED',
                    'validationResults' => [
                        'status'        => 'ERROR',
                        'errorMessages' => [['code' => 'BR-KSA-400', 'message' => 'Invalid VAT calculation']],
                    ],
                ], 400)
                ->push(['message' => "Unauthorized for secret {$secret}"], 401)
                ->push(['message' => 'ZATCA Upstream Internal Server Error'], 500),
        ]);

        // 400 -> rejected
        $res400 = $this->router->routeAndSubmit($doc400);
        $this->assertSame('rejected', $res400->status);
        $this->assertSame(400, $res400->last_http_status);

        // Re-submitting the rejected document directly MUST fail
        try {
            $this->router->routeAndSubmit($res400);
            $this->fail('Expected DomainException blocking direct retry of rejected document.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('مرفوض مسبقاً', $e->getMessage());
        }

        // Re-issuing via ZatcaChainService creates attempt_number = 2 with new ICV while keeping attempt 1 intact!
        $reissued = $this->commitSampleDocument($unit->fresh(), 'simplified', '388', 'SaleOrder', 401);
        $this->assertSame(2, $reissued->attempt_number);
        $this->assertSame($res400->id, $reissued->supersedes_document_id);
        $this->assertSame(4, $reissued->icv);

        // 401 -> technical_failed + secret redacted
        $res401 = $this->router->routeAndSubmit($doc401);
        $this->assertSame('technical_failed', $res401->status);
        $this->assertSame(401, $res401->last_http_status);
        $this->assertStringNotContainsString($secret, (string) $res401->error_message);
        $this->assertStringContainsString('[REDACTED]', (string) $res401->error_message);

        // 500 -> technical_failed
        $res500 = $this->router->routeAndSubmit($doc500);
        $this->assertSame('technical_failed', $res500->status);
        $this->assertSame(500, $res500->last_http_status);
    }

    public function test_timeout_sets_uncertain_preserves_icv_and_xml_and_supports_safe_reconciliation(): void
    {
        ['unit' => $unit] = $this->createUnitWithProdCert();
        $doc = $this->commitSampleDocument($unit, 'simplified', '388', 'SaleOrder', 501);
        $signedPathBefore = $doc->signed_xml_path;
        $uuidBefore = $doc->uuid;

        Http::fake([
            '*/invoices/reporting/single' => Http::sequence()
                ->pushStatus(504) // First attempt: Gateway Timeout -> uncertain
                ->push([
                    'reportingStatus'   => 'REPORTED',
                    'validationResults' => ['status' => 'PASS', 'warningMessages' => [], 'errorMessages' => []],
                ], 200)
                ->whenEmpty(function () {
                    throw new ConnectionException('cURL error 28: Connection timed out');
                }),
        ]);

        $icvBefore = $unit->fresh()->icv_counter;
        $res504 = $this->router->routeAndSubmit($doc);
        $this->assertSame('uncertain', $res504->status);
        $this->assertSame(504, $res504->last_http_status);
        $this->assertSame($icvBefore, $unit->fresh()->icv_counter);

        // Blind re-submission MUST be blocked
        try {
            $this->router->routeAndSubmit($res504);
            $this->fail('Expected DomainException blocking blind re-submission of uncertain document.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('uncertain', $e->getMessage());
        }

        // Safe reconciliation ('retry_same_xml') re-uses exact same UUID, ICV, and signed_xml_path
        $reconciled = $this->router->reconcileUncertain($res504, 'retry_same_xml');
        $this->assertSame('reported', $reconciled->status);
        $this->assertSame($uuidBefore, $reconciled->uuid);
        $this->assertSame($signedPathBefore, $reconciled->signed_xml_path);
        $this->assertSame(1, $reconciled->icv);
        $this->assertSame(1, $reconciled->send_retries);
        $this->assertSame($icvBefore, $unit->fresh()->icv_counter);

        // Duplicate submission of now-reported document MUST be blocked
        try {
            $this->router->routeAndSubmit($reconciled);
            $this->fail('Expected DomainException blocking duplicate submission.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('مقبول نهائياً', $e->getMessage());
        }

        // ConnectionException on a second doc -> uncertain -> reconcile via 'confirm_accepted'
        $docTimeout = $this->commitSampleDocument($unit->fresh(), 'simplified', '388', 'SaleOrder', 502);
        $resConn = $this->router->routeAndSubmit($docTimeout);
        $this->assertSame('uncertain', $resConn->status);
        $this->assertNull($resConn->last_http_status);

        $confirmed = $this->router->reconcileUncertain($resConn, 'confirm_accepted', portalNote: 'Verified in FATOORA portal');
        $this->assertSame('reported', $confirmed->status);
        $this->assertTrue((bool) ($confirmed->zatca_response['manual_reconciliation'] ?? false));
    }

    public function test_enforces_environment_isolation_production_guard_and_business_branch_isolation(): void
    {
        ['business' => $businessA, 'branch' => $branchA, 'unit' => $unit] = $this->createUnitWithProdCert('1-EliteERP|2-V2|3-ISO4-01', 'developer');
        $doc = $this->commitSampleDocument($unit, 'simplified', '388', 'SaleOrder', 601);

        // 1. Cross-business isolation
        try {
            $this->router->routeAndSubmit($doc, expectedBusinessId: $businessA->id + 999);
            $this->fail('Expected DomainException for cross-business access.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('رفض عزل المنشآت', $e->getMessage());
        }

        // 2. Cross-branch isolation
        try {
            $this->router->routeAndSubmit($doc, expectedBusinessId: $businessA->id, expectedBranchId: $branchA->id + 999);
            $this->fail('Expected DomainException for cross-branch access.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('رفض عزل الفروع', $e->getMessage());
        }

        // 3. Cross-environment certificate mixing blocked
        $unit->update(['portal_mode' => 'simulation']);
        try {
            $this->router->routeAndSubmit($doc->fresh());
            $this->fail('Expected DomainException preventing cross-environment certificate usage.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('صادرة لبيئة [developer]', $e->getMessage());
        }

        // 4. Production (core) blocked by default when ZATCA_ALLOW_PRODUCTION_CALLS=false
        Config::set('zatca.allow_production_calls', false);
        ['unit' => $coreUnit] = $this->createUnitWithProdCert('1-EliteERP|2-V2|3-CORE-01', 'core');
        $coreDoc = $this->commitSampleDocument($coreUnit, 'simplified', '388', 'SaleOrder', 602);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/ZATCA_ALLOW_PRODUCTION_CALLS=false/');
        $this->router->routeAndSubmit($coreDoc);
    }
}
