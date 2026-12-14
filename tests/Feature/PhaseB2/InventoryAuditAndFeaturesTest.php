<?php

namespace Tests\Feature\PhaseB2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\CostCenter;
use App\Models\DamagedStock;
use App\Models\FiscalYear;
use App\Models\InventoryTransfer;
use App\Models\OpeningStock;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\StockAdjustment;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InventoryAuditAndFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $unassignedUser;
    protected User $branchUser;
    protected Branch $branch1;
    protected Branch $branch2;
    protected Warehouse $warehouse1;
    protected Warehouse $warehouse2;
    protected Product $product;
    protected FiscalYear $fiscalYear;

    protected function setUp(): void
    {
        parent::setUp();

        // Permissions
        $permissions = [
            'inventory.view',
            'inventory.opening_stock.view',
            'products.add_opening_stock.view',
            'inventory.receiving_voucher.view',
            'inventory.delivery_voucher.view',
            'inventory.transfers_list.view',
            'inventory.transfer_create.view',
            'inventory.damaged_list.view',
            'inventory.damaged_create.view',
            'inventory.damaged.post',
            'inventory.stocktaking_cost.view',
            'inventory.stocktaking_sale.view',
            'inventory.stocktaking_no_price.view',
            'inventory.summary_report.view',
            'inventory.view_cost',
            'serials.view',
            'branches.view_all',
            'contacts.create',
            'contacts.customers.create',
            'contacts.suppliers.create',
            'contacts.view',
        ];

        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $adminRole = Role::firstOrCreate(['name' => 'مدير النظام', 'guard_name' => 'web']);
        $adminRole->syncPermissions(Permission::all());

        $business = Business::factory()->create();

        $this->branch1 = Branch::factory()->create(['name' => 'فرع الرياض', 'business_id' => $business->id]);
        $this->branch2 = Branch::factory()->create(['name' => 'فرع جدة', 'business_id' => $business->id]);

        $this->warehouse1 = Warehouse::factory()->create(['name' => 'مستودع الرياض', 'branch_id' => $this->branch1->id]);
        $this->warehouse2 = Warehouse::factory()->create(['name' => 'مستودع جدة', 'branch_id' => $this->branch2->id]);

        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open', 'business_id' => $business->id]);

        $unit = Unit::firstOrCreate(['name' => 'قطعة', 'symbol' => 'قطعة']);
        $this->product = Product::factory()->create([
            'name'          => 'آيفون 16 برو',
            'sku'           => 'IPH-16P-01',
            'barcode'       => '62810001001',
            'unit_id'       => $unit->id,
            'tracking_type' => 'none',
            'cost_price'    => 4000,
            'selling_price' => 5000,
            'is_active'     => true,
        ]);

        $this->admin = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->admin->assignRole($adminRole);

        // User with no branch assigned and no branches.view_all
        $this->unassignedUser = User::factory()->create(['branch_id' => null]);
        $this->unassignedUser->givePermissionTo([
            'inventory.view',
            'inventory.opening_stock.view',
            'inventory.receiving_voucher.view',
            'inventory.delivery_voucher.view',
            'inventory.transfers_list.view',
            'inventory.damaged_list.view',
            'inventory.stocktaking_cost.view',
            'inventory.stocktaking_sale.view',
            'inventory.stocktaking_no_price.view',
            'inventory.summary_report.view',
            'serials.view',
        ]);

        // Branch-scoped user
        $this->branchUser = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->branchUser->givePermissionTo([
            'inventory.view',
            'inventory.opening_stock.view',
            'inventory.receiving_voucher.view',
            'inventory.delivery_voucher.view',
            'inventory.transfers_list.view',
            'inventory.damaged_list.view',
            'inventory.stocktaking_cost.view',
            'inventory.stocktaking_sale.view',
            'inventory.stocktaking_no_price.view',
            'inventory.summary_report.view',
            'serials.view',
        ]);
    }

    /**
     * Test strict branch isolation: unassigned user with no branches.view_all receives 0 rows.
     */
    public function test_unassigned_user_branch_isolation_returns_empty_results(): void
    {
        // Create records across branches
        StockAdjustment::create([
            'adjustment_number' => 'RCV-001',
            'type'              => 'receiving_voucher',
            'branch_id'         => $this->branch1->id,
            'warehouse_id'      => $this->warehouse1->id,
            'date'              => '2026-11-20',
            'fiscal_year_id'    => $this->fiscalYear->id,
            'status'            => 'draft',
            'created_by'        => $this->admin->id,
        ]);

        InventoryTransfer::create([
            'transfer_number'   => 'TRF-001',
            'from_warehouse_id' => $this->warehouse1->id,
            'to_warehouse_id'   => $this->warehouse2->id,
            'date'              => '2026-11-20',
            'fiscal_year_id'    => $this->fiscalYear->id,
            'status'            => 'draft',
            'created_by'        => $this->admin->id,
        ]);

        DamagedStock::create([
            'reference_number' => 'DMG-001',
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'date'             => '2026-11-20',
            'fiscal_year_id'   => $this->fiscalYear->id,
            'status'           => 'draft',
            'created_by'       => $this->admin->id,
        ]);

        OpeningStock::create([
            'voucher_number' => 'OP-001',
            'branch_id'      => $this->branch1->id,
            'date'           => '2026-11-20',
            'fiscal_year_id' => $this->fiscalYear->id,
            'status'         => 'draft',
            'created_by'     => $this->admin->id,
        ]);

        ProductSerial::create([
            'product_id'    => $this->product->id,
            'serial_number' => 'SN-ISOLATION-001',
            'warehouse_id'  => $this->warehouse1->id,
            'status'        => 'in_stock',
            'cost_price'    => 4000,
        ]);

        StockBalance::create([
            'product_id'   => $this->product->id,
            'warehouse_id' => $this->warehouse1->id,
            'quantity'     => 10,
            'avg_cost'     => 4000,
        ]);

        // 1. Receiving vouchers
        $res = $this->actingAs($this->unassignedUser)->get('/inventory/vouchers/receiving');
        $res->assertOk();
        $this->assertCount(0, $res->viewData('page')['props']['vouchers']['data']);

        // 2. Delivery vouchers
        $res = $this->actingAs($this->unassignedUser)->get('/inventory/vouchers/delivery');
        $res->assertOk();
        $this->assertCount(0, $res->viewData('page')['props']['vouchers']['data']);

        // 3. Transfers
        $res = $this->actingAs($this->unassignedUser)->get('/inventory/transfers');
        $res->assertOk();
        $this->assertCount(0, $res->viewData('page')['props']['transfers']['data']);

        // 4. Damaged
        $res = $this->actingAs($this->unassignedUser)->get('/inventory/damaged');
        $res->assertOk();
        $this->assertCount(0, $res->viewData('page')['props']['damagedStocks']['data']);

        // 5. Opening stock
        $res = $this->actingAs($this->unassignedUser)->get('/inventory/opening-stock');
        $res->assertOk();
        $this->assertCount(0, $res->viewData('page')['props']['openingStocks']['data']);

        // 6. Serials
        $res = $this->actingAs($this->unassignedUser)->get('/products/serials');
        $res->assertOk();
        $this->assertCount(0, $res->viewData('page')['props']['serials']['data']);

        // 7. Stocktaking reports
        $res = $this->actingAs($this->unassignedUser)->get('/inventory/reports/stocktaking-cost');
        $res->assertOk();
        $this->assertCount(0, $res->viewData('page')['props']['balances']['data']);

        $res = $this->actingAs($this->unassignedUser)->get('/inventory/reports/summary');
        $res->assertOk();
        $this->assertCount(0, $res->viewData('page')['props']['products']['data']);
    }

    /**
     * Test inventory.view_cost permission masks cost and valuation.
     */
    public function test_view_cost_permission_enforcement(): void
    {
        StockBalance::create([
            'product_id'   => $this->product->id,
            'warehouse_id' => $this->warehouse1->id,
            'quantity'     => 5,
            'avg_cost'     => 4000,
        ]);

        // Branch user lacks inventory.view_cost
        $res = $this->actingAs($this->branchUser)->get('/inventory/reports/stocktaking-cost');
        $res->assertOk();
        $balances = $res->viewData('page')['props']['balances']['data'];
        $this->assertNotEmpty($balances);
        $this->assertEquals(0, $balances[0]['unit_cost']);
        $this->assertEquals(0, $balances[0]['total_cost']);
        $this->assertEquals(0, $res->viewData('page')['props']['summary']['total_cost']);

        // Stocktaking no-price strips prices entirely
        $resNoPrice = $this->actingAs($this->branchUser)->get('/inventory/reports/stocktaking-no-price');
        $resNoPrice->assertOk();
        $noPriceBalances = $resNoPrice->viewData('page')['props']['balances']['data'];
        $this->assertNotEmpty($noPriceBalances);
        $this->assertArrayNotHasKey('unit_cost', $noPriceBalances[0]);
        $this->assertArrayNotHasKey('total_cost', $noPriceBalances[0]);
        $this->assertArrayNotHasKey('unit_sale_price', $noPriceBalances[0]);
        $this->assertArrayNotHasKey('total_sale', $noPriceBalances[0]);

        // User WITH inventory.view_cost sees real numbers
        $this->branchUser->givePermissionTo('inventory.view_cost');
        $resWithCost = $this->actingAs($this->branchUser)->get('/inventory/reports/stocktaking-cost');
        $resWithCost->assertOk();
        $withCostBalances = $resWithCost->viewData('page')['props']['balances']['data'];
        $this->assertEquals(4000, $withCostBalances[0]['unit_cost']);
        $this->assertEquals(20000, $withCostBalances[0]['total_cost']);
    }

    /**
     * Test deletion policies: draft deleted successfully, posted returns 422 Arabic error.
     */
    public function test_document_deletion_policies(): void
    {
        // 1. Voucher
        $voucherDraft = StockAdjustment::create([
            'adjustment_number' => 'DLV-DRAFT-01',
            'type'              => 'delivery_voucher',
            'branch_id'         => $this->branch1->id,
            'warehouse_id'      => $this->warehouse1->id,
            'date'              => '2026-11-20',
            'fiscal_year_id'    => $this->fiscalYear->id,
            'status'            => 'draft',
            'created_by'        => $this->admin->id,
        ]);
        $this->actingAs($this->admin)->delete("/inventory/vouchers/{$voucherDraft->id}")
            ->assertRedirect();
        $this->assertDatabaseMissing('stock_adjustments', ['id' => $voucherDraft->id]);

        $voucherPosted = StockAdjustment::create([
            'adjustment_number' => 'DLV-POSTED-01',
            'type'              => 'delivery_voucher',
            'branch_id'         => $this->branch1->id,
            'warehouse_id'      => $this->warehouse1->id,
            'date'              => '2026-11-20',
            'fiscal_year_id'    => $this->fiscalYear->id,
            'status'            => 'posted',
            'created_by'        => $this->admin->id,
        ]);
        $res = $this->actingAs($this->admin)->delete("/inventory/vouchers/{$voucherPosted->id}");
        $res->assertStatus(422);
        $this->assertDatabaseHas('stock_adjustments', ['id' => $voucherPosted->id]);

        // 2. Transfer
        $transferDraft = InventoryTransfer::create([
            'transfer_number'   => 'TRF-DRAFT-01',
            'from_warehouse_id' => $this->warehouse1->id,
            'to_warehouse_id'   => $this->warehouse2->id,
            'date'              => '2026-11-20',
            'fiscal_year_id'    => $this->fiscalYear->id,
            'status'            => 'draft',
            'created_by'        => $this->admin->id,
        ]);
        $this->actingAs($this->admin)->delete("/inventory/transfers/{$transferDraft->id}")
            ->assertRedirect();
        $this->assertDatabaseMissing('inventory_transfers', ['id' => $transferDraft->id]);

        $transferSent = InventoryTransfer::create([
            'transfer_number'   => 'TRF-SENT-01',
            'from_warehouse_id' => $this->warehouse1->id,
            'to_warehouse_id'   => $this->warehouse2->id,
            'date'              => '2026-11-20',
            'fiscal_year_id'    => $this->fiscalYear->id,
            'status'            => 'sent',
            'created_by'        => $this->admin->id,
        ]);
        $res = $this->actingAs($this->admin)->delete("/inventory/transfers/{$transferSent->id}");
        $res->assertStatus(422);

        // 3. Damaged
        $damagedDraft = DamagedStock::create([
            'reference_number' => 'DMG-DRAFT-01',
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'date'             => '2026-11-20',
            'fiscal_year_id'   => $this->fiscalYear->id,
            'status'           => 'draft',
            'created_by'       => $this->admin->id,
        ]);
        $this->actingAs($this->admin)->delete("/inventory/damaged/{$damagedDraft->id}")
            ->assertRedirect();
        $this->assertDatabaseMissing('damaged_stock', ['id' => $damagedDraft->id]);

        $damagedPosted = DamagedStock::create([
            'reference_number' => 'DMG-POSTED-01',
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'date'             => '2026-11-20',
            'fiscal_year_id'   => $this->fiscalYear->id,
            'status'           => 'posted',
            'created_by'       => $this->admin->id,
        ]);
        $res = $this->actingAs($this->admin)->delete("/inventory/damaged/{$damagedPosted->id}");
        $res->assertStatus(422);
    }

    /**
     * Test optional fields on vouchers, shipping_cost on transfers, damage_type on damaged stock.
     */
    public function test_new_audit_fields_and_product_ledger(): void
    {
        $contact = Contact::create([
            'name' => 'شركة الوفاق للتوريد',
            'type' => 'supplier',
        ]);
        $costCenter = CostCenter::create([
            'code' => 'CC-01',
            'name' => 'فرع الرياض الرئيسي',
        ]);

        // 1. Create receiving voucher with optional audit fields
        $res = $this->actingAs($this->admin)->post('/inventory/vouchers/receiving', [
            'type'               => 'receiving_voucher',
            'warehouse_id'       => $this->warehouse1->id,
            'date'               => '2026-11-20',
            'contact_id'         => $contact->id,
            'cost_center_id'     => $costCenter->id,
            'external_reference' => 'EXT-BILL-9988',
            'auto_post'          => false,
            'lines'              => [
                [
                    'product_id'        => $this->product->id,
                    'adjusted_quantity' => 4,
                    'unit_cost'         => 3900,
                ]
            ]
        ]);
        $res->assertRedirect();
        $this->assertDatabaseHas('stock_adjustments', [
            'contact_id'         => $contact->id,
            'cost_center_id'     => $costCenter->id,
            'external_reference' => 'EXT-BILL-9988',
        ]);

        // 2. Create transfer with shipping_cost
        $resTransfer = $this->actingAs($this->admin)->post('/inventory/transfers', [
            'from_warehouse_id' => $this->warehouse1->id,
            'to_warehouse_id'   => $this->warehouse2->id,
            'date'              => '2026-11-20',
            'shipping_cost'     => 150.50,
            'action'            => 'save',
            'lines'             => [
                [
                    'product_id' => $this->product->id,
                    'quantity'   => 2,
                ]
            ]
        ]);
        $resTransfer->assertRedirect();
        $this->assertDatabaseHas('inventory_transfers', [
            'shipping_cost' => 150.50,
        ]);

        // 3. Create damaged with damage_type and recovered_amount
        $resDamaged = $this->actingAs($this->admin)->post('/inventory/damaged', [
            'warehouse_id'     => $this->warehouse1->id,
            'date'             => '2026-11-20',
            'damage_type'      => 'abnormal',
            'recovered_amount' => 500.00,
            'notes'            => 'تلف ناتج عن حادث سير أثناء النقل',
            'lines'            => [
                [
                    'product_id' => $this->product->id,
                    'quantity'   => 1,
                    'unit_cost'  => 4000,
                ]
            ]
        ]);
        $resDamaged->assertRedirect();
        $this->assertDatabaseHas('damaged_stock', [
            'damage_type'      => 'abnormal',
            'recovered_amount' => 500.00,
        ]);

        // 4. Product Ledger endpoint
        $resLedger = $this->actingAs($this->admin)->get("/inventory/reports/product-ledger/{$this->product->id}");
        $resLedger->assertOk();
        $this->assertEquals($this->product->id, $resLedger->viewData('page')['props']['product']['id']);

        // 5. CSV export streaming test
        $resCsv = $this->actingAs($this->admin)->get('/inventory/reports/summary?export=csv');
        $resCsv->assertOk();
        $this->assertStringContainsString('text/csv', $resCsv->headers->get('content-type'));
    }

    /**
     * Test Quick Customer modal: route /contacts/customers
     * Success (201 JSON), 403 Unauthorized, 422 Validation
     */
    public function test_quick_customer_modal_creation_success_validation_unauthorized(): void
    {
        // 1. Success with JSON request
        $response = $this->actingAs($this->admin)
            ->postJson('/contacts/customers', [
                'name'  => 'عميل سريع تجريبي',
                'phone' => '0501112233',
                'type'  => 'customer',
            ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
        ]);
        $this->assertDatabaseHas('contacts', [
            'name'  => 'عميل سريع تجريبي',
            'phone' => '0501112233',
            'type'  => 'customer',
        ]);

        // 2. 403 Forbidden for user without contacts.customers.create / contacts.create
        $userWithoutPerm = User::factory()->create(['branch_id' => $this->branch1->id]);
        $resForbidden = $this->actingAs($userWithoutPerm)
            ->postJson('/contacts/customers', [
                'name'  => 'عميل غير مصرح',
                'phone' => '0500000000',
            ]);
        $resForbidden->assertStatus(403);

        // 3. 422 Validation on empty required fields
        $resValidation = $this->actingAs($this->admin)
            ->postJson('/contacts/customers', [
                'name' => '',
            ]);
        $resValidation->assertStatus(422);
    }

    /**
     * Test Quick Supplier modal: route /contacts/suppliers
     * Success (201 JSON), 403 Unauthorized, 422 Validation
     */
    public function test_quick_supplier_modal_creation_success_validation_unauthorized(): void
    {
        // 1. Success with JSON request
        $response = $this->actingAs($this->admin)
            ->postJson('/contacts/suppliers', [
                'name'  => 'مورد سريع تجريبي',
                'phone' => '0504445566',
                'type'  => 'supplier',
            ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
        ]);
        $this->assertDatabaseHas('contacts', [
            'name'  => 'مورد سريع تجريبي',
            'phone' => '0504445566',
            'type'  => 'supplier',
        ]);

        // 2. 403 Forbidden for user without contacts.suppliers.create / contacts.create
        $userWithoutPerm = User::factory()->create(['branch_id' => $this->branch1->id]);
        $resForbidden = $this->actingAs($userWithoutPerm)
            ->postJson('/contacts/suppliers', [
                'name'  => 'مورد غير مصرح',
                'phone' => '0500000000',
            ]);
        $resForbidden->assertStatus(403);

        // 3. 422 Validation on empty required fields
        $resValidation = $this->actingAs($this->admin)
            ->postJson('/contacts/suppliers', [
                'name' => '',
            ]);
        $resValidation->assertStatus(422);
    }

    /**
     * Test Voucher line mirror fields item_no, supplier_code, custom_field_4:
     * Success storage, 403 Unauthorized, 403 Other Branch, 422 Validation
     */
    public function test_voucher_line_mirror_fields_item_no_supplier_code_custom_field_4(): void
    {
        // 1. Success: Storing delivery voucher with line mirror fields
        $contact = Contact::create(['name' => 'عميل معتمد', 'type' => 'customer']);

        $res = $this->actingAs($this->admin)->post('/inventory/vouchers/delivery', [
            'type'         => 'delivery_voucher',
            'warehouse_id' => $this->warehouse1->id,
            'date'         => '2026-11-20',
            'contact_id'   => $contact->id,
            'auto_post'    => false,
            'lines'        => [
                [
                    'product_id'        => $this->product->id,
                    'adjusted_quantity' => 2,
                    'unit_cost'         => 4000,
                    'item_no'           => 'ITEM-REF-77',
                    'supplier_code'     => 'SUP-CODE-88',
                    'custom_field_4'    => 'CUSTOM-BATCH-99',
                ]
            ]
        ]);
        $res->assertRedirect();

        $this->assertDatabaseHas('stock_adjustment_lines', [
            'item_no'        => 'ITEM-REF-77',
            'supplier_code'  => 'SUP-CODE-88',
            'custom_field_4' => 'CUSTOM-BATCH-99',
        ]);

        // 2. 403 Forbidden for user without permission
        $userWithoutPerm = User::factory()->create(['branch_id' => $this->branch1->id]);
        $resForbidden = $this->actingAs($userWithoutPerm)->post('/inventory/vouchers/delivery', [
            'type'         => 'delivery_voucher',
            'warehouse_id' => $this->warehouse1->id,
            'date'         => '2026-11-20',
            'lines'        => [
                ['product_id' => $this->product->id, 'adjusted_quantity' => 1]
            ]
        ]);
        $resForbidden->assertStatus(403);

        // 3. 403 Forbidden when user from branch2 tries to use branch1 warehouse
        $branch2Role = Role::firstOrCreate(['name' => 'موظف فرع 2', 'guard_name' => 'web']);
        $branch2Role->syncPermissions([
            'inventory.view',
            'inventory.delivery_voucher.view',
        ]);
        $branch2User = User::factory()->create(['branch_id' => $this->branch2->id]);
        $branch2User->assignRole($branch2Role);

        $resOtherBranch = $this->actingAs($branch2User)->post('/inventory/vouchers/delivery', [
            'type'         => 'delivery_voucher',
            'warehouse_id' => $this->warehouse1->id,
            'date'         => '2026-11-20',
            'lines'        => [
                ['product_id' => $this->product->id, 'adjusted_quantity' => 1]
            ]
        ]);
        $resOtherBranch->assertStatus(403);

        // 4. 422 Validation when line mirror fields exceed max length
        $resValidation = $this->actingAs($this->admin)->post('/inventory/vouchers/delivery', [
            'type'         => 'delivery_voucher',
            'warehouse_id' => $this->warehouse1->id,
            'date'         => '2026-11-20',
            'lines'        => [
                [
                    'product_id'        => $this->product->id,
                    'adjusted_quantity' => 1,
                    'item_no'           => str_repeat('X', 55), // max:50
                ]
            ]
        ]);
        $resValidation->assertSessionHasErrors('lines.0.item_no');
    }

    /**
     * P2 fix: OpeningStockController::store() must reject a branch-scoped user
     * who submits a warehouse_id that belongs to a different branch.
     *
     * Before the fix, the warehouse branch check was missing in store(), so a
     * user from branch1 could POST stock into branch2's warehouse by crafting
     * a request with the other branch's warehouse_id.
     */
    public function test_opening_stock_store_rejects_cross_branch_warehouse(): void
    {
        // branchUser belongs to branch1; warehouse2 belongs to branch2
        $this->branchUser->givePermissionTo('products.add_opening_stock.view');

        $res = $this->actingAs($this->branchUser)->post('/inventory/opening-stock', [
            'warehouse_id' => $this->warehouse2->id, // branch2 warehouse — forbidden
            'date'         => '2026-11-20',
            'auto_post'    => false,
            'lines'        => [
                [
                    'product_id' => $this->product->id,
                    'quantity'   => 5,
                    'unit_cost'  => 1000,
                ]
            ],
        ]);

        $res->assertStatus(403);
        $this->assertDatabaseMissing('opening_stocks', ['branch_id' => $this->branch2->id]);
    }

    /**
     * P1 fix: Cross-branch and unassigned-user isolation on OpeningStock post/show,
     * DamagedStock store, and InventoryTransfer store.
     */
    public function test_cross_branch_isolation_on_opening_post_show_damaged_store_and_transfer_store(): void
    {
        $this->branchUser->givePermissionTo([
            'products.add_opening_stock.view',
            'inventory.damaged_create.view',
            'inventory.transfer_create.view',
        ]);

        // 1. OpeningStock::post() rejects cross-branch user
        $branch2Opening = OpeningStock::create([
            'voucher_number' => 'OP-B2-01',
            'branch_id'      => $this->branch2->id,
            'date'           => '2026-11-20',
            'fiscal_year_id' => $this->fiscalYear->id,
            'status'         => 'draft',
            'created_by'     => $this->admin->id,
        ]);
        $this->actingAs($this->branchUser)
            ->post("/inventory/opening-stock/{$branch2Opening->id}/post")
            ->assertStatus(403);

        // 2. OpeningStock::show() rejects unassigned user (no branch_id)
        $this->actingAs($this->unassignedUser)
            ->get("/inventory/opening-stock/{$branch2Opening->id}")
            ->assertStatus(403);

        // 3. DamagedStock::store() rejects cross-branch warehouse
        $this->actingAs($this->branchUser)
            ->post('/inventory/damaged', [
                'warehouse_id' => $this->warehouse2->id,
                'date'         => '2026-11-20',
                'lines'        => [
                    ['product_id' => $this->product->id, 'quantity' => 1, 'unit_cost' => 1000],
                ],
            ])
            ->assertStatus(403);

        // 4. InventoryTransfer::store() rejects cross-branch from_warehouse_id
        $this->actingAs($this->branchUser)
            ->post('/inventory/transfers', [
                'from_warehouse_id' => $this->warehouse2->id,
                'to_warehouse_id'   => $this->warehouse1->id,
                'date'              => '2026-11-20',
                'lines'             => [
                    ['product_id' => $this->product->id, 'quantity' => 1],
                ],
            ])
            ->assertStatus(403);
    }
}
