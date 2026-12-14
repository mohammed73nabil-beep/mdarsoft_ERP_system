<?php

namespace Tests\Feature\PhaseD3;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankTransfer;
use App\Models\Branch;
use App\Models\Business;
use App\Models\FiscalYear;
use App\Models\Treasury;
use App\Models\User;
use App\Services\JournalService;
use App\Support\AccountCodes;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PhaseASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BankTransfersControllerTest extends TestCase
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
    protected Treasury $treasury1;
    protected Treasury $treasury2Branch2;
    protected BankAccount $bank1;
    protected BankAccount $bank2Branch2;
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
        $this->fy1   = FiscalYear::firstOrFail();
        $this->admin = User::where('email', 'admin@erp.local')->first()
            ?? User::factory()->create(['branch_id' => $this->branch1->id]);

        $this->cashAccount    = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $this->bankAccountGl  = Account::where('code', AccountCodes::BANK)->firstOrFail();
        $this->openingAccount = Account::where('code', AccountCodes::OPENING_BALANCES)->firstOrFail();

        $this->treasury1 = Treasury::withoutGlobalScopes()->where('branch_id', $this->branch1->id)->firstOrFail();
        $this->treasury2Branch2 = Treasury::create([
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
        $this->bank2Branch2 = BankAccount::create([
            'branch_id'      => $this->branch2->id,
            'bank_name'      => 'بنك جدة',
            'account_number' => '2220002',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => true,
        ]);

        $this->journalService = app(JournalService::class);
        $this->seedBalance($this->cashAccount, 10000.00, $this->branch1->id);
        $this->seedBalance($this->bankAccountGl, 5000.00, $this->branch1->id);
        $this->seedBalance($this->cashAccount, 5000.00, $this->branch2->id);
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
        $role = Role::create(['name' => 'bt_role_' . uniqid(), 'guard_name' => 'web']);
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

    public function test_permissions_enforce_legacy_view_and_granular_actions_without_escalation(): void
    {
        $noPerms = $this->userWithPerms([]);
        $this->actingAs($noPerms)->get('/general-ledger/bank-transfers')->assertStatus(403);
        $this->actingAs($noPerms)->get('/general-ledger/bank-transfers/transfer/create')->assertStatus(403);
        $this->actingAs($noPerms)->get('/general-ledger/bank-transfers/deposit/create')->assertStatus(403);
        $this->actingAs($noPerms)->get('/general-ledger/bank-transfers/withdrawal/create')->assertStatus(403);

        // Legacy view grants index/show ONLY
        $legacyViewer = $this->userWithPerms(['general_accounts.bank_transfers.view']);
        $this->actingAs($legacyViewer)->get('/general-ledger/bank-transfers')->assertStatus(200);
        $this->actingAs($legacyViewer)->get('/general-ledger/bank-transfers/transfer/create')->assertStatus(403);
        $this->actingAs($legacyViewer)->get('/general-ledger/bank-transfers/deposit/create')->assertStatus(403);
        $this->actingAs($legacyViewer)->get('/general-ledger/bank-transfers/withdrawal/create')->assertStatus(403);

        // Legacy deposit permission grants deposit create ONLY
        $legacyDeposit = $this->userWithPerms(['general_accounts.bank_deposit_create.view']);
        $this->actingAs($legacyDeposit)->get('/general-ledger/bank-transfers/deposit/create')->assertStatus(200);
        $this->actingAs($legacyDeposit)->get('/general-ledger/bank-transfers/transfer/create')->assertStatus(403);
        $this->actingAs($legacyDeposit)->get('/general-ledger/bank-transfers/withdrawal/create')->assertStatus(403);
        $this->actingAs($legacyDeposit)->post('/general-ledger/bank-transfers', [
            'type' => 'transfer',
            'date' => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id' => $this->fy1->id,
            'from_treasury_id' => $this->treasury1->id,
            'to_bank_account_id' => $this->bank1->id,
            'amount' => 100,
        ])->assertStatus(403);

        // Legacy withdrawal permission grants withdrawal create ONLY
        $legacyWithdrawal = $this->userWithPerms(['general_accounts.bank_withdrawal_create.view']);
        $this->actingAs($legacyWithdrawal)->get('/general-ledger/bank-transfers/withdrawal/create')->assertStatus(200);
        $this->actingAs($legacyWithdrawal)->get('/general-ledger/bank-transfers/transfer/create')->assertStatus(403);
        $this->actingAs($legacyWithdrawal)->get('/general-ledger/bank-transfers/deposit/create')->assertStatus(403);

        // Create permission does NOT grant edit/post/cancel/delete/print
        $creator = $this->userWithPerms(['bank_transfers.view', 'bank_transfers.create']);
        $this->actingAs($creator)->get('/general-ledger/bank-transfers/transfer/create')->assertStatus(200);
        $this->actingAs($creator)->post('/general-ledger/bank-transfers', [
            'type' => 'deposit',
            'date' => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id' => $this->fy1->id,
            'from_treasury_id' => $this->treasury1->id,
            'to_bank_account_id' => $this->bank1->id,
            'amount' => 250,
            'save_as_draft' => true,
        ])->assertRedirect();

        $draft = BankTransfer::firstOrFail();
        $this->actingAs($creator)->get("/general-ledger/bank-transfers/{$draft->id}/edit")->assertStatus(403);
        $this->actingAs($creator)->post("/general-ledger/bank-transfers/{$draft->id}/post")->assertStatus(403);
        $this->actingAs($creator)->post("/general-ledger/bank-transfers/{$draft->id}/cancel")->assertStatus(403);
        $this->actingAs($creator)->delete("/general-ledger/bank-transfers/{$draft->id}")->assertStatus(403);
        $this->actingAs($creator)->get("/general-ledger/bank-transfers/{$draft->id}/print")->assertStatus(403);
    }

    public function test_draft_create_edit_post_cancel_delete_and_print_lifecycle_via_http(): void
    {
        $this->actingAs($this->admin);

        // Create draft via HTTP
        $response = $this->post('/general-ledger/bank-transfers', [
            'type'               => 'deposit',
            'date'               => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'     => $this->fy1->id,
            'branch_id'          => $this->branch1->id,
            'from_treasury_id'   => $this->treasury1->id,
            'to_bank_account_id' => $this->bank1->id,
            'amount'             => '1000',
            'notes'              => 'مسودة HTTP',
            'save_as_draft'      => true,
        ]);

        $draft = BankTransfer::firstOrFail();
        $response->assertRedirect("/general-ledger/bank-transfers/{$draft->id}");
        $this->assertSame(BankTransfer::STATUS_DRAFT, $draft->status);

        // Edit draft
        $this->get("/general-ledger/bank-transfers/{$draft->id}/edit")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('GeneralLedger/BankTransfers/Form')
                ->where('mode', 'edit')
            );

        $this->put("/general-ledger/bank-transfers/{$draft->id}", [
            'type'               => 'deposit',
            'date'               => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'     => $this->fy1->id,
            'from_treasury_id'   => $this->treasury1->id,
            'to_bank_account_id' => $this->bank1->id,
            'amount'             => '1250',
            'notes'              => 'مسودة معدلة',
        ])->assertRedirect("/general-ledger/bank-transfers/{$draft->id}");

        $this->assertSame('1250.0000', (string) $draft->fresh()->amount);

        // Post draft
        $this->post("/general-ledger/bank-transfers/{$draft->id}/post")
            ->assertRedirect("/general-ledger/bank-transfers/{$draft->id}");
        $this->assertSame(BankTransfer::STATUS_POSTED, $draft->fresh()->status);

        // Show includes linked journal entry & lines
        $this->get("/general-ledger/bank-transfers/{$draft->id}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('GeneralLedger/BankTransfers/Show')
                ->has('transfer.journal_entries', 1)
                ->has('transfer.journal_entries.0.lines', 2)
            );

        // Posted cannot be edited or deleted via HTTP
        $this->get("/general-ledger/bank-transfers/{$draft->id}/edit")
            ->assertRedirect("/general-ledger/bank-transfers/{$draft->id}")
            ->assertSessionHasErrors('error');

        $this->put("/general-ledger/bank-transfers/{$draft->id}", [
            'type'               => 'deposit',
            'date'               => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'     => $this->fy1->id,
            'from_treasury_id'   => $this->treasury1->id,
            'to_bank_account_id' => $this->bank1->id,
            'amount'             => '100',
        ])->assertSessionHasErrors('error');

        $this->delete("/general-ledger/bank-transfers/{$draft->id}")
            ->assertSessionHasErrors('error');

        // Print
        $this->get("/general-ledger/bank-transfers/{$draft->id}/print")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('GeneralLedger/BankTransfers/Print')
                ->where('transfer.transfer_number', $draft->transfer_number)
            );

        // Cancel posted
        $this->post("/general-ledger/bank-transfers/{$draft->id}/cancel", ['reason' => 'تصحيح'])
            ->assertRedirect("/general-ledger/bank-transfers/{$draft->id}");
        $this->assertSame(BankTransfer::STATUS_CANCELLED, $draft->fresh()->status);

        // Delete another draft
        $this->post('/general-ledger/bank-transfers', [
            'type'               => 'withdrawal',
            'date'               => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'     => $this->fy1->id,
            'branch_id'          => $this->branch1->id,
            'from_bank_account_id' => $this->bank1->id,
            'to_treasury_id'     => $this->treasury1->id,
            'amount'             => '200',
            'save_as_draft'      => true,
        ]);
        $draft2 = BankTransfer::orderByDesc('id')->firstOrFail();
        $this->delete("/general-ledger/bank-transfers/{$draft2->id}")
            ->assertRedirect('/general-ledger/bank-transfers');
        $this->assertSoftDeleted('bank_transfers', ['id' => $draft2->id]);
    }

    public function test_index_filters_and_branch_isolation(): void
    {
        $this->actingAs($this->admin);

        // Branch 1 deposit & withdrawal
        $this->post('/general-ledger/bank-transfers', [
            'type'               => 'deposit',
            'date'               => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'     => $this->fy1->id,
            'branch_id'          => $this->branch1->id,
            'from_treasury_id'   => $this->treasury1->id,
            'to_bank_account_id' => $this->bank1->id,
            'amount'             => '1000',
        ]);
        $this->post('/general-ledger/bank-transfers', [
            'type'                 => 'withdrawal',
            'date'                 => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'       => $this->fy1->id,
            'branch_id'            => $this->branch1->id,
            'from_bank_account_id' => $this->bank1->id,
            'to_treasury_id'       => $this->treasury1->id,
            'amount'               => '400',
        ]);

        // Branch 2 deposit
        $this->post('/general-ledger/bank-transfers', [
            'type'               => 'deposit',
            'date'               => $this->fy1->start_date->format('Y-m-d'),
            'fiscal_year_id'     => $this->fy1->id,
            'branch_id'          => $this->branch2->id,
            'from_treasury_id'   => $this->treasury2Branch2->id,
            'to_bank_account_id' => $this->bank2Branch2->id,
            'amount'             => '700',
        ]);

        // Admin filters by type=withdrawal
        $this->get('/general-ledger/bank-transfers?type=withdrawal')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('GeneralLedger/BankTransfers/Index')
                ->has('transfers.data', 1)
                ->where('transfers.data.0.type', 'withdrawal')
            );

        // Admin filters by branch_id=branch2
        $this->get("/general-ledger/bank-transfers?branch_id={$this->branch2->id}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('transfers.data', 1)
                ->where('transfers.data.0.branch_id', $this->branch2->id)
            );

        // Branch 1 user cannot see Branch 2 transfers and gets 403 on Branch 2 show/print
        $branch1User = $this->userWithPerms([
            'bank_transfers.view',
            'bank_transfers.print',
        ], $this->branch1->id);

        $branch2Transfer = BankTransfer::withoutGlobalScopes()
            ->where('branch_id', $this->branch2->id)
            ->firstOrFail();

        $this->actingAs($branch1User)
            ->get('/general-ledger/bank-transfers')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->has('transfers.data', 2));

        $this->actingAs($branch1User)
            ->get("/general-ledger/bank-transfers/{$branch2Transfer->id}")
            ->assertStatus(403);

        $this->actingAs($branch1User)
            ->get("/general-ledger/bank-transfers/{$branch2Transfer->id}/print")
            ->assertStatus(403);
    }
}
