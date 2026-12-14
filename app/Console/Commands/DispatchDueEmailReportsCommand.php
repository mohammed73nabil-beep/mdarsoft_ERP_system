<?php

namespace App\Console\Commands;

use App\Jobs\EmailReportDispatchJob;
use App\Models\EmailReport;
use App\Models\EmailReportLog;
use App\Services\SettingsService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class DispatchDueEmailReportsCommand extends Command
{
    protected $signature = 'email-reports:dispatch-due';

    protected $description = 'جدولة وإرسال التقارير البريدية المستحقة واستعادة السجلات العالقة';

    public function handle(SettingsService $settingsService): int
    {
        $dispatched = 0;

        $dueReports = EmailReport::query()
            ->with('branch')
            ->where('status', 'active')
            ->whereNotNull('next_send_at')
            ->where('next_send_at', '<=', now())
            ->get();

        foreach ($dueReports as $report) {
            $windowKey = $report->next_send_at->format('YmdHi');
            $idempotencyKey = hash('sha256', "scheduled:{$report->id}:{$windowKey}");

            $existing = EmailReportLog::query()->where('idempotency_key', $idempotencyKey)->first();
            if (! $existing) {
                $log = EmailReportLog::create([
                    'business_id' => $report->business_id,
                    'branch_id' => $report->branch_id,
                    'email_report_id' => $report->id,
                    'report_name' => $report->name,
                    'report_type' => $report->report_type,
                    'branch_name' => $report->branch?->name ?? 'جميع الفروع',
                    'idempotency_key' => $idempotencyKey,
                    'trigger_type' => 'scheduled',
                    'recipients' => $report->recipients ?? [],
                    'file_format' => $report->file_format,
                    'status' => 'not_sent',
                ]);

                EmailReportDispatchJob::dispatch($log->id);
                $dispatched++;
            }

            $report->update([
                'next_send_at' => $this->computeNextSendAt($report, $settingsService),
            ]);
        }

        // Recover stale processing logs (expired lease) and pending not_sent logs
        $staleLogs = EmailReportLog::query()
            ->where(function ($q) {
                $q->where('status', 'processing')
                    ->whereNotNull('locked_until')
                    ->where('locked_until', '<', now());
            })
            ->orWhere(function ($q) {
                $q->where('status', 'not_sent')
                    ->where('created_at', '<=', now()->subMinutes(2));
            })
            ->limit(50)
            ->get();

        foreach ($staleLogs as $stale) {
            EmailReportDispatchJob::dispatch($stale->id);
            $dispatched++;
        }

        $this->info("تمت جدولة {$dispatched} مهمة إرسال تقارير بريدية.");

        return self::SUCCESS;
    }

    protected function computeNextSendAt(EmailReport $report, SettingsService $settingsService): Carbon
    {
        $tz = (string) config('app.timezone', 'Asia/Riyadh');
        try {
            $bizTz = $settingsService->get((int) $report->business_id, 'business', 'timezone');
            if (is_string($bizTz) && $bizTz !== '') {
                $tz = $bizTz;
            }
        } catch (\Throwable) {
            // Keep default
        }

        $base = Carbon::parse($report->next_send_at ?? now($tz), $tz);

        $next = match ($report->frequency) {
            'weekly' => $base->addWeek(),
            'monthly' => $base->addMonth(),
            default => $base->addDay(),
        };

        return $next->utc();
    }
}
