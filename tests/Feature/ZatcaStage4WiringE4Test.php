<?php

namespace Tests\Feature;

use App\Jobs\SyncZatcaDocumentJob;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\ContactLedgerEntry;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\PaymentMethod;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\StockBalance;
use App\Models\Tax;
use App\Models\Treasury;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\ZatcaBranchConfig;
use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsCertificate;
use App\Models\ZatcaEgsUnit;
use App\Models\ZatcaSetting;
use App\Services\PosCheckoutService;
use App\Services\SaleService;
use App\Services\Zatca\ZatcaCryptoService;
use App\Services\Zatca\ZatcaCsrData;
use App\Services\Zatca\ZatcaQrCodeService;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PhaseASeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ZatcaStage4WiringE4Test extends TestCase
{
    private Business $business;
    private Branch $branch;
    private Warehouse $warehouse;
    private FiscalYear $fiscalYear;
    private User $admin;
    private Unit $unit;
    private Tax $vat15;
    private Product $product;
    private Contact $b2bCustomer;
    private Contact $b2cCustomer;
    private PaymentMethod $cashMethod;
    private SaleService $saleService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(PhaseASeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->business = Business::firstOrFail();
        $this->business->update([
            'name'       => 'شركة التكامل التجريبية',
            'tax_number' => '310122393500003',
            'address'    => 'الرياض - طريق الملك فهد',
        ]);

        $this->branch = Branch::firstOrFail();
        $this->warehouse = Warehouse::where('branch_id', $this->branch->id)->firstOrFail();
        $this->fiscalYear = FiscalYear::firstOrFail();

        $this->admin = User::factory()->create([
            'branch_id' => $this->branch->id,
            'is_active' => true,
        ]);
        $this->admin->assignRole(Role::where('name', 'مدير النظام')->firstOrFail());

        ZatcaBranchConfig::create([
            'branch_id'          => $this->branch->id,
            'egs_serial'         => '1-EliteERP|2-V2|3-E4-01',
            'organization_name'  => 'شركة التكامل التجريبية',
            'vat_number'         => '310122393500003',
            'crn'                => '1010998877',
            'street_name'        => 'طريق الملك فهد',
            'building_number'    => '4210',
            'subdivision'        => 'حي العليا',
            'city_name'          => 'الرياض',
            'postal_zone'        => '12211',
            'registered_address' => 'الرياض - طريق الملك فهد',
            'business_category'  => 'إلكترونيات',
        ]);

        $this->unit = Unit::factory()->create(['name' => 'قطعة', 'symbol' => 'PCE']);
        $this->vat15 = Tax::create([
            'business_id'         => $this->business->id,
            'name'                => 'ضريبة 15%',
            'rate'                => 15.00,
            'type'                => 'percentage',
            'zatca_category_code' => 'S',
            'is_active'           => true,
        ]);

        $this->product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
            'tax_id'        => $this->vat15->id,
            'cost_price'    => 50,
            'selling_price' => 100,
            'tax_type'      => 'exclusive',
        ]);

        StockBalance::create([
            'warehouse_id' => $this->warehouse->id,
            'product_id'   => $this->product->id,
            'quantity'     => 100,
            'average_cost' => 50,
        ]);

        $this->b2bCustomer = Contact::factory()->customer()->create([
            'name'       => 'عميل قياسي B2B',
            'tax_number' => '310987654300003',
            'address'    => 'الرياض - حي المعذر',
        ]);

        $this->b2cCustomer = Contact::factory()->customer()->create([
            'name'       => 'عميل مبسط B2C',
            'tax_number' => null,
        ]);

        $this->cashMethod = PaymentMethod::factory()->create(['type' => 'cash']);
        $this->saleService = app(SaleService::class);

        $this->actingAs($this->admin);
    }

    /**
     * @return array{0: ZatcaEgsUnit, 1: ZatcaEgsCertificate}
     */
    private function createActiveEgsForBranch(Business $business, Branch $branch, string $portalMode = 'developer'): array
    {
        $serial = '1-EliteERP|2-V2|3-' . Str::upper(Str::random(6));
        $unit = ZatcaEgsUnit::create([
            'business_id'       => $business->id,
            'branch_id'         => $branch->id,
            'name'              => "EGS {$branch->code}",
            'egs_serial'        => $serial,
            'portal_mode'       => $portalMode,
            'onboarding_status' => ZatcaEgsUnit::STATUS_ACTIVE,
            'is_active'         => true,
        ]);

        $crypto = app(ZatcaCryptoService::class);
        $csrData = new ZatcaCsrData(
            commonName: 'ELITE-E4-310122393500003',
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

        $tempCnf = tempnam(sys_get_temp_dir(), 'z_e4_');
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
            'secret_encrypted'      => 'PROD-SECRET-E4',
            'private_key_encrypted' => $generated['private_key_pem'],
            'request_id'            => 'REQ-E4-1',
            'expires_at'            => now()->addYear(),
            'is_current'            => true,
        ]);

        return [$unit, $cert];
    }

    public function test_sale_service_dispatches_sync_job_only_for_confirmed_order_and_return_when_instant_and_egs_active(): void
    {
        Queue::fake();

        // 1. Without EGS unit -> no job dispatched
        ZatcaSetting::current()->update(['auto_sync_schedule' => 'instant']);

        $orderWithoutEgs = $this->saleService->create([
            'branch_id'    => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id'   => $this->b2cCustomer->id,
            'date'         => now()->toDateString(),
            'lines'        => [[
                'product_id' => $this->product->id,
                'quantity'   => 1,
                'unit_price' => 100,
            ]],
        ]);
        $this->assertSame('confirmed', $orderWithoutEgs->status);
        Queue::assertNothingPushed();

        // 2. With active EGS unit + auto_sync_schedule = 'none' -> no job dispatched
        [$unit] = $this->createActiveEgsForBranch($this->business, $this->branch, 'developer');
        ZatcaSetting::current()->update(['auto_sync_schedule' => 'none']);

        $this->saleService->create([
            'branch_id'    => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id'   => $this->b2cCustomer->id,
            'date'         => now()->toDateString(),
            'lines'        => [[
                'product_id' => $this->product->id,
                'quantity'   => 1,
                'unit_price' => 100,
            ]],
        ]);
        Queue::assertNothingPushed();

        // 3. With active EGS unit + auto_sync_schedule = 'instant' -> dispatches for SaleOrder & SaleReturn, never for Draft/Quotation
        ZatcaSetting::current()->update(['auto_sync_schedule' => 'instant']);

        $this->saleService->createDraft([
            'branch_id'    => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id'   => $this->b2cCustomer->id,
            'date'         => now()->toDateString(),
            'lines'        => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100]],
        ]);

        $this->saleService->createQuotation([
            'branch_id'    => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id'   => $this->b2cCustomer->id,
            'date'         => now()->toDateString(),
            'lines'        => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100]],
        ]);
        Queue::assertNothingPushed();

        $confirmedOrder = $this->saleService->create([
            'branch_id'    => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id'   => $this->b2cCustomer->id,
            'date'         => now()->toDateString(),
            'lines'        => [['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 100]],
        ]);

        Queue::assertPushed(SyncZatcaDocumentJob::class, function (SyncZatcaDocumentJob $job) use ($confirmedOrder, $unit) {
            return $job->documentType === 'SaleOrder'
                && $job->documentId === $confirmedOrder->id
                && $job->businessId === $this->business->id
                && $job->branchId === $this->branch->id
                && $job->egsUnitId === $unit->id
                && $job->portalMode === 'developer';
        });

        $origLine = $confirmedOrder->lines->first();
        $confirmedReturn = $this->saleService->createReturn([
            'original_sale_id' => $confirmedOrder->id,
            'date'             => now()->toDateString(),
            'refund_method'    => 'credit',
            'lines'            => [[
                'original_line_id' => $origLine->id,
                'quantity'         => 1,
            ]],
        ]);

        Queue::assertPushed(SyncZatcaDocumentJob::class, function (SyncZatcaDocumentJob $job) use ($confirmedReturn, $unit) {
            return $job->documentType === 'SaleReturn'
                && $job->documentId === $confirmedReturn->id
                && $job->businessId === $this->business->id
                && $job->branchId === $this->branch->id
                && $job->egsUnitId === $unit->id;
        });
    }

    public function test_pos_checkout_and_sale_create_never_fail_when_zatca_queue_throws_or_egs_missing(): void
    {
        // Even if Queue::dispatch throws inside afterCommit, SaleService & PosCheckoutService MUST succeed
        ZatcaSetting::current()->update(['auto_sync_schedule' => 'instant']);
        $this->createActiveEgsForBranch($this->business, $this->branch, 'developer');

        Queue::shouldReceive('connection')->andThrow(new \RuntimeException('Queue broker down'));

        $stockBefore = (float) StockBalance::where('warehouse_id', $this->warehouse->id)->where('product_id', $this->product->id)->value('quantity');
        $journalsBefore = JournalEntry::count();

        $order = $this->saleService->create([
            'branch_id'    => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id'   => $this->b2bCustomer->id,
            'date'         => now()->toDateString(),
            'lines'        => [['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 100]],
        ]);

        $this->assertSame('confirmed', $order->status);
        $this->assertSame($journalsBefore + 1, JournalEntry::count());
        $this->assertGreaterThan(0, ContactLedgerEntry::where('reference_id', $order->id)->count());

        $treasury = Treasury::where('branch_id', $this->branch->id)->first()
            ?? Treasury::create([
                'branch_id'       => $this->branch->id,
                'name'            => 'خزينة E4',
                'is_active'       => true,
                'opening_balance' => 0,
            ]);

        $session = PosSession::create([
            'session_number'  => 'POS-E4-001',
            'branch_id'       => $this->branch->id,
            'warehouse_id'    => $this->warehouse->id,
            'treasury_id'     => $treasury->id,
            'fiscal_year_id'  => $this->fiscalYear->id,
            'user_id'         => $this->admin->id,
            'opening_balance' => 0,
            'opened_at'       => now(),
            'status'          => 'open',
        ]);

        $posOrder = app(PosCheckoutService::class)->checkout([
            'pos_session_id' => $session->id,
            'contact_id'     => $this->b2cCustomer->id,
            'lines'          => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100]],
            'payments'       => [['payment_method_id' => $this->cashMethod->id, 'amount' => 115]],
        ], $this->admin);

        $this->assertSame('confirmed', $posOrder->status);
        $stockAfter = (float) StockBalance::where('warehouse_id', $this->warehouse->id)->where('product_id', $this->product->id)->value('quantity');
        $this->assertSame($stockBefore - 3, $stockAfter);
        // 1 entry for credit sale invoice + 2 entries for POS checkout (invoice + payment)
        $this->assertSame($journalsBefore + 3, JournalEntry::count());
    }

    public function test_manual_controller_sync_for_b2b_b2c_and_return_381_and_reconcile_uncertain(): void
    {
        [$unit] = $this->createActiveEgsForBranch($this->business, $this->branch, 'developer');

        $b2bOrder = $this->saleService->create([
            'branch_id'    => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id'   => $this->b2bCustomer->id,
            'date'         => now()->toDateString(),
            'lines'        => [['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 100]],
        ]);

        $b2cOrder = $this->saleService->create([
            'branch_id'    => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id'   => $this->b2cCustomer->id,
            'date'         => now()->toDateString(),
            'lines'        => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100]],
        ]);

        $b2cReturn = $this->saleService->createReturn([
            'original_sale_id' => $b2cOrder->id,
            'date'             => now()->toDateString(),
            'refund_method'    => 'cash',
            'lines'            => [[
                'original_line_id' => $b2cOrder->lines->first()->id,
                'quantity'         => 1,
            ]],
        ]);

        $journalsBeforeSync = JournalEntry::count();
        $clearedQr = base64_encode('E4-CLEARED-QR');

        Http::fake([
            'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal/invoices/clearance/single' => function (Request $request) use ($clearedQr) {
                $signedXml = base64_decode((string) $request['invoice'], true);
                $stamped = str_replace('</ext:UBLExtensions>', '<ext:ZatcaClearanceStamp>CLEARED</ext:ZatcaClearanceStamp></ext:UBLExtensions>', (string) $signedXml);
                $clearedXml = app(ZatcaQrCodeService::class)->injectQrIntoSignedXml($stamped, $clearedQr);

                return Http::response([
                    'clearanceStatus'   => 'CLEARED',
                    'clearedInvoice'    => base64_encode($clearedXml),
                    'validationResults' => ['status' => 'PASS', 'warningMessages' => [], 'errorMessages' => []],
                ], 200);
            },
            'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal/invoices/reporting/single' => Http::response([
                'reportingStatus'   => 'REPORTED',
                'validationResults' => ['status' => 'PASS', 'warningMessages' => [], 'errorMessages' => []],
            ], 200),
        ]);

        $this->post("/tax-zakat/sales/{$b2bOrder->id}/sync", ['egs_unit_id' => $unit->id])
            ->assertSessionHas('success');
        $this->post("/tax-zakat/sales/{$b2cOrder->id}/sync")
            ->assertSessionHas('success');
        $this->post("/tax-zakat/returns/{$b2cReturn->id}/sync")
            ->assertSessionHas('success');

        $this->assertSame('accepted', $b2bOrder->fresh()->zatca_status);
        $this->assertSame($clearedQr, $b2bOrder->fresh()->qr_code);
        $this->assertSame('accepted', $b2cOrder->fresh()->zatca_status);
        $this->assertSame('accepted', $b2cReturn->fresh()->zatca_status);
        $this->assertSame(3, ZatcaDocument::count());
        $this->assertSame($journalsBeforeSync, JournalEntry::count());

        // Uncertain manual reconciliation via controller
        $uncertainOrder = $this->saleService->create([
            'branch_id'    => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id'   => $this->b2cCustomer->id,
            'date'         => now()->toDateString(),
            'lines'        => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100]],
        ]);

        Http::fake([
            'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal/invoices/reporting/single' => fn () => throw new ConnectionException('Timeout'),
        ]);

        $this->post("/tax-zakat/sales/{$uncertainOrder->id}/sync")->assertSessionHasErrors('error');
        $uncertainDoc = $uncertainOrder->latestZatcaDocument()->firstOrFail();
        $this->assertSame(ZatcaDocument::STATUS_UNCERTAIN, $uncertainDoc->status);

        $this->post("/tax-zakat/documents/{$uncertainDoc->id}/reconcile", [
            'action' => 'confirm_accepted',
            'note'   => 'تم التحقق من بوابة فاتورة',
        ])->assertSessionHas('success');

        $this->assertSame(ZatcaDocument::STATUS_REPORTED, $uncertainDoc->fresh()->status);
        $this->assertSame('accepted', $uncertainOrder->fresh()->zatca_status);
    }

    public function test_cross_business_and_cross_branch_isolation_blocks_sync_and_egs_unit_override(): void
    {
        [$unitA] = $this->createActiveEgsForBranch($this->business, $this->branch, 'developer');

        // Create a second independent Business + Branch + EGS unit
        $businessB = Business::create(['name' => 'منشأة أخرى معزولة', 'tax_number' => '310555555500003']);
        $branchB = Branch::create(['business_id' => $businessB->id, 'name' => 'فرع المنشأة B', 'code' => 'BR-B', 'is_active' => true]);
        [$unitB] = $this->createActiveEgsForBranch($businessB, $branchB, 'developer');

        $orderA = $this->saleService->create([
            'branch_id'    => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id'   => $this->b2cCustomer->id,
            'date'         => now()->toDateString(),
            'lines'        => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100]],
        ]);

        // 1. Passing Business B's EGS unit to Business A's order must be rejected with 403
        $this->post("/tax-zakat/sales/{$orderA->id}/sync", ['egs_unit_id' => $unitB->id])
            ->assertStatus(403);

        // 2. User belonging to Business B cannot sync Business A's order even if given zakat.sync (404 from BranchScope or 403 from authorizeBranchId)
        $userB = User::factory()->create(['branch_id' => $branchB->id, 'is_active' => true]);
        $userB->givePermissionTo(['zakat.view', 'zakat.sync']);

        $res = $this->actingAs($userB)
            ->post("/tax-zakat/sales/{$orderA->id}/sync", ['egs_unit_id' => $unitA->id]);
        $this->assertTrue(in_array($res->status(), [403, 404], true));

        // Even with branches.view_all, cross-business userB is blocked with 403
        \Spatie\Permission\Models\Permission::findOrCreate('branches.view_all', 'web');
        $userB->givePermissionTo('branches.view_all');
        $this->actingAs($userB)
            ->post("/tax-zakat/sales/{$orderA->id}/sync", ['egs_unit_id' => $unitA->id])
            ->assertStatus(403);
    }
}
