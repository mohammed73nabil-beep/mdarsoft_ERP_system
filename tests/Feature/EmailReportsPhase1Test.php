<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\EmailReport;
use App\Models\EmailReportLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EmailReportsPhase1Test extends TestCase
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

    private function makeUser(?Branch $branch, array $permissions): User
    {
        $user = User::factory()->create([
            'branch_id' => $branch?->id,
            'is_active' => true,
        ]);
        $user->givePermissionTo($permissions);

        return $user;
    }

    public function test_create_update_toggle_and_soft_delete_email_report(): void
    {
        $user = $this->makeUser($this->branchA1, [
            'email_reports.view',
            'email_reports.create',
            'email_reports.edit',
            'email_reports.delete',
        ]);

        $this->actingAs($user)->post('/email-reports', [
            'name' => 'تقرير المبيعات اليومي',
            'report_type' => 'sales',
            'data_scope' => 'summary',
            'frequency' => 'daily',
            'send_time' => '08:00',
            'recipients' => ['Owner@Example.com', 'finance@example.com'],
            'file_format' => 'pdf',
            'is_active' => true,
        ])->assertRedirect();

        $report = EmailReport::firstOrFail();
        $this->assertSame($this->businessA->id, $report->business_id);
        $this->assertSame($this->branchA1->id, $report->branch_id);
        $this->assertSame(['owner@example.com', 'finance@example.com'], $report->recipients);
        $this->assertSame('active', $report->status);

        // Update
        $this->actingAs($user)->put("/email-reports/{$report->id}", [
            'name' => 'تقرير المبيعات الأسبوعي',
            'report_type' => 'sales',
            'data_scope' => 'detailed',
            'frequency' => 'weekly',
            'send_time' => '09:30',
            'day_of_week' => 'sunday',
            'recipients' => ['owner@example.com'],
            'file_format' => 'excel',
            'is_active' => true,
        ])->assertRedirect("/email-reports/{$report->id}");

        $report->refresh();
        $this->assertSame('تقرير المبيعات الأسبوعي', $report->name);
        $this->assertSame('weekly', $report->frequency);
        $this->assertSame('excel', $report->file_format);

        // Toggle
        $this->actingAs($user)->patch("/email-reports/{$report->id}/toggle")->assertRedirect();
        $this->assertSame('paused', $report->fresh()->status);

        // Log survives soft delete
        $log = EmailReportLog::create([
            'business_id' => $this->businessA->id,
            'branch_id' => $this->branchA1->id,
            'email_report_id' => $report->id,
            'report_name' => $report->name,
            'report_type' => $report->report_type,
            'branch_name' => $this->branchA1->name,
            'idempotency_key' => hash('sha256', 'test-log-1'),
            'trigger_type' => 'manual',
            'recipients' => ['owner@example.com'],
            'file_format' => 'excel',
            'status' => 'sent',
        ]);

        // Soft Delete
        $this->actingAs($user)->delete("/email-reports/{$report->id}")->assertRedirect('/email-reports/scheduled');
        $this->assertSoftDeleted('email_reports', ['id' => $report->id]);
        $this->assertDatabaseHas('email_report_logs', ['id' => $log->id, 'email_report_id' => $report->id]);
    }

    public function test_validation_rules_reject_invalid_payloads(): void
    {
        $user = $this->makeUser($this->branchA1, ['email_reports.create']);

        $this->actingAs($user)->post('/email-reports', [
            'name' => '',
            'report_type' => 'invalid_type',
            'data_scope' => 'invalid_scope',
            'date_from' => '2026-12-10',
            'date_to' => null,
            'frequency' => 'weekly',
            'send_time' => '08:00',
            'recipients' => ['not-an-email'],
            'file_format' => 'docx',
        ])->assertSessionHasErrors([
            'name',
            'report_type',
            'date_to',
            'day_of_week',
            'recipients.0',
            'file_format',
        ]);
    }

    public function test_business_and_branch_isolation_prevents_cross_tenant_access(): void
    {
        $userA = $this->makeUser($this->branchA1, [
            'email_reports.view',
            'email_reports.edit',
            'email_reports.delete',
            'email_reports.send',
        ]);

        $reportB = EmailReport::create([
            'business_id' => $this->businessB->id,
            'branch_id' => $this->branchB1->id,
            'name' => 'تقرير شركة ب',
            'report_type' => 'sales',
            'data_scope' => 'summary',
            'frequency' => 'daily',
            'send_time' => '08:00',
            'recipients' => ['b@example.com'],
            'file_format' => 'pdf',
            'status' => 'active',
            'created_by' => $userA->id,
        ]);

        $reportA2 = EmailReport::create([
            'business_id' => $this->businessA->id,
            'branch_id' => $this->branchA2->id,
            'name' => 'تقرير فرع أ2',
            'report_type' => 'sales',
            'data_scope' => 'summary',
            'frequency' => 'daily',
            'send_time' => '08:00',
            'recipients' => ['a2@example.com'],
            'file_format' => 'pdf',
            'status' => 'active',
            'created_by' => $userA->id,
        ]);

        // Cross-business access blocked with 403
        $this->actingAs($userA)->get("/email-reports/{$reportB->id}")->assertForbidden();
        $this->actingAs($userA)->get("/email-reports/{$reportB->id}/edit")->assertForbidden();
        $this->actingAs($userA)->delete("/email-reports/{$reportB->id}")->assertForbidden();
        $this->actingAs($userA)->post("/email-reports/{$reportB->id}/send-now")->assertForbidden();

        // Cross-branch access blocked with 403 when user lacks branches.view_all
        $this->actingAs($userA)->get("/email-reports/{$reportA2->id}")->assertForbidden();
        $this->actingAs($userA)->patch("/email-reports/{$reportA2->id}/toggle")->assertForbidden();
    }

    public function test_dashboard_and_logs_show_empty_state_without_fake_data(): void
    {
        $user = $this->makeUser($this->branchA1, ['email_reports.view']);

        $this->actingAs($user)->get('/email-reports')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('stats.total_scheduled', 0)
                ->where('stats.sent_success_count', 0)
                ->has('recentLogs', 0)
            );

        $this->actingAs($user)->get('/email-reports/logs')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('logs.data', 0)
            );
    }
}
