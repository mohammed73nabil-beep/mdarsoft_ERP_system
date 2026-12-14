<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EmailReportsUiAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private Business $businessA;
    private Business $businessB;
    private Branch $branchA1;
    private Branch $branchA2;
    private Branch $branchB1;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'email_reports.view',
            'email_reports.create',
            'email_reports.edit',
            'email_reports.delete',
            'email_reports.send',
            'branches.view_all',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $this->businessA = Business::create(['name' => 'شركة أ', 'is_active' => true]);
        $this->businessB = Business::create(['name' => 'شركة ب', 'is_active' => true]);

        $this->branchA1 = Branch::create(['business_id' => $this->businessA->id, 'name' => 'فرع أ1', 'code' => 'A1', 'is_active' => true]);
        $this->branchA2 = Branch::create(['business_id' => $this->businessA->id, 'name' => 'فرع أ2', 'code' => 'A2', 'is_active' => true]);
        $this->branchB1 = Branch::create(['business_id' => $this->businessB->id, 'name' => 'فرع ب1', 'code' => 'B1', 'is_active' => true]);
    }

    public function test_module_pages_open_without_500_and_smtp_status_hides_password(): void
    {
        $user = User::factory()->create([
            'branch_id' => $this->branchA1->id,
            'is_active' => true,
        ]);
        $user->givePermissionTo(['email_reports.view', 'email_reports.create', 'email_reports.edit']);

        app(SettingsService::class)->setGroup($this->businessA->id, 'email', [
            'mail_host' => 'smtp.example.com',
            'mail_from_address' => 'noreply@example.com',
            'mail_password_encrypted' => 'super-secret-password',
        ]);

        $this->actingAs($user)->get('/email-reports')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('EmailReports/Index')
                ->where('smtpStatus.configured', true)
                ->where('smtpStatus.host', 'smtp.example.com')
                ->where('smtpStatus.from_address', 'noreply@example.com')
                ->missing('smtpStatus.mail_password_encrypted')
                ->missing('smtpStatus.password')
            );

        $this->actingAs($user)->post('/email-reports', [
            'name'        => 'تقرير اختبار الواجهة',
            'report_type' => 'sales',
            'data_scope'  => 'summary',
            'frequency'   => 'daily',
            'send_time'   => '08:00',
            'recipients'  => ['finance@example.com'],
            'file_format' => 'pdf',
            'is_active'   => true,
        ])->assertRedirect();

        $report = \App\Models\EmailReport::firstOrFail();

        $this->actingAs($user)->get('/email-reports/scheduled')->assertOk();
        $this->actingAs($user)->get('/email-reports/create')->assertOk();
        $this->actingAs($user)->get("/email-reports/{$report->id}/edit")->assertOk();
        $this->actingAs($user)->get("/email-reports/{$report->id}")->assertOk();
        $this->actingAs($user)->get('/email-reports/logs')->assertOk();
    }

    public function test_branches_are_isolated_by_business_and_branch_permission(): void
    {
        $restrictedUser = User::factory()->create([
            'branch_id' => $this->branchA1->id,
            'is_active' => true,
        ]);
        $restrictedUser->givePermissionTo(['email_reports.view', 'email_reports.create']);

        $this->actingAs($restrictedUser)->get('/email-reports/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('branches', 1)
                ->where('branches.0.id', $this->branchA1->id)
            );

        $allBranchesUser = User::factory()->create([
            'branch_id' => $this->branchA1->id,
            'is_active' => true,
        ]);
        $allBranchesUser->givePermissionTo(['email_reports.view', 'branches.view_all']);

        $this->actingAs($allBranchesUser)->get('/email-reports/scheduled')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('branches', 2)
            );
    }

    public function test_all_twelve_routes_enforce_permissions_and_return_403_for_unauthorized_user(): void
    {
        $unauthorized = User::factory()->create([
            'branch_id' => $this->branchA1->id,
            'is_active' => true,
        ]);

        $this->actingAs($unauthorized)->get('/email-reports')->assertForbidden();
        $this->actingAs($unauthorized)->get('/email-reports/scheduled')->assertForbidden();
        $this->actingAs($unauthorized)->get('/email-reports/create')->assertForbidden();
        $this->actingAs($unauthorized)->post('/email-reports', [])->assertForbidden();
        $this->actingAs($unauthorized)->get('/email-reports/logs')->assertForbidden();
        $this->actingAs($unauthorized)->post('/email-reports/logs/1/retry')->assertForbidden();
        $this->actingAs($unauthorized)->get('/email-reports/1/edit')->assertForbidden();
        $this->actingAs($unauthorized)->put('/email-reports/1', [])->assertForbidden();
        $this->actingAs($unauthorized)->patch('/email-reports/1/toggle')->assertForbidden();
        $this->actingAs($unauthorized)->post('/email-reports/1/send-now')->assertForbidden();
        $this->actingAs($unauthorized)->delete('/email-reports/1')->assertForbidden();
        $this->actingAs($unauthorized)->get('/email-reports/1')->assertForbidden();
    }

    public function test_granular_permissions_allow_only_permitted_actions(): void
    {
        $viewer = User::factory()->create([
            'branch_id' => $this->branchA1->id,
            'is_active' => true,
        ]);
        $viewer->givePermissionTo('email_reports.view');

        $this->actingAs($viewer)->get('/email-reports')->assertOk();
        $this->actingAs($viewer)->get('/email-reports/create')->assertForbidden();
        $this->actingAs($viewer)->post('/email-reports', [])->assertForbidden();
        $this->actingAs($viewer)->put('/email-reports/1', [])->assertForbidden();
        $this->actingAs($viewer)->delete('/email-reports/1')->assertForbidden();
        $this->actingAs($viewer)->post('/email-reports/1/send-now')->assertForbidden();
    }
}
