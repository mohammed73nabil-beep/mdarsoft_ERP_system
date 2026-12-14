<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsCertificate;
use App\Models\ZatcaEgsUnit;
use App\Services\Zatca\ZatcaChainService;
use App\Services\Zatca\ZatcaCryptoService;
use App\Services\Zatca\ZatcaCsrData;
use App\Services\Zatca\ZatcaDigitalSignatureService;
use App\Services\Zatca\ZatcaInvoiceData;
use App\Services\Zatca\ZatcaInvoiceDataMapper;
use App\Services\Zatca\ZatcaInvoiceHashService;
use App\Services\Zatca\ZatcaUblXmlBuilder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ZatcaStage3ChainAndSignatureTest extends TestCase
{
    use RefreshDatabase;

    private ZatcaChainService $chainService;
    private ZatcaInvoiceDataMapper $mapper;
    private ZatcaUblXmlBuilder $xmlBuilder;
    private ZatcaInvoiceHashService $hashService;
    private ZatcaDigitalSignatureService $signatureService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->chainService = app(ZatcaChainService::class);
        $this->mapper = app(ZatcaInvoiceDataMapper::class);
        $this->xmlBuilder = app(ZatcaUblXmlBuilder::class);
        $this->hashService = app(ZatcaInvoiceHashService::class);
        $this->signatureService = app(ZatcaDigitalSignatureService::class);
    }

    /**
     * Create a real self-signed X.509 certificate + secp256k1 private key matching ZATCA's CSID format.
     *
     * @return array{unit: ZatcaEgsUnit, cert: ZatcaEgsCertificate, private_key_pem: string, cert_pem: string}
     */
    private function createUnitWithActiveCert(string $serial = '1-EliteERP|2-V2|3-CHN-01', string $portalMode = 'developer'): array
    {
        $business = Business::create([
            'name'       => 'شركة سلسلة الفواتير التجريبية',
            'tax_number' => '310122393500003',
            'address'    => 'الرياض',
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
            'name'        => 'EGS Unit',
            'egs_serial'  => $serial,
            'portal_mode' => $portalMode,
            'is_active'   => true,
        ]);

        $crypto = app(ZatcaCryptoService::class);
        $csrData = new ZatcaCsrData(
            commonName: 'ELITE-TEST-310122393500003',
            serialNumber: $serial,
            organizationIdentifier: '310122393500003',
            organizationUnitName: 'الفرع الرئيسي',
            organizationName: 'شركة سلسلة الفواتير التجريبية',
            countryName: 'SA',
            invoiceType: '1100',
            locationAddress: 'الرياض 4210',
            businessCategory: 'إلكترونيات',
            portalMode: $portalMode,
        );

        $generated = $crypto->generateCsr($csrData);
        $privateKeyPem = $generated['private_key_pem'];

        // Create a valid X.509 certificate signed by the same secp256k1 keypair (for self-contained testing)
        $tempCnf = tempnam(sys_get_temp_dir(), 'z_cert_');
        file_put_contents($tempCnf, "[req]\ndefault_bits = 2048\ndistinguished_name = dn\n[dn]\n");
        $pkey = openssl_pkey_get_private($privateKeyPem);
        $csrRes = openssl_csr_new(['C' => 'SA', 'O' => 'ZATCA Mock CA', 'CN' => $serial], $pkey, ['digest_alg' => 'sha256', 'config' => $tempCnf]);
        $x509 = openssl_csr_sign($csrRes, null, $pkey, 365, ['digest_alg' => 'sha256', 'config' => $tempCnf], 123456789);
        openssl_x509_export($x509, $certPem);
        @unlink($tempCnf);

        $certBody = preg_replace('/-----BEGIN CERTIFICATE-----|-----END CERTIFICATE-----|\s+/', '', $certPem);
        $doubleEncodedCsid = base64_encode($certBody);

        $cert = ZatcaEgsCertificate::create([
            'egs_unit_id'           => $unit->id,
            'cert_type'             => ZatcaEgsCertificate::TYPE_PRODUCTION,
            'portal_mode'           => $portalMode,
            'invoice_type_mask'     => '1100',
            'status'                => ZatcaEgsCertificate::STATUS_ACTIVE,
            'csr'                   => $generated['csr_pem'],
            'private_key_encrypted' => $privateKeyPem,
            'csid'                  => $doubleEncodedCsid,
            'secret_encrypted'      => 'MOCK-PROD-SECRET-XYZ',
            'request_id'            => 'REQ-CHAIN-1',
            'is_current'            => true,
        ]);

        return ['unit' => $unit, 'cert' => $cert, 'private_key_pem' => $privateKeyPem, 'cert_pem' => $certPem];
    }

    private function sampleDto(string $invoiceNumber): ZatcaInvoiceData
    {
        return $this->mapper->fromArray([
            'invoice_number'    => $invoiceNumber,
            'invoice_type'      => 'simplified',
            'invoice_type_code' => '388',
            'supplier'          => [
                'registration_name' => 'شركة سلسلة الفواتير التجريبية', 'vat_number' => '310122393500003',
                'party_id' => '1010998877', 'party_id_scheme' => 'CRN', 'street_name' => 'شارع العليا',
                'building_number' => '4210', 'city_subdivision_name' => 'العليا', 'city_name' => 'الرياض',
                'postal_zone' => '12211', 'country_code' => 'SA',
            ],
            'lines' => [
                ['name' => 'صنف اختبار', 'quantity' => '1', 'unit_price' => '100.00', 'tax_category' => 'S', 'tax_percent' => '15.00'],
            ],
        ]);
    }

    private function signCallback(): callable
    {
        return function (ZatcaInvoiceData $data, ZatcaEgsUnit $unit, ZatcaEgsCertificate $cert): array {
            $unsigned = $this->xmlBuilder->buildUnsignedXml($data);
            $signed = $this->signatureService->signWithEgsCertificate($unsigned, $cert);

            return [
                'unsigned_xml' => $unsigned,
                'signed_xml'   => $signed['signed_xml'],
                'invoice_hash' => $signed['invoice_hash'],
            ];
        };
    }

    public function test_chain_maintains_icv_pih_across_multiple_documents_and_reissue_after_rejection(): void
    {
        ['unit' => $unit] = $this->createUnitWithActiveCert();

        // Doc 1: ICV = 1, PIH = INITIAL_PIH
        $doc1 = $this->chainService->commitDocumentToChain($unit, $this->sampleDto('INV-1'), 'SaleOrder', 1, $this->signCallback());
        $this->assertSame(1, $doc1->icv);
        $this->assertSame(ZatcaEgsUnit::INITIAL_PIH, $doc1->pih);
        $doc1->update(['status' => 'reported']);

        // Doc 2: ICV = 2, PIH = Hash(Doc 1), then rejected by ZATCA
        $doc2 = $this->chainService->commitDocumentToChain($unit, $this->sampleDto('INV-2'), 'SaleOrder', 2, $this->signCallback());
        $this->assertSame(2, $doc2->icv);
        $this->assertSame($doc1->invoice_hash, $doc2->pih);
        $doc2->update(['status' => 'rejected']);

        // Doc 3: ICV = 3, PIH = Hash(Doc 2)
        $doc3 = $this->chainService->commitDocumentToChain($unit, $this->sampleDto('INV-3'), 'SaleOrder', 3, $this->signCallback());
        $this->assertSame(3, $doc3->icv);
        $this->assertSame($doc2->invoice_hash, $doc3->pih);
        $doc3->update(['status' => 'reported']);

        // Re-issue Doc 2 as Attempt 2 -> MUST get ICV = 4 and PIH = Hash(Doc 3) per Design V3!
        $doc2Reissued = $this->chainService->commitDocumentToChain($unit, $this->sampleDto('INV-2'), 'SaleOrder', 2, $this->signCallback());
        $this->assertSame(2, $doc2Reissued->attempt_number);
        $this->assertSame($doc2->id, $doc2Reissued->supersedes_document_id);
        $this->assertSame(4, $doc2Reissued->icv);
        $this->assertSame($doc3->invoice_hash, $doc2Reissued->pih);

        $integrity = $this->chainService->assertChainIntegrity($unit->fresh());
        $this->assertTrue($integrity['valid']);
        $this->assertSame(4, $integrity['icv_counter']);
    }

    public function test_chain_does_not_consume_icv_on_failure_and_blocks_uncertain_or_duplicate_active(): void
    {
        ['unit' => $unit] = $this->createUnitWithActiveCert();

        // 1. Failure inside pipeline before commit MUST NOT consume ICV
        try {
            $this->chainService->commitDocumentToChain($unit, $this->sampleDto('INV-FAIL'), 'SaleOrder', 10, function () {
                throw new RuntimeException('Simulated XML/Signing failure');
            });
            $this->fail('Expected RuntimeException');
        } catch (RuntimeException) {
            // Expected
        }

        $this->assertSame(0, $unit->fresh()->icv_counter);
        $this->assertSame(ZatcaEgsUnit::INITIAL_PIH, $unit->fresh()->last_invoice_hash);
        $this->assertSame(0, ZatcaDocument::count());

        // 2. Commit Doc 10 -> ICV = 1, then simulate network timeout ('uncertain')
        $doc10 = $this->chainService->commitDocumentToChain($unit, $this->sampleDto('INV-10'), 'SaleOrder', 10, $this->signCallback());
        $this->assertSame(1, $doc10->icv);
        $doc10->update(['status' => 'uncertain']);

        // Attempting to issue a new document for SaleOrder#10 while uncertain MUST fail
        try {
            $this->chainService->commitDocumentToChain($unit, $this->sampleDto('INV-10'), 'SaleOrder', 10, $this->signCallback());
            $this->fail('Expected DomainException blocking new document during uncertain status.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('uncertain', $e->getMessage());
        }

        $this->assertSame(1, $unit->fresh()->icv_counter);
    }

    public function test_xades_signature_and_cryptographic_stamp_verification_and_tamper_detection(): void
    {
        ['unit' => $unit, 'private_key_pem' => $privateKeyPem] = $this->createUnitWithActiveCert();

        $doc = $this->chainService->commitDocumentToChain($unit, $this->sampleDto('INV-SIG-1'), 'SaleOrder', 20, $this->signCallback());
        $signedXml = Storage::disk('local')->get($doc->signed_xml_path);

        // Must never leak private key or secret anywhere in XML
        $this->assertStringNotContainsString('BEGIN PRIVATE KEY', $signedXml);
        $this->assertStringNotContainsString('MOCK-PROD-SECRET-XYZ', $signedXml);
        $this->assertStringNotContainsString($privateKeyPem, $signedXml);

        $verify = $this->signatureService->verify($signedXml);
        $this->assertTrue($verify['valid'], implode(' | ', $verify['errors']));
        $this->assertSame($doc->invoice_hash, $verify['invoice_hash']);

        // Tampering with PayableAmount MUST invalidate signature verification
        $tamperedXml = str_replace('115.00', '116.00', $signedXml);
        $tamperCheck = $this->signatureService->verify($tamperedXml);
        $this->assertFalse($tamperCheck['valid']);
        $this->assertStringContainsString('SIG-04', implode(' ', $tamperCheck['errors']));
    }

    public function test_signature_rejects_mismatched_keypair_and_cross_environment_certificate(): void
    {
        ['unit' => $unit, 'cert' => $cert] = $this->createUnitWithActiveCert('1-EliteERP|2-V2|3-ENV-X', 'developer');
        $otherKey = app(ZatcaCryptoService::class)->generateKeyPair()['private_key_pem'];

        $unsigned = $this->xmlBuilder->buildUnsignedXml($this->sampleDto('INV-BAD-KEY'));

        // 1. Mismatched private key vs certificate -> blocked
        try {
            $this->signatureService->sign($unsigned, $otherKey, $cert->csid);
            $this->fail('Expected DomainException for mismatched keypair.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('لا يطابق شهادة', $e->getMessage());
        }

        // 2. Unit switched to 'simulation' while cert is 'developer' -> blocked by chain service
        $unit->update(['portal_mode' => 'simulation']);
        $this->expectException(DomainException::class);
        $this->chainService->commitDocumentToChain($unit->fresh(), $this->sampleDto('INV-CROSS-ENV'), 'SaleOrder', 30, $this->signCallback());
    }
}
