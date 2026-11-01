<?php

namespace Tests\Feature\PhaseC2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\SaleOrder;
use App\Models\SalePayment;
use App\Models\Treasury;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosSessionSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Warehouse $warehouse;
    protected Treasury $treasury;
    protected FiscalYear $fiscalYear;
    protected User $cashierUser;
    protected Contact $customer;
    protected Unit $unit;
    protected Product $product;
    protected PaymentMethod $cashMethod;
    protected PaymentMethod $cardMethod;
    protected PosSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch = Branch::factory()->create(['name' => 'فرع الخبر']);
        $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id, 'name' => 'مستودع الخبر']);
        $this->treasury = Treasury::factory()->create(['branch_id' => $this->branch->id, 'name' => 'خزينة الخبر']);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->customer   = Contact::factory()->customer()->create(['name' => 'سعد العمري']);
        $this->unit       = Unit::factory()->create(['name' => 'حبة']);

        $permissions = [
            'sales.all.view',
            'sales.create.view',
            'branches.view_all',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        $role = Role::firstOrCreate(['name' => 'Cashier']);
        $role->syncPermissions($permissions);

        $this->cashierUser = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->cashierUser->assignRole($role);

        $this->product = Product::factory()->create([
            'unit_id'       => $this->unit->id,
            'name'          => 'سماعة بلوتوث',
            'selling_price' => 150,
            'type'          => 'single',
            'is_active'     => true,
        ]);

        $this->cashMethod = PaymentMethod::factory()->create(['name' => 'نقدي', 'type' => 'cash']);
        $this->cardMethod = PaymentMethod::factory()->create(['name' => 'شبكة مدى', 'type' => 'network']);

        $this->session = PosSession::create([
            'session_number'  => 'POS-2026-001',
            'branch_id'       => $this->branch->id,
            'warehouse_id'    => $this->warehouse->id,
            'treasury_id'     => $this->treasury->id,
            'user_id'         => $this->cashierUser->id,
            'fiscal_year_id'  => $this->fiscalYear->id,
            'opened_at'       => now(),
            'opening_balance' => 500,
            'expected_closing'=> 500,
            'status'          => 'open',
        ]);
    }

    public function test_session_show_includes_payment_breakdown_by_method(): void
    {
        // Create 2 sales in this session
        $sale1 = SaleOrder::factory()->create([
            'pos_session_id' => $this->session->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'total_amount'   => 300,
            'paid_amount'    => 300,
            'payment_status' => 'paid',
        ]);

        SalePayment::create([
            'sale_order_id'     => $sale1->id,
            'payment_method_id' => $this->cashMethod->id,
            'amount'            => 300,
            'date'              => now()->toDateString(),
            'user_id'           => $this->cashierUser->id,
        ]);

        $sale2 = SaleOrder::factory()->create([
            'pos_session_id' => $this->session->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'total_amount'   => 500,
            'paid_amount'    => 500,
            'payment_status' => 'paid',
        ]);

        SalePayment::create([
            'sale_order_id'     => $sale2->id,
            'payment_method_id' => $this->cardMethod->id,
            'amount'            => 500,
            'date'              => now()->toDateString(),
            'user_id'           => $this->cashierUser->id,
        ]);

        $response = $this->actingAs($this->cashierUser)
            ->get("/sales/pos/{$this->session->id}");

        $response->assertStatus(200)
            ->assertInertia(function ($page) {
                $page->component('Pos/SessionShow')
                    ->has('paymentBreakdown', 2)
                    ->where('paymentBreakdown.0.name', 'نقدي')
                    ->where('paymentBreakdown.0.total', 300)
                    ->where('paymentBreakdown.1.name', 'شبكة مدى')
                    ->where('paymentBreakdown.1.total', 500);
            });
    }

    public function test_pos_screen_includes_live_shift_summary(): void
    {
        $sale = SaleOrder::factory()->create([
            'pos_session_id' => $this->session->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'total_amount'   => 200,
            'paid_amount'    => 200,
            'payment_status' => 'paid',
        ]);

        SalePayment::create([
            'sale_order_id'     => $sale->id,
            'payment_method_id' => $this->cashMethod->id,
            'amount'            => 200,
            'date'              => now()->toDateString(),
            'user_id'           => $this->cashierUser->id,
        ]);

        $response = $this->actingAs($this->cashierUser)
            ->get('/sales/pos');

        $response->assertStatus(200)
            ->assertInertia(function ($page) {
                $page->component('Pos/Screen')
                    ->has('shiftSummary')
                    ->where('shiftSummary.invoices_count', 1)
                    ->where('shiftSummary.total_sales', 200)
                    ->where('shiftSummary.total_paid', 200)
                    ->has('shiftSummary.payment_breakdown', 1);
            });
    }
}
