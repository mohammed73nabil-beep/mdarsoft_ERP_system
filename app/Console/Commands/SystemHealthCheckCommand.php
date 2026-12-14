<?php

namespace App\Console\Commands;

use App\Services\SystemHealthService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SystemHealthCheckCommand extends Command
{
    protected $signature = 'system:health-check';

    protected $description = 'فحص صحة النظام ومساحة القرص وتوازن القيود وتطابق المخزون';

    public function handle(SystemHealthService $healthService): int
    {
        $report = $healthService->getReport();

        $diskStatus = $report['disk']['status'] ?? 'unknown';
        $unbalanced = $report['integrity']['unbalanced_journals_count'] ?? 0;
        $stockClean = $report['integrity']['stock']['is_clean'] ?? true;
        $stockDiffs = $report['integrity']['stock']['discrepancies_count'] ?? 0;

        if ($diskStatus === 'critical' || $unbalanced > 0 || ! $stockClean) {
            Log::warning('System health check detected critical issues', [
                'disk_status' => $diskStatus,
                'disk_free_percent' => $report['disk']['free_percent'] ?? 0,
                'unbalanced_journals_count' => $unbalanced,
                'stock_discrepancies_count' => $stockDiffs,
            ]);
        }

        $this->info("فحص صحة النظام ({$report['checked_at']}):");
        $this->line("- القرص: {$diskStatus} (المتاح {$report['disk']['free_percent']}%)");
        $this->line("- قاعدة البيانات: " . ($report['database']['connected'] ? 'متصلة' : 'غير متصلة') . " ({$report['database']['tables_count']} جدول)");
        $this->line("- قيود غير متوازنة: {$unbalanced} | فروقات المخزون: {$stockDiffs}");
        $this->line("- النسخ الاحتياطية: {$report['backups']['count']} نسخة");

        return self::SUCCESS;
    }
}
