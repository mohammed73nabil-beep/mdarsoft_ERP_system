<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmailReportRequest;
use App\Http\Requests\UpdateEmailReportRequest;
use App\Jobs\EmailReportDispatchJob;
use App\Models\Branch;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Models\Business;
use App\Models\EmailReport;
use App\Models\EmailReportLog;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class EmailReportController extends Controller
{
    public function __construct(private readonly SettingsService $settingsService)
    {
    }

    private function reportTypes(): array
    {
        return [
            [
                'key' => 'all_reports_summary',
                'label' => 'التقرير الشامل الموحد (ملخص كامل التقارير)',
                'description' => 'تجميع كافة التقارير السبعة المعتمدة في رسالة بريدية واحدة ومرفق واحد منظم.',
                'data_source_ready' => true,
                'reason' => null,
            ],
            [
                'key' => 'sales',
                'label' => 'تقرير المبيعات',
                'description' => 'ملخص فواتير المبيعات والضرائب والمدفوعات حسب الفرع.',
                'data_source_ready' => true,
                'reason' => null,
            ],
            [
                'key' => 'purchases',
                'label' => 'تقرير المشتريات',
                'description' => 'ملخص فواتير المشتريات والموردين وتكاليف الشحن.',
                'data_source_ready' => true,
                'reason' => null,
            ],
            [
                'key' => 'expenses',
                'label' => 'تقرير المصروفات',
                'description' => 'تفاصيل المصروفات التشغيلية مصنفة حسب البنود والفروع.',
                'data_source_ready' => true,
                'reason' => null,
            ],
            [
                'key' => 'profit_loss',
                'label' => 'تقرير الأرباح والخسائر',
                'description' => 'صافي الإيرادات وتكلفة البضاعة المباعة والمصروفات.',
                'data_source_ready' => true,
                'reason' => null,
            ],
            [
                'key' => 'stock_balances',
                'label' => 'تقرير أرصدة المخزون',
                'description' => 'الكميات المتوفرة وقيمتها في المستودعات.',
                'data_source_ready' => true,
                'reason' => null,
            ],
            [
                'key' => 'treasury_bank_movements',
                'label' => 'تقرير حركة الخزائن والبنوك',
                'description' => 'المقبوضات والمدفوعات والتحويلات والأرصدة الختامية.',
                'data_source_ready' => true,
                'reason' => null,
            ],
            [
                'key' => 'daily_financial_summary',
                'label' => 'التقرير المالي اليومي المختصر',
                'description' => 'مؤشرات اليوم: المبيعات، المشتريات، المصروفات، والسيولة.',
                'data_source_ready' => true,
                'reason' => null,
            ],
        ];
    }

    private function reportTypeLabel(string $key): string
    {
        foreach ($this->reportTypes() as $rt) {
            if ($rt['key'] === $key) {
                return $rt['label'];
            }
        }

        return $key;
    }

    private function frequencyLabel(string $freq): string
    {
        return match ($freq) {
            'daily' => 'يومي',
            'weekly' => 'أسبوعي',
            'monthly' => 'شهري',
            default => $freq,
        };
    }

    private function currentBusinessId(): ?int
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }

        if ($user->branch_id) {
            return $user->branch?->business_id;
        }

        return Business::query()->value('id');
    }

    private function scopeByUserAccess(Builder $query): Builder
    {
        $user = Auth::user();
        $businessId = $this->currentBusinessId();

        if (! $user || ! $businessId) {
            return $query->whereRaw('1 = 0');
        }

        $query->where('business_id', $businessId);

        if (! $user->can('branches.view_all')) {
            if (! $user->branch_id) {
                return $query->whereRaw('1 = 0');
            }
            $query->where('branch_id', $user->branch_id);
        }

        return $query;
    }

    private function authorizeReportAccess(EmailReport $report): void
    {
        $user = Auth::user();
        $businessId = $this->currentBusinessId();

        abort_if(! $user || ! $businessId || (int) $report->business_id !== (int) $businessId, 403, 'غير مصرح لك بالوصول إلى هذا التقرير.');

        if (! $user->can('branches.view_all')) {
            abort_if(! $user->branch_id || (int) $report->branch_id !== (int) $user->branch_id, 403, 'غير مصرح لك بالوصول إلى تقارير هذا الفرع.');
        }
    }

    private function resolveValidatedBranchId(?int $branchId): ?int
    {
        $user = Auth::user();
        $businessId = $this->currentBusinessId();

        if (! $user->can('branches.view_all')) {
            abort_if(! $user->branch_id, 403, 'غير مصرح لك بإنشاء تقارير بدون فرع مسند.');
            if ($branchId !== null && (int) $branchId !== (int) $user->branch_id) {
                abort(403, 'غير مصرح لك باختيار فرع آخر.');
            }

            return (int) $user->branch_id;
        }

        if ($branchId !== null) {
            $exists = Branch::query()
                ->where('id', $branchId)
                ->where('business_id', $businessId)
                ->exists();
            abort_unless($exists, 403, 'الفرع المختار لا ينتمي إلى هذه المنشأة.');
        }

        return $branchId;
    }

    private function smtpStatus(): array
    {
        $businessId = $this->currentBusinessId();
        $emailSettings = $businessId
            ? $this->settingsService->getGroup((int) $businessId, 'email')
            : [];

        $host = $emailSettings['mail_host'] ?? config('mail.mailers.smtp.host');
        $fromAddress = $emailSettings['mail_from_address'] ?? config('mail.from.address');
        $configured = ! empty($host) && ! empty($fromAddress);

        return [
            'configured' => $configured,
            'host' => $host ?: null,
            'from_address' => $fromAddress ?: null,
            'settings_url' => '/settings/business',
        ];
    }

    private function accessibleBranches(): array
    {
        $user = Auth::user();
        $businessId = $this->currentBusinessId();
        if (! $user || ! $businessId) {
            return [];
        }

        $query = Branch::query()
            ->where('business_id', $businessId)
            ->select(['id', 'name', 'code'])
            ->orderBy('name');

        if (! $user->can('branches.view_all')) {
            if (! $user->branch_id) {
                return [];
            }
            $query->where('id', $user->branch_id);
        }

        return $query->get()->toArray();
    }

    private function permissions(): array
    {
        $user = Auth::user();
        if (! $user) {
            return [
                'create' => false,
                'edit' => false,
                'delete' => false,
                'send' => false,
            ];
        }

        return [
            'create' => $user->can('email_reports.create'),
            'edit' => $user->can('email_reports.edit'),
            'delete' => $user->can('email_reports.delete'),
            'send' => $user->can('email_reports.send'),
        ];
    }

    private function authorizePermission(string $permission): void
    {
        abort_unless(Auth::user()?->can($permission), 403, 'غير مصرح لك بتنفيذ هذا الإجراء.');
    }

    public function index(): Response
    {
        $this->authorizePermission('email_reports.view');

        $reportsQuery = $this->scopeByUserAccess(EmailReport::query());
        $logsQuery = $this->scopeByUserAccess(EmailReportLog::query());

        $totalScheduled = (clone $reportsQuery)->count();
        $activeCount = (clone $reportsQuery)->where('status', 'active')->count();
        $pausedCount = (clone $reportsQuery)->where('status', 'paused')->count();
        $nextSendAt = (clone $reportsQuery)
            ->where('status', 'active')
            ->whereNotNull('next_send_at')
            ->orderBy('next_send_at')
            ->value('next_send_at');

        $sentSuccessCount = (clone $logsQuery)->where('status', 'sent')->count();
        $failedCount = (clone $logsQuery)->where('status', 'failed')->count();

        $recentLogs = (clone $logsQuery)
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (EmailReportLog $log) => [
                'id' => $log->id,
                'report_id' => $log->email_report_id,
                'report_name' => $log->report_name,
                'report_type_label' => $this->reportTypeLabel($log->report_type),
                'generated_at' => $log->generated_at?->format('Y-m-d H:i'),
                'sent_at' => $log->sent_at?->format('Y-m-d H:i'),
                'recipients_summary' => is_array($log->recipients) ? implode(', ', $log->recipients) : '—',
                'status' => $log->status,
            ]);

        return Inertia::render('EmailReports/Index', [
            'stats' => [
                'total_scheduled' => $totalScheduled,
                'active_count' => $activeCount,
                'paused_count' => $pausedCount,
                'sent_success_count' => $sentSuccessCount,
                'failed_count' => $failedCount,
                'next_send_at' => $nextSendAt ? \Carbon\Carbon::parse($nextSendAt)->format('Y-m-d H:i') : null,
            ],
            'recentLogs' => $recentLogs,
            'smtpStatus' => $this->smtpStatus(),
            'can' => $this->permissions(),
            'backendReady' => true,
        ]);
    }

    public function scheduled(Request $request): Response
    {
        $this->authorizePermission('email_reports.view');

        $query = $this->scopeByUserAccess(EmailReport::query()->with('branch:id,name'));

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where('name', 'like', "%{$search}%");
        }
        if ($type = $request->input('report_type')) {
            $query->where('report_type', $type);
        }
        if ($branchId = $request->input('branch_id')) {
            $query->where('branch_id', (int) $branchId);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($frequency = $request->input('frequency')) {
            $query->where('frequency', $frequency);
        }

        $reports = $query->latest('id')->paginate(15)->withQueryString()->through(fn (EmailReport $r) => [
            'id' => $r->id,
            'name' => $r->name,
            'report_type' => $r->report_type,
            'report_type_label' => $this->reportTypeLabel($r->report_type),
            'frequency' => $r->frequency,
            'send_time' => substr((string) $r->send_time, 0, 5),
            'branch_name' => $r->branch?->name ?? 'جميع الفروع',
            'recipients_count' => is_array($r->recipients) ? count($r->recipients) : 0,
            'last_sent_at' => $r->last_sent_at?->format('Y-m-d H:i'),
            'next_send_at' => $r->next_send_at?->format('Y-m-d H:i'),
            'status' => $r->status,
        ]);

        return Inertia::render('EmailReports/Scheduled', [
            'reports' => $reports,
            'filters' => $request->only(['search', 'report_type', 'branch_id', 'status', 'frequency']),
            'reportTypes' => $this->reportTypes(),
            'branches' => $this->accessibleBranches(),
            'can' => $this->permissions(),
            'backendReady' => true,
        ]);
    }

    public function create(): Response
    {
        $this->authorizePermission('email_reports.create');

        return Inertia::render('EmailReports/Form', [
            'report' => null,
            'reportTypes' => $this->reportTypes(),
            'branches' => $this->accessibleBranches(),
            'smtpStatus' => $this->smtpStatus(),
            'backendReady' => true,
        ]);
    }

    public function store(StoreEmailReportRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $businessId = $this->currentBusinessId();
        abort_if(! $businessId, 403, 'لا توجد منشأة مرتبطة بحسابك.');

        $branchId = $this->resolveValidatedBranchId(
            isset($validated['branch_id']) ? (int) $validated['branch_id'] : null
        );

        $status = $validated['status'] ?? (($validated['is_active'] ?? true) ? 'active' : 'paused');

        $report = EmailReport::create([
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'name' => $validated['name'],
            'report_type' => $validated['report_type'],
            'description' => $validated['description'] ?? null,
            'data_scope' => $validated['data_scope'],
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'frequency' => $validated['frequency'],
            'send_time' => $validated['send_time'],
            'day_of_week' => $validated['frequency'] === 'weekly' ? ($validated['day_of_week'] ?? null) : null,
            'day_of_month' => $validated['frequency'] === 'monthly' ? ($validated['day_of_month'] ?? null) : null,
            'recipients' => $validated['recipients'],
            'file_format' => $validated['file_format'],
            'status' => $status,
            'created_by' => Auth::id(),
        ]);

        return redirect()
            ->route('email_reports.show', $report->id)
            ->with('success', 'تم إنشاء التقرير المجدول بنجاح.');
    }

    public function show(int $id): Response
    {
        $this->authorizePermission('email_reports.view');

        $report = EmailReport::with('branch:id,name')->findOrFail($id);
        $this->authorizeReportAccess($report);

        $logs = EmailReportLog::query()
            ->where('business_id', $report->business_id)
            ->where('email_report_id', $report->id)
            ->latest('id')
            ->paginate(15)
            ->through(fn (EmailReportLog $log) => [
                'id' => $log->id,
                'generated_at' => $log->generated_at?->format('Y-m-d H:i'),
                'sent_at' => $log->sent_at?->format('Y-m-d H:i'),
                'recipient' => is_array($log->recipients) ? implode(', ', $log->recipients) : '—',
                'status' => $log->status,
            ]);

        return Inertia::render('EmailReports/Show', [
            'report' => [
                'id' => $report->id,
                'name' => $report->name,
                'status' => $report->status,
                'report_type' => $report->report_type,
                'report_type_label' => $this->reportTypeLabel($report->report_type),
                'data_scope_label' => $report->data_scope,
                'branch_name' => $report->branch?->name ?? 'جميع الفروع',
                'frequency_label' => $this->frequencyLabel($report->frequency),
                'send_time' => substr((string) $report->send_time, 0, 5),
                'file_format' => $report->file_format,
                'recipients' => $report->recipients ?? [],
                'last_sent_at' => $report->last_sent_at?->format('Y-m-d H:i'),
                'next_send_at' => $report->next_send_at?->format('Y-m-d H:i'),
                'created_at' => $report->created_at?->format('Y-m-d H:i'),
                'updated_at' => $report->updated_at?->format('Y-m-d H:i'),
            ],
            'reportId' => $report->id,
            'logs' => $logs,
            'can' => $this->permissions(),
            'backendReady' => true,
        ]);
    }

    public function edit(int $id): Response
    {
        $this->authorizePermission('email_reports.edit');

        $report = EmailReport::findOrFail($id);
        $this->authorizeReportAccess($report);

        return Inertia::render('EmailReports/Form', [
            'report' => [
                'id' => $report->id,
                'name' => $report->name,
                'report_type' => $report->report_type,
                'description' => $report->description,
                'branch_id' => $report->branch_id ?? '',
                'date_from' => $report->date_from?->format('Y-m-d') ?? '',
                'date_to' => $report->date_to?->format('Y-m-d') ?? '',
                'data_scope' => $report->data_scope,
                'frequency' => $report->frequency,
                'send_time' => substr((string) $report->send_time, 0, 5),
                'day_of_week' => $report->day_of_week ?? 'sunday',
                'day_of_month' => $report->day_of_month ?? 1,
                'is_active' => $report->status === 'active',
                'recipients' => $report->recipients ?? [],
                'file_format' => $report->file_format,
            ],
            'reportId' => $report->id,
            'reportTypes' => $this->reportTypes(),
            'branches' => $this->accessibleBranches(),
            'smtpStatus' => $this->smtpStatus(),
            'backendReady' => true,
        ]);
    }

    public function update(UpdateEmailReportRequest $request, int $id): RedirectResponse
    {
        $report = EmailReport::findOrFail($id);
        $this->authorizeReportAccess($report);

        $validated = $request->validated();
        $branchId = $this->resolveValidatedBranchId(
            isset($validated['branch_id']) ? (int) $validated['branch_id'] : null
        );
        $status = $validated['status'] ?? (($validated['is_active'] ?? true) ? 'active' : 'paused');

        $report->update([
            'branch_id' => $branchId,
            'name' => $validated['name'],
            'report_type' => $validated['report_type'],
            'description' => $validated['description'] ?? null,
            'data_scope' => $validated['data_scope'],
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'frequency' => $validated['frequency'],
            'send_time' => $validated['send_time'],
            'day_of_week' => $validated['frequency'] === 'weekly' ? ($validated['day_of_week'] ?? null) : null,
            'day_of_month' => $validated['frequency'] === 'monthly' ? ($validated['day_of_month'] ?? null) : null,
            'recipients' => $validated['recipients'],
            'file_format' => $validated['file_format'],
            'status' => $status,
            'updated_by' => Auth::id(),
        ]);

        return redirect()
            ->route('email_reports.show', $report->id)
            ->with('success', 'تم تحديث التقرير المجدول بنجاح.');
    }

    public function toggle(int $id): RedirectResponse
    {
        $this->authorizePermission('email_reports.edit');

        $report = EmailReport::findOrFail($id);
        $this->authorizeReportAccess($report);

        $newStatus = $report->status === 'active' ? 'paused' : 'active';
        $report->update([
            'status' => $newStatus,
            'updated_by' => Auth::id(),
        ]);

        return back()->with('success', $newStatus === 'active' ? 'تم تفعيل التقرير بنجاح.' : 'تم إيقاف التقرير بنجاح.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->authorizePermission('email_reports.delete');

        $report = EmailReport::findOrFail($id);
        $this->authorizeReportAccess($report);

        $report->delete();

        return redirect()
            ->route('email_reports.scheduled')
            ->with('success', 'تم حذف التقرير المجدول بنجاح.');
    }

    public function logs(Request $request): Response
    {
        $this->authorizePermission('email_reports.view');

        $query = $this->scopeByUserAccess(EmailReportLog::query());

        if ($from = $request->input('from_date')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->input('to_date')) {
            $query->whereDate('created_at', '<=', $to);
        }
        if ($reportId = $request->input('report_id')) {
            $query->where('email_report_id', (int) $reportId);
        }
        if ($recipient = trim((string) $request->input('recipient', ''))) {
            $query->where('recipients', 'like', "%{$recipient}%");
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $logs = $query->latest('id')->paginate(15)->withQueryString()->through(fn (EmailReportLog $log) => [
            'id' => $log->id,
            'report_name' => $log->report_name,
            'report_type_label' => $this->reportTypeLabel($log->report_type),
            'generated_at' => $log->generated_at?->format('Y-m-d H:i'),
            'attempted_at' => $log->attempted_at?->format('Y-m-d H:i'),
            'recipient' => is_array($log->recipients) ? implode(', ', $log->recipients) : '—',
            'file_format' => $log->file_format,
            'status' => $log->status,
            'error_message' => $log->error_message,
            'download_url' => null,
        ]);

        $reportsList = $this->scopeByUserAccess(EmailReport::query())
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get()
            ->toArray();

        return Inertia::render('EmailReports/Logs', [
            'logs' => $logs,
            'filters' => $request->only(['from_date', 'to_date', 'report_id', 'recipient', 'status']),
            'reportsList' => $reportsList,
            'backendReady' => true,
        ]);
    }

    public function sendNow(int $id): RedirectResponse
    {
        $this->authorizePermission('email_reports.send');

        $report = EmailReport::with('branch')->findOrFail($id);
        $this->authorizeReportAccess($report);

        $log = EmailReportLog::create([
            'business_id' => $report->business_id,
            'branch_id' => $report->branch_id,
            'email_report_id' => $report->id,
            'report_name' => $report->name,
            'report_type' => $report->report_type,
            'branch_name' => $report->branch?->name ?? 'جميع الفروع',
            'idempotency_key' => hash('sha256', 'manual:' . $report->id . ':' . Str::uuid()),
            'trigger_type' => 'manual',
            'recipients' => $report->recipients ?? [],
            'file_format' => $report->file_format,
            'status' => 'not_sent',
            'triggered_by' => Auth::id(),
        ]);

        try {
            EmailReportDispatchJob::dispatchSync($log->id);
        } catch (\Throwable $e) {
            return back()->with('error', 'تعذر إرسال التقرير فوراً: ' . $e->getMessage());
        }

        $log->refresh();
        if ($log->status === 'failed') {
            return back()->with('error', 'فشل إرسال التقرير: ' . ($log->error_message ?: 'تحقق من إعدادات البريد (SMTP).'));
        }

        return back()->with('success', "تم إرسال التقرير «{$report->name}» فوراً بنجاح.");
    }

    public function retryLog(int $logId): RedirectResponse
    {
        $this->authorizePermission('email_reports.send');

        $log = EmailReportLog::findOrFail($logId);
        $user = Auth::user();
        $businessId = $this->currentBusinessId();

        abort_if(! $user || ! $businessId || (int) $log->business_id !== (int) $businessId, 403);
        if (! $user->can('branches.view_all')) {
            abort_if(! $user->branch_id || (int) $log->branch_id !== (int) $user->branch_id, 403);
        }

        if ($log->status === 'sent') {
            return back()->with('error', 'تم إرسال هذا التقرير مسبقاً ولا يمكن إعادة محاولته.');
        }

        if ($log->status === 'processing' && $log->locked_until && $log->locked_until->isFuture()) {
            return back()->with('error', 'التقرير قيد المعالجة حالياً.');
        }

        $retryLog = EmailReportLog::create([
            'business_id' => $log->business_id,
            'branch_id' => $log->branch_id,
            'email_report_id' => $log->email_report_id,
            'report_name' => $log->report_name,
            'report_type' => $log->report_type,
            'branch_name' => $log->branch_name,
            'idempotency_key' => hash('sha256', 'retry:' . $log->id . ':' . Str::uuid()),
            'trigger_type' => 'retry',
            'recipients' => $log->recipients ?? [],
            'file_format' => $log->file_format,
            'status' => 'not_sent',
            'triggered_by' => Auth::id(),
        ]);

        try {
            EmailReportDispatchJob::dispatchSync($retryLog->id);
        } catch (\Throwable $e) {
            return back()->with('error', 'تعذر إعادة إرسال التقرير: ' . $e->getMessage());
        }

        $retryLog->refresh();
        if ($retryLog->status === 'failed') {
            return back()->with('error', 'فشل إعادة إرسال التقرير: ' . ($retryLog->error_message ?: 'تحقق من إعدادات البريد (SMTP).'));
        }

        return back()->with('success', 'تمت إعادة إرسال التقرير بنجاح.');
    }

    public function downloadLog(int $logId): BinaryFileResponse
    {
        $this->authorizePermission('email_reports.view');

        $log = EmailReportLog::findOrFail($logId);
        $user = Auth::user();
        $businessId = $this->currentBusinessId();

        abort_if(! $user || ! $businessId || (int) $log->business_id !== (int) $businessId, 403);
        if (! $user->can('branches.view_all')) {
            abort_if(! $user->branch_id || (int) $log->branch_id !== (int) $user->branch_id, 403);
        }

        if ($log->file_deleted_at !== null || empty($log->file_path)) {
            abort(404, 'ملف التقرير غير متوفر أو تم حذفه.');
        }

        $disk = Storage::disk('local');
        $baseDir = realpath($disk->path("email-reports/{$businessId}"));
        $targetPath = realpath($disk->path($log->file_path));

        if ($baseDir === false || $targetPath === false || ! is_file($targetPath)) {
            abort(404, 'ملف التقرير غير موجود.');
        }

        $prefix = rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (! str_starts_with($targetPath, $prefix)) {
            abort(403, 'مسار الملف غير صالح.');
        }

        return response()->download($targetPath, basename($targetPath));
    }
}
