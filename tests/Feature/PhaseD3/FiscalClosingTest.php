<?php

namespace Tests\Feature\PhaseD3;

use App\Exceptions\ClosedFiscalYearException;
use App\Models\Account;
use App\Models\Branch;
use App\Models\FiscalPeriod;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use App\Services\FiscalPeriodService;
use App\Services\JournalService;
use App\Services\YearEndClosingService;
use App\Support\AccountCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FiscalClosingTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $admin;
    private FiscalYear $year2026;
    private FiscalYear $year2027;
    private Account $cash;
    private Account $sales;
    private Account $rentExpense;
    private Account $retainedEarnings;
    private Account $openingBalances;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'fiscal_periods.view',
            'fiscal_periods.manage',
            'fiscal_years.close',
        ] as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $role = Role::findOrCreate('accountant_closing', 'web');
        $role->syncPermissions([
            'fiscal_periods.view',
            'fiscal_periods.manage',
            'fiscal_years.close',
        ]);

        $business = \App\Models\Business::create([
            'name' => 'شركة الاختبار',
            'currency_code' => 'SAR',
        ]);

        $this->branchA = Branch::create([
            'business_id' => $business->id,
            'code' => 'BR-A',
            'name' => 'الفرع الرئيسي',
            'is_active' => true,
        ]);
        $this->branchB = Branch::create([
            'business_id' => $business->id,
            'code' => 'BR-B',
            'name' => 'فرع جدة',
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create([
            'branch_id' => $this->branchA->id,
        ]);
        $this->admin->assignRole($role);

        $this->year2026 = FiscalYear::create([
            'business_id' => $business->id,
            'name' => '2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'open',
        ]);
        $this->year2027 = FiscalYear::create([
            'business_id' => $business->id,
            'name' => '2027',
            'start_date' => '2027-01-01',
            'end_date' => '2027-12-31',
            'status' => 'open',
        ]);

        $this->cash = Account::firstOrCreate(
            ['code' => AccountCodes::CASH],
            [
                'name' => 'الصندوق الرئيسي',
                'type' => 'asset',
                'normal_balance' => 'debit',
                'level' => 3,
                'is_group' => false,
                'is_active' => true,
            ]
        );
        $this->sales = Account::firstOrCreate(
            ['code' => AccountCodes::SALES_REVENUE],
            [
                'name' => 'إيرادات المبيعات',
                'type' => 'revenue',
                'normal_balance' => 'credit',
                'level' => 3,
                'is_group' => false,
                'is_active' => true,
            ]
        );
        $this->rentExpense = Account::firstOrCreate(
            ['code' => '5210'],
            [
                'name' => 'مصروف الإيجار',
                'type' => 'expense',
                'normal_balance' => 'debit',
                'level' => 3,
                'is_group' => false,
                'is_active' => true,
            ]
        );
        $this->retainedEarnings = Account::firstOrCreate(
            ['code' => AccountCodes::RETAINED_EARNINGS],
            [
                'name' => 'الأرباح المبقاة',
                'type' => 'equity',
                'normal_balance' => 'credit',
                'level' => 3,
                'is_group' => false,
                'is_active' => true,
            ]
        );
        $this->openingBalances = Account::firstOrCreate(
            ['code' => AccountCodes::OPENING_BALANCES],
            [
                'name' => 'الأرصدة الافتتاحية',
                'type' => 'equity',
                'normal_balance' => 'credit',
                'level' => 3,
                'is_group' => false,
                'is_active' => true,
            ]
        );
    }

    public function test_can_generate_monthly_periods_and_close_reopen_period(): void
    {
        $this->actingAs($this->admin)
            ->post("/accounting/closing/years/{$this->year2026->id}/generate-periods")
            ->assertRedirect();

        $this->assertEquals(12, FiscalPeriod::where('fiscal_year_id', $this->year2026->id)->count());

        $jan = FiscalPeriod::where('fiscal_year_id', $this->year2026->id)
            ->orderBy('start_date')
            ->firstOrFail();

        $this->assertEquals('open', $jan->status);

        $this->actingAs($this->admin)
            ->post("/accounting/closing/periods/{$jan->id}/close")
            ->assertRedirect();

        $jan->refresh();
        $this->assertEquals('closed', $jan->status);

        $this->actingAs($this->admin)
            ->post("/accounting/closing/periods/{$jan->id}/reopen")
            ->assertRedirect();

        $jan->refresh();
        $this->assertEquals('open', $jan->status);
    }

    public function test_closed_period_blocks_journal_create_and_post(): void
    {
        $periodService = app(FiscalPeriodService::class);
        $journalService = app(JournalService::class);

        $periodService->generateMonthlyPeriods($this->year2026);
        $jan = FiscalPeriod::where('fiscal_year_id', $this->year2026->id)
            ->orderBy('start_date')
            ->firstOrFail();

        // Create a draft in Jan before closing
        $draft = $journalService->create([
            'branch_id' => $this->branchA->id,
            'fiscal_year_id' => $this->year2026->id,
            'date' => '2026-01-15',
            'description' => 'قيد مسودة',
            'created_by' => $this->admin->id,
        ], [
            ['account_id' => $this->cash->id, 'debit' => '100.00', 'credit' => '0.00'],
            ['account_id' => $this->sales->id, 'debit' => '0.00', 'credit' => '100.00'],
        ]);

        // Closing period with draft must fail
        $this->expectException(\DomainException::class);
        $periodService->closePeriod($jan, $this->admin->id);
    }

    public function test_closed_period_prevents_new_entry_creation(): void
    {
        $periodService = app(FiscalPeriodService::class);
        $journalService = app(JournalService::class);

        $periodService->generateMonthlyPeriods($this->year2026);
        $jan = FiscalPeriod::where('fiscal_year_id', $this->year2026->id)
            ->orderBy('start_date')
            ->firstOrFail();
        $periodService->closePeriod($jan, $this->admin->id);

        $this->expectException(ClosedFiscalYearException::class);
        $journalService->create([
            'branch_id' => $this->branchA->id,
            'fiscal_year_id' => $this->year2026->id,
            'date' => '2026-01-20',
            'description' => 'محاولة قيد في فترة مقفلة',
            'created_by' => $this->admin->id,
        ], [
            ['account_id' => $this->cash->id, 'debit' => '50.00', 'credit' => '0.00'],
            ['account_id' => $this->sales->id, 'debit' => '0.00', 'credit' => '50.00'],
        ]);
    }

    public function test_year_end_closing_zeros_nominal_accounts_and_carries_forward_balances_idempotently(): void
    {
        $journalService = app(JournalService::class);
        $closingService = app(YearEndClosingService::class);

        // Branch A: Sales 1000, Rent 300 => Net Profit 700, Cash = 700
        $jeA1 = $journalService->create([
            'branch_id' => $this->branchA->id,
            'fiscal_year_id' => $this->year2026->id,
            'date' => '2026-05-10',
            'description' => 'مبيعات نقدية فرع أ',
            'created_by' => $this->admin->id,
        ], [
            ['account_id' => $this->cash->id, 'debit' => '1000.00', 'credit' => '0.00'],
            ['account_id' => $this->sales->id, 'debit' => '0.00', 'credit' => '1000.00'],
        ]);
        $journalService->post($jeA1, $this->admin->id);

        $jeA2 = $journalService->create([
            'branch_id' => $this->branchA->id,
            'fiscal_year_id' => $this->year2026->id,
            'date' => '2026-06-10',
            'description' => 'إيجار فرع أ',
            'created_by' => $this->admin->id,
        ], [
            ['account_id' => $this->rentExpense->id, 'debit' => '300.00', 'credit' => '0.00'],
            ['account_id' => $this->cash->id, 'debit' => '0.00', 'credit' => '300.00'],
        ]);
        $journalService->post($jeA2, $this->admin->id);

        // Branch B: Sales 200 => Net Profit 200, Cash = 200
        $jeB1 = $journalService->create([
            'branch_id' => $this->branchB->id,
            'fiscal_year_id' => $this->year2026->id,
            'date' => '2026-07-10',
            'description' => 'مبيعات نقدية فرع ب',
            'created_by' => $this->admin->id,
        ], [
            ['account_id' => $this->cash->id, 'debit' => '200.00', 'credit' => '0.00'],
            ['account_id' => $this->sales->id, 'debit' => '0.00', 'credit' => '200.00'],
        ]);
        $journalService->post($jeB1, $this->admin->id);

        // Close 2026 and carry forward to 2027
        $result = $closingService->closeYear($this->year2026, $this->year2027->id, $this->admin->id);

        $this->year2026->refresh();
        $this->assertEquals('closed', $this->year2026->status);
        $this->assertNotEmpty($result['closing_entries']);
        $this->assertNotEmpty($result['opening_entries']);

        // Verify Branch A closing entry zeroed Sales & Rent into Retained Earnings (700)
        $salesNetA = JournalLine::query()
            ->whereHas('journalEntry', fn ($q) => $q->where('fiscal_year_id', $this->year2026->id)->where('branch_id', $this->branchA->id)->where('status', 'posted'))
            ->where('account_id', $this->sales->id)
            ->selectRaw('COALESCE(SUM(credit),0) - COALESCE(SUM(debit),0) as net')
            ->value('net');
        $this->assertEquals(0.0, (float) $salesNetA);

        $retainedA = JournalLine::query()
            ->whereHas('journalEntry', fn ($q) => $q->where('fiscal_year_id', $this->year2026->id)->where('branch_id', $this->branchA->id)->where('status', 'posted'))
            ->where('account_id', $this->retainedEarnings->id)
            ->selectRaw('COALESCE(SUM(credit),0) - COALESCE(SUM(debit),0) as net')
            ->value('net');
        $this->assertEquals(700.0, (float) $retainedA);

        // Verify Branch A opening balance in 2027 has Cash = 700 and Retained Earnings = 700
        $cash2027A = JournalLine::query()
            ->whereHas('journalEntry', fn ($q) => $q->where('fiscal_year_id', $this->year2027->id)->where('branch_id', $this->branchA->id)->where('status', 'posted'))
            ->where('account_id', $this->cash->id)
            ->selectRaw('COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as net')
            ->value('net');
        $this->assertEquals(700.0, (float) $cash2027A);

        // Verify Branch B opening balance in 2027 has Cash = 200 (branch isolation)
        $cash2027B = JournalLine::query()
            ->whereHas('journalEntry', fn ($q) => $q->where('fiscal_year_id', $this->year2027->id)->where('branch_id', $this->branchB->id)->where('status', 'posted'))
            ->where('account_id', $this->cash->id)
            ->selectRaw('COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as net')
            ->value('net');
        $this->assertEquals(200.0, (float) $cash2027B);

        // Idempotency: reopening and closing again should not duplicate closing/opening entries
        $closingCountBefore = JournalEntry::where('journalable_type', 'FiscalYear')
            ->where('journalable_id', $this->year2026->id)
            ->count();
        $this->year2026->reopen();
        $closingService->closeYear($this->year2026, $this->year2027->id, $this->admin->id);
        $closingCountAfter = JournalEntry::where('journalable_type', 'FiscalYear')
            ->where('journalable_id', $this->year2026->id)
            ->count();

        $this->assertEquals($closingCountBefore, $closingCountAfter);
        $this->assertGreaterThan(0, $closingCountAfter);
    }

    public function test_unauthorized_user_cannot_access_closing_routes(): void
    {
        $noPermUser = User::factory()->create(['branch_id' => $this->branchA->id]);

        $this->actingAs($noPermUser)
            ->get('/accounting/closing')
            ->assertForbidden();

        $this->actingAs($noPermUser)
            ->post("/accounting/closing/years/{$this->year2026->id}/close")
            ->assertForbidden();
    }

    public function test_three_year_closing_prevents_balance_doubling_preserves_opening_3500_and_blocks_closing_reversal(): void
    {
        $businessId = $this->year2026->business_id;
        $year2028 = FiscalYear::create([
            'business_id' => $businessId,
            'name'        => '2028',
            'start_date'  => '2028-01-01',
            'end_date'    => '2028-12-31',
            'status'      => 'open',
        ]);

        $ar = Account::firstOrCreate(['code' => AccountCodes::AR], [
            'name' => 'Accounts Receivable', 'name_ar' => 'العملاء', 'type' => 'asset', 'nature' => 'debit', 'level' => 3, 'is_active' => true,
        ]);
        $inv = Account::firstOrCreate(['code' => AccountCodes::INVENTORY], [
            'name' => 'Inventory', 'name_ar' => 'المخزون', 'type' => 'asset', 'nature' => 'debit', 'level' => 3, 'is_active' => true,
        ]);
        $ap = Account::firstOrCreate(['code' => AccountCodes::AP], [
            'name' => 'Accounts Payable', 'name_ar' => 'الموردون', 'type' => 'liability', 'nature' => 'credit', 'level' => 3, 'is_active' => true,
        ]);
        $cogs = Account::firstOrCreate(['code' => AccountCodes::COGS], [
            'name' => 'COGS', 'name_ar' => 'تكلفة البضاعة المباعة', 'type' => 'expense', 'nature' => 'debit', 'level' => 3, 'is_active' => true,
        ]);

        /** @var JournalService $journalService */
        $journalService = app(JournalService::class);
        /** @var YearEndClosingService $closingService */
        $closingService = app(YearEndClosingService::class);
        /** @var \App\Services\FinancialReportService $reportService */
        $reportService = app(\App\Services\FinancialReportService::class);

        $postEntry = function (string $date, int $fyId, int $branchId, array $lines, array $extra = []) use ($journalService) {
            $e = $journalService->create(array_merge([
                'date'           => $date,
                'fiscal_year_id' => $fyId,
                'branch_id'      => $branchId,
                'description'    => 'اختبار 3 سنوات',
                'created_by'     => $this->admin->id,
            ], $extra), $lines);
            return $journalService->post($e);
        };

        // 1. Initial opening balance (doc_type = opening_balance, entry_subtype = account_opening_balance) MUST remain counted
        $postEntry('2026-01-01', $this->year2026->id, $this->branchA->id, [
            ['account_id' => $this->cash->id, 'debit' => 1000, 'credit' => 0],
            ['account_id' => $this->openingBalances->id, 'debit' => 0, 'credit' => 1000],
        ], ['doc_type' => 'opening_balance', 'entry_subtype' => 'account_opening_balance']);

        $postEntry('2026-01-01', $this->year2026->id, $this->branchB->id, [
            ['account_id' => $this->cash->id, 'debit' => 500, 'credit' => 0],
            ['account_id' => $this->openingBalances->id, 'debit' => 0, 'credit' => 500],
        ], ['doc_type' => 'opening_balance', 'entry_subtype' => 'account_opening_balance']);

        // 2. Year 2026 operations on Branch A
        $postEntry('2026-03-01', $this->year2026->id, $this->branchA->id, [
            ['account_id' => $inv->id, 'debit' => 600, 'credit' => 0],
            ['account_id' => $ap->id, 'debit' => 0, 'credit' => 600],
        ]);
        $postEntry('2026-04-01', $this->year2026->id, $this->branchA->id, [
            ['account_id' => $ap->id, 'debit' => 200, 'credit' => 0],
            ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 200],
        ]);
        $postEntry('2026-05-01', $this->year2026->id, $this->branchA->id, [
            ['account_id' => $ar->id, 'debit' => 500, 'credit' => 0],
            ['account_id' => $this->sales->id, 'debit' => 0, 'credit' => 500],
            ['account_id' => $cogs->id, 'debit' => 300, 'credit' => 0],
            ['account_id' => $inv->id, 'debit' => 0, 'credit' => 300],
        ]);
        $postEntry('2026-06-01', $this->year2026->id, $this->branchA->id, [
            ['account_id' => $this->cash->id, 'debit' => 400, 'credit' => 0],
            ['account_id' => $ar->id, 'debit' => 0, 'credit' => 400],
        ]);
        $postEntry('2026-07-01', $this->year2026->id, $this->branchA->id, [
            ['account_id' => $this->rentExpense->id, 'debit' => 100, 'credit' => 0],
            ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 100],
        ]);

        // Before closing 2026
        $bsBefore = $reportService->balanceSheet('2026-12-31', $this->branchA->id);
        $this->assertTrue($bsBefore['is_balanced']);
        $this->assertEquals(1500.0, $bsBefore['assets']);
        $this->assertEquals(100.0, $bsBefore['net_profit']);

        // 3. Close 2026 -> carry forward to 2027
        $closingService->closeYear($this->year2026, $this->year2027->id, $this->admin->id);

        // Historical income statement for 2026 MUST still show 100 net profit (not zeroed by closing entry)
        $is2026 = $reportService->incomeStatement('2026-01-01', '2026-12-31', $this->branchA->id);
        $this->assertEquals(100.0, $is2026['net_profit']);

        // In 2027-01-01, Branch A Cash = 1100 (NOT 2200), Assets = 1500, Equity = 1100 (1000 + 100 retained earnings)
        $this->assertEquals(1100.0, $journalService->accountBalance($this->cash, null, $this->branchA->id));
        $this->assertEquals(500.0, $journalService->accountBalance($this->cash, null, $this->branchB->id));

        $bs2027Start = $reportService->balanceSheet('2027-01-01', $this->branchA->id);
        $this->assertTrue($bs2027Start['is_balanced']);
        $this->assertEquals(1500.0, $bs2027Start['assets']);
        $this->assertEquals(400.0, $bs2027Start['liabilities']);
        $this->assertEquals(1100.0, $bs2027Start['equity']);
        $this->assertEquals(0.0, $bs2027Start['net_profit']);

        $glCash = $reportService->generalLedger($this->cash->id, '2027-01-01', '2027-12-31', $this->branchA->id);
        $this->assertEquals(1100.0, $glCash['opening_balance']);
        $this->assertEquals(1100.0, $glCash['closing_balance']);

        $tb2027 = $reportService->trialBalance('2027-01-01', '2027-01-01', $this->branchA->id);
        $this->assertTrue($tb2027['is_balanced']);

        // Reversing year_opening_b1 must throw ImmutableJournalException
        $openingEntry2027 = JournalEntry::where('fiscal_year_id', $this->year2027->id)
            ->where('entry_subtype', "year_opening_b{$this->branchA->id}")
            ->firstOrFail();
        $caughtReverseOpening = false;
        try {
            $journalService->reverse($openingEntry2027);
        } catch (\App\Exceptions\ImmutableJournalException) {
            $caughtReverseOpening = true;
        }
        $this->assertTrue($caughtReverseOpening, 'year_opening_b* must not be reversible.');

        // Closing page controller must expose opening_entries for closed 2026
        $this->actingAs($this->admin)
            ->get("/accounting/closing?fiscal_year_id={$this->year2026->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('closingReport.closing_entries', 1)
                ->has('closingReport.opening_entries', 2)
            );

        // 4. Year 2027 operations on Branch A: sell remaining inventory (300) for cash 450, pay cash expense 50 -> profit +100, cash 1500
        $postEntry('2027-05-01', $this->year2027->id, $this->branchA->id, [
            ['account_id' => $this->cash->id, 'debit' => 450, 'credit' => 0],
            ['account_id' => $this->sales->id, 'debit' => 0, 'credit' => 450],
            ['account_id' => $cogs->id, 'debit' => 300, 'credit' => 0],
            ['account_id' => $inv->id, 'debit' => 0, 'credit' => 300],
        ]);
        $postEntry('2027-06-01', $this->year2027->id, $this->branchA->id, [
            ['account_id' => $this->rentExpense->id, 'debit' => 50, 'credit' => 0],
            ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 50],
        ]);

        // 5. Close 2027 -> carry forward to 2028
        $closingService->closeYear($this->year2027, $year2028->id, $this->admin->id);

        // In 2028-01-01, Branch A Cash = 1500 (NOT 2600 or 3000), AR = 100, Inv = 0, Assets = 1600, Equity = 1200 (1000 + 200 RE)
        $this->assertEquals(1500.0, $journalService->accountBalance($this->cash, null, $this->branchA->id));
        $this->assertEquals(100.0, $journalService->accountBalance($ar, null, $this->branchA->id));
        $this->assertEquals(0.0, $journalService->accountBalance($inv, null, $this->branchA->id));
        $this->assertEquals(-400.0, $journalService->accountBalance($ap, null, $this->branchA->id));
        $this->assertEquals(500.0, $journalService->accountBalance($this->cash, null, $this->branchB->id));

        $bs2028Start = $reportService->balanceSheet('2028-01-01', $this->branchA->id);
        $this->assertTrue($bs2028Start['is_balanced']);
        $this->assertEquals(1600.0, $bs2028Start['assets']);
        $this->assertEquals(400.0, $bs2028Start['liabilities']);
        $this->assertEquals(1200.0, $bs2028Start['equity']);
        $this->assertEquals(0.0, $bs2028Start['net_profit']);
    }
}
