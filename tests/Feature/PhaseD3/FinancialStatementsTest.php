<?php

namespace Tests\Feature\PhaseD3;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\Treasury;
use App\Models\User;
use App\Services\BankTransferService;
use App\Services\CheckService;
use App\Services\JournalService;
use App\Services\VoucherService;
use App\Support\AccountCodes;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PhaseASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FinancialStatementsTest extends TestCase
{
    use RefreshDatabase;

    protected Business $business;
    protected Branch $branch1;
    protected Branch $branch2;
    protected FiscalYear $fy1;
    protected User $admin;
    protected Account $cashAccount;
    protected Account $bankAccountGl;
    protected Account $openingAccount;
    protected Account $otherRevenue;
    protected Account $rentExpense;
    protected Treasury $treasury1;
    protected Treasury $treasuryBranch2;
    protected BankAccount $bank1;
    protected BankAccount $bankBranch2;
    protected PaymentMethod $cashMethod;
    protected Contact $customer;
    protected JournalService $journalService;
    protected VoucherService $voucherService;
    protected BankTransferService $transferService;
    protected CheckService $checkService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PhaseASeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->business = Business::firstOrFail();
        $this->branch1  = Branch::firstOrFail();
        $this->branch2  = Branch::factory()->create([
            'business_id' => $this->business->id,
            'name'        => 'فرع جدة',
            'code'        => 'JED',
            'is_active'   => true,
        ]);
        $this->fy1   = FiscalYear::firstOrFail();
        $this->admin = User::where('email', 'admin@erp.local')->first()
            ?? User::factory()->create(['branch_id' => $this->branch1->id]);

        $this->cashAccount    = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $this->bankAccountGl  = Account::where('code', AccountCodes::BANK)->firstOrFail();
        $this->openingAccount = Account::where('code', AccountCodes::OPENING_BALANCES)->firstOrFail();
        $this->otherRevenue   = Account::where('code', AccountCodes::OTHER_REVENUE)->firstOrFail();
        $this->rentExpense    = Account::where('code', '5210')->firstOrFail();

        $this->treasury1 = Treasury::withoutGlobalScopes()->where('branch_id', $this->branch1->id)->firstOrFail();
        $this->treasuryBranch2 = Treasury::create([
            'branch_id'  => $this->branch2->id,
            'name'       => 'خزينة جدة',
            'account_id' => $this->cashAccount->id,
            'is_default' => false,
            'is_active'  => true,
        ]);

        $this->bank1 = BankAccount::create([
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'بنك الراجحي',
            'account_number' => '1110001',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => true,
        ]);
        $this->bankBranch2 = BankAccount::create([
            'branch_id'      => $this->branch2->id,
            'bank_name'      => 'بنك جدة',
            'account_number' => '2220002',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => true,
        ]);

        $this->cashMethod = PaymentMethod::where('type', 'cash')->firstOrFail();
        $this->customer = Contact::create(['type' => 'customer', 'name' => 'عميل كشوف', 'is_active' => true]);

        $this->journalService  = app(JournalService::class);
        $this->voucherService  = app(VoucherService::class);
        $this->transferService = app(BankTransferService::class);
        $this->checkService    = app(CheckService::class);
    }

    private function userWithPerms(array $perms, ?int $branchId = null): User
    {
        $role = Role::create(['name' => 'stmt_role_' . uniqid(), 'guard_name' => 'web']);
        foreach ($perms as $perm) {
            Permission::findOrCreate($perm, 'web');
        }
        $role->syncPermissions($perms);

        $user = User::factory()->create([
            'branch_id' => $branchId ?? $this->branch1->id,
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_statement_permissions_and_branch_isolation(): void
    {
        $noPerms = $this->userWithPerms([]);
        $this->actingAs($noPerms)->get('/general-ledger/treasury/statement')->assertStatus(403);
        $this->actingAs($noPerms)->get('/general-ledger/bank/statement')->assertStatus(403);
        $this->actingAs($noPerms)->get('/general-ledger/reports')->assertStatus(403);

        $b1User = $this->userWithPerms([
            'general_accounts.treasury_statement.view',
            'general_accounts.bank_statement.view',
        ], $this->branch1->id);

        $this->actingAs($b1User)->get('/general-ledger/treasury/statement')->assertStatus(200);
        $this->actingAs($b1User)->get('/general-ledger/bank/statement')->assertStatus(200);
        $this->actingAs($b1User)->get('/general-ledger/reports')->assertStatus(200);

        // Cross-branch treasury/bank statement blocked with 403
        $this->actingAs($b1User)
            ->get("/general-ledger/treasury/statement?treasury_id={$this->treasuryBranch2->id}")
            ->assertStatus(403);

        $this->actingAs($b1User)
            ->get("/general-ledger/bank/statement?bank_account_id={$this->bankBranch2->id}")
            ->assertStatus(403);
    }

    public function test_opening_running_closing_balances_exclude_drafts_and_cancelled_and_avoid_duplicates(): void
    {
        $this->actingAs($this->admin);
        $fyStart = $this->fy1->start_date->format('Y-m-d');
        $d1 = $this->fy1->start_date->copy()->addDays(5)->format('Y-m-d');
        $d2 = $this->fy1->start_date->copy()->addDays(10)->format('Y-m-d');
        $d3 = $this->fy1->start_date->copy()->addDays(12)->format('Y-m-d');

        // 1. Before period: Receipt 5000.0000 on fyStart
        $this->voucherService->create([
            'type'              => 'receipt',
            'date'              => $fyStart,
            'fiscal_year_id'    => $this->fy1->id,
            'branch_id'         => $this->branch1->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->otherRevenue->id,
            'amount'            => 5000.00,
        ]);

        // 2. Inside period [d1..d3]:
        //    - Payment 1200.2500 on d1
        $this->voucherService->create([
            'type'              => 'payment',
            'date'              => $d1,
            'fiscal_year_id'    => $this->fy1->id,
            'branch_id'         => $this->branch1->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->rentExpense->id,
            'amount'            => 1200.25,
        ]);

        //    - Bank Deposit 1500.0000 on d2
        $this->transferService->create([
            'type'               => 'deposit',
            'date'               => $d2,
            'fiscal_year_id'     => $this->fy1->id,
            'branch_id'          => $this->branch1->id,
            'from_treasury_id'   => $this->treasury1->id,
            'to_bank_account_id' => $this->bank1->id,
            'amount'             => 1500.00,
        ]);

        //    - Draft voucher 999 (MUST NOT appear!)
        $this->voucherService->create([
            'type'              => 'receipt',
            'date'              => $d2,
            'fiscal_year_id'    => $this->fy1->id,
            'branch_id'         => $this->branch1->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->otherRevenue->id,
            'amount'            => 999.00,
        ], postImmediately: false);

        //    - Cancelled voucher 300 (nets to 0 in GL, excluded from Receipts&Payments report)
        $toCancel = $this->voucherService->create([
            'type'              => 'receipt',
            'date'              => $d3,
            'fiscal_year_id'    => $this->fy1->id,
            'branch_id'         => $this->branch1->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->otherRevenue->id,
            'amount'            => 300.00,
        ]);
        $this->voucherService->cancel($toCancel);

        $dEnd = now()->format('Y-m-d');

        // Treasury Statement for [d1..d3] strictly before reversal date (today):
        $this->get("/general-ledger/treasury/statement?treasury_id={$this->treasury1->id}&date_from={$d1}&date_to={$d3}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('GeneralLedger/Statements/TreasuryStatement')
                ->where('statement.opening_balance', '5000.0000')
                ->where('statement.closing_balance', '2599.7500')
                ->has('statement.rows', 3)
            );

        // Treasury Statement for [d1..today] includes the reversal entry and nets to 2299.7500:
        $this->get("/general-ledger/treasury/statement?treasury_id={$this->treasury1->id}&date_from={$d1}&date_to={$dEnd}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('GeneralLedger/Statements/TreasuryStatement')
                ->where('statement.opening_balance', '5000.0000')
                ->where('statement.closing_balance', '2299.7500')
                ->has('statement.rows', 4)
            );

        // Bank Statement for [d1..d3]:
        // Opening = 0.0000, Deposit = +1500.0000, Closing = 1500.0000
        $this->get("/general-ledger/bank/statement?bank_account_id={$this->bank1->id}&date_from={$d1}&date_to={$d3}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('GeneralLedger/Statements/BankStatement')
                ->where('statement.opening_balance', '0.0000')
                ->where('statement.closing_balance', '1500.0000')
                ->has('statement.rows', 1)
            );

        // Reports hub: Receipts & Payments in [d1..dEnd] only has the 1 posted payment (1200.2500), NOT draft 999 or cancelled 300
        $this->get("/general-ledger/reports?tab=receipts_payments&date_from={$d1}&date_to={$dEnd}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('GeneralLedger/Statements/Reports')
                ->has('receiptsPayments.rows', 1)
                ->where('receiptsPayments.total_payments', '1200.2500')
                ->where('receiptsPayments.total_receipts', '0.0000')
                ->where('treasuryBalances.total_balance', '2299.7500')
                ->where('bankBalances.total_balance', '1500.0000')
            );
    }

    public function test_csv_and_excel_exports_stream_with_utf8_bom_and_sanitization(): void
    {
        $this->actingAs($this->admin);

        $this->voucherService->create([
            'type'              => 'receipt',
            'date'              => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'    => $this->fy1->id,
            'branch_id'         => $this->branch1->id,
            'payment_method_id' => $this->cashMethod->id,
            'treasury_id'       => $this->treasury1->id,
            'contra_account_id' => $this->otherRevenue->id,
            'amount'            => 500.00,
            'description'       => '=SUM(A1:A2)',
        ]);

        $csvResponse = $this->get("/general-ledger/treasury/statement?treasury_id={$this->treasury1->id}&export=csv");
        $csvResponse->assertStatus(200);
        $content = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString("'=SUM(A1:A2)", $content);

        $excelResponse = $this->get('/general-ledger/reports?tab=treasuries&export=excel');
        $excelResponse->assertStatus(200);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $excelResponse->streamedContent());
    }
}
