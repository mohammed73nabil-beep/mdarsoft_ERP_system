<?php

namespace App\Console\Commands;

use App\Services\SystemBackupService;
use Illuminate\Console\Command;

class SystemBackupCommand extends Command
{
    protected $signature = 'system:backup {--trigger=scheduled : نوع التشغيل (manual|scheduled|pre_restore)}';

    protected $description = 'إنشاء نسخة احتياطية كاملة لقاعدة البيانات وتنظيف النسخ القديمة حسب سياسة الاحتفاظ';

    public function handle(SystemBackupService $backupService): int
    {
        $trigger = (string) $this->option('trigger');
        $manifest = $backupService->createBackup($trigger, 'artisan');
        $deleted = $backupService->pruneOldBackups();

        $sizeKb = round(($manifest['file_size'] ?? 0) / 1024, 2);
        $this->info("تم إنشاء النسخة الاحتياطية بنجاح: {$manifest['filename']} ({$sizeKb} KB)");
        $this->line("عدد الجداول: {$manifest['tables_count']} | SHA-256: {$manifest['sha256']}");

        if ($deleted > 0) {
            $this->line("تم حذف {$deleted} نسخة قديمة وفق سياسة الاحتفاظ.");
        }

        return self::SUCCESS;
    }
}
