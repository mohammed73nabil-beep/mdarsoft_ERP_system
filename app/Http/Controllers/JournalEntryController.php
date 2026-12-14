<?php

namespace App\Http\Controllers;

use App\Exceptions\ClosedFiscalYearException;
use App\Exceptions\HeaderAccountPostingException;
use App\Exceptions\ImmutableJournalException;
use App\Exceptions\UnbalancedJournalException;
use App\Http\Requests\StoreJournalEntryRequest;
use App\Http\Requests\UpdateJournalEntryRequest;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Business;
use App\Models\CostCenter;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Services\JournalService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JournalEntryController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
    ) {}

    public function index(Request $request): Response|StreamedResponse
    {
        return $this->renderJournalList($request, false);
    }

    public function openingBalances(Request $request): Response|StreamedResponse
    {
        return $this->renderJournalList($request, true);
    }

    private function renderJournalList(Request $request, bool $openingOnly): Response|StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.view') || $user?->can('journal.view') || $user?->can('journal.create'),
            403,
            'غير مصرح لك بعرض قيود اليومية.'
        );

        $canViewAllBranches = (bool) ($user && $user->can('branches.view_all'));
        $selectedBranchId = $canViewAllBranches
            ? ($request->filled('branch_id') ? (int) $request->input('branch_id') : null)
            : ($user?->branch_id ? (int) $user->branch_id : -1);

        $query = JournalEntry::query()
            ->with([
                'lines.account:id,code,name,name_ar',
                'createdBy:id,name',
                'branch:id,name',
                'fiscalYear:id,name',
                'reversedEntry:id,entry_number',
            ]);

        if ($selectedBranchId === -1) {
            $query->whereRaw('1 = 0');
        } elseif ($selectedBranchId !== null && $selectedBranchId > 0) {
            $query->where('branch_id', $selectedBranchId);
        }

        if ($openingOnly) {
            $query->whereIn('entry_subtype', ['opening_balance', 'account_opening_balance']);
        } elseif ($request->filled('entry_type') && $request->input('entry_type') !== 'all') {
            $et = $request->input('entry_type');
            if ($et === 'manual') {
                $query->where(function ($q) {
                    $q->whereNull('entry_subtype')->orWhere('entry_subtype', 'manual');
                })->whereNull('journalable_type');
            } elseif ($et === 'opening_balance') {
                $query->whereIn('entry_subtype', ['opening_balance', 'account_opening_balance']);
            } elseif ($et === 'auto') {
                $query->whereNotNull('journalable_type');
            }
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->input('date_to'));
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('entry_number', 'like', "%{$s}%")
                    ->orWhere('description', 'like', "%{$s}%")
                    ->orWhereHas('lines.account', function ($aq) use ($s) {
                        $aq->where('code', 'like', "%{$s}%")
                            ->orWhere('name_ar', 'like', "%{$s}%")
                            ->orWhere('name', 'like', "%{$s}%");
                    });
            });
        }

        $sortBy = $request->input('sort_by', 'date');
        $sortDir = strtolower((string) $request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowedSorts = ['date', 'entry_number', 'status', 'id'];
        if (!in_array($sortBy, $allowedSorts, true)) {
            $sortBy = 'date';
        }
        $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir);

        $export = $request->input('export');
        if (in_array($export, ['csv', 'excel'], true)) {
            return $this->exportEntries($query, $export, $openingOnly);
        }

        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 25;
        }

        $paginated = $query->paginate($perPage)->withQueryString();
        $paginated->getCollection()->transform(fn (JournalEntry $entry) => $this->transformEntryRow($entry));

        $pageComponent = $openingOnly ? 'Accounting/OpeningBalances/Index' : 'Accounting/Journals/Index';

        return Inertia::render($pageComponent, [
            'entries' => $paginated,
            'branches' => $canViewAllBranches
                ? Branch::query()->where('is_active', true)->orderBy('id')->get(['id', 'name'])
                : [],
            'filters' => [
                'search'     => (string) $request->input('search', ''),
                'status'     => (string) $request->input('status', 'all'),
                'entry_type' => (string) $request->input('entry_type', 'all'),
                'date_from'  => (string) $request->input('date_from', ''),
                'date_to'    => (string) $request->input('date_to', ''),
                'branch_id'  => $selectedBranchId && $selectedBranchId > 0 ? (string) $selectedBranchId : '',
                'sort_by'    => $sortBy,
                'sort_dir'   => $sortDir,
                'per_page'   => $perPage,
            ],
            'can' => [
                'create'            => (bool) ($user?->can('journal.create') || $user?->can('accounting.view')),
                'edit'              => (bool) ($user?->can('journal.edit') || $user?->can('journal.create') || $user?->can('accounting.view')),
                'delete'            => (bool) ($user?->can('journal.delete') || $user?->can('accounting.view')),
                'post'              => (bool) ($user?->can('journal.post') || $user?->can('accounting.view')),
                'reverse'           => (bool) ($user?->can('journal.reverse') || $user?->can('accounting.view')),
                'print'             => (bool) ($user?->can('journal.print') || $user?->can('accounting.view') || $user?->can('journal.view')),
                'view_all_branches' => $canViewAllBranches,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('journal.create') || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بإنشاء قيد يومية.'
        );

        $defaultSubtype = $request->input('type') === 'opening_balance' ? 'opening_balance' : 'manual';

        return Inertia::render('Accounting/Journals/Form', [
            ...$this->buildFormDependencies($request),
            'mode'           => 'create',
            'defaultSubtype' => $defaultSubtype,
            'entry'          => null,
        ]);
    }

    public function createOpening(Request $request): Response
    {
        $request->merge(['type' => 'opening_balance']);
        return $this->create($request);
    }

    public function store(StoreJournalEntryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $canViewAllBranches = (bool) ($user && $user->can('branches.view_all'));

        $branchId = $canViewAllBranches && !empty($validated['branch_id'])
            ? (int) $validated['branch_id']
            : ($user?->branch_id ? (int) $user->branch_id : (int) Branch::query()->where('is_active', true)->orderBy('id')->value('id'));

        if (!$branchId) {
            return redirect()->back()->withInput()->withErrors(['error' => 'يجب تحديد الفرع لإنشاء القيد.']);
        }

        $date = $validated['date'];
        $fiscalYear = $this->resolveOpenFiscalYear($date);
        if (!$fiscalYear) {
            return redirect()->back()->withInput()->withErrors(['error' => 'السنة المالية مغلقة أو لا توجد سنة مالية مفتوحة تغطي تاريخ القيد.']);
        }

        $subtype = $validated['entry_subtype'] ?? 'manual';
        $saveAsDraft = (bool) ($validated['save_as_draft'] ?? false);

        if (!$saveAsDraft && !($user?->can('journal.post') || $user?->can('accounting.view'))) {
            $saveAsDraft = true;
        }

        try {
            $entry = DB::transaction(function () use ($validated, $branchId, $fiscalYear, $subtype, $saveAsDraft, $user) {
                $entry = $this->journalService->create([
                    'date'           => $validated['date'],
                    'fiscal_year_id' => $fiscalYear->id,
                    'branch_id'      => $branchId,
                    'description'    => $validated['description'] ?? null,
                    'entry_subtype'  => $subtype,
                    'doc_type'       => $subtype === 'opening_balance' ? 'opening_balance' : 'journal_entry',
                    'created_by'     => $user?->id ?? 1,
                ], $this->normalizeLines($validated['lines']));

                if (!$saveAsDraft) {
                    $entry = $this->journalService->post($entry);
                }

                return $entry;
            });
        } catch (ClosedFiscalYearException|HeaderAccountPostingException|UnbalancedJournalException|ImmutableJournalException|DomainException $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        $msg = $entry->status === 'posted'
            ? "تم حفظ وترحيل القيد رقم {$entry->entry_number} بنجاح."
            : "تم حفظ مسودة القيد رقم {$entry->entry_number} بنجاح.";

        return redirect()
            ->route('accounting.journals.show', $entry->id)
            ->with('success', $msg);
    }

    public function show(Request $request, JournalEntry $journalEntry): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.view') || $user?->can('journal.view') || $user?->can('journal.create'),
            403,
            'غير مصرح لك بعرض القيد.'
        );
        $this->assertBranchAccess($user, $journalEntry);

        $entry = $this->loadFullEntry($journalEntry);

        return Inertia::render('Accounting/Journals/Show', [
            'entry' => $entry,
            'can'   => [
                'edit'    => (bool) ($user?->can('journal.edit') || $user?->can('journal.create') || $user?->can('accounting.view')),
                'delete'  => (bool) ($user?->can('journal.delete') || $user?->can('accounting.view')),
                'post'    => (bool) ($user?->can('journal.post') || $user?->can('accounting.view')),
                'reverse' => (bool) ($user?->can('journal.reverse') || $user?->can('accounting.view')),
                'print'   => (bool) ($user?->can('journal.print') || $user?->can('accounting.view') || $user?->can('journal.view')),
            ],
        ]);
    }

    public function print(Request $request, JournalEntry $journalEntry): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('journal.print') || $user?->can('accounting.view') || $user?->can('journal.view') || $user?->can('journal.create'),
            403,
            'غير مصرح لك بطباعة القيد.'
        );
        $this->assertBranchAccess($user, $journalEntry);

        return Inertia::render('Accounting/Journals/Print', [
            'entry'    => $this->loadFullEntry($journalEntry),
            'business' => Business::query()->first(['id', 'name', 'tax_number', 'phone']),
        ]);
    }

    public function edit(Request $request, JournalEntry $journalEntry): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('journal.edit') || $user?->can('journal.create') || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بتعديل القيد.'
        );
        $this->assertBranchAccess($user, $journalEntry);

        if ($journalEntry->status !== 'draft') {
            return redirect()
                ->route('accounting.journals.show', $journalEntry->id)
                ->withErrors(['error' => 'لا يمكن تعديل قيد مرحَّل أو معكوس — التصحيح يتم بالعكس المحاسبي.']);
        }

        return Inertia::render('Accounting/Journals/Form', [
            ...$this->buildFormDependencies($request),
            'mode'           => 'edit',
            'defaultSubtype' => $journalEntry->entry_subtype === 'opening_balance' ? 'opening_balance' : 'manual',
            'entry'          => $this->loadFullEntry($journalEntry),
        ]);
    }

    public function update(UpdateJournalEntryRequest $request, JournalEntry $journalEntry): RedirectResponse
    {
        $this->assertBranchAccess($request->user(), $journalEntry);

        if ($journalEntry->status !== 'draft') {
            return redirect()
                ->route('accounting.journals.show', $journalEntry->id)
                ->withErrors(['error' => 'لا يمكن تعديل قيد مرحَّل أو معكوس — التصحيح يتم بالعكس المحاسبي.']);
        }

        $validated = $request->validated();
        $user = $request->user();
        $canViewAllBranches = (bool) ($user && $user->can('branches.view_all'));

        $branchId = $canViewAllBranches && !empty($validated['branch_id'])
            ? (int) $validated['branch_id']
            : (int) $journalEntry->branch_id;

        $fiscalYear = $this->resolveOpenFiscalYear($validated['date']);
        if (!$fiscalYear) {
            return redirect()->back()->withInput()->withErrors(['error' => 'السنة المالية مغلقة أو لا توجد سنة مالية مفتوحة تغطي تاريخ القيد.']);
        }

        $saveAsDraft = (bool) ($validated['save_as_draft'] ?? false);
        if (!$saveAsDraft && !($user?->can('journal.post') || $user?->can('accounting.view'))) {
            $saveAsDraft = true;
        }

        try {
            $entry = DB::transaction(function () use ($journalEntry, $validated, $branchId, $fiscalYear, $saveAsDraft) {
                $entry = $this->journalService->updateDraft($journalEntry, [
                    'date'           => $validated['date'],
                    'fiscal_year_id' => $fiscalYear->id,
                    'branch_id'      => $branchId,
                    'description'    => $validated['description'] ?? null,
                    'entry_subtype'  => $validated['entry_subtype'] ?? $journalEntry->entry_subtype,
                ], $this->normalizeLines($validated['lines']));

                if (!$saveAsDraft) {
                    $entry = $this->journalService->post($entry);
                }

                return $entry;
            });
        } catch (ClosedFiscalYearException|HeaderAccountPostingException|UnbalancedJournalException|ImmutableJournalException|DomainException $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        $msg = $entry->status === 'posted'
            ? "تم تحديث وترحيل القيد رقم {$entry->entry_number} بنجاح."
            : "تم تحديث مسودة القيد رقم {$entry->entry_number} بنجاح.";

        return redirect()
            ->route('accounting.journals.show', $entry->id)
            ->with('success', $msg);
    }

    public function post(Request $request, JournalEntry $journalEntry): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('journal.post') || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بترحيل القيود.'
        );
        $this->assertBranchAccess($user, $journalEntry);

        try {
            $entry = $this->journalService->post($journalEntry);
        } catch (ClosedFiscalYearException|HeaderAccountPostingException|UnbalancedJournalException|ImmutableJournalException|DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('accounting.journals.show', $entry->id)
            ->with('success', "تم ترحيل القيد رقم {$entry->entry_number} بنجاح.");
    }

    public function reverse(Request $request, JournalEntry $journalEntry): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('journal.reverse') || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بعكس القيود.'
        );
        $this->assertBranchAccess($user, $journalEntry);

        $reason = $request->filled('reason') ? trim((string) $request->input('reason')) : null;

        try {
            $reversed = $this->journalService->reverse($journalEntry, $reason);
        } catch (ClosedFiscalYearException|ImmutableJournalException|DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('accounting.journals.show', $reversed->id)
            ->with('success', "تم إنشاء قيد العكس رقم {$reversed->entry_number} للقيد {$journalEntry->entry_number} بنجاح.");
    }

    public function destroy(Request $request, JournalEntry $journalEntry): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('journal.delete') || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بحذف القيود.'
        );
        $this->assertBranchAccess($user, $journalEntry);

        if ($journalEntry->status !== 'draft') {
            return redirect()->back()->withErrors(['error' => 'لا يمكن حذف قيد مرحَّل أو معكوس — التصحيح يتم بالعكس المحاسبي.']);
        }

        try {
            $this->journalService->deleteDraft($journalEntry);
        } catch (ImmutableJournalException|DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('accounting.journals')
            ->with('success', 'تم حذف مسودة القيد بنجاح.');
    }

    private function assertBranchAccess($user, JournalEntry $entry): void
    {
        if ($user && !$user->can('branches.view_all')) {
            if (!$user->branch_id || (int) $entry->branch_id !== (int) $user->branch_id) {
                abort(403, 'غير مصرح لك بالوصول إلى قيد فرع آخر.');
            }
        }
    }

    private function resolveOpenFiscalYear(string $date): ?FiscalYear
    {
        $fy = FiscalYear::query()
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->orderByDesc('id')
            ->first();

        if (!$fy || $fy->isClosed()) {
            return null;
        }

        return $fy;
    }

    private function normalizeLines(array $lines): array
    {
        return array_map(fn (array $line) => [
            'account_id'     => (int) $line['account_id'],
            'cost_center_id' => !empty($line['cost_center_id']) ? (int) $line['cost_center_id'] : null,
            'description'    => $line['description'] ?? null,
            'debit'          => round((float) ($line['debit'] ?? 0), 4),
            'credit'         => round((float) ($line['credit'] ?? 0), 4),
        ], $lines);
    }

    private function buildFormDependencies(Request $request): array
    {
        $user = $request->user();
        $canViewAllBranches = (bool) ($user && $user->can('branches.view_all'));

        $accounts = Account::query()
            ->where('is_active', true)
            ->where('is_header', false)
            ->where('is_parent', false)
            ->whereDoesntHave('children')
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'name_ar', 'type', 'nature']);

        $costCenters = CostCenter::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $branches = $canViewAllBranches
            ? Branch::query()->where('is_active', true)->orderBy('id')->get(['id', 'name'])
            : Branch::query()->whereKey($user?->branch_id)->get(['id', 'name']);

        return [
            'accounts'    => $accounts,
            'costCenters' => $costCenters,
            'branches'    => $branches,
            'defaultBranchId' => $user?->branch_id ? (int) $user->branch_id : ($branches->first()?->id ?? null),
            'canViewAllBranches' => $canViewAllBranches,
        ];
    }

    private function transformEntryRow(JournalEntry $entry): array
    {
        $debitUnits = 0;
        $creditUnits = 0;
        $debitAccounts = [];
        $creditAccounts = [];

        foreach ($entry->lines as $line) {
            $d = $this->journalService->decimalToScaledUnits((string) $line->debit);
            $c = $this->journalService->decimalToScaledUnits((string) $line->credit);
            $debitUnits += $d;
            $creditUnits += $c;
            $accName = $line->account?->name_ar ?: $line->account?->name;
            if ($d > 0 && $accName) {
                $debitAccounts[] = $accName;
            }
            if ($c > 0 && $accName) {
                $creditAccounts[] = $accName;
            }
        }

        return [
            'id'                    => $entry->id,
            'entry_number'          => $entry->entry_number,
            'date'                  => $entry->date?->format('Y-m-d'),
            'description'           => $entry->description,
            'status'                => $entry->status,
            'entry_subtype'         => $entry->entry_subtype,
            'journalable_type'      => $entry->journalable_type,
            'branch_name'           => $entry->branch?->name,
            'fiscal_year_name'      => $entry->fiscalYear?->name,
            'created_by_name'       => $entry->createdBy?->name ?? '—',
            'debit_accounts'        => implode('، ', array_unique($debitAccounts)) ?: '—',
            'credit_accounts'       => implode('، ', array_unique($creditAccounts)) ?: '—',
            'total_debit'           => (float) $this->journalService->scaledUnitsToDecimal($debitUnits),
            'total_credit'          => (float) $this->journalService->scaledUnitsToDecimal($creditUnits),
            'total_debit_decimal'   => $this->journalService->scaledUnitsToDecimal($debitUnits),
            'total_credit_decimal'  => $this->journalService->scaledUnitsToDecimal($creditUnits),
            'reversed_entry_id'     => $entry->reversed_entry_id,
            'reversed_entry_number' => $entry->reversedEntry?->entry_number,
        ];
    }

    private function loadFullEntry(JournalEntry $entry): array
    {
        $entry->load([
            'lines.account:id,code,name,name_ar,type,nature',
            'lines.costCenter:id,code,name',
            'createdBy:id,name',
            'postedBy:id,name',
            'branch:id,name',
            'fiscalYear:id,name',
            'reversedEntry:id,entry_number',
        ]);

        $debitUnits = 0;
        $creditUnits = 0;

        $lines = $entry->lines->map(function ($line) use (&$debitUnits, &$creditUnits) {
            $debitUnits += $this->journalService->decimalToScaledUnits((string) $line->debit);
            $creditUnits += $this->journalService->decimalToScaledUnits((string) $line->credit);

            return [
                'id'               => $line->id,
                'account_id'       => $line->account_id,
                'account_code'     => $line->account?->code,
                'account_name'     => $line->account?->name_ar ?: $line->account?->name,
                'cost_center_id'   => $line->cost_center_id,
                'cost_center_name' => $line->costCenter ? "{$line->costCenter->code} - {$line->costCenter->name}" : null,
                'description'      => $line->description,
                'debit'            => (float) $line->debit,
                'credit'           => (float) $line->credit,
            ];
        })->values();

        return [
            'id'                    => $entry->id,
            'entry_number'          => $entry->entry_number,
            'date'                  => $entry->date?->format('Y-m-d'),
            'branch_id'             => $entry->branch_id,
            'branch_name'           => $entry->branch?->name,
            'fiscal_year_name'      => $entry->fiscalYear?->name,
            'description'           => $entry->description,
            'status'                => $entry->status,
            'entry_subtype'         => $entry->entry_subtype,
            'journalable_type'      => $entry->journalable_type,
            'posted_at'             => $entry->posted_at?->format('Y-m-d H:i'),
            'created_by_name'       => $entry->createdBy?->name ?? '—',
            'posted_by_name'        => $entry->postedBy?->name,
            'reversed_entry_id'     => $entry->reversed_entry_id,
            'reversed_entry_number' => $entry->reversedEntry?->entry_number,
            'total_debit'           => (float) $this->journalService->scaledUnitsToDecimal($debitUnits),
            'total_credit'          => (float) $this->journalService->scaledUnitsToDecimal($creditUnits),
            'is_balanced'           => $debitUnits === $creditUnits && $debitUnits > 0,
            'lines'                 => $lines,
        ];
    }

    private function exportEntries($query, string $format, bool $openingOnly): StreamedResponse
    {
        $prefix = $openingOnly ? 'opening-balances' : 'journal-entries';
        $ext = $format === 'excel' ? 'xls' : 'csv';
        $filename = "{$prefix}-" . now()->format('Y-m-d') . ".{$ext}";

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['تاريخ القيد', 'الرقم المرجعي', 'الحالة', 'أضيفت بواسطة', 'الحسابات المدينة', 'مدين', 'الحسابات الدائنة', 'دائن', 'البيان']);

            $statusMap = ['draft' => 'مسودة', 'posted' => 'مرحّل', 'reversed' => 'معكوس'];

            $query->chunk(200, function ($entries) use ($out, $statusMap) {
                foreach ($entries as $entry) {
                    $row = $this->transformEntryRow($entry);
                    fputcsv($out, [
                        $this->sanitizeCsv($row['date']),
                        $this->sanitizeCsv($row['entry_number']),
                        $this->sanitizeCsv($statusMap[$row['status']] ?? $row['status']),
                        $this->sanitizeCsv($row['created_by_name']),
                        $this->sanitizeCsv($row['debit_accounts']),
                        $row['total_debit_decimal'],
                        $this->sanitizeCsv($row['credit_accounts']),
                        $row['total_credit_decimal'],
                        $this->sanitizeCsv($row['description'] ?? ''),
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => $format === 'excel' ? 'application/vnd.ms-excel; charset=UTF-8' : 'text/csv; charset=UTF-8',
        ]);
    }

    private function sanitizeCsv(?string $value): string
    {
        $val = (string) ($value ?? '');
        if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $val;
        }
        return $val;
    }
}
