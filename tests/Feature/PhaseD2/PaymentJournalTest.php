<?php

namespace Tests\Feature\PhaseD2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentJournalTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Warehouse $warehouse;
    protected FiscalYear $fiscalYear;
    protected User $user;
    protected Unit $unit;
    protected Contact $customer;
    protected Contact $supplier;
    protected PaymentMethod $paymentMethod;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch        = Branch::factory()->create();
        $this->warehouse     = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
        $this->fiscalYear    = FiscalYear::factory()->create(['status' => 'open']);
        $this->user          = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->unit          = Unit::factory()->create();
        $this->customer      = Contact::factory()->customer()->create();
        $this->supplier      = Contact::factory()->supplier()->create();
        $this->paymentMethod = PaymentMethod::factory()->create();

        $this->actingAs($this->user);
    }

    public function test_customer_payment_creates_balanced_entry_and_deletion_reverses_it(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
            'cost_price'    => 50,
            'selling_price' => 100,
        ]);

        app(StockService::class)->recordIn(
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

        $saleService = app(SaleService::class);
        $sale = $saleService->create([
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
                    'tax_amount'   => 0,
                    'total_amount' => 200,
                ],
            ],
        ]);

        $payment = $saleService->recordPayment($sale, [
            'date'              => now()->toDateString(),
            'amount'            => 150,
            'payment_method_id' => $this->paymentMethod->id,
        ]);

        $entry = JournalEntry::where('journalable_type', 'SalePayment')
            ->where('journalable_id', $payment->id)
            ->where('entry_subtype', 'customer_payment')
            ->with('lines')
            ->firstOrFail();

        $this->assertEquals('posted', $entry->status);
        $this->assertEquals(150.0, round((float) $entry->lines->sum('debit'), 4));
        $this->assertEquals(150.0, round((float) $entry->lines->sum('credit'), 4));

        // Delete payment -> must REVERSE via JournalService::reverse(), NEVER delete
        $saleService->deletePayment($payment);

        $entry->refresh();
        $this->assertEquals('reversed', $entry->status);
        $this->assertNotNull($entry->reversed_entry_id);

        $reversal = JournalEntry::findOrFail($entry->reversed_entry_id);
        $this->assertEquals('posted', $reversal->status);
        $this->assertEquals(150.0, round((float) $reversal->lines->sum('debit'), 4));
    }

    public function test_supplier_payment_creates_balanced_entry_and_deletion_reverses_it(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
        ]);

        $purchaseService = app(PurchaseService::class);
        $po = $purchaseService->create([
            'contact_id'     => $this->supplier->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 5,
                    'unit_id'      => $this->unit->id,
                    'unit_cost'    => 100,
                    'tax_amount'   => 0,
                    'total_amount' => 500,
                ],
            ],
        ]);
        $purchaseService->receive($po);

        $payment = $purchaseService->recordPayment($po, [
            'date'              => now()->toDateString(),
            'amount'            => 300,
            'payment_method_id' => $this->paymentMethod->id,
        ]);

        $entry = JournalEntry::where('journalable_type', 'PurchasePayment')
            ->where('journalable_id', $payment->id)
            ->where('entry_subtype', 'supplier_payment')
            ->with('lines')
            ->firstOrFail();

        $this->assertEquals('posted', $entry->status);
        $this->assertEquals(300.0, round((float) $entry->lines->sum('debit'), 4));
        $this->assertEquals(300.0, round((float) $entry->lines->sum('credit'), 4));

        // Delete payment -> must reverse
        $purchaseService->deletePayment($payment);

        $entry->refresh();
        $this->assertEquals('reversed', $entry->status);
        $this->assertNotNull($entry->reversed_entry_id);
    }

    public function test_card_payment_uses_network_account_and_does_not_touch_1111(): void
    {
        $cashAccount    = \App\Models\Account::where('code', \App\Support\AccountCodes::CASH)->firstOrFail();
        $networkAccount = \App\Models\Account::where('code', \App\Support\AccountCodes::NETWORK)->firstOrFail();

        $networkMethod = PaymentMethod::create([
            'name'       => 'شبكة',
            'type'       => 'network',
            'account_id' => $networkAccount->id,
            'is_active'  => true,
        ]);

        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
            'cost_price'    => 50,
            'selling_price' => 100,
        ]);

        app(StockService::class)->recordIn(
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

        $saleService = app(SaleService::class);
        $sale = $saleService->create([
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

        $saleService->recordPayment($sale, [
            'date'              => now()->toDateString(),
            'amount'            => 100,
            'payment_method_id' => $networkMethod->id,
        ]);

        $journalService = app(\App\Services\JournalService::class);
        $this->assertEquals(0.0, $journalService->accountBalance($cashAccount));
        $this->assertEquals(100.0, $journalService->accountBalance($networkAccount));
    }

    public function test_payment_method_without_account_throws_missing_account_exception(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
            'cost_price'    => 50,
            'selling_price' => 100,
        ]);

        app(StockService::class)->recordIn(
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

        $saleService = app(SaleService::class);
        $sale = $saleService->create([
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

        // Simulate a payment whose payment method/treasury/bank has no linked account_id
        $payment = new \App\Models\SalePayment([
            'sale_order_id' => $sale->id,
            'date'          => now()->toDateString(),
            'amount'        => 100,
        ]);
        $payment->id = 999999;
        $payment->setRelation('saleOrder', $sale);
        $payment->setRelation('paymentMethod', new PaymentMethod(['name' => 'غير مربوطة', 'account_id' => null]));

        $this->expectException(\App\Exceptions\MissingAccountException::class);

        app(\App\Services\AccountingService::class)->postCustomerPayment($payment);
    }

    public function test_reversal_cannot_repeat_uses_today_date_rejects_closed_fy_and_works_after_shift_close(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
            'cost_price'    => 50,
            'selling_price' => 100,
        ]);

        app(StockService::class)->recordIn(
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

        $treasury = \App\Models\Treasury::factory()->create(['branch_id' => $this->branch->id]);

        $posSession = \App\Models\PosSession::create([
            'session_number'  => 'POS-TEST-01',
            'branch_id'       => $this->branch->id,
            'warehouse_id'    => $this->warehouse->id,
            'treasury_id'     => $treasury->id,
            'user_id'         => $this->user->id,
            'fiscal_year_id'  => $this->fiscalYear->id,
            'opened_at'       => now(),
            'opening_balance' => 0,
            'status'          => 'open',
        ]);

        $saleService = app(SaleService::class);
        $sale = $saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'pos_session_id' => $posSession->id,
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

        $payment = $saleService->recordPayment($sale, [
            'date'              => now()->toDateString(),
            'amount'            => 100,
            'payment_method_id' => $this->paymentMethod->id,
            'pos_session_id'    => $posSession->id,
        ]);

        // Close POS shift
        $posSession->close(100);
        $this->assertEquals('closed', $posSession->fresh()->status);

        // Deleting payment after shift close still reverses the journal entry
        $saleService->deletePayment($payment);

        $entry = JournalEntry::where('journalable_type', 'SalePayment')
            ->where('journalable_id', $payment->id)
            ->where('entry_subtype', 'customer_payment')
            ->firstOrFail();

        $this->assertEquals('reversed', $entry->status);
        $reversal = JournalEntry::findOrFail($entry->reversed_entry_id);
        $this->assertEquals(now()->format('Y-m-d'), $reversal->date->format('Y-m-d'));

        // Repeating reversal on already reversed entry must be rejected
        $journalService = app(\App\Services\JournalService::class);
        try {
            $journalService->reverse($entry);
            $this->fail('Expected ImmutableJournalException was not thrown.');
        } catch (\App\Exceptions\ImmutableJournalException $e) {
            $this->assertTrue(true);
        }

        // Reversing an entry in a closed fiscal year must be rejected
        $this->fiscalYear->update(['status' => 'closed', 'closed_at' => now()]);
        $saleEntry = JournalEntry::where('journalable_type', 'SaleOrder')
            ->where('journalable_id', $sale->id)
            ->where('entry_subtype', 'sale_revenue')
            ->firstOrFail();

        $this->expectException(\App\Exceptions\ClosedFiscalYearException::class);
        $journalService->reverse($saleEntry);
    }

    public function test_overpayment_beyond_remaining_invoice_balance_is_rejected(): void
    {
        $product = Product::factory()->create(['unit_id' => $this->unit->id]);
        app(\App\Services\StockService::class)->recordIn(
            productId: $product->id,
            variationId: null,
            warehouseId: $this->warehouse->id,
            quantity: 5,
            unitCost: 40,
            movementType: 'opening_stock',
        );

        $saleService = app(SaleService::class);
        $sale = $saleService->create([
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
        ]);

        $saleService->recordPayment($sale, [
            'date'              => now()->toDateString(),
            'amount'            => 60,
            'payment_method_id' => $this->paymentMethod->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('مبلغ الدفعة يتجاوز الرصيد المتبقي على الفاتورة.');

        $saleService->recordPayment($sale, [
            'date'              => now()->toDateString(),
            'amount'            => 41,
            'payment_method_id' => $this->paymentMethod->id,
        ]);
    }

    public function test_split_payments_route_each_channel_to_its_independent_account(): void
    {
        $cashParent = \App\Models\Account::where('code', '1110')->first()
            ?? \App\Models\Account::where('is_header', true)->first();
        $arAccount = \App\Models\Account::where('code', \App\Support\AccountCodes::AR)->firstOrFail();

        $makeLeaf = function (string $code, string $name) use ($cashParent) {
            return \App\Models\Account::create([
                'code'      => $code,
                'name'      => $name,
                'type'      => 'asset',
                'nature'    => 'debit',
                'parent_id' => $cashParent?->id,
                'level'     => ($cashParent?->level ?? 3) + 1,
                'is_parent' => false,
                'is_header' => false,
                'is_active' => true,
            ]);
        };

        $branchTreasuryAcc = $makeLeaf('11191', 'خزينة المعرض');
        $madaAcc           = \App\Models\Account::where('code', \App\Support\AccountCodes::NETWORK)->firstOrFail();
        $visaAcc           = $makeLeaf('11312', 'مستحقات فيزا');
        $bankDefaultAcc    = \App\Models\Account::where('code', \App\Support\AccountCodes::BANK)->firstOrFail();
        $bankSpecificAcc   = $makeLeaf('11212', 'بنك الراجحي - المعرض');
        $tabbyAcc          = $makeLeaf('11391', 'ذمم تابي');
        $tamaraAcc         = $makeLeaf('11392', 'ذمم تمارا');

        $treasury = \App\Models\Treasury::create([
            'branch_id'  => $this->branch->id,
            'name'       => 'صندوق المعرض الرئيسي',
            'account_id' => $branchTreasuryAcc->id,
            'is_default' => true,
            'is_active'  => true,
        ]);

        $bankAccount = \App\Models\BankAccount::create([
            'branch_id'      => $this->branch->id,
            'bank_name'      => 'مصرف الراجحي',
            'account_number' => 'SA123456789',
            'account_id'     => $bankSpecificAcc->id,
            'is_active'      => true,
        ]);

        $cashMethod   = $this->paymentMethod; // type=cash -> 1111
        $madaMethod   = PaymentMethod::create(['name' => 'مدى', 'type' => 'network', 'account_id' => $madaAcc->id, 'is_active' => true]);
        $visaMethod   = PaymentMethod::create(['name' => 'فيزا', 'type' => 'network', 'account_id' => $visaAcc->id, 'is_active' => true]);
        $bankMethod   = PaymentMethod::create(['name' => 'تحويل بنكي', 'type' => 'bank', 'account_id' => $bankDefaultAcc->id, 'is_active' => true]);
        $tabbyMethod  = PaymentMethod::create(['name' => 'تابي', 'type' => 'other', 'account_id' => $tabbyAcc->id, 'is_active' => true]);
        $tamaraMethod = PaymentMethod::create(['name' => 'تمارا', 'type' => 'other', 'account_id' => $tamaraAcc->id, 'is_active' => true]);

        $product = Product::factory()->create(['unit_id' => $this->unit->id]);
        app(\App\Services\StockService::class)->recordIn(
            productId: $product->id,
            variationId: null,
            warehouseId: $this->warehouse->id,
            quantity: 5,
            unitCost: 100,
            movementType: 'opening_stock',
        );

        $saleService = app(SaleService::class);
        $sale = $saleService->create([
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
                    'unit_price' => 800,
                ],
            ],
        ]);

        // 1. Cash with valid treasury
        $pCashTreasury = $saleService->recordPayment($sale, [
            'date'              => now()->toDateString(),
            'amount'            => 100,
            'payment_method_id' => $cashMethod->id,
            'treasury_id'       => $treasury->id,
        ]);
        // 2. Cash without treasury -> falls back to PaymentMethod account
        $pCashDefault = $saleService->recordPayment($sale, [
            'date'              => now()->toDateString(),
            'amount'            => 100,
            'payment_method_id' => $cashMethod->id,
        ]);
        // 3. Mada with stray treasury_id -> must strip treasury_id & route to madaAcc
        $pMada = $saleService->recordPayment($sale, [
            'date'              => now()->toDateString(),
            'amount'            => 100,
            'payment_method_id' => $madaMethod->id,
            'treasury_id'       => $treasury->id,
        ]);
        // 4. Visa with stray treasury_id -> must route to visaAcc
        $pVisa = $saleService->recordPayment($sale, [
            'date'              => now()->toDateString(),
            'amount'            => 100,
            'payment_method_id' => $visaMethod->id,
            'treasury_id'       => $treasury->id,
        ]);
        // 5. Bank with specific bank_account_id & stray treasury_id -> bankSpecificAcc
        $pBankSpecific = $saleService->recordPayment($sale, [
            'date'              => now()->toDateString(),
            'amount'            => 100,
            'payment_method_id' => $bankMethod->id,
            'treasury_id'       => $treasury->id,
            'bank_account_id'   => $bankAccount->id,
        ]);
        // 6. Bank without bank_account_id -> bankDefaultAcc
        $pBankDefault = $saleService->recordPayment($sale, [
            'date'              => now()->toDateString(),
            'amount'            => 100,
            'payment_method_id' => $bankMethod->id,
        ]);
        // 7. Tabby with stray treasury_id -> tabbyAcc
        $pTabby = $saleService->recordPayment($sale, [
            'date'              => now()->toDateString(),
            'amount'            => 100,
            'payment_method_id' => $tabbyMethod->id,
            'treasury_id'       => $treasury->id,
        ]);
        // 8. Tamara with stray treasury_id -> tamaraAcc
        $pTamara = $saleService->recordPayment($sale, [
            'date'              => now()->toDateString(),
            'amount'            => 100,
            'payment_method_id' => $tamaraMethod->id,
            'treasury_id'       => $treasury->id,
        ]);

        $this->assertNull($pMada->treasury_id);
        $this->assertNull($pVisa->treasury_id);
        $this->assertNull($pBankSpecific->treasury_id);
        $this->assertNull($pTabby->treasury_id);
        $this->assertNull($pTamara->treasury_id);

        $assertDebitAccount = function ($payment, int $expectedAccountId) use ($arAccount) {
            $entry = JournalEntry::where('journalable_type', 'SalePayment')
                ->where('journalable_id', $payment->id)
                ->where('entry_subtype', 'customer_payment')
                ->with('lines')
                ->firstOrFail();

            $debitLine = $entry->lines->firstWhere('debit', '>', 0);
            $creditLine = $entry->lines->firstWhere('credit', '>', 0);
            $this->assertEquals($expectedAccountId, (int) $debitLine->account_id);
            $this->assertEquals($arAccount->id, (int) $creditLine->account_id);
        };

        $assertDebitAccount($pCashTreasury, $branchTreasuryAcc->id);
        $assertDebitAccount($pCashDefault, (int) $cashMethod->account_id);
        $assertDebitAccount($pMada, $madaAcc->id);
        $assertDebitAccount($pVisa, $visaAcc->id);
        $assertDebitAccount($pBankSpecific, $bankSpecificAcc->id);
        $assertDebitAccount($pBankDefault, $bankDefaultAcc->id);
        $assertDebitAccount($pTabby, $tabbyAcc->id);
        $assertDebitAccount($pTamara, $tamaraAcc->id);

        $sale->refresh();
        $this->assertEquals(800.0, (float) $sale->paid_amount);
        $this->assertEquals('paid', $sale->payment_status);
    }

    public function test_sale_payment_rejects_credit_check_inactive_invalid_account_and_cross_branch_or_business(): void
    {
        $product = Product::factory()->create(['unit_id' => $this->unit->id]);
        app(\App\Services\StockService::class)->recordIn(
            productId: $product->id,
            variationId: null,
            warehouseId: $this->warehouse->id,
            quantity: 5,
            unitCost: 50,
            movementType: 'opening_stock',
        );

        $saleService = app(SaleService::class);
        $sale = $saleService->create([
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
                    'unit_price' => 500,
                ],
            ],
        ]);

        $creditMethod   = PaymentMethod::create(['name' => 'آجل', 'type' => 'credit', 'account_id' => $this->paymentMethod->account_id, 'is_active' => true]);
        $checkMethod    = PaymentMethod::create(['name' => 'شيك', 'type' => 'check', 'account_id' => $this->paymentMethod->account_id, 'is_active' => true]);
        $inactiveMethod = PaymentMethod::create(['name' => 'معطلة', 'type' => 'network', 'account_id' => $this->paymentMethod->account_id, 'is_active' => false]);
        $headerAccount  = \App\Models\Account::where('is_header', true)->firstOrFail();
        $headerMethod   = PaymentMethod::create(['name' => 'حساب تجميعي', 'type' => 'network', 'account_id' => $headerAccount->id, 'is_active' => true]);

        $otherBranch = Branch::factory()->create(['business_id' => $this->branch->business_id]);
        $otherBranchTreasury = \App\Models\Treasury::create([
            'branch_id'  => $otherBranch->id,
            'name'       => 'خزينة فرع آخر',
            'account_id' => $this->paymentMethod->account_id,
            'is_active'  => true,
        ]);

        $otherBusiness = Business::factory()->create();
        $otherBusinessBranch = Branch::factory()->create(['business_id' => $otherBusiness->id]);
        $otherBusinessBank = \App\Models\BankAccount::create([
            'branch_id'      => $otherBusinessBranch->id,
            'bank_name'      => 'بنك منشأة أخرى',
            'account_number' => 'SA999',
            'account_id'     => $this->paymentMethod->account_id,
            'is_active'      => true,
        ]);
        $bankMethod = PaymentMethod::create(['name' => 'تحويل', 'type' => 'bank', 'account_id' => $this->paymentMethod->account_id, 'is_active' => true]);

        foreach ([
            ['payment_method_id' => $creditMethod->id],
            ['payment_method_id' => $checkMethod->id],
            ['payment_method_id' => $inactiveMethod->id],
            ['payment_method_id' => $headerMethod->id],
            ['payment_method_id' => $this->paymentMethod->id, 'treasury_id' => $otherBranchTreasury->id],
            ['payment_method_id' => $bankMethod->id, 'bank_account_id' => $otherBusinessBank->id],
        ] as $payload) {
            $threw = false;
            try {
                $saleService->recordPayment($sale, array_merge([
                    'date'   => now()->toDateString(),
                    'amount' => 50,
                ], $payload));
            } catch (\InvalidArgumentException $e) {
                $threw = true;
            }
            $this->assertTrue($threw, 'Expected InvalidArgumentException for payload: ' . json_encode($payload));
        }

        // Also reject an account that has actual children even if is_header=false and is_parent=false
        $parentWithChild = \App\Models\Account::where('is_header', false)
            ->where('is_parent', false)
            ->firstOrFail();
        \App\Models\Account::create([
            'code'      => '99991',
            'name'      => 'حساب فرعي تجريبي',
            'type'      => $parentWithChild->type,
            'nature'    => $parentWithChild->nature,
            'parent_id' => $parentWithChild->id,
            'level'     => $parentWithChild->level + 1,
            'is_parent' => false,
            'is_header' => false,
            'is_active' => true,
        ]);
        \Illuminate\Support\Facades\DB::table('accounts')
            ->where('id', $parentWithChild->id)
            ->update(['is_header' => false, 'is_parent' => false]);

        $methodWithChildParent = PaymentMethod::create([
            'name'       => 'وسيلة بحساب له أبناء',
            'type'       => 'network',
            'account_id' => $parentWithChild->id,
            'is_active'  => true,
        ]);

        $threwChild = false;
        try {
            $saleService->recordPayment($sale, [
                'date'              => now()->toDateString(),
                'amount'            => 50,
                'payment_method_id' => $methodWithChildParent->id,
            ]);
        } catch (\InvalidArgumentException $e) {
            $threwChild = true;
        }
        $this->assertTrue($threwChild, 'Expected InvalidArgumentException when PaymentMethod account has children.');
    }
}
