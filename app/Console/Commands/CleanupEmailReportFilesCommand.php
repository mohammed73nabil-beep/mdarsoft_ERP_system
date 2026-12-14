<?php

namespace App\Console\Commands;

use App\Models\EmailReportLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupEmailReportFilesCommand extends Command
{
    protected $signature = 'email-reports:cleanup';

    protected $description = 'حذف ملفات التقارير البريدية المؤقتة الأقدم من 7 أيام مع الإبقاء على سجلات التدقيق';

    public function handle(): int
    {
        $cutoff = now()->subDays(7);
        $disk = Storage::disk('local');
        $cleaned = 0;

        $logs = EmailReportLog::query()
            ->whereNotNull('file_path')
            ->whereNull('file_deleted_at')
            ->where('created_at', '<', $cutoff)
            ->get();

        foreach ($logs as $log) {
            if ($disk->exists($log->file_path)) {
                $disk->delete($log->file_path);
            }

            $log->update([
                'file_deleted_at' => now(),
            ]);

            $cleaned++;
        }

        $this->info("تم تنظيف {$cleaned} ملف تقرير قديم.");

        return self::SUCCESS;
    }
}
