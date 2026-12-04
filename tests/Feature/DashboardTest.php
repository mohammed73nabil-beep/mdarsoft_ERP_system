<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchasePayment;
use App\Models\PurchaseRequest;
use App\Models\Quotation;
use App\Models\SaleDraft;
use App\Models\SaleOrder;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\Shipment;
use App\Models\StockBalance;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\AccountCodes;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PhaseASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;
use Tests\Traits\CreatesAdminUser;

class DashboardTest extends TestCase
{
    use RefreshDatabase, CreatesAdminUser;

    private FiscalYear $fiscalYear;
    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PhaseASeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->business = Business::first() ?? Business::create(['name' => 'شركة الاختبار المتكاملة']);
        $this->business->update(['name' => 'شركة النخبة التجارية']);

        $this->fiscalYear = FiscalYear::first() ?? FiscalYear::create([
            'business_id' => $this->business->id,
            'name'        => '2026',
            'start_date'  => '2026-01-01',
            'end_date'    => '2026-12-31',
            'status'      => 'open',
        ]);
    }

    public function test_dashboard_computes_real_financial_kpis_charts_dues_alerts_and_pending_queues(): void
    {
        $admin = $this->createAdminUser();
        $branch1 = Branch::first() ?? Branch::factory()->create(['business_id' => $this->business->id, 'name' => 'الفرع الرئيسي']);
        $branch2 = Branch::factory()->create(['business_id' => $this->business->id, 'name' => 'فرع جدة', 'is_active' => true]);
        $wh1 = Warehouse::first() ?? Warehouse::factory()->create(['branch_id' => $branch1->id, 'name' => 'مخزن رئيسي']);

        $customer = Contact::factory()->customer()->create(['name' => 'عميل لوحة 1', 'next_visit_date' => now()->subDay()->toDateString()]);
        $supplier = Contact::factory()->supplier()->create(['name' => 'مورد لوحة 1']);
        $cashMethod = PaymentMethod::first() ?? PaymentMethod::create(['name' => 'نقدي', 'type' => 'cash', 'is_active' => true]);

        $today = now()->toDateString();

        // 1. Confirmed SaleOrder: 1000 excl tax + 150 tax = 1150 total, paid 400 -> due = 750
        $sale = SaleOrder::factory()->create([
            'contact_id'     => $customer->id,
            'branch_id'      => $branch1->id,
            'warehouse_id'   => $wh1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'user_id'        => $admin->id,
            'date'           => $today,
            'subtotal'       => 1000,
            'tax_amount'     => 150,
            'total_amount'   => 1150,
            'paid_amount'    => 400,
            'payment_status' => 'partial',
            'status'         => 'confirmed',
        ]);
        SalePayment::create([
            'sale_order_id'     => $sale->id,
            'date'              => $today,
            'amount'            => 400,
            'payment_method_id' => $cashMethod->id,
            'created_by'        => $admin->id,
        ]);

        // Cancelled sale + Quotation + Held Draft must NOT inflate netSales
        SaleOrder::factory()->create([
            'contact_id'     => $customer->id,
            'branch_id'      => $branch1->id,
            'warehouse_id'   => $wh1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => $today,
            'subtotal'       => 5000,
            'tax_amount'     => 750,
            'total_amount'   => 5750,
            'status'         => 'cancelled',
        ]);
        Quotation::create([
            'quotation_number' => 'QUO-TEST-1',
            'date'             => $today,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'contact_id'       => $customer->id,
            'branch_id'        => $branch1->id,
            'warehouse_id'     => $wh1->id,
            'user_id'          => $admin->id,
            'status'           => 'sent',
            'total_amount'     => 900,
        ]);
        SaleDraft::create([
            'draft_number'   => 'DRF-TEST-1',
            'date'           => $today,
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id'     => $customer->id,
            'branch_id'      => $branch1->id,
            'warehouse_id'   => $wh1->id,
            'user_id'        => $admin->id,
            'is_held'        => true,
            'total_amount'   => 300,
        ]);

        // 2. Confirmed SaleReturn (excl tax 200) -> netSales = 1000 - 200 = 800.00
        SaleReturn::create([
            'return_number'    => 'SR-DASH-1',
            'original_sale_id' => $sale->id,
            'contact_id'       => $customer->id,
            'branch_id'        => $branch1->id,
            'warehouse_id'     => $wh1->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'user_id'          => $admin->id,
            'date'             => $today,
            'subtotal'         => 200,
            'tax_amount'       => 30,
            'total_amount'     => 230,
            'status'           => 'confirmed',
        ]);

        // 3. PurchaseOrder received (500 excl tax, paid 200) vs confirmed unreceived (900)
        $receivedPO = PurchaseOrder::factory()->create([
            'contact_id'     => $supplier->id,
            'branch_id'      => $branch1->id,
            'warehouse_id'   => $wh1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => $today,
            'subtotal'       => 500,
            'tax_amount'     => 75,
            'total_amount'   => 575,
            'paid_amount'    => 200,
            'payment_status' => 'partial',
            'status'         => 'received',
        ]);
        PurchasePayment::create([
            'purchase_order_id' => $receivedPO->id,
            'date'              => $today,
            'amount'            => 200,
            'payment_method_id' => $cashMethod->id,
            'created_by'        => $admin->id,
        ]);
        PurchaseOrder::factory()->create([
            'contact_id'     => $supplier->id,
            'branch_id'      => $branch1->id,
            'warehouse_id'   => $wh1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => $today,
            'subtotal'       => 900,
            'tax_amount'     => 135,
            'total_amount'   => 1035,
            'paid_amount'    => 0,
            'payment_status' => 'unpaid',
            'status'         => 'confirmed', // NOT received yet -> excluded from netPurchases & purchasesDues, counted in pending
        ]);
        PurchaseRequest::create([
            'request_number' => 'PR-DASH-1',
            'date'           => $today,
            'supplier_id'    => $supplier->id,
            'branch_id'      => $branch1->id,
            'warehouse_id'   => $wh1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'status'         => 'ordered',
            'created_by'     => $admin->id,
        ]);

        // 4. Posted GL entries: Cash +2500, Sales Revenue 4100 +800, COGS 5100 +500 -> Gross Profit = 300
        $cashAcc = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $revAcc  = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();
        $cogsAcc = Account::where('code', AccountCodes::COGS)->firstOrFail();
        $invAcc  = Account::where('code', AccountCodes::INVENTORY)->firstOrFail();

        $je = JournalEntry::create([
            'entry_number'   => 'JE-DASH-01',
            'date'           => $today,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $branch1->id,
            'description'    => 'قيد اختبار اللوحة',
            'status'         => 'posted',
            'posted_at'      => now(),
            'posted_by'      => $admin->id,
            'created_by'     => $admin->id,
        ]);
        JournalLine::create(['journal_entry_id' => $je->id, 'account_id' => $cashAcc->id, 'debit' => 2500, 'credit' => 0]);
        JournalLine::create(['journal_entry_id' => $je->id, 'account_id' => $revAcc->id,  'debit' => 0,    'credit' => 800]);
        JournalLine::create(['journal_entry_id' => $je->id, 'account_id' => $cogsAcc->id, 'debit' => 500,  'credit' => 0]);
        JournalLine::create(['journal_entry_id' => $je->id, 'account_id' => $invAcc->id,  'debit' => 0,    'credit' => 2200]);

        // 5. Stock alerts + Shipment
        $lowProduct = Product::factory()->create([
            'name'          => 'شاشة منخفضة المخزون',
            'type'          => 'single',
            'tracking_type' => 'none',
            'reorder_level' => 10,
            'is_active'     => true,
        ]);
        $serviceProduct = Product::factory()->create([
            'name'          => 'خدمة صيانة',
            'type'          => 'service',
            'tracking_type' => 'none',
            'reorder_level' => 5,
            'is_active'     => true,
        ]);
        StockBalance::create(['product_id' => $lowProduct->id, 'warehouse_id' => $wh1->id, 'quantity' => 3, 'avg_cost' => 100]);
        StockBalance::create(['product_id' => $serviceProduct->id, 'warehouse_id' => $wh1->id, 'quantity' => 0, 'avg_cost' => 0]);

        Shipment::create([
            'sale_order_id' => $sale->id,
            'status'        => 'pending',
        ]);

        $response = $this->actingAs($admin)->get('/');
        $response->assertOk()->assertInertia(fn ($page) => $page->component('Dashboard'));

        $props = $response->viewData('page')['props'];

        // Shared company name
        $this->assertEquals('شركة النخبة التجارية', $props['company']['name']);

        // KPI accuracy
        $this->assertEquals('800.00', $props['stats']['netSales']);
        $this->assertEquals('1,000.00', $props['stats']['todaySales']);
        $this->assertEquals(1, $props['stats']['todaySalesCount']);
        $this->assertEquals('500.00', $props['stats']['netPurchases']);
        $this->assertEquals(1, $props['stats']['pendingReceiptCount']);
        $this->assertEquals('2,500.00', $props['stats']['cashBankBalance']);
        $this->assertEquals('400.00', $props['stats']['periodReceipts']);
        $this->assertEquals('200.00', $props['stats']['periodPayments']);
        $this->assertEquals('300.00', $props['stats']['grossProfit']);
        $this->assertEquals('300.00', $props['stats']['stockValuation']); // 3 * 100

        // Dues accuracy (confirmed PO excluded from dues, only received/completed included)
        $this->assertEquals(1, $props['dues']['salesCount']);
        $this->assertEquals(750.0, $props['dues']['sales'][0]['due_amount']);
        $this->assertEquals(1, $props['dues']['purchasesCount']);
        $this->assertEquals(375.0, $props['dues']['purchases'][0]['due_amount']);

        // Stock alert excludes service products
        $this->assertEquals(1, $props['alerts']['stockAlertsCount']);
        $this->assertEquals($lowProduct->id, $props['alerts']['stockAlerts'][0]['product_id']);

        // Overdue customer visit surfaced
        $this->assertEquals(1, $props['alerts']['visitsCount']);
        $this->assertTrue($props['alerts']['visits'][0]['is_overdue']);

        // Pending queues
        $this->assertEquals(1, $props['pending']['shipmentsCount']);
        $this->assertEquals(2, $props['pending']['purchaseQueueCount']); // 1 confirmed PO + 1 ordered PR
        $this->assertEquals(2, $props['pending']['salesQueueCount']);    // 1 sent Quotation + 1 held Draft

        // Charts structure
        $this->assertCount(30, $props['charts']['dailySeries']);
        $this->assertEquals('branches', $props['charts']['distributionType']);
    }

    public function test_dashboard_enforces_branch_isolation_cost_privacy_and_role_filters(): void
    {
        $branch1 = Branch::factory()->create(['business_id' => $this->business->id, 'name' => 'فرع 1']);
        $branch2 = Branch::factory()->create(['business_id' => $this->business->id, 'name' => 'فرع 2']);
        $wh1 = Warehouse::factory()->create(['branch_id' => $branch1->id]);
        $wh2 = Warehouse::factory()->create(['branch_id' => $branch2->id]);

        $customer = Contact::factory()->customer()->create();
        $today = now()->toDateString();

        SaleOrder::factory()->create([
            'contact_id'     => $customer->id,
            'branch_id'      => $branch1->id,
            'warehouse_id'   => $wh1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => $today,
            'subtotal'       => 100,
            'tax_amount'     => 0,
            'total_amount'   => 100,
            'paid_amount'    => 0,
            'payment_status' => 'unpaid',
            'status'         => 'confirmed',
        ]);
        SaleOrder::factory()->create([
            'contact_id'     => $customer->id,
            'branch_id'      => $branch2->id,
            'warehouse_id'   => $wh2->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => $today,
            'subtotal'       => 900,
            'tax_amount'     => 0,
            'total_amount'   => 900,
            'paid_amount'    => 0,
            'payment_status' => 'unpaid',
            'status'         => 'confirmed',
        ]);

        // Branch 1 accountant WITHOUT branches.view_all and WITHOUT inventory.view_cost
        $branch1Accountant = User::factory()->create(['branch_id' => $branch1->id]);
        $branch1Accountant->givePermissionTo([
            Permission::firstOrCreate(['name' => 'accounting.view']),
            Permission::firstOrCreate(['name' => 'sales.all.view']),
        ]);

        // Even if trying to tamper with ?branch_id=branch2, only branch1 figures are returned & cost is hidden
        $res = $this->actingAs($branch1Accountant)->get("/?branch_id={$branch2->id}");
        $res->assertOk();
        $props = $res->viewData('page')['props'];

        $this->assertEquals('100.00', $props['stats']['netSales']);
        $this->assertNull($props['stats']['stockValuation']);
        $this->assertCount(1, $props['dues']['sales']);
        $this->assertNotEquals('branches', $props['charts']['distributionType']);

        // Unassigned user without branches.view_all gets strict 0 / empty isolation
        $unassignedUser = User::factory()->create(['branch_id' => null]);
        $unassignedUser->givePermissionTo([
            Permission::firstOrCreate(['name' => 'accounting.view']),
            Permission::firstOrCreate(['name' => 'sales.all.view']),
        ]);
        $resUnassigned = $this->actingAs($unassignedUser)->get('/');
        $resUnassigned->assertOk();
        $unassignedProps = $resUnassigned->viewData('page')['props'];
        $this->assertEquals('0.00', $unassignedProps['stats']['netSales']);
        $this->assertEquals(0, $unassignedProps['dues']['salesCount']);

        // Storekeeper gets operationalStats without financial stats
        $storekeeper = User::factory()->create(['branch_id' => $branch1->id]);
        $storekeeper->givePermissionTo([
            Permission::firstOrCreate(['name' => 'inventory.view']),
            Permission::firstOrCreate(['name' => 'products.view']),
        ]);
        $resStorekeeper = $this->actingAs($storekeeper)->get('/');
        $resStorekeeper->assertOk();
        $skProps = $resStorekeeper->viewData('page')['props'];
        $this->assertNull($skProps['stats']);
        $this->assertArrayHasKey('storekeeper', $skProps['operationalStats']);
    }

    public function test_dashboard_nets_reversed_and_reversal_journal_entries_to_zero(): void
    {
        $admin = $this->createAdminUser();
        $this->actingAs($admin);
        $branch = Branch::first() ?? Branch::factory()->create(['business_id' => $this->business->id]);
        $cashAcc = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $revAcc = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();
        $cogsAcc = Account::where('code', AccountCodes::COGS)->firstOrFail();
        $invAcc = Account::where('code', AccountCodes::INVENTORY)->firstOrFail();

        $journalService = app(\App\Services\JournalService::class);
        $today = now()->toDateString();

        $entry = $journalService->create([
            'date' => $today,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id' => $branch->id,
            'created_by' => $admin->id,
            'description' => 'قيد إيراد وتكلفة سيتم عكسه',
        ], [
            ['account_id' => $cashAcc->id, 'debit' => 1000.00, 'credit' => 0],
            ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 1000.00],
            ['account_id' => $cogsAcc->id, 'debit' => 400.00, 'credit' => 0],
            ['account_id' => $invAcc->id, 'debit' => 0, 'credit' => 400.00],
        ]);
        $journalService->post($entry);
        $journalService->reverse($entry->fresh());

        $response = $this->actingAs($admin)->get('/');
        $response->assertOk();
        $props = $response->viewData('page')['props'];

        $this->assertEquals('0.00', $props['stats']['cashBankBalance']);
        $this->assertEquals(0.0, $props['stats']['glRevenue4100']);
        $this->assertEquals(0.0, $props['stats']['glCogs5100']);
        $this->assertEquals('0.00', $props['stats']['grossProfit']);
    }
}
