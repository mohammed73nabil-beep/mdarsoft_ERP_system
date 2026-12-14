<?php

namespace Tests\Feature;

use App\Jobs\EmailReportDispatchJob;
use App\Mail\EmailReportMail;
use App\Models\Branch;
use App\Models\Business;
use App\Models\EmailReport;
use App\Models\EmailReportLog;
use App\Models\User;
use App\Services\EmailReportGeneratorService;
use App\Services\EmailReportMailerService;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EmailReportsPhase2EngineTest extends TestCase
{
    protected Business $business;
    protected Branch $branch1;
    protected Branch $branch2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::create([
            'name' => 'شركة اختبار التقارير',
            'currency' => 'SAR',
            'country' => 'SA',
        ]);

        $this->branch1 = Branch::create([
            'business_id' => $this->business->id,
            'code' => 'BR1',
            'name' => 'الفرع الأول',
            'is_active' => true,
        ]);

        $this->branch2 = Branch::create([
            'business_id' => $this->business->id,
            'code' => 'BR2',
            'name' => 'الفرع الثاني',
            'is_active' => true,
        ]);

        foreach (['email_reports.view', 'email_reports.send', 'branches.view_all'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
    }

    protected function tearDown(): void
    {
        Storage::disk('local')->deleteDirectory("email-reports/{$this->business->id}");
        parent::tearDown();
    }

    protected function makeUser(Branch $branch, array $perms): User
    {
        $user = User::factory()->create([
            'branch_id' => $branch->id,
        ]);
        $user->givePermissionTo($perms);

        return $user;
    }

    protected function makeReport(Branch $branch, array $overrides = []): EmailReport
    {
        $creator = User::factory()->create([
            'branch_id' => $branch->id,
        ]);

        return EmailReport::create(array_merge([
            'business_id' => $this->business->id,
            'branch_id' => $branch->id,
            'name' => 'تقرير المبيعات اليومي',
            'report_type' => 'sales_summary',
            'data_scope' => 'today',
            'frequency' => 'daily',
            'send_time' => '08:00:00',
            'recipients' => ['finance@example.com'],
            'file_format' => 'pdf',
            'status' => 'active',
            'next_send_at' => now()->subMinute(),
            'created_by' => $creator->id,
        ], $overrides));
    }

    public function test_send_now_dispatches_job_and_enforces_branch_and_permission_isolation(): void
    {
        Queue::fake();

        $report = $this->makeReport($this->branch1);

        $noSendPerm = $this->makeUser($this->branch1, ['email_reports.view', 'branches.view_all']);
        $this->actingAs($noSendPerm)->post("/email-reports/{$report->id}/send-now")->assertForbidden();

        $otherBranchUser = $this->makeUser($this->branch2, ['email_reports.view', 'email_reports.send']);
        $this->actingAs($otherBranchUser)->post("/email-reports/{$report->id}/send-now")->assertForbidden();

        $authorized = $this->makeUser($this->branch1, ['email_reports.view', 'email_reports.send']);
        $this->actingAs($authorized)
            ->post("/email-reports/{$report->id}/send-now")
            ->assertRedirect();

        $this->assertDatabaseHas('email_report_logs', [
            'email_report_id' => $report->id,
            'trigger_type' => 'manual',
            'status' => 'not_sent',
        ]);

        Queue::assertPushed(EmailReportDispatchJob::class);
    }

    public function test_dispatch_job_generates_file_sends_mail_and_is_idempotent(): void
    {
        Mail::fake();

        $settings = app(SettingsService::class);
        $settings->set($this->business->id, 'email', 'mail_host', 'smtp.example.com');
        $settings->set($this->business->id, 'email', 'mail_port', 587);
        $settings->set($this->business->id, 'email', 'mail_from_address', 'noreply@example.com');
        $settings->set($this->business->id, 'email', 'mail_password', Crypt::encryptString('super-secret-pass'));

        $report = $this->makeReport($this->branch1, ['file_format' => 'excel']);

        $log = EmailReportLog::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'email_report_id' => $report->id,
            'report_name' => $report->name,
            'report_type' => $report->report_type,
            'branch_name' => $this->branch1->name,
            'idempotency_key' => hash('sha256', 'test-job-' . uniqid()),
            'trigger_type' => 'manual',
            'recipients' => ['ceo@example.com'],
            'file_format' => 'excel',
            'status' => 'not_sent',
        ]);

        $job = new EmailReportDispatchJob($log->id);
        $job->handle(app(EmailReportGeneratorService::class), app(EmailReportMailerService::class));

        $log->refresh();
        $this->assertSame('sent', $log->status, (string) $log->error_message);
        $this->assertNotNull($log->sent_at);
        $this->assertNotNull($log->file_path);
        $this->assertTrue(Storage::disk('local')->exists($log->file_path));

        Mail::assertSent(EmailReportMail::class, 1);

        // Idempotency: running job again for 'sent' log does not resend
        $job->handle(app(EmailReportGeneratorService::class), app(EmailReportMailerService::class));
        Mail::assertSent(EmailReportMail::class, 1);
    }

    public function test_missing_smtp_marks_failed_and_retry_creates_new_dispatch(): void
    {
        Mail::fake();
        Queue::fake();

        $report = $this->makeReport($this->branch1);

        $log = EmailReportLog::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'email_report_id' => $report->id,
            'report_name' => $report->name,
            'report_type' => $report->report_type,
            'branch_name' => $this->branch1->name,
            'idempotency_key' => hash('sha256', 'test-fail-' . uniqid()),
            'trigger_type' => 'manual',
            'recipients' => ['ceo@example.com'],
            'file_format' => 'pdf',
            'status' => 'not_sent',
        ]);

        $job = new EmailReportDispatchJob($log->id);
        $job->handle(app(EmailReportGeneratorService::class), app(EmailReportMailerService::class));

        $log->refresh();
        $this->assertSame('failed', $log->status);
        $this->assertSame('mail_send_failed', $log->failure_stage, (string) $log->error_message);

        $user = $this->makeUser($this->branch1, ['email_reports.view', 'email_reports.send']);
        $this->actingAs($user)
            ->post("/email-reports/logs/{$log->id}/retry")
            ->assertRedirect();

        Queue::assertPushed(EmailReportDispatchJob::class);
    }

    public function test_download_log_enforces_branch_isolation(): void
    {
        $report = $this->makeReport($this->branch1);
        $path = "email-reports/{$this->business->id}/sample.pdf";
        Storage::disk('local')->put($path, '%PDF-1.4 sample');

        $log = EmailReportLog::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'email_report_id' => $report->id,
            'report_name' => $report->name,
            'report_type' => $report->report_type,
            'branch_name' => $this->branch1->name,
            'idempotency_key' => hash('sha256', 'test-dl-' . uniqid()),
            'trigger_type' => 'manual',
            'recipients' => ['ceo@example.com'],
            'file_format' => 'pdf',
            'file_path' => $path,
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $sameBranchUser = $this->makeUser($this->branch1, ['email_reports.view']);
        $this->actingAs($sameBranchUser)
            ->get("/email-reports/logs/{$log->id}/download")
            ->assertOk();

        $otherBranchUser = $this->makeUser($this->branch2, ['email_reports.view']);
        $this->actingAs($otherBranchUser)
            ->get("/email-reports/logs/{$log->id}/download")
            ->assertForbidden();
    }

    public function test_dispatch_due_and_cleanup_commands(): void
    {
        Queue::fake();

        $report = $this->makeReport($this->branch1, [
            'next_send_at' => now()->subMinutes(5),
        ]);

        $exit = Artisan::call('email-reports:dispatch-due');
        $this->assertSame(0, $exit);
        Queue::assertPushed(EmailReportDispatchJob::class);

        $report->refresh();
        $this->assertTrue($report->next_send_at->isFuture());

        // Cleanup old file (> 7 days)
        $oldPath = "email-reports/{$this->business->id}/old.pdf";
        Storage::disk('local')->put($oldPath, '%PDF-1.4 old');

        $oldLog = EmailReportLog::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'email_report_id' => $report->id,
            'report_name' => $report->name,
            'report_type' => $report->report_type,
            'branch_name' => $this->branch1->name,
            'idempotency_key' => hash('sha256', 'test-old-' . uniqid()),
            'trigger_type' => 'scheduled',
            'recipients' => ['ceo@example.com'],
            'file_format' => 'pdf',
            'file_path' => $oldPath,
            'status' => 'sent',
        ]);
        EmailReportLog::whereKey($oldLog->id)->update(['created_at' => now()->subDays(8)]);

        $cleanupExit = Artisan::call('email-reports:cleanup');
        $this->assertSame(0, $cleanupExit);

        $oldLog->refresh();
        $this->assertNotNull($oldLog->file_deleted_at);
        $this->assertFalse(Storage::disk('local')->exists($oldPath));
    }
}
