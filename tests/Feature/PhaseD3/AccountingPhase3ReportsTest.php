<?php

namespace Tests\Feature\PhaseD3;

use App\Models\Account;
use App\Models\Branch;
use App\Models\Business;
use App\Models\FiscalYear;
use App\Models\User;
use App\Services\FinancialReportService;
use App\Services\JournalService;
use App\Support\AccountCodes;
use Database\Seeders\ChartOfAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use Tests\Traits\CreatesAdminUser;

class AccountingPhase3ReportsTest extends TestCase
{
    use RefreshDatabase, CreatesAdminUser;

    private Business $business;
    private Branch $branch1;
    private Branch $branch2;
    private FiscalYear $fiscalYear;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAdminGate();
        $this->seed(ChartOfAccountsSeeder::class);

        $this->business = Business::factory()->create();
        $this->branch1 = Branch::factory()->create(['business_id' => $this->business->id, 'name' => 'الفرع الرئيسي']);
        $this->branch2 = Branch::factory()->create(['business_id' => $this->business->id, 'name' => 'فرع جدة']);
        $this->fiscalYear = FiscalYear::factory()->create([
            'business_id' => $this->business->id,
            'name'        => '2026',
            'status'      => 'open',
            'start_date'  => now()->startOfYear()->toDateString(),
            'end_date'    => now()->endOfYear()->toDateString(),
        ]);

