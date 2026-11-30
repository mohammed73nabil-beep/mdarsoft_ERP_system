<?php

namespace Tests\Feature\PhaseD2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnJournalTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Warehouse $warehouse;
    protected FiscalYear $fiscalYear;
    protected User $user;
    protected Unit $unit;
    protected Contact $customer;
    protected Contact $supplier;
    protected SaleService $saleService;
    protected PurchaseService $purchaseService;
    protected StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch     = Branch::factory()->create();
        $this->warehouse  = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->user       = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->unit       = Unit::factory()->create();
        $this->customer   = Contact::factory()->customer()->create();
        $this->supplier   = Contact::factory()->supplier()->create();

        $this->actingAs($this->user);
        $this->saleService     = app(SaleService::class);
        $this->purchaseService = app(PurchaseService::class);
        $this->stockService    = app(StockService::class);
    }

    public function test_sale_return_reverses_revenue_and_cogs_at_original_cost(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
            'cost_price'    => 60,
            'selling_price' => 100,
        ]);

        $this->stockService->recordIn(
            productId:     $product->id,
            variationId:   null,
            warehouseId:   $this->warehouse->id,
            quantity:      10,
            unitCost:      60,
            movementType:  'opening_stock',
            referenceType: 'OpeningStock',
            referenceId:   1,
            fiscalYearId:  $this->fiscalYear->id,
            createdBy:     $this->user->id,
        );

        $sale = $this->saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 4,
                    'unit_id'      => $this->unit->id,
                    'unit_price'   => 100,
                    'tax_amount'   => 60,
                    'total_amount' => 460,
                ],
            ],
        ]);

        $saleLine = $sale->lines->first();

        $return = $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'contact_id'       => $this->customer->id,
            'branch_id'        => $this->branch->id,
            'warehouse_id'     => $this->warehouse->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'date'             => now()->toDateString(),
            'lines'            => [
                [
                    'original_line_id' => $saleLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 2,
                    'unit_id'          => $this->unit->id,
                    'unit_price'       => 100,
                    'tax_amount'       => 30,
                    'total_amount'     => 230,
                ],
            ],
        ]);

        $entries = JournalEntry::where('journalable_type', 'SaleReturn')
            ->where('journalable_id', $return->id)
            ->with('lines')
            ->get()
            ->keyBy('entry_subtype');

        $this->assertCount(2, $entries);
        $this->assertTrue($entries->has('sale_return_revenue'));
        $this->assertTrue($entries->has('sale_return_cogs'));

        $revEntry = $entries['sale_return_revenue'];
        $this->assertEquals(230.0, round((float) $revEntry->lines->sum('debit'), 4));
        $this->assertEquals(230.0, round((float) $revEntry->lines->sum('credit'), 4));

        // 2 units * original cost 60 = 120
        $cogsEntry = $entries['sale_return_cogs'];
        $this->assertEquals(120.0, round((float) $cogsEntry->lines->sum('debit'), 4));
        $this->assertEquals(120.0, round((float) $cogsEntry->lines->sum('credit'), 4));
    }

    public function test_purchase_return_creates_balanced_journal_entry(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
        ]);

        $po = $this->purchaseService->create([
            'contact_id'     => $this->supplier->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 10,
                    'unit_id'      => $this->unit->id,
                    'unit_cost'    => 100,
                    'tax_amount'   => 150,
                    'total_amount' => 1150,
                ],
            ],
        ]);
        $this->purchaseService->receive($po);
        $poLine = $po->lines->first();

        $return = $this->purchaseService->createReturn([
            'original_purchase_id' => $po->id,
            'contact_id'           => $this->supplier->id,
            'branch_id'            => $this->branch->id,
            'warehouse_id'         => $this->warehouse->id,
            'fiscal_year_id'       => $this->fiscalYear->id,
            'date'                 => now()->toDateString(),
            'lines'                => [
                [
                    'original_line_id' => $poLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 3,
                    'unit_cost'        => 100,
                    'tax_amount'       => 45,
                    'total_amount'     => 345,
                ],
            ],
        ]);

        $entry = JournalEntry::where('journalable_type', 'PurchaseReturn')
            ->where('journalable_id', $return->id)
            ->where('entry_subtype', 'purchase_return')
            ->with('lines')
            ->firstOrFail();

        $this->assertEquals('posted', $entry->status);
        $this->assertEquals(345.0, round((float) $entry->lines->sum('debit'), 4));
        $this->assertEquals(345.0, round((float) $entry->lines->sum('credit'), 4));
    }
}
