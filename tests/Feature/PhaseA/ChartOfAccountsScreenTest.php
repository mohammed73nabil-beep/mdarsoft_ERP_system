<?php

namespace Tests\Feature\PhaseA;

use App\Models\Account;
use App\Models\Branch;
use App\Models\Business;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\PaymentMethod;
use App\Models\Treasury;
use App\Models\User;
use App\Services\JournalService;
use App\Support\AccountCodes;
use Database\Seeders\ChartOfAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;
use Tests\Traits\CreatesAdminUser;

class ChartOfAccountsScreenTest extends TestCase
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
            'status'      => 'open',
            'start_date'  => now()->startOfYear()->toDateString(),
            'end_date'    => now()->endOfYear()->toDateString(),
        ]);

        $this->admin = $this->createAdminUser();
    }

    public function test_index_loads_full_five_level_tree_with_four_decimal_rollup_balances_and_no_n_plus_one(): void
    {
        $cashGroup = Account::where('code', '111')->firstOrFail(); // Level 3
        $cashBox = Account::where('code', AccountCodes::CASH)->firstOrFail(); // Level 4 (1111)
        $revAcc = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();

        // Create a Level 4 header and Level 5 leaf under 111
        $pettyHeader = Account::create([
            'code'      => '1119',
            'name_ar'   => 'العهد النقدية التجميعية',
            'type'      => 'asset',
            'nature'    => 'debit',
            'parent_id' => $cashGroup->id,
            'is_header' => true,
        ]);
        $level5Petty = Account::create([
            'code'      => '11191',
            'name_ar'   => 'عهدة المعرض (مستوى 5)',
            'type'      => 'asset',
            'nature'    => 'debit',
            'parent_id' => $pettyHeader->id,
        ]);
        $this->assertEquals(5, $level5Petty->level);

        $this->actingAs($this->admin);
        $journalService = app(JournalService::class);
        $today = now()->toDateString();

        // Posted entry 1: 1111 +100.1234, 4100 +100.1234
        $e1 = $journalService->create([
            'date'           => $today,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cashBox->id, 'debit' => 100.1234, 'credit' => 0],
            ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 100.1234],
        ]);
        $journalService->post($e1);

        // Posted entry 2: Level 5 account 11191 +50.2500
        $e2 = $journalService->create([
            'date'           => $today,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $level5Petty->id, 'debit' => 50.2500, 'credit' => 0],
            ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 50.2500],
        ]);
        $journalService->post($e2);

        // Reversed entry + reversal must net to 0
        $e3 = $journalService->create([
            'date'           => $today,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cashBox->id, 'debit' => 999.0000, 'credit' => 0],
            ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 999.0000],
        ]);
        $journalService->post($e3);
        $journalService->reverse($e3->fresh());

        // Draft entry must NOT affect account balances
        $journalService->create([
            'date'           => $today,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cashBox->id, 'debit' => 5000.0000, 'credit' => 0],
            ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 5000.0000],
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->actingAs($this->admin)->get('/accounts');
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk();
        // Verify bounded query count (avoid N+1 across ~30+ accounts)
        $this->assertLessThan(25, $queryCount);

        $props = $response->viewData('page')['props'];
        $flatByCode = collect($props['flatAccounts'])->keyBy('code');

        $this->assertEquals(100.1234, (float) $flatByCode['1111']['natural_balance']);
        $this->assertEquals(50.25, (float) $flatByCode['11191']['natural_balance']);
        $this->assertEquals(50.25, (float) $flatByCode['1119']['natural_balance']);
        $this->assertEquals(150.3734, (float) $flatByCode['111']['natural_balance']);
        $this->assertEquals(150.3734, (float) $flatByCode['11']['natural_balance']);
        $this->assertEquals(150.3734, (float) $flatByCode['1']['natural_balance']);
        $this->assertEquals(150.3734, (float) $flatByCode['4100']['natural_balance']);
        $this->assertEquals(150.3734, (float) $props['metrics']['assets']);
        $this->assertEquals(150.3734, (float) $props['metrics']['revenue']);

        // Verify accountsTree reaches Level 5 recursively
        $assetsRoot = collect($props['accountsTree'])->firstWhere('code', '1');
        $currentAssets = collect($assetsRoot['children'])->firstWhere('code', '11');
        $cashNode = collect($currentAssets['children'])->firstWhere('code', '111');
        $pettyNode = collect($cashNode['children'])->firstWhere('code', '1119');
        $leaf5Node = collect($pettyNode['children'])->firstWhere('code', '11191');
        $this->assertNotNull($leaf5Node);
        $this->assertEquals(50.25, (float) $leaf5Node['natural_balance']);

        // ledgerRoute is now active with Phase 3 accounting.ledger
        $this->assertSame('/accounting/reports/ledger', $props['ledgerRoute']);
    }

    public function test_create_update_delete_and_level_five_limit_enforcement(): void
    {
        $expenseHeader = Account::where('code', '5200')->firstOrFail();

        // Create account
        $this->actingAs($this->admin)->post('/accounts', [
            'code'      => '5290',
            'name_ar'   => 'مصروف صيانة',
            'name_en'   => 'Maintenance Expense',
            'parent_id' => $expenseHeader->id,
            'type'      => 'expense',
            'nature'    => 'debit',
            'is_header' => false,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $created = Account::where('code', '5290')->firstOrFail();
        $this->assertEquals(3, $created->level);

        // Update account
        $this->actingAs($this->admin)->put("/accounts/{$created->id}", [
            'code'        => '5291',
            'name_ar'     => 'مصروف صيانة الأجهزة',
            'name_en'     => 'Device Maintenance',
            'parent_id'   => $expenseHeader->id,
            'type'        => 'expense',
            'nature'      => 'debit',
            'is_header'   => false,
            'description' => 'تحديث الوصف',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $created->refresh();
        $this->assertEquals('5291', $created->code);
        $this->assertEquals('مصروف صيانة الأجهزة', $created->name_ar);

        // Cannot modify code of system account
        $cashBox = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $this->actingAs($this->admin)->put("/accounts/{$cashBox->id}", [
            'code'      => '1199',
            'name_ar'   => $cashBox->name_ar,
            'parent_id' => $cashBox->parent_id,
            'type'      => $cashBox->type,
            'nature'    => $cashBox->nature,
        ])->assertSessionHasErrors('code');
        $this->assertEquals(AccountCodes::CASH, $cashBox->fresh()->code);

        // Cannot create a 6th level child under a level 5 account
        $lvl3 = Account::create([
            'code'      => '5280',
            'name_ar'   => 'تجميع مستوى 3',
            'type'      => 'expense',
            'nature'    => 'debit',
            'parent_id' => $expenseHeader->id,
            'is_header' => true,
        ]);
        $lvl4 = Account::create([
            'code'      => '52801',
            'name_ar'   => 'تجميع مستوى 4',
            'type'      => 'expense',
            'nature'    => 'debit',
            'parent_id' => $lvl3->id,
            'is_header' => true,
        ]);
        $lvl5 = Account::create([
            'code'      => '528011',
            'name_ar'   => 'حساب مستوى 5',
            'type'      => 'expense',
            'nature'    => 'debit',
            'parent_id' => $lvl4->id,
            'is_header' => true,
        ]);
        $this->assertEquals(5, $lvl5->level);

        $this->actingAs($this->admin)->post('/accounts', [
            'code'      => '5280111',
            'name_ar'   => 'حساب مستوى 6 مرفوض',
            'parent_id' => $lvl5->id,
            'type'      => 'expense',
            'nature'    => 'debit',
        ])->assertSessionHasErrors('parent_id');

        // Delete unused leaf succeeds
        $this->actingAs($this->admin)->delete("/accounts/{$created->id}")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('accounts', ['id' => $created->id]);
    }

    public function test_delete_and_toggle_active_protection_preserve_posted_journal_entries(): void
    {
        $cashBox = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $expenseHeader = Account::where('code', '5200')->firstOrFail();

        // System account cannot be deleted or deactivated
        $this->actingAs($this->admin)->delete("/accounts/{$cashBox->id}")
            ->assertSessionHasErrors('error');
        $this->assertDatabaseHas('accounts', ['id' => $cashBox->id]);

        $this->actingAs($this->admin)->post("/accounts/{$cashBox->id}/toggle-active")
            ->assertSessionHasErrors('error');
        $this->assertTrue($cashBox->fresh()->is_active);

        // Account linked to active Treasury cannot be deactivated or deleted
        $linkedCash = Account::create([
            'code'      => '1118',
            'name_ar'   => 'خزينة فرعية مربوطة',
            'type'      => 'asset',
            'nature'    => 'debit',
            'parent_id' => Account::where('code', '111')->firstOrFail()->id,
        ]);
        Treasury::create([
            'branch_id'  => $this->branch1->id,
            'name'       => 'خزينة فرعية',
            'account_id' => $linkedCash->id,
            'is_default' => false,
            'is_active'  => true,
        ]);

        $this->actingAs($this->admin)->post("/accounts/{$linkedCash->id}/toggle-active")
            ->assertSessionHasErrors('error');
        $this->assertTrue($linkedCash->fresh()->is_active);

        $this->actingAs($this->admin)->delete("/accounts/{$linkedCash->id}")
            ->assertSessionHasErrors('error');
        $this->assertDatabaseHas('accounts', ['id' => $linkedCash->id]);

        // Unlinked account with posted journal entry: cannot be deleted, CAN be deactivated without touching posted entry
        $customExpense = Account::create([
            'code'      => '5295',
            'name_ar'   => 'مصروف تاريخي',
            'type'      => 'expense',
            'nature'    => 'debit',
            'parent_id' => $expenseHeader->id,
        ]);

        $this->actingAs($this->admin);
        $journalService = app(JournalService::class);
        $entry = $journalService->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $customExpense->id, 'debit' => 250.00, 'credit' => 0],
            ['account_id' => $cashBox->id, 'debit' => 0, 'credit' => 250.00],
        ]);
        $postedEntry = $journalService->post($entry);

        // Deletion blocked
        $this->actingAs($this->admin)->delete("/accounts/{$customExpense->id}")
            ->assertSessionHasErrors('error');
        $this->assertDatabaseHas('accounts', ['id' => $customExpense->id]);

        // Deactivation succeeds and leaves posted journal entry intact
        $this->actingAs($this->admin)->post("/accounts/{$customExpense->id}/toggle-active")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertFalse($customExpense->fresh()->is_active);
        $this->assertEquals('posted', JournalEntry::findOrFail($postedEntry->id)->status);
        $this->assertEquals(250.0, $journalService->accountBalance($customExpense));

        // Re-activation succeeds
        $this->actingAs($this->admin)->post("/accounts/{$customExpense->id}/toggle-active")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertTrue($customExpense->fresh()->is_active);
    }

    public function test_permissions_branch_isolation_and_safe_csv_export(): void
    {
        $cashBox = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $revAcc = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();
        $expenseHeader = Account::where('code', '5200')->firstOrFail();

        $this->actingAs($this->admin);
        $journalService = app(JournalService::class);
        $today = now()->toDateString();

        // Branch 1 revenue = 300
        $e1 = $journalService->create([
            'date'           => $today,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cashBox->id, 'debit' => 300, 'credit' => 0],
            ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 300],
        ]);
        $journalService->post($e1);

        // Branch 2 revenue = 700
        $e2 = $journalService->create([
            'date'           => $today,
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch2->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cashBox->id, 'debit' => 700, 'credit' => 0],
            ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 700],
        ]);
        $journalService->post($e2);

        // 1. Unauthorized user blocked (403)
        $noPermUser = $this->createNoPermUser();
        $this->actingAs($noPermUser)->get('/accounts')->assertStatus(403);
        $this->actingAs($noPermUser)->post('/accounts', [])->assertStatus(403);
        $this->actingAs($noPermUser)->put("/accounts/{$cashBox->id}", [])->assertStatus(403);
        $this->actingAs($noPermUser)->delete("/accounts/{$cashBox->id}")->assertStatus(403);
        $this->actingAs($noPermUser)->post("/accounts/{$cashBox->id}/toggle-active")->assertStatus(403);

        // 2. Read-only user with accounts.list.view on Branch 1:
        // sees ONLY Branch 1 balance (300), and cannot mutate (403)
        $branch1Viewer = User::factory()->create(['branch_id' => $this->branch1->id]);
        $branch1Viewer->givePermissionTo(Permission::findOrCreate('accounts.list.view', 'web'));

        $b1Res = $this->actingAs($branch1Viewer)->get('/accounts');
        $b1Res->assertOk();
        $b1Flat = collect($b1Res->viewData('page')['props']['flatAccounts'])->keyBy('code');
        $this->assertEquals(300.0, (float) $b1Flat['1111']['natural_balance']);
        $this->assertEquals(300.0, (float) $b1Flat['4100']['natural_balance']);

        $this->actingAs($branch1Viewer)->post('/accounts', [
            'code'    => '5299',
            'name_ar' => 'غير مصرح',
            'type'    => 'expense',
        ])->assertStatus(403);

        // 3. User with accounts.view but NO branch_id and NO branches.view_all sees 0 balances
        $unassignedUser = User::factory()->create(['branch_id' => null]);
        $unassignedUser->givePermissionTo(Permission::findOrCreate('accounts.view', 'web'));
        $uRes = $this->actingAs($unassignedUser)->get('/accounts');
        $uRes->assertOk();
        $uFlat = collect($uRes->viewData('page')['props']['flatAccounts'])->keyBy('code');
        $this->assertEquals(0.0, (float) $uFlat['1111']['natural_balance']);

        // 4. Safe CSV export with formula injection neutralization + filter
        Account::create([
            'code'      => '5298',
            'name_ar'   => '=SUM(1,1) حساب اختبار',
            'type'      => 'expense',
            'nature'    => 'debit',
            'parent_id' => $expenseHeader->id,
        ]);

        $csvRes = $this->actingAs($this->admin)->get('/accounts?export=csv&type=expense&search=5298');
        $csvRes->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString("'=SUM(1,1) حساب اختبار", $csvContent);
        $this->assertStringNotContainsString('1111', $csvContent);
    }

    public function test_prevent_moving_or_reclassifying_account_or_header_when_subtree_has_journal_lines(): void
    {
        $cashBox = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $expenseRoot = Account::where('code', '5')->firstOrFail();
        $assetCurrentHeader = Account::where('code', '11')->firstOrFail();

        $parentGroup = Account::create([
            'code'      => '5270',
            'name_ar'   => 'مجموعة مصروفات اختبارية',
            'type'      => 'expense',
            'nature'    => 'debit',
            'parent_id' => $expenseRoot->id,
            'is_header' => true,
        ]);

        $altExpenseGroup = Account::create([
            'code'      => '5275',
            'name_ar'   => 'مجموعة مصروفات بديلة',
            'type'      => 'expense',
            'nature'    => 'debit',
            'parent_id' => $expenseRoot->id,
            'is_header' => true,
        ]);

        $childExpense = Account::create([
            'code'      => '5271',
            'name_ar'   => 'مصروف فرعي له قيود',
            'type'      => 'expense',
            'nature'    => 'debit',
            'parent_id' => $parentGroup->id,
        ]);

        $this->actingAs($this->admin);
        $journalService = app(JournalService::class);
        $entry = $journalService->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $childExpense->id, 'debit' => 125.50, 'credit' => 0],
            ['account_id' => $cashBox->id, 'debit' => 0, 'credit' => 125.50],
        ]);
        $journalService->post($entry);

        // 1. Moving posted leaf account to another parent is rejected (HTTP + Model)
        $this->actingAs($this->admin)->put("/accounts/{$childExpense->id}", [
            'code'      => $childExpense->code,
            'name_ar'   => $childExpense->name_ar,
            'parent_id' => $altExpenseGroup->id,
            'type'      => 'expense',
            'nature'    => 'debit',
        ])->assertSessionHasErrors('parent_id');
        $this->assertEquals($parentGroup->id, $childExpense->fresh()->parent_id);

        try {
            $childExpense->update(['parent_id' => $altExpenseGroup->id]);
            $this->fail('Expected DomainException when moving account with journal lines.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('قيود يومية', $e->getMessage());
        }

        // 2. Moving parent header account whose descendant has journal lines is rejected (HTTP + Model)
        $this->actingAs($this->admin)->put("/accounts/{$parentGroup->id}", [
            'code'      => $parentGroup->code,
            'name_ar'   => $parentGroup->name_ar,
            'parent_id' => $assetCurrentHeader->id,
            'type'      => 'expense',
            'nature'    => 'debit',
            'is_header' => true,
        ])->assertSessionHasErrors('parent_id');
        $this->assertEquals($expenseRoot->id, $parentGroup->fresh()->parent_id);

        try {
            $parentGroup->update(['parent_id' => $assetCurrentHeader->id]);
            $this->fail('Expected DomainException when moving header with posted descendant.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('قيود يومية', $e->getMessage());
        }

        // 3. Reclassifying type or nature of posted account or its parent header is rejected
        $this->actingAs($this->admin)->put("/accounts/{$childExpense->id}", [
            'code'      => $childExpense->code,
            'name_ar'   => $childExpense->name_ar,
            'parent_id' => $parentGroup->id,
            'type'      => 'revenue',
            'nature'    => 'credit',
        ])->assertSessionHasErrors(['type', 'nature']);
        $this->assertEquals('expense', $childExpense->fresh()->type);

        $this->actingAs($this->admin)->put("/accounts/{$parentGroup->id}", [
            'code'      => $parentGroup->code,
            'name_ar'   => $parentGroup->name_ar,
            'parent_id' => $expenseRoot->id,
            'type'      => 'asset',
            'nature'    => 'debit',
            'is_header' => true,
        ])->assertSessionHasErrors('type');
        $this->assertEquals('expense', $parentGroup->fresh()->type);
        $this->assertEquals('expense', $childExpense->fresh()->type);

        // 4. Deleting account with draft journal entry OR parent with children is rejected
        $draftAccount = Account::create([
            'code'      => '5272',
            'name_ar'   => 'حساب عليه قيد مسودة',
            'type'      => 'expense',
            'nature'    => 'debit',
            'parent_id' => $altExpenseGroup->id,
        ]);
        $journalService->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $draftAccount->id, 'debit' => 10, 'credit' => 0],
            ['account_id' => $cashBox->id, 'debit' => 0, 'credit' => 10],
        ]);

        $this->actingAs($this->admin)->delete("/accounts/{$draftAccount->id}")
            ->assertSessionHasErrors('error');
        $this->assertDatabaseHas('accounts', ['id' => $draftAccount->id]);

        $this->actingAs($this->admin)->delete("/accounts/{$parentGroup->id}")
            ->assertSessionHasErrors('error');
        $this->assertDatabaseHas('accounts', ['id' => $parentGroup->id]);
    }

    public function test_header_with_direct_historical_lines_and_children_rolls_up_without_double_counting_at_four_decimals(): void
    {
        $cashBox = Account::where('code', AccountCodes::CASH)->firstOrFail();
        $revAcc = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail();
        $expenseRoot = Account::where('code', '5')->firstOrFail();

        $parentWithHistorical = Account::create([
            'code'      => '5260',
            'name_ar'   => 'حساب أب له حركة تاريخية وأبناء',
            'type'      => 'expense',
            'nature'    => 'debit',
            'parent_id' => $expenseRoot->id,
            'is_header' => false,
        ]);

        // Historical posted entry directly on parent BEFORE it gained children
        $this->actingAs($this->admin);
        $journalService = app(JournalService::class);
        $eParent = $journalService->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $parentWithHistorical->id, 'debit' => 100.0001, 'credit' => 0],
            ['account_id' => $cashBox->id, 'debit' => 0, 'credit' => 100.0001],
        ]);
        $journalService->post($eParent);

        // Simulate legacy child inserted directly under parent (preserving historical direct lines)
        $legacyChild = new Account([
            'code'      => '5261',
            'name_ar'   => 'ابن تاريخي',
            'type'      => 'expense',
            'nature'    => 'debit',
            'parent_id' => $parentWithHistorical->id,
            'level'     => 3,
            'is_header' => false,
            'is_parent' => false,
            'is_active' => true,
        ]);
        Account::withoutEvents(fn () => $legacyChild->save());

        $eChild = $journalService->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $legacyChild->id, 'debit' => 200.0002, 'credit' => 0],
            ['account_id' => $cashBox->id, 'debit' => 0, 'credit' => 200.0002],
        ]);
        $journalService->post($eChild);

        // Also test a reversed entry + reversal on child = net 0
        $eRev = $journalService->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $legacyChild->id, 'debit' => 0.0003, 'credit' => 0],
            ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 0.0003],
        ]);
        $journalService->post($eRev);
        $journalService->reverse($eRev->fresh());

        // Add fractional child entry on branch 2 to check branches.view_all + branch filter precision
        $eBranch2 = $journalService->create([
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch2->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $legacyChild->id, 'debit' => 0.0004, 'credit' => 0],
            ['account_id' => $cashBox->id, 'debit' => 0, 'credit' => 0.0004],
        ]);
        $journalService->post($eBranch2);

        // All branches view: parent = 100.0001 + (200.0002 + 0.0004) = 300.0007 (NO double counting)
        $allRes = $this->actingAs($this->admin)->get('/accounts');
        $allRes->assertOk();
        $allProps = $allRes->viewData('page')['props'];
        $allFlat = collect($allProps['flatAccounts'])->keyBy('code');

        $this->assertSame('200.0006', $allFlat['5261']['natural_balance_decimal']);
        $this->assertSame('300.0007', $allFlat['5260']['natural_balance_decimal']);
        $this->assertSame('300.0007', $allFlat['5']['natural_balance_decimal']);
        $this->assertEquals(300.0007, (float) $allProps['metrics']['expense']);
        $this->assertSame('0.0000', $allFlat['4100']['natural_balance_decimal']);

        // Branch 1 filter by admin (branches.view_all) = 100.0001 + 200.0002 = 300.0003
        $b1Res = $this->actingAs($this->admin)->get('/accounts?branch_id=' . $this->branch1->id);
        $b1Flat = collect($b1Res->viewData('page')['props']['flatAccounts'])->keyBy('code');
        $this->assertSame('300.0003', $b1Flat['5260']['natural_balance_decimal']);

        // Branch 2 user without branches.view_all sees ONLY 0.0004
        $b2User = User::factory()->create(['branch_id' => $this->branch2->id]);
        $b2User->givePermissionTo(Permission::findOrCreate('accounts.view', 'web'));
        $b2Res = $this->actingAs($b2User)->get('/accounts');
        $b2Flat = collect($b2Res->viewData('page')['props']['flatAccounts'])->keyBy('code');
        $this->assertSame('0.0004', $b2Flat['5261']['natural_balance_decimal']);
        $this->assertSame('0.0004', $b2Flat['5260']['natural_balance_decimal']);
    }

    public function test_audit017_accounts_view_only_cannot_mutate_and_write_permissions_succeed(): void
    {
        $expenseRoot = Account::where('code', '5')->firstOrFail();

        $viewer = User::factory()->create(['branch_id' => $this->branch1->id]);
        $viewer->givePermissionTo(Permission::findOrCreate('accounts.view', 'web'));

        // View-only user gets can.create/edit/delete = false and 403 on mutations
        $this->actingAs($viewer)->get('/accounts')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('can.create', false)
                ->where('can.edit', false)
                ->where('can.delete', false)
                ->where('can.toggle_active', false)
            );

        $this->actingAs($viewer)->post('/accounts', [
            'code'      => '5291',
            'name_ar'   => 'حساب غير مصرح',
            'type'      => 'expense',
            'parent_id' => $expenseRoot->id,
        ])->assertForbidden();

        $targetAcc = Account::create([
            'code'      => '5292',
            'name_ar'   => 'حساب للاختبار',
            'type'      => 'expense',
            'nature'    => 'debit',
            'parent_id' => $expenseRoot->id,
        ]);

        $this->actingAs($viewer)->put("/accounts/{$targetAcc->id}", [
            'code'      => '5292',
            'name_ar'   => 'تعديل غير مصرح',
            'type'      => 'expense',
            'parent_id' => $expenseRoot->id,
        ])->assertForbidden();
        $this->actingAs($viewer)->post("/accounts/{$targetAcc->id}/toggle-active")->assertForbidden();
        $this->actingAs($viewer)->delete("/accounts/{$targetAcc->id}")->assertForbidden();

        // Writer with accounts.create + accounts.edit + accounts.delete succeeds
        $writer = User::factory()->create(['branch_id' => $this->branch1->id]);
        foreach (['accounts.view', 'accounts.create', 'accounts.edit', 'accounts.delete'] as $perm) {
            $writer->givePermissionTo(Permission::findOrCreate($perm, 'web'));
        }

        $this->actingAs($writer)->post('/accounts', [
            'code'      => '5293',
            'name_ar'   => 'حساب مصرح',
            'type'      => 'expense',
            'parent_id' => $expenseRoot->id,
        ])->assertRedirect();
        $this->assertDatabaseHas('accounts', ['code' => '5293']);

        $this->actingAs($writer)->put("/accounts/{$targetAcc->id}", [
            'code'      => '5292',
            'name_ar'   => 'تعديل مصرح',
            'type'      => 'expense',
            'parent_id' => $expenseRoot->id,
        ])->assertRedirect();
        $this->assertSame('تعديل مصرح', $targetAcc->fresh()->name_ar);

        $this->actingAs($writer)->delete("/accounts/{$targetAcc->id}")->assertRedirect();
        $this->assertDatabaseMissing('accounts', ['id' => $targetAcc->id]);
    }

    public function test_accounts_section_routes_render_real_components_and_enforce_permissions_and_branch_isolation(): void
    {
        $unauthUser = User::factory()->create(['branch_id' => $this->branch1->id]);

        $this->actingAs($unauthUser)->get('/accounts/trial-balance')->assertForbidden();
        $this->actingAs($unauthUser)->get('/accounts/cash-flow')->assertForbidden();
        $this->actingAs($unauthUser)->get('/accounts/collected-invoices')->assertForbidden();

        $b1AccountViewer = User::factory()->create(['branch_id' => $this->branch1->id]);
        foreach (['accounts.trial_balance.view', 'accounts.cash_flow.view', 'accounts.collected_invoices.view'] as $perm) {
            $b1AccountViewer->givePermissionTo(Permission::findOrCreate($perm, 'web'));
        }

        $this->actingAs($b1AccountViewer)->get('/accounts/trial-balance')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Accounting/Reports/TrialBalance'));

        $this->actingAs($b1AccountViewer)->get('/accounts/cash-flow')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Accounting/Reports/CashFlow'));

        // Collected invoices branch isolation: Branch 1 user sees only Branch 1 collected invoices
        $wh1 = \App\Models\Warehouse::factory()->create(['branch_id' => $this->branch1->id]);
        $wh2 = \App\Models\Warehouse::factory()->create(['branch_id' => $this->branch2->id]);

        \App\Models\SaleOrder::factory()->create([
            'order_number'   => 'INV-COL-B1',
            'branch_id'      => $this->branch1->id,
            'warehouse_id'   => $wh1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'total_amount'   => 500,
            'paid_amount'    => 300,
            'payment_status' => 'partial',
            'status'         => 'confirmed',
        ]);
        \App\Models\SaleOrder::factory()->create([
            'order_number'   => 'INV-COL-B2',
            'branch_id'      => $this->branch2->id,
            'warehouse_id'   => $wh2->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'total_amount'   => 900,
            'paid_amount'    => 900,
            'payment_status' => 'paid',
            'status'         => 'confirmed',
        ]);

        $this->actingAs($b1AccountViewer)->get('/accounts/collected-invoices')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Accounts/CollectedInvoices')
                ->where('summary.invoices_count', 1)
                ->where('summary.paid_amount', 300)
                ->where('invoices.data.0.order_number', 'INV-COL-B1')
            );
    }
}
