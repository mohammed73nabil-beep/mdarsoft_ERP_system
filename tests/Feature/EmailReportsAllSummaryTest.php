<?php

namespace Tests\Feature;

use App\Mail\EmailReportMail;
use App\Models\Branch;
use App\Models\Business;
use App\Models\EmailReport;
use App\Models\EmailReportLog;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EmailReportsAllSummaryTest extends TestCase
{
    use RefreshDatabase;

    private Business $businessA;
    private Business $businessB;
    private Branch $branchA1;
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
        $this->branchB1 = Branch::create(['business_id' => $this->businessB->id, 'name' => 'فرع ب1', 'code' => 'B1', 'is_active' => true]);

        app(SettingsService::class)->setGroup($this->businessA->id, 'email', [
            'mail_host' => 'smtp.example.com',
            'mail_port' => 587,
            'mail_username' => 'noreply@example.com',
            'mail_password' => 'secret-pass',
            'mail_from_address' => 'noreply@example.com',
            'mail_from_name' => 'شركة أ',
        ]);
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

    public function test_create_and_update_all_reports_summary_report(): void
    {
        $user = $this->makeUser($this->branchA1, [
            'email_reports.view',
            'email_reports.create',
            'email_reports.edit',
        ]);

        $this->actingAs($user)->post('/email-reports', [
            'name' => 'التقرير الشامل اليومي',
            'report_type' => 'all_reports_summary',
            'data_scope' => 'summary',
            'frequency' => 'daily',
            'send_time' => '21:30',
            'recipients' => ['ceo@example.com'],
            'file_format' => 'pdf',
            'is_active' => true,
        ])->assertRedirect();

        $report = EmailReport::firstOrFail();
        $this->assertSame('all_reports_summary', $report->report_type);
        $this->assertSame('summary', $report->data_scope);
        $this->assertSame($this->businessA->id, $report->business_id);
        $this->assertSame($this->branchA1->id, $report->branch_id);

        $this->actingAs($user)->put("/email-reports/{$report->id}", [
            'name' => 'التقرير الشامل المحدث',
            'report_type' => 'all_reports_summary',
            'data_scope' => 'summary',
            'frequency' => 'weekly',
            'send_time' => '23:45',
            'day_of_week' => 'friday',
            'recipients' => ['ceo@example.com'],
            'file_format' => 'excel',
            'is_active' => true,
        ])->assertRedirect("/email-reports/{$report->id}");

        $report->refresh();
        $this->assertSame('التقرير الشامل المحدث', $report->name);
        $this->assertSame('excel', $report->file_format);
    }

    public function test_send_now_generates_pdf_and_excel_with_all_seven_sections_and_marks_sent(): void
    {
        Storage::fake('local');
        Mail::fake();

        $user = $this->makeUser($this->branchA1, [
            'email_reports.view',
            'email_reports.create',
            'email_reports.send',
        ]);

        $pdfReport = EmailReport::create([
            'business_id' => $this->businessA->id,
            'branch_id' => $this->branchA1->id,
            'name' => 'التقرير الشامل PDF',
            'report_type' => 'all_reports_summary',
            'data_scope' => 'summary',
            'frequency' => 'daily',
            'send_time' => '08:00',
            'recipients' => ['owner@example.com'],
            'file_format' => 'pdf',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->post("/email-reports/{$pdfReport->id}/send-now")
            ->assertRedirect();

        $pdfLog = EmailReportLog::where('email_report_id', $pdfReport->id)->firstOrFail();
        $this->assertSame('sent', $pdfLog->status);
        $this->assertNotEmpty($pdfLog->file_path);
        Storage::disk('local')->assertExists($pdfLog->file_path);

        $excelReport = EmailReport::create([
            'business_id' => $this->businessA->id,
            'branch_id' => $this->branchA1->id,
            'name' => 'التقرير الشامل Excel',
            'report_type' => 'all_reports_summary',
            'data_scope' => 'summary',
            'frequency' => 'daily',
            'send_time' => '08:00',
            'recipients' => ['owner@example.com'],
            'file_format' => 'excel',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->post("/email-reports/{$excelReport->id}/send-now")
            ->assertRedirect();

        $excelLog = EmailReportLog::where('email_report_id', $excelReport->id)->firstOrFail();
        $this->assertSame('sent', $excelLog->status);
        Storage::disk('local')->assertExists($excelLog->file_path);

        if (class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            $spreadsheet = IOFactory::load(Storage::disk('local')->path($excelLog->file_path));
            $this->assertSame(8, $spreadsheet->getSheetCount());
            $this->assertSame('الملخص التنفيذي', $spreadsheet->getSheet(0)->getTitle());
            $this->assertSame('المبيعات', $spreadsheet->getSheet(1)->getTitle());
            $this->assertSame('الملخص المالي اليومي', $spreadsheet->getSheet(7)->getTitle());
        }

        Mail::assertSent(EmailReportMail::class, 2);
        Mail::assertSent(EmailReportMail::class, function (EmailReportMail $mail) {
            $rendered = $mail->render();
            return str_contains($rendered, 'الملخص التنفيذي للتقارير السبعة');
        });
    }

    public function test_business_and_branch_isolation_on_all_reports_summary(): void
    {
        $userB = $this->makeUser($this->branchB1, [
            'email_reports.view',
            'email_reports.send',
        ]);

        $reportA = EmailReport::create([
            'business_id' => $this->businessA->id,
            'branch_id' => $this->branchA1->id,
            'name' => 'تقرير شركة أ',
            'report_type' => 'all_reports_summary',
            'data_scope' => 'summary',
            'frequency' => 'daily',
            'send_time' => '08:00',
            'recipients' => ['a@example.com'],
            'file_format' => 'pdf',
            'status' => 'active',
            'created_by' => $userB->id,
        ]);

        $this->actingAs($userB)
            ->post("/email-reports/{$reportA->id}/send-now")
            ->assertForbidden();
    }
}
