<?php

namespace Tests\Feature\PhaseD2;

use App\Exceptions\MissingAccountException;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\SaleOrder;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AccountingService;
use App\Services\SaleService;
use App\Services\StockService;
use App\Support\AccountCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleInvoiceJournalTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Warehouse $warehouse;
    protected FiscalYear $fiscalYear;
    protected User $user;
    protected Unit $unit;
    protected Contact $customer;
    protected SaleService $saleService;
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

        $this->actingAs($this->user);
        $this->saleService  = app(SaleService::class);
        $this->stockService = app(StockService::class);
    }

    public function test_sale_creates_balanced_revenue_and_cogs_journal_entries(): void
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

        $order = $this->saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 2,
                    'unit_id'      => $this->unit->id,
                    'unit_price'   => 100,
                    'tax_amount'   => 30,
                    'total_amount' => 230,
                ],
            ],
        ]);

        $entries = JournalEntry::where('journalable_type', 'SaleOrder')
            ->where('journalable_id', $order->id)
            ->with('lines')
            ->get()
            ->keyBy('entry_subtype');

        $this->assertCount(2, $entries);
        $this->assertTrue($entries->has('sale_revenue'));
        $this->assertTrue($entries->has('sale_cogs'));

        $revEntry = $entries['sale_revenue'];
        $this->assertEquals('posted', $revEntry->status);
        $this->assertEquals($this->branch->id, $revEntry->branch_id);
        $this->assertEquals($this->fiscalYear->id, $revEntry->fiscal_year_id);
        $this->assertEquals(
            round((float) $revEntry->lines->sum('debit'), 4),
            round((float) $revEntry->lines->sum('credit'), 4)
        );
        $this->assertEquals(230.0, round((float) $revEntry->lines->sum('debit'), 4));

        $cogsEntry = $entries['sale_cogs'];
        $this->assertEquals('posted', $cogsEntry->status);
        $this->assertEquals(120.0, round((float) $cogsEntry->lines->sum('debit'), 4));
        $this->assertEquals(120.0, round((float) $cogsEntry->lines->sum('credit'), 4));
    }

    public function test_sale_journal_uses_product_income_and_cogs_accounts_when_set(): void
    {
        $customIncome = Account::create([
            'code' => '4199', 'name' => 'إيراد خاص', 'name_ar' => 'إيراد خاص',
            'type' => 'revenue', 'nature' => 'credit', 'level' => 2,
            'is_parent' => false, 'is_header' => false, 'is_system' => false, 'is_active' => true,
        ]);
        $customCogs = Account::create([
            'code' => '5199', 'name' => 'تكلفة خاصة', 'name_ar' => 'تكلفة خاصة',
            'type' => 'expense', 'nature' => 'debit', 'level' => 2,
            'is_parent' => false, 'is_header' => false, 'is_system' => false, 'is_active' => true,
        ]);

        $product = Product::factory()->create([
            'tracking_type'     => 'none',
            'unit_id'           => $this->unit->id,
            'cost_price'        => 50,
            'selling_price'     => 100,
            'income_account_id' => $customIncome->id,
            'cogs_account_id'   => $customCogs->id,
        ]);

        $this->stockService->recordIn(
            productId:     $product->id,
            variationId:   null,
            warehouseId:   $this->warehouse->id,
            quantity:      5,
            unitCost:      50,
            movementType:  'opening_stock',
            referenceType: 'OpeningStock',
            referenceId:   1,
            fiscalYearId:  $this->fiscalYear->id,
            createdBy:     $this->user->id,
        );

        $order = $this->saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 1,
                    'unit_id'      => $this->unit->id,
                    'unit_price'   => 100,
                    'tax_amount'   => 0,
                    'total_amount' => 100,
                ],
            ],
        ]);

        $revEntry = JournalEntry::where('journalable_type', 'SaleOrder')
            ->where('journalable_id', $order->id)
            ->where('entry_subtype', 'sale_revenue')
            ->firstOrFail();

        $cogsEntry = JournalEntry::where('journalable_type', 'SaleOrder')
            ->where('journalable_id', $order->id)
            ->where('entry_subtype', 'sale_cogs')
            ->firstOrFail();

        $this->assertTrue($revEntry->lines->contains('account_id', $customIncome->id));
        $this->assertTrue($cogsEntry->lines->contains('account_id', $customCogs->id));
    }

    public function test_sale_journal_idempotent_on_duplicate_call(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
            'cost_price'    => 40,
            'selling_price' => 80,
        ]);

        $this->stockService->recordIn(
            productId:     $product->id,
            variationId:   null,
            warehouseId:   $this->warehouse->id,
            quantity:      5,
            unitCost:      40,
            movementType:  'opening_stock',
            referenceType: 'OpeningStock',
            referenceId:   1,
            fiscalYearId:  $this->fiscalYear->id,
            createdBy:     $this->user->id,
        );

        $order = $this->saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 1,
                    'unit_id'      => $this->unit->id,
                    'unit_price'   => 80,
                    'tax_amount'   => 0,
                    'total_amount' => 80,
                ],
            ],
        ]);

        // Call AccountingService::postSaleInvoice a second time
        app(AccountingService::class)->postSaleInvoice($order);

        $count = JournalEntry::where('journalable_type', 'SaleOrder')
            ->where('journalable_id', $order->id)
            ->count();

        $this->assertEquals(2, $count);
    }

    public function test_sale_missing_income_account_throws_and_rolls_back(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
            'cost_price'    => 40,
            'selling_price' => 80,
        ]);

        $this->stockService->recordIn(
            productId:     $product->id,
            variationId:   null,
            warehouseId:   $this->warehouse->id,
            quantity:      5,
            unitCost:      40,
            movementType:  'opening_stock',
            referenceType: 'OpeningStock',
            referenceId:   1,
            fiscalYearId:  $this->fiscalYear->id,
            createdBy:     $this->user->id,
        );

        // Delete the system sales revenue account
        Account::where('code', AccountCodes::SALES_REVENUE)->delete();

        $beforeOrders = SaleOrder::count();

        try {
            $this->saleService->create([
                'contact_id'     => $this->customer->id,
                'branch_id'      => $this->branch->id,
                'warehouse_id'   => $this->warehouse->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'date'           => now()->toDateString(),
                'lines'          => [
                    [
                        'product_id'   => $product->id,
                        'quantity'     => 1,
                        'unit_id'      => $this->unit->id,
                        'unit_price'   => 80,
                        'tax_amount'   => 0,
                        'total_amount' => 80,
                    ],
                ],
            ]);
            $this->fail('Expected MissingAccountException was not thrown.');
        } catch (MissingAccountException $e) {
            $this->assertStringContainsString('4100', $e->getMessage());
        }

        // SaleOrder must be rolled back atomically
        $this->assertEquals($beforeOrders, SaleOrder::count());
    }
}
