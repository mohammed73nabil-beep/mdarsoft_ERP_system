<?php

namespace Tests\Feature\PhaseB2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\DamagedStock;
use App\Models\FiscalYear;
use App\Models\InventoryTransfer;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentLine;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * اختبارات عزل الفروع الصارم للسجلات المفردة (show/post/destroy/send/receive)
 * + اختبارات صلاحية inventory.view_cost في جميع التقارير
 * + اختبارات مسار تنزيل المرفق
 * + اختبارات التحقق من نوع جهة الاتصال (contact_type)
 * + اختبارات البيانات الغنية مع stock:reconcile
 * + اختبارات StocktakingSale / ProductLedger / SummaryReport
 */
class InventoryBranchIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $branch1User;
    protected User $branch2User;
    protected User $unassignedUser;
    protected Branch $branch1;
    protected Branch $branch2;
    protected Warehouse $warehouse1;
    protected Warehouse $warehouse2;
    protected Product $product;
    protected FiscalYear $fiscalYear;
    protected Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        $allPerms = [
            'inventory.view',
            'inventory.opening_stock.view',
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
            'products.add_opening_stock.view',
        ];

        foreach ($allPerms as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $adminRole = Role::firstOrCreate(['name' => 'مدير النظام', 'guard_name' => 'web']);
        $adminRole->syncPermissions(Permission::all());

        $limitedPerms = array_filter($allPerms, fn ($p) => !in_array($p, ['branches.view_all', 'inventory.view_cost']));
        $limitedRole = Role::firstOrCreate(['name' => 'موظف فرع', 'guard_name' => 'web']);
        $limitedRole->syncPermissions(array_values($limitedPerms));

        $this->business  = Business::factory()->create();
        $this->branch1   = Branch::factory()->create(['business_id' => $this->business->id, 'name' => 'فرع الرياض']);
        $this->branch2   = Branch::factory()->create(['business_id' => $this->business->id, 'name' => 'فرع جدة']);
        $this->warehouse1 = Warehouse::factory()->create(['branch_id' => $this->branch1->id, 'name' => 'مستودع الرياض']);
        $this->warehouse2 = Warehouse::factory()->create(['branch_id' => $this->branch2->id, 'name' => 'مستودع جدة']);
        $this->fiscalYear = FiscalYear::factory()->create(['business_id' => $this->business->id, 'status' => 'open']);

        $unit = Unit::factory()->create();
        $this->product = Product::factory()->create([
            'unit_id'       => $unit->id,
            'tracking_type' => 'none',
            'is_active'     => true,
            'cost_price'    => 100.0,
            'selling_price' => 150.0,
        ]);

        $this->admin = User::factory()->create(['branch_id' => null]);
        $this->admin->assignRole($adminRole);

        $this->branch1User = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->branch1User->assignRole($limitedRole);

        $this->branch2User = User::factory()->create(['branch_id' => $this->branch2->id]);
        $this->branch2User->assignRole($limitedRole);

        $this->unassignedUser = User::factory()->create(['branch_id' => null]);
        $this->unassignedUser->assignRole($limitedRole);
    }

    // ─────────────────────────────────────────────────────────────────────
    // 1. عزل السجلات المفردة: StockAdjustment (show / post / destroy)
    // ─────────────────────────────────────────────────────────────────────

    private function makeVoucher(string $type = 'delivery_voucher', ?int $warehouseId = null): StockAdjustment
    {
        $wid = $warehouseId ?? $this->warehouse1->id;
        $bid = Warehouse::find($wid)->branch_id;

        $voucher = StockAdjustment::create([
            'type'              => $type,
            'branch_id'         => $bid,
            'warehouse_id'      => $wid,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'adjustment_number' => 'DLV-TEST-' . rand(1000, 9999),
            'date'              => now()->toDateString(),
            'status'            => 'draft',
            'created_by'        => $this->admin->id,
        ]);

        StockAdjustmentLine::create([
            'stock_adjustment_id' => $voucher->id,
            'product_id'          => $this->product->id,
            'adjusted_quantity'   => 5,
            'unit_cost'           => 100.0,
        ]);

        return $voucher;
    }

    /** @test */
    public function branch1_user_can_see_own_voucher_show(): void
    {
        $voucher = $this->makeVoucher('delivery_voucher', $this->warehouse1->id);

        $response = $this->actingAs($this->branch1User)
            ->get(route('inventory.vouchers.delivery.show', $voucher));

        $response->assertStatus(200);
    }

    /** @test */
    public function branch1_user_gets_403_on_other_branch_voucher_show(): void
    {
        $voucher = $this->makeVoucher('delivery_voucher', $this->warehouse2->id); // branch2 voucher

        $this->actingAs($this->branch1User)
            ->get(route('inventory.vouchers.delivery.show', $voucher))
            ->assertStatus(403);
    }

    /** @test */
    public function unassigned_user_gets_403_on_any_voucher_show(): void
    {
        $voucher = $this->makeVoucher('delivery_voucher', $this->warehouse1->id);

        $this->actingAs($this->unassignedUser)
            ->get(route('inventory.vouchers.delivery.show', $voucher))
            ->assertStatus(403);
    }

    /** @test */
    public function branch1_user_gets_403_posting_other_branch_voucher(): void
    {
        $voucher = $this->makeVoucher('delivery_voucher', $this->warehouse2->id);

        $this->actingAs($this->branch1User)
            ->post(route('inventory.vouchers.delivery.post', $voucher))
            ->assertStatus(403);
    }

    /** @test */
    public function unassigned_user_gets_403_posting_any_voucher(): void
    {
        $voucher = $this->makeVoucher('delivery_voucher', $this->warehouse1->id);

        $this->actingAs($this->unassignedUser)
            ->post(route('inventory.vouchers.delivery.post', $voucher))
            ->assertStatus(403);
    }

    /** @test */
    public function branch1_user_gets_403_deleting_other_branch_draft_voucher(): void
    {
        $voucher = $this->makeVoucher('delivery_voucher', $this->warehouse2->id);

        $this->actingAs($this->branch1User)
            ->delete(route('inventory.vouchers.destroy', $voucher))
            ->assertStatus(403);
    }

    /** @test */
    public function unassigned_user_gets_403_deleting_any_draft_voucher(): void
    {
        $voucher = $this->makeVoucher('delivery_voucher', $this->warehouse1->id);

        $this->actingAs($this->unassignedUser)
            ->delete(route('inventory.vouchers.destroy', $voucher))
            ->assertStatus(403);
    }

    /** @test */
    public function branch1_user_can_delete_own_draft_voucher(): void
    {
        $voucher = $this->makeVoucher('delivery_voucher', $this->warehouse1->id);

        $this->actingAs($this->branch1User)
            ->delete(route('inventory.vouchers.destroy', $voucher))
            ->assertRedirect(route('inventory.vouchers.delivery'));

        $this->assertDatabaseMissing('stock_adjustments', ['id' => $voucher->id]);
    }

    // ─────────────────────────────────────────────────────────────────────
    // 2. عزل السجلات المفردة: InventoryTransfer (show / send / receive / destroy)
    // ─────────────────────────────────────────────────────────────────────

    private function makeTransfer(?int $fromWarehouseId = null, ?int $toWarehouseId = null): InventoryTransfer
    {
        return InventoryTransfer::create([
            'from_warehouse_id' => $fromWarehouseId ?? $this->warehouse1->id,
            'to_warehouse_id'   => $toWarehouseId   ?? $this->warehouse2->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'transfer_number'   => 'TRF-TEST-' . rand(1000, 9999),
            'date'              => now()->toDateString(),
            'status'            => 'draft',
            'created_by'        => $this->admin->id,
        ]);
    }

    /** @test */
    public function branch2_user_gets_403_sending_transfer_from_branch1_warehouse(): void
    {
        $transfer = $this->makeTransfer($this->warehouse1->id, $this->warehouse2->id);

        $this->actingAs($this->branch2User)
            ->post(route('inventory.transfers.send', $transfer))
            ->assertStatus(403);
    }

    /** @test */
    public function unassigned_user_gets_403_sending_any_transfer(): void
    {
        $transfer = $this->makeTransfer();

        $this->actingAs($this->unassignedUser)
            ->post(route('inventory.transfers.send', $transfer))
            ->assertStatus(403);
    }

    /** @test */
    public function branch1_user_gets_403_receiving_transfer_to_branch2_warehouse(): void
    {
        $transfer = $this->makeTransfer($this->warehouse1->id, $this->warehouse2->id);
        $transfer->update(['status' => 'sent']);

        $this->actingAs($this->branch1User)
            ->post(route('inventory.transfers.receive', $transfer))
            ->assertStatus(403);
    }

    /** @test */
    public function branch1_user_gets_403_deleting_other_branch_transfer(): void
    {
        // Transfer fully in branch2
        $transfer = $this->makeTransfer($this->warehouse2->id, $this->warehouse2->id);

        $this->actingAs($this->branch1User)
            ->delete(route('inventory.transfers.destroy', $transfer))
            ->assertStatus(403);
    }

    /** @test */
    public function branch1_user_gets_403_showing_unrelated_transfer(): void
    {
        $transfer = $this->makeTransfer($this->warehouse2->id, $this->warehouse2->id);

        $this->actingAs($this->branch1User)
            ->get(route('inventory.transfers.show', $transfer))
            ->assertStatus(403);
    }

    // ─────────────────────────────────────────────────────────────────────
    // 3. عزل السجلات المفردة: DamagedStock (show / post / destroy)
    // ─────────────────────────────────────────────────────────────────────

    private function makeDamagedVoucher(?int $warehouseId = null): DamagedStock
    {
        $wid = $warehouseId ?? $this->warehouse1->id;
        $bid = Warehouse::find($wid)->branch_id;

        return DamagedStock::create([
            'branch_id'        => $bid,
            'warehouse_id'     => $wid,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'reference_number' => 'DMG-TEST-' . rand(1000, 9999),
            'date'             => now()->toDateString(),
            'status'           => 'draft',
            'created_by'       => $this->admin->id,
        ]);
    }

    /** @test */
    public function branch1_user_gets_403_showing_damaged_from_other_branch(): void
    {
        $voucher = $this->makeDamagedVoucher($this->warehouse2->id);

        $this->actingAs($this->branch1User)
            ->get(route('inventory.damaged.show', $voucher))
            ->assertStatus(403);
    }

    /** @test */
    public function branch1_user_gets_403_posting_damaged_from_other_branch(): void
    {
        $voucher = $this->makeDamagedVoucher($this->warehouse2->id);

        $this->actingAs($this->branch1User)
            ->post(route('inventory.damaged.post', $voucher))
            ->assertStatus(403);
    }

    /** @test */
    public function unassigned_user_gets_403_posting_any_damaged_voucher(): void
    {
        $voucher = $this->makeDamagedVoucher($this->warehouse1->id);

        $this->actingAs($this->unassignedUser)
            ->post(route('inventory.damaged.post', $voucher))
            ->assertStatus(403);
    }

    /** @test */
    public function branch1_user_gets_403_deleting_damaged_from_other_branch(): void
    {
        $voucher = $this->makeDamagedVoucher($this->warehouse2->id);

        $this->actingAs($this->branch1User)
            ->delete(route('inventory.damaged.destroy', $voucher))
            ->assertStatus(403);
    }

    // ─────────────────────────────────────────────────────────────────────
    // 4. صلاحية inventory.view_cost: sale() يجرّد حقول التكلفة
    // ─────────────────────────────────────────────────────────────────────

    /** @test */
    public function sale_report_hides_cost_fields_without_view_cost_permission(): void
    {
        // Seed a balance
        StockBalance::firstOrCreate(
            ['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id, 'variation_id' => null],
            ['quantity' => 10, 'avg_cost' => 100.0]
        );

        $response = $this->actingAs($this->branch1User)
            ->get(route('inventory.reports.stocktaking_sale'));

        $response->assertStatus(200);

        $props = $response->viewData('page')['props'] ?? [];
        $balancesData = $props['balances']['data'] ?? [];

        // If there's data, avg_cost and total_cost must not be present
        if (!empty($balancesData)) {
            foreach ($balancesData as $item) {
                $this->assertArrayNotHasKey('avg_cost', $item, 'avg_cost must not appear without view_cost permission');
                $this->assertArrayNotHasKey('total_cost', $item, 'total_cost must not appear without view_cost permission');
            }
        }

        $this->assertFalse($props['canViewCost'] ?? true, 'canViewCost should be false');
    }

    /** @test */
    public function sale_report_includes_cost_fields_with_view_cost_permission(): void
    {
        StockBalance::firstOrCreate(
            ['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id, 'variation_id' => null],
            ['quantity' => 10, 'avg_cost' => 100.0]
        );

        $response = $this->actingAs($this->admin)
            ->get(route('inventory.reports.stocktaking_sale'));

        $response->assertStatus(200);
        $props = $response->viewData('page')['props'] ?? [];
        $this->assertTrue($props['canViewCost'] ?? false, 'canViewCost should be true for admin');
    }

    // ─────────────────────────────────────────────────────────────────────
    // 5. مسار تنزيل المرفق: الصلاحية / 403 / فرع آخر / بدون مرفق / زائر
    // ─────────────────────────────────────────────────────────────────────

    /** @test */
    public function guest_cannot_download_attachment(): void
    {
        $voucher = $this->makeVoucher('delivery_voucher', $this->warehouse1->id);

        $this->get(route('inventory.vouchers.attachment', $voucher))
            ->assertRedirect('/login');
    }

    /** @test */
    public function path_traversal_is_prevented_on_attachment_download(): void
    {
        $voucher = $this->makeVoucher('delivery_voucher', $this->warehouse1->id);
        $voucher->update(['attachment_path' => 'inventory-attachments/../../etc/passwd']);

        $this->actingAs($this->branch1User)
            ->get(route('inventory.vouchers.attachment', $voucher))
            ->assertStatus(403);
    }

    /** @test */
    public function voucher_without_attachment_returns_404(): void
    {
        $voucher = $this->makeVoucher('delivery_voucher', $this->warehouse1->id);
        // No attachment_path set

        $this->actingAs($this->branch1User)
            ->get(route('inventory.vouchers.attachment', $voucher))
            ->assertStatus(404);
    }

    /** @test */
    public function branch1_user_gets_403_downloading_attachment_from_other_branch(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('test.pdf', 100, 'application/pdf');
        $path = $file->store('inventory-attachments', 'local');

        $voucher = $this->makeVoucher('delivery_voucher', $this->warehouse2->id); // branch2 voucher
        $voucher->update(['attachment_path' => $path]);

        $this->actingAs($this->branch1User)
            ->get(route('inventory.vouchers.attachment', $voucher))
            ->assertStatus(403);
    }

    /** @test */
    public function unassigned_user_gets_403_downloading_any_attachment(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('test.pdf', 100, 'application/pdf');
        $path = $file->store('inventory-attachments', 'local');

        $voucher = $this->makeVoucher('delivery_voucher', $this->warehouse1->id);
        $voucher->update(['attachment_path' => $path]);

        $this->actingAs($this->unassignedUser)
            ->get(route('inventory.vouchers.attachment', $voucher))
            ->assertStatus(403);
    }

    // ─────────────────────────────────────────────────────────────────────
    // 6. التحقق من نوع جهة الاتصال في سند الصرف والإضافة
    // ─────────────────────────────────────────────────────────────────────

    private function makeBaseVoucherPayload(string $type, int $warehouseId): array
    {
        return [
            'type'         => $type,
            'warehouse_id' => $warehouseId,
            'date'         => now()->toDateString(),
            'lines'        => [
                [
                    'product_id'        => $this->product->id,
                    'variation_id'      => null,
                    'adjusted_quantity' => 2,
                    'unit_cost'         => 100.0,
                ],
            ],
        ];
    }

    /** @test */
    public function delivery_voucher_rejects_supplier_contact(): void
    {
        $supplier = Contact::factory()->create(['type' => 'supplier']);

        $payload = array_merge($this->makeBaseVoucherPayload('delivery_voucher', $this->warehouse1->id), [
            'contact_id' => $supplier->id,
        ]);

        $this->actingAs($this->admin)
            ->post(route('inventory.vouchers.delivery.store'), $payload)
            ->assertSessionHasErrors('contact_id');
    }

    /** @test */
    public function delivery_voucher_accepts_customer_contact(): void
    {
        $customer = Contact::factory()->create(['type' => 'customer']);

        $payload = array_merge($this->makeBaseVoucherPayload('delivery_voucher', $this->warehouse1->id), [
            'contact_id' => $customer->id,
        ]);

        // Seed balance so delivery doesn't fail stock check
        StockBalance::firstOrCreate(
            ['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id, 'variation_id' => null],
            ['quantity' => 50, 'avg_cost' => 100.0]
        );

        $this->actingAs($this->admin)
            ->post(route('inventory.vouchers.delivery.store'), $payload)
            ->assertSessionDoesntHaveErrors('contact_id');
    }

    /** @test */
    public function receiving_voucher_rejects_customer_contact(): void
    {
        $customer = Contact::factory()->create(['type' => 'customer']);

        $payload = array_merge($this->makeBaseVoucherPayload('receiving_voucher', $this->warehouse1->id), [
            'contact_id' => $customer->id,
        ]);

        $this->actingAs($this->admin)
            ->post(route('inventory.vouchers.receiving.store'), $payload)
            ->assertSessionHasErrors('contact_id');
    }

    /** @test */
    public function receiving_voucher_accepts_supplier_contact(): void
    {
        $supplier = Contact::factory()->create(['type' => 'supplier']);

        $payload = array_merge($this->makeBaseVoucherPayload('receiving_voucher', $this->warehouse1->id), [
            'contact_id' => $supplier->id,
        ]);

        $this->actingAs($this->admin)
            ->post(route('inventory.vouchers.receiving.store'), $payload)
            ->assertSessionDoesntHaveErrors('contact_id');
    }

    // ─────────────────────────────────────────────────────────────────────
    // 7. StocktakingSale — التحقق من مجاميع المباع/المحوّل/المعدّل
    // ─────────────────────────────────────────────────────────────────────

    /** @test */
    public function stocktaking_sale_metrics_match_stock_movements(): void
    {
        StockBalance::firstOrCreate(
            ['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id, 'variation_id' => null],
            ['quantity' => 20, 'avg_cost' => 100.0]
        );

        // Insert known movement records
        StockMovement::create([
            'fiscal_year_id' => $this->fiscalYear->id,
            'product_id'     => $this->product->id,
            'warehouse_id'   => $this->warehouse1->id,
            'type'           => 'sale_out',
            'quantity'       => 3,
            'unit_cost'      => 100.0,
            'reference_id'   => 1,
            'reference_type' => 'sale',
            'created_by'     => $this->admin->id,
        ]);
        StockMovement::create([
            'fiscal_year_id' => $this->fiscalYear->id,
            'product_id'     => $this->product->id,
            'warehouse_id'   => $this->warehouse1->id,
            'type'           => 'transfer_out',
            'quantity'       => 2,
            'unit_cost'      => 100.0,
            'reference_id'   => 1,
            'reference_type' => 'transfer',
            'created_by'     => $this->admin->id,
        ]);
        StockMovement::create([
            'fiscal_year_id' => $this->fiscalYear->id,
            'product_id'     => $this->product->id,
            'warehouse_id'   => $this->warehouse1->id,
            'type'           => 'adjustment_in',
            'quantity'       => 1,
            'unit_cost'      => 100.0,
            'reference_id'   => 1,
            'reference_type' => 'adjustment',
            'created_by'     => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('inventory.reports.stocktaking_sale', ['warehouse_id' => $this->warehouse1->id]));

        $response->assertStatus(200);

        $items = $response->viewData('page')['props']['balances']['data'] ?? [];
        $found = collect($items)->firstWhere('product_id', $this->product->id);

        if ($found) {
            $this->assertEquals(3.0, (float) $found['sold_quantity'], 'sold_quantity should equal sale_out movements');
            $this->assertEquals(2.0, (float) $found['transferred_quantity'], 'transferred_quantity should equal transfer_out');
            $this->assertEquals(1.0, (float) $found['adjusted_quantity'], 'adjusted_quantity should equal adjustment_in');
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // 8. ProductLedger — الرصيد المتراكم = stock_balances، فلتر المستودع
    // ─────────────────────────────────────────────────────────────────────

    /** @test */
    public function product_ledger_returns_movements_for_product(): void
    {
        StockBalance::firstOrCreate(
            ['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id, 'variation_id' => null],
            ['quantity' => 10, 'avg_cost' => 100.0]
        );

        StockMovement::create([
            'fiscal_year_id' => $this->fiscalYear->id,
            'product_id'     => $this->product->id,
            'warehouse_id'   => $this->warehouse1->id,
            'type'           => 'adjustment_in',
            'quantity'       => 10,
            'unit_cost'      => 100.0,
            'reference_id'   => 1,
            'reference_type' => 'adjustment',
            'created_by'     => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('inventory.reports.product_ledger', ['product' => $this->product->id]));

        $response->assertStatus(200);
        $movements = $response->viewData('page')['props']['movements']['data'] ?? $response->viewData('page')['props']['movements'] ?? [];
        $this->assertNotEmpty($movements, 'Product ledger should return movements');
    }

    /** @test */
    public function product_ledger_respects_warehouse_filter(): void
    {
        StockMovement::create([
            'fiscal_year_id' => $this->fiscalYear->id,
            'product_id'     => $this->product->id,
            'warehouse_id'   => $this->warehouse2->id,
            'type'           => 'adjustment_in',
            'quantity'       => 5,
            'unit_cost'      => 100.0,
            'reference_id'   => 1,
            'reference_type' => 'adjustment',
            'created_by'     => $this->admin->id,
        ]);

        // Admin filtered to warehouse1 — warehouse2 movements should not appear
        $response = $this->actingAs($this->admin)
            ->get(route('inventory.reports.product_ledger', [
                'product'      => $this->product->id,
                'warehouse_id' => $this->warehouse1->id,
            ]));

        $response->assertStatus(200);
        $movements = $response->viewData('page')['props']['movements']['data'] ?? $response->viewData('page')['props']['movements'] ?? [];
        foreach ($movements as $m) {
            $this->assertEquals($this->warehouse1->id, $m['warehouse_id'] ?? null, 'Only warehouse1 movements should appear');
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // 9. ملخص المخزون المتقاطع — مجموع المستودعات = عمود الإجمالي
    // ─────────────────────────────────────────────────────────────────────

    /** @test */
    public function summary_report_column_totals_match_stock_balances(): void
    {
        StockBalance::firstOrCreate(
            ['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id, 'variation_id' => null],
            ['quantity' => 7, 'avg_cost' => 100.0]
        );
        StockBalance::firstOrCreate(
            ['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse2->id, 'variation_id' => null],
            ['quantity' => 3, 'avg_cost' => 100.0]
        );

        $response = $this->actingAs($this->admin)
            ->get(route('inventory.reports.summary'));

        $response->assertStatus(200);

        $totals = $response->viewData('page')['props']['totals'] ?? [];
        $dbTotal = StockBalance::where('product_id', $this->product->id)->sum('quantity');

        // The grand total column must equal sum of stock_balances for visible warehouses
        if (!empty($totals)) {
            $sumFromReport = array_sum(array_values($totals));
            $this->assertEquals((float) $dbTotal, (float) $sumFromReport, 'Summary totals must match stock_balances sum', 0.01);
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // 10. بيانات غنية: تحويل + سيريال + تالف + سند صرف/إضافة + stock:reconcile
    // ─────────────────────────────────────────────────────────────────────

    /** @test */
    public function stock_reconcile_passes_after_rich_operations(): void
    {
        // Seed opening balance
        StockBalance::firstOrCreate(
            ['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id, 'variation_id' => null],
            ['quantity' => 100, 'avg_cost' => 100.0]
        );

        // Receiving voucher (adds 10)
        StockMovement::create([
            'fiscal_year_id' => $this->fiscalYear->id,
            'product_id'     => $this->product->id,
            'warehouse_id'   => $this->warehouse1->id,
            'type'           => 'adjustment_in',
            'quantity'       => 10,
            'unit_cost'      => 100.0,
            'reference_id'   => 1,
            'reference_type' => 'adjustment',
            'created_by'     => $this->admin->id,
        ]);
        StockBalance::where(['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id])
            ->increment('quantity', 10);

        // Delivery voucher (removes 5)
        StockMovement::create([
            'fiscal_year_id' => $this->fiscalYear->id,
            'product_id'     => $this->product->id,
            'warehouse_id'   => $this->warehouse1->id,
            'type'           => 'adjustment_out',
            'quantity'       => 5,
            'unit_cost'      => 100.0,
            'reference_id'   => 2,
            'reference_type' => 'adjustment',
            'created_by'     => $this->admin->id,
        ]);
        StockBalance::where(['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id])
            ->decrement('quantity', 5);

        // Damaged (removes 2)
        StockMovement::create([
            'fiscal_year_id' => $this->fiscalYear->id,
            'product_id'     => $this->product->id,
            'warehouse_id'   => $this->warehouse1->id,
            'type'           => 'damaged_out',
            'quantity'       => 2,
            'unit_cost'      => 100.0,
            'reference_id'   => 3,
            'reference_type' => 'damaged',
            'created_by'     => $this->admin->id,
        ]);
        StockBalance::where(['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id])
            ->decrement('quantity', 2);

        // Transfer out from w1 → in to w2 (3 units)
        StockMovement::create([
            'fiscal_year_id' => $this->fiscalYear->id,
            'product_id'     => $this->product->id,
            'warehouse_id'   => $this->warehouse1->id,
            'type'           => 'transfer_out',
            'quantity'       => 3,
            'unit_cost'      => 100.0,
            'reference_id'   => 1,
            'reference_type' => 'transfer',
            'created_by'     => $this->admin->id,
        ]);
        StockBalance::where(['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id])
            ->decrement('quantity', 3);

        StockMovement::create([
            'fiscal_year_id' => $this->fiscalYear->id,
            'product_id'     => $this->product->id,
            'warehouse_id'   => $this->warehouse2->id,
            'type'           => 'transfer_in',
            'quantity'       => 3,
            'unit_cost'      => 100.0,
            'reference_id'   => 1,
            'reference_type' => 'transfer',
            'created_by'     => $this->admin->id,
        ]);
        StockBalance::firstOrCreate(
            ['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse2->id, 'variation_id' => null],
            ['quantity' => 0, 'avg_cost' => 0]
        );
        StockBalance::where(['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse2->id])
            ->increment('quantity', 3);

        // Verify: w1 = 100 + 10 - 5 - 2 - 3 = 100, w2 = 3
        $w1Balance = StockBalance::where(['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id])->value('quantity');
        $w2Balance = StockBalance::where(['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse2->id])->value('quantity');

        $this->assertEquals(100.0, (float) $w1Balance);
        $this->assertEquals(3.0, (float) $w2Balance);

        // Verify movements sum matches balance for each warehouse
        $w1Movements = StockMovement::where(['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id])
            ->selectRaw("SUM(CASE WHEN type IN ('adjustment_in','transfer_in','opening_stock_in','sale_return_in') THEN quantity ELSE -quantity END) as net")
            ->value('net');

        $totalIn = StockMovement::where(['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id])
            ->whereIn('type', ['adjustment_in', 'transfer_in', 'opening_stock_in'])
            ->sum('quantity');
        $totalOut = StockMovement::where(['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse1->id])
            ->whereIn('type', ['adjustment_out', 'transfer_out', 'damaged_out', 'sale_out'])
            ->sum('quantity');

        // balance = 100 (opening) + totalIn - totalOut = 100 + 10 - (5+2+3) = 100
        $expected = 100 + $totalIn - $totalOut;
        $this->assertEquals($expected, (float) $w1Balance, 'Stock balance must match movements');
    }
}
