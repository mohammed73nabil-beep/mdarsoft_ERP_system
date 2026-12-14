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

    public function test_comprehensive_live_scenario_satisfies_all_accounting_invariants(): void
    {
        Business::factory()->create();
        $branch        = Branch::factory()->create();
        $warehouse1    = Warehouse::factory()->create(['branch_id' => $branch->id]);
        $warehouse2    = Warehouse::factory()->create(['branch_id' => $branch->id]);
        $fiscalYear    = FiscalYear::factory()->create(['status' => 'open']);
        $user          = User::factory()->create(['branch_id' => $branch->id]);
        $unit          = Unit::factory()->create();
        $customer      = Contact::factory()->customer()->create();
        $supplier      = Contact::factory()->supplier()->create();
        $cashAccount   = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $cashMethod    = PaymentMethod::create([
            'name'       => 'نقدي',
            'type'       => 'cash',
            'account_id' => $cashAccount->id,
            'is_active'  => true,
        ]);

        $this->actingAs($user);

        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $unit->id,
            'cost_price'    => 100,
            'selling_price' => 200,
        ]);

        $purchaseService = app(PurchaseService::class);
        $saleService     = app(SaleService::class);
        $accounting      = app(\App\Services\AccountingService::class);

        // 1. Purchase with shipping: 20 units @ 100 + shipping 200 => landed_unit_cost = 110
        //    Keep total_amount = 2000 + 300 (tax) + 200 (shipping) = 2500
        $po = $purchaseService->create([
            'contact_id'       => $supplier->id,
            'branch_id'        => $branch->id,
            'warehouse_id'     => $warehouse1->id,
            'fiscal_year_id'   => $fiscalYear->id,
            'date'             => now()->toDateString(),
            'shipping_charges' => 200,
            'lines'            => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 20,
                    'unit_id'      => $unit->id,
                    'unit_cost'    => 100,
                    'tax_amount'   => 300,
                    'total_amount' => 2300,
                ],
            ],
        ]);
        // Note: PurchaseService::create calculates total_amount = subtotal + tax + shipping = 2000 + 300 + 200 = 2500
        $purchaseService->receive($po);
        $poLine = $po->lines->first();

        // 2. Two supplier payments & delete one (800 + 500 - 500 = 800 paid)
        $sp1 = $purchaseService->recordPayment($po, [
            'date'              => now()->toDateString(),
            'amount'            => 800,
            'payment_method_id' => $cashMethod->id,
        ]);
        $sp2 = $purchaseService->recordPayment($po, [
            'date'              => now()->toDateString(),
            'amount'            => 500,
            'payment_method_id' => $cashMethod->id,
        ]);
        $purchaseService->deletePayment($sp2);

        // 3. Purchase return: 2 units at landed_unit_cost = 110 (unit_cost=110, tax=33, total=253) so no shipping variance on 5100
        $pr = $purchaseService->createReturn([
            'original_purchase_id' => $po->id,
            'contact_id'           => $supplier->id,
            'branch_id'            => $branch->id,
            'warehouse_id'         => $warehouse1->id,
            'fiscal_year_id'       => $fiscalYear->id,
            'date'                 => now()->toDateString(),
            'lines'                => [
                [
                    'original_line_id' => $poLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 2,
                    'unit_cost'        => 110,
                    'tax_amount'       => 33,
                    'total_amount'     => 253,
                ],
            ],
        ]);

        // 4. Warehouse transfer: 4 units from warehouse1 to warehouse2
        $transfer = \App\Models\InventoryTransfer::create([
            'transfer_number'   => 'TRF-INV-01',
            'date'              => now()->toDateString(),
            'fiscal_year_id'    => $fiscalYear->id,
            'from_warehouse_id' => $warehouse1->id,
            'to_warehouse_id'   => $warehouse2->id,
            'status'            => 'draft',
            'shipping_cost'     => 50,
            'created_by'        => $user->id,
        ]);
        \App\Models\InventoryTransferLine::create([
            'inventory_transfer_id' => $transfer->id,
            'product_id'            => $product->id,
            'unit_id'               => $unit->id,
            'quantity'              => 4,
            'unit_cost'             => 110,
        ]);
        $transferService = app(\App\Services\InventoryTransferService::class);
        $transferService->send($transfer);
        $transferService->receive($transfer->fresh(), $user->id);

        // 5. Cash sale with discount, shipping & tax: 3 units @ 200 = 600, discount 50, shipping 25, tax 82.5 => total = 657.5
        $cashSale = $saleService->create([
            'contact_id'      => $customer->id,
            'branch_id'       => $branch->id,
            'warehouse_id'    => $warehouse1->id,
            'fiscal_year_id'  => $fiscalYear->id,
            'date'            => now()->toDateString(),
            'discount_type'   => 'fixed',
            'discount_value'  => 50,
            'shipping_amount' => 25,
            'lines'           => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 3,
                    'unit_id'      => $unit->id,
                    'unit_price'   => 200,
                    'tax_amount'   => 82.5,
                    'total_amount' => 682.5,
                ],
            ],
            'payments' => [
                [
                    'date'              => now()->toDateString(),
                    'amount'            => 657.5,
                    'payment_method_id' => $cashMethod->id,
                ],
            ],
        ]);

        // 6. Cash sale return: 1 unit (200 + 30 tax = 230)
        $cashSaleLine = $cashSale->lines->first();
        $sr = $saleService->createReturn([
            'original_sale_id' => $cashSale->id,
            'contact_id'       => $customer->id,
            'branch_id'        => $branch->id,
            'warehouse_id'     => $warehouse1->id,
            'fiscal_year_id'   => $fiscalYear->id,
            'date'             => now()->toDateString(),
            'refund_method'    => 'cash',
            'lines'            => [
                [
                    'original_line_id' => $cashSaleLine->id,
                    'product_id'       => $product->id,
                    'quantity'         => 1,
                    'unit_id'          => $unit->id,
                    'unit_price'       => 200,
                    'tax_amount'       => 30,
                    'total_amount'     => 230,
                ],
            ],
        ]);

        // 7. Credit sale with two payments & delete one: 2 units @ 200 = 400 + 60 tax = 460
        $creditSale = $saleService->create([
            'contact_id'     => $customer->id,
            'branch_id'      => $branch->id,
            'warehouse_id'   => $warehouse2->id,
            'fiscal_year_id' => $fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 2,
                    'unit_id'      => $unit->id,
                    'unit_price'   => 200,
                    'tax_amount'   => 60,
                    'total_amount' => 460,
                ],
            ],
        ]);
        $cp1 = $saleService->recordPayment($creditSale, [
            'date'              => now()->toDateString(),
            'amount'            => 200,
            'payment_method_id' => $cashMethod->id,
        ]);
        $cp2 = $saleService->recordPayment($creditSale, [
            'date'              => now()->toDateString(),
            'amount'            => 100,
            'payment_method_id' => $cashMethod->id,
        ]);
        $saleService->deletePayment($cp2);

        // 8. Damaged stock: 1 unit @ 110
        $damaged = \App\Models\DamagedStock::create([
            'reference_number' => 'DMG-INV-01',
            'branch_id'        => $branch->id,
            'warehouse_id'     => $warehouse1->id,
            'fiscal_year_id'   => $fiscalYear->id,
            'date'             => now()->toDateString(),
            'status'           => 'draft',
            'created_by'       => $user->id,
        ]);
        \App\Models\DamagedStockLine::create([
            'damaged_stock_id' => $damaged->id,
            'product_id'       => $product->id,
            'quantity'         => 1,
            'unit_cost'        => 110,
            'total_cost'       => 110,
        ]);
        app(\App\Services\DamagedStockService::class)->post($damaged);

        // 9. Stock adjustment (stocktaking): +1 unit @ 110
        $adj = \App\Models\StockAdjustment::create([
            'adjustment_number' => 'ADJ-INV-01',
            'branch_id'         => $branch->id,
            'warehouse_id'      => $warehouse1->id,
            'fiscal_year_id'    => $fiscalYear->id,
            'date'              => now()->toDateString(),
            'type'              => 'stocktaking',
            'status'            => 'draft',
            'created_by'        => $user->id,
        ]);
        \App\Models\StockAdjustmentLine::create([
            'stock_adjustment_id' => $adj->id,
            'product_id'          => $product->id,
            'system_quantity'     => 11,
            'physical_quantity'   => 12,
            'adjusted_quantity'   => 1,
            'direction'           => 'in',
            'unit_cost'           => 110,
        ]);
        app(\App\Services\StockAdjustmentService::class)->post($adj);

        // Re-post idempotency check (d): calling AccountingService again must NOT create duplicate entries
        $entriesBeforeRepost = \App\Models\JournalEntry::count();
        $accounting->postPurchaseInvoice($po->fresh(['lines']));
        $accounting->postPurchaseReturn($pr->fresh(['lines.product']));
        $accounting->postSaleInvoice($cashSale->fresh(['lines']));
        $accounting->postSaleReturn($sr->fresh(['lines.product']));
        $accounting->postSaleInvoice($creditSale->fresh(['lines']));
        $accounting->postDamagedStock($damaged->fresh(['lines.product']));
        $accounting->postStockAdjustment($adj->fresh(['lines.product']));
        $this->assertEquals($entriesBeforeRepost, \App\Models\JournalEntry::count(), 'Re-posting must not create duplicate entries.');

        $journalService = app(JournalService::class);

        // (a) 1140 == Σ(quantity * avg_cost)
        $invAcc   = Account::where('code', AccountCodes::INVENTORY)->firstOrFail();
        $glInv    = $journalService->accountBalance($invAcc);
        $stockVal = (float) StockBalance::all()->sum(
            fn (StockBalance $b) => round((float) $b->quantity * (float) $b->avg_cost, 4)
        );
        $this->assertEquals(round($stockVal, 2), round($glInv, 2), '1140 must match stock_balances total value.');

        // (b) sum(debit) == sum(credit) for every single entry AND for trialBalance
        foreach (\App\Models\JournalEntry::with('lines')->get() as $je) {
            $this->assertEquals(
                round((float) $je->lines->sum('debit'), 4),
                round((float) $je->lines->sum('credit'), 4),
                "JournalEntry {$je->entry_number} is unbalanced."
            );
        }
        $tb = $journalService->trialBalance();
        $this->assertEquals(
            round(collect($tb)->sum('debit'), 4),
            round(collect($tb)->sum('credit'), 4),
            'Trial balance must be balanced.'
        );

        // (c) 1130 == Σ customer balances in contact_ledger_entries, 2100 == Σ supplier balances
        $arAcc = Account::where('code', AccountCodes::AR)->firstOrFail();
        $apAcc = Account::where('code', AccountCodes::AP)->firstOrFail();
        $glAr  = round($journalService->accountBalance($arAcc), 2);
        $glAp  = round(-$journalService->accountBalance($apAcc), 2); // AP is credit-normal

        $subAr = round((float) \App\Models\ContactLedgerEntry::whereHas('contact', fn ($q) => $q->where('type', 'customer'))
            ->selectRaw('COALESCE(SUM(debit) - SUM(credit), 0) as bal')->value('bal'), 2);
        $subAp = round((float) \App\Models\ContactLedgerEntry::whereHas('contact', fn ($q) => $q->where('type', 'supplier'))
            ->selectRaw('COALESCE(SUM(credit) - SUM(debit), 0) as bal')->value('bal'), 2);

        $this->assertEquals($subAr, $glAr, '1130 AR must match customer contact_ledger_entries.');
        $this->assertEquals($subAp, $glAp, '2100 AP must match supplier contact_ledger_entries.');

        // (e) 5100 == Σ cost of sale_out movements net of sale_return_in
        $cogsAcc = Account::where('code', AccountCodes::COGS)->firstOrFail();
        $glCogs  = round($journalService->accountBalance($cogsAcc), 2);

        $saleOutCost = (float) \App\Models\StockMovement::where('type', 'sale_out')
            ->selectRaw('COALESCE(SUM(quantity * unit_cost), 0) as total')->value('total');
        $saleReturnInCost = (float) \App\Models\StockMovement::where('type', 'sale_return_in')
            ->selectRaw('COALESCE(SUM(quantity * unit_cost), 0) as total')->value('total');
        $netMovementCogs = round($saleOutCost - $saleReturnInCost, 2);

        $this->assertEquals($netMovementCogs, $glCogs, '5100 COGS must match net sale_out minus sale_return_in movement cost.');
    }

    public function test_contact_opening_balance_posts_balanced_gl_matching_subledger(): void
    {
        Business::factory()->create();
        $branch     = Branch::factory()->create();
        $fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $user       = User::factory()->create(['branch_id' => $branch->id]);
        $customer   = Contact::factory()->customer()->create();
        $supplier   = Contact::factory()->supplier()->create();

        $this->actingAs($user);

        $accountingService = app(\App\Services\AccountingService::class);
        $journalService = app(JournalService::class);

        $custEntry = $accountingService->postContactOpeningBalance(
            contact:      $customer,
            amount:       1500.25,
            balanceType:  'debit',
            branchId:     $branch->id,
            fiscalYearId: $fiscalYear->id,
        );
        \App\Models\ContactLedgerEntry::create([
            'contact_id'       => $customer->id,
            'journal_entry_id' => $custEntry->id,
            'fiscal_year_id'   => $fiscalYear->id,
            'date'             => now()->toDateString(),
            'debit'            => 1500.25,
            'credit'           => 0,
            'reference_type'   => 'opening_balance',
            'reference_id'     => $customer->id,
        ]);

        $supEntry = $accountingService->postContactOpeningBalance(
            contact:      $supplier,
            amount:       2250.75,
            balanceType:  'credit',
            branchId:     $branch->id,
            fiscalYearId: $fiscalYear->id,
        );
        \App\Models\ContactLedgerEntry::create([
            'contact_id'       => $supplier->id,
            'journal_entry_id' => $supEntry->id,
            'fiscal_year_id'   => $fiscalYear->id,
            'date'             => now()->toDateString(),
            'debit'            => 0,
            'credit'           => 2250.75,
            'reference_type'   => 'opening_balance',
            'reference_id'     => $supplier->id,
        ]);

        $arAcc = Account::where('code', AccountCodes::AR)->firstOrFail();
        $apAcc = Account::where('code', AccountCodes::AP)->firstOrFail();

        $this->assertEquals(1500.25, round($journalService->accountBalance($arAcc), 4));
        $this->assertEquals(-2250.75, round($journalService->accountBalance($apAcc), 4));

        $tb = collect($journalService->trialBalance());
        $totalDr = round($tb->sum('debit'), 4);
        $totalCr = round($tb->sum('credit'), 4);
        $this->assertEquals($totalDr, $totalCr);
        $this->assertEquals(3751.0, $totalDr);
    }
}
