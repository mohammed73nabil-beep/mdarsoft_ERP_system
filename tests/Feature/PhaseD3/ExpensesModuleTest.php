<?php

namespace Tests\Feature\PhaseD3;

use App\Exceptions\ClosedFiscalYearException;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\PaymentMethod;
use App\Models\Tax;
use App\Models\Treasury;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\ExpenseService;
use App\Services\JournalService;
use App\Support\AccountCodes;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PhaseASeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExpensesModuleTest extends TestCase
{
    use RefreshDatabase;

    protected Business $business;
    protected Branch $branch1;
    protected Branch $branch2;
    protected FiscalYear $fiscalYear;
    protected User $admin;
    protected Treasury $treasury1;
    protected BankAccount $bank1;
    protected PaymentMethod $cashMethod;
    protected PaymentMethod $bankMethod;
    protected Account $cashAccount;
    protected Account $bankGlAccount;
    protected Account $rentExpenseAccount;
    protected Account $inputTaxAccount;
    protected Tax $vatTax;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PhaseASeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->business   = Business::firstOrFail();
        $this->branch1    = Branch::firstOrFail();
        $this->branch2    = Branch::factory()->create([
            'business_id' => $this->business->id,
            'name'        => 'فرع جدة',
            'code'        => 'JED',
            'is_active'   => true,
        ]);

        $this->fiscalYear = FiscalYear::firstOrFail();

        $this->admin = User::factory()->create([
            'branch_id' => $this->branch1->id,
            'is_active' => true,
        ]);
        $this->admin->assignRole(Role::where('name', 'مدير النظام')->firstOrFail());

        $this->cashAccount        = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $this->bankGlAccount      = Account::where('code', AccountCodes::BANK)->firstOrFail();
        $this->rentExpenseAccount = Account::where('code', '5210')->firstOrFail();
        $this->inputTaxAccount    = Account::where('code', AccountCodes::INPUT_TAX)->firstOrFail();

        $this->treasury1 = Treasury::where('branch_id', $this->branch1->id)->first()
            ?? Treasury::create([
                'branch_id'  => $this->branch1->id,
                'name'       => 'الخزينة الرئيسية',
                'account_id' => $this->cashAccount->id,
                'is_default' => true,
                'is_active'  => true,
            ]);

        $this->bank1 = BankAccount::create([
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'البنك الأهلي',
            'account_number' => 'SA1234567890',
            'account_id'     => $this->bankGlAccount->id,
            'is_active'      => true,
        ]);

        $this->cashMethod = PaymentMethod::where('type', 'cash')->firstOrFail();
        $this->bankMethod = PaymentMethod::where('type', 'bank')->firstOrFail();

        $this->vatTax = Tax::create([
            'name'       => 'ضريبة القيمة المضافة 15%',
            'rate'       => 15.00,
            'type'       => 'percentage',
            'tax_type'   => 'vat_input',
            'account_id' => $this->inputTaxAccount->id,
            'is_active'  => true,
        ]);

        // Seed opening cash & bank balance so expenses have sufficient funds
        $journalService = app(JournalService::class);
        $openingAccount = Account::where('code', AccountCodes::OPENING_BALANCES)->firstOrFail();
        $entry = $journalService->create([
            'date'           => $this->fiscalYear->start_date->format('Y-m-d'),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'description'    => 'رصيد افتتاحي للاختبار',
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 10000, 'credit' => 0],
            ['account_id' => $this->bankGlAccount->id, 'debit' => 10000, 'credit' => 0],
            ['account_id' => $openingAccount->id, 'debit' => 0, 'credit' => 20000],
        ]);
        $journalService->post($entry);
    }

    public function test_expense_categories_crud_and_delete_protection(): void
    {
        $this->actingAs($this->admin);

        // Create
        $res = $this->post('/expenses/categories', [
            'name'       => 'إيجارات وفروع',
            'account_id' => $this->rentExpenseAccount->id,
            'is_active'  => true,
        ]);
        $res->assertRedirect();
        $category = ExpenseCategory::where('name', 'إيجارات وفروع')->firstOrFail();

        // Update
        $this->put("/expenses/categories/{$category->id}", [
            'name'       => 'إيجارات محدثة',
            'account_id' => $this->rentExpenseAccount->id,
            'is_active'  => true,
        ])->assertRedirect();
        $this->assertSame('إيجارات محدثة', $category->fresh()->name);

        // Link an expense -> delete must be blocked
        app(ExpenseService::class)->create([
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'category_id'       => $category->id,
            'date'              => $this->fiscalYear->start_date->format('Y-m-d'),
            'total_amount'      => '100.00',
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
        ]);

        $this->delete("/expenses/categories/{$category->id}")
            ->assertSessionHasErrors('error');
        $this->assertDatabaseHas('expense_categories', ['id' => $category->id]);
    }

    public function test_expense_creation_with_tax_and_balanced_journal_entry_and_idempotency(): void
    {
        $this->actingAs($this->admin);

        $category = ExpenseCategory::create([
            'name'       => 'إيجار المقر',
            'account_id' => $this->rentExpenseAccount->id,
            'is_active'  => true,
        ]);

        $this->post('/expenses', [
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'category_id'       => $category->id,
            'date'              => $this->fiscalYear->start_date->format('Y-m-d'),
            'total_amount'      => '115.00',
            'tax_id'            => $this->vatTax->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'reference'         => 'REF-100',
            'notes'             => 'إيجار شهري',
        ])->assertRedirect('/expenses/list');

        $expense = Expense::firstOrFail();
        $this->assertSame('100.0000', (string) $expense->amount);
        $this->assertSame('15.0000', (string) $expense->tax_amount);
        $this->assertSame('115.0000', (string) $expense->total_amount);
        $this->assertStringStartsWith('EXP-', $expense->expense_number);

        // Verify balanced journal entry
        $entry = JournalEntry::where('journalable_type', 'Expense')
            ->where('journalable_id', $expense->id)
            ->firstOrFail();

        $this->assertSame('posted', $entry->status);
        $this->assertSame(3, $entry->lines()->count());

        $debitSum  = $entry->lines()->sum('debit');
        $creditSum = $entry->lines()->sum('credit');
        $this->assertEquals(115.0, (float) $debitSum);
        $this->assertEquals(115.0, (float) $creditSum);

        // Idempotency: calling postExpense & post again does not duplicate
        $entryAgain = app(AccountingService::class)->postExpense($expense);
        $this->assertSame($entry->id, $entryAgain->id);
        $this->assertSame(1, JournalEntry::where('journalable_type', 'Expense')->where('journalable_id', $expense->id)->count());
    }

    public function test_unposted_expense_can_be_edited_and_later_posted_while_posted_is_protected(): void
    {
        $this->actingAs($this->admin);

        $category = ExpenseCategory::create([
            'name'       => 'نثريات عامة',
            'account_id' => null,
            'is_active'  => true,
        ]);

        $service = app(ExpenseService::class);
        $expense = $service->create([
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'category_id'       => $category->id,
            'date'              => $this->fiscalYear->start_date->format('Y-m-d'),
            'total_amount'      => '200.00',
            'payment_method_id' => $this->bankMethod->id,
            'bank_account_id'   => $this->bank1->id,
            'notes'             => 'قبل التعديل',
        ]);

        $this->assertFalse($expense->hasPostedJournalEntry());

        // Edit unposted expense
        $this->put("/expenses/{$expense->id}", [
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'category_id'       => $category->id,
            'date'              => $this->fiscalYear->start_date->format('Y-m-d'),
            'total_amount'      => '250.00',
            'payment_method_id' => $this->bankMethod->id,
            'bank_account_id'   => $this->bank1->id,
            'notes'             => 'بعد التعديل',
        ])->assertRedirect('/expenses/list');

        $expense->refresh();
        $this->assertSame('250.0000', (string) $expense->total_amount);

        // Link account to category and post
        $category->update(['account_id' => $this->rentExpenseAccount->id]);
        $this->post("/expenses/{$expense->id}/post")->assertRedirect();
        $this->assertTrue($expense->fresh()->hasPostedJournalEntry());

        // Direct update/delete on posted expense must fail
        $this->expectException(DomainException::class);
        $expense->update(['notes' => 'محاولة تعديل']);
    }

    public function test_deleting_posted_expense_reverses_journal_entry_and_soft_deletes(): void
    {
        $this->actingAs($this->admin);

        $category = ExpenseCategory::create([
            'name'       => 'صيانة',
            'account_id' => $this->rentExpenseAccount->id,
            'is_active'  => true,
        ]);

        $expense = app(ExpenseService::class)->create([
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'category_id'       => $category->id,
            'date'              => $this->fiscalYear->start_date->format('Y-m-d'),
            'total_amount'      => '300.00',
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
        ]);

        $this->delete("/expenses/{$expense->id}")->assertRedirect('/expenses/list');

        $this->assertSoftDeleted('expenses', ['id' => $expense->id]);
        $originalEntry = JournalEntry::where('journalable_type', 'Expense')
            ->where('journalable_id', $expense->id)
            ->orderBy('id')
            ->firstOrFail();
        $this->assertSame('reversed', $originalEntry->status);
        $this->assertSame(2, JournalEntry::where('journalable_type', 'Expense')->where('journalable_id', $expense->id)->count());
    }

    public function test_closed_fiscal_year_and_atomic_rollback_on_insufficient_balance(): void
    {
        $this->actingAs($this->admin);

        $category = ExpenseCategory::create([
            'name'       => 'كهرباء',
            'account_id' => $this->rentExpenseAccount->id,
            'is_active'  => true,
        ]);

        // Insufficient balance -> atomic rollback (no expense created)
        $this->post('/expenses', [
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'category_id'       => $category->id,
            'date'              => $this->fiscalYear->start_date->format('Y-m-d'),
            'total_amount'      => '999999.00',
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
        ])->assertSessionHasErrors('error');

        $this->assertSame(0, Expense::count());

        // Closed fiscal year
        $this->fiscalYear->update(['status' => 'closed']);
        $this->expectException(ClosedFiscalYearException::class);
        app(ExpenseService::class)->create([
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'category_id'       => $category->id,
            'date'              => $this->fiscalYear->start_date->format('Y-m-d'),
            'total_amount'      => '50.00',
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
        ]);
    }

    public function test_branch_isolation_permissions_search_print_and_csv_export(): void
    {
        $category = ExpenseCategory::create([
            'name'       => 'ضيافة',
            'account_id' => $this->rentExpenseAccount->id,
            'is_active'  => true,
        ]);

        $this->actingAs($this->admin);
        $expense = app(ExpenseService::class)->create([
            'branch_id'         => $this->branch1->id,
            'fiscal_year_id'    => $this->fiscalYear->id,
            'category_id'       => $category->id,
            'date'              => $this->fiscalYear->start_date->format('Y-m-d'),
            'total_amount'      => '50.00',
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'notes'             => '=SUM(A1:A2) ضيافة',
        ]);

        // Branch 2 user cannot view branch 1 expense
        $branch2User = User::factory()->create(['branch_id' => $this->branch2->id, 'is_active' => true]);
        $branch2User->givePermissionTo(['expenses.view', 'expenses.list.view', 'expenses.print']);

        $branch2Res = $this->actingAs($branch2User)->get("/expenses/{$expense->id}");
        $this->assertTrue(in_array($branch2Res->status(), [403, 404], true));
        $this->actingAs($branch2User)->get('/expenses/list')->assertStatus(200);

        // Unauthorized user gets 403
        $noPermUser = User::factory()->create(['branch_id' => $this->branch1->id, 'is_active' => true]);
        $this->actingAs($noPermUser)->get('/expenses/list')->assertStatus(403);

        // Admin can search, print, and export CSV safely
        $this->actingAs($this->admin)->get('/expenses/list?search=ضيافة')->assertStatus(200);
        $this->actingAs($this->admin)->get("/expenses/{$expense->id}/print")->assertStatus(200);

        $csvRes = $this->actingAs($this->admin)->get('/expenses/list?export=csv');
        $csvRes->assertStatus(200);
        $content = $csvRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString("'=SUM(A1:A2)", $content);
    }
}
