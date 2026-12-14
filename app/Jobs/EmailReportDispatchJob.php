<?php

namespace App\Jobs;

use App\Models\EmailReport;
use App\Models\EmailReportLog;
use App\Services\EmailReportGeneratorService;
use App\Services\EmailReportMailerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class EmailReportDispatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    public array $backoff = [60, 300];

    public function __construct(
        public int $emailReportLogId
    ) {}

    public function handle(
        EmailReportGeneratorService $generator,
        EmailReportMailerService $mailer
    ): void {
        $workerToken = Str::random(32);

        $acquired = DB::transaction(function () use ($workerToken): ?EmailReportLog {
            $log = EmailReportLog::query()
                ->whereKey($this->emailReportLogId)
                ->lockForUpdate()
                ->first();

            if (! $log) {
                return null;
            }

            if ($log->status === 'sent') {
                return null;
            }

            if ($log->status === 'processing' && $log->locked_until && $log->locked_until->isFuture()) {
                return null;
            }

            $log->update([
                'status' => 'processing',
                'worker_token' => $workerToken,
                'locked_until' => now()->addMinutes(5),
                'attempts' => (int) $log->attempts + 1,
                'attempted_at' => now(),
            ]);

            return $log->fresh();
        });

        if (! $acquired) {
            return;
        }

        $report = $acquired->email_report_id
            ? EmailReport::query()->find($acquired->email_report_id)
            : null;

        try {
            $generated = $generator->generate($acquired, $report);
            $acquired->update([
                'file_path' => $generated['file_path'],
                'generated_at' => now(),
            ]);
            $acquired->refresh();
        } catch (Throwable $e) {
            $this->markFailed($acquired, 'generation_failed', $e->getMessage());
            return;
        }

        $periodLabel = "{$generated['period_from']} إلى {$generated['period_to']}";

        try {
            $mailer->send($acquired, $periodLabel);
        } catch (Throwable $e) {
            $this->markFailed($acquired, 'mail_send_failed', $e->getMessage());
            return;
        }

        $acquired->update([
            'status' => 'sent',
            'sent_at' => now(),
            'failure_stage' => null,
            'error_message' => null,
            'next_attempt_at' => null,
            'locked_until' => null,
            'worker_token' => null,
        ]);

        if ($report) {
            $report->update([
                'last_sent_at' => now(),
            ]);
        }
    }

    protected function markFailed(EmailReportLog $log, string $stage, string $message): void
    {
        $attempts = (int) $log->attempts;
        $delaySeconds = $this->backoff[min($attempts - 1, count($this->backoff) - 1)] ?? 300;

        $log->update([
            'status' => 'failed',
            'failure_stage' => $stage,
            'error_message' => Str::limit($message, 1000),
            'next_attempt_at' => $attempts < $this->tries ? now()->addSeconds($delaySeconds) : null,
            'locked_until' => null,
            'worker_token' => null,
        ]);
    }
}
