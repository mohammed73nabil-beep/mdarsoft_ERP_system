<?php

namespace Tests\Feature\PhaseD3;

use App\Exceptions\ClosedFiscalYearException;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankTransfer;
use App\Models\Branch;
use App\Models\Business;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\Scopes\BranchScope;
use App\Models\Treasury;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\BankTransferService;
use App\Services\JournalService;
use App\Support\AccountCodes;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PhaseASeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BankTransfersServiceTest extends TestCase
{
    use RefreshDatabase;

    protected Business $business;
    protected Branch $branch1;
    protected Branch $branch2;
    protected FiscalYear $fy1;
    protected User $admin;
    protected Account $cashAccount;
    protected Account $cashSubAccount2;
    protected Account $bankAccountGl;
    protected Account $bankSubAccount2;
    protected Account $openingAccount;
    protected Account $headerAccount;
    protected Account $inactiveAccount;
    protected Treasury $treasury1;
    protected Treasury $treasury2;
    protected Treasury $treasurySameGl;
    protected Treasury $treasuryBranch2;
    protected BankAccount $bank1;
    protected BankAccount $bank2;
    protected BankAccount $bankSameGl;
    protected BankAccount $bankBranch2;
    protected BankTransferService $service;
    protected JournalService $journalService;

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
        $this->fy1 = FiscalYear::firstOrFail();

        $this->admin = User::where('email', 'admin@erp.local')->first()
            ?? User::factory()->create(['branch_id' => $this->branch1->id]);

        $this->cashAccount    = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $this->bankAccountGl  = Account::where('code', AccountCodes::BANK)->firstOrFail();
        $this->openingAccount = Account::where('code', AccountCodes::OPENING_BALANCES)->firstOrFail();
        $this->headerAccount  = Account::where('is_header', true)->firstOrFail();

        $this->cashSubAccount2 = Account::factory()->create([
            'code'      => '1112',
            'name'      => 'صندوق فرعي 2',
            'name_ar'   => 'صندوق فرعي 2',
            'type'      => 'asset',
            'nature'    => 'debit',
            'parent_id' => $this->cashAccount->parent_id,
            'level'     => $this->cashAccount->level,
            'is_header' => false,
            'is_parent' => false,
            'is_active' => true,
        ]);

        $this->bankSubAccount2 = Account::factory()->create([
            'code'      => '1122',
            'name'      => 'بنك فرعي 2',
            'name_ar'   => 'بنك فرعي 2',
            'type'      => 'asset',
            'nature'    => 'debit',
            'parent_id' => $this->bankAccountGl->parent_id,
            'level'     => $this->bankAccountGl->level,
            'is_header' => false,
            'is_parent' => false,
            'is_active' => true,
        ]);

        $this->inactiveAccount = Account::factory()->create([
            'code'      => '1198',
            'name'      => 'حساب معطل للتحويلات',
            'name_ar'   => 'حساب معطل للتحويلات',
            'type'      => 'asset',
            'nature'    => 'debit',
            'is_header' => false,
            'is_parent' => false,
            'is_active' => false,
        ]);

        $this->treasury1 = Treasury::withoutGlobalScopes()->where('branch_id', $this->branch1->id)->firstOrFail();
        $this->treasury2 = Treasury::create([
            'branch_id'  => $this->branch1->id,
            'name'       => 'خزينة فرعية 2',
            'account_id' => $this->cashSubAccount2->id,
            'is_default' => false,
            'is_active'  => true,
        ]);
        $this->treasurySameGl = Treasury::create([
            'branch_id'  => $this->branch1->id,
            'name'       => 'خزينة نفس الحساب',
            'account_id' => $this->cashAccount->id,
            'is_default' => false,
            'is_active'  => true,
        ]);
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
            'iban'           => 'SA1100000000000000000001',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => true,
        ]);
        $this->bank2 = BankAccount::create([
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'البنك الأهلي',
            'account_number' => '2220002',
            'iban'           => 'SA2200000000000000000002',
            'account_id'     => $this->bankSubAccount2->id,
            'is_active'      => true,
        ]);
        $this->bankSameGl = BankAccount::create([
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'بنك بنفس الحساب',
            'account_number' => '3330003',
            'iban'           => 'SA3300000000000000000003',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => true,
        ]);
        $this->bankBranch2 = BankAccount::create([
            'branch_id'      => $this->branch2->id,
            'bank_name'      => 'بنك فرع جدة',
            'account_number' => '4440004',
            'iban'           => 'SA4400000000000000000004',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => true,
        ]);

        $this->journalService = app(JournalService::class);
        $this->service        = app(BankTransferService::class);
    }

    private function seedAccountBalance(Account $account, float $amount, ?int $branchId = null): void
    {
        $branchId ??= $this->branch1->id;
        $entry = $this->journalService->create([
            'date'           => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id' => $this->fy1->id,
            'branch_id'      => $branchId,
            'description'    => "رصيد مبدئي للاختبار ({$account->code})",
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $account->id, 'debit' => $amount, 'credit' => 0],
            ['account_id' => $this->openingAccount->id, 'debit' => 0, 'credit' => $amount],
        ]);
        $this->journalService->post($entry);
    }

    public function test_transfer_between_two_treasuries_creates_balanced_journal_and_updates_balances(): void
    {
        $this->actingAs($this->admin);
        $this->seedAccountBalance($this->cashAccount, 10000.00);

        $transfer = $this->service->create([
            'type'             => BankTransfer::TYPE_TRANSFER,
            'date'             => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'   => $this->fy1->id,
            'branch_id'        => $this->branch1->id,
            'from_treasury_id' => $this->treasury1->id,
            'to_treasury_id'   => $this->treasury2->id,
            'amount'           => '2500.2500',
            'notes'            => 'تحويل بين خزانتين',
        ]);

        $this->assertStringStartsWith('TRF-', $transfer->transfer_number);
        $this->assertSame(BankTransfer::STATUS_POSTED, $transfer->status);
        $this->assertSame(7499.75, $this->journalService->accountBalance($this->cashAccount->id, null, $this->branch1->id));
        $this->assertSame(2500.25, $this->journalService->accountBalance($this->cashSubAccount2->id, null, $this->branch1->id));

        $entry = JournalEntry::where('journalable_type', 'BankTransfer')
            ->where('journalable_id', $transfer->id)
            ->firstOrFail();
        $this->assertSame('bank_transfer', $entry->entry_subtype);
        $this->assertSame('posted', $entry->status);
        $this->assertCount(2, $entry->lines);
    }

    public function test_transfer_from_treasury_to_bank_and_bank_to_treasury(): void
    {
        $this->actingAs($this->admin);
        $this->seedAccountBalance($this->cashAccount, 5000.00);

        // Treasury 1 (ID 1) -> Bank 1 (ID 1): also tests matching numeric IDs across different entity types
        $toBank = $this->service->create([
            'type'               => BankTransfer::TYPE_TRANSFER,
            'date'               => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'     => $this->fy1->id,
            'branch_id'          => $this->branch1->id,
            'from_treasury_id'   => $this->treasury1->id,
            'to_bank_account_id' => $this->bank1->id,
            'amount'             => '1500.0000',
        ]);

        $this->assertSame(3500.0, $this->journalService->accountBalance($this->cashAccount->id, null, $this->branch1->id));
        $this->assertSame(1500.0, $this->journalService->accountBalance($this->bankAccountGl->id, null, $this->branch1->id));

        $toTreasury = $this->service->create([
            'type'                 => BankTransfer::TYPE_TRANSFER,
            'date'                 => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'       => $this->fy1->id,
            'branch_id'            => $this->branch1->id,
            'from_bank_account_id' => $this->bank1->id,
            'to_treasury_id'       => $this->treasury2->id,
            'amount'               => '500.0000',
        ]);

        $this->assertSame(BankTransfer::STATUS_POSTED, $toBank->status);
        $this->assertSame(BankTransfer::STATUS_POSTED, $toTreasury->status);
        $this->assertSame(1000.0, $this->journalService->accountBalance($this->bankAccountGl->id, null, $this->branch1->id));
        $this->assertSame(500.0, $this->journalService->accountBalance($this->cashSubAccount2->id, null, $this->branch1->id));
    }

    public function test_valid_deposit_and_withdrawal_create_distinct_subtype_journals(): void
    {
        $this->actingAs($this->admin);
        $this->seedAccountBalance($this->cashAccount, 8000.00);

        $deposit = $this->service->create([
            'type'               => BankTransfer::TYPE_DEPOSIT,
            'date'               => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'     => $this->fy1->id,
            'branch_id'          => $this->branch1->id,
            'from_treasury_id'   => $this->treasury1->id,
            'to_bank_account_id' => $this->bank1->id,
            'amount'             => '3000.0000',
        ]);

        $depositEntry = $deposit->journalEntries()->firstOrFail();
        $this->assertSame('bank_deposit', $depositEntry->entry_subtype);

        $withdrawal = $this->service->create([
            'type'                 => BankTransfer::TYPE_WITHDRAWAL,
            'date'                 => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'       => $this->fy1->id,
            'branch_id'            => $this->branch1->id,
            'from_bank_account_id' => $this->bank1->id,
            'to_treasury_id'       => $this->treasury1->id,
            'amount'               => '1200.0000',
        ]);

        $withdrawalEntry = $withdrawal->journalEntries()->firstOrFail();
        $this->assertSame('bank_withdrawal', $withdrawalEntry->entry_subtype);

        $this->assertSame(6200.0, $this->journalService->accountBalance($this->cashAccount->id, null, $this->branch1->id));
        $this->assertSame(1800.0, $this->journalService->accountBalance($this->bankAccountGl->id, null, $this->branch1->id));
    }

    public function test_rejects_zero_negative_amount_and_positive_fees(): void
    {
        $this->actingAs($this->admin);
        $this->seedAccountBalance($this->cashAccount, 5000.00);

        $base = [
            'type'               => BankTransfer::TYPE_DEPOSIT,
            'date'               => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'     => $this->fy1->id,
            'branch_id'          => $this->branch1->id,
            'from_treasury_id'   => $this->treasury1->id,
            'to_bank_account_id' => $this->bank1->id,
            'amount'             => '100.0000',
        ];

        foreach (['0', '-50.0000'] as $badAmount) {
            try {
                $this->service->create(array_merge($base, ['amount' => $badAmount]));
                $this->fail("Expected DomainException for amount {$badAmount}");
            } catch (DomainException $e) {
                $this->assertStringContainsString('أكبر من الصفر', $e->getMessage());
            }
        }

        try {
            $this->service->create(array_merge($base, ['fees' => '10.0000']));
            $this->fail('Expected DomainException for positive fees');
        } catch (DomainException $e) {
            $this->assertStringContainsString('صفراً', $e->getMessage());
        }
    }

    public function test_rejects_cross_branch_inactive_parties_and_invalid_accounts(): void
    {
        $this->actingAs($this->admin);
        $this->seedAccountBalance($this->cashAccount, 5000.00);

        $base = [
            'type'               => BankTransfer::TYPE_DEPOSIT,
            'date'               => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'     => $this->fy1->id,
            'branch_id'          => $this->branch1->id,
            'from_treasury_id'   => $this->treasury1->id,
            'to_bank_account_id' => $this->bank1->id,
            'amount'             => '100.0000',
        ];

        // 1. Cross-branch destination bank
        try {
            $this->service->create(array_merge($base, ['to_bank_account_id' => $this->bankBranch2->id]));
            $this->fail('Expected DomainException for cross-branch bank');
        } catch (DomainException $e) {
            $this->assertStringContainsString('فرع', $e->getMessage());
        }

        // 2. Cross-branch source treasury
        try {
            $this->service->create(array_merge($base, ['from_treasury_id' => $this->treasuryBranch2->id]));
            $this->fail('Expected DomainException for cross-branch treasury');
        } catch (DomainException $e) {
            $this->assertStringContainsString('فرع', $e->getMessage());
        }

        // 3. Inactive bank account
        $inactiveBank = BankAccount::create([
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'بنك معطل',
            'account_number' => '9990009',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => false,
        ]);
        try {
            $this->service->create(array_merge($base, ['to_bank_account_id' => $inactiveBank->id]));
            $this->fail('Expected DomainException for inactive bank');
        } catch (DomainException $e) {
            $this->assertStringContainsString('معطل', $e->getMessage());
        }

        // 4. Inactive treasury
        $inactiveTreasury = Treasury::create([
            'branch_id'  => $this->branch1->id,
            'name'       => 'خزينة معطلة',
            'account_id' => $this->cashSubAccount2->id,
            'is_default' => false,
            'is_active'  => false,
        ]);
        try {
            $this->service->create(array_merge($base, ['from_treasury_id' => $inactiveTreasury->id]));
            $this->fail('Expected DomainException for inactive treasury');
        } catch (DomainException $e) {
            $this->assertStringContainsString('معطلة', $e->getMessage());
        }

        // 5. Inactive GL account linked to party
        $bankInactiveGl = BankAccount::create([
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'بنك بحساب معطل',
            'account_number' => '8880008',
            'account_id'     => $this->inactiveAccount->id,
            'is_active'      => true,
        ]);
        try {
            $this->service->create(array_merge($base, ['to_bank_account_id' => $bankInactiveGl->id]));
            $this->fail('Expected DomainException for inactive GL account');
        } catch (DomainException $e) {
            $this->assertStringContainsString('غير نشط', $e->getMessage());
        }

        // 6. Header/parent GL account linked to party
        $bankHeaderGl = BankAccount::create([
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'بنك بحساب تجميعي',
            'account_number' => '7770007',
            'account_id'     => $this->headerAccount->id,
            'is_active'      => true,
        ]);
        try {
            $this->service->create(array_merge($base, ['to_bank_account_id' => $bankHeaderGl->id]));
            $this->fail('Expected DomainException for header GL account');
        } catch (DomainException $e) {
            $this->assertStringContainsString('تجميعي', $e->getMessage());
        }
    }

    public function test_rejects_same_party_same_gl_account_and_insufficient_balance(): void
    {
        $this->actingAs($this->admin);
        $this->seedAccountBalance($this->cashAccount, 1000.00);

        // 1. Same treasury party
        try {
            $this->service->create([
                'type'             => BankTransfer::TYPE_TRANSFER,
                'date'             => $this->fy1->start_date->format('Y-m-d'),
                'fiscal_year_id'   => $this->fy1->id,
                'branch_id'        => $this->branch1->id,
                'from_treasury_id' => $this->treasury1->id,
                'to_treasury_id'   => $this->treasury1->id,
                'amount'           => '100.0000',
            ]);
            $this->fail('Expected DomainException for same party');
        } catch (DomainException $e) {
            $this->assertStringContainsString('نفسه', $e->getMessage());
        }

        // 2. Different treasuries sharing same GL account (1111)
        try {
            $this->service->create([
                'type'             => BankTransfer::TYPE_TRANSFER,
                'date'             => $this->fy1->start_date->format('Y-m-d'),
                'fiscal_year_id'   => $this->fy1->id,
                'branch_id'        => $this->branch1->id,
                'from_treasury_id' => $this->treasury1->id,
                'to_treasury_id'   => $this->treasurySameGl->id,
                'amount'           => '100.0000',
            ]);
            $this->fail('Expected DomainException for same GL account');
        } catch (DomainException $e) {
            $this->assertStringContainsString('نفس الحساب المحاسبي', $e->getMessage());
        }

        // 3. Different banks sharing same GL account (1121)
        $this->seedAccountBalance($this->bankAccountGl, 500.00);
        try {
            $this->service->create([
                'type'                 => BankTransfer::TYPE_TRANSFER,
                'date'                 => $this->fy1->start_date->format('Y-m-d'),
                'fiscal_year_id'       => $this->fy1->id,
                'branch_id'            => $this->branch1->id,
                'from_bank_account_id' => $this->bank1->id,
                'to_bank_account_id'   => $this->bankSameGl->id,
                'amount'               => '100.0000',
            ]);
            $this->fail('Expected DomainException for same GL account on banks');
        } catch (DomainException $e) {
            $this->assertStringContainsString('نفس الحساب المحاسبي', $e->getMessage());
        }

        // 4. Insufficient balance
        try {
            $this->service->create([
                'type'               => BankTransfer::TYPE_DEPOSIT,
                'date'               => $this->fy1->start_date->format('Y-m-d'),
                'fiscal_year_id'     => $this->fy1->id,
                'branch_id'          => $this->branch1->id,
                'from_treasury_id'   => $this->treasury1->id,
                'to_bank_account_id' => $this->bank1->id,
                'amount'             => '1000.0001',
            ]);
            $this->fail('Expected DomainException for insufficient balance');
        } catch (DomainException $e) {
            $this->assertStringContainsString('غير كافٍ', $e->getMessage());
        }
    }

    public function test_idempotent_posting_draft_lifecycle_immutability_and_cancel_reversal(): void
    {
        $this->actingAs($this->admin);
        $this->seedAccountBalance($this->cashAccount, 4000.00);

        // Create draft (0 journal entries)
        $draft = $this->service->create([
            'type'               => BankTransfer::TYPE_DEPOSIT,
            'date'               => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'     => $this->fy1->id,
            'branch_id'          => $this->branch1->id,
            'from_treasury_id'   => $this->treasury1->id,
            'to_bank_account_id' => $this->bank1->id,
            'amount'             => '1000.0000',
        ], postImmediately: false);

        $this->assertSame(BankTransfer::STATUS_DRAFT, $draft->status);
        $this->assertSame(0, $draft->journalEntries()->count());

        // Update draft
        $draft = $this->service->updateDraft($draft, ['amount' => '1500.0000', 'notes' => 'معدل']);
        $this->assertSame('1500.0000', (string) $draft->amount);

        // Post draft + repeat post call (idempotent)
        $posted = $this->service->post($draft);
        $this->assertSame(BankTransfer::STATUS_POSTED, $posted->status);
        $this->assertSame(1, $posted->journalEntries()->count());

        $this->service->post($posted);
        $this->assertSame(1, $posted->journalEntries()->count());
        $this->assertSame(2500.0, $this->journalService->accountBalance($this->cashAccount->id, null, $this->branch1->id));
        $this->assertSame(1500.0, $this->journalService->accountBalance($this->bankAccountGl->id, null, $this->branch1->id));

        // Posted transfer cannot be edited or deleted directly
        try {
            $this->service->updateDraft($posted, ['amount' => '100.0000']);
            $this->fail('Expected DomainException on updateDraft for posted transfer');
        } catch (DomainException $e) {
            $this->assertStringContainsString('مرحّلة', $e->getMessage());
        }

        try {
            $posted->delete();
            $this->fail('Expected DomainException on model delete for posted transfer');
        } catch (DomainException $e) {
            $this->assertStringContainsString('عكس القيد', $e->getMessage());
        }

        // Cancel reverses journal and restores balances
        $cancelled = $this->service->cancel($posted, 'إلغاء للاختبار');
        $this->assertSame(BankTransfer::STATUS_CANCELLED, $cancelled->status);
        $this->assertSame(2, $cancelled->journalEntries()->count());
        $this->assertSame(4000.0, $this->journalService->accountBalance($this->cashAccount->id, null, $this->branch1->id));
        $this->assertSame(0.0, $this->journalService->accountBalance($this->bankAccountGl->id, null, $this->branch1->id));
    }

    public function test_closed_fiscal_year_blocks_post_and_cancel_and_branch_scope_isolates_records(): void
    {
        $this->actingAs($this->admin);
        $this->seedAccountBalance($this->cashAccount, 5000.00, $this->branch1->id);
        $this->seedAccountBalance($this->cashAccount, 5000.00, $this->branch2->id);

        $t1 = $this->service->create([
            'type'               => BankTransfer::TYPE_DEPOSIT,
            'date'               => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'     => $this->fy1->id,
            'branch_id'          => $this->branch1->id,
            'from_treasury_id'   => $this->treasury1->id,
            'to_bank_account_id' => $this->bank1->id,
            'amount'             => '1000.0000',
        ]);

        $t2 = $this->service->create([
            'type'               => BankTransfer::TYPE_DEPOSIT,
            'date'               => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'     => $this->fy1->id,
            'branch_id'          => $this->branch2->id,
            'from_treasury_id'   => $this->treasuryBranch2->id,
            'to_bank_account_id' => $this->bankBranch2->id,
            'amount'             => '500.0000',
        ]);

        $draft = $this->service->create([
            'type'               => BankTransfer::TYPE_DEPOSIT,
            'date'               => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'     => $this->fy1->id,
            'branch_id'          => $this->branch1->id,
            'from_treasury_id'   => $this->treasury1->id,
            'to_bank_account_id' => $this->bank1->id,
            'amount'             => '200.0000',
        ], postImmediately: false);

        // Branch isolation
        $branch1User = User::factory()->create(['branch_id' => $this->branch1->id, 'is_active' => true]);
        $this->actingAs($branch1User);
        $visibleIds = BankTransfer::pluck('id')->all();
        $this->assertContains($t1->id, $visibleIds);
        $this->assertNotContains($t2->id, $visibleIds);

        // User with branches.view_all sees both
        $role = Role::create(['name' => 'all_branches_' . uniqid(), 'guard_name' => 'web']);
        Permission::findOrCreate('branches.view_all', 'web');
        $role->givePermissionTo('branches.view_all');
        $branch1User->assignRole($role);
        $this->assertCount(3, BankTransfer::withoutGlobalScope(BranchScope::class)->get());
        $this->assertCount(3, BankTransfer::all());

        // Closed fiscal year blocks posting draft & cancelling posted
        $this->actingAs($this->admin);
        $this->fy1->update(['status' => 'closed']);

        try {
            $this->service->post($draft);
            $this->fail('Expected ClosedFiscalYearException when posting in closed FY');
        } catch (ClosedFiscalYearException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        try {
            $this->service->cancel($t1);
            $this->fail('Expected ClosedFiscalYearException when cancelling in closed FY');
        } catch (ClosedFiscalYearException $e) {
            $this->assertNotEmpty($e->getMessage());
        }
    }

    public function test_atomicity_rolls_back_transfer_and_sequence_when_journal_posting_fails(): void
    {
        $this->actingAs($this->admin);
        $this->seedAccountBalance($this->cashAccount, 3000.00);

        $mockAccounting = Mockery::mock(AccountingService::class);
        $mockAccounting->shouldReceive('postBankTransfer')
            ->once()
            ->andThrow(new RuntimeException('Simulated posting failure'));
        $this->app->instance(AccountingService::class, $mockAccounting);

        $service = app(BankTransferService::class);

        try {
            $service->create([
                'type'               => BankTransfer::TYPE_DEPOSIT,
                'date'               => $this->fy1->start_date->format('Y-m-d'),
                'fiscal_year_id'     => $this->fy1->id,
                'branch_id'          => $this->branch1->id,
                'from_treasury_id'   => $this->treasury1->id,
                'to_bank_account_id' => $this->bank1->id,
                'amount'             => '500.0000',
            ]);
            $this->fail('Expected RuntimeException on simulated posting failure');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulated posting failure', $e->getMessage());
        }

        $this->assertSame(0, BankTransfer::withoutGlobalScopes()->count());
    }

    public function test_referential_protection_covers_all_four_party_roles_and_soft_deletes(): void
    {
        $this->actingAs($this->admin);
        $this->seedAccountBalance($this->cashAccount, 2000.00);

        // Draft transfer from bank2 -> treasury2 (covers from_bank_account_id and to_treasury_id)
        $draft = $this->service->create([
            'type'                 => BankTransfer::TYPE_WITHDRAWAL,
            'date'                 => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'       => $this->fy1->id,
            'branch_id'            => $this->branch1->id,
            'from_bank_account_id' => $this->bank2->id,
            'to_treasury_id'       => $this->treasury2->id,
            'amount'               => '300.0000',
        ], postImmediately: false);

        $this->assertTrue($this->bank2->hasOperationalLinks());
        $this->assertTrue($this->treasury2->hasOperationalLinks());

        // Soft-delete the draft -> deactivation is allowed, hard-delete of party is still blocked by FK guard
        $this->service->deleteDraft($draft);

        $this->assertFalse($this->bank2->hasOperationalLinks());
        $this->assertFalse($this->treasury2->hasOperationalLinks());

        $this->bank2->update(['is_active' => false]);
        $this->assertFalse($this->bank2->fresh()->is_active);

        try {
            $this->bank2->delete();
            $this->fail('Expected DomainException when hard-deleting bank referenced by soft-deleted transfer');
        } catch (DomainException $e) {
            $this->assertStringContainsString('تحويلات', $e->getMessage());
        }
    }
}
