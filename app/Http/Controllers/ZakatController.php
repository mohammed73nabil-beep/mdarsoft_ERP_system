<?php

namespace App\Http\Controllers;

use App\Http\Requests\BulkSyncZatcaRequest;
use App\Http\Requests\StoreZatcaOnboardingRequest;
use App\Http\Requests\UpdateZatcaAutoSyncRequest;
use App\Http\Requests\UpdateZatcaComplianceRequest;
use App\Models\Branch;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\Scopes\BranchScope;
use App\Models\ZatcaBranchConfig;
use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsUnit;
use App\Models\ZatcaSetting;
use App\Services\JournalService;
use App\Services\Zatca\ZatcaDocumentRouter;
use App\Services\Zatca\ZatcaDocumentSyncService;
use App\Services\Zatca\ZatcaSubmissionSupport;
use App\Services\ZatcaService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ZakatController extends Controller
{
    public function __construct(
        protected ZatcaService $zatcaService,
        protected JournalService $journalService,
    ) {}

    public function index(Request $request): Response|StreamedResponse
    {
        $user = $request->user();
        abort_unless($user?->can('zakat.view'), 403, 'غير مصرح لك بالوصول إلى موديول الزكاة.');

        $tab = in_array($request->input('tab'), ['dashboard', 'sales', 'returns', 'phase2', 'onboarding'], true)
            ? (string) $request->input('tab')
            : 'sales';

        $canViewAllBranches = (bool) $user->can('branches.view_all');
        $userBusinessId = $user->branch_id
            ? (int) Branch::withoutGlobalScope(BranchScope::class)->where('id', $user->branch_id)->value('business_id')
            : null;

        // 1. KPI Dashboard (derived from real SaleOrder records)
        $kpiQuery = SaleOrder::query()->where('status', '!=', 'cancelled');
        $this->applyBranchScope($kpiQuery, $user, $canViewAllBranches);

        $totalInvoices    = (clone $kpiQuery)->count();
        $unsyncedInvoices = (clone $kpiQuery)->where(fn ($q) => $q->whereNull('zatca_status')->orWhere('zatca_status', 'pending'))->count();
        $syncedInvoices   = (clone $kpiQuery)->whereIn('zatca_status', ['submitted', 'accepted', 'rejected'])->count();
        $syncedSuccess    = (clone $kpiQuery)->where('zatca_status', 'accepted')->count();
        $syncedFailed     = (clone $kpiQuery)->where('zatca_status', 'rejected')->count();

        $kpi = [
            'total_invoices'    => $totalInvoices,
            'unsynced_invoices' => $unsyncedInvoices,
            'synced_invoices'   => $syncedInvoices,
            'synced_success'    => $syncedSuccess,
            'synced_failed'     => $syncedFailed,
        ];

        // 2. Sales Query (19 columns)
        $salesQuery = SaleOrder::query()
            ->with([
                'contact:id,name,phone,tax_number',
                'branch:id,name',
                'user:id,name',
                'payments.paymentMethod:id,name,type',
                'shipments:id,sale_order_id,status',
                'returns:id,original_sale_id,total_amount,status',
            ])
            ->withSum('lines as total_items', 'quantity')
            ->where('status', '!=', 'cancelled');

        $this->applyBranchScope($salesQuery, $user, $canViewAllBranches, $request->input('branch_id'));

        if ($request->filled('zatca_status') && $tab === 'sales') {
            $zs = $request->input('zatca_status');
            if ($zs === 'pending') {
                $salesQuery->where(fn ($q) => $q->whereNull('zatca_status')->orWhere('zatca_status', 'pending'));
            } else {
                $salesQuery->where('zatca_status', $zs);
            }
        }

        if ($request->filled('payment_status') && $tab === 'sales') {
            $salesQuery->where('payment_status', $request->input('payment_status'));
        }

        if ($request->filled('date_from') && $tab === 'sales') {
            $salesQuery->whereDate('date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to') && $tab === 'sales') {
            $salesQuery->whereDate('date', '<=', $request->input('date_to'));
        }

        if ($request->filled('search') && $tab === 'sales') {
            $search = trim((string) $request->input('search'));
            $salesQuery->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('contact', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                    ->orWhereHas('branch', fn ($bq) => $bq->where('name', 'like', "%{$search}%"));
            });
        }

        $sortBy  = (string) $request->input('sort_by', 'date');
        $sortDir = strtolower((string) $request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        match ($sortBy) {
            'order_number' => $salesQuery->orderBy('order_number', $sortDir)->orderByDesc('id'),
            'total_amount' => $salesQuery->orderBy('total_amount', $sortDir)->orderByDesc('id'),
            'paid_amount'  => $salesQuery->orderBy('paid_amount', $sortDir)->orderByDesc('id'),
            default        => $salesQuery->orderBy('date', $sortDir)->orderByDesc('id'),
        };

        if ($tab === 'sales' && $request->filled('export') && in_array($request->input('export'), ['csv', 'excel'], true)) {
            return $this->exportSales($salesQuery->get(), $request->input('export'));
        }

        $perPage = in_array((int) $request->input('per_page', 25), [10, 15, 25, 50, 100], true)
            ? (int) $request->input('per_page', 25)
            : 25;

        $sales = $salesQuery->paginate($perPage, ['*'], 'sales_page')->withQueryString();
        $sales->getCollection()->transform(function (SaleOrder $order) {
            $totalUnits = $this->journalService->decimalToScaledUnits((string) $order->total_amount);
            $paidUnits  = $this->journalService->decimalToScaledUnits((string) $order->paid_amount);
            $dueUnits   = max(0, $totalUnits - $paidUnits);
            $returnUnits = 0;
            foreach ($order->returns->where('status', 'confirmed') as $ret) {
                $returnUnits += $this->journalService->decimalToScaledUnits((string) $ret->total_amount);
            }
            $order->setAttribute('due_amount', $this->journalService->scaledUnitsToDecimal($dueUnits));
            $order->setAttribute('return_due_amount', $this->journalService->scaledUnitsToDecimal($returnUnits));
            return $order;
        });

        // 3. Sales Returns Query (10 columns)
        $returnsQuery = SaleReturn::query()
            ->with([
                'originalSale:id,order_number',
                'contact:id,name',
                'branch:id,name',
                'payments:id,sale_return_id,amount',
            ])
            ->where('status', '!=', 'cancelled');

        $this->applyBranchScope($returnsQuery, $user, $canViewAllBranches, $tab === 'returns' ? $request->input('branch_id') : null);

        if ($request->filled('zatca_status') && $tab === 'returns') {
            $zs = $request->input('zatca_status');
            if ($zs === 'pending') {
                $returnsQuery->where(fn ($q) => $q->whereNull('zatca_status')->orWhere('zatca_status', 'pending'));
            } else {
                $returnsQuery->where('zatca_status', $zs);
            }
        }

        if ($request->filled('date_from') && $tab === 'returns') {
            $returnsQuery->whereDate('date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to') && $tab === 'returns') {
            $returnsQuery->whereDate('date', '<=', $request->input('date_to'));
        }

        if ($request->filled('search') && $tab === 'returns') {
            $search = trim((string) $request->input('search'));
            $returnsQuery->where(function ($q) use ($search) {
                $q->where('return_number', 'like', "%{$search}%")
                    ->orWhereHas('originalSale', fn ($oq) => $oq->where('order_number', 'like', "%{$search}%"))
                    ->orWhereHas('contact', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $returnsQuery->orderByDesc('date')->orderByDesc('id');

        if ($tab === 'returns' && $request->filled('export') && in_array($request->input('export'), ['csv', 'excel'], true)) {
            return $this->exportReturns($returnsQuery->get(), $request->input('export'));
        }

        // Compute returns summary totals without float
        $retTotalUnits = 0;
        $retDueUnits   = 0;
        $retDueCount   = 0;
        $retPaidCount  = 0;
        foreach ((clone $returnsQuery)->with('payments:id,sale_return_id,amount')->get() as $ret) {
            $tUnits = $this->journalService->decimalToScaledUnits((string) $ret->total_amount);
            $pUnits = $this->journalService->decimalToScaledUnits((string) $ret->paid_amount);
            $dUnits = max(0, $tUnits - $pUnits);
            $retTotalUnits += $tUnits;
            $retDueUnits   += $dUnits;
            if ($dUnits > 0) {
                $retDueCount++;
            } else {
                $retPaidCount++;
            }
        }

        $returnsSummary = [
            'total_amount'   => $this->journalService->scaledUnitsToDecimal($retTotalUnits),
            'due_amount'     => $this->journalService->scaledUnitsToDecimal($retDueUnits),
            'due_count'      => $retDueCount,
            'received_count' => $retPaidCount,
        ];

        $returns = $returnsQuery->paginate($perPage, ['*'], 'returns_page')->withQueryString();
        $returns->getCollection()->transform(function (SaleReturn $ret) {
            $tUnits = $this->journalService->decimalToScaledUnits((string) $ret->total_amount);
            $pUnits = $this->journalService->decimalToScaledUnits((string) $ret->paid_amount);
            $ret->setAttribute('due_amount', $this->journalService->scaledUnitsToDecimal(max(0, $tUnits - $pUnits)));
            return $ret;
        });

        // 4. Branches & Onboarding Configs (business-scoped)
        $branchesQuery = Branch::where('is_active', true)->orderBy('id');
        if ($userBusinessId) {
            $branchesQuery->where('business_id', $userBusinessId);
        }
        if (! $canViewAllBranches) {
            if ($user->branch_id) {
                $branchesQuery->where('id', $user->branch_id);
            } else {
                $branchesQuery->whereRaw('1 = 0');
            }
        }
        $branches = $branchesQuery->get(['id', 'business_id', 'name', 'code', 'address', 'phone']);
        $allowedBranchIds = $branches->pluck('id')->all();

        $branchConfigs = ZatcaBranchConfig::query()
            ->whereIn('branch_id', $allowedBranchIds)
            ->get()
            ->keyBy('branch_id');

        $devCountQuery = SaleOrder::query()->where('zatca_portal_mode', 'developer')->whereNotNull('zatca_status');
        $simCountQuery = SaleOrder::query()->where('zatca_portal_mode', 'simulation')->whereNotNull('zatca_status');
        $this->applyBranchScope($devCountQuery, $user, $canViewAllBranches);
        $this->applyBranchScope($simCountQuery, $user, $canViewAllBranches);

        // 5. Phase 2 EGS Units & Certificates (strictly sanitized — NO secrets/keys/CSID/CSR)
        $egsUnits = $this->buildSanitizedEgsUnits($allowedBranchIds, $userBusinessId);

        // 6. Phase 2 KPIs & Documents
        $phase2Kpis = $this->buildPhase2Kpis($allowedBranchIds, $userBusinessId);
        $phase2Documents = $this->buildPhase2Documents($request, $allowedBranchIds, $userBusinessId, $perPage, $tab);

        return Inertia::render('Zakat/Index', [
            'activeTab'        => $tab,
            'kpi'              => $kpi,
            'sales'            => $sales,
            'returns'          => $returns,
            'returnsSummary'   => $returnsSummary,
            'branches'         => $branches,
            'settings'         => ZatcaSetting::current(),
            'branchConfigs'    => $branchConfigs,
            'egs_units'        => $egsUnits,
            'phase2_kpis'      => $phase2Kpis,
            'phase2_documents' => $phase2Documents,
            'portalCounts'     => [
                'developer'  => $devCountQuery->count(),
                'simulation' => $simCountQuery->count(),
            ],
            'filters'        => $request->only(['branch_id', 'zatca_status', 'payment_status', 'date_from', 'date_to', 'search', 'sort_by', 'sort_dir', 'per_page', 'p2_status', 'p2_invoice_type', 'p2_branch_id', 'p2_search']),
            'can'            => [
                'sync'       => (bool) $user->can('zakat.sync'),
                'onboarding' => (bool) $user->can('zakat.onboarding'),
                'settings'   => (bool) $user->can('zakat.settings'),
            ],
        ]);
    }

    public function syncInvoice(Request $request, SaleOrder $saleOrder): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('zakat.sync'), 403, 'غير مصرح لك بمزامنة الفواتير.');
        $this->authorizeBranchId($user, (int) $saleOrder->branch_id);

        $egsUnitId = $request->filled('egs_unit_id') ? (int) $request->input('egs_unit_id') : null;
        if ($egsUnitId !== null) {
            $this->authorizeEgsUnitForBranch($user, $egsUnitId, (int) $saleOrder->branch_id);
        }

        try {
            $result = $this->zatcaService->syncInvoice($saleOrder, $egsUnitId);
        } catch (DomainException|RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        if (! $result['success']) {
            return back()->withErrors(['error' => $result['message']]);
        }

        return back()->with('success', $result['message']);
    }

    public function bulkSyncInvoices(BulkSyncZatcaRequest $request): RedirectResponse
    {
        $user = $request->user();
        $ids  = $request->validated()['invoice_ids'];
        $egsUnitId = $request->filled('egs_unit_id') ? (int) $request->input('egs_unit_id') : null;

        $orders = SaleOrder::whereIn('id', $ids)->get();
        foreach ($orders as $order) {
            $this->authorizeBranchId($user, (int) $order->branch_id);
            if ($egsUnitId !== null) {
                $this->authorizeEgsUnitForBranch($user, $egsUnitId, (int) $order->branch_id);
            }
        }

        $successCount = 0;
        $failCount    = 0;
        $lastError    = null;

        foreach ($orders as $order) {
            try {
                $res = $this->zatcaService->syncInvoice($order, $egsUnitId);
                if ($res['success']) {
                    $successCount++;
                } else {
                    $failCount++;
                    $lastError = $res['message'];
                }
            } catch (DomainException|RuntimeException $e) {
                $failCount++;
                $lastError = $e->getMessage();
            }
        }

        if ($failCount > 0 && $successCount === 0) {
            return back()->withErrors(['error' => $lastError ?: 'فشلت مزامنة الفواتير المحددة.']);
        }

        if ($failCount > 0) {
            return back()->with('success', "تمت مزامنة {$successCount} فاتورة، وفشلت {$failCount} فاتورة ({$lastError}).");
        }

        return back()->with('success', "تمت مزامنة {$successCount} فاتورة مع ZATCA بنجاح.");
    }

    public function syncReturn(Request $request, SaleReturn $saleReturn): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('zakat.sync'), 403, 'غير مصرح لك بمزامنة المرتجعات.');
        $this->authorizeBranchId($user, (int) $saleReturn->branch_id);

        $egsUnitId = $request->filled('egs_unit_id') ? (int) $request->input('egs_unit_id') : null;
        if ($egsUnitId !== null) {
            $this->authorizeEgsUnitForBranch($user, $egsUnitId, (int) $saleReturn->branch_id);
        }

        try {
            $result = $this->zatcaService->syncReturn($saleReturn, $egsUnitId);
        } catch (DomainException|RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        if (! $result['success']) {
            return back()->withErrors(['error' => $result['message']]);
        }

        return back()->with('success', $result['message']);
    }

    public function reconcileUncertain(Request $request, ZatcaDocument $zatcaDocument): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('zakat.sync'), 403, 'غير مصرح لك بمصالحة مستندات ZATCA.');
        $this->authorizeBranchId($user, (int) $zatcaDocument->branch_id);

        $branch = Branch::withoutGlobalScope(BranchScope::class)->find($zatcaDocument->branch_id);
        if (! $branch || (int) $branch->business_id !== (int) $zatcaDocument->business_id) {
            abort(403, 'رفض عزل المنشآت: المستند الضريبي لا يتبع منشأة الفرع.');
        }

        $validated = $request->validate([
            'action' => ['required', 'in:retry_same_xml,confirm_accepted'],
            'note'   => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $resolved = app(ZatcaDocumentRouter::class)->reconcileUncertain(
                document: $zatcaDocument,
                resolutionAction: $validated['action'],
                expectedBusinessId: (int) $zatcaDocument->business_id,
                expectedBranchId: (int) $zatcaDocument->branch_id,
                portalNote: $validated['note'] ?? null,
            );
        } catch (DomainException|RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        // Refresh commercial document summary without touching accounting/lines
        $commercialDoc = $resolved->document_type === ZatcaDocument::DOCUMENT_TYPE_SALE_ORDER
            ? SaleOrder::withoutGlobalScope(BranchScope::class)->find($resolved->document_id)
            : SaleReturn::withoutGlobalScope(BranchScope::class)->find($resolved->document_id);

        if ($commercialDoc) {
            $syncService = app(ZatcaDocumentSyncService::class);
            $commercialDoc->update([
                'zatca_status'       => $syncService->mapZatcaStatusToLegacy($resolved->status),
                'zatca_submitted_at' => $resolved->submitted_at ?? $resolved->accepted_at ?? now(),
                'zatca_error'        => in_array($resolved->status, ZatcaSubmissionSupport::TERMINAL_ACCEPTED_STATUSES, true)
                    ? null
                    : $resolved->error_message,
            ]);
        }

        if (! in_array($resolved->status, ZatcaSubmissionSupport::TERMINAL_ACCEPTED_STATUSES, true)) {
            return back()->withErrors(['error' => $resolved->error_message ?: "انتهت المصالحة بحالة ({$resolved->status})."]);
        }

        return back()->with('success', "تمت مصالحة المستند ({$resolved->uuid}) بنجاح ({$resolved->status}).");
    }

    public function updateCompliance(UpdateZatcaComplianceRequest $request): RedirectResponse
    {
        $this->zatcaService->updateComplianceSettings($request->validated());
        return back()->with('success', 'تم تطبيق إعدادات الفوترة والامتثال بنجاح.');
    }

    public function updateAutoSync(UpdateZatcaAutoSyncRequest $request): RedirectResponse
    {
        $this->zatcaService->updateAutoSyncSchedule($request->validated()['auto_sync_schedule']);
        return back()->with('success', 'تم حفظ جدول المزامنة التلقائية بنجاح.');
    }

    public function cancelSimulationSync(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('zakat.onboarding') || $user?->can('zakat.settings'), 403, 'غير مصرح لك.');

        $branchId = $user->can('branches.view_all') ? null : (int) $user->branch_id;
        $portalMode = $request->input('portal_mode') ? (string) $request->input('portal_mode') : null;

        try {
            $count = $this->zatcaService->cancelSimulationSync($branchId, $portalMode);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return back()->with('success', "تم إلغاء مزامنة {$count} مستند في بيئة المطور/المحاكاة.");
    }

    public function submitOnboarding(StoreZatcaOnboardingRequest $request, Branch $branch): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeBranchId($user, (int) $branch->id);

        $result = $this->zatcaService->submitBranchOnboarding($branch, $request->validated());

        if (! $result['success']) {
            return back()->withErrors(['error' => $result['message']]);
        }

        return back()->with('success', $result['message']);
    }

    private function applyBranchScope($query, $user, bool $canViewAllBranches, mixed $requestedBranchId = null): void
    {
        if (! $canViewAllBranches) {
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif (! empty($requestedBranchId)) {
            $query->where('branch_id', (int) $requestedBranchId);
        }
    }

    private function authorizeBranchId($user, int $branchId): void
    {
        if (! $user->can('branches.view_all') && (int) $user->branch_id !== $branchId) {
            abort(403, 'غير مصرح لك بتنفيذ هذه العملية على فرع آخر.');
        }

        if ($user->branch_id) {
            $userBusinessId = (int) Branch::withoutGlobalScope(BranchScope::class)->where('id', $user->branch_id)->value('business_id');
            $targetBusinessId = (int) Branch::withoutGlobalScope(BranchScope::class)->where('id', $branchId)->value('business_id');
            if ($userBusinessId > 0 && $targetBusinessId > 0 && $userBusinessId !== $targetBusinessId) {
                abort(403, 'رفض عزل المنشآت: غير مصرح لك بالوصول إلى فرع تابع لمنشأة أخرى.');
            }
        }
    }

    private function authorizeEgsUnitForBranch($user, int $egsUnitId, int $targetBranchId): void
    {
        $unit = ZatcaEgsUnit::find($egsUnitId);
        if (! $unit) {
            abort(422, 'وحدة EGS المحددة غير موجودة.');
        }

        $targetBranch = Branch::withoutGlobalScope(BranchScope::class)->find($targetBranchId);
        if (! $targetBranch || (int) $unit->branch_id !== $targetBranchId || (int) $unit->business_id !== (int) $targetBranch->business_id) {
            abort(403, 'رفض عزل المنشآت/الفروع: وحدة EGS المحددة لا تتبع فرع أو منشأة المستند.');
        }

        if (! $unit->is_active) {
            abort(422, 'وحدة EGS المحددة معطّلة.');
        }

        $this->authorizeBranchId($user, (int) $unit->branch_id);
    }

    private function exportSales($rows, string $format): StreamedResponse
    {
        $filename = 'zatca_sales_' . date('Y-m-d') . ($format === 'excel' ? '.xls' : '.csv');
        $sanitize = static function ($val): string {
            $str = (string) ($val ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
                return "'" . $str;
            }
            return $str;
        };

        return response()->streamDownload(function () use ($rows, $sanitize) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'حالة ZATCA', 'تاريخ', 'الفاتورة رقم', 'اسم العميل', 'رقم الاتصال', 'الفرع',
                'حالة الدفع', 'بيع مستحق', 'المدفوع', 'الإجمالي', 'أضيفت بواسطة',
            ]);

            foreach ($rows as $row) {
                $due = max(0, (float) $row->total_amount - (float) $row->paid_amount);
                fputcsv($out, [
                    $row->zatca_status ?? 'pending',
                    $row->date ? $row->date->format('Y-m-d') : '',
                    $sanitize($row->order_number),
                    $sanitize($row->contact?->name ?? 'عميل نقدي'),
                    $sanitize($row->contact?->phone ?? ''),
                    $sanitize($row->branch?->name ?? ''),
                    $row->payment_status,
                    number_format($due, 2, '.', ''),
                    number_format((float) $row->paid_amount, 2, '.', ''),
                    number_format((float) $row->total_amount, 2, '.', ''),
                    $sanitize($row->user?->name ?? ''),
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => $format === 'excel'
                ? 'application/vnd.ms-excel; charset=UTF-8'
                : 'text/csv; charset=UTF-8',
        ]);
    }

    private function exportReturns($rows, string $format): StreamedResponse
    {
        $filename = 'zatca_returns_' . date('Y-m-d') . ($format === 'excel' ? '.xls' : '.csv');
        $sanitize = static function ($val): string {
            $str = (string) ($val ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
                return "'" . $str;
            }
            return $str;
        };

        return response()->streamDownload(function () use ($rows, $sanitize) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'حالة ZATCA', 'تاريخ', 'الفاتورة رقم', 'بيانات الفاتورة', 'اسم العميل', 'الفرع',
                'حالة الدفع', 'الإجمالي', 'دفع مستحق',
            ]);

            foreach ($rows as $row) {
                $due = max(0, (float) $row->total_amount - (float) $row->paid_amount);
                fputcsv($out, [
                    $row->zatca_status ?? 'pending',
                    $row->date ? $row->date->format('Y-m-d') : '',
                    $sanitize($row->return_number),
                    $sanitize($row->originalSale?->order_number ?? ''),
                    $sanitize($row->contact?->name ?? ''),
                    $sanitize($row->branch?->name ?? ''),
                    $row->payment_status,
                    number_format((float) $row->total_amount, 2, '.', ''),
                    number_format($due, 2, '.', ''),
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => $format === 'excel'
                ? 'application/vnd.ms-excel; charset=UTF-8'
                : 'text/csv; charset=UTF-8',
        ]);
    }

    public function downloadDocumentXml(Request $request, ZatcaDocument $zatcaDocument, string $type): HttpResponse|BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user?->can('zakat.view'), 403, 'غير مصرح لك بعرض مستندات ZATCA.');
        $this->authorizeBranchId($user, (int) $zatcaDocument->branch_id);

        $branch = Branch::withoutGlobalScope(BranchScope::class)->find($zatcaDocument->branch_id);
        if (! $branch || (int) $branch->business_id !== (int) $zatcaDocument->business_id) {
            abort(403, 'رفض عزل المنشآت: المستند الضريبي لا يتبع منشأة الفرع.');
        }

        if (! in_array($type, ['signed', 'cleared'], true)) {
            abort(422, 'نوع ملف XML المطلوب غير صالح (المسموح signed أو cleared).');
        }

        $relativePath = $type === 'signed' ? $zatcaDocument->signed_xml_path : $zatcaDocument->cleared_xml_path;
        if (empty($relativePath) || str_contains($relativePath, '..')) {
            abort(404, 'ملف XML غير متوفر لهذا المستند.');
        }

        $normalized = str_replace('\\', '/', ltrim((string) $relativePath, '/\\'));
        $disk = Storage::disk('local');
        $baseDir = realpath($disk->path('zatca'));
        $realPath = realpath($disk->path($normalized));

        if (
            ! $baseDir
            || ! $realPath
            || ! str_starts_with($realPath, $baseDir . DIRECTORY_SEPARATOR)
            || ! $disk->exists($normalized)
        ) {
            abort(404, 'ملف XML غير موجود على التخزين المحلي.');
        }

        if ($request->boolean('download')) {
            return response()->download($realPath, "zatca_{$zatcaDocument->uuid}_{$type}.xml", [
                'Content-Type' => 'application/xml; charset=UTF-8',
            ]);
        }

        return response((string) $disk->get($normalized), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<int, int>  $allowedBranchIds
     * @return array<int, array<string, mixed>>
     */
    private function buildSanitizedEgsUnits(array $allowedBranchIds, ?int $businessId): array
    {
        if (empty($allowedBranchIds)) {
            return [];
        }

        $query = ZatcaEgsUnit::query()
            ->with([
                'branch:id,name',
                'currentProductionCertificate:id,egs_unit_id,cert_type,portal_mode,status,expires_at,is_current',
                'currentComplianceCertificate:id,egs_unit_id,cert_type,portal_mode,status,expires_at,is_current',
            ])
            ->whereIn('branch_id', $allowedBranchIds)
            ->orderBy('branch_id')
            ->orderByDesc('id');

        if ($businessId) {
            $query->where('business_id', $businessId);
        }

        return $query->get()->map(function (ZatcaEgsUnit $unit): array {
            $cert = $unit->currentProductionCertificate ?? $unit->currentComplianceCertificate;
            $expiresAt = $cert?->expires_at;
            $isExpired = $expiresAt ? $expiresAt->isPast() : false;
            $isExpiringSoon = $expiresAt && ! $isExpired && $expiresAt->lte(now()->addDays(30));

            return [
                'id'                => (int) $unit->id,
                'business_id'       => (int) $unit->business_id,
                'branch_id'         => (int) $unit->branch_id,
                'branch_name'       => $unit->branch?->name ?? '',
                'name'              => $unit->name,
                'egs_serial'        => $unit->egs_serial,
                'portal_mode'       => $unit->portal_mode,
                'onboarding_status' => $unit->onboarding_status,
                'icv_counter'       => (int) $unit->icv_counter,
                'is_active'         => (bool) $unit->is_active,
                'certificate'       => $cert ? [
                    'cert_type'        => $cert->cert_type,
                    'portal_mode'      => $cert->portal_mode,
                    'status'           => $cert->status,
                    'expires_at'       => $expiresAt?->toDateString(),
                    'is_expired'       => $isExpired,
                    'is_expiring_soon' => $isExpiringSoon,
                ] : null,
            ];
        })->values()->all();
    }

    /**
     * @param  array<int, int>  $allowedBranchIds
     * @return array<string, int>
     */
    private function buildPhase2Kpis(array $allowedBranchIds, ?int $businessId): array
    {
        $base = [
            'cleared'                => 0,
            'reported'               => 0,
            'accepted_with_warnings' => 0,
            'rejected'               => 0,
            'technical_failed'       => 0,
            'uncertain'              => 0,
            'pending_or_signed'      => 0,
        ];

        if (empty($allowedBranchIds)) {
            return $base;
        }

        $query = ZatcaDocument::query()
            ->selectRaw('status, COUNT(*) as cnt')
            ->whereIn('branch_id', $allowedBranchIds)
            ->groupBy('status');

        if ($businessId) {
            $query->where('business_id', $businessId);
        }

        foreach ($query->pluck('cnt', 'status') as $status => $count) {
            $cnt = (int) $count;
            if (in_array($status, ['pending', 'signed', 'submitting'], true)) {
                $base['pending_or_signed'] += $cnt;
            } elseif (array_key_exists($status, $base)) {
                $base[$status] += $cnt;
            }
        }

        return $base;
    }

    /**
     * @param  array<int, int>  $allowedBranchIds
     */
    private function buildPhase2Documents(Request $request, array $allowedBranchIds, ?int $businessId, int $perPage, string $tab)
    {
        $query = ZatcaDocument::query()
            ->with('branch:id,name')
            ->orderByDesc('id');

        if (empty($allowedBranchIds)) {
            $query->whereRaw('1 = 0');
        } else {
            $query->whereIn('branch_id', $allowedBranchIds);
        }

        if ($businessId) {
            $query->where('business_id', $businessId);
        }

        if ($request->filled('p2_branch_id') && in_array((int) $request->input('p2_branch_id'), $allowedBranchIds, true)) {
            $query->where('branch_id', (int) $request->input('p2_branch_id'));
        }

        if ($request->filled('p2_invoice_type') && in_array($request->input('p2_invoice_type'), ['standard', 'simplified'], true)) {
            $query->where('invoice_type', $request->input('p2_invoice_type'));
        }

        if ($request->filled('p2_status')) {
            $p2Status = (string) $request->input('p2_status');
            if ($p2Status === 'pending_or_signed') {
                $query->whereIn('status', ['pending', 'signed', 'submitting']);
            } else {
                $query->where('status', $p2Status);
            }
        }

        if ($request->filled('p2_search')) {
            $search = trim((string) $request->input('p2_search'));
            $matchingOrderIds = SaleOrder::withoutGlobalScope(BranchScope::class)
                ->whereIn('branch_id', $allowedBranchIds ?: [0])
                ->where('order_number', 'like', "%{$search}%")
                ->pluck('id');
            $matchingReturnIds = SaleReturn::withoutGlobalScope(BranchScope::class)
                ->whereIn('branch_id', $allowedBranchIds ?: [0])
                ->where('return_number', 'like', "%{$search}%")
                ->pluck('id');

            $query->where(function ($q) use ($search, $matchingOrderIds, $matchingReturnIds) {
                $q->where('uuid', 'like', "%{$search}%");
                if (ctype_digit($search)) {
                    $q->orWhere('icv', (int) $search);
                }
                if ($matchingOrderIds->isNotEmpty()) {
                    $q->orWhere(fn ($sq) => $sq->where('document_type', ZatcaDocument::DOCUMENT_TYPE_SALE_ORDER)->whereIn('document_id', $matchingOrderIds));
                }
                if ($matchingReturnIds->isNotEmpty()) {
                    $q->orWhere(fn ($rq) => $rq->where('document_type', ZatcaDocument::DOCUMENT_TYPE_SALE_RETURN)->whereIn('document_id', $matchingReturnIds));
                }
            });
        }

        $paginated = $query->paginate($perPage, ['*'], 'phase2_page')->withQueryString();

        $collection = $paginated->getCollection();
        $orderIds = $collection->where('document_type', ZatcaDocument::DOCUMENT_TYPE_SALE_ORDER)->pluck('document_id')->unique()->values();
        $returnIds = $collection->where('document_type', ZatcaDocument::DOCUMENT_TYPE_SALE_RETURN)->pluck('document_id')->unique()->values();

        $orderNumbers = $orderIds->isNotEmpty()
            ? SaleOrder::withoutGlobalScope(BranchScope::class)->whereIn('id', $orderIds)->pluck('order_number', 'id')
            : collect();
        $returnNumbers = $returnIds->isNotEmpty()
            ? SaleReturn::withoutGlobalScope(BranchScope::class)->whereIn('id', $returnIds)->pluck('return_number', 'id')
            : collect();

        $disk = Storage::disk('local');

        $paginated->setCollection($collection->map(function (ZatcaDocument $doc) use ($orderNumbers, $returnNumbers, $disk): array {
            $docNumber = $doc->document_type === ZatcaDocument::DOCUMENT_TYPE_SALE_ORDER
                ? ($orderNumbers[$doc->document_id] ?? "#{$doc->document_id}")
                : ($returnNumbers[$doc->document_id] ?? "#{$doc->document_id}");

            return [
                'id'                   => (int) $doc->id,
                'document_type'        => $doc->document_type,
                'document_id'          => (int) $doc->document_id,
                'document_number'      => (string) $docNumber,
                'branch_id'            => (int) $doc->branch_id,
                'branch_name'          => $doc->branch?->name ?? '',
                'egs_unit_id'          => (int) $doc->egs_unit_id,
                'invoice_type'         => $doc->invoice_type,
                'invoice_type_code'    => $doc->invoice_type_code,
                'invoice_type_subcode' => $doc->invoice_type_subcode,
                'attempt_number'       => (int) $doc->attempt_number,
                'icv'                  => (int) $doc->icv,
                'pih'                  => $doc->pih,
                'invoice_hash'         => $doc->invoice_hash,
                'uuid'                 => $doc->uuid,
                'status'               => $doc->status,
                'last_http_status'     => $doc->last_http_status,
                'send_retries'         => (int) $doc->send_retries,
                'error_message'        => $doc->error_message,
                'zatca_warnings'       => $doc->zatca_warnings ?? [],
                'zatca_response'       => $this->sanitizeResponseForUi($doc->zatca_response),
                'submitted_at'         => $doc->submitted_at?->format('Y-m-d H:i:s'),
                'accepted_at'          => $doc->accepted_at?->format('Y-m-d H:i:s'),
                'has_signed_xml'       => ! empty($doc->signed_xml_path) && $disk->exists($doc->signed_xml_path),
                'has_cleared_xml'      => ! empty($doc->cleared_xml_path) && $disk->exists($doc->cleared_xml_path),
            ];
        }));

        return $paginated;
    }

    private function sanitizeResponseForUi(mixed $value): mixed
    {
        if (is_array($value)) {
            $clean = [];
            foreach ($value as $k => $v) {
                if (is_string($k) && preg_match('/csid|secret|private_key|authorization|otp|password|token/i', $k)) {
                    $clean[$k] = '***REDACTED***';
                } else {
                    $clean[$k] = $this->sanitizeResponseForUi($v);
                }
            }

            return $clean;
        }

        return $value;
    }
}