        $this->admin = $this->createAdminUser();
    }

    public function test_ledger_trial_balance_income_statement_and_balance_sheet_consistency(): void
    {
        $cash = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $rev  = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();
        $rent = Account::where('code', '5210')->firstOrFail();

        $journal = app(JournalService::class);

        // Posted revenue: +1000
        $e1 = $journal->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cash->id, 'debit' => 1000, 'credit' => 0],
            ['account_id' => $rev->id, 'debit' => 0, 'credit' => 1000],
        ]);
        $journal->post($e1);

        // Posted expense: -300
        $e2 = $journal->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $rent->id, 'debit' => 300, 'credit' => 0],
            ['account_id' => $cash->id, 'debit' => 0, 'credit' => 300],
        ]);
        $journal->post($e2);

        // Draft entry (must be excluded from all reports!)
        $journal->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cash->id, 'debit' => 5000, 'credit' => 0],
            ['account_id' => $rev->id, 'debit' => 0, 'credit' => 5000],
        ]);

        $svc = app(FinancialReportService::class);

        // 1. General Ledger
        $ledger = $svc->generalLedger($cash->id, now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString(), $this->branch1->id);
        $this->assertEquals(700.0, $ledger['closing_balance']);
        $this->assertCount(2, $ledger['rows']);

        // 2. Trial Balance
        $tb = $svc->trialBalance(now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString(), $this->branch1->id);
        $this->assertTrue($tb['is_balanced']);
        $this->assertEquals(1300.0, $tb['totals']['period_debit']);
        $this->assertEquals(1300.0, $tb['totals']['period_credit']);

        // 3. Income Statement
        $is = $svc->incomeStatement(now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString(), $this->branch1->id);
        $this->assertEquals(700.0, $is['net_profit']);

        // 4. Balance Sheet equation
        $bs = $svc->balanceSheet(now()->toDateString(), $this->branch1->id);
        $this->assertTrue($bs['is_balanced']);
        $this->assertEquals(700.0, $bs['assets']);
        $this->assertEquals(700.0, $bs['liabilities_and_equity']);

        // 5. HTTP routes & permissions
        $unauth = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->actingAs($unauth)->get('/accounting/reports')->assertStatus(403);

        $this->actingAs($this->admin)->get('/accounting/reports')->assertStatus(200);
        $this->actingAs($this->admin)->get('/accounting/reports/ledger')->assertStatus(200);
        $this->actingAs($this->admin)->get('/accounting/reports/trial-balance')->assertStatus(200);
        $this->actingAs($this->admin)->get('/accounting/reports/income-statement')->assertStatus(200);
        $this->actingAs($this->admin)->get('/accounting/reports/balance-sheet')->assertStatus(200);
        $this->actingAs($this->admin)->get('/accounting/reports/cash-flow')->assertStatus(200);
    }

    public function test_statement_builder_prevents_duplicate_accounts_and_evaluates_formulas(): void
    {
        $rev  = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();
        $rent = Account::where('code', '5210')->firstOrFail();

        // Duplicate account in two items -> rejected
        $this->actingAs($this->admin)
            ->post('/accounting/reports/builder', [
                'statement_type' => 'income_statement',
                'items'          => [
                    ['name' => 'بند 1', 'item_type' => 'accounts', 'account_ids' => [$rev->id]],
                    ['name' => 'بند 2', 'item_type' => 'accounts', 'account_ids' => [$rev->id]],
                ],
            ])
            ->assertSessionHasErrors('error');

        // Valid builder with formula
        $this->actingAs($this->admin)
            ->post('/accounting/reports/builder', [
                'statement_type' => 'income_statement',
                'items'          => [
                    ['name' => 'إيرادات', 'item_type' => 'accounts', 'account_ids' => [$rev->id]],
                    ['name' => 'إيجار', 'item_type' => 'accounts', 'account_ids' => [$rent->id]],
                    ['name' => 'صافي', 'item_type' => 'formula', 'formula_json' => [
                        ['ref_index' => 0, 'operator' => '+'],
                        ['ref_index' => 1, 'operator' => '-'],
                    ]],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Header account in builder -> rejected
        $header = Account::where('code', '4')->firstOrFail();
        $this->actingAs($this->admin)
            ->post('/accounting/reports/builder', [
                'statement_type' => 'income_statement',
                'items'          => [
                    ['name' => 'بند تجميعي', 'item_type' => 'accounts', 'account_ids' => [$header->id]],
                ],
            ])
            ->assertSessionHasErrors('error');
    }

    public function test_reversed_entries_branch_isolation_and_opening_balance_in_reports(): void
    {
        $cash = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $rev  = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();
        $opening = Account::where('code', AccountCodes::OPENING_BALANCES)->firstOrFail();
        $journal = app(JournalService::class);

        // Opening balance in branch1 before period: +500
        $ob = $journal->create([
            'date'           => now()->startOfYear()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'entry_subtype'  => 'opening_balance',
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cash->id, 'debit' => 500, 'credit' => 0],
            ['account_id' => $opening->id, 'debit' => 0, 'credit' => 500],
        ]);
        $journal->post($ob);

        // Posted & reversed entry in branch1: +200 then reversed (-200) -> net 0
        $e1 = $journal->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cash->id, 'debit' => 200, 'credit' => 0],
            ['account_id' => $rev->id, 'debit' => 0, 'credit' => 200],
        ]);
        $journal->post($e1);
        $journal->reverse($e1, 'عكس اختبار');

        // Entry in branch2: +900 (must not leak into branch1)
        $e2 = $journal->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch2->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cash->id, 'debit' => 900, 'credit' => 0],
            ['account_id' => $rev->id, 'debit' => 0, 'credit' => 900],
        ]);
        $journal->post($e2);

        $svc = app(FinancialReportService::class);
        $ledgerB1 = $svc->generalLedger($cash->id, now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString(), $this->branch1->id);
        $this->assertEquals(500.0, $ledgerB1['closing_balance']);

        $tbB1 = $svc->trialBalance(now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString(), $this->branch1->id);
        $this->assertTrue($tbB1['is_balanced']);

        $cfB1 = $svc->cashFlow(now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString(), $this->branch1->id);
        $this->assertEquals(500.0, $cfB1['closing_balance']);
    }

    public function test_audit014_reverse_outside_today_fiscal_year_and_custom_balance_sheet_with_formula(): void
    {
        $cash = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $rev  = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();
        $ap   = Account::where('code', AccountCodes::AP)->firstOrFail();
        $journal = app(JournalService::class);

        // Open fiscal year in 2024 (where now() is outside its date range)
        $oldOpenFy = FiscalYear::factory()->create([
            'business_id' => $this->fiscalYear->business_id,
            'name'        => '2024',
            'start_date'  => '2024-01-01',
            'end_date'    => '2024-12-31',
            'status'      => 'open',
        ]);

        $entry2024 = $journal->create([
            'date'           => '2024-06-15',
            'fiscal_year_id' => $oldOpenFy->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cash->id, 'debit' => 300, 'credit' => 0],
            ['account_id' => $rev->id, 'debit' => 0, 'credit' => 300],
        ]);
        $journal->post($entry2024);

        $reversed2024 = $journal->reverse($entry2024, 'عكس سنة مفتوحة سابقة');
        $this->assertSame('posted', $reversed2024->status);
        $this->assertSame('2024-06-15', $reversed2024->date->format('Y-m-d'));

        // Custom balance_sheet items + formula in FinancialReportService::balanceSheet()
        $currentEntry = $journal->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cash->id, 'debit' => 1000, 'credit' => 0],
            ['account_id' => $ap->id, 'debit' => 0, 'credit' => 400],
            ['account_id' => $rev->id, 'debit' => 0, 'credit' => 600],
        ]);
        $journal->post($currentEntry);

        $this->actingAs($this->admin)->post('/accounting/reports/builder', [
            'statement_type' => 'balance_sheet',
            'items'          => [
                ['name' => 'النقدية', 'item_type' => 'accounts', 'account_ids' => [$cash->id]],
                ['name' => 'الموردون', 'item_type' => 'accounts', 'account_ids' => [$ap->id]],
                [
                    'name'         => 'صافي النقدية بعد الالتزامات',
                    'item_type'    => 'formula',
                    'formula_json' => [
                        ['ref_index' => 0, 'operator' => '+'],
                        ['ref_index' => 1, 'operator' => '-'],
                    ],
                ],
            ],
        ])->assertRedirect();

        $bs = app(FinancialReportService::class)->balanceSheet(now()->toDateString(), $this->branch1->id);
        $this->assertTrue($bs['is_custom']);
        $this->assertCount(3, $bs['items']);
        $this->assertEquals(600.0, $bs['items'][2]['amount']); // 1000 - 400 = 600
    }
}
