<?php

namespace Tests\Feature;

use App\Jobs\SyncZatcaDocumentJob;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\SaleOrder;
use App\Models\SaleOrderLine;
use App\Models\SaleReturn;
use App\Models\SaleReturnLine;
use App\Models\StockMovement;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\ZatcaBranchConfig;
use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsCertificate;
use App\Models\ZatcaEgsUnit;
use App\Models\ZatcaSyncLog;
use App\Services\Zatca\ZatcaCanonicalizationService;
use App\Services\Zatca\ZatcaCryptoService;
use App\Services\Zatca\ZatcaCsrData;
use App\Services\Zatca\ZatcaDocumentSyncService;
use App\Services\Zatca\ZatcaQrCodeService;
use DomainException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ZatcaStage4SyncServiceAndJobTest extends TestCase
{
    private Business $business;
    private Branch $branch;
    private Warehouse $warehouse;
    private FiscalYear $fiscalYear;
    private User $user;
    private Unit $unit;
    private Tax $vat15;
    private Product $product;
    private Contact $b2bCustomer;
    private Contact $b2cCustomer;
    private ZatcaEgsUnit $egsUnit;
    private ZatcaEgsCertificate $prodCert;
    private ZatcaDocumentSyncService $syncService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->business = Business::create([
            'name'       => 'شركة النخبة للتجارة المحدودة',
            'tax_number' => '310122393500003',
            'address'    => 'الرياض - حي العليا',
        ]);

        $this->branch = Branch::create([
            'business_id' => $this->business->id,
            'name'        => 'الفرع الرئيسي - الرياض',
            'code'        => 'BR-E3-' . Str::upper(Str::random(4)),
            'is_active'   => true,
        ]);

        ZatcaBranchConfig::create([
            'branch_id'           => $this->branch->id,
            'egs_serial'          => '1-EliteERP|2-V2|3-E3-01',
            'organization_name'   => 'شركة النخبة للتجارة المحدودة',
            'vat_number'          => '310122393500003',
            'crn'                 => '1010998877',
            'street_name'         => 'طريق الملك فهد',
            'building_number'     => '4210',
            'subdivision'         => 'حي العليا',
            'city_name'           => 'الرياض',
            'postal_zone'         => '12211',
            'registered_address'  => 'الرياض - طريق الملك فهد',
            'business_category'   => 'إلكترونيات',
        ]);

        $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
        $this->fiscalYear = FiscalYear::factory()->create(['business_id' => $this->business->id, 'status' => 'open']);
        $this->user = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->unit = Unit::factory()->create(['name' => 'قطعة', 'symbol' => 'PCE']);
        $this->vat15 = Tax::create([
            'business_id'          => $this->business->id,
            'name'                 => 'ضريبة القيمة المضافة 15%',
            'rate'                 => 15.00,
            'type'                 => 'percentage',
            'zatca_category_code'  => 'S',
            'is_active'            => true,
        ]);

        $this->product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
            'tax_id'        => $this->vat15->id,
            'cost_price'    => 50,
            'selling_price' => 100,
        ]);

        $this->b2bCustomer = Contact::factory()->customer()->create([
            'name'         => 'مؤسسة العميل القياسي المحدودة',
            'tax_number'   => '310987654300003',
            'address'      => 'الرياض - حي المعذر - شارع التخصصي',
        ]);

        $this->b2cCustomer = Contact::factory()->customer()->create([
            'name'       => 'عميل تجزئة مبسط',
            'tax_number' => null,
        ]);

        [$this->egsUnit, $this->prodCert] = $this->createUnitWithProdCert(
            $this->business,
            $this->branch,
            'developer'
        );

        $this->syncService = app(ZatcaDocumentSyncService::class);
        $this->actingAs($this->user);
    }

    /**
     * @return array{0: ZatcaEgsUnit, 1: ZatcaEgsCertificate}
     */
    private function createUnitWithProdCert(Business $business, Branch $branch, string $portalMode = 'developer'): array
    {
        $serial = '1-EliteERP|2-V2|3-' . Str::upper(Str::random(6));
        $unit = ZatcaEgsUnit::create([
            'business_id'       => $business->id,
            'branch_id'         => $branch->id,
            'name'              => "EGS {$portalMode}",
            'egs_serial'        => $serial,
            'portal_mode'       => $portalMode,
            'onboarding_status' => ZatcaEgsUnit::STATUS_ACTIVE,
            'is_active'         => true,
        ]);

        $crypto = app(ZatcaCryptoService::class);
        $csrData = new ZatcaCsrData(
            commonName: 'ELITE-E3-310122393500003',
            serialNumber: $serial,
            organizationIdentifier: '310122393500003',
            organizationUnitName: $branch->name,
            organizationName: $business->name,
            countryName: 'SA',
            invoiceType: '1100',
            locationAddress: 'الرياض 4210',
            businessCategory: 'إلكترونيات',
            portalMode: $portalMode,
        );
        $generated = $crypto->generateCsr($csrData);

        $tempCnf = tempnam(sys_get_temp_dir(), 'z_e3_');
        file_put_contents($tempCnf, "[req]\ndefault_bits = 2048\ndistinguished_name = dn\n[dn]\n");
        $pkey = openssl_pkey_get_private($generated['private_key_pem']);
        $csrRes = openssl_csr_new(['C' => 'SA', 'O' => 'ZATCA Mock CA', 'CN' => $serial], $pkey, ['digest_alg' => 'sha256', 'config' => $tempCnf]);
        $x509 = openssl_csr_sign($csrRes, null, $pkey, 365, ['digest_alg' => 'sha256', 'config' => $tempCnf], random_int(10000, 999999));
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
            'csid'                  => base64_encode($certBody),
            'secret_encrypted'      => 'PROD-SECRET-E3-KEY',
            'private_key_encrypted' => $generated['private_key_pem'],
            'request_id'            => 'REQ-E3-1',
            'expires_at'            => now()->addYear(),
            'is_current'            => true,
        ]);

        return [$unit, $cert];
    }

    private function createSaleOrder(Contact $contact, string $status = 'confirmed'): array
    {
        $order = SaleOrder::create([
            'order_number'   => 'INV-E3-' . Str::upper(Str::random(5)),
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id'     => $contact->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'user_id'        => $this->user->id,
            'subtotal'       => 200,
            'tax_amount'     => 30,
            'total_amount'   => 230,
            'paid_amount'    => 230,
            'payment_status' => 'paid',
            'status'         => $status,
        ]);

        $line = SaleOrderLine::create([
            'sale_order_id' => $order->id,
            'product_id'    => $this->product->id,
            'tax_id'        => $this->vat15->id,
            'quantity'      => 2,
            'unit_id'       => $this->unit->id,
            'unit_price'    => 100,
            'tax_amount'    => 30,
            'total_amount'  => 230,
        ]);

        return [$order, $line];
    }

    private function createSaleReturn(SaleOrder $origOrder, SaleOrderLine $origLine, string $status = 'confirmed'): SaleReturn
    {
        $saleReturn = SaleReturn::create([
            'return_number'    => 'SRT-E3-' . Str::upper(Str::random(5)),
            'date'             => now()->toDateString(),
            'fiscal_year_id'   => $this->fiscalYear->id,
            'original_sale_id' => $origOrder->id,
            'contact_id'       => $origOrder->contact_id,
            'branch_id'        => $this->branch->id,
            'warehouse_id'     => $this->warehouse->id,
            'user_id'          => $this->user->id,
            'total_amount'     => 115,
            'tax_amount'       => 15,
            'status'           => $status,
            'refund_method'    => 'cash',
        ]);

        SaleReturnLine::create([
            'sale_return_id'    => $saleReturn->id,
            'original_line_id'  => $origLine->id,
            'product_id'        => $this->product->id,
            'unit_id'           => $this->unit->id,
            'quantity'          => 1,
            'unit_price'        => 100,
            'return_cost_price' => 50,
            'tax_amount'        => 15,
            'total_amount'      => 115,
        ]);

        return $saleReturn;
    }

    private function makeClearedXmlWithQr(string $signedXml, string $clearedQr): string
    {
        $qrService = app(ZatcaQrCodeService::class);
        $withStamp = str_replace(
            '</ext:UBLExtensions>',
            '<ext:ZatcaClearanceStamp>CLEARED-E3</ext:ZatcaClearanceStamp></ext:UBLExtensions>',
            $signedXml
        );

        return $qrService->injectQrIntoSignedXml($withStamp, $clearedQr);
    }

    public function test_sync_standard_b2b_sale_order_clears_extracts_qr_logs_redacted_and_touches_no_accounting(): void
    {
        [$order] = $this->createSaleOrder($this->b2bCustomer, 'confirmed');
        $clearedQrValue = base64_encode('ZATCA-AUTHORITY-STAMPED-QR-B2B');

        Http::fake([
            'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal/invoices/clearance/single' => function (Request $request) use ($clearedQrValue) {
                $signedXml = base64_decode((string) $request['invoice'], true);
                $clearedXml = $this->makeClearedXmlWithQr((string) $signedXml, $clearedQrValue);

                return Http::response([
                    'clearanceStatus'   => 'CLEARED',
                    'clearedInvoice'    => base64_encode($clearedXml),
                    'validationResults' => [
                        'status'          => 'PASS',
                        'warningMessages' => [],
                        'errorMessages'   => [],
                    ],
                ], 200);
            },
        ]);

        $journalsBefore = JournalEntry::count();
        $movementsBefore = StockMovement::count();

        $zatcaDoc = $this->syncService->syncSaleOrder($order, null, $this->user->id, [
            'invoice_type' => 'standard',
            'customer'     => [
                'registration_name'     => 'مؤسسة العميل القياسي المحدودة',
                'vat_number'            => '310987654300003',
                'street_name'           => 'شارع التخصصي',
                'building_number'       => '7321',
                'city_subdivision_name' => 'حي المعذر',
                'city_name'             => 'الرياض',
                'postal_zone'           => '12331',
                'country_code'          => 'SA',
            ],
        ]);

        $this->assertSame(ZatcaDocument::STATUS_CLEARED, $zatcaDoc->status);
        $this->assertSame('standard', $zatcaDoc->invoice_type);
        $this->assertSame('388', $zatcaDoc->invoice_type_code);
        $this->assertSame(1, $zatcaDoc->icv);
        $this->assertNotNull($zatcaDoc->cleared_xml_path);

        $order->refresh();
        $this->assertSame('accepted', $order->zatca_status);
        $this->assertSame($zatcaDoc->uuid, $order->zatca_uuid);
        $this->assertSame($zatcaDoc->invoice_hash, $order->invoice_hash);
        $this->assertSame($clearedQrValue, $order->qr_code);
        $this->assertSame('developer', $order->zatca_portal_mode);
        $this->assertNull($order->zatca_error);

        // Zero accounting or stock side-effects
        $this->assertSame($journalsBefore, JournalEntry::count());
        $this->assertSame($movementsBefore, StockMovement::count());

        // Redacted sync log
        $log = ZatcaSyncLog::where('document_type', 'SaleOrder')->where('document_id', $order->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('cleared', $log->status);
        $this->assertSame('developer', $log->portal_mode);

        $serializedLog = json_encode($log->toArray(), JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString((string) $this->prodCert->csid, $serializedLog);
        $this->assertStringNotContainsString('PROD-SECRET-E3-KEY', $serializedLog);
        $this->assertStringNotContainsString('BEGIN EC PRIVATE KEY', $serializedLog);
        $this->assertStringNotContainsString('BEGIN PRIVATE KEY', $serializedLog);
    }

    public function test_sync_simplified_b2c_sale_order_and_sale_return_381_route_to_reporting(): void
    {
        [$order, $origLine] = $this->createSaleOrder($this->b2cCustomer, 'confirmed');
        $saleReturn = $this->createSaleReturn($order, $origLine, 'confirmed');

        Http::fake([
            'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal/invoices/reporting/single' => Http::response([
                'reportingStatus'   => 'REPORTED',
                'validationResults' => [
                    'status'          => 'PASS',
                    'warningMessages' => [],
                    'errorMessages'   => [],
                ],
            ], 200),
        ]);

        $orderDoc = $this->syncService->syncSaleOrder($order);
        $this->assertSame(ZatcaDocument::STATUS_REPORTED, $orderDoc->status);
        $this->assertSame('simplified', $orderDoc->invoice_type);
        $this->assertSame('388', $orderDoc->invoice_type_code);
        $this->assertSame(1, $orderDoc->icv);

        $returnDoc = $this->syncService->syncSaleReturn($saleReturn);
        $this->assertSame(ZatcaDocument::STATUS_REPORTED, $returnDoc->status);
        $this->assertSame('simplified', $returnDoc->invoice_type);
        $this->assertSame('381', $returnDoc->invoice_type_code);
        $this->assertSame(2, $returnDoc->icv);
        $this->assertSame($orderDoc->invoice_hash, $returnDoc->pih);

        $order->refresh();
        $saleReturn->refresh();
        $this->assertSame('accepted', $order->zatca_status);
        $this->assertSame('accepted', $saleReturn->zatca_status);
        $this->assertSame($returnDoc->uuid, $saleReturn->zatca_uuid);
    }

    public function test_rejects_draft_and_cancelled_documents_without_reserving_icv(): void
    {
        Http::fake();

        [$cancelledOrder, $origLine] = $this->createSaleOrder($this->b2cCustomer, 'cancelled');
        $draftOrder = clone $cancelledOrder;
        $draftOrder->status = 'draft';
        $draftReturn = $this->createSaleReturn($cancelledOrder, $origLine, 'draft');
        $cancelledReturn = $this->createSaleReturn($cancelledOrder, $origLine, 'cancelled');

        foreach ([$draftOrder, $cancelledOrder, $draftReturn, $cancelledReturn] as $doc) {
            try {
                $this->syncService->syncDocument($doc);
                $this->fail('Expected DomainException for draft/cancelled document.');
            } catch (DomainException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }

        $this->assertSame(0, ZatcaDocument::count());
        $this->assertSame(0, $this->egsUnit->fresh()->icv_counter);
        Http::assertNothingSent();
    }

    public function test_idempotency_for_cleared_reported_state_makes_no_http_calls(): void
    {
        [$order1] = $this->createSaleOrder($this->b2cCustomer, 'confirmed');

        Http::fake([
            'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal/invoices/reporting/single' => Http::response([
                'reportingStatus'   => 'REPORTED',
                'validationResults' => ['status' => 'PASS', 'warningMessages' => [], 'errorMessages' => []],
            ], 200),
        ]);

        $first = $this->syncService->syncSaleOrder($order1);
        $second = $this->syncService->syncSaleOrder($order1);
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $this->egsUnit->fresh()->icv_counter);
        Http::assertSentCount(1);
    }

    public function test_idempotency_for_technical_failed_reuses_same_signed_xml_and_icv(): void
    {
        [$order2] = $this->createSaleOrder($this->b2cCustomer, 'confirmed');

        Http::fake([
            'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal/invoices/reporting/single' => Http::sequence()
                ->push(['message' => 'Internal server error'], 500)
                ->push([
                    'reportingStatus'   => 'REPORTED',
                    'validationResults' => ['status' => 'PASS', 'warningMessages' => [], 'errorMessages' => []],
                ], 200),
        ]);

        $failedDoc = $this->syncService->syncSaleOrder($order2);
        $this->assertSame(ZatcaDocument::STATUS_TECHNICAL_FAILED, $failedDoc->status);
        $this->assertSame(1, $failedDoc->icv);

        $retriedDoc = $this->syncService->syncSaleOrder($order2);
        $this->assertSame($failedDoc->id, $retriedDoc->id);
        $this->assertSame($failedDoc->uuid, $retriedDoc->uuid);
        $this->assertSame($failedDoc->signed_xml_path, $retriedDoc->signed_xml_path);
        $this->assertSame(ZatcaDocument::STATUS_REPORTED, $retriedDoc->status);
        $this->assertSame(1, $this->egsUnit->fresh()->icv_counter);
    }

    public function test_idempotency_for_uncertain_blocks_blind_retry(): void
    {
        [$order3] = $this->createSaleOrder($this->b2cCustomer, 'confirmed');
        $attempt = 0;

        Http::fake([
            'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal/invoices/reporting/single' => function () use (&$attempt) {
                $attempt++;
                throw new ConnectionException('Timed out');
            },
        ]);

        $uncertainDoc = $this->syncService->syncSaleOrder($order3);
        $this->assertSame(ZatcaDocument::STATUS_UNCERTAIN, $uncertainDoc->status);
        $this->assertSame(1, $attempt);

        $blockedDoc = $this->syncService->syncSaleOrder($order3);
        $this->assertSame(ZatcaDocument::STATUS_UNCERTAIN, $blockedDoc->status);
        $this->assertSame($uncertainDoc->id, $blockedDoc->id);
        $this->assertSame(1, $attempt);
        $this->assertSame('submitted', $order3->fresh()->zatca_status);
        $this->assertStringContainsString('reconcileUncertain()', (string) $order3->fresh()->zatca_error);
    }

    public function test_sync_job_contracts_retry_policy_and_isolation(): void
    {
        [$order] = $this->createSaleOrder($this->b2cCustomer, 'confirmed');

        $job = new SyncZatcaDocumentJob(
            documentType: ZatcaDocument::DOCUMENT_TYPE_SALE_ORDER,
            documentId: $order->id,
            businessId: $this->business->id,
            branchId: $this->branch->id,
            egsUnitId: $this->egsUnit->id,
            portalMode: 'developer',
            userId: $this->user->id,
        );

        $this->assertInstanceOf(ShouldQueue::class, $job);
        $this->assertInstanceOf(ShouldBeUnique::class, $job);
        $this->assertSame("SaleOrder:{$order->id}", $job->uniqueId());
        $this->assertSame(3, $job->tries);
        $this->assertSame(35, $job->timeout);
        $this->assertSame([60, 300], $job->backoff());

        $middleware = $job->middleware();
        $this->assertCount(1, $middleware);
        $this->assertInstanceOf(WithoutOverlapping::class, $middleware[0]);
        $this->assertSame("zatca-egs-{$this->egsUnit->id}", $middleware[0]->key);

        // technical_failed throws RuntimeException so Queue retries with backoff, then succeeds on 2nd attempt
        Http::fake([
            'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal/invoices/reporting/single' => Http::sequence()
                ->push(['error' => 'Temporary 500'], 500)
                ->push([
                    'reportingStatus'   => 'REPORTED',
                    'validationResults' => ['status' => 'PASS', 'warningMessages' => [], 'errorMessages' => []],
                ], 200),
        ]);

        try {
            $job->handle($this->syncService);
            $this->fail('Expected RuntimeException on technical_failed for queue retry.');
        } catch (RuntimeException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // Second attempt completes cleanly using same signed_xml_path
        $job->handle($this->syncService);
        $this->assertSame('accepted', $order->fresh()->zatca_status);
        $this->assertSame(1, $this->egsUnit->fresh()->icv_counter);

        // Isolation mismatch rejected
        $badScopeJob = new SyncZatcaDocumentJob('SaleOrder', $order->id, $this->business->id + 999, $this->branch->id, $this->egsUnit->id, 'developer');
        $this->expectException(DomainException::class);
        $badScopeJob->handle($this->syncService);
    }

    public function test_sync_job_stops_without_retry_on_uncertain(): void
    {
        [$uncertainOrder] = $this->createSaleOrder($this->b2cCustomer, 'confirmed');

        Http::fake([
            'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal/invoices/reporting/single' => fn () => throw new ConnectionException('Network drop'),
        ]);

        $uncertainJob = new SyncZatcaDocumentJob('SaleOrder', $uncertainOrder->id, $this->business->id, $this->branch->id, $this->egsUnit->id, 'developer');
        $uncertainJob->handle($this->syncService);
        $this->assertSame(ZatcaDocument::STATUS_UNCERTAIN, $uncertainOrder->latestZatcaDocument()->first()->status);
        $this->assertSame('submitted', $uncertainOrder->fresh()->zatca_status);
    }

    public function test_sync_job_stops_without_retry_on_rejected(): void
    {
        [$rejectedOrder] = $this->createSaleOrder($this->b2cCustomer, 'confirmed');

        Http::fake([
            'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal/invoices/reporting/single' => Http::response([
                'reportingStatus'   => 'NOT_REPORTED',
                'validationResults' => [
                    'status'          => 'ERROR',
                    'warningMessages' => [],
                    'errorMessages'   => [['code' => 'BR-KSA-01', 'message' => 'Invalid VAT']],
                ],
            ], 400),
        ]);

        $rejectedJob = new SyncZatcaDocumentJob('SaleOrder', $rejectedOrder->id, $this->business->id, $this->branch->id, $this->egsUnit->id, 'developer');
        $rejectedJob->handle($this->syncService);
        $this->assertSame(ZatcaDocument::STATUS_REJECTED, $rejectedOrder->latestZatcaDocument()->first()->status);
        $this->assertSame('rejected', $rejectedOrder->fresh()->zatca_status);
    }

    public function test_sync_job_stops_immediately_in_core_mode_when_production_calls_disabled(): void
    {
        Config::set('zatca.allow_production_calls', false);

        [$coreUnit] = $this->createUnitWithProdCert($this->business, $this->branch, 'core');
        [$order] = $this->createSaleOrder($this->b2cCustomer, 'confirmed');

        Http::fake();

        $coreJob = new SyncZatcaDocumentJob(
            documentType: ZatcaDocument::DOCUMENT_TYPE_SALE_ORDER,
            documentId: $order->id,
            businessId: $this->business->id,
            branchId: $this->branch->id,
            egsUnitId: $coreUnit->id,
            portalMode: 'core',
        );

        // Must stop immediately without throwing or consuming ICV
        $coreJob->handle($this->syncService);

        $this->assertSame(0, ZatcaDocument::where('egs_unit_id', $coreUnit->id)->count());
        $this->assertSame(0, $coreUnit->fresh()->icv_counter);
        Http::assertNothingSent();
    }
}
