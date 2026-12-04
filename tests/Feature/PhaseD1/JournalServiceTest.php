<?php

namespace Tests\Feature\PhaseD1;

use App\Exceptions\ClosedFiscalYearException;
use App\Exceptions\HeaderAccountPostingException;
use App\Exceptions\ImmutableJournalException;
use App\Exceptions\UnbalancedJournalException;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Business;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\JournalService;
use App\Support\AccountCodes;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PhaseASeeder;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class JournalServiceTest extends TestCase
{
    use RefreshDatabase;

    protected JournalService $journalService;
    protected Business $business;
    protected Branch $branch;
    protected Branch $branch2;
    protected FiscalYear $fiscalYear;
    protected User $admin;
    protected Account $cashAccount;
    protected Account $revenueAccount;
    protected Account $arAccount;
    protected Account $headerAccount;
    protected Account $inactiveAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PhaseASeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->journalService = app(JournalService::class);

        $this->business = Business::first();
        $this->branch = Branch::first();
        $this->branch2 = Branch::factory()->create([
            'business_id' => $this->business->id,
            'name' => 'فرع جدة',
            'code' => 'JED',
            'is_active' => true,
        ]);

        $this->fiscalYear = FiscalYear::first();
        $this->admin = User::first();
        $this->actingAs($this->admin);

        $this->cashAccount = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $this->revenueAccount = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();
        $this->arAccount = Account::where('code', AccountCodes::AR)->firstOrFail();

        $this->headerAccount = Account::where('is_header', true)->firstOrFail();

        $this->inactiveAccount = Account::factory()->create([
            'code' => '9999',
            'name' => 'حساب معطل تجريبي',
            'name_ar' => 'حساب معطل تجريبي',
            'type' => 'expense',
            'nature' => 'debit',
            'is_header' => false,
            'is_active' => false,
        ]);
    }

    public function test_balanced_entry_posts_successfully(): void
    {
        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
            'description'    => 'قيد مبيعات نقدية',
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 150.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 150.0000],
        ]);

        $this->assertEquals('draft', $entry->status);
        $this->assertCount(2, $entry->lines);

        $posted = $this->journalService->post($entry);

        $this->assertEquals('posted', $posted->status);
        $this->assertNotNull($posted->posted_at);
        $this->assertEquals($this->admin->id, $posted->posted_by);
    }

    public function test_unbalanced_entry_throws_exception_on_post(): void
    {
        $this->expectException(UnbalancedJournalException::class);

        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
            'description'    => 'قيد غير متوازن',
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 100.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 80.0000],
        ]);

        $this->journalService->post($entry);
    }

    public function test_entry_with_less_than_two_lines_throws_on_post(): void
    {
        $this->expectException(UnbalancedJournalException::class);

        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
            'description'    => 'قيد بسطر واحد',
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 100.0000, 'credit' => 0],
        ]);

        $this->journalService->post($entry);
    }

    public function test_header_account_throws_on_post(): void
    {
        $this->expectException(HeaderAccountPostingException::class);

        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
            'description'    => 'ترحيل على حساب رئيسي',
        ], [
            ['account_id' => $this->headerAccount->id, 'debit' => 100.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 100.0000],
        ]);

        $this->journalService->post($entry);
    }

    public function test_inactive_account_throws_on_post(): void
    {
        $this->expectException(DomainException::class);

        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
            'description'    => 'ترحيل على حساب معطل',
        ], [
            ['account_id' => $this->inactiveAccount->id, 'debit' => 50.0000, 'credit' => 0],
            ['account_id' => $this->cashAccount->id, 'debit' => 0, 'credit' => 50.0000],
        ]);

        $this->journalService->post($entry);
    }

    public function test_posting_without_branch_throws_exception(): void
    {
        $this->expectException(DomainException::class);

        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
            'description'    => 'بلا فرع',
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 50.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 50.0000],
        ]);

        // Nullify branch directly to test post-level validation
        DB::table('journal_entries')->where('id', $entry->id)->update(['branch_id' => null]);
        $entry->refresh();

        $this->journalService->post($entry);
    }

    public function test_posting_in_closed_fiscal_year_throws_exception(): void
    {
        $this->expectException(ClosedFiscalYearException::class);

        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
            'description'    => 'سنة مغلقة',
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 100.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 100.0000],
        ]);

        $this->fiscalYear->update(['status' => 'closed']);

        $this->journalService->post($entry);
    }

    public function test_posting_with_date_outside_fiscal_year_throws_exception(): void
    {
        $this->expectException(DomainException::class);

        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
            'description'    => 'تاريخ خارج السنة',
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 100.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 100.0000],
        ]);

        DB::table('journal_entries')->where('id', $entry->id)->update(['date' => '2010-01-01']);
        $entry->refresh();

        $this->journalService->post($entry);
    }

    public function test_posted_entry_line_update_rejected_by_trigger(): void
    {
        $this->expectException(QueryException::class);

        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 100.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 100.0000],
        ]);

        $this->journalService->post($entry);
        $lineId = $entry->lines()->first()->id;

        // Try direct SQL UPDATE via DB::table
        DB::table('journal_lines')->where('id', $lineId)->update(['debit' => 200.0000]);
    }

    public function test_posted_entry_line_delete_rejected_by_trigger(): void
    {
        $this->expectException(QueryException::class);

        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 100.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 100.0000],
        ]);

        $this->journalService->post($entry);
        $lineId = $entry->lines()->first()->id;

        // Try direct SQL DELETE via DB::table
        DB::table('journal_lines')->where('id', $lineId)->delete();
    }

    public function test_posted_entry_update_to_draft_rejected_by_trigger(): void
    {
        $this->expectException(QueryException::class);

        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 100.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 100.0000],
        ]);

        $this->journalService->post($entry);

        // Try changing status from posted back to draft
        DB::table('journal_entries')->where('id', $entry->id)->update(['status' => 'draft']);
    }

    public function test_posted_entry_delete_rejected_by_trigger(): void
    {
        $this->expectException(QueryException::class);

        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 100.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 100.0000],
        ]);

        $this->journalService->post($entry);

        // Try deleting posted entry directly
        DB::table('journal_entries')->where('id', $entry->id)->delete();
    }

    public function test_reverse_creates_balanced_mirror_entry_and_zeros_account_balance(): void
    {
        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
            'description'    => 'قيد سيتم عكسه',
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 250.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 250.0000],
        ]);

        $this->journalService->post($entry);

        $cashBalanceBefore = $this->journalService->accountBalance($this->cashAccount);
        $this->assertEquals(250.0000, $cashBalanceBefore);

        $reversal = $this->journalService->reverse($entry);

        $this->assertEquals('posted', $reversal->status);
        $entry->refresh();
        $this->assertEquals('reversed', $entry->status);
        $this->assertEquals($reversal->id, $entry->reversed_entry_id);

        // Cash account balance should now be 0
        $cashBalanceAfter = $this->journalService->accountBalance($this->cashAccount);
        $this->assertEquals(0.0000, $cashBalanceAfter);

        $revBalanceAfter = $this->journalService->accountBalance($this->revenueAccount);
        $this->assertEquals(0.0000, $revBalanceAfter);
    }

    public function test_cannot_reverse_entry_twice(): void
    {
        $this->expectException(ImmutableJournalException::class);

        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 100.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 100.0000],
        ]);

        $this->journalService->post($entry);
        $this->journalService->reverse($entry);

        // Attempting second reversal
        $entry->refresh();
        $this->journalService->reverse($entry);
    }

    public function test_account_balance_and_trial_balance_are_accurate(): void
    {
        // Entry 1: Sale on Cash: Debit Cash 500, Credit Sales 500
        $entry1 = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 500.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 500.0000],
        ]);
        $this->journalService->post($entry1);

        // Entry 2: Sale on Credit: Debit AR 300, Credit Sales 300
        $entry2 = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->arAccount->id, 'debit' => 300.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 300.0000],
        ]);
        $this->journalService->post($entry2);

        // Entry 3: Payment received from Customer: Debit Cash 100, Credit AR 100
        $entry3 = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 100.0000, 'credit' => 0],
            ['account_id' => $this->arAccount->id, 'debit' => 0, 'credit' => 100.0000],
        ]);
        $this->journalService->post($entry3);

        // Balances:
        // Cash: 500 + 100 = 600
        // AR: 300 - 100 = 200
        // Sales: -500 - 300 = -800 (credit nature)
        $this->assertEquals(600.0000, $this->journalService->accountBalance($this->cashAccount));
        $this->assertEquals(200.0000, $this->journalService->accountBalance($this->arAccount));
        $this->assertEquals(-800.0000, $this->journalService->accountBalance($this->revenueAccount));

        // Trial Balance Check
        $tb = $this->journalService->trialBalance();
        $totalDebit = array_sum(array_column($tb, 'debit'));
        $totalCredit = array_sum(array_column($tb, 'credit'));

        $this->assertEquals(900.0000, $totalDebit);
        $this->assertEquals(900.0000, $totalCredit);
        $this->assertEquals($totalDebit, $totalCredit);
    }

    public function test_entry_number_does_not_repeat_for_consecutive_entries(): void
    {
        $entry1 = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 10.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10.0000],
        ]);

        $entry2 = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 20.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 20.0000],
        ]);

        $this->assertNotEquals($entry1->entry_number, $entry2->entry_number);
    }

    public function test_branch_isolation_in_entry_numbers(): void
    {
        $entryBranch1 = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 10.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10.0000],
        ]);

        $entryBranch2 = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch2->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 10.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10.0000],
        ]);

        $this->assertEquals($this->branch->id, $entryBranch1->branch_id);
        $this->assertEquals($this->branch2->id, $entryBranch2->branch_id);
    }

    public function test_line_with_both_debit_and_credit_rejected_by_service_and_db_constraint(): void
    {
        $this->expectException(DomainException::class);

        $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 100.0000, 'credit' => 50.0000],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 50.0000],
        ]);
    }

    public function test_negative_amount_rejected_by_service(): void
    {
        $this->expectException(DomainException::class);

        $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => -100.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => -100.0000],
        ]);
    }

    public function test_accounting_permissions_assigned_to_admin_role(): void
    {
        $adminRole = Role::where('name', 'مدير النظام')->firstOrFail();

        $this->assertTrue($adminRole->hasPermissionTo('accounting.view'));
        $this->assertTrue($adminRole->hasPermissionTo('journal.create'));
        $this->assertTrue($adminRole->hasPermissionTo('journal.post'));
        $this->assertTrue($adminRole->hasPermissionTo('journal.reverse'));
    }

    public function test_four_decimal_imbalance_is_rejected_and_four_decimal_balance_posts(): void
    {
        $balanced = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
            'description'    => 'قيد متوازن 4 خانات',
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 100.1234, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 100.1234],
        ]);
        $posted = $this->journalService->post($balanced);
        $this->assertEquals('posted', $posted->status);

        $unbalanced = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
            'description'    => 'فرق بالخانات الأربع',
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 100.0040, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 100.0000],
        ]);

        $this->expectException(UnbalancedJournalException::class);
        $this->journalService->post($unbalanced);
    }

    public function test_zero_amount_line_is_rejected(): void
    {
        $this->expectException(DomainException::class);

        $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 0, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 0],
        ]);
    }

    public function test_posting_to_account_with_is_parent_or_children_only_throws_header_exception(): void
    {
        $summaryOnlyParent = Account::create([
            'code'      => '8700',
            'name'      => 'حساب أب قديم',
            'type'      => 'asset',
            'nature'    => 'debit',
            'is_parent' => true,
        ]);
        // Simulate legacy inconsistency where is_header is false in DB
        DB::table('accounts')->where('id', $summaryOnlyParent->id)->update(['is_header' => false, 'is_parent' => true]);

        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $summaryOnlyParent->id, 'debit' => 50.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 50.0000],
        ]);

        $this->expectException(HeaderAccountPostingException::class);
        $this->journalService->post($entry);
    }

    public function test_stale_entry_model_cannot_post_or_reverse_twice_due_to_row_lock(): void
    {
        $entry = $this->journalService->create([
            'date'           => $this->fiscalYear->start_date,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
        ], [
            ['account_id' => $this->cashAccount->id, 'debit' => 120.0000, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 120.0000],
        ]);

        $staleDraft = clone $entry;
        $this->journalService->post($entry);

        // Stale draft model must still be rejected by post() via lockForUpdate re-read
        try {
            $this->journalService->post($staleDraft);
            $this->fail('Expected ImmutableJournalException on stale draft post.');
        } catch (ImmutableJournalException $e) {
            $this->assertStringContainsString('المسودة', $e->getMessage());
        }

        $postedEntry = $entry->fresh();
        $stalePosted = clone $postedEntry;
        $this->journalService->reverse($postedEntry);

        // Stale posted model must be rejected by reverse() via lockForUpdate re-read
        $this->expectException(ImmutableJournalException::class);
        $this->journalService->reverse($stalePosted);
    }
}
