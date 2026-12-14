<?php

namespace Tests\Feature\PhaseC2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\SaleService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class SaleReturnTaxAuditFixTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private Warehouse $warehouse;
    private FiscalYear $fiscalYear;
    private User $user;
    private Unit $unit;
    private Contact $customer;
    private Tax $vat15;
    private SaleService $saleService;
    private StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch = Branch::factory()->create();
        $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->user = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->unit = Unit::factory()->create();
        $this->customer = Contact::factory()->customer()->create();
        $this->vat15 = Tax::create([
            'name'                => 'ضريبة القيمة المضافة 15%',
            'rate'                => 15.00,
            'type'                => 'percentage',
            'tax_type'            => 'vat_output',
            'zatca_category_code' => 'S',
            'is_active'           => true,
        ]);

        $this->actingAs($this->user);
        $this->saleService = app(SaleService::class);
        $this->stockService = app(StockService::class);
    }

    private function createProductWithStock(float $costPrice, float $sellingPrice, ?int $taxId, int $qty = 20): Product
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
            'tax_id'        => $taxId,
            'tax_type'      => 'exclusive',
            'cost_price'    => $costPrice,
            'selling_price' => $sellingPrice,
        ]);

        $this->stockService->recordIn(
            productId:     $product->id,
            variationId:   null,
            warehouseId:   $this->warehouse->id,
            quantity:      $qty,
            unitCost:      $costPrice,
            movementType:  'opening_stock',
            referenceType: 'OpeningStock',
            referenceId:   1,
            fiscalYearId:  $this->fiscalYear->id,
            createdBy:     $this->user->id,
        );

        return $product;
    }

    public function test_partial_return_of_15_percent_vat_invoice_computes_tax_and_matches_journal_entry(): void
    {
        $product = $this->createProductWithStock(60, 100, $this->vat15->id);

        // Sold 4 @ 100 + 15% VAT => net 400, tax 60, total 460
        $sale = $this->saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                ['product_id' => $product->id, 'quantity' => 4, 'unit_price' => 100],
            ],
        ]);
        $origLine = $sale->lines->first();

        // Client sends tax_amount = 0 and wrong total_amount = 200 (like AUDIT-008)
        $return = $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'date'             => now()->toDateString(),
            'refund_method'    => 'credit',
            'lines'            => [
                [
                    'original_line_id' => $origLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 2,
                    'unit_price'       => 100,
                    'tax_amount'       => 0,
                    'total_amount'     => 200,
                ],
            ],
        ]);

        $this->assertEquals(30.00, (float) $return->tax_amount);
        $this->assertEquals(230.00, (float) $return->total_amount);

        $retLine = $return->lines->first();
        $this->assertEquals(30.00, (float) $retLine->tax_amount);
        $this->assertEquals(230.00, (float) $retLine->total_amount);

        // Verify accounting journal entry matches server-computed totals and balances
        $revEntry = JournalEntry::where('journalable_type', 'SaleReturn')
            ->where('journalable_id', $return->id)
            ->where('entry_subtype', 'sale_return_revenue')
            ->with('lines')
            ->firstOrFail();

        $totalDebit = round((float) $revEntry->lines->sum('debit'), 2);
        $totalCredit = round((float) $revEntry->lines->sum('credit'), 2);
        $this->assertSame($totalDebit, $totalCredit);
        $this->assertEquals(230.00, $totalCredit);
    }

    public function test_full_return_of_taxed_invoice_reconciles_exact_original_totals(): void
    {
        $product = $this->createProductWithStock(50, 100, $this->vat15->id);

        $sale = $this->saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                ['product_id' => $product->id, 'quantity' => 3, 'unit_price' => 100],
            ],
        ]);
        $origLine = $sale->lines->first();

        $return = $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'date'             => now()->toDateString(),
            'lines'            => [
                [
                    'original_line_id' => $origLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 3,
                    'unit_price'       => 1, // tampered
                    'tax_amount'       => 0,
                    'total_amount'     => 3,
                ],
            ],
        ]);

        $this->assertEquals((float) $sale->tax_amount, (float) $return->tax_amount);
        $this->assertEquals((float) $sale->total_amount, (float) $return->total_amount);
    }

    public function test_return_of_non_taxed_invoice_keeps_zero_tax(): void
    {
        $product = $this->createProductWithStock(40, 200, null);

        $sale = $this->saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 200],
            ],
        ]);
        $origLine = $sale->lines->first();

        $return = $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'date'             => now()->toDateString(),
            'lines'            => [
                [
                    'original_line_id' => $origLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 1,
                    'unit_price'       => 200,
                    'tax_amount'       => 999, // tampered non-zero tax
                    'total_amount'     => 1199,
                ],
            ],
        ]);

        $this->assertEquals(0.00, (float) $return->tax_amount);
        $this->assertEquals(200.00, (float) $return->total_amount);
    }

    public function test_return_respects_original_line_discount_and_previous_partial_returns(): void
    {
        $product = $this->createProductWithStock(50, 100, $this->vat15->id);

        // Sold 2 @ 100 with fixed line discount 20 => net 180, tax 27, total 207
        $sale = $this->saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id'     => $product->id,
                    'quantity'       => 2,
                    'unit_price'     => 100,
                    'discount_type'  => 'fixed',
                    'discount_value' => 20,
                ],
            ],
        ]);
        $origLine = $sale->lines->first();

        // First partial return: 1 unit => net 90, tax 13.50, total 103.50
        $firstReturn = $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'date'             => now()->toDateString(),
            'lines'            => [
                [
                    'original_line_id' => $origLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 1,
                    'unit_price'       => 100,
                    'tax_amount'       => 0,
                    'total_amount'     => 100,
                ],
            ],
        ]);
        $this->assertEquals(13.50, (float) $firstReturn->tax_amount);
        $this->assertEquals(103.50, (float) $firstReturn->total_amount);

        // Second partial return (remaining 1 unit) => exact remainder: tax 13.50, total 103.50
        $secondReturn = $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'date'             => now()->toDateString(),
            'lines'            => [
                [
                    'original_line_id' => $origLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 1,
                    'unit_price'       => 100,
                    'tax_amount'       => 0,
                    'total_amount'     => 100,
                ],
            ],
        ]);
        $this->assertEquals(13.50, (float) $secondReturn->tax_amount);
        $this->assertEquals(103.50, (float) $secondReturn->total_amount);

        // Third attempt (0 remaining) MUST fail
        $this->expectException(InvalidArgumentException::class);
        $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'date'             => now()->toDateString(),
            'lines'            => [
                [
                    'original_line_id' => $origLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 1,
                    'unit_price'       => 100,
                    'total_amount'     => 100,
                ],
            ],
        ]);
    }

    public function test_invoice_with_header_discount_only_returns_exact_net_and_tax_and_matches_journal(): void
    {
        $product = $this->createProductWithStock(50, 100, $this->vat15->id);

        // Sold 2 @ 100 = 200 subtotal; header discount 20 => taxable net 180, tax 27, total 207
        $sale = $this->saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'discount_type'  => 'fixed',
            'discount_value' => 20,
            'lines'          => [
                ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 100],
            ],
        ]);
        $origLine = $sale->lines->first();

        $return = $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'date'             => now()->toDateString(),
            'lines'            => [
                [
                    'original_line_id' => $origLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 2,
                    'unit_price'       => 100,
                    'tax_amount'       => 0,
                    'total_amount'     => 200,
                ],
            ],
        ]);

        $this->assertEquals(27.00, (float) $return->tax_amount);
        $this->assertEquals(207.00, (float) $return->total_amount);

        $revEntry = JournalEntry::where('journalable_type', 'SaleReturn')
            ->where('journalable_id', $return->id)
            ->where('entry_subtype', 'sale_return_revenue')
            ->with('lines')
            ->firstOrFail();

        $this->assertEquals(207.00, round((float) $revEntry->lines->sum('debit'), 2));
        $this->assertEquals(207.00, round((float) $revEntry->lines->sum('credit'), 2));
    }

    public function test_invoice_with_both_line_discount_and_header_discount_has_no_double_discount(): void
    {
        $product = $this->createProductWithStock(50, 100, $this->vat15->id);

        // Sold 2 @ 100, line discount 20 => line subtotal 180; header discount 30 => net 150, tax 22.50, total 172.50
        $sale = $this->saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'discount_type'  => 'fixed',
            'discount_value' => 30,
            'lines'          => [
                [
                    'product_id'     => $product->id,
                    'quantity'       => 2,
                    'unit_price'     => 100,
                    'discount_type'  => 'fixed',
                    'discount_value' => 20,
                ],
            ],
        ]);
        $origLine = $sale->lines->first();
        $this->assertEquals(180.00, (float) $sale->subtotal);
        $this->assertEquals(30.00, (float) $sale->discount_amount);
        $this->assertEquals(22.50, (float) $sale->tax_amount);
        $this->assertEquals(172.50, (float) $sale->total_amount);

        $return = $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'date'             => now()->toDateString(),
            'lines'            => [
                [
                    'original_line_id' => $origLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 2,
                    'unit_price'       => 100,
                    'tax_amount'       => 0,
                    'total_amount'     => 200,
                ],
            ],
        ]);

        $this->assertEquals(22.50, (float) $return->tax_amount);
        $this->assertEquals(172.50, (float) $return->total_amount);
    }

    public function test_sequential_partial_returns_and_final_remainder_with_header_discount_settle_exact_totals(): void
    {
        $product = $this->createProductWithStock(50, 100, $this->vat15->id);

        // Sold 3 @ 100 = 300; header discount 20 => net 280, tax 42.00, total 322.00
        $sale = $this->saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'discount_type'  => 'fixed',
            'discount_value' => 20,
            'lines'          => [
                ['product_id' => $product->id, 'quantity' => 3, 'unit_price' => 100],
            ],
        ]);
        $origLine = $sale->lines->first();

        // Return 1 of 3: net = round(280/3, 2) = 93.33, tax = round(42/3, 2) = 14.00 => total = 107.33
        $r1 = $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'date'             => now()->toDateString(),
            'lines'            => [
                ['original_line_id' => $origLine->id, 'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 100, 'total_amount' => 100],
            ],
        ]);
        $this->assertEquals(14.00, (float) $r1->tax_amount);
        $this->assertEquals(107.33, (float) $r1->total_amount);

        // Return 1 of 3: net = 93.33, tax = 14.00 => total = 107.33
        $r2 = $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'date'             => now()->toDateString(),
            'lines'            => [
                ['original_line_id' => $origLine->id, 'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 100, 'total_amount' => 100],
            ],
        ]);
        $this->assertEquals(14.00, (float) $r2->tax_amount);
        $this->assertEquals(107.33, (float) $r2->total_amount);

        // Final remaining 1 of 3 settles exact remainder: net = 280 - 186.66 = 93.34, tax = 14.00 => total = 107.34
        $r3 = $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'date'             => now()->toDateString(),
            'lines'            => [
                ['original_line_id' => $origLine->id, 'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 100, 'total_amount' => 100],
            ],
        ]);
        $this->assertEquals(14.00, (float) $r3->tax_amount);
        $this->assertEquals(107.34, (float) $r3->total_amount);

        // Sum of all 3 returns equals exact original invoice totals (zero rounding drift!)
        $sumTax = round((float) $r1->tax_amount + (float) $r2->tax_amount + (float) $r3->tax_amount, 2);
        $sumTotal = round((float) $r1->total_amount + (float) $r2->total_amount + (float) $r3->total_amount, 2);
        $this->assertEquals((float) $sale->tax_amount, $sumTax);
        $this->assertEquals((float) $sale->total_amount, $sumTotal);
    }
}
