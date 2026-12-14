<?php

namespace App\Http\Controllers;

use App\Services\SystemBackupService;
use App\Services\SystemHealthService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SystemBackupController extends Controller
{
    public function __construct(
        protected SystemBackupService $backupService,
        protected SystemHealthService $healthService
    ) {}

    protected function authorizeSystemAccess(Request $request, string $permission): void
    {
        $user = $request->user();
        if (! $user || ! $user->can($permission) || ! $user->can('branches.view_all')) {
            abort(403, 'غير مصرح لك بالوصول إلى النسخ الاحتياطي وصحة النظام.');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeSystemAccess($request, 'settings.backups.view');

        return Inertia::render('Settings/Backups', [
            'health' => $this->healthService->getReport(),
            'backups' => $this->backupService->listBackups(),
            'retentionCount' => (int) config('backup.retention_count', 14),
            'canManage' => (bool) ($request->user()?->can('settings.backups.manage') && $request->user()?->can('branches.view_all')),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeSystemAccess($request, 'settings.backups.manage');

        $manifest = $this->backupService->createBackup('manual', $request->user()?->name);
        $this->backupService->pruneOldBackups();

        return redirect()->route('settings.backups.index')
            ->with('success', "تم إنشاء النسخة الاحتياطية بنجاح: {$manifest['filename']}");
    }

    public function download(Request $request, string $filename): BinaryFileResponse
    {
        $this->authorizeSystemAccess($request, 'settings.backups.view');

        $path = $this->backupService->resolveBackupPath($filename);
        if ($path === null) {
            abort(404, 'ملف النسخة الاحتياطية غير موجود.');
        }

        return response()->download($path, $filename);
    }

    public function restore(Request $request, string $filename)
    {
        $this->authorizeSystemAccess($request, 'settings.backups.manage');

        $request->validate([
            'confirmation' => ['required', 'string', 'in:RESTORE'],
        ], [
            'confirmation.required' => 'يرجى كتابة كلمة RESTORE لتأكيد الاستعادة.',
            'confirmation.in' => 'يجب كتابة كلمة RESTORE بالأحرف الكبيرة تماماً لتأكيد الاستعادة.',
        ]);

        $path = $this->backupService->resolveBackupPath($filename);
        if ($path === null) {
            abort(404, 'ملف النسخة الاحتياطية غير موجود.');
        }

        $result = $this->backupService->restoreBackup($filename, $request->user()?->name);

        return redirect()->route('settings.backups.index')
            ->with('success', "تمت استعادة النسخة {$result['restored_from']} بنجاح (تم أخذ نسخة وقائية: {$result['pre_restore_backup']}).");
    }

    public function destroy(Request $request, string $filename)
    {
        $this->authorizeSystemAccess($request, 'settings.backups.manage');

        $deleted = $this->backupService->deleteBackup($filename);
        if (! $deleted) {
            abort(404, 'ملف النسخة الاحتياطية غير موجود.');
        }

        return redirect()->route('settings.backups.index')
            ->with('success', "تم حذف النسخة الاحتياطية {$filename}.");
    }
}
