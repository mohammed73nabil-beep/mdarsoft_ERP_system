<?php

namespace Tests\Feature\PhaseB2;

use App\Exceptions\InsufficientStockException;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\InventoryTransfer;
use App\Models\InventoryTransferLine;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\ProductVariation;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryTransferService;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Services\StockReconciliationService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InventoryIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected Business $business;
    protected Branch $branch1;
    protected Branch $branch2;
    protected Warehouse $warehouse1;
    protected Warehouse $warehouse2;
    protected FiscalYear $fiscalYear;
    protected User $admin;
    protected Unit $unit;
    protected Contact $supplier;
    protected Contact $customer;

    protected PurchaseService $purchaseService;
    protected SaleService $saleService;
    protected InventoryTransferService $transferService;
    protected StockService $stockService;
    protected StockReconciliationService $reconcileService;

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = [
            'purchases.list.view',
            'purchases.create.view',
            'sales.all.view',
            'sales.create.view',
            'serials.accept_return',
            'branches.view_all',
        ];
        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }
        $adminRole = Role::firstOrCreate(['name' => 'مدير النظام', 'guard_name' => 'web']);
        $adminRole->syncPermissions(Permission::all());

        $this->business = Business::factory()->create();
        $this->branch1 = Branch::factory()->create(['business_id' => $this->business->id, 'name' => 'فرع 1']);
        $this->branch2 = Branch::factory()->create(['business_id' => $this->business->id, 'name' => 'فرع 2']);
        $this->warehouse1 = Warehouse::factory()->create(['branch_id' => $this->branch1->id, 'name' => 'مستودع 1']);
        $this->warehouse2 = Warehouse::factory()->create(['branch_id' => $this->branch2->id, 'name' => 'مستودع 2']);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open', 'business_id' => $this->business->id]);
        $this->unit = Unit::firstOrCreate(['name' => 'قطعة', 'symbol' => 'قطعة']);

        $this->admin = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->admin->assignRole($adminRole);
        $this->actingAs($this->admin);

        $this->supplier = Contact::create(['name' => 'مورد التكامل', 'type' => 'supplier']);
        $this->customer = Contact::create(['name' => 'عميل التكامل', 'type' => 'customer']);

        $this->purchaseService  = app(PurchaseService::class);
        $this->saleService      = app(SaleService::class);
        $this->transferService  = app(InventoryTransferService::class);
        $this->stockService     = app(StockService::class);
        $this->reconcileService = app(StockReconciliationService::class);
    }

    private function assertReconcileClean(): void
    {
        $report = $this->reconcileService->reconcile();
        $this->assertTrue($report['is_clean'], 'Stock reconciliation failed: ' . json_encode($report));
        $this->assertFalse($report['has_discrepancies']);
    }

    /**
     * 1 & 2: Purchase receive increases stock & updates avg_cost;
     *        Purchase return decreases stock;
     *        Double receive is blocked;
     *        Received purchase cannot be deleted.
     */
    public function test_purchase_receive_and_return_integration_with_inventory(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'cost_price'    => 100,
            'selling_price' => 150,
            'unit_id'       => $this->unit->id,
        ]);

        $po = $this->purchaseService->create([
            'branch_id'      => $this->branch1->id,
            'warehouse_id'   => $this->warehouse1->id,
            'contact_id'     => $this->supplier->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id' => $product->id,
                    'quantity'   => 10,
                    'unit_cost'  => 120,
                ],
            ],
        ]);

        // Before receive: balance is 0
        $this->assertNull(StockBalance::where('product_id', $product->id)->first());

        // Receive PO
        $po = $this->purchaseService->receive($po);
        $this->assertEquals('received', $po->status);

        $balance = StockBalance::where('product_id', $product->id)
            ->where('warehouse_id', $this->warehouse1->id)
            ->first();
        $this->assertNotNull($balance);
        $this->assertEquals(10.0, (float) $balance->quantity);
        $this->assertEquals(120.0, (float) $balance->avg_cost);
        $this->assertDatabaseHas('stock_movements', [
            'product_id'     => $product->id,
            'warehouse_id'   => $this->warehouse1->id,
            'type'           => 'purchase_in',
            'direction'      => 'in',
            'quantity'       => 10,
            'reference_type' => 'PurchaseOrder',
            'reference_id'   => $po->id,
        ]);
        $this->assertReconcileClean();

        // Duplicate receive must throw InvalidArgumentException
        try {
            $this->purchaseService->receive($po);
            $this->fail('Expected InvalidArgumentException on duplicate receive.');
        } catch (\InvalidArgumentException) {
            // Expected
        }

        // Balance must remain 10 (no duplicate movement)
        $this->assertEquals(10.0, (float) $balance->fresh()->quantity);

        // Deleting a received purchase via HTTP must be blocked (status remains received)
        $this->actingAs($this->admin)
            ->delete("/purchases/{$po->id}")
            ->assertRedirect();
        $this->assertDatabaseHas('purchase_orders', ['id' => $po->id, 'status' => 'received']);

        // Purchase return of 3 units
        $poLine = $po->lines()->first();
        $pr = $this->purchaseService->createReturn([
            'original_purchase_id' => $po->id,
            'branch_id'            => $this->branch1->id,
            'warehouse_id'         => $this->warehouse1->id,
            'contact_id'           => $this->supplier->id,
            'fiscal_year_id'       => $this->fiscalYear->id,
            'date'                 => now()->toDateString(),
            'lines'                => [
                [
                    'original_line_id' => $poLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 3,
                    'unit_cost'        => 120,
                    'tax_amount'       => 0,
                    'total_amount'     => 360,
                ],
            ],
        ]);

        $this->assertEquals(7.0, (float) $balance->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', [
            'product_id'     => $product->id,
            'type'           => 'purchase_return_out',
            'direction'      => 'out',
            'quantity'       => 3,
            'reference_type' => 'PurchaseReturn',
            'reference_id'   => $pr->id,
        ]);
        $this->assertReconcileClean();
    }

    /**
     * 3, 4 & 5: Sale / POS decreases stock (regular, variation, serial);
     *           Sale return restores stock at original cost (ADR-17) and serial to in_stock;
     *           Deleting a posted sale is blocked (422 ADR-46).
     */
    public function test_sale_and_sale_return_integration_with_variations_and_serials(): void
    {
        $regular = Product::factory()->create([
            'tracking_type' => 'none',
            'cost_price'    => 50,
            'selling_price' => 100,
            'unit_id'       => $this->unit->id,
        ]);

        $variableProduct = Product::factory()->create([
            'type'          => 'variable',
            'tracking_type' => 'none',
            'cost_price'    => 80,
            'selling_price' => 140,
            'unit_id'       => $this->unit->id,
        ]);
        $variation = ProductVariation::create([
            'product_id'    => $variableProduct->id,
            'name'          => 'أسود 128GB',
            'sku'           => 'VAR-BLK-128',
            'cost_price'    => 80,
            'selling_price' => 140,
        ]);

        $serialProduct = Product::factory()->create([
            'tracking_type' => 'serial',
            'cost_price'    => 2000,
            'selling_price' => 2500,
            'unit_id'       => $this->unit->id,
        ]);
        $serial = ProductSerial::create([
            'product_id'    => $serialProduct->id,
            'serial_number' => 'SN-INT-SALE-001',
            'warehouse_id'  => $this->warehouse1->id,
            'status'        => 'in_stock',
            'cost_price'    => 2000,
        ]);

        // Seed opening stock
        $this->stockService->recordIn($regular->id, null, $this->warehouse1->id, 10, 50, 'opening_stock', fiscalYearId: $this->fiscalYear->id);
        $this->stockService->recordIn($variableProduct->id, $variation->id, $this->warehouse1->id, 5, 80, 'opening_stock', fiscalYearId: $this->fiscalYear->id);
        $this->stockService->recordIn($serialProduct->id, null, $this->warehouse1->id, 1, 2000, 'opening_stock', serialId: $serial->id, fiscalYearId: $this->fiscalYear->id);
        $this->assertReconcileClean();

        // Create SaleOrder (POS / Sale)
        $sale = $this->saleService->create([
            'branch_id'      => $this->branch1->id,
            'warehouse_id'   => $this->warehouse1->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'is_pos'         => true,
            'lines'          => [
                [
                    'product_id' => $regular->id,
                    'quantity'   => 4,
                    'unit_price' => 100,
                ],
                [
                    'product_id'   => $variableProduct->id,
                    'variation_id' => $variation->id,
                    'quantity'     => 2,
                    'unit_price'   => 140,
                ],
                [
                    'product_id' => $serialProduct->id,
                    'quantity'   => 1,
                    'unit_price' => 2500,
                    'serial_ids' => [$serial->id],
                ],
            ],
        ]);

        $this->assertEquals(6.0, (float) StockBalance::where('product_id', $regular->id)->where('warehouse_id', $this->warehouse1->id)->first()->quantity);
        $this->assertEquals(3.0, (float) StockBalance::where('product_id', $variableProduct->id)->where('variation_id', $variation->id)->where('warehouse_id', $this->warehouse1->id)->first()->quantity);
        $this->assertEquals(0.0, (float) StockBalance::where('product_id', $serialProduct->id)->where('warehouse_id', $this->warehouse1->id)->first()->quantity);
        $this->assertEquals('sold', $serial->fresh()->status);
        $this->assertReconcileClean();

        // Posted sale cannot be deleted (ADR-46: 422)
        $this->actingAs($this->admin)
            ->delete("/sales/{$sale->id}")
            ->assertStatus(422);

        // Increase regular product cost via new purchase before sale return to verify ADR-17
        // (sale return must re-enter at original sale cost 50, NOT new avg_cost!)
        $this->stockService->recordIn($regular->id, null, $this->warehouse1->id, 4, 150, 'purchase_in', fiscalYearId: $this->fiscalYear->id);
        // Now regular balance is 10 units at avg_cost = (6*50 + 4*150)/10 = 90

        $regularLine = $sale->lines()->where('product_id', $regular->id)->first();
        $serialLine  = $sale->lines()->where('product_id', $serialProduct->id)->first();

        // Sale return for 2 regular units + 1 serial unit
        $saleReturn = $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'contact_id'       => $this->customer->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'date'             => now()->toDateString(),
            'accept_into_stock' => true,
            'lines'            => [
                [
                    'original_line_id' => $regularLine->id,
                    'product_id'       => $regular->id,
                    'quantity'         => 2,
                    'unit_price'       => 100,
                    'tax_amount'       => 0,
                    'total_amount'     => 200,
                ],
                [
                    'original_line_id' => $serialLine->id,
                    'product_id'       => $serialProduct->id,
                    'quantity'         => 1,
                    'unit_price'       => 2500,
                    'tax_amount'       => 0,
                    'total_amount'     => 2500,
                    'serial_ids'       => [$serial->id],
                ],
            ],
        ]);

        // Regular returned at original cost 50 (ADR-17)
        $this->assertDatabaseHas('stock_movements', [
            'product_id'     => $regular->id,
            'type'           => 'sale_return_in',
            'direction'      => 'in',
            'quantity'       => 2,
            'unit_cost'      => 50.0000,
            'reference_type' => 'SaleReturn',
            'reference_id'   => $saleReturn->id,
        ]);
        $this->assertEquals(12.0, (float) StockBalance::where('product_id', $regular->id)->where('warehouse_id', $this->warehouse1->id)->first()->quantity);
        $this->assertEquals(1.0, (float) StockBalance::where('product_id', $serialProduct->id)->where('warehouse_id', $this->warehouse1->id)->first()->quantity);
        $this->assertEquals('in_stock', $serial->fresh()->status);
        $this->assertReconcileClean();
    }

    /**
     * 6 & 7: Transfer across warehouses preserves total stock & passes reconcile;
     *        Midway failure in multi-line sale rolls back atomically with no partial deduction.
     */
    public function test_transfer_and_atomic_rollback_on_midway_sale_failure(): void
    {
        $p1 = Product::factory()->create(['tracking_type' => 'none', 'cost_price' => 100, 'selling_price' => 150, 'unit_id' => $this->unit->id]);
        $p2 = Product::factory()->create(['tracking_type' => 'none', 'cost_price' => 200, 'selling_price' => 300, 'unit_id' => $this->unit->id]);

        $this->stockService->recordIn($p1->id, null, $this->warehouse1->id, 10, 100, 'opening_stock', fiscalYearId: $this->fiscalYear->id);
        $this->stockService->recordIn($p2->id, null, $this->warehouse1->id, 2, 200, 'opening_stock', fiscalYearId: $this->fiscalYear->id);

        // Transfer 4 of p1 from warehouse1 -> warehouse2
        $transfer = InventoryTransfer::create([
            'transfer_number'   => 'ITR-INT-001',
            'from_warehouse_id' => $this->warehouse1->id,
            'to_warehouse_id'   => $this->warehouse2->id,
            'date'              => now()->toDateString(),
            'fiscal_year_id'    => $this->fiscalYear->id,
            'status'            => 'draft',
            'created_by'        => $this->admin->id,
        ]);
        InventoryTransferLine::create([
            'inventory_transfer_id' => $transfer->id,
            'product_id'            => $p1->id,
            'quantity'              => 4,
            'unit_id'               => $this->unit->id,
            'unit_cost'             => 0,
        ]);

        $this->transferService->send($transfer);
        $this->transferService->receive($transfer, $this->admin->id);

        $b1 = (float) StockBalance::where('product_id', $p1->id)->where('warehouse_id', $this->warehouse1->id)->first()->quantity;
        $b2 = (float) StockBalance::where('product_id', $p1->id)->where('warehouse_id', $this->warehouse2->id)->first()->quantity;
        $this->assertEquals(6.0, $b1);
        $this->assertEquals(4.0, $b2);
        $this->assertEquals(10.0, $b1 + $b2);
        $this->assertReconcileClean();

        // Midway failure: sale of 3 p1 (enough) + 5 p2 (only 2 available -> InsufficientStockException)
        $movementsBefore = StockMovement::count();
        try {
            $this->saleService->create([
                'branch_id'      => $this->branch1->id,
                'warehouse_id'   => $this->warehouse1->id,
                'contact_id'     => $this->customer->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'date'           => now()->toDateString(),
                'lines'          => [
                    ['product_id' => $p1->id, 'quantity' => 3, 'unit_price' => 150],
                    ['product_id' => $p2->id, 'quantity' => 5, 'unit_price' => 300],
                ],
            ]);
            $this->fail('Expected InsufficientStockException was not thrown.');
        } catch (InsufficientStockException) {
            // Expected rollback
        }

        // p1 in warehouse1 must STILL be 6 (not 3), and no movements added
        $this->assertEquals(6.0, (float) StockBalance::where('product_id', $p1->id)->where('warehouse_id', $this->warehouse1->id)->first()->quantity);
        $this->assertEquals($movementsBefore, StockMovement::count());
        $this->assertReconcileClean();
    }
}
