<?php

namespace Tests\Feature\PhaseD2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\DamagedStock;
use App\Models\DamagedStockLine;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\OpeningStock;
use App\Models\OpeningStockLine;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentLine;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DamagedStockService;
use App\Services\OpeningStockService;
use App\Services\StockAdjustmentService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockJournalTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Warehouse $warehouse;
    protected FiscalYear $fiscalYear;
    protected User $user;
    protected Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch     = Branch::factory()->create();
        $this->warehouse  = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->user       = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->unit       = Unit::factory()->create();

        $this->actingAs($this->user);
    }

    public function test_opening_stock_creates_balanced_journal_entry(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
        ]);

        $opening = OpeningStock::create([
            'branch_id'      => $this->branch->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'status'         => 'draft',
            'created_by'     => $this->user->id,
        ]);

        OpeningStockLine::create([
            'opening_stock_id' => $opening->id,
            'product_id'       => $product->id,
            'warehouse_id'     => $this->warehouse->id,
            'quantity'         => 10,
            'unit_cost'        => 50,
            'total_cost'       => 500,
        ]);

        app(OpeningStockService::class)->post($opening);

        $entry = JournalEntry::where('journalable_type', 'OpeningStock')
            ->where('journalable_id', $opening->id)
            ->where('entry_subtype', 'opening_stock')
            ->with('lines')
            ->firstOrFail();

        $this->assertEquals('posted', $entry->status);
        $this->assertEquals(500.0, round((float) $entry->lines->sum('debit'), 4));
        $this->assertEquals(500.0, round((float) $entry->lines->sum('credit'), 4));
    }

    public function test_stock_adjustment_in_and_out_create_balanced_journal_entry(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
        ]);

        // Seed initial stock for adjustment out
        app(StockService::class)->recordIn(
            productId:     $product->id,
            variationId:   null,
            warehouseId:   $this->warehouse->id,
            quantity:      10,
            unitCost:      40,
            movementType:  'opening_stock',
            referenceType: 'OpeningStock',
            referenceId:   1,
            fiscalYearId:  $this->fiscalYear->id,
            createdBy:     $this->user->id,
        );

        $adj = StockAdjustment::create([
            'adjustment_number' => 'ADJ-001',
            'branch_id'         => $this->branch->id,
            'warehouse_id'      => $this->warehouse->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'date'              => now()->toDateString(),
            'type'              => 'stocktaking',
            'status'            => 'draft',
            'created_by'        => $this->user->id,
        ]);

        StockAdjustmentLine::create([
            'stock_adjustment_id' => $adj->id,
            'product_id'          => $product->id,
            'system_quantity'     => 10,
            'physical_quantity'   => 12,
            'adjusted_quantity'   => 2,
            'direction'           => 'in',
            'unit_cost'           => 40,
        ]);

        StockAdjustmentLine::create([
            'stock_adjustment_id' => $adj->id,
            'product_id'          => $product->id,
            'system_quantity'     => 12,
            'physical_quantity'   => 11,
            'adjusted_quantity'   => 1,
            'direction'           => 'out',
            'unit_cost'           => 40,
        ]);

        app(StockAdjustmentService::class)->post($adj);

        $entry = JournalEntry::where('journalable_type', 'StockAdjustment')
            ->where('journalable_id', $adj->id)
            ->where('entry_subtype', 'stock_adjustment')
            ->with('lines')
            ->firstOrFail();

        $this->assertEquals('posted', $entry->status);
        $this->assertEquals(120.0, round((float) $entry->lines->sum('debit'), 4));
        $this->assertEquals(120.0, round((float) $entry->lines->sum('credit'), 4));
    }

    public function test_damaged_stock_creates_balanced_journal_entry(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
        ]);

        app(StockService::class)->recordIn(
            productId:     $product->id,
            variationId:   null,
            warehouseId:   $this->warehouse->id,
            quantity:      10,
            unitCost:      75,
            movementType:  'opening_stock',
            referenceType: 'OpeningStock',
            referenceId:   1,
            fiscalYearId:  $this->fiscalYear->id,
            createdBy:     $this->user->id,
        );

        $damaged = DamagedStock::create([
            'reference_number' => 'DMG-001',
            'branch_id'        => $this->branch->id,
            'warehouse_id'     => $this->warehouse->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'date'             => now()->toDateString(),
            'status'           => 'draft',
            'created_by'       => $this->user->id,
        ]);

        DamagedStockLine::create([
            'damaged_stock_id' => $damaged->id,
            'product_id'       => $product->id,
            'quantity'         => 2,
            'unit_cost'        => 75,
            'total_cost'       => 150,
        ]);

        app(DamagedStockService::class)->post($damaged);

        $entry = JournalEntry::where('journalable_type', 'DamagedStock')
            ->where('journalable_id', $damaged->id)
            ->where('entry_subtype', 'damaged_stock')
            ->with('lines')
            ->firstOrFail();

        $this->assertEquals('posted', $entry->status);
        $this->assertEquals(150.0, round((float) $entry->lines->sum('debit'), 4));
        $this->assertEquals(150.0, round((float) $entry->lines->sum('credit'), 4));
    }

    public function test_receiving_and_delivery_vouchers_do_not_post_journal_entries_when_disabled(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
        ]);

        $voucher = StockAdjustment::create([
            'adjustment_number' => 'RCV-001',
            'branch_id'         => $this->branch->id,
            'warehouse_id'      => $this->warehouse->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'date'              => now()->toDateString(),
            'type'              => 'receiving_voucher',
            'status'            => 'draft',
            'created_by'        => $this->user->id,
        ]);

        StockAdjustmentLine::create([
            'stock_adjustment_id' => $voucher->id,
            'product_id'          => $product->id,
            'system_quantity'     => 0,
            'physical_quantity'   => 5,
            'adjusted_quantity'   => 5,
            'direction'           => 'in',
            'unit_cost'           => 40,
        ]);

        app(StockAdjustmentService::class)->post($voucher);

        $this->assertEquals(
            0,
            JournalEntry::where('journalable_type', 'StockAdjustment')
                ->where('journalable_id', $voucher->id)
                ->count()
        );
    }

    public function test_inventory_count_gain_and_loss_accounts_are_seeded(): void
    {
        $this->assertDatabaseHas('accounts', ['code' => '4210', 'type' => 'revenue', 'is_header' => false]);
        $this->assertDatabaseHas('accounts', ['code' => '5310', 'type' => 'expense', 'is_header' => false]);
    }
}
