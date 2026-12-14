<?php

namespace Tests\Feature\PhaseD3;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\ZatcaBranchConfig;
use App\Models\ZatcaSetting;
use App\Models\ZatcaSyncLog;
use App\Services\ZatcaService;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PhaseASeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ZakatModuleTest extends TestCase
{
    use RefreshDatabase;

    protected Business $business;
    protected Branch $branch1;
    protected Branch $branch2;
    protected Warehouse $warehouse1;
    protected Warehouse $warehouse2;
    protected FiscalYear $fiscalYear;
    protected User $admin;
    protected Contact $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PhaseASeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->business   = Business::firstOrFail();
        $this->branch1    = Branch::firstOrFail();
        $this->warehouse1 = Warehouse::where('branch_id', $this->branch1->id)->firstOrFail();

        $this->branch2 = Branch::factory()->create([
            'business_id' => $this->business->id,
            'name'        => 'فرع جدة',
            'code'        => 'JED',
            'is_active'   => true,
        ]);
        $this->warehouse2 = Warehouse::factory()->create([
            'branch_id' => $this->branch2->id,
            'name'      => 'مستودع جدة',
            'is_active' => true,
        ]);

        $this->fiscalYear = FiscalYear::firstOrFail();

        $this->admin = User::factory()->create([
            'branch_id' => $this->branch1->id,
            'is_active' => true,
        ]);
        $this->admin->assignRole(Role::where('name', 'مدير النظام')->firstOrFail());

        $this->customer = Contact::factory()->create([
            'type'      => 'customer',
            'name'      => 'عميل الزكاة',
            'phone'     => '0500000001',
            'is_active' => true,
        ]);
    }

    private function createSale(Branch $branch, Warehouse $warehouse, string $number, float $total = 115.00): SaleOrder
    {
        return SaleOrder::create([
            'order_number'   => $number,
            'date'           => $this->fiscalYear->start_date->format('Y-m-d'),
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id'     => $this->customer->id,
            'branch_id'      => $branch->id,
            'warehouse_id'   => $warehouse->id,
            'user_id'        => $this->admin->id,
            'subtotal'       => 100.00,
            'tax_amount'     => 15.00,
            'total_amount'   => $total,
            'paid_amount'    => $total,
            'payment_status' => 'paid',
            'status'         => 'confirmed',
        ]);
    }

    private function createBranchConfig(Branch $branch, string $mode = 'developer', bool $onboarded = true): ZatcaBranchConfig
    {
        return ZatcaBranchConfig::create([
            'branch_id'           => $branch->id,
            'portal_mode'         => $mode,
            'otp'                 => '123456',
            'email'               => 'zatca@example.com',
            'common_name'         => $branch->name,
            'country_code'        => 'SA',
            'organizational_unit' => 'IT',
            'organization_name'   => 'شركة الاختبار',
            'egs_serial'          => '1-TST|2-TST|3-123',
            'vat_number'          => '300000000000003',
            'vat_name'            => 'شركة الاختبار',
            'invoice_type'        => 'Together (B2B & B2C Invoice)',
            'registered_address'  => 'الرياض',
            'business_category'   => 'تجارة الإلكترونيات',
            'crn'                 => '1010101010',
            'street_name'         => 'العليا',
            'building_number'     => '1234',
            'plot_identification' => '5678',
            'subdivision'         => 'العليا',
            'city_name'           => 'الرياض',
            'postal_zone'         => '12345',
            'country_name'        => 'المملكة العربية السعودية',
            'is_onboarded'        => $onboarded,
        ]);
    }

    public function test_zakat_screens_kpi_permissions_and_branch_isolation(): void
    {
        $sale1 = $this->createSale($this->branch1, $this->warehouse1, 'INV-ZAT-001');
        $sale2 = $this->createSale($this->branch2, $this->warehouse2, 'INV-ZAT-002');
        $sale2->update(['zatca_status' => 'accepted', 'zatca_portal_mode' => 'developer']);

        SaleReturn::create([
            'return_number'    => 'CN2026/0001',
            'date'             => $this->fiscalYear->start_date->format('Y-m-d'),
            'fiscal_year_id'   => $this->fiscalYear->id,
            'original_sale_id' => $sale1->id,
            'contact_id'       => $this->customer->id,
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'user_id'          => $this->admin->id,
            'total_amount'     => 50.00,
            'tax_amount'       => 6.52,
            'status'           => 'confirmed',
            'refund_method'    => 'cash',
        ]);

        // Admin views all tabs & KPI
        $this->actingAs($this->admin)->get('/tax-zakat?tab=sales')->assertStatus(200);
        $this->actingAs($this->admin)->get('/tax-zakat?tab=returns')->assertStatus(200);
        $this->actingAs($this->admin)->get('/tax-zakat?tab=onboarding')->assertStatus(200);

        // Unauthorized user gets 403
        $noPermUser = User::factory()->create(['branch_id' => $this->branch1->id, 'is_active' => true]);
        $this->actingAs($noPermUser)->get('/tax-zakat')->assertStatus(403);

        // Branch 2 user cannot sync branch 1 invoice
        $branch2User = User::factory()->create(['branch_id' => $this->branch2->id, 'is_active' => true]);
        $branch2User->givePermissionTo(['zakat.view', 'zakat.sync']);
        $res = $this->actingAs($branch2User)->post("/tax-zakat/sales/{$sale1->id}/sync");
        $this->assertTrue(in_array($res->status(), [403, 404], true));
    }

    public function test_single_and_bulk_sync_idempotency_and_return_sync_with_configured_gateway(): void
    {
        $this->actingAs($this->admin);
        $this->createBranchConfig($this->branch1, 'developer', true);

        Config::set('services.zatca.endpoints.developer', 'https://zatca-dev.test');
        Http::fake([
            'https://zatca-dev.test/*' => Http::response(['status' => 'REPORTED'], 200),
        ]);

        $sale1 = $this->createSale($this->branch1, $this->warehouse1, 'INV-ZAT-101');
        $sale2 = $this->createSale($this->branch1, $this->warehouse1, 'INV-ZAT-102');

        // Single sync
        $this->post("/tax-zakat/sales/{$sale1->id}/sync")->assertSessionHas('success');
        $sale1->refresh();
        $this->assertSame('accepted', $sale1->zatca_status);
        $this->assertNotNull($sale1->zatca_uuid);
        $this->assertNotNull($sale1->invoice_hash);
        $this->assertNotNull($sale1->qr_code);

        // Idempotency: re-syncing accepted invoice sends no extra HTTP request
        $this->post("/tax-zakat/sales/{$sale1->id}/sync")->assertSessionHas('success');
        Http::assertSentCount(1);

        // Bulk sync (includes already-accepted sale1 and pending sale2 -> only sale2 sent)
        $this->post('/tax-zakat/sales/bulk-sync', [
            'invoice_ids' => [$sale1->id, $sale2->id],
        ])->assertSessionHas('success');
        $this->assertSame('accepted', $sale2->fresh()->zatca_status);
        Http::assertSentCount(2);

        // Return sync
        $ret = SaleReturn::create([
            'return_number'    => 'CN2026/0101',
            'date'             => $this->fiscalYear->start_date->format('Y-m-d'),
            'fiscal_year_id'   => $this->fiscalYear->id,
            'original_sale_id' => $sale1->id,
            'contact_id'       => $this->customer->id,
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'user_id'          => $this->admin->id,
            'total_amount'     => 115.00,
            'tax_amount'       => 15.00,
            'status'           => 'confirmed',
            'refund_method'    => 'cash',
        ]);

        $this->post("/tax-zakat/returns/{$ret->id}/sync")->assertSessionHas('success');
        $this->assertSame('accepted', $ret->fresh()->zatca_status);
        $this->assertSame(3, ZatcaSyncLog::where('status', 'accepted')->count());
    }

    public function test_unconfigured_or_connection_error_records_rejected_honestly(): void
    {
        $this->actingAs($this->admin);
        $this->createBranchConfig($this->branch1, 'developer', false);

        $sale = $this->createSale($this->branch1, $this->warehouse1, 'INV-ZAT-ERR1');

        // 1. No endpoint configured
        Config::set('services.zatca.endpoints.developer', null);
        $this->post("/tax-zakat/sales/{$sale->id}/sync")->assertSessionHasErrors('error');
        $this->assertSame('rejected', $sale->fresh()->zatca_status);
        $this->assertNotNull($sale->fresh()->zatca_error);

        // 2. ConnectionException
        Config::set('services.zatca.endpoints.developer', 'https://zatca-down.test');
        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $this->post("/tax-zakat/sales/{$sale->id}/sync")->assertSessionHasErrors('error');
        $this->assertSame('rejected', $sale->fresh()->zatca_status);
        $this->assertSame(2, ZatcaSyncLog::where('status', 'rejected')->count());
    }

    public function test_accepted_invoice_and_return_cannot_be_modified_or_deleted_and_simulation_reset_skips_core(): void
    {
        $this->actingAs($this->admin);

        $devSale = $this->createSale($this->branch1, $this->warehouse1, 'INV-DEV-1');
        $devSale->update(['zatca_status' => 'accepted', 'zatca_portal_mode' => 'developer']);

        $coreSale = $this->createSale($this->branch1, $this->warehouse1, 'INV-CORE-1');
        $coreSale->update(['zatca_status' => 'accepted', 'zatca_portal_mode' => 'core']);

        // Cannot update accepted sale
        try {
            $devSale->update(['notes' => 'تعديل غير مسموح']);
            $this->fail('Expected DomainException when updating accepted sale.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('ZATCA', $e->getMessage());
        }

        // Cannot delete accepted sale
        try {
            $coreSale->delete();
            $this->fail('Expected DomainException when deleting accepted sale.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('ZATCA', $e->getMessage());
        }

        // Cancel simulation resets developer/simulation only, never core
        $this->post('/tax-zakat/simulation/cancel')->assertSessionHas('success');
        $this->assertNull($devSale->fresh()->zatca_status);
        $this->assertSame('accepted', $coreSale->fresh()->zatca_status);
    }

    public function test_onboarding_and_compliance_settings_persistence(): void
    {
        $this->actingAs($this->admin);

        // Compliance settings
        $this->post('/tax-zakat/settings/compliance', [
            'disable_discount'      => true,
            'disable_order_tax'     => false,
            'default_zero_discount' => true,
        ])->assertSessionHas('success');

        $settings = ZatcaSetting::current();
        $this->assertTrue($settings->disable_discount);
        $this->assertFalse($settings->disable_order_tax);

        // Auto sync
        $this->post('/tax-zakat/settings/auto-sync', [
            'auto_sync_schedule' => 'hourly',
        ])->assertSessionHas('success');
        $this->assertSame('hourly', ZatcaSetting::current()->auto_sync_schedule);

        // Branch onboarding with fake gateway
        Config::set('services.zatca.endpoints.core', 'https://zatca-core.test');
        Http::fake([
            'https://zatca-core.test/*' => Http::response(['csid' => 'TEST-CSID'], 200),
        ]);

        $this->post("/tax-zakat/onboarding/{$this->branch1->id}", [
            'portal_mode'         => 'core',
            'otp'                 => '123456',
            'email'               => 'test@example.com',
            'common_name'         => $this->branch1->name,
            'country_code'        => 'SA',
            'organizational_unit' => 'Sales',
            'organization_name'   => 'Test Org',
            'egs_serial'          => '1-TST|2-TST|3-999',
            'vat_number'          => '300000000000003',
            'vat_name'            => 'Test Org',
            'invoice_type'        => 'Together (B2B & B2C Invoice)',
            'registered_address'  => 'Riyadh',
            'business_category'   => 'Retail',
            'crn'                 => '1010101010',
            'street_name'         => 'Olaya',
            'building_number'     => '1234',
            'plot_identification' => '5678',
            'subdivision'         => 'Olaya',
            'city_name'           => 'Riyadh',
            'postal_zone'         => '12345',
            'country_name'        => 'المملكة العربية السعودية',
        ])->assertSessionHas('success');

        $cfg = ZatcaBranchConfig::where('branch_id', $this->branch1->id)->firstOrFail();
        $this->assertTrue($cfg->is_onboarded);
        $this->assertSame('core', $cfg->portal_mode);
    }
}
