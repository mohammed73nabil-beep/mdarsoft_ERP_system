<?php

namespace Tests\Feature\PhaseD3;

use App\Exceptions\ClosedFiscalYearException;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\ContactLedgerEntry;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\PaymentMethod;
use App\Models\Treasury;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AccountingService;
use App\Services\JournalService;
use App\Services\VoucherService;
use App\Support\AccountCodes;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PhaseASeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VouchersTest extends TestCase
{
    use RefreshDatabase;

    protected Business $business;
    protected Branch $branch1;
    protected Branch $branch2;
    protected FiscalYear $fiscalYear;
    protected User $admin;
    protected Treasury $treasury1;
    protected Treasury $treasury2;
    protected BankAccount $bank1;
    protected BankAccount $bank2;
    protected PaymentMethod $cashMethod;
    protected PaymentMethod $bankMethod;
    protected PaymentMethod $networkMethod;
    protected PaymentMethod $creditMethod;
    protected Account $cashAccount;
    protected Account $bankGlAccount;
    protected Account $networkAccount;
    protected Account $arAccount;
    protected Account $apAccount;
    protected Account $rentExpenseAccount;
    protected Account $otherRevenueAccount;
    protected Account $headerAccount;
    protected Account $inactiveAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PhaseASeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->business   = Business::firstOrFail();
        $this->branch1    = Branch::firstOrFail();
        $this->branch2    = Branch::factory()->create([
            'business_id' => $this->business->id,
            'name'        => 'فرع الدمام',
            'code'        => 'DMM',
            'is_active'   => true,
        ]);
        $this->fiscalYear = FiscalYear::firstOrFail();
        $this->admin      = User::where('email', 'admin@erp.local')->firstOrFail();

        $this->cashAccount         = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $this->bankGlAccount       = Account::where('code', AccountCodes::BANK)->firstOrFail();
        $this->networkAccount      = Account::where('code', AccountCodes::NETWORK)->firstOrFail();
        $this->arAccount           = Account::where('code', AccountCodes::AR)->firstOrFail();
        $this->apAccount           = Account::where('code', AccountCodes::AP)->firstOrFail();
        $this->rentExpenseAccount  = Account::where('code', '5210')->firstOrFail();
        $this->otherRevenueAccount = Account::where('code', AccountCodes::OTHER_REVENUE)->firstOrFail();
        $this->headerAccount       = Account::where('is_header', true)->firstOrFail();
        $this->inactiveAccount     = Account::factory()->create([
            'code'      => '5999',
            'name'      => 'مصروف معطل',
            'name_ar'   => 'مصروف معطل',
            'type'      => 'expense',
            'nature'    => 'debit',
            'is_header' => false,
            'is_parent' => false,
            'is_active' => false,
        ]);

        $this->treasury1 = Treasury::where('branch_id', $this->branch1->id)->firstOrFail();
        $this->treasury2 = Treasury::factory()->create([
            'branch_id'  => $this->branch2->id,
            'name'       => 'خزينة الدمام',
            'account_id' => $this->cashAccount->id,
            'is_default' => true,
            'is_active'  => true,
        ]);

        $this->bank1 = BankAccount::where('branch_id', $this->branch1->id)->firstOrFail();
        $this->bank2 = BankAccount::factory()->create([
            'branch_id'      => $this->branch2->id,
            'bank_name'      => 'بنك الدمام',
            'account_number' => 'DMM-100200',
            'account_id'     => $this->bankGlAccount->id,
            'is_active'      => true,
        ]);

        $this->cashMethod    = PaymentMethod::where('type', 'cash')->firstOrFail();
        $this->bankMethod    = PaymentMethod::where('type', 'bank')->firstOrFail();
        $this->networkMethod = PaymentMethod::where('type', 'network')->firstOrFail();
        $this->creditMethod  = PaymentMethod::where('type', 'credit')->firstOrFail();
    }

    private function createUserWithPermissions(array $permissions, ?int $branchId = null): User
    {
        $role = Role::create(['name' => 'v_role_' . uniqid(), 'guard_name' => 'web']);
        foreach ($permissions as $perm) {
            Permission::findOrCreate($perm, 'web');
        }
        $role->syncPermissions($permissions);

        $user = User::factory()->create([
            'branch_id' => $branchId,
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_voucher_permissions_are_enforced_for_view_create_edit_delete_and_print(): void
    {
        $noPerms = $this->createUserWithPermissions([], $this->branch1->id);
        $this->actingAs($noPerms)->get('/general-ledger/vouchers')->assertStatus(403);
        $this->actingAs($noPerms)->get('/general-ledger/vouchers/receipt/create')->assertStatus(403);
        $this->actingAs($noPerms)->get('/general-ledger/vouchers/payment/create')->assertStatus(403);

        $voucher = app(VoucherService::class)->create([
            'type'              => 'receipt',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->otherRevenueAccount->id,
            'amount'            => 500,
            'created_by'        => $this->admin->id,
        ], false); // draft

        $viewOnly = $this->createUserWithPermissions(['general_accounts.vouchers.view'], $this->branch1->id);
        $this->actingAs($viewOnly)->get('/general-ledger/vouchers')->assertStatus(200);
        $this->actingAs($viewOnly)->get("/general-ledger/vouchers/{$voucher->id}")->assertStatus(200);
        $this->actingAs($viewOnly)->get('/general-ledger/vouchers/receipt/create')->assertStatus(403);
        $this->actingAs($viewOnly)->get('/general-ledger/vouchers/payment/create')->assertStatus(403);
        $this->actingAs($viewOnly)->get("/general-ledger/vouchers/{$voucher->id}/edit")->assertStatus(403);
        $this->actingAs($viewOnly)->put("/general-ledger/vouchers/{$voucher->id}", [])->assertStatus(403);
        $this->actingAs($viewOnly)->delete("/general-ledger/vouchers/{$voucher->id}")->assertStatus(403);
        $this->actingAs($viewOnly)->get("/general-ledger/vouchers/{$voucher->id}/print")->assertStatus(403);
    }

    public function test_receipt_and_payment_vouchers_create_balanced_idempotent_journals_and_update_balances(): void
    {
        $this->actingAs($this->admin);
        $journalService = app(JournalService::class);
        $customer = Contact::factory()->customer()->create();

        // 1. Receipt voucher via Cash -> Debit Cash 1111 (1000), Credit AR 1130 (1000)
        $resp1 = $this->post('/general-ledger/vouchers', [
            'type'              => 'receipt',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->arAccount->id,
            'contact_id'        => $customer->id,
            'amount'            => 1000,
            'description'       => 'تحصيل من العميل',
            'reference'         => 'REC-REF-1',
        ]);
        $resp1->assertRedirect();
        $resp1->assertSessionHasNoErrors();

        $receipt = Voucher::where('type', 'receipt')->firstOrFail();
        $this->assertEquals('posted', $receipt->status);
        $this->assertStringStartsWith('REC-', $receipt->voucher_number);

        $entry1 = JournalEntry::where('journalable_type', 'Voucher')
            ->where('journalable_id', $receipt->id)
            ->where('entry_subtype', 'voucher_receipt')
            ->with('lines')
            ->firstOrFail();

        $this->assertEquals('posted', $entry1->status);
        $this->assertEquals(1000.0, round((float) $entry1->lines->sum('debit'), 4));
        $this->assertEquals(1000.0, round((float) $entry1->lines->sum('credit'), 4));
        $this->assertEquals(1000.0, $journalService->accountBalance($this->cashAccount, null, $this->branch1->id));
        $this->assertEquals(-1000.0, $journalService->accountBalance($this->arAccount, null, $this->branch1->id));

        // Subledger synchronized
        $this->assertDatabaseHas('contact_ledger_entries', [
            'contact_id'       => $customer->id,
            'journal_entry_id' => $entry1->id,
            'reference_type'   => 'Voucher',
            'reference_id'     => $receipt->id,
            'credit'           => 1000.0000,
        ]);

        // Idempotency: re-posting does not create a duplicate journal entry
        $beforeCount = JournalEntry::count();
        app(AccountingService::class)->postVoucher($receipt);
        $this->assertEquals($beforeCount, JournalEntry::count());

        // 2. Payment voucher via Cash -> Debit Expense 5210 (350), Credit Cash 1111 (350)
        $resp2 = $this->post('/general-ledger/vouchers', [
            'type'              => 'payment',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->rentExpenseAccount->id,
            'amount'            => 350,
            'description'       => 'سداد إيجار المعرض',
        ]);
        $resp2->assertRedirect();
        $resp2->assertSessionHasNoErrors();

        $payment = Voucher::where('type', 'payment')->firstOrFail();
        $this->assertEquals('posted', $payment->status);
        $this->assertStringStartsWith('PAY-', $payment->voucher_number);

        // Cash balance must now be 1000 - 350 = 650
        $this->assertEquals(650.0, $journalService->accountBalance($this->cashAccount, null, $this->branch1->id));
        $this->assertEquals(350.0, $journalService->accountBalance($this->rentExpenseAccount, null, $this->branch1->id));

        // 3. Network receipt (no treasury/bank required) -> Debit Network 1131 (250)
        $this->post('/general-ledger/vouchers', [
            'type'              => 'receipt',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->networkMethod->id,
            'contra_account_id' => $this->otherRevenueAccount->id,
            'amount'            => 250,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(250.0, $journalService->accountBalance($this->networkAccount, null, $this->branch1->id));

        // 4. Bank receipt -> Debit Bank 1121 (400)
        $this->post('/general-ledger/vouchers', [
            'type'              => 'receipt',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->bankMethod->id,
            'bank_account_id'   => $this->bank1->id,
            'contra_account_id' => $this->otherRevenueAccount->id,
            'amount'            => 400,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(400.0, $journalService->accountBalance($this->bankGlAccount, null, $this->branch1->id));
    }

    public function test_prevents_disbursement_exceeding_available_treasury_or_bank_balance(): void
    {
        $this->actingAs($this->admin);

        // Cash balance is 0 -> payment of 100 must fail
        $this->post('/general-ledger/vouchers', [
            'type'              => 'payment',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->rentExpenseAccount->id,
            'amount'            => 100,
        ])->assertSessionHasErrors('error');

        $this->assertEquals(0, Voucher::count());
        $this->assertEquals(0, JournalEntry::count());
    }

    public function test_rejects_credit_payment_method_header_or_inactive_contra_account_and_closed_fiscal_year(): void
    {
        $this->actingAs($this->admin);

        // Reject credit method
        $this->post('/general-ledger/vouchers', [
            'type'              => 'receipt',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->creditMethod->id,
            'contra_account_id' => $this->otherRevenueAccount->id,
            'amount'            => 100,
        ])->assertSessionHasErrors('error');

        // Reject header contra account
        $this->post('/general-ledger/vouchers', [
            'type'              => 'receipt',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->headerAccount->id,
            'amount'            => 100,
        ])->assertSessionHasErrors('contra_account_id');

        // Reject inactive contra account
        $this->post('/general-ledger/vouchers', [
            'type'              => 'receipt',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->inactiveAccount->id,
            'amount'            => 100,
        ])->assertSessionHasErrors('contra_account_id');

        // Reject closed fiscal year
        $this->fiscalYear->update(['status' => 'closed', 'closed_at' => now()]);
        $this->post('/general-ledger/vouchers', [
            'type'              => 'receipt',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->otherRevenueAccount->id,
            'amount'            => 100,
        ])->assertSessionHasErrors('error');

        $this->expectException(ClosedFiscalYearException::class);
        app(VoucherService::class)->create([
            'type'              => 'receipt',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->otherRevenueAccount->id,
            'amount'            => 100,
        ]);
    }

    public function test_branch_isolation_and_cross_branch_treasury_or_bank_rejection(): void
    {
        $this->actingAs($this->admin);

        // Reject treasury2 (branch2) for a branch1 voucher
        $this->post('/general-ledger/vouchers', [
            'type'              => 'receipt',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury2->id,
            'contra_account_id' => $this->otherRevenueAccount->id,
            'amount'            => 100,
        ])->assertSessionHasErrors('error');

        // Reject bank2 (branch2) for a branch1 voucher
        $this->post('/general-ledger/vouchers', [
            'type'              => 'receipt',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->bankMethod->id,
            'bank_account_id'   => $this->bank2->id,
            'contra_account_id' => $this->otherRevenueAccount->id,
            'amount'            => 100,
        ])->assertSessionHasErrors('error');

        $v1 = app(VoucherService::class)->create([
            'type'              => 'receipt',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->otherRevenueAccount->id,
            'amount'            => 200,
            'created_by'        => $this->admin->id,
        ]);

        $v2 = app(VoucherService::class)->create([
            'type'              => 'receipt',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch2->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury2->id,
            'contra_account_id' => $this->otherRevenueAccount->id,
            'amount'            => 300,
            'created_by'        => $this->admin->id,
        ]);

        $branch1User = $this->createUserWithPermissions([
            'general_accounts.vouchers.view',
            'general_accounts.receipt_voucher_create.view',
            'vouchers.edit',
            'vouchers.delete',
            'vouchers.print',
        ], $this->branch1->id);

        $this->actingAs($branch1User);

        $this->get('/general-ledger/vouchers')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('vouchers.data', 1)
                ->where('vouchers.data.0.id', $v1->id)
            );

        // Cannot access branch2 voucher (BranchScope returns 404)
        $this->get("/general-ledger/vouchers/{$v2->id}")->assertStatus(404);
        $this->get("/general-ledger/vouchers/{$v2->id}/print")->assertStatus(404);
        $this->post("/general-ledger/vouchers/{$v2->id}/cancel")->assertStatus(404);
    }

    public function test_posted_voucher_cannot_be_edited_or_deleted_directly_and_cancel_reverses_journal(): void
    {
        $this->actingAs($this->admin);
        $journalService = app(JournalService::class);

        // Create draft, edit it, then post it
        $this->post('/general-ledger/vouchers', [
            'type'              => 'receipt',
            'date'              => now()->toDateString(),
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->otherRevenueAccount->id,
            'amount'            => 500,
            'save_as_draft'     => true,
        ])->assertSessionHasNoErrors();

        $draft = Voucher::firstOrFail();
        $this->assertEquals('draft', $draft->status);
        $this->assertEquals(0, JournalEntry::count());

        $this->put("/general-ledger/vouchers/{$draft->id}", [
            'date'              => now()->toDateString(),
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->otherRevenueAccount->id,
            'amount'            => 750,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(750.0, (float) $draft->fresh()->amount);

        $this->post("/general-ledger/vouchers/{$draft->id}/post")->assertSessionHasNoErrors();
        $posted = $draft->fresh();
        $this->assertEquals('posted', $posted->status);
        $this->assertEquals(750.0, $journalService->accountBalance($this->cashAccount, null, $this->branch1->id));

        // Direct edit & delete of posted voucher must be blocked
        $this->put("/general-ledger/vouchers/{$posted->id}", [
            'date'              => now()->toDateString(),
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->otherRevenueAccount->id,
            'amount'            => 999,
        ])->assertSessionHasErrors('error');
        $this->assertEquals(750.0, (float) $posted->fresh()->amount);

        $this->delete("/general-ledger/vouchers/{$posted->id}")->assertSessionHasErrors('error');
        $this->assertNotNull($posted->fresh());

        // Model guard also prevents direct update/delete
        try {
            $posted->update(['amount' => 111]);
            $this->fail('Expected DomainException when updating posted voucher.');
        } catch (DomainException $e) {
            $this->assertTrue(true);
        }

        // Cancel reverses the journal entry and zeros cash balance
        $this->post("/general-ledger/vouchers/{$posted->id}/cancel")->assertSessionHasNoErrors();
        $this->assertEquals('cancelled', $posted->fresh()->status);
        $this->assertEquals(0.0, $journalService->accountBalance($this->cashAccount, null, $this->branch1->id));

        $origEntry = JournalEntry::where('journalable_type', 'Voucher')
            ->where('journalable_id', $posted->id)
            ->where('entry_subtype', 'voucher_receipt')
            ->firstOrFail();
        $this->assertEquals('reversed', $origEntry->status);
        $this->assertNotNull($origEntry->reversed_entry_id);
    }

    public function test_filters_totals_and_print_screen_work_accurately(): void
    {
        $this->actingAs($this->admin);
        $service = app(VoucherService::class);

        $r = $service->create([
            'type'              => 'receipt',
            'date'              => '2026-06-01',
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->otherRevenueAccount->id,
            'amount'            => 900,
            'description'       => 'إيراد متنوع',
        ]);

        $service->create([
            'type'              => 'payment',
            'date'              => '2026-06-02',
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->rentExpenseAccount->id,
            'amount'            => 250,
            'description'       => 'مصروف إيجار',
        ]);

        $this->get('/general-ledger/vouchers')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('GeneralLedger/Vouchers/Index')
                ->where('summary.total_receipts', 900)
                ->where('summary.total_payments', 250)
                ->where('summary.net_balance', 650)
            );

        $this->get('/general-ledger/vouchers?type=receipt')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('vouchers.data', 1)
                ->where('summary.total_receipts', 900)
                ->where('summary.total_payments', 0)
            );

        $this->get("/general-ledger/vouchers/{$r->id}/print")
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('GeneralLedger/Vouchers/Print')
                ->where('voucher.id', $r->id)
            );
    }
}
