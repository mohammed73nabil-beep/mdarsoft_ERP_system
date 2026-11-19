<?php

namespace Tests\Feature\PhaseC2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\Quotation;
use App\Models\SaleDraft;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * اختبارات عزل الفروع وتصدير CSV — دفعة 0 (ADR-39, ADR-45)
 *
 * الاختبارات (11):
 *  1. SaleOrder list: مستخدم بلا view_all وبلا branch_id → 0 نتائج
 *  2. SaleOrder list: مستخدم بـ branch_id → يرى فرعه فقط
 *  3. SaleOrder list: مستخدم بـ branch_id → لا يرى الفرع الآخر
 *  4. SaleOrder list: مدير view_all → يرى جميع الفروع
 *  5. CSV export: مستخدم بـ branch_id → سجل واحد في CSV
 *  6. CSV export: مستخدم بلا branch_id → رأس فقط بلا بيانات
 *  7. Quotation list: مستخدم بلا branch_id → 0 نتائج
 *  8. Quotation list: مستخدم بـ branch_id → يرى فرعه فقط
 *  9. SaleDraft list: مستخدم بلا branch_id → 0 نتائج
 * 10. SaleDraft list: مستخدم بـ branch_id → يرى فرعه فقط
 * 11. SaleReturn list: مستخدم بلا branch_id → 0 نتائج
 */
class SalesBranchIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchA;
    protected Branch $branchB;
    protected Warehouse $warehouseA;
    protected Warehouse $warehouseB;
    protected FiscalYear $fiscalYear;
    protected Contact $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branchA    = Branch::factory()->create(['name' => 'الفرع أ']);
        $this->branchB    = Branch::factory()->create(['name' => 'الفرع ب']);
        $this->warehouseA = Warehouse::factory()->create(['branch_id' => $this->branchA->id]);
        $this->warehouseB = Warehouse::factory()->create(['branch_id' => $this->branchB->id]);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->customer   = Contact::factory()->customer()->create();

        // إنشاء جميع الصلاحيات المطلوبة
        $perms = [
            'sales.all.view',
            'sales.create.view',
            'sales.quotations_list.view',
            'sales.quotation_create.view',
            'sales.drafts_list.view',
            'sales.draft_create.view',
            'sales.returns_list.view',
            'branches.view_all',
        ];
        foreach ($perms as $perm) {
            Permission::findOrCreate($perm, 'web');
        }
    }

    // ─── أدوات مساعدة ───────────────────────────────────────────────────────

    /**
     * مستخدم مرتبط بفرع محدد + صلاحية محددة
     */
    private function makeUserWithBranch(Branch $branch, string ...$permissions): User
    {
        $user = User::factory()->create(['branch_id' => $branch->id, 'is_active' => true]);
        foreach ($permissions as $p) {
            $user->givePermissionTo($p);
        }
        return $user;
    }

    /**
     * مستخدم بلا فرع + صلاحية محددة (بدون branches.view_all)
     */
    private function makeUserWithoutBranch(string ...$permissions): User
    {
        $user = User::factory()->create(['branch_id' => null, 'is_active' => true]);
        foreach ($permissions as $p) {
            $user->givePermissionTo($p);
        }
        return $user;
    }

    /**
     * مستخدم مدير — view_all + sales.all.view
     */
    private function makeAdminUser(): User
    {
        $role = Role::findOrCreate('admin_isolation_test', 'web');
        $role->syncPermissions(Permission::all());
        $user = User::factory()->create(['branch_id' => null, 'is_active' => true]);
        $user->assignRole($role);
        return $user;
    }

    private function createSale(Branch $branch, Warehouse $warehouse): SaleOrder
    {
        return SaleOrder::factory()->create([
            'branch_id'      => $branch->id,
            'warehouse_id'   => $warehouse->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'status'         => 'confirmed',
            'payment_status' => 'unpaid',
        ]);
    }

    // ─── SaleOrder — قائمة ──────────────────────────────────────────────────

    #[Test]
    public function sale_index_returns_empty_for_user_without_branch_id_and_without_view_all(): void
    {
        $this->createSale($this->branchA, $this->warehouseA);
        $this->createSale($this->branchB, $this->warehouseB);

        $user = $this->makeUserWithoutBranch('sales.all.view');
        $this->actingAs($user)
            ->get('/sales/all')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Index')
                ->where('sales.total', 0)
            );
    }

    #[Test]
    public function sale_index_returns_only_own_branch_sales(): void
    {
        $saleA = $this->createSale($this->branchA, $this->warehouseA);
        $this->createSale($this->branchB, $this->warehouseB);

        $user = $this->makeUserWithBranch($this->branchA, 'sales.all.view');
        $this->actingAs($user)
            ->get('/sales/all')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Index')
                ->where('sales.total', 1)
                ->where('sales.data.0.id', $saleA->id)
            );
    }

    #[Test]
    public function sale_index_does_not_show_other_branch_sales(): void
    {
        $this->createSale($this->branchB, $this->warehouseB);

        $user = $this->makeUserWithBranch($this->branchA, 'sales.all.view');
        $this->actingAs($user)
            ->get('/sales/all')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Index')
                ->where('sales.total', 0)
            );
    }

    #[Test]
    public function sale_index_admin_with_view_all_sees_all_branches(): void
    {
        $this->createSale($this->branchA, $this->warehouseA);
        $this->createSale($this->branchB, $this->warehouseB);

        $admin = $this->makeAdminUser();
        $this->actingAs($admin)
            ->get('/sales/all')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Index')
                ->where('sales.total', 2)
            );
    }

    // ─── SaleOrder — تصدير CSV ──────────────────────────────────────────────

    #[Test]
    public function csv_export_respects_branch_isolation_for_branch_user(): void
    {
        $this->createSale($this->branchA, $this->warehouseA);
        $this->createSale($this->branchB, $this->warehouseB);

        $user = $this->makeUserWithBranch($this->branchA, 'sales.all.view');
        $response = $this->actingAs($user)->get('/sales/all?export=csv');

        $response->assertStatus(200);
        $content = $response->streamedContent();

        $this->assertStringContainsString('الفاتورة رقم', $content);
        $lines = array_values(array_filter(explode("\n", trim($content))));
        // رأس + صف بيانات واحد فقط للفرع أ
        $this->assertCount(2, $lines, 'CSV يجب أن يحتوي على رأس + سجل واحد للفرع أ فقط');
    }

    #[Test]
    public function csv_export_returns_header_only_for_user_without_branch_id(): void
    {
        $this->createSale($this->branchA, $this->warehouseA);

        $user = $this->makeUserWithoutBranch('sales.all.view');
        $response = $this->actingAs($user)->get('/sales/all?export=csv');

        $response->assertStatus(200);
        $content = $response->streamedContent();

        $lines = array_values(array_filter(explode("\n", trim($content))));
        $this->assertCount(1, $lines, 'CSV يجب أن يحتوي على رأس فقط لمستخدم بلا فرع');
    }

    // ─── Quotation — عزل الفروع ─────────────────────────────────────────────

    #[Test]
    public function quotation_index_returns_empty_for_user_without_branch_id(): void
    {
        Quotation::factory()->create([
            'branch_id'      => $this->branchA->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
        ]);

        $user = $this->makeUserWithoutBranch('sales.quotations_list.view');
        $this->actingAs($user)
            ->get('/sales/quotations')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('quotations.total', 0)
            );
    }

    #[Test]
    public function quotation_index_shows_only_own_branch(): void
    {
        $qA = Quotation::factory()->create([
            'branch_id'      => $this->branchA->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
        ]);
        Quotation::factory()->create([
            'branch_id'      => $this->branchB->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
        ]);

        $user = $this->makeUserWithBranch($this->branchA, 'sales.quotations_list.view');
        $this->actingAs($user)
            ->get('/sales/quotations')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('quotations.total', 1)
                ->where('quotations.data.0.id', $qA->id)
            );
    }

    // ─── SaleDraft — عزل الفروع ─────────────────────────────────────────────

    #[Test]
    public function sale_draft_index_returns_empty_for_user_without_branch_id(): void
    {
        SaleDraft::factory()->create([
            'branch_id'    => $this->branchA->id,
            'warehouse_id' => $this->warehouseA->id,
            'contact_id'   => $this->customer->id,
        ]);

        $user = $this->makeUserWithoutBranch('sales.drafts_list.view');
        $this->actingAs($user)
            ->get('/sales/drafts')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('drafts.total', 0)
            );
    }

    #[Test]
    public function sale_draft_index_shows_only_own_branch(): void
    {
        $dA = SaleDraft::factory()->create([
            'branch_id'    => $this->branchA->id,
            'warehouse_id' => $this->warehouseA->id,
            'contact_id'   => $this->customer->id,
        ]);
        SaleDraft::factory()->create([
            'branch_id'    => $this->branchB->id,
            'warehouse_id' => $this->warehouseB->id,
            'contact_id'   => $this->customer->id,
        ]);

        $user = $this->makeUserWithBranch($this->branchA, 'sales.drafts_list.view');
        $this->actingAs($user)
            ->get('/sales/drafts')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('drafts.total', 1)
                ->where('drafts.data.0.id', $dA->id)
            );
    }

    // ─── SaleReturn — عزل الفروع ────────────────────────────────────────────

    #[Test]
    public function sale_return_index_returns_empty_for_user_without_branch_id(): void
    {
        SaleReturn::factory()->create([
            'branch_id'      => $this->branchA->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
        ]);

        $user = $this->makeUserWithoutBranch('sales.returns_list.view');
        $this->actingAs($user)
            ->get('/sales/returns')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('returns.total', 0)
            );
    }
}
