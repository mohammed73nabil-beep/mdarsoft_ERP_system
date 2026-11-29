<?php

namespace Tests\Feature\PhaseC2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\CostCenter;
use App\Models\FiscalYear;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\SaleDraft;
use App\Models\SaleOrder;
use App\Models\StockBalance;
use App\Models\Treasury;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosQuickActionsTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Warehouse $warehouse;
    protected Treasury $treasury;
    protected FiscalYear $fiscalYear;
    protected User $cashier;
    protected PosSession $session;
    protected Contact $customer;
    protected Unit $unit;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch = Branch::factory()->create(['name' => 'فرع النخيل']);
        $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id, 'name' => 'مستودع النخيل']);
        $this->treasury = Treasury::factory()->create(['branch_id' => $this->branch->id, 'name' => 'صندوق 1']);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->customer = Contact::factory()->customer()->create(['name' => 'عميل نقطة بيع']);
        $this->unit = Unit::factory()->create(['name' => 'حبة']);

        $permissions = [
            'sales.all.view',
            'sales.create.view',
            'branches.view_all',
            'pos.hold',
            'pos.draft',
            'pos.quotation',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        $role = Role::firstOrCreate(['name' => 'Cashier']);
        $role->syncPermissions($permissions);

        $this->cashier = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->cashier->assignRole($role);

        $this->product = Product::factory()->create([
            'unit_id'       => $this->unit->id,
            'name'          => 'سماعة بلوتوث',
            'sku'           => 'HP-01',
            'selling_price' => 200,
            'type'          => 'single',
            'is_active'     => true,
        ]);

        StockBalance::create([
            'product_id'   => $this->product->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity'     => 10,
        ]);

        $this->session = PosSession::create([
            'session_number'  => 'POS-2026-0001',
            'fiscal_year_id'  => $this->fiscalYear->id,
            'user_id'         => $this->cashier->id,
            'branch_id'       => $this->branch->id,
            'warehouse_id'    => $this->warehouse->id,
            'treasury_id'     => $this->treasury->id,
            'status'          => 'open',
            'opened_at'       => now(),
            'opening_balance' => 500,
        ]);
    }

    public function test_cashier_can_hold_cart_as_draft_with_is_held_flag(): void
    {
        $payload = [
            'contact_id'      => $this->customer->id,
            'notes'           => 'طاولة 5',
            'discount_amount' => 10,
            'tax_amount'      => 0,
            'cart_items'      => [
                [
                    'product_id'      => $this->product->id,
                    'quantity'        => 2,
                    'unit_price'      => 200,
                    'discount_amount' => 10,
                    'tax_amount'      => 0,
                    'total_amount'    => 390,
                ],
            ],
        ];

        $response = $this->actingAs($this->cashier)->postJson('/sales/pos/hold', $payload);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('sale_drafts', [
            'is_held'         => true,
            'branch_id'       => $this->branch->id,
            'warehouse_id'    => $this->warehouse->id,
            'notes'           => 'طاولة 5',
            'discount_amount' => 10,
        ]);

        $this->assertDatabaseHas('sale_draft_lines', [
            'product_id'      => $this->product->id,
            'quantity'        => 2,
            'discount_amount' => 10,
        ]);
    }

    public function test_cashier_can_list_held_drafts_for_current_branch(): void
    {
        SaleDraft::create([
            'draft_number'    => 'DFT-001',
            'date'            => now()->toDateString(),
            'fiscal_year_id'  => $this->fiscalYear->id,
            'contact_id'      => $this->customer->id,
            'branch_id'       => $this->branch->id,
            'warehouse_id'    => $this->warehouse->id,
            'user_id'         => $this->cashier->id,
            'is_held'         => true,
            'subtotal'        => 200,
            'total_amount'    => 200,
            'notes'           => 'معلقة للاستلام لاحقاً',
        ]);

        $response = $this->actingAs($this->cashier)->getJson('/sales/pos/held-drafts');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonCount(1, 'drafts');
    }

    public function test_cashier_can_restore_held_draft_verifying_stock(): void
    {
        $draft = SaleDraft::create([
            'draft_number'    => 'DFT-RESTORE',
            'date'            => now()->toDateString(),
            'fiscal_year_id'  => $this->fiscalYear->id,
            'contact_id'      => $this->customer->id,
            'branch_id'       => $this->branch->id,
            'warehouse_id'    => $this->warehouse->id,
            'user_id'         => $this->cashier->id,
            'is_held'         => true,
            'subtotal'        => 400,
            'total_amount'    => 400,
            'notes'           => 'فاتورة معلقة',
        ]);

        $draft->lines()->create([
            'product_id'      => $this->product->id,
            'unit_id'         => $this->unit->id,
            'quantity'        => 2,
            'unit_price'      => 200,
            'discount_amount' => 0,
            'tax_amount'      => 0,
            'total_amount'    => 400,
        ]);

        $response = $this->actingAs($this->cashier)->postJson("/sales/pos/restore-held/{$draft->id}");

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('cart_items.0.product_id', $this->product->id)
            ->assertJsonPath('cart_items.0.quantity', 2);

        // Draft should be deleted upon restoration
        $this->assertDatabaseMissing('sale_drafts', ['id' => $draft->id]);
    }

    public function test_cashier_cannot_restore_held_draft_if_stock_is_insufficient(): void
    {
        StockBalance::where('product_id', $this->product->id)->update(['quantity' => 1]);

        $draft = SaleDraft::create([
            'draft_number'    => 'DFT-OUT-OF-STOCK',
            'date'            => now()->toDateString(),
            'fiscal_year_id'  => $this->fiscalYear->id,
            'branch_id'       => $this->branch->id,
            'warehouse_id'    => $this->warehouse->id,
            'is_held'         => true,
            'subtotal'        => 1000,
            'total_amount'    => 1000,
        ]);

        $draft->lines()->create([
            'product_id'   => $this->product->id,
            'unit_id'      => $this->unit->id,
            'quantity'     => 5,
            'unit_price'   => 200,
            'total_amount' => 1000,
        ]);

        $response = $this->actingAs($this->cashier)->postJson("/sales/pos/restore-held/{$draft->id}");

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_cashier_can_delete_held_draft(): void
    {
        $draft = SaleDraft::create([
            'draft_number'    => 'DFT-DEL',
            'date'            => now()->toDateString(),
            'fiscal_year_id'  => $this->fiscalYear->id,
            'branch_id'       => $this->branch->id,
            'warehouse_id'    => $this->warehouse->id,
            'is_held'         => true,
            'subtotal'        => 200,
            'total_amount'    => 200,
        ]);

        $response = $this->actingAs($this->cashier)->deleteJson("/sales/pos/held-drafts/{$draft->id}");

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('sale_drafts', ['id' => $draft->id]);
    }

    public function test_cashier_can_save_cart_as_regular_draft(): void
    {
        $payload = [
            'contact_id' => $this->customer->id,
            'cart_items' => [
                [
                    'product_id'   => $this->product->id,
                    'quantity'     => 1,
                    'unit_price'   => 200,
                    'total_amount' => 200,
                ],
            ],
        ];

        $response = $this->actingAs($this->cashier)->postJson('/sales/pos/draft', $payload);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('sale_drafts', [
            'is_held'   => false,
            'branch_id' => $this->branch->id,
        ]);
    }

    public function test_cashier_can_save_cart_as_quotation(): void
    {
        $payload = [
            'contact_id' => $this->customer->id,
            'cart_items' => [
                [
                    'product_id'   => $this->product->id,
                    'quantity'     => 1,
                    'unit_price'   => 200,
                    'total_amount' => 200,
                ],
            ],
        ];

        $response = $this->actingAs($this->cashier)->postJson('/sales/pos/quotation', $payload);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('quotations', [
            'branch_id'  => $this->branch->id,
            'contact_id' => $this->customer->id,
        ]);
    }

    public function test_cashier_can_view_recent_completed_sales_in_session(): void
    {
        SaleOrder::create([
            'order_number'   => 'SO-RECENT-01',
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'pos_session_id' => $this->session->id,
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'user_id'        => $this->cashier->id,
            'subtotal'       => 200,
            'total_amount'   => 200,
            'paid_amount'    => 200,
            'payment_status' => 'paid',
            'status'         => 'confirmed',
        ]);

        $response = $this->actingAs($this->cashier)->getJson('/sales/pos/recent-sales');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonCount(1, 'sales');
    }

    public function test_sale_orders_supports_payment_terms_and_cost_center(): void
    {
        $costCenter = CostCenter::create([
            'code'      => 'CC-01',
            'name'      => 'مركز تكلفة التجزئة',
            'is_active' => true,
        ]);

        $order = SaleOrder::create([
            'order_number'        => 'SO-TERMS-01',
            'date'                => now()->toDateString(),
            'fiscal_year_id'      => $this->fiscalYear->id,
            'contact_id'          => $this->customer->id,
            'branch_id'           => $this->branch->id,
            'warehouse_id'        => $this->warehouse->id,
            'user_id'             => $this->cashier->id,
            'payment_term_number' => 30,
            'payment_term_type'   => 'days',
            'cost_center_id'      => $costCenter->id,
            'subtotal'            => 500,
            'total_amount'        => 500,
            'paid_amount'         => 0,
            'payment_status'      => 'unpaid',
            'status'              => 'confirmed',
        ]);

        $this->assertDatabaseHas('sale_orders', [
            'id'                  => $order->id,
            'payment_term_number' => 30,
            'payment_term_type'   => 'days',
            'cost_center_id'      => $costCenter->id,
        ]);

        $this->assertEquals('مركز تكلفة التجزئة', $order->costCenter->name);
    }
}
