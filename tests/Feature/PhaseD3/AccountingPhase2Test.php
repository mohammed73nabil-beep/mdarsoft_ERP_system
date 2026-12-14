<?php

namespace Tests\Feature\PhaseD3;

use App\Models\Account;
use App\Models\AccountingSetting;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\SaleOrder;
use App\Models\SaleOrderLine;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\AccountCodes;
use Database\Seeders\ChartOfAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;
use Tests\Traits\CreatesAdminUser;

class AccountingPhase2Test extends TestCase
{
    use RefreshDatabase, CreatesAdminUser;

    private Business $business;
    private Branch $branch1;
    private Branch $branch2;
    private FiscalYear $fiscalYear;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAdminGate();
        $this->seed(ChartOfAccountsSeeder::class);

        $this->business = Business::factory()->create();
        $this->branch1 = Branch::factory()->create(['business_id' => $this->business->id, 'name' => 'الفرع الرئيسي']);
        $this->branch2 = Branch::factory()->create(['business_id' => $this->business->id, 'name' => 'فرع جدة']);
        $this->fiscalYear = FiscalYear::factory()->create([
            'business_id' => $this->business->id,
            'name'        => '2026',
            'status'      => 'open',
            'start_date'  => now()->startOfYear()->toDateString(),
            'end_date'    => now()->endOfYear()->toDateString(),
        ]);

        $this->admin = $this->createAdminUser();
    }

    public function test_accounting_settings_permissions_validation_and_save(): void
    {
        $unauth = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->actingAs($unauth)->get('/accounting/settings')->assertStatus(403);

        $this->actingAs($this->admin)
            ->get('/accounting/settings')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component('Accounting/Settings/Index'));

        $header = Account::where('code', '1')->firstOrFail();
        $salesRev = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();

        // Reject header account
        $this->actingAs($this->admin)
            ->post('/accounting/settings', [
                'settings' => [
                    ['key' => 'sales_revenue', 'account_id' => $header->id],
                ],
            ])
            ->assertSessionHasErrors('error');

        // Save valid leaf active account
        $this->actingAs($this->admin)
            ->post('/accounting/settings', [
                'settings' => [
                    ['key' => 'sales_revenue', 'account_id' => $salesRev->id],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('accounting_settings', [
            'key'        => 'sales_revenue',
            'account_id' => $salesRev->id,
        ]);
    }

    public function test_operational_accounting_screen_lists_and_posts_idempotently_with_branch_isolation(): void
    {
        $customer = Contact::factory()->create(['type' => 'customer', 'name' => 'عميل اختبار']);
        $wh1 = Warehouse::factory()->create(['branch_id' => $this->branch1->id]);
        $wh2 = Warehouse::factory()->create(['branch_id' => $this->branch2->id]);

        $sale1 = SaleOrder::create([
            'order_number'   => 'INV-1001',
            'date'           => now()->toDateString(),
            'branch_id'      => $this->branch1->id,
            'warehouse_id'   => $wh1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id'     => $customer->id,
            'subtotal'       => 100,
            'tax_amount'     => 15,
            'total_amount'   => 115,
            'paid_amount'    => 0,
            'payment_status' => 'unpaid',
            'status'         => 'confirmed',
            'created_by'     => $this->admin->id,
        ]);

        $sale2 = SaleOrder::create([
            'order_number'   => 'INV-2001',
            'date'           => now()->toDateString(),
            'branch_id'      => $this->branch2->id,
            'warehouse_id'   => $wh2->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id'     => $customer->id,
            'subtotal'       => 200,
            'tax_amount'     => 30,
            'total_amount'   => 230,
            'paid_amount'    => 0,
            'payment_status' => 'unpaid',
            'status'         => 'confirmed',
            'created_by'     => $this->admin->id,
        ]);

        $product = Product::factory()->create();
        SaleOrderLine::create([
            'sale_order_id' => $sale1->id,
            'product_id'    => $product->id,
            'unit_id'       => $product->unit_id,
            'quantity'      => 1,
            'unit_price'    => 100,
            'cost_price'    => 60,
            'discount_amount' => 0,
            'tax_amount'    => 15,
            'total_amount'  => 115,
        ]);

        // Unauthorized user gets 403
        $unauth = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->actingAs($unauth)->get('/accounting/operations')->assertStatus(403);

        // Branch-restricted user cannot post branch2 sale
        $perm = Permission::firstOrCreate(['name' => 'accounting.view', 'guard_name' => 'web']);
        $userB1 = User::factory()->create(['branch_id' => $this->branch1->id]);
        $userB1->givePermissionTo($perm);
        $this->actingAs($userB1)
            ->post('/accounting/operations/post', ['type' => 'sales', 'id' => $sale2->id])
            ->assertStatus(404); // BranchScope hides branch2

        // Admin posts sale1
        $this->actingAs($this->admin)
            ->post('/accounting/operations/post', ['type' => 'sales', 'id' => $sale1->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $countAfterFirst = JournalEntry::where('journalable_type', 'SaleOrder')
            ->where('journalable_id', $sale1->id)
            ->count();
        $this->assertGreaterThanOrEqual(1, $countAfterFirst);

        // Retry posting same sale1 -> idempotent (no duplicate)
        $this->actingAs($this->admin)
            ->post('/accounting/operations/post', ['type' => 'sales', 'id' => $sale1->id])
            ->assertRedirect();

        $countAfterRetry = JournalEntry::where('journalable_type', 'SaleOrder')
            ->where('journalable_id', $sale1->id)
            ->count();
        $this->assertSame($countAfterFirst, $countAfterRetry);
    }

    public function test_scr07_bank_transfers_route_is_accessible(): void
    {
        $this->actingAs($this->admin)
            ->get('/general-ledger/bank-transfers')
            ->assertStatus(200);
    }
}
