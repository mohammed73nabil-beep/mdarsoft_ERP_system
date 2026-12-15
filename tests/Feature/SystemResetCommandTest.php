<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\DocumentSequence;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SaleOrder;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Treasury;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DocumentSequenceService;
use App\Services\SystemBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SystemResetCommandTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;
    private Branch $branch;
    private Warehouse $warehouse;
    private User $user;
    private FiscalYear $fiscalYear;
    private Account $accountCash;
    private Account $accountSales;
    private Product $product;
    private Contact $customer;
    private Contact $walkIn;

    protected function setUp(): void
    {
        parent::setUp();

        $perm = Permission::firstOrCreate(['name' => 'sales.view', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $role->givePermissionTo($perm);

        $this->business = Business::create(['name' => 'شركة الاختبار', 'is_active' => true]);
        $this->branch = Branch::create(['business_id' => $this->business->id, 'name' => 'الفرع الرئيسي', 'code' => 'MAIN', 'is_active' => true]);
        $this->warehouse = Warehouse::create(['branch_id' => $this->branch->id, 'name' => 'المستودع الرئيسي', 'code' => 'WH-MAIN', 'is_active' => true]);

        $this->user = User::factory()->create(['branch_id' => $this->branch->id, 'is_active' => true]);
        $this->user->assignRole($role);

        $this->fiscalYear = FiscalYear::create([
            'business_id' => $this->business->id,
            'name' => '2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'open',
        ]);

        $this->accountCash = Account::firstOrCreate(['code' => '1111'], ['name' => 'الصندوق', 'type' => 'asset', 'is_active' => true]);
        $this->accountSales = Account::firstOrCreate(['code' => '4111'], ['name' => 'المبيعات', 'type' => 'revenue', 'is_active' => true]);

        Treasury::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'account_id' => $this->accountCash->id,
            'name' => 'الخزينة الرئيسية',
            'current_balance' => 5000,
            'is_active' => true,
        ]);

        PaymentMethod::firstOrCreate(['name' => 'نقدي'], ['account_id' => $this->accountCash->id, 'is_active' => true]);

        $unit = Unit::firstOrCreate(['name' => 'قطعة'], ['short_name' => 'قطعة']);
        $this->product = Product::create([
            'name' => 'هاتف ذكي',
            'sku' => 'PHONE-001',
            'unit_id' => $unit->id,
            'cost_price' => 1000,
            'selling_price' => 1500,
            'is_active' => true,
        ]);

        $this->walkIn = Contact::create([
            'type' => 'customer',
            'name' => 'عميل نقدي',
            'code' => 'WALK-IN',
            'opening_balance' => 0,
        ]);

        $this->customer = Contact::create([
            'type' => 'customer',
            'name' => 'عميل آجل',
            'code' => 'CUST-01',
            'opening_balance' => 1200,
        ]);

        // Seed operational data
        SaleOrder::create([
            'branch_id' => $this->branch->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'INV-00005',
            'date' => '2026-05-01',
            'status' => 'completed',
            'payment_status' => 'paid',
            'subtotal' => 1500,
            'total_amount' => 1500,
            'paid_amount' => 1500,
        ]);

        PurchaseOrder::create([
            'branch_id' => $this->branch->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'PUR-00003',
            'date' => '2026-05-01',
            'status' => 'received',
            'subtotal' => 1000,
            'total_amount' => 1000,
            'paid_amount' => 1000,
        ]);

        $je = JournalEntry::create([
            'branch_id' => $this->branch->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'entry_number' => 'JE-00005',
            'date' => '2026-05-01',
            'description' => 'قيد مبيعات',
            'status' => 'posted',
            'created_by' => $this->user->id,
        ]);
        JournalLine::create(['journal_entry_id' => $je->id, 'account_id' => $this->accountCash->id, 'debit' => 1500, 'credit' => 0]);
        JournalLine::create(['journal_entry_id' => $je->id, 'account_id' => $this->accountSales->id, 'debit' => 0, 'credit' => 1500]);

        StockBalance::create([
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 10,
            'avg_cost' => 1000,
        ]);

        StockMovement::create([
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'type' => 'purchase_in',
            'direction' => 'in',
            'quantity' => 10,
            'unit_cost' => 1000,
            'created_by' => $this->user->id,
        ]);

        DB::table('contact_ledger_entries')->insert([
            'contact_id' => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date' => '2026-05-01',
            'debit' => 1200,
            'credit' => 0,
            'created_at' => now(),
        ]);

        DocumentSequence::create([
            'branch_id' => $this->branch->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'doc_type' => 'sale_invoice',
            'prefix' => 'INV',
            'last_number' => 5,
            'padding' => 5,
        ]);
    }

    public function test_reset_data_aborts_if_mandatory_backup_fails(): void
    {
        $mock = $this->mock(SystemBackupService::class);
        $mock->shouldReceive('createBackup')
            ->once()
            ->andThrow(new \RuntimeException('disk full'));

        $this->artisan('system:reset-data --keep-master')
            ->assertExitCode(1);

        // Operational data must remain untouched
        $this->assertSame(1, SaleOrder::count());
        $this->assertSame(1, JournalEntry::count());
    }

    public function test_reset_data_keep_master_clears_transactions_and_allows_fresh_documents(): void
    {
        $this->artisan('system:reset-data --keep-master --skip-backup')
            ->assertExitCode(0);

        // Operational tables are cleared
        $this->assertSame(0, SaleOrder::count());
        $this->assertSame(0, PurchaseOrder::count());
        $this->assertSame(0, JournalEntry::count());
        $this->assertSame(0, JournalLine::count());
        $this->assertSame(0, StockBalance::count());
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(0, DB::table('contact_ledger_entries')->count());

        // Document sequences reset to 0
        $this->assertSame(0, (int) DocumentSequence::where('doc_type', 'sale_invoice')->value('last_number'));

        // Master configuration & catalog preserved, balances zeroed
        $this->assertSame(1, Business::count());
        $this->assertSame(1, Branch::count());
        $this->assertSame(1, Warehouse::count());
        $this->assertSame(1, User::count());
        $this->assertGreaterThanOrEqual(2, Account::count());
        $this->assertSame(1, Treasury::count());
        $this->assertSame(0.0, (float) Treasury::first()->current_balance);
        $this->assertGreaterThanOrEqual(1, PaymentMethod::count());
        $this->assertSame(1, Product::count());
        $this->assertSame(2, Contact::count());
        $this->assertSame(0.0, (float) $this->customer->fresh()->opening_balance);

        // Creating new documents after reset starts from 00001 with no trigger/FK errors
        $seqService = app(DocumentSequenceService::class);
        $invNum = $seqService->getNextNumber($this->branch->id, $this->fiscalYear->id, 'sale_invoice', 'INV');
        $purNum = $seqService->getNextNumber($this->branch->id, $this->fiscalYear->id, 'purchase', 'PUR');
        $jeNum = $seqService->getNextNumber($this->branch->id, $this->fiscalYear->id, 'journal_entry', 'JE');

        $this->assertSame('INV-00001', $invNum);
        $this->assertSame('PUR-00001', $purNum);
        $this->assertSame('JE-00001', $jeNum);
    }

    public function test_reset_data_wipe_catalog_deletes_products_and_keeps_walk_in_customer(): void
    {
        $this->artisan('system:reset-data --wipe-catalog --skip-backup')
            ->assertExitCode(0);

        $this->assertSame(0, Product::count());
        $this->assertSame(1, Contact::count());
        $this->assertSame('WALK-IN', Contact::first()->code);
    }
}
