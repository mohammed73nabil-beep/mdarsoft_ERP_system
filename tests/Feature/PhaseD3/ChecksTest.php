<?php

namespace Tests\Feature\PhaseD3;

use App\Exceptions\ClosedFiscalYearException;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Check;
use App\Models\CheckTransaction;
use App\Models\Contact;
use App\Models\ContactLedgerEntry;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\Treasury;
use App\Models\User;
use App\Services\CheckService;
use App\Services\JournalService;
use App\Support\AccountCodes;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PhaseASeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ChecksTest extends TestCase
{
    use RefreshDatabase;

    protected Business $business;
    protected Branch $branch1;
    protected Branch $branch2;
    protected FiscalYear $fy1;
    protected User $admin;
    protected Account $cashAccount;
    protected Account $bankAccountGl;
    protected Account $arAccount;
    protected Account $apAccount;
    protected Account $notesReceivable;
    protected Account $notesPayable;
    protected Account $openingAccount;
    protected Treasury $treasury1;
    protected BankAccount $bank1;
    protected BankAccount $bank2Branch2;
    protected Contact $customer;
    protected Contact $supplier;
    protected JournalService $journalService;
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

        $this->cashAccount     = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $this->bankAccountGl   = Account::where('code', AccountCodes::BANK)->firstOrFail();
        $this->arAccount       = Account::where('code', AccountCodes::AR)->firstOrFail();
        $this->apAccount       = Account::where('code', AccountCodes::AP)->firstOrFail();
        $this->notesReceivable = Account::where('code', AccountCodes::NOTES_RECEIVABLE)->firstOrFail();
        $this->notesPayable    = Account::where('code', AccountCodes::NOTES_PAYABLE)->firstOrFail();
        $this->openingAccount  = Account::where('code', AccountCodes::OPENING_BALANCES)->firstOrFail();

        $this->treasury1 = Treasury::withoutGlobalScopes()->where('branch_id', $this->branch1->id)->firstOrFail();
        $this->bank1     = BankAccount::create([
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'بنك الراجحي',
            'account_number' => '1110001',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => true,
        ]);
        $this->bank2Branch2 = BankAccount::create([
            'branch_id'      => $this->branch2->id,
            'bank_name'      => 'بنك جدة',
            'account_number' => '2220002',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => true,
        ]);

        $this->customer = Contact::create([
            'type' => 'customer',
            'name' => 'عميل شيكات',
            'is_active' => true,
        ]);
        $this->supplier = Contact::create([
            'type' => 'supplier',
            'name' => 'مورد شيكات',
            'is_active' => true,
        ]);

        $this->journalService = app(JournalService::class);
        $this->checkService   = app(CheckService::class);
    }

    private function seedBalance(Account $account, float $amount, int $branchId): void
    {
        $entry = $this->journalService->create([
            'date'           => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id' => $this->fy1->id,
            'branch_id'      => $branchId,
            'description'    => 'رصيد افتتاحي للاختبار',
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $account->id, 'debit' => $amount, 'credit' => 0],
            ['account_id' => $this->openingAccount->id, 'debit' => 0, 'credit' => $amount],
        ]);
        $this->journalService->post($entry);
    }

    private function userWithPerms(array $perms, ?int $branchId = null): User
    {
        $role = Role::create(['name' => 'chk_role_' . uniqid(), 'guard_name' => 'web']);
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

    public function test_check_permissions_are_enforced(): void
    {
        $noPerms = $this->userWithPerms([]);
        $this->actingAs($noPerms)->get('/general-ledger/checks/report')->assertStatus(403);
        $this->actingAs($noPerms)->get('/general-ledger/checks/received/create')->assertStatus(403);
        $this->actingAs($noPerms)->get('/general-ledger/checks/issued/create')->assertStatus(403);
        $this->actingAs($noPerms)->get('/general-ledger/checks/transactions')->assertStatus(403);
        $this->actingAs($noPerms)->get('/general-ledger/checks/transactions-report')->assertStatus(403);

        $viewer = $this->userWithPerms(['general_accounts.checks_report.view']);
        $this->actingAs($viewer)->get('/general-ledger/checks/report')->assertStatus(200);
        $this->actingAs($viewer)->get('/general-ledger/checks/received/create')->assertStatus(403);
        $this->actingAs($viewer)->get('/general-ledger/checks/transactions')->assertStatus(403);
    }

    public function test_received_check_deposit_has_no_gl_entry_and_collect_revert_edit_work_atomically(): void
    {
        $this->actingAs($this->admin);

        // Create received check via HTTP
        $this->post('/general-ledger/checks', [
            'type'           => 'received',
            'check_number'   => 'CHK-RCV-101',
            'date'           => $this->fy1->start_date->format('Y-m-d'),
            'due_date'       => $this->fy1->start_date->format('Y-m-d'),
            'amount'         => '2000',
            'contact_id'     => $this->customer->id,
            'bank_name'      => 'بنك الراجحي',
            'branch_id'      => $this->branch1->id,
            'fiscal_year_id' => $this->fy1->id,
        ])->assertRedirect();

        $check = Check::firstOrFail();
        $this->assertSame(Check::STATUS_PENDING, $check->status);
        $this->assertSame(2000.0, $this->journalService->accountBalance($this->notesReceivable->id, null, $this->branch1->id));
        $this->assertSame(-2000.0, $this->journalService->accountBalance($this->arAccount->id, null, $this->branch1->id));
        $this->assertSame(1, ContactLedgerEntry::where('contact_id', $this->customer->id)->count());

        // 1. Deposit in bank portfolio -> status=deposited, STILL only 1 journal entry!
        $this->post("/general-ledger/checks/{$check->id}/actions", [
            'action'          => 'deposit',
            'date'            => $this->fy1->start_date->format('Y-m-d'),
            'bank_account_id' => $this->bank1->id,
        ])->assertRedirect();

        $check->refresh();
        $this->assertSame(Check::STATUS_DEPOSITED, $check->status);
        $this->assertSame(1, JournalEntry::where('journalable_type', 'Check')->where('journalable_id', $check->id)->count());

        // 2. Collect to treasury -> Debit 1111, Credit 1160
        $this->post("/general-ledger/checks/{$check->id}/actions", [
            'action'      => 'collect',
            'date'        => $this->fy1->start_date->format('Y-m-d'),
            'treasury_id' => $this->treasury1->id,
        ])->assertRedirect();

        $check->refresh();
        $this->assertSame(Check::STATUS_COLLECTED, $check->status);
        $this->assertSame(2000.0, $this->journalService->accountBalance($this->cashAccount->id, null, $this->branch1->id));
        $this->assertSame(0.0, $this->journalService->accountBalance($this->notesReceivable->id, null, $this->branch1->id));

        // 3. Edit collect action to collect to Bank instead (reverses treasury journal & posts bank journal)
        $collectTx = CheckTransaction::where('check_id', $check->id)
            ->where('action', CheckTransaction::ACTION_COLLECT)
            ->firstOrFail();

        $this->put("/general-ledger/checks/transactions/{$collectTx->id}", [
            'action'          => 'collect',
            'date'            => $this->fy1->start_date->format('Y-m-d'),
            'bank_account_id' => $this->bank1->id,
        ])->assertRedirect();

        $this->assertTrue($collectTx->fresh()->is_reverted);
        $this->assertSame(0.0, $this->journalService->accountBalance($this->cashAccount->id, null, $this->branch1->id));
        $this->assertSame(2000.0, $this->journalService->accountBalance($this->bankAccountGl->id, null, $this->branch1->id));

        // 4. Revert latest collect transaction -> returns to deposited & restores 1160
        $latestCollectTx = CheckTransaction::where('check_id', $check->id)
            ->where('action', CheckTransaction::ACTION_COLLECT)
            ->where('is_reverted', false)
            ->firstOrFail();

        $this->post("/general-ledger/checks/transactions/{$latestCollectTx->id}/revert")->assertRedirect();
        $this->assertSame(Check::STATUS_DEPOSITED, $check->fresh()->status);
        $this->assertSame(0.0, $this->journalService->accountBalance($this->bankAccountGl->id, null, $this->branch1->id));
        $this->assertSame(2000.0, $this->journalService->accountBalance($this->notesReceivable->id, null, $this->branch1->id));
    }

    public function test_received_check_endorse_bounce_and_cancel_accounting_entries(): void
    {
        $this->actingAs($this->admin);

        $checkEndorse = $this->checkService->create([
            'type'           => 'received',
            'check_number'   => 'CHK-END-1',
            'date'           => $this->fy1->start_date->format('Y-m-d'),
            'amount'         => '1500',
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch1->id,
            'fiscal_year_id' => $this->fy1->id,
        ]);

        $this->checkService->executeAction($checkEndorse, [
            'action'            => 'endorse',
            'date'              => $this->fy1->start_date->format('Y-m-d'),
            'target_account_id' => $this->apAccount->id,
            'contact_id'        => $this->supplier->id,
        ]);

        $this->assertSame(Check::STATUS_ENDORSED, $checkEndorse->fresh()->status);
        $this->assertSame(1500.0, $this->journalService->accountBalance($this->apAccount->id, null, $this->branch1->id));
        $this->assertSame(0.0, $this->journalService->accountBalance($this->notesReceivable->id, null, $this->branch1->id));

        // Bounce
        $checkBounce = $this->checkService->create([
            'type'           => 'received',
            'check_number'   => 'CHK-BNC-1',
            'date'           => $this->fy1->start_date->format('Y-m-d'),
            'amount'         => '800',
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch1->id,
            'fiscal_year_id' => $this->fy1->id,
        ]);

        $this->checkService->executeAction($checkBounce, [
            'action' => 'bounce',
            'date'   => $this->fy1->start_date->format('Y-m-d'),
        ]);
        $this->assertSame(Check::STATUS_BOUNCED, $checkBounce->fresh()->status);
        $this->assertSame(0.0, $this->journalService->accountBalance($this->notesReceivable->id, null, $this->branch1->id));

        // Cancel
        $checkCancel = $this->checkService->create([
            'type'           => 'received',
            'check_number'   => 'CHK-CAN-1',
            'date'           => $this->fy1->start_date->format('Y-m-d'),
            'amount'         => '600',
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch1->id,
            'fiscal_year_id' => $this->fy1->id,
        ]);
        $this->checkService->executeAction($checkCancel, [
            'action' => 'cancel',
            'date'   => $this->fy1->start_date->format('Y-m-d'),
        ]);
        $this->assertSame(Check::STATUS_CANCELLED, $checkCancel->fresh()->status);
        $this->assertSame(0.0, $this->journalService->accountBalance($this->notesReceivable->id, null, $this->branch1->id));
    }

    public function test_issued_check_payment_checks_balance_and_updates_notes_payable(): void
    {
        $this->actingAs($this->admin);
        $this->seedBalance($this->bankAccountGl, 1000.00, $this->branch1->id);

        $issued = $this->checkService->create([
            'type'            => 'issued',
            'check_number'    => 'CHK-ISS-1',
            'date'            => $this->fy1->start_date->format('Y-m-d'),
            'amount'          => '1500',
            'contact_id'      => $this->supplier->id,
            'bank_account_id' => $this->bank1->id,
            'branch_id'       => $this->branch1->id,
            'fiscal_year_id'  => $this->fy1->id,
        ]);

        $this->assertSame(-1500.0, $this->journalService->accountBalance($this->notesPayable->id, null, $this->branch1->id));

        // Insufficient bank balance -> rejected
        try {
            $this->checkService->executeAction($issued, [
                'action'          => 'collect',
                'date'            => $this->fy1->start_date->format('Y-m-d'),
                'bank_account_id' => $this->bank1->id,
            ]);
            $this->fail('Expected DomainException on insufficient bank balance');
        } catch (DomainException $e) {
            $this->assertStringContainsString('غير كافٍ', $e->getMessage());
        }

        // Top up bank and pay
        $this->seedBalance($this->bankAccountGl, 1000.00, $this->branch1->id);
        $this->checkService->executeAction($issued, [
            'action'          => 'collect',
            'date'            => $this->fy1->start_date->format('Y-m-d'),
            'bank_account_id' => $this->bank1->id,
        ]);

        $this->assertSame(Check::STATUS_COLLECTED, $issued->fresh()->status);
        $this->assertSame(0.0, $this->journalService->accountBalance($this->notesPayable->id, null, $this->branch1->id));
        $this->assertSame(500.0, $this->journalService->accountBalance($this->bankAccountGl->id, null, $this->branch1->id));
    }

    public function test_branch_isolation_closed_fy_and_reports_screens(): void
    {
        $this->actingAs($this->admin);

        $c1 = $this->checkService->create([
            'type'           => 'received',
            'check_number'   => 'CHK-BR1',
            'date'           => $this->fy1->start_date->format('Y-m-d'),
            'amount'         => '500',
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch1->id,
            'fiscal_year_id' => $this->fy1->id,
        ]);

        $c2 = $this->checkService->create([
            'type'           => 'received',
            'check_number'   => 'CHK-BR2',
            'date'           => $this->fy1->start_date->format('Y-m-d'),
            'amount'         => '900',
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch2->id,
            'fiscal_year_id' => $this->fy1->id,
        ]);

        $b1User = $this->userWithPerms([
            'general_accounts.checks_report.view',
            'general_accounts.checks_transactions.view',
            'general_accounts.checks_transactions_report.view',
            'checks.print',
        ], $this->branch1->id);

        $this->actingAs($b1User)->get('/general-ledger/checks/report')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->has('checks.data', 1));

        $this->actingAs($b1User)->get("/general-ledger/checks/{$c2->id}")->assertStatus(403);
        $this->actingAs($b1User)->get("/general-ledger/checks/{$c2->id}/print")->assertStatus(403);
        $this->actingAs($b1User)->get("/general-ledger/checks/{$c1->id}/print")->assertStatus(200);
        $this->actingAs($b1User)->get('/general-ledger/checks/transactions')->assertStatus(200);
        $this->actingAs($b1User)->get('/general-ledger/checks/transactions-report')->assertStatus(200);

        // Closed FY blocks actions
        $this->fy1->update(['status' => 'closed']);
        $this->expectException(ClosedFiscalYearException::class);
        $this->checkService->executeAction($c1, [
            'action' => 'bounce',
            'date'   => $this->fy1->start_date->format('Y-m-d'),
        ]);
    }

    public function test_audit013_re_cancelling_check_after_revert_creates_reversing_journal_entry_and_nets_to_zero(): void
    {
        $this->actingAs($this->admin);

        $check = $this->checkService->create([
            'type'           => 'received',
            'check_number'   => 'CHK-RECAN-01',
            'date'           => $this->fy1->start_date->format('Y-m-d'),
            'amount'         => '750.00',
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch1->id,
            'fiscal_year_id' => $this->fy1->id,
        ]);

        // 1. First cancel -> reverses creation entry
        $cancelTx1 = $this->checkService->executeAction($check, [
            'action' => 'cancel',
            'date'   => $this->fy1->start_date->format('Y-m-d'),
        ]);
        $this->assertNotNull($cancelTx1->journal_entry_id);
        $this->assertSame('cancelled', $check->fresh()->status);

        // 2. Revert the cancel -> check returns to pending & reinstatement entry posted
        $revertedCheck = $this->checkService->revertTransaction($cancelTx1, 'تراجع عن الإلغاء');
        $this->assertSame('pending', $revertedCheck->status);

        // 3. Cancel the check a SECOND time -> MUST create a new reversing journal entry!
        $cancelTx2 = $this->checkService->executeAction($revertedCheck, [
            'action' => 'cancel',
            'date'   => $this->fy1->start_date->format('Y-m-d'),
        ]);
        $this->assertNotNull($cancelTx2->journal_entry_id);
        $this->assertNotSame($cancelTx1->journal_entry_id, $cancelTx2->journal_entry_id);
        $this->assertSame('cancelled', $check->fresh()->status);

        // Net GL effect on checks_received account (1135) for this check must be 0
        $checksAccountBalance = app(\App\Services\JournalService::class)->accountBalance($check->checks_account_id, null, $this->branch1->id);
        $this->assertEquals(0.0, $checksAccountBalance);
    }
}
