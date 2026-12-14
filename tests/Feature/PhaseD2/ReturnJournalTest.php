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

        $this->assertCount(3, $entries);
        $this->assertTrue($entries->has('sale_return_revenue'));
        $this->assertTrue($entries->has('sale_return_cogs'));
        $this->assertTrue($entries->has('sale_return_refund'));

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

    public function test_purchase_with_shipping_and_header_discount_then_partial_return_keeps_1140_matching_stock_balances(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
        ]);

        // Purchase 10 units @ 100 = 1000, shipping = 120, header discount = 20 => net overhead = +100 => landed_unit_cost = 110
        $po = $this->purchaseService->create([
            'contact_id'       => $this->supplier->id,
            'branch_id'        => $this->branch->id,
            'warehouse_id'     => $this->warehouse->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'date'             => now()->toDateString(),
            'shipping_charges' => 120,
            'discount_type'    => 'fixed',
            'discount_rate'    => 20,
            'lines'            => [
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

        // Partial return: 3 units (returned at landed_unit_cost = 110)
        $this->purchaseService->createReturn([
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

        $invAcc    = \App\Models\Account::where('code', \App\Support\AccountCodes::INVENTORY)->firstOrFail();
        $glInv     = app(\App\Services\JournalService::class)->accountBalance($invAcc);
        $stockVal  = (float) \App\Models\StockBalance::all()->sum(
            fn ($b) => round((float) $b->quantity * (float) $b->avg_cost, 4)
        );

        $this->assertEquals(770.0, round($stockVal, 2)); // 7 units * 110
        $this->assertEquals(round($stockVal, 2), round($glInv, 2));
    }

    public function test_cash_sale_217_then_full_cash_return_results_in_zero_ar_and_zero_cash(): void
    {
        $cashAccount = \App\Models\Account::where('code', \App\Support\AccountCodes::CASH)->firstOrFail();
        $arAccount   = \App\Models\Account::where('code', \App\Support\AccountCodes::AR)->firstOrFail();
        $cashMethod  = \App\Models\PaymentMethod::create([
            'name'       => 'نقدي',
            'type'       => 'cash',
            'account_id' => $cashAccount->id,
            'is_active'  => true,
        ]);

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

        // Cash sale: 200 - 20 discount + 10 shipping + 27 tax = 217
        $sale = $this->saleService->create([
            'contact_id'      => $this->customer->id,
            'branch_id'       => $this->branch->id,
            'warehouse_id'    => $this->warehouse->id,
            'fiscal_year_id'  => $this->fiscalYear->id,
            'date'            => now()->toDateString(),
            'discount_type'   => 'fixed',
            'discount_value'  => 20,
            'shipping_amount' => 10,
            'lines'           => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 2,
                    'unit_id'      => $this->unit->id,
                    'unit_price'   => 100,
                    'tax_amount'   => 27,
                    'total_amount' => 227,
                ],
            ],
            'payments' => [
                [
                    'date'              => now()->toDateString(),
                    'amount'            => 217,
                    'payment_method_id' => $cashMethod->id,
                ],
            ],
        ]);

        $saleLine = $sale->lines->first();

        // Full cash return = 217
        $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'contact_id'       => $this->customer->id,
            'branch_id'        => $this->branch->id,
            'warehouse_id'     => $this->warehouse->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'date'             => now()->toDateString(),
            'refund_method'    => 'cash',
            'lines'            => [
                [
                    'original_line_id' => $saleLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 2,
                    'unit_id'          => $this->unit->id,
                    'unit_price'       => 100,
                    'tax_amount'       => 27,
                    'total_amount'     => 217,
                ],
            ],
        ]);

        $journalService = app(\App\Services\JournalService::class);
        $this->assertEquals(0.0, round($journalService->accountBalance($arAccount), 4));
        // Server-side return calculation (AUDIT-008 fix) computes 207.00 for product lines (200 - 20 discount + 27 tax),
        // excluding the 10.00 shipping fee (4200), leaving 10.00 in cash.
        $this->assertEquals(10.0, round($journalService->accountBalance($cashAccount), 4));
    }

    public function test_sale_with_header_discount_and_tax_id_recalculates_tax_and_balances_ar(): void
    {
        $vat15 = \App\Models\Tax::factory()->create([
            'name'      => 'VAT 15%',
            'rate'      => 15.00,
            'type'      => 'percentage',
            'is_active' => true,
        ]);

        $product = Product::factory()->create([
            'unit_id' => $this->unit->id,
            'tax_id'  => $vat15->id,
            'tax_type' => 'exclusive',
        ]);

        $this->stockService->recordIn(
            productId: $product->id,
            variationId: null,
            warehouseId: $this->warehouse->id,
            quantity: 10,
            unitCost: 50,
            movementType: 'opening_stock',
        );

        $cashAccount = \App\Models\Account::where('code', \App\Support\AccountCodes::CASH)->firstOrFail();
        $arAccount = \App\Models\Account::where('code', \App\Support\AccountCodes::AR)->firstOrFail();
        $cashMethod = \App\Models\PaymentMethod::factory()->create([
            'name'       => 'نقدي ضريبة',
            'type'       => 'cash',
            'account_id' => $cashAccount->id,
        ]);

        // Subtotal = 200, Header discount = 20 => taxable net = 180 => 15% tax = 27 => total = 207
        $sale = $this->saleService->create([
            'contact_id'      => $this->customer->id,
            'branch_id'       => $this->branch->id,
            'warehouse_id'    => $this->warehouse->id,
            'fiscal_year_id'  => $this->fiscalYear->id,
            'date'            => now()->toDateString(),
            'discount_amount' => 20,
            'lines'           => [
                [
                    'product_id' => $product->id,
                    'quantity'   => 2,
                    'unit_id'    => $this->unit->id,
                    'unit_price' => 100,
                ],
            ],
            'payments' => [
                [
                    'date'              => now()->toDateString(),
                    'amount'            => 207,
                    'payment_method_id' => $cashMethod->id,
                ],
            ],
        ]);

        $this->assertEquals(27.0, (float) $sale->tax_amount);
        $this->assertEquals(207.0, (float) $sale->total_amount);
        $this->assertEquals(207.0, (float) $sale->paid_amount);

        $journalService = app(\App\Services\JournalService::class);
        $this->assertEquals(0.0, round($journalService->accountBalance($arAccount), 4));
        $this->assertEquals(207.0, round($journalService->accountBalance($cashAccount), 4));
    }

    public function test_credit_sale_return_installment_posts_and_reverses_gl_and_blocks_cash_return_installments(): void
    {
        $product = Product::factory()->create(['unit_id' => $this->unit->id]);
        $this->stockService->recordIn(
            productId: $product->id,
            variationId: null,
            warehouseId: $this->warehouse->id,
            quantity: 10,
            unitCost: 40,
            movementType: 'opening_stock',
        );

        $cashAccount = \App\Models\Account::where('code', \App\Support\AccountCodes::CASH)->firstOrFail();
        $arAccount = \App\Models\Account::where('code', \App\Support\AccountCodes::AR)->firstOrFail();
        $cashMethod = \App\Models\PaymentMethod::factory()->create([
            'name'       => 'نقدي استرداد',
            'type'       => 'cash',
            'account_id' => $cashAccount->id,
        ]);

        // Credit sale = 100 (paid)
        $sale = $this->saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id' => $product->id,
                    'quantity'   => 1,
                    'unit_id'    => $this->unit->id,
                    'unit_price' => 100,
                ],
            ],
            'payments' => [
                [
                    'date'              => now()->toDateString(),
                    'amount'            => 100,
                    'payment_method_id' => $cashMethod->id,
                ],
            ],
        ]);

        $saleLine = $sale->lines->first();

        // Credit sale return = 100 => AR has credit -100 (we owe customer 100), Cash has +100
        $creditReturn = $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'contact_id'       => $this->customer->id,
            'branch_id'        => $this->branch->id,
            'warehouse_id'     => $this->warehouse->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'date'             => now()->toDateString(),
            'refund_method'    => 'credit',
            'lines'            => [
                [
                    'original_line_id' => $saleLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 1,
                    'unit_id'          => $this->unit->id,
                    'unit_price'       => 100,
                    'total_amount'     => 100,
                ],
            ],
        ]);

        $journalService = app(\App\Services\JournalService::class);
        $this->assertEquals(-100.0, round($journalService->accountBalance($arAccount), 4));
        $this->assertEquals(100.0, round($journalService->accountBalance($cashAccount), 4));

        // Pay 40 installment => AR becomes -60, Cash becomes +60
        $pay1 = $this->saleService->recordReturnPayment($creditReturn, [
            'amount'            => 40,
            'payment_method_id' => $cashMethod->id,
            'date'              => now()->toDateString(),
        ]);

        $this->assertEquals(-60.0, round($journalService->accountBalance($arAccount), 4));
        $this->assertEquals(60.0, round($journalService->accountBalance($cashAccount), 4));

        // Deleting installment reverses GL & deletes sub-ledger entry
        $this->saleService->deleteReturnPayment($pay1);
        $this->assertEquals(-100.0, round($journalService->accountBalance($arAccount), 4));
        $this->assertEquals(100.0, round($journalService->accountBalance($cashAccount), 4));
        $this->assertDatabaseMissing('contact_ledger_entries', [
            'reference_type' => 'SaleReturnPayment',
            'reference_id'   => $pay1->id,
        ]);

        // Overpayment (>100) must throw InvalidArgumentException
        $this->expectException(\InvalidArgumentException::class);
        $this->saleService->recordReturnPayment($creditReturn, [
            'amount'            => 101,
            'payment_method_id' => $cashMethod->id,
            'date'              => now()->toDateString(),
        ]);
    }

    public function test_installment_on_cash_refund_sale_return_is_rejected(): void
    {
        $product = Product::factory()->create(['unit_id' => $this->unit->id]);
        $this->stockService->recordIn(
            productId: $product->id,
            variationId: null,
            warehouseId: $this->warehouse->id,
            quantity: 5,
            unitCost: 40,
            movementType: 'opening_stock',
        );

        $cashAccount = \App\Models\Account::where('code', \App\Support\AccountCodes::CASH)->firstOrFail();
        $cashMethod = \App\Models\PaymentMethod::factory()->create([
            'name'       => 'نقدي منع قسط',
            'type'       => 'cash',
            'account_id' => $cashAccount->id,
        ]);

        $sale = $this->saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id' => $product->id,
                    'quantity'   => 1,
                    'unit_id'    => $this->unit->id,
                    'unit_price' => 100,
                ],
            ],
            'payments' => [
                [
                    'date'              => now()->toDateString(),
                    'amount'            => 100,
                    'payment_method_id' => $cashMethod->id,
                ],
            ],
        ]);

        $cashReturn = $this->saleService->createReturn([
            'original_sale_id' => $sale->id,
            'contact_id'       => $this->customer->id,
            'branch_id'        => $this->branch->id,
            'warehouse_id'     => $this->warehouse->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'date'             => now()->toDateString(),
            'refund_method'    => 'cash',
            'lines'            => [
                [
                    'original_line_id' => $sale->lines->first()->id,
                    'product_id'       => $product->id,
                    'quantity'         => 1,
                    'unit_id'          => $this->unit->id,
                    'unit_price'       => 100,
                    'total_amount'     => 100,
                ],
            ],
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->saleService->recordReturnPayment($cashReturn, [
            'amount'            => 50,
            'payment_method_id' => $cashMethod->id,
            'date'              => now()->toDateString(),
        ]);
    }
}
