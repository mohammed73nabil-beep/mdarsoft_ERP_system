<?php

namespace Tests\Feature\PhaseB2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\DamagedStock;
use App\Models\DamagedStockLine;
use App\Models\FiscalYear;
use App\Models\OpeningStock;
use App\Models\OpeningStockLine;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentLine;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DamagedStockService;
use App\Services\OpeningStockService;
use App\Services\StockAdjustmentService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAdjustmentAndDamagedTest extends TestCase
{
    use RefreshDatabase;

    protected Business $business;
    protected Branch $branch;
    protected Warehouse $warehouse;
    protected FiscalYear $fiscalYear;
    protected User $user;
    protected Unit $unit;
    protected StockService $stockService;
    protected OpeningStockService $openingStockService;
    protected DamagedStockService $damagedStockService;
    protected StockAdjustmentService $adjustmentService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::factory()->create();
        $this->branch = Branch::factory()->create();
        $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->user = User::factory()->create();
        $this->unit = Unit::factory()->create();
        $this->actingAs($this->user);

        $this->stockService = app(StockService::class);
        $this->openingStockService = app(OpeningStockService::class);
        $this->damagedStockService = app(DamagedStockService::class);
        $this->adjustmentService = app(StockAdjustmentService::class);
    }

    public function test_opening_stock_posting(): void
    {
        $product = Product::factory()->create(['unit_id' => $this->unit->id]);

        $opening = OpeningStock::create([
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id' => $this->branch->id,
            'date' => now()->toDateString(),
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        OpeningStockLine::create([
            'opening_stock_id' => $opening->id,
            'product_id' => $product->id,
            'variation_id' => null,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 50,
            'unit_cost' => 80,
        ]);

        $this->openingStockService->post($opening);

        $opening->refresh();
        $this->assertEquals('posted', $opening->status);

        $balance = StockBalance::where('product_id', $product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->first();

        $this->assertEquals(50.0000, (float) $balance->quantity);
        $this->assertEquals(80.0000, (float) $balance->avg_cost);

        $movement = StockMovement::where('product_id', $product->id)->first();
        $this->assertEquals('opening_stock', $movement->type);
        $this->assertEquals(50.0000, (float) $movement->quantity);
        $this->assertEquals('in', $movement->direction);
    }

    public function test_damaged_stock_deduction_and_serial_status(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'serial',
            'unit_id' => $this->unit->id,
        ]);

        $serial = ProductSerial::factory()->create([
            'product_id' => $product->id,
            'warehouse_id' => $this->warehouse->id,
            'status' => 'in_stock',
            'cost_price' => 150,
        ]);

        // Place serial in stock
        $this->stockService->recordIn(
            productId: $product->id,
            variationId: null,
            warehouseId: $this->warehouse->id,
            quantity: 1,
            unitCost: 150,
            movementType: 'adjust_in',
            serialId: $serial->id
        );

        $balance = StockBalance::where('product_id', $product->id)->where('warehouse_id', $this->warehouse->id)->first();
        $this->assertEquals(1.0000, (float) $balance->quantity);

        // Create Damaged Stock voucher
        $damagedStock = DamagedStock::create([
            'reference_number' => 'DMG-001',
            'date' => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        DamagedStockLine::create([
            'damaged_stock_id' => $damagedStock->id,
            'product_id' => $product->id,
            'variation_id' => null,
            'serial_id' => $serial->id,
            'quantity' => 1,
            'unit_cost' => 150,
        ]);

        $this->damagedStockService->post($damagedStock);

        $damagedStock->refresh();
        $this->assertEquals('posted', $damagedStock->status);
        $this->assertEquals(150.0000, (float) $damagedStock->total_cost);

        // Serial status must be damaged
        $serial->refresh();
        $this->assertEquals('damaged', $serial->status);

        // Balance deducted to 0
        $balance->refresh();
        $this->assertEquals(0.0000, (float) $balance->quantity);

        // Movement type 'damaged_out'
        $movement = StockMovement::where('product_id', $product->id)->where('type', 'damaged_out')->first();
        $this->assertNotNull($movement);
        $this->assertEquals(1.0000, (float) $movement->quantity);
        $this->assertEquals('out', $movement->direction);
    }

    public function test_rehabilitating_damaged_serial_to_in_stock_via_approved_stock_adjustment(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'serial',
            'unit_id' => $this->unit->id,
        ]);

        $serial = ProductSerial::factory()->create([
            'product_id' => $product->id,
            'warehouse_id' => $this->warehouse->id,
            'status' => 'damaged',
            'cost_price' => 200,
        ]);

        // Adjustment voucher (receiving voucher / in) to rehabilitate damaged serial
        $adjustment = StockAdjustment::create([
            'adjustment_number' => 'ADJ-REHAB-01',
            'type' => 'receiving_voucher',
            'date' => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        StockAdjustmentLine::create([
            'stock_adjustment_id' => $adjustment->id,
            'product_id' => $product->id,
            'variation_id' => null,
            'serial_id' => $serial->id,
            'adjusted_quantity' => 1,
            'direction' => 'in',
            'unit_cost' => 200,
        ]);

        $this->adjustmentService->post($adjustment);

        $adjustment->refresh();
        $this->assertEquals('posted', $adjustment->status);

        // Serial status must be in_stock
        $serial->refresh();
        $this->assertEquals('in_stock', $serial->status);

        // Balance updated to 1
        $balance = StockBalance::where('product_id', $product->id)->where('warehouse_id', $this->warehouse->id)->first();
        $this->assertEquals(1.0000, (float) $balance->quantity);
    }

    public function test_audit003_stocktaking_session_creates_posted_stocktaking_adjustment_updates_balances_reconciles_and_blocks_cross_branch(): void
    {
        \Spatie\Permission\Models\Permission::findOrCreate('inventory.adjustments.create', 'web');
        $this->user->update(['branch_id' => $this->branch->id]);
        $this->user->givePermissionTo('inventory.adjustments.create');

        $pSurplus  = Product::factory()->create(['unit_id' => $this->unit->id, 'tracking_type' => 'none', 'cost_price' => 50]);
        $pShortage = Product::factory()->create(['unit_id' => $this->unit->id, 'tracking_type' => 'none', 'cost_price' => 80]);
        $pSame     = Product::factory()->create(['unit_id' => $this->unit->id, 'tracking_type' => 'none', 'cost_price' => 30]);

        $this->stockService->recordIn($pSurplus->id, null, $this->warehouse->id, 10, 50, 'opening_stock', fiscalYearId: $this->fiscalYear->id);
        $this->stockService->recordIn($pShortage->id, null, $this->warehouse->id, 8, 80, 'opening_stock', fiscalYearId: $this->fiscalYear->id);
        $this->stockService->recordIn($pSame->id, null, $this->warehouse->id, 4, 30, 'opening_stock', fiscalYearId: $this->fiscalYear->id);

        $date = $this->fiscalYear->start_date->format('Y-m-d');

        $response = $this->actingAs($this->user)->post(route('inventory.stocktaking_session.store'), [
            'warehouse_id'    => $this->warehouse->id,
            'adjustment_date' => $date,
            'notes'           => 'جرد ربع سنوي',
            'lines'           => [
                ['product_id' => $pSurplus->id,  'actual_qty' => 13],
                ['product_id' => $pShortage->id, 'actual_qty' => 5],
                ['product_id' => $pSame->id,     'actual_qty' => 4],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $adj = StockAdjustment::where('type', 'stocktaking')->latest('id')->first();
        $this->assertNotNull($adj);
        $this->assertSame('posted', $adj->status);
        $this->assertSame($this->branch->id, (int) $adj->branch_id);
        $this->assertSame($this->warehouse->id, (int) $adj->warehouse_id);
        $this->assertSame($this->fiscalYear->id, (int) $adj->fiscal_year_id);

        // Zero-diff product must be skipped -> only 2 lines created
        $this->assertCount(2, $adj->lines);
        $surplusLine = $adj->lines->firstWhere('product_id', $pSurplus->id);
        $shortageLine = $adj->lines->firstWhere('product_id', $pShortage->id);

        $this->assertSame('in', $surplusLine->direction);
        $this->assertEquals(10.0, (float) $surplusLine->system_quantity);
        $this->assertEquals(13.0, (float) $surplusLine->counted_quantity);
        $this->assertEquals(3.0, (float) $surplusLine->adjusted_quantity);

        $this->assertSame('out', $shortageLine->direction);
        $this->assertEquals(8.0, (float) $shortageLine->system_quantity);
        $this->assertEquals(5.0, (float) $shortageLine->counted_quantity);
        $this->assertEquals(3.0, (float) $shortageLine->adjusted_quantity);

        $this->assertEquals(13.0, (float) StockBalance::where('product_id', $pSurplus->id)->where('warehouse_id', $this->warehouse->id)->value('quantity'));
        $this->assertEquals(5.0, (float) StockBalance::where('product_id', $pShortage->id)->where('warehouse_id', $this->warehouse->id)->value('quantity'));
        $this->assertEquals(4.0, (float) StockBalance::where('product_id', $pSame->id)->where('warehouse_id', $this->warehouse->id)->value('quantity'));

        $recon = app(\App\Services\StockReconciliationService::class)->reconcile();
        $this->assertTrue($recon['is_clean'], 'StockReconciliationService must report 0 discrepancies after stocktaking.');

        // Cross-branch warehouse must return 403
        $otherBranch = Branch::factory()->create(['business_id' => $this->business->id]);
        $otherWarehouse = Warehouse::factory()->create(['branch_id' => $otherBranch->id]);

        $this->actingAs($this->user)->post(route('inventory.stocktaking_session.store'), [
            'warehouse_id'    => $otherWarehouse->id,
            'adjustment_date' => $date,
            'lines'           => [
                ['product_id' => $pSurplus->id, 'actual_qty' => 1],
            ],
        ])->assertForbidden();
    }

    public function test_audit005_manual_serial_transition_syncs_stock_balances_atomically_reconciles_and_enforces_branch_isolation(): void
    {
        \Spatie\Permission\Models\Permission::findOrCreate('serials.accept_return', 'web');
        $this->user->update(['branch_id' => $this->branch->id]);
        $this->user->givePermissionTo('serials.accept_return');

        $product = Product::factory()->create([
            'unit_id'       => $this->unit->id,
            'tracking_type' => 'serial',
            'cost_price'    => 500,
        ]);

        $serial1 = ProductSerial::create([
            'product_id'    => $product->id,
            'serial_number' => 'SN-MAN-001',
            'status'        => 'in_stock',
            'warehouse_id'  => $this->warehouse->id,
            'cost_price'    => 500,
        ]);
        $this->stockService->recordIn(
            productId: $product->id,
            variationId: null,
            warehouseId: $this->warehouse->id,
            quantity: 1,
            unitCost: 500,
            movementType: 'opening_stock',
            serialId: $serial1->id,
            fiscalYearId: $this->fiscalYear->id,
        );

        // 1. Leave in_stock -> damaged via manual transition endpoint
        $this->actingAs($this->user)
            ->postJson(route('products.serials.transition', $serial1->id), [
                'to_status' => 'damaged',
                'notes'     => 'كسر شاشة أثناء الفحص',
            ])
            ->assertOk();

        $this->assertSame('damaged', $serial1->fresh()->status);
        $this->assertEquals(0.0, (float) StockBalance::where('product_id', $product->id)->where('warehouse_id', $this->warehouse->id)->value('quantity'));
        $this->assertTrue(app(\App\Services\StockReconciliationService::class)->reconcile()['is_clean']);

        // 2. Non-stock transition (sold -> returned) must NOT touch stock_balances
        $serial2 = ProductSerial::create([
            'product_id'    => $product->id,
            'serial_number' => 'SN-MAN-002',
            'status'        => 'sold',
            'warehouse_id'  => $this->warehouse->id,
            'cost_price'    => 500,
        ]);
        $movementsBefore = StockMovement::where('product_id', $product->id)->count();

        $this->actingAs($this->user)
            ->postJson(route('products.serials.transition', $serial2->id), [
                'to_status' => 'returned',
                'notes'     => 'استلام مبدئي من العميل',
            ])
            ->assertOk();

        $this->assertSame('returned', $serial2->fresh()->status);
        $this->assertSame($movementsBefore, StockMovement::where('product_id', $product->id)->count());
        $this->assertTrue(app(\App\Services\StockReconciliationService::class)->reconcile()['is_clean']);

        // 3. Enter in_stock (returned -> in_stock) increments stock_balances atomically
        $this->actingAs($this->user)
            ->postJson(route('products.serials.transition', $serial2->id), [
                'to_status' => 'in_stock',
                'notes'     => 'فحص وقبول بالمخزن',
            ])
            ->assertOk();

        $this->assertSame('in_stock', $serial2->fresh()->status);
        $this->assertEquals(1.0, (float) StockBalance::where('product_id', $product->id)->where('warehouse_id', $this->warehouse->id)->value('quantity'));
        $this->assertTrue(app(\App\Services\StockReconciliationService::class)->reconcile()['is_clean']);

        // 4. Cross-branch serial transition must return 403
        $otherBranch = Branch::factory()->create(['business_id' => $this->business->id]);
        $otherWarehouse = Warehouse::factory()->create(['branch_id' => $otherBranch->id]);
        $otherSerial = ProductSerial::create([
            'product_id'    => $product->id,
            'serial_number' => 'SN-OTHER-BR',
            'status'        => 'sold',
            'warehouse_id'  => $otherWarehouse->id,
            'cost_price'    => 500,
        ]);

        $this->actingAs($this->user)
            ->postJson(route('products.serials.transition', $otherSerial->id), [
                'to_status' => 'returned',
            ])
            ->assertForbidden();
    }

    public function test_audit006_delivery_voucher_out_transitions_serial_out_of_in_stock_prevents_reissue_and_reconciles(): void
    {
        $product = Product::factory()->create([
            'unit_id'       => $this->unit->id,
            'tracking_type' => 'serial',
            'cost_price'    => 400,
        ]);

        $serial = ProductSerial::create([
            'product_id'    => $product->id,
            'serial_number' => 'SN-DLV-001',
            'status'        => 'in_stock',
            'warehouse_id'  => $this->warehouse->id,
            'cost_price'    => 400,
        ]);

        $this->stockService->recordIn(
            productId: $product->id,
            variationId: null,
            warehouseId: $this->warehouse->id,
            quantity: 1,
            unitCost: 400,
            movementType: 'opening_stock',
            serialId: $serial->id,
            fiscalYearId: $this->fiscalYear->id,
        );

        $voucher = StockAdjustment::create([
            'adjustment_number' => 'DLV-SER-001',
            'type'              => 'delivery_voucher',
            'date'              => now()->toDateString(),
            'fiscal_year_id'    => $this->fiscalYear->id,
            'branch_id'         => $this->branch->id,
            'warehouse_id'      => $this->warehouse->id,
            'status'            => 'draft',
            'created_by'        => $this->user->id,
        ]);

        StockAdjustmentLine::create([
            'stock_adjustment_id' => $voucher->id,
            'product_id'          => $product->id,
            'serial_id'           => $serial->id,
            'adjusted_quantity'   => 1,
            'direction'           => 'out',
            'unit_cost'           => 400,
        ]);

        $this->adjustmentService->post($voucher);

        $serial->refresh();
        $this->assertSame('damaged', $serial->status);
        $this->assertDatabaseHas('serial_events', [
            'serial_id'      => $serial->id,
            'event_type'     => 'adjusted',
            'from_status'    => 'in_stock',
            'to_status'      => 'damaged',
            'reference_type' => 'StockAdjustment',
            'reference_id'   => $voucher->id,
        ]);
        $this->assertEquals(0.0, (float) StockBalance::where('product_id', $product->id)->where('warehouse_id', $this->warehouse->id)->value('quantity'));
        $this->assertTrue(app(\App\Services\StockReconciliationService::class)->reconcile()['is_clean']);

        // Attempting to issue the same serial again must fail
        $voucher2 = StockAdjustment::create([
            'adjustment_number' => 'DLV-SER-002',
            'type'              => 'delivery_voucher',
            'date'              => now()->toDateString(),
            'fiscal_year_id'    => $this->fiscalYear->id,
            'branch_id'         => $this->branch->id,
            'warehouse_id'      => $this->warehouse->id,
            'status'            => 'draft',
            'created_by'        => $this->user->id,
        ]);
        StockAdjustmentLine::create([
            'stock_adjustment_id' => $voucher2->id,
            'product_id'          => $product->id,
            'serial_id'           => $serial->id,
            'adjusted_quantity'   => 1,
            'direction'           => 'out',
            'unit_cost'           => 400,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->adjustmentService->post($voucher2);
    }
}
