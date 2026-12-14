<?php

namespace Tests\Feature\PhaseD3;

use App\Models\Account;
use App\Models\Branch;
use App\Models\Business;
use App\Models\CostCenter;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\JournalService;
use App\Support\AccountCodes;
use Database\Seeders\ChartOfAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;
use Tests\Traits\CreatesAdminUser;

class AccountingCorePhase1Test extends TestCase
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

    public function test_overview_dashboard_loads_real_balances_and_respects_permissions_and_branch_isolation(): void
    {
        $cash = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $rev  = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();

        $journal = app(JournalService::class);
        $e1 = $journal->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'description'    => 'إيراد فرع 1',
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cash->id, 'debit' => 1500.50, 'credit' => 0],
            ['account_id' => $rev->id, 'debit' => 0, 'credit' => 1500.50],
        ]);
        $journal->post($e1);

        $e2 = $journal->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch2->id,
            'description'    => 'إيراد فرع 2',
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cash->id, 'debit' => 500.00, 'credit' => 0],
            ['account_id' => $rev->id, 'debit' => 0, 'credit' => 500.00],
        ]);
        $journal->post($e2);

        // Unauthorized user gets 403
        $unauthUser = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->actingAs($unauthUser)->get('/accounting')->assertStatus(403);

        // Admin sees all branches combined (2000.50)
        $this->actingAs($this->admin)
            ->get('/accounting')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/Overview')
                ->where('metrics.assets', 2000.5)
                ->where('metrics.revenue', 2000.5)
                ->where('metrics.posted_entries', 2)
            );

        // Branch-restricted user sees only branch1 (1500.50)
        $perm = Permission::firstOrCreate(['name' => 'accounting.view', 'guard_name' => 'web']);
        $branchUser = User::factory()->create(['branch_id' => $this->branch1->id]);
        $branchUser->givePermissionTo($perm);

        $this->actingAs($branchUser)
            ->get('/accounting')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/Overview')
                ->where('metrics.assets', 1500.5)
                ->where('metrics.posted_entries', 1)
            );
    }

    public function test_create_account_with_opening_balance_posts_balanced_entry_against_3500(): void
    {
        $parent = Account::where('code', '111')->firstOrFail();

        $this->actingAs($this->admin)
            ->post('/accounts', [
                'code'                 => '1119',
                'name_ar'              => 'صندوق المعرض الجديد',
                'parent_id'            => $parent->id,
                'type'                 => 'asset',
                'sub_account_type'     => 'أصول متداولة',
                'account_detail'       => 'النقدية',
                'nature'               => 'debit',
                'is_header'            => false,
                'opening_balance'      => 2500.75,
                'opening_balance_type' => 'debit',
                'as_of_date'           => now()->toDateString(),
                'branch_id'            => $this->branch1->id,
            ])
            ->assertRedirect();

        $newAcc = Account::where('code', '1119')->firstOrFail();
        $this->assertSame('أصول متداولة', $newAcc->sub_account_type);
        $this->assertSame('النقدية', $newAcc->account_detail);

        $entry = JournalEntry::where('journalable_type', 'Account')
            ->where('journalable_id', $newAcc->id)
            ->where('entry_subtype', 'account_opening_balance')
            ->firstOrFail();

        $this->assertSame('posted', $entry->status);

        $journal = app(JournalService::class);
        $this->assertEquals(2500.75, $journal->accountBalance($newAcc));

        $openingEquity = Account::where('code', AccountCodes::OPENING_BALANCES)->firstOrFail();
        $this->assertEquals(-2500.75, $journal->accountBalance($openingEquity));
    }

    public function test_journal_entry_multi_line_with_cost_center_draft_update_post_and_print_flow(): void
    {
        $cash = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $rent = Account::where('code', '5210')->firstOrFail();
        $utils = Account::where('code', '5230')->firstOrFail();
        $cc = CostCenter::create(['code' => 'CC-01', 'name' => 'فرع الرياض', 'is_active' => true]);

        // 1. Create as draft
        $res = $this->actingAs($this->admin)
            ->post('/accounting/journals', [
                'date'          => now()->toDateString(),
                'branch_id'     => $this->branch1->id,
                'entry_subtype' => 'manual',
                'description'   => 'مصروفات شهرية',
                'save_as_draft' => true,
                'lines'         => [
                    ['account_id' => $rent->id, 'cost_center_id' => $cc->id, 'description' => 'إيجار', 'debit' => 1000, 'credit' => 0],
                    ['account_id' => $utils->id, 'cost_center_id' => $cc->id, 'description' => 'كهرباء', 'debit' => 250.25, 'credit' => 0],
                    ['account_id' => $cash->id, 'cost_center_id' => null, 'description' => 'سداد نقدي', 'debit' => 0, 'credit' => 1250.25],
                ],
            ]);

        $entry = JournalEntry::latest('id')->firstOrFail();
        $res->assertRedirect("/accounting/journals/{$entry->id}");
        $this->assertSame('draft', $entry->status);
        $this->assertCount(3, $entry->lines);
        $this->assertSame($cc->id, $entry->lines->first()->cost_center_id);

        // 2. Edit draft and post
        $this->actingAs($this->admin)
            ->put("/accounting/journals/{$entry->id}", [
                'date'          => now()->toDateString(),
                'branch_id'     => $this->branch1->id,
                'entry_subtype' => 'manual',
                'description'   => 'مصروفات شهرية معدلة',
                'save_as_draft' => false,
                'lines'         => [
                    ['account_id' => $rent->id, 'cost_center_id' => $cc->id, 'description' => 'إيجار', 'debit' => 1100, 'credit' => 0],
                    ['account_id' => $utils->id, 'cost_center_id' => $cc->id, 'description' => 'كهرباء', 'debit' => 250.25, 'credit' => 0],
                    ['account_id' => $cash->id, 'cost_center_id' => null, 'description' => 'سداد نقدي', 'debit' => 0, 'credit' => 1350.25],
                ],
            ])
            ->assertRedirect("/accounting/journals/{$entry->id}");

        $entry->refresh();
        $this->assertSame('posted', $entry->status);

        $journal = app(JournalService::class);
        $this->assertEquals(1100.0, $journal->accountBalance($rent));
        $this->assertEquals(-1350.25, $journal->accountBalance($cash));

        // 3. Double posting is prevented
        $this->actingAs($this->admin)
            ->post("/accounting/journals/{$entry->id}/post")
            ->assertSessionHasErrors('error');

        // 4. Show & Print render 200
        $this->actingAs($this->admin)->get("/accounting/journals/{$entry->id}")->assertStatus(200);
        $this->actingAs($this->admin)->get("/accounting/journals/{$entry->id}/print")->assertStatus(200);
    }

    public function test_journal_entry_rejects_unbalanced_negative_dual_side_header_and_inactive_accounts(): void
    {
        $cash = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $rev  = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();
        $header = Account::where('code', '1')->firstOrFail();
        $inactive = Account::create([
            'code'      => '5999',
            'name_ar'   => 'مصروف معطل',
            'type'      => 'expense',
            'nature'    => 'debit',
            'parent_id' => Account::where('code', '5')->firstOrFail()->id,
            'is_active' => false,
        ]);

        // Unbalanced
        $this->actingAs($this->admin)
            ->post('/accounting/journals', [
                'date'      => now()->toDateString(),
                'branch_id' => $this->branch1->id,
                'lines'     => [
                    ['account_id' => $cash->id, 'debit' => 500, 'credit' => 0],
                    ['account_id' => $rev->id, 'debit' => 0, 'credit' => 400],
                ],
            ])
            ->assertSessionHasErrors('lines');

        // Negative & dual-side
        $this->actingAs($this->admin)
            ->post('/accounting/journals', [
                'date'      => now()->toDateString(),
                'branch_id' => $this->branch1->id,
                'lines'     => [
                    ['account_id' => $cash->id, 'debit' => 100, 'credit' => 100],
                    ['account_id' => $rev->id, 'debit' => -50, 'credit' => 0],
                ],
            ])
            ->assertSessionHasErrors();

        // Header account & inactive account
        $this->actingAs($this->admin)
            ->post('/accounting/journals', [
                'date'      => now()->toDateString(),
                'branch_id' => $this->branch1->id,
                'lines'     => [
                    ['account_id' => $header->id, 'debit' => 100, 'credit' => 0],
                    ['account_id' => $inactive->id, 'debit' => 0, 'credit' => 100],
                ],
            ])
            ->assertSessionHasErrors(['lines.0.account_id', 'lines.1.account_id']);
    }

    public function test_posted_and_opening_balance_entries_are_immutable_and_reversed_safely(): void
    {
        $cash = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $opening = Account::where('code', AccountCodes::OPENING_BALANCES)->firstOrFail();

        $this->actingAs($this->admin)
            ->post('/accounting/journals', [
                'date'          => now()->toDateString(),
                'branch_id'     => $this->branch1->id,
                'entry_subtype' => 'opening_balance',
                'description'   => 'قيد افتتاحي للصندوق',
                'save_as_draft' => false,
                'lines'         => [
                    ['account_id' => $cash->id, 'debit' => 5000, 'credit' => 0],
                    ['account_id' => $opening->id, 'debit' => 0, 'credit' => 5000],
                ],
            ])
            ->assertRedirect();

        $entry = JournalEntry::latest('id')->firstOrFail();
        $this->assertStringStartsWith('OB-', $entry->entry_number);
        $this->assertSame('posted', $entry->status);

        // Cannot edit posted opening balance
        $this->actingAs($this->admin)
            ->put("/accounting/journals/{$entry->id}", [
                'date'      => now()->toDateString(),
                'branch_id' => $this->branch1->id,
                'lines'     => [
                    ['account_id' => $cash->id, 'debit' => 6000, 'credit' => 0],
                    ['account_id' => $opening->id, 'debit' => 0, 'credit' => 6000],
                ],
            ])
            ->assertSessionHasErrors('status');

        // Cannot delete posted opening balance
        $this->actingAs($this->admin)
            ->delete("/accounting/journals/{$entry->id}")
            ->assertSessionHasErrors('error');

        // Reverse entry
        $this->actingAs($this->admin)
            ->post("/accounting/journals/{$entry->id}/reverse", ['reason' => 'تصحيح رصيد افتتاحي'])
            ->assertRedirect();

        $entry->refresh();
        $this->assertSame('reversed', $entry->status);
        $this->assertNotNull($entry->reversed_entry_id);

        $journal = app(JournalService::class);
        $this->assertEquals(0.0, $journal->accountBalance($cash));
        $this->assertEquals(0.0, $journal->accountBalance($opening));
    }

    public function test_journal_entry_enforces_open_fiscal_year_and_branch_isolation(): void
    {
        $cash = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $rev  = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();

        $this->fiscalYear->close($this->admin->id);

        // Closed fiscal year blocks creation
        $this->actingAs($this->admin)
            ->post('/accounting/journals', [
                'date'      => now()->toDateString(),
                'branch_id' => $this->branch1->id,
                'lines'     => [
                    ['account_id' => $cash->id, 'debit' => 100, 'credit' => 0],
                    ['account_id' => $rev->id, 'debit' => 0, 'credit' => 100],
                ],
            ])
            ->assertSessionHasErrors('error');

        $this->fiscalYear->reopen();

        // Create entry in branch2
        $entryB2 = app(JournalService::class)->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch2->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cash->id, 'debit' => 300, 'credit' => 0],
            ['account_id' => $rev->id, 'debit' => 0, 'credit' => 300],
        ]);

        // User in branch1 cannot view or edit branch2 entry
        $perm = Permission::firstOrCreate(['name' => 'accounting.view', 'guard_name' => 'web']);
        $userB1 = User::factory()->create(['branch_id' => $this->branch1->id]);
        $userB1->givePermissionTo($perm);

        $this->actingAs($userB1)->get("/accounting/journals/{$entryB2->id}")->assertStatus(404);
        $this->actingAs($userB1)->get("/accounting/journals/{$entryB2->id}/edit")->assertStatus(404);
    }

    public function test_journal_entries_index_and_opening_balances_and_csv_export(): void
    {
        $cash = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $rev  = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();

        app(JournalService::class)->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'description'    => '=SUM(A1)',
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cash->id, 'debit' => 100, 'credit' => 0],
            ['account_id' => $rev->id, 'debit' => 0, 'credit' => 100],
        ]);

        $this->actingAs($this->admin)->get('/accounting/journals')->assertStatus(200);
        $this->actingAs($this->admin)->get('/accounting/opening-balances')->assertStatus(200);

        $csvRes = $this->actingAs($this->admin)->get('/accounting/journals?export=csv');
        $csvRes->assertStatus(200);
        $content = $csvRes->streamedContent();
        $this->assertStringContainsString("'=SUM(A1)", $content);
    }
}
