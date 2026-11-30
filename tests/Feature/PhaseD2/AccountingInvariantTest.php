<?php

namespace Tests\Feature\PhaseD2;

use App\Models\Account;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\OpeningStock;
use App\Models\OpeningStockLine;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\JournalService;
use App\Services\OpeningStockService;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Support\AccountCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingInvariantTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_account_balance_matches_stock_balance_value_and_trial_balance_is_balanced(): void
    {
        Business::factory()->create();
        $branch        = Branch::factory()->create();
        $warehouse     = Warehouse::factory()->create(['branch_id' => $branch->id]);
        $fiscalYear    = FiscalYear::factory()->create(['status' => 'open']);
        $user          = User::factory()->create(['branch_id' => $branch->id]);
        $unit          = Unit::factory()->create();
        $customer      = Contact::factory()->customer()->create();
        $supplier      = Contact::factory()->supplier()->create();
        $paymentMethod = PaymentMethod::factory()->create();

        $this->actingAs($user);

        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $unit->id,
            'cost_price'    => 100,
            'selling_price' => 150,
        ]);

        // 1. Opening Stock: 10 units @ 100 = 1,000
        $opening = OpeningStock::create([
            'branch_id'      => $branch->id,
            'fiscal_year_id' => $fiscalYear->id,
            'date'           => now()->toDateString(),
            'status'         => 'draft',
            'created_by'     => $user->id,
        ]);
        OpeningStockLine::create([
            'opening_stock_id' => $opening->id,
            'product_id'       => $product->id,
            'warehouse_id'     => $warehouse->id,
            'quantity'         => 10,
            'unit_cost'        => 100,
            'total_cost'       => 1000,
        ]);
        app(OpeningStockService::class)->post($opening);

        // 2. Purchase: 10 units @ 120 = 1,200 (avg_cost becomes 110)
        $purchaseService = app(PurchaseService::class);
        $po = $purchaseService->create([
            'contact_id'     => $supplier->id,
            'branch_id'      => $branch->id,
            'warehouse_id'   => $warehouse->id,
            'fiscal_year_id' => $fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 10,
                    'unit_id'      => $unit->id,
                    'unit_cost'    => 120,
                    'tax_amount'   => 180,
                    'total_amount' => 1380,
                ],
            ],
        ]);
        $purchaseService->receive($po);
        $purchaseService->recordPayment($po, [
            'date'              => now()->toDateString(),
            'amount'            => 1380,
            'payment_method_id' => $paymentMethod->id,
        ]);

        // 3. Sale: 5 units @ 150 (COGS = 5 * 110 = 550)
        $saleService = app(SaleService::class);
        $sale = $saleService->create([
            'contact_id'     => $customer->id,
            'branch_id'      => $branch->id,
            'warehouse_id'   => $warehouse->id,
            'fiscal_year_id' => $fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 5,
                    'unit_id'      => $unit->id,
                    'unit_price'   => 150,
                    'tax_amount'   => 112.5,
                    'total_amount' => 862.5,
                ],
            ],
        ]);

        // 4. Sale Return: 2 units (COGS reversal = 2 * 110 = 220)
        $saleLine = $sale->lines->first();
        $saleService->createReturn([
            'original_sale_id' => $sale->id,
            'contact_id'       => $customer->id,
            'branch_id'        => $branch->id,
            'warehouse_id'     => $warehouse->id,
            'fiscal_year_id'   => $fiscalYear->id,
            'date'             => now()->toDateString(),
            'lines'            => [
                [
                    'original_line_id' => $saleLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 2,
                    'unit_id'          => $unit->id,
                    'unit_price'       => 150,
                    'tax_amount'       => 45,
                    'total_amount'     => 345,
                ],
            ],
        ]);

        // INVARIANT 1: Inventory account balance (1140) == sum(stock_balances.quantity * avg_cost)
        $journalService   = app(JournalService::class);
        $inventoryAccount = Account::where('code', AccountCodes::INVENTORY)->firstOrFail();
        $glInventoryValue = $journalService->accountBalance($inventoryAccount);

        $subledgerInventoryValue = (float) StockBalance::all()->sum(
            fn (StockBalance $b) => round((float) $b->quantity * (float) $b->avg_cost, 4)
        );

        $this->assertEquals(
            round($subledgerInventoryValue, 2),
            round($glInventoryValue, 2),
            "GL Inventory ({$glInventoryValue}) must match StockBalance value ({$subledgerInventoryValue})"
        );

        // INVARIANT 2: Trial balance total debit == total credit
        $trialBalance = $journalService->trialBalance();
        $totalDebit   = round(collect($trialBalance)->sum('debit'), 4);
        $totalCredit  = round(collect($trialBalance)->sum('credit'), 4);

        $this->assertEquals($totalDebit, $totalCredit, 'Trial balance must always be balanced.');
    }
}
