<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemHealthService
{
    public function __construct(
        protected SystemBackupService $backupService,
        protected StockReconciliationService $stockReconciliationService
    ) {}

    public function getReport(): array
    {
        return [
            'checked_at' => now()->toIso8601String(),
            'disk' => $this->checkDisk(),
            'database' => $this->checkDatabase(),
            'queue' => $this->checkQueue(),
            'storage' => $this->checkStorage(),
            'integrity' => $this->checkIntegrity(),
            'backups' => $this->checkBackups(),
        ];
    }

    protected function checkDisk(): array
    {
        $path = storage_path();
        $total = @disk_total_space($path) ?: 0;
        $free = @disk_free_space($path) ?: 0;
        $used = max(0, $total - $free);

        $freePercent = $total > 0 ? round(($free / $total) * 100, 1) : 0.0;
        $usedPercent = $total > 0 ? round(($used / $total) * 100, 1) : 0.0;
        $oneGb = 1024 * 1024 * 1024;

        $status = 'healthy';
        if ($free < $oneGb || $freePercent < 10.0) {
            $status = 'critical';
        } elseif ($freePercent <= 20.0) {
            $status = 'warning';
        }

        return [
            'status' => $status,
            'free_bytes' => (int) $free,
            'total_bytes' => (int) $total,
            'free_percent' => $freePercent,
            'used_percent' => $usedPercent,
        ];
    }

    protected function checkDatabase(): array
    {
        $connectionName = config('database.default');
        $dbName = (string) config("database.connections.{$connectionName}.database");

        try {
            DB::connection()->getPdo();
            $tablesCount = count(DB::select('SHOW TABLES'));
            $sizeRow = DB::selectOne(
                'SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
                 FROM information_schema.TABLES
                 WHERE table_schema = ?',
                [$dbName]
            );

            return [
                'connected' => true,
                'name' => $dbName,
                'tables_count' => $tablesCount,
                'size_mb' => (float) ($sizeRow->size_mb ?? 0),
            ];
        } catch (Throwable $e) {
            return [
                'connected' => false,
                'name' => $dbName,
                'tables_count' => 0,
                'size_mb' => 0.0,
                'error' => $e->getMessage(),
            ];
        }
    }

    protected function checkQueue(): array
    {
        $driver = (string) config('queue.default', 'sync');
        $failedJobsCount = 0;

        try {
            if (Schema::hasTable('failed_jobs')) {
                $failedJobsCount = (int) DB::table('failed_jobs')->count();
            }
        } catch (Throwable) {
            $failedJobsCount = 0;
        }

        return [
            'driver' => $driver,
            'failed_jobs_count' => $failedJobsCount,
        ];
    }

    protected function checkStorage(): array
    {
        $backupDir = $this->backupService->backupRootPath();
        $logsDir = storage_path('logs');

        return [
            'backup_dir_writable' => is_dir($backupDir) && is_writable($backupDir),
            'logs_dir_writable' => is_dir($logsDir) && is_writable($logsDir),
        ];
    }

    protected function checkIntegrity(): array
    {
        $unbalancedCount = 0;

        try {
            if (Schema::hasTable('journal_entries') && Schema::hasTable('journal_lines')) {
                $row = DB::selectOne("
                    SELECT COUNT(*) AS cnt FROM (
                        SELECT je.id
                        FROM journal_entries je
                        INNER JOIN journal_lines jl ON jl.journal_entry_id = je.id
                        WHERE je.status IN ('posted', 'reversed')
                        GROUP BY je.id
                        HAVING ABS(SUM(jl.debit) - SUM(jl.credit)) > 0.01
                    ) t
                ");
                $unbalancedCount = (int) ($row->cnt ?? 0);
            }
        } catch (Throwable) {
            $unbalancedCount = 0;
        }

        $stockResult = [
            'is_clean' => true,
            'discrepancies_count' => 0,
        ];

        try {
            $reconcile = $this->stockReconciliationService->reconcile();
            $discrepanciesCount = count($reconcile['movement_discrepancies'] ?? [])
                + count($reconcile['serial_discrepancies'] ?? [])
                + count($reconcile['orphan_movements'] ?? []);

            $stockResult = [
                'is_clean' => (bool) ($reconcile['is_clean'] ?? true),
                'discrepancies_count' => $discrepanciesCount,
            ];
        } catch (Throwable) {
            $stockResult = [
                'is_clean' => true,
                'discrepancies_count' => 0,
            ];
        }

        return [
            'unbalanced_journals_count' => $unbalancedCount,
            'stock' => $stockResult,
            'is_clean' => $unbalancedCount === 0 && $stockResult['is_clean'],
        ];
    }

    protected function checkBackups(): array
    {
        $backups = $this->backupService->listBackups();
        $count = count($backups);
        $totalSize = array_sum(array_column($backups, 'file_size'));
        $lastBackupAt = $backups[0]['created_at'] ?? null;

        $overdue = true;
        if ($lastBackupAt !== null) {
            try {
                $overdue = Carbon::parse($lastBackupAt)->lt(now()->subHours(24));
            } catch (Throwable) {
                $overdue = true;
            }
        }

        return [
            'count' => $count,
            'total_size_bytes' => (int) $totalSize,
            'last_backup_at' => $lastBackupAt,
            'overdue' => $overdue,
        ];
    }
}
