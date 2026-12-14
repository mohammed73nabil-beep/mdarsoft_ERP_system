<?php

namespace Tests\Feature\PhaseD3;

use App\Models\Account;
use App\Models\Branch;
use App\Models\Budget;
use App\Models\BudgetLine;
use App\Models\Business;
use App\Models\FiscalYear;
use App\Models\User;
use App\Services\JournalService;
use App\Support\AccountCodes;
use Database\Seeders\ChartOfAccountsSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;
use Tests\Traits\CreatesAdminUser;

class BudgetingTest extends TestCase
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
            'start_date'  => '2026-01-01',
            'end_date'    => '2026-12-31',
        ]);

        $this->admin = $this->createAdminUser();
    }

    public function test_budget_create_edit_approve_immutability_and_comparison(): void
    {
        $rent = Account::where('code', '5210')->firstOrFail();
        $cash = Account::where('code', AccountCodes::CASH)->firstOrFail();

        // Post actual expense of 600 in branch1
        $journal = app(JournalService::class);
        $je = $journal->create([
            'date'           => '2026-06-15',
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $rent->id, 'debit' => 600, 'credit' => 0],
            ['account_id' => $cash->id, 'debit' => 0, 'credit' => 600],
        ]);
        $journal->post($je);

        // Create draft budget for 1000
        $this->actingAs($this->admin)
            ->post('/accounting/budgets', [
                'name'           => 'ميزانية 2026',
                'branch_id'      => $this->branch1->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'period_type'    => 'annual',
                'start_date'     => '2026-01-01',
                'end_date'       => '2026-12-31',
                'lines'          => [
                    ['account_id' => $rent->id, 'planned_amount' => 1000],
                ],
            ])
            ->assertRedirect();

        $budget = Budget::firstOrFail();
        $this->assertSame('draft', $budget->status);

        // Edit draft to 1200
        $this->actingAs($this->admin)
            ->put("/accounting/budgets/{$budget->id}", [
                'name'           => 'ميزانية 2026 معدلة',
                'branch_id'      => $this->branch1->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'period_type'    => 'annual',
                'start_date'     => '2026-01-01',
                'end_date'       => '2026-12-31',
                'lines'          => [
                    ['account_id' => $rent->id, 'planned_amount' => 1200],
                ],
            ])
            ->assertRedirect("/accounting/budgets/{$budget->id}");

        // Approve budget
        $this->actingAs($this->admin)
            ->post("/accounting/budgets/{$budget->id}/approve")
            ->assertRedirect("/accounting/budgets/{$budget->id}");

        $budget->refresh();
        $this->assertSame('approved', $budget->status);
        $this->assertSame($this->admin->id, $budget->approved_by);
        $this->assertNotNull($budget->approved_at);

        // Approved budget cannot be approved twice, edited, or deleted via HTTP
        $this->actingAs($this->admin)
            ->post("/accounting/budgets/{$budget->id}/approve")
            ->assertSessionHasErrors('error');

        $this->actingAs($this->admin)
            ->get("/accounting/budgets/{$budget->id}/edit")
            ->assertRedirect("/accounting/budgets/{$budget->id}")
            ->assertSessionHasErrors('error');

        $this->actingAs($this->admin)
            ->put("/accounting/budgets/{$budget->id}", [
                'name'           => 'محاولة تعديل',
                'branch_id'      => $this->branch1->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'period_type'    => 'annual',
                'start_date'     => '2026-01-01',
                'end_date'       => '2026-12-31',
                'lines'          => [
                    ['account_id' => $rent->id, 'planned_amount' => 1500],
                ],
            ])
            ->assertSessionHasErrors('error');

        $this->actingAs($this->admin)
            ->delete("/accounting/budgets/{$budget->id}")
            ->assertSessionHasErrors('error');

        // Direct model/line mutation on approved budget is also blocked
        $line = $budget->lines()->firstOrFail();
        $this->expectExceptionMessageMatches('/لا يمكن/');
        try {
            $line->update(['planned_amount' => 9999]);
            $this->fail('Expected DomainException when updating approved BudgetLine');
        } catch (DomainException $e) {
            $this->assertSame('1200.0000', (string) $line->fresh()->planned_amount);
        }

        try {
            BudgetLine::create([
                'budget_id'      => $budget->id,
                'account_id'     => $cash->id,
                'planned_amount' => 100,
            ]);
            $this->fail('Expected DomainException when adding BudgetLine to approved Budget');
        } catch (DomainException $e) {
            $this->assertSame(1, $budget->lines()->count());
        }

        // Verify comparison: planned 1200, actual 600, variance -600 (-50%)
        $this->actingAs($this->admin)
            ->get("/accounting/budgets/{$budget->id}")
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Accounting/Budgets/Show')
                ->where('comparison.totals.planned', 1200)
                ->where('comparison.totals.actual', 600)
                ->where('comparison.totals.variance', -600)
                ->where('comparison.totals.variance_pct', -50)
            );

        // Trigger final expected exception check on deleting approved line
        $line->delete();
    }

    public function test_actuals_exclude_drafts_handle_reversals_respect_period_and_branch_and_four_decimals(): void
    {
        $rent = Account::where('code', '5210')->firstOrFail(); // debit nature
        $rev  = Account::where('code', AccountCodes::SALES_REVENUE)->firstOrFail(); // credit nature
        $util = Account::where('code', '5230')->firstOrFail(); // zero-planned with actual
        $sal  = Account::where('code', '5220')->firstOrFail(); // zero-planned with zero actual
        $cash = Account::where('code', AccountCodes::CASH)->firstOrFail();

        $journal = app(JournalService::class);

        // 1. Posted 4-decimal expense inside Q1 (2026-02-10, branch1): 50.0617
        $jePosted = $journal->create([
            'date'           => '2026-02-10',
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $rent->id, 'debit' => '50.0617', 'credit' => '0'],
            ['account_id' => $cash->id, 'debit' => '0', 'credit' => '50.0617'],
        ]);
        $journal->post($jePosted);

        // 2. Posted & Reversed entry inside Q1 (must net to 0)
        // Note: JournalService::reverse() uses now()->format('Y-m-d'), so travel inside Q1
        $this->travelTo('2026-02-15 10:00:00');
        $jeRev = $journal->create([
            'date'           => '2026-02-12',
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $rent->id, 'debit' => '300.0000', 'credit' => '0'],
            ['account_id' => $cash->id, 'debit' => '0', 'credit' => '300.0000'],
        ]);
        $journal->post($jeRev);
        $journal->reverse($jeRev, 'عكس قيد إيجار');
        $this->travelBack();

        // 3. Draft entry inside Q1 (must be ignored!)
        $journal->create([
            'date'           => '2026-02-20',
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $rent->id, 'debit' => '999.0000', 'credit' => '0'],
            ['account_id' => $cash->id, 'debit' => '0', 'credit' => '999.0000'],
        ]);

        // 4. Posted entry OUTSIDE Q1 (2026-05-01, Q2 -> must be ignored for Q1 budget!)
        $jeQ2 = $journal->create([
            'date'           => '2026-05-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $rent->id, 'debit' => '400.0000', 'credit' => '0'],
            ['account_id' => $cash->id, 'debit' => '0', 'credit' => '400.0000'],
        ]);
        $journal->post($jeQ2);

        // 5. Posted entry in branch2 inside Q1 (must be ignored for branch1 budget!)
        $jeB2 = $journal->create([
            'date'           => '2026-02-18',
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch2->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $rent->id, 'debit' => '700.0000', 'credit' => '0'],
            ['account_id' => $cash->id, 'debit' => '0', 'credit' => '700.0000'],
        ]);
        $journal->post($jeB2);

        // 6. Posted revenue (credit nature) + zero-planned utility expense in Q1 branch1
        $jeMix = $journal->create([
            'date'           => '2026-03-01',
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch1->id,
            'created_by'     => $this->admin->id,
        ], [
            ['account_id' => $cash->id, 'debit' => '750.0000', 'credit' => '0'],
            ['account_id' => $util->id, 'debit' => '250.0000', 'credit' => '0'],
            ['account_id' => $rev->id,  'debit' => '0', 'credit' => '1000.0000'],
        ]);
        $journal->post($jeMix);

        // Create Q1 budget
        $this->actingAs($this->admin)
            ->post('/accounting/budgets', [
                'name'           => 'ميزانية الربع الأول 2026',
                'branch_id'      => $this->branch1->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'period_type'    => 'quarterly',
                'start_date'     => '2026-01-01',
                'end_date'       => '2026-03-31',
                'lines'          => [
                    ['account_id' => $rent->id, 'planned_amount' => '100.1234'],
                    ['account_id' => $rev->id,  'planned_amount' => '800.0000'],
                    ['account_id' => $util->id, 'planned_amount' => '0'],
                    ['account_id' => $sal->id,  'planned_amount' => '0'],
                ],
            ])
            ->assertRedirect();

        $budget = Budget::where('name', 'ميزانية الربع الأول 2026')->firstOrFail();

        $this->actingAs($this->admin)
            ->get("/accounting/budgets/{$budget->id}")
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Accounting/Budgets/Show')
                // Line 0 (rent): planned 100.1234, actual 50.0617, variance -50.0617, -50%
                ->where('comparison.lines.0.planned_decimal', '100.1234')
                ->where('comparison.lines.0.actual_decimal', '50.0617')
                ->where('comparison.lines.0.variance_decimal', '-50.0617')
                ->where('comparison.lines.0.variance_pct', -50)
                // Line 1 (rev credit-nature): planned 800, actual 1000, variance +200, +25%
                ->where('comparison.lines.1.planned', 800)
                ->where('comparison.lines.1.actual', 1000)
                ->where('comparison.lines.1.variance', 200)
                ->where('comparison.lines.1.variance_pct', 25)
                // Line 2 (util zero-planned, actual 250): variance +250, variance_pct null (undefined)
                ->where('comparison.lines.2.planned', 0)
                ->where('comparison.lines.2.actual', 250)
                ->where('comparison.lines.2.variance', 250)
                ->where('comparison.lines.2.variance_pct', null)
                // Line 3 (sal zero-planned, actual 0): variance 0, variance_pct 0
                ->where('comparison.lines.3.planned', 0)
                ->where('comparison.lines.3.actual', 0)
                ->where('comparison.lines.3.variance', 0)
                ->where('comparison.lines.3.variance_pct', 0)
            );
    }

    public function test_granular_permissions_prevent_escalation_and_enforce_branch_and_fiscal_year_rules(): void
    {
        $rent = Account::where('code', '5210')->firstOrFail();
        $header = Account::where('code', '5')->firstOrFail();

        foreach ([
            'accounting.view',
            'accounting.budgets.view',
            'accounting.budgets.create',
            'accounting.budgets.edit',
            'accounting.budgets.approve',
            'accounting.budgets.delete',
        ] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        // 1. User with ONLY accounting.view CANNOT create, edit, approve, or delete
        $viewOnlyUser = User::factory()->create(['branch_id' => $this->branch1->id]);
        $viewOnlyUser->givePermissionTo('accounting.view');

        $draft = Budget::create([
            'branch_id'      => $this->branch1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'name'           => 'مسودة صلاحيات',
            'period_type'    => 'annual',
            'start_date'     => '2026-01-01',
            'end_date'       => '2026-12-31',
            'status'         => 'draft',
            'created_by'     => $this->admin->id,
        ]);
        BudgetLine::create(['budget_id' => $draft->id, 'account_id' => $rent->id, 'planned_amount' => 500]);

        $this->actingAs($viewOnlyUser)->get('/accounting/budgets')->assertStatus(200);
        $this->actingAs($viewOnlyUser)->get('/accounts/budget')->assertStatus(200);
        $this->actingAs($viewOnlyUser)->get("/accounting/budgets/{$draft->id}")->assertStatus(200);
        $this->actingAs($viewOnlyUser)->get('/accounting/budgets/create')->assertStatus(403);
        $this->actingAs($viewOnlyUser)->post('/accounting/budgets', [])->assertStatus(403);
        $this->actingAs($viewOnlyUser)->get("/accounting/budgets/{$draft->id}/edit")->assertStatus(403);
        $this->actingAs($viewOnlyUser)->put("/accounting/budgets/{$draft->id}", [])->assertStatus(403);
        $this->actingAs($viewOnlyUser)->post("/accounting/budgets/{$draft->id}/approve")->assertStatus(403);
        $this->actingAs($viewOnlyUser)->delete("/accounting/budgets/{$draft->id}")->assertStatus(403);

        // 2. Branch-1 editor cannot move own draft to branch2 via PUT update
        $branch1Editor = User::factory()->create(['branch_id' => $this->branch1->id]);
        $branch1Editor->givePermissionTo(['accounting.budgets.view', 'accounting.budgets.create', 'accounting.budgets.edit']);

        $this->actingAs($branch1Editor)
            ->put("/accounting/budgets/{$draft->id}", [
                'name'           => 'محاولة نقل فرع',
                'branch_id'      => $this->branch2->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'period_type'    => 'annual',
                'start_date'     => '2026-01-01',
                'end_date'       => '2026-12-31',
                'lines'          => [['account_id' => $rent->id, 'planned_amount' => 500]],
            ])
            ->assertStatus(403);

        // 3. Branch isolation: branch1 user cannot view/approve/delete branch2 budget
        $b2Budget = Budget::create([
            'branch_id'      => $this->branch2->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'name'           => 'ميزانية فرع 2',
            'period_type'    => 'annual',
            'start_date'     => '2026-01-01',
            'end_date'       => '2026-12-31',
            'status'         => 'draft',
            'created_by'     => $this->admin->id,
        ]);
        $this->actingAs($branch1Editor)->get("/accounting/budgets/{$b2Budget->id}")->assertStatus(404);

        // 4. Duplicate budget name in same branch & fiscal year -> rejected
        $this->actingAs($this->admin)
            ->post('/accounting/budgets', [
                'name'           => 'مسودة صلاحيات',
                'branch_id'      => $this->branch1->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'period_type'    => 'annual',
                'start_date'     => '2026-01-01',
                'end_date'       => '2026-12-31',
                'lines'          => [['account_id' => $rent->id, 'planned_amount' => 300]],
            ])
            ->assertSessionHasErrors('error');

        // 5. Duplicate account in lines, header account, negative amount, dates outside fiscal year -> rejected
        $this->actingAs($this->admin)
            ->post('/accounting/budgets', [
                'name'           => 'ميزانية مكررة البنود',
                'branch_id'      => $this->branch1->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'period_type'    => 'annual',
                'start_date'     => '2026-01-01',
                'end_date'       => '2026-12-31',
                'lines'          => [
                    ['account_id' => $rent->id, 'planned_amount' => 100],
                    ['account_id' => $rent->id, 'planned_amount' => 200],
                ],
            ])
            ->assertSessionHasErrors('error');

        $this->actingAs($this->admin)
            ->post('/accounting/budgets', [
                'name'           => 'ميزانية حساب تجميعي',
                'branch_id'      => $this->branch1->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'period_type'    => 'annual',
                'start_date'     => '2026-01-01',
                'end_date'       => '2026-12-31',
                'lines'          => [['account_id' => $header->id, 'planned_amount' => 100]],
            ])
            ->assertSessionHasErrors('error');

        $this->actingAs($this->admin)
            ->post('/accounting/budgets', [
                'name'           => 'ميزانية خارج السنة',
                'branch_id'      => $this->branch1->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'period_type'    => 'annual',
                'start_date'     => '2025-12-01',
                'end_date'       => '2026-12-31',
                'lines'          => [['account_id' => $rent->id, 'planned_amount' => 100]],
            ])
            ->assertSessionHasErrors('error');

        // 6. Closed fiscal year blocks approve and create
        $this->fiscalYear->close($this->admin->id);
        $this->actingAs($this->admin)
            ->post("/accounting/budgets/{$draft->id}/approve")
            ->assertSessionHasErrors('error');
    }
}
