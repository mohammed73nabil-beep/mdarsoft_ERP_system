<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\ZatcaBranchConfig;
use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsCertificate;
use App\Models\ZatcaEgsUnit;
use App\Services\SaleService;
use App\Services\StockService;
use App\Services\Zatca\ZatcaChainService;
use App\Services\Zatca\ZatcaCryptoService;
use App\Services\Zatca\ZatcaCsrData;
use App\Services\Zatca\ZatcaDigitalSignatureService;
use App\Services\Zatca\ZatcaInvoiceData;
use App\Services\Zatca\ZatcaInvoiceDataMapper;
use App\Services\Zatca\ZatcaInvoiceHashService;
use App\Services\Zatca\ZatcaQrCodeService;
use App\Services\Zatca\ZatcaUblXmlBuilder;
use App\Services\Zatca\ZatcaXmlValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ZatcaStage3QrAndIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private ZatcaInvoiceDataMapper $mapper;
    private ZatcaUblXmlBuilder $xmlBuilder;
    private ZatcaXmlValidator $validator;
    private ZatcaInvoiceHashService $hashService;
    private ZatcaDigitalSignatureService $signatureService;
    private ZatcaQrCodeService $qrService;
    private ZatcaChainService $chainService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->mapper = app(ZatcaInvoiceDataMapper::class);
        $this->xmlBuilder = app(ZatcaUblXmlBuilder::class);
        $this->validator = app(ZatcaXmlValidator::class);
        $this->hashService = app(ZatcaInvoiceHashService::class);
        $this->signatureService = app(ZatcaDigitalSignatureService::class);
        $this->qrService = app(ZatcaQrCodeService::class);
        $this->chainService = app(ZatcaChainService::class);
    }

    /**
     * @return array{business: Business, branch: Branch, warehouse: Warehouse, fiscal_year: FiscalYear, user: User, unit: ZatcaEgsUnit}
     */
    private function bootstrapErpAndZatcaUnit(): array
    {
        $business = Business::create([
            'name'                => 'شركة النخبة للتقنية التجريبية',
            'tax_number'          => '310122393500003',
            'commercial_register' => '1010998877',
            'address'             => 'طريق الملك فهد - الرياض',
        ]);

        $branch = Branch::create([
            'business_id' => $business->id,
            'name'        => 'الفرع الرئيسي',
            'code'        => 'BR-MAIN',
            'address'     => 'طريق الملك فهد',
            'is_active'   => true,
        ]);

        $warehouse = Warehouse::factory()->create(['branch_id' => $branch->id]);
        $fiscalYear = FiscalYear::factory()->create(['business_id' => $business->id, 'status' => 'open']);
        $user = User::factory()->create(['branch_id' => $branch->id]);
        $this->actingAs($user);

        ZatcaBranchConfig::create([
            'branch_id'           => $branch->id,
            'portal_mode'         => 'developer',
            'organization_name'   => 'شركة النخبة للتقنية التجريبية',
            'vat_number'          => '310122393500003',
            'crn'                 => '1010998877',
            'street_name'         => 'طريق الملك فهد',
            'building_number'     => '4210',
            'plot_identification' => '1234',
            'subdivision'         => 'حي العليا',
            'city_name'           => 'الرياض',
            'postal_zone'         => '12211',
            'country_code'        => 'SA',
        ]);

        $serial = '1-EliteERP|2-V2|3-EGS-INT-01';
        $unit = ZatcaEgsUnit::create([
            'business_id' => $business->id,
            'branch_id'   => $branch->id,
            'name'        => 'نقطة بيع 1',
            'egs_serial'  => $serial,
            'portal_mode' => 'developer',
            'is_active'   => true,
        ]);

        $crypto = app(ZatcaCryptoService::class);
        $csrData = new ZatcaCsrData(
            commonName: 'ELITE-INT-310122393500003',
            serialNumber: $serial,
            organizationIdentifier: '310122393500003',
            organizationUnitName: 'الفرع الرئيسي',
            organizationName: 'شركة النخبة للتقنية التجريبية',
            countryName: 'SA',
            invoiceType: '1100',
            locationAddress: 'الرياض 4210',
            businessCategory: 'إلكترونيات',
            portalMode: 'developer',
        );
        $generated = $crypto->generateCsr($csrData);

        $tempCnf = tempnam(sys_get_temp_dir(), 'z_int_cert_');
        file_put_contents($tempCnf, "[req]\ndefault_bits = 2048\ndistinguished_name = dn\n[dn]\n");
        $pkey = openssl_pkey_get_private($generated['private_key_pem']);
        $csrRes = openssl_csr_new(['C' => 'SA', 'O' => 'ZATCA Sandbox CA', 'CN' => $serial], $pkey, ['digest_alg' => 'sha256', 'config' => $tempCnf]);
        $x509 = openssl_csr_sign($csrRes, null, $pkey, 365, ['digest_alg' => 'sha256', 'config' => $tempCnf], 987654321);
        openssl_x509_export($x509, $certPem);
        @unlink($tempCnf);

        $certBody = preg_replace('/-----BEGIN CERTIFICATE-----|-----END CERTIFICATE-----|\s+/', '', $certPem);

        ZatcaEgsCertificate::create([
            'egs_unit_id'           => $unit->id,
            'cert_type'             => ZatcaEgsCertificate::TYPE_PRODUCTION,
            'portal_mode'           => 'developer',
            'invoice_type_mask'     => '1100',
            'status'                => ZatcaEgsCertificate::STATUS_ACTIVE,
            'csr'                   => $generated['csr_pem'],
            'private_key_encrypted' => $generated['private_key_pem'],
            'csid'                  => base64_encode($certBody),
            'secret_encrypted'      => 'INT-SECRET-999',
            'request_id'            => 'REQ-INT-1',
            'is_current'            => true,
        ]);

        return [
            'business'    => $business,
            'branch'      => $branch,
            'warehouse'   => $warehouse,
            'fiscal_year' => $fiscalYear,
            'user'        => $user,
            'unit'        => $unit,
        ];
    }

    private function fullPipelineCallback(): callable
    {
        return function (ZatcaInvoiceData $data, ZatcaEgsUnit $unit, ZatcaEgsCertificate $cert): array {
            $unsignedXml = $this->xmlBuilder->buildUnsignedXml($data);
            $this->validator->assertValid($unsignedXml, false);

            $signed = $this->signatureService->signWithEgsCertificate($unsignedXml, $cert);
            $qrBase64 = $this->qrService->generateFromSignedXml($signed['signed_xml']);
            $finalSignedXml = $this->qrService->injectQrIntoSignedXml($signed['signed_xml'], $qrBase64);

            $this->validator->assertValid($finalSignedXml, true);

            return [
                'unsigned_xml' => $unsignedXml,
                'signed_xml'   => $finalSignedXml,
                'invoice_hash' => $signed['invoice_hash'],
                'qr_code'      => $qrBase64,
            ];
        };
    }

    public function test_end_to_end_sale_order_and_return_pipeline_with_qr_tags_1_to_9_and_accounting_reconciliation(): void
    {
        $env = $this->bootstrapErpAndZatcaUnit();

        $tax15 = Tax::create([
            'name'                => 'ضريبة القيمة المضافة 15%',
            'rate'                => 15.00,
            'type'                => 'percentage',
            'tax_type'            => 'vat_output',
            'zatca_category_code' => 'S',
            'is_active'           => true,
        ]);

        $unitModel = Unit::factory()->create(['name' => 'قطعة', 'symbol' => 'PCE']);
        $product = Product::factory()->create([
            'name'          => 'هاتف ذكي تجريبي X1',
            'sku'           => 'PHONE-X1',
            'tracking_type' => 'none',
            'unit_id'       => $unitModel->id,
            'tax_id'        => $tax15->id,
            'tax_type'      => 'exclusive',
            'cost_price'    => 1000,
            'selling_price' => 2000,
        ]);

        app(StockService::class)->recordIn(
            productId: $product->id,
            variationId: null,
            warehouseId: $env['warehouse']->id,
            quantity: 10,
            unitCost: 1000,
            movementType: 'opening_stock',
            referenceType: 'OpeningStock',
            referenceId: 1,
            fiscalYearId: $env['fiscal_year']->id,
            createdBy: $env['user']->id,
        );

        // B2B Customer with full Saudi National Address & 15-digit VAT
        $b2bCustomer = Contact::factory()->customer()->create([
            'name'          => 'شركة المشتري التجريبية',
            'business_name' => 'شركة المشتري التجريبية',
            'tax_number'    => '310987654300003',
            'address'       => 'شارع التخصصي',
            'city'          => 'الرياض',
            'country'       => 'SA',
            'zip_code'      => '12331',
            'custom_field1' => '1010554433',
            'custom_field2' => '7321',
            'custom_field3' => 'حي المعذر',
        ]);

        $paymentMethod = PaymentMethod::factory()->create(['type' => 'cash']);

        /** @var SaleService $saleService */
        $saleService = app(SaleService::class);
        $saleOrder = $saleService->create([
            'branch_id'       => $env['branch']->id,
            'warehouse_id'    => $env['warehouse']->id,
            'fiscal_year_id'  => $env['fiscal_year']->id,
            'contact_id'      => $b2bCustomer->id,
            'date'            => '2026-12-13',
            'discount_type'   => 'fixed',
            'discount_value'  => 100,
            'shipping_amount' => 50,
            'lines'           => [
                [
                    'product_id' => $product->id,
                    'quantity'   => 2,
                    'unit_price' => 2000,
                ],
            ],
            'payments' => [
                [
                    'amount'            => 4535,
                    'payment_method_id' => $paymentMethod->id,
                    'date'              => '2026-12-13',
                ],
            ],
        ]);

        $jeCountBefore = JournalEntry::count();
        $origTotalBefore = (string) $saleOrder->total_amount;
        $origTaxBefore = (string) $saleOrder->tax_amount;

        // 1. Map & commit Standard 388 Tax Invoice
        $saleDto = $this->mapper->fromSaleOrder($saleOrder);
        $this->assertSame('standard', $saleDto->invoiceType);
        $this->assertSame('0100000', $saleDto->invoiceTypeSubcode);
        $this->assertSame('388', $saleDto->invoiceTypeCode);

        $zatcaSaleDoc = $this->chainService->commitDocumentToChain(
            unit: $env['unit'],
            baseData: $saleDto,
            documentType: 'SaleOrder',
            documentId: $saleOrder->id,
            pipelineCallback: $this->fullPipelineCallback(),
            expectedBusinessId: $env['business']->id,
            expectedBranchId: $env['branch']->id,
        );

        // Accounting MUST remain untouched (Requirement 8)
        $this->assertSame($jeCountBefore, JournalEntry::count());
        $this->assertSame($origTotalBefore, (string) $saleOrder->fresh()->total_amount);
        $this->assertSame($origTaxBefore, (string) $saleOrder->fresh()->tax_amount);

        $signedXml = Storage::disk('local')->get($zatcaSaleDoc->signed_xml_path);
        $this->assertTrue($this->hashService->verifyInvoiceHash($signedXml, $zatcaSaleDoc->invoice_hash));
        $this->assertTrue($this->signatureService->verify($signedXml)['valid']);

        // Verify Phase 2 QR Tags 1..9 against signed XML
        $qrCheck = $this->qrService->verifyAgainstSignedXml($zatcaSaleDoc->qr_code, $signedXml);
        $this->assertTrue($qrCheck['valid'], implode(' | ', $qrCheck['errors']));
        $this->assertSame('شركة النخبة للتقنية التجريبية', $qrCheck['tags'][1]);
        $this->assertSame('310122393500003', $qrCheck['tags'][2]);
        $this->assertSame($saleDto->taxInclusiveAmount, $qrCheck['tags'][4]);
        $this->assertSame($saleDto->taxAmount, $qrCheck['tags'][5]);
        $this->assertSame($zatcaSaleDoc->invoice_hash, $qrCheck['tags'][6]);
        $this->assertCount(9, $qrCheck['tags']);

        // 2. Create a SaleReturn and issue 381 Credit Note inheriting 'standard' + PIH = Hash(SaleOrder)
        $origLine = $saleOrder->lines()->first();
        $saleReturn = $saleService->createReturn([
            'original_sale_id' => $saleOrder->id,
            'branch_id'        => $env['branch']->id,
            'warehouse_id'     => $env['warehouse']->id,
            'fiscal_year_id'   => $env['fiscal_year']->id,
            'date'             => '2026-12-13',
            'refund_method'    => 'cash',
            'lines'            => [
                [
                    'original_line_id' => $origLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 1,
                    'unit_price'       => 2000,
                    'tax_amount'       => 300,
                    'total_amount'     => 2300,
                ],
            ],
        ]);

        $returnDto = $this->mapper->fromSaleReturn($saleReturn);
        $this->assertSame('381', $returnDto->invoiceTypeCode);
        $this->assertSame('standard', $returnDto->invoiceType);
        $this->assertSame($saleOrder->order_number, $returnDto->billingReferenceId);

        $zatcaReturnDoc = $this->chainService->commitDocumentToChain(
            unit: $env['unit']->fresh(),
            baseData: $returnDto,
            documentType: 'SaleReturn',
            documentId: $saleReturn->id,
            pipelineCallback: $this->fullPipelineCallback(),
            expectedBusinessId: $env['business']->id,
            expectedBranchId: $env['branch']->id,
        );

        $this->assertSame(2, $zatcaReturnDoc->icv);
        $this->assertSame($zatcaSaleDoc->invoice_hash, $zatcaReturnDoc->pih);

        $returnSignedXml = Storage::disk('local')->get($zatcaReturnDoc->signed_xml_path);
        $this->assertTrue($this->qrService->verifyAgainstSignedXml($zatcaReturnDoc->qr_code, $returnSignedXml)['valid']);
        $this->assertTrue($this->chainService->assertChainIntegrity($env['unit']->fresh())['valid']);
    }

    public function test_concurrent_chain_commit_prevents_duplicate_icv_and_active_document(): void
    {
        $env = $this->bootstrapErpAndZatcaUnit();
        $unit = $env['unit'];

        $dto1 = $this->mapper->fromArray([
            'invoice_number'    => 'CONC-001',
            'invoice_type'      => 'simplified',
            'invoice_type_code' => '388',
            'supplier'          => [
                'registration_name' => 'شركة النخبة للتقنية التجريبية', 'vat_number' => '310122393500003',
                'party_id' => '1010998877', 'party_id_scheme' => 'CRN', 'street_name' => 'شارع العليا',
                'building_number' => '4210', 'city_subdivision_name' => 'العليا', 'city_name' => 'الرياض',
                'postal_zone' => '12211', 'country_code' => 'SA',
            ],
            'lines' => [['name' => 'Item', 'quantity' => '1', 'unit_price' => '100.00', 'tax_category' => 'S', 'tax_percent' => '15.00']],
        ]);

        $doc = $this->chainService->commitDocumentToChain($unit, $dto1, 'SaleOrder', 555, $this->fullPipelineCallback());
        $this->assertSame(1, $doc->icv);

        // Second concurrent/duplicate commit for the same SaleOrder#555 must be blocked
        try {
            $this->chainService->commitDocumentToChain($unit->fresh(), $dto1, 'SaleOrder', 555, $this->fullPipelineCallback());
            $this->fail('Expected DomainException preventing duplicate active document.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('مسبقاً', $e->getMessage());
        }

        // Also verify DB unique constraint on (egs_unit_id, icv) prevents forced duplicate ICV
        $this->expectException(\Illuminate\Database\QueryException::class);
        ZatcaDocument::create([
            'business_id'          => $env['business']->id,
            'branch_id'            => $env['branch']->id,
            'egs_unit_id'          => $unit->id,
            'document_type'        => 'SaleOrder',
            'document_id'          => 556,
            'attempt_number'       => 1,
            'invoice_type'         => 'simplified',
            'invoice_type_code'    => '388',
            'invoice_type_subcode' => '0200000',
            'uuid'                 => (string) Str::uuid(),
            'icv'                  => 1, // duplicate ICV on same EGS unit
            'pih'                  => ZatcaEgsUnit::INITIAL_PIH,
            'invoice_hash'         => 'DUP-HASH',
            'status'               => 'signed',
        ]);
    }
}
