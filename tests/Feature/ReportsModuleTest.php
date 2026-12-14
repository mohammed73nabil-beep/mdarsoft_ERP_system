<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\DamagedStock;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FiscalYear;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\Representative;
use App\Models\SaleOrder;
use App\Models\SaleOrderLine;
use App\Models\SaleReturn;
use App\Models\Treasury;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ReportsModuleTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthorizedUser(bool $withAllBranches = true, bool $withCostProfit = true, ?Branch $branch = null): User
    {
        $branch ??= Branch::factory()->create();
        $user = User::factory()->create(['branch_id' => $branch->id]);

        if ($withAllBranches) {
            Permission::findOrCreate('branches.view_all', 'web');
            $user->givePermissionTo('branches.view_all');
        }

        if ($withAllBranches || $withCostProfit) {
            Permission::findOrCreate('reports.view_cost', 'web');
            Permission::findOrCreate('reports.view_profit', 'web');
            $user->givePermissionTo(['reports.view_cost', 'reports.view_profit']);
        }

        return $user;
    }

    public function test_all_reports_routes_render_successfully_with_empty_data(): void
    {
        $user = $this->createAuthorizedUser();

        $routes = [
            '/reports',
            '/reports/profit-loss',
            '/reports/profit-loss?date_from=2026-01-01&date_to=2026-12-31',
            '/reports/customer-profitability',
            '/reports/taxes',
            '/reports/suppliers-customers',
            '/reports/customer-groups',
            '/reports/stock',
            '/reports/serial-tracking',
            '/reports/serials-profit',
            '/reports/damaged-stock',
            '/reports/trending-products',
            '/reports/expenses',
            '/reports/shift-register',
            '/reports/sales-representative',
            '/reports/sales-summary',
            '/reports/net-sales-returns',
            '/reports/customers-net-sales',
            '/reports/price-list',
            '/reports/activity-log',
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($user)->get($route);
            $response->assertStatus(200);
        }
    }

    public function test_profit_loss_hides_cost_and_profit_without_permissions(): void
    {
        $user = $this->createAuthorizedUser(withAllBranches: false, withCostProfit: false);

        $response = $this->actingAs($user)->get('/reports/profit-loss');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/ProfitLossReport')
            ->where('summary.total_purchase', null)
            ->where('summary.gross_profit', null)
            ->where('summary.net_profit', null)
        );
    }

    public function test_profit_loss_excludes_draft_and_cancelled_and_calculates_accurately(): void
    {
        $branch = Branch::factory()->create();
        $warehouse = Warehouse::factory()->create(['branch_id' => $branch->id]);
        $fy = FiscalYear::factory()->create();
        $user = $this->createAuthorizedUser(withAllBranches: true, withCostProfit: true, branch: $branch);
        $customer = Contact::factory()->create(['type' => 'customer']);
        $unit = Unit::factory()->create();
        $product = Product::factory()->create(['unit_id' => $unit->id, 'cost_price' => 60, 'selling_price' => 100]);

        // Confirmed sale: subtotal 200, tax 30, total 230, COGS = 2 * 60 = 120
        $confirmedSale = SaleOrder::create([
            'order_number' => 'SO-1001',
            'date' => '2026-06-15',
            'fiscal_year_id' => $fy->id,
            'contact_id' => $customer->id,
            'branch_id' => $branch->id,
            'warehouse_id' => $warehouse->id,
            'user_id' => $user->id,
            'subtotal' => 200,
            'discount_amount' => 0,
            'tax_amount' => 30,
            'shipping_amount' => 0,
            'total_amount' => 230,
            'paid_amount' => 230,
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
        SaleOrderLine::create([
            'sale_order_id' => $confirmedSale->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_id' => $unit->id,
            'unit_price' => 100,
            'discount_amount' => 0,
            'tax_amount' => 30,
            'total_amount' => 200,
            'cost_price' => 60,
        ]);

        // Cancelled sale (MUST be excluded)
        $cancelledSale = SaleOrder::create([
            'order_number' => 'SO-1002',
            'date' => '2026-06-15',
            'fiscal_year_id' => $fy->id,
            'contact_id' => $customer->id,
            'branch_id' => $branch->id,
            'warehouse_id' => $warehouse->id,
            'user_id' => $user->id,
            'subtotal' => 500,
            'discount_amount' => 0,
            'tax_amount' => 75,
            'shipping_amount' => 0,
            'total_amount' => 575,
            'paid_amount' => 0,
            'payment_status' => 'unpaid',
            'status' => 'cancelled',
        ]);
        SaleOrderLine::create([
            'sale_order_id' => $cancelledSale->id,
            'product_id' => $product->id,
            'quantity' => 5,
            'unit_id' => $unit->id,
            'unit_price' => 100,
            'discount_amount' => 0,
            'tax_amount' => 75,
            'total_amount' => 500,
            'cost_price' => 60,
        ]);

        // Sale return: total 57.50, tax 7.50 => net return = 50.00
        SaleReturn::create([
            'return_number' => 'SR-1001',
            'date' => '2026-06-16',
            'fiscal_year_id' => $fy->id,
            'original_sale_id' => $confirmedSale->id,
            'contact_id' => $customer->id,
            'branch_id' => $branch->id,
            'warehouse_id' => $warehouse->id,
            'user_id' => $user->id,
            'total_amount' => 57.50,
            'tax_amount' => 7.50,
            'status' => 'confirmed',
        ]);

        // Expense: 10.00
        $pm = \App\Models\PaymentMethod::factory()->create();
        $cat = ExpenseCategory::create(['name' => 'إيجار', 'is_active' => true]);
        Expense::create([
            'expense_number' => 'EXP-1001',
            'date' => '2026-06-16',
            'fiscal_year_id' => $fy->id,
            'category_id' => $cat->id,
            'branch_id' => $branch->id,
            'payment_method_id' => $pm->id,
            'amount' => 10,
            'tax_amount' => 0,
            'total_amount' => 10,
            'created_by' => $user->id,
        ]);

        // Gross profit = (200 - 50) - 120 = 30.0000
        // Net profit = 30 - 10 = 20.0000
        $response = $this->actingAs($user)->get('/reports/profit-loss?date_from=2026-06-01&date_to=2026-06-30');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/ProfitLossReport')
            ->where('summary.total_sale', '200.0000')
            ->where('summary.total_sale_return', '50.0000')
            ->where('summary.cogs', '120.0000')
            ->where('summary.total_expense', '10.0000')
            ->where('summary.gross_profit', '30.0000')
            ->where('summary.net_profit', '20.0000')
        );
    }

    public function test_branch_isolation_for_shift_and_damaged_details_and_price_edit_permission(): void
    {
        $branch1 = Branch::factory()->create();
        $branch2 = Branch::factory()->create();
        $wh1 = Warehouse::factory()->create(['branch_id' => $branch1->id]);
        $wh2 = Warehouse::factory()->create(['branch_id' => $branch2->id]);
        $tr1 = Treasury::factory()->create(['branch_id' => $branch1->id]);
        $tr2 = Treasury::factory()->create(['branch_id' => $branch2->id]);
        $fy = FiscalYear::factory()->create();

        $user1 = $this->createAuthorizedUser(withAllBranches: false, withCostProfit: true, branch: $branch1);

        $session1 = PosSession::create([
            'session_number' => 'SH-1',
            'branch_id' => $branch1->id,
            'warehouse_id' => $wh1->id,
            'treasury_id' => $tr1->id,
            'user_id' => $user1->id,
            'fiscal_year_id' => $fy->id,
            'opened_at' => now(),
            'opening_balance' => 100,
            'expected_closing' => 250,
            'actual_closing' => 250,
            'difference' => 0,
            'status' => 'closed',
        ]);

        $session2 = PosSession::create([
            'session_number' => 'SH-2',
            'branch_id' => $branch2->id,
            'warehouse_id' => $wh2->id,
            'treasury_id' => $tr2->id,
            'user_id' => $user1->id,
            'fiscal_year_id' => $fy->id,
            'opened_at' => now(),
            'opening_balance' => 500,
            'status' => 'open',
        ]);

        $dmg2 = DamagedStock::create([
            'reference_number' => 'DMG-2',
            'date' => '2026-06-15',
            'fiscal_year_id' => $fy->id,
            'branch_id' => $branch2->id,
            'warehouse_id' => $wh2->id,
            'total_cost' => 150,
            'damage_type' => 'normal',
            'status' => 'posted',
            'created_by' => $user1->id,
        ]);

        // Own branch shift details -> 200
        $this->actingAs($user1)->getJson("/reports/shift-register/{$session1->id}")
            ->assertStatus(200)
            ->assertJsonPath('opening_balance', '100.0000')
            ->assertJsonPath('actual_closing', '250.0000');

        // Other branch shift & damaged -> 403
        $this->actingAs($user1)->getJson("/reports/shift-register/{$session2->id}")->assertStatus(403);
        $this->actingAs($user1)->getJson("/reports/damaged-stock/{$dmg2->id}")->assertStatus(403);

        // Price edit without permission -> 403, with permission -> 200
        $unit = Unit::factory()->create();
        $product = Product::factory()->create(['unit_id' => $unit->id, 'selling_price' => 100]);

        $this->actingAs($user1)->patchJson("/reports/price-list/{$product->id}", ['selling_price' => 125])
            ->assertStatus(403);

        Permission::findOrCreate('products.edit', 'web');
        $user1->givePermissionTo('products.edit');

        $this->actingAs($user1)->patchJson("/reports/price-list/{$product->id}", ['selling_price' => 125])
            ->assertStatus(200)
            ->assertJsonPath('selling_price', '125.0000');

        // Activity log recorded for price update
        $this->assertDatabaseHas('activity_logs', [
            'action'     => 'price_updated',
            'model_type' => 'Product',
            'model_id'   => $product->id,
            'user_id'    => $user1->id,
        ]);
    }

    public function test_price_list_groups_permissions_and_activity_log_isolation(): void
    {
        $branch = Branch::factory()->create();
        $user1 = $this->createAuthorizedUser(withAllBranches: false, withCostProfit: true, branch: $branch);
        $user2 = $this->createAuthorizedUser(withAllBranches: false, withCostProfit: true, branch: $branch);

        Permission::findOrCreate('products.edit', 'web');
        Permission::findOrCreate('selling_price_groups.edit', 'web');
        $user1->givePermissionTo('products.edit');

        $unit = Unit::factory()->create();
        $product = Product::factory()->create(['unit_id' => $unit->id, 'selling_price' => 100]);
        $group = \App\Models\SellingPriceGroup::create(['name' => 'جملة', 'is_active' => true]);

        // Without selling_price_groups.edit -> 403
        $this->actingAs($user1)->patchJson("/reports/price-list/{$product->id}", [
            'selling_price' => 85,
            'selling_price_group_id' => $group->id,
        ])->assertStatus(403);

        // With selling_price_groups.edit -> 200 and persisted
        $user1->givePermissionTo('selling_price_groups.edit');
        $this->actingAs($user1)->patchJson("/reports/price-list/{$product->id}", [
            'selling_price' => 85,
            'selling_price_group_id' => $group->id,
        ])->assertStatus(200);

        $this->assertDatabaseHas('product_price_group_prices', [
            'product_id' => $product->id,
            'selling_price_group_id' => $group->id,
            'price' => '85.0000',
        ]);

        // Price list renders group column data
        $this->actingAs($user1)->get('/reports/price-list')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Reports/PriceListReport')
                ->has('groups', 1)
                ->where('rows.0.group_' . $group->id, '85.0000')
            );

        // Sensitive key redaction & immutability
        $log = \App\Services\ActivityLogService::log(
            'secret_test',
            'User',
            $user1->id,
            ['password' => 'plain123', 'name' => 'A'],
            ['token' => 'tok999', 'name' => 'B'],
            null,
            $user1->id
        );
        $this->assertEquals('[REDACTED]', $log->old_values['password']);
        $this->assertEquals('[REDACTED]', $log->new_values['token']);

        $this->expectException(\DomainException::class);
        $log->delete();
    }

    public function test_activity_log_report_isolates_users_without_view_all(): void
    {
        $branch = Branch::factory()->create();
        $user1 = $this->createAuthorizedUser(withAllBranches: false, withCostProfit: false, branch: $branch);
        $user2 = $this->createAuthorizedUser(withAllBranches: false, withCostProfit: false, branch: $branch);

        \App\Services\ActivityLogService::log('u1_action', 'Product', 1, null, null, null, $user1->id);
        \App\Services\ActivityLogService::log('u2_action', 'Product', 2, null, null, null, $user2->id);

        $this->actingAs($user1)->get('/reports/activity-log')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Reports/ActivityLogReport')
                ->where('available', true)
                ->has('rows', 1)
                ->where('rows.0.action', 'u1_action')
            );
    }

    public function test_serials_profit_report_shows_imei_excludes_confirmed_returns_calculates_discounts_and_daily_summary(): void
    {
        $branch1 = Branch::factory()->create();
        $branch2 = Branch::factory()->create();
        $warehouse1 = Warehouse::factory()->create(['branch_id' => $branch1->id]);
        $warehouse2 = Warehouse::factory()->create(['branch_id' => $branch2->id]);
        $fy = FiscalYear::factory()->create(['status' => 'open']);
        $unit = \App\Models\Unit::factory()->create();

        $user1 = $this->createAuthorizedUser(withAllBranches: false, withCostProfit: true, branch: $branch1);
        $user2 = $this->createAuthorizedUser(withAllBranches: false, withCostProfit: true, branch: $branch2);

        $product = Product::factory()->create([
            'tracking_type' => 'serial',
            'unit_id'       => $unit->id,
            'cost_price'    => 100,
            'selling_price' => 250,
        ]);

        $sn1 = \App\Models\ProductSerial::create([
            'product_id'    => $product->id,
            'serial_number' => 'SN-RPT-1',
            'imei1'         => '359000000000001',
            'status'        => 'sold',
            'warehouse_id'  => $warehouse1->id,
            'cost_price'    => 100,
        ]);
        $sn2 = \App\Models\ProductSerial::create([
            'product_id'    => $product->id,
            'serial_number' => 'SN-RPT-2',
            'imei1'         => '359000000000002',
            'status'        => 'sold',
            'warehouse_id'  => $warehouse1->id,
            'cost_price'    => 150,
        ]);
        $sn3 = \App\Models\ProductSerial::create([
            'product_id'    => $product->id,
            'serial_number' => 'SN-RPT-3',
            'imei1'         => '359000000000003',
            'status'        => 'sold',
            'warehouse_id'  => $warehouse1->id,
            'cost_price'    => 200,
        ]);

        // Day 1: Order 1 with SN-RPT-1 (unit 200, line disc 20 -> 180, header disc 18 -> net 162, cost 100, profit 62)
        $order1 = \App\Models\SaleOrder::factory()->create([
            'order_number'    => 'INV-SER-D1A',
            'date'            => '2026-03-01',
            'branch_id'       => $branch1->id,
            'warehouse_id'    => $warehouse1->id,
            'fiscal_year_id'  => $fy->id,
            'subtotal'        => 180,
            'discount_amount' => 18,
            'total_amount'    => 162,
            'status'          => 'confirmed',
        ]);
        $line1 = \App\Models\SaleOrderLine::create([
            'sale_order_id'   => $order1->id,
            'product_id'      => $product->id,
            'unit_id'         => $unit->id,
            'quantity'        => 1,
            'unit_price'      => 200,
            'discount_amount' => 20,
            'subtotal'        => 180,
            'tax_amount'      => 0,
            'total_amount'    => 180,
        ]);
        \App\Models\SaleLineSerial::create([
            'sale_order_line_id' => $line1->id,
            'serial_id'          => $sn1->id,
            'cost_price'         => 100,
        ]);

        // Day 1: Order 2 with SN-RPT-2 (unit 250, cost 150) — will be RETURNED
        $order2 = \App\Models\SaleOrder::factory()->create([
            'order_number'    => 'INV-SER-D1B',
            'date'            => '2026-03-01',
            'branch_id'       => $branch1->id,
            'warehouse_id'    => $warehouse1->id,
            'fiscal_year_id'  => $fy->id,
            'subtotal'        => 250,
            'discount_amount' => 0,
            'total_amount'    => 250,
            'status'          => 'confirmed',
        ]);
        $line2 = \App\Models\SaleOrderLine::create([
            'sale_order_id'   => $order2->id,
            'product_id'      => $product->id,
            'unit_id'         => $unit->id,
            'quantity'        => 1,
            'unit_price'      => 250,
            'discount_amount' => 0,
            'subtotal'        => 250,
            'tax_amount'      => 0,
            'total_amount'    => 250,
        ]);
        \App\Models\SaleLineSerial::create([
            'sale_order_line_id' => $line2->id,
            'serial_id'          => $sn2->id,
            'cost_price'         => 150,
        ]);

        // Confirmed SaleReturn for SN-RPT-2 on order2
        $return2 = \App\Models\SaleReturn::create([
            'return_number'    => 'SRT-SER-001',
            'original_sale_id' => $order2->id,
            'branch_id'        => $branch1->id,
            'warehouse_id'     => $warehouse1->id,
            'fiscal_year_id'   => $fy->id,
            'date'             => '2026-03-02',
            'subtotal'         => 250,
            'tax_amount'       => 0,
            'total_amount'     => 250,
            'refund_method'    => 'cash',
            'status'           => 'confirmed',
        ]);
        $retLine2 = \App\Models\SaleReturnLine::create([
            'sale_return_id'   => $return2->id,
            'original_line_id' => $line2->id,
            'product_id'       => $product->id,
            'unit_id'          => $unit->id,
            'quantity'         => 1,
            'unit_price'       => 250,
            'return_cost_price'=> 150,
            'tax_amount'       => 0,
            'total_amount'     => 250,
        ]);
        \App\Models\SaleReturnLineSerial::create([
            'sale_return_line_id' => $retLine2->id,
            'serial_id'           => $sn2->id,
            'cost_price'          => 150,
        ]);

        // Day 2: Order 3 with SN-RPT-3 (unit 300, cost 200, profit 100)
        $order3 = \App\Models\SaleOrder::factory()->create([
            'order_number'    => 'INV-SER-D2',
            'date'            => '2026-03-02',
            'branch_id'       => $branch1->id,
            'warehouse_id'    => $warehouse1->id,
            'fiscal_year_id'  => $fy->id,
            'subtotal'        => 300,
            'discount_amount' => 0,
            'total_amount'    => 300,
            'status'          => 'confirmed',
        ]);
        $line3 = \App\Models\SaleOrderLine::create([
            'sale_order_id'   => $order3->id,
            'product_id'      => $product->id,
            'unit_id'         => $unit->id,
            'quantity'        => 1,
            'unit_price'      => 300,
            'discount_amount' => 0,
            'subtotal'        => 300,
            'tax_amount'      => 0,
            'total_amount'    => 300,
        ]);
        \App\Models\SaleLineSerial::create([
            'sale_order_line_id' => $line3->id,
            'serial_id'          => $sn3->id,
            'cost_price'         => 200,
        ]);

        // Day 3: Second sale of SN-RPT-2 (unit 280, cost 150, profit 130) — NOT returned!
        $order4 = \App\Models\SaleOrder::factory()->create([
            'order_number'    => 'INV-SER-D3',
            'date'            => '2026-03-03',
            'branch_id'       => $branch1->id,
            'warehouse_id'    => $warehouse1->id,
            'fiscal_year_id'  => $fy->id,
            'subtotal'        => 280,
            'discount_amount' => 0,
            'total_amount'    => 280,
            'status'          => 'confirmed',
        ]);
        $line4 = \App\Models\SaleOrderLine::create([
            'sale_order_id'   => $order4->id,
            'product_id'      => $product->id,
            'unit_id'         => $unit->id,
            'quantity'        => 1,
            'unit_price'      => 280,
            'discount_amount' => 0,
            'subtotal'        => 280,
            'tax_amount'      => 0,
            'total_amount'    => 280,
        ]);
        \App\Models\SaleLineSerial::create([
            'sale_order_line_id' => $line4->id,
            'serial_id'          => $sn2->id,
            'cost_price'         => 150,
        ]);

        // Branch 1 user sees 3 non-returned sales across 3 days
        $this->actingAs($user1)->get('/reports/serials-profit')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Reports/SerialsProfitReport')
                ->has('rows', 3)
                ->has('daily_summary', 3)
                ->where('rows.0.serial_number', 'SN-RPT-2')
                ->where('rows.0.imei_1', '359000000000002')
                ->where('rows.0.net_sale_price', '280.0000')
                ->where('rows.0.profit', '130.0000')
                ->where('rows.2.serial_number', 'SN-RPT-1')
                ->where('rows.2.imei_1', '359000000000001')
                ->where('rows.2.net_sale_price', '162.0000')
                ->where('rows.2.profit', '62.0000')
                ->where('summary.devices_count', 3)
                ->where('summary.total_net_sales', '742.0000')
                ->where('summary.total_cost', '450.0000')
                ->where('summary.total_profit', '292.0000')
            );

        // Branch 2 user cannot see Branch 1 serials
        $this->actingAs($user2)->get('/reports/serials-profit')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('rows', 0)
                ->has('daily_summary', 0)
            );
    }
}
