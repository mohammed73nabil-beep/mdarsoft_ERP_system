<?php

namespace App\Http\Controllers;

use App\Exceptions\ClosedFiscalYearException;
use App\Exceptions\MissingAccountException;
use App\Http\Requests\ExecuteCheckActionRequest;
use App\Http\Requests\StoreCheckRequest;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Check;
use App\Models\CheckTransaction;
use App\Models\Contact;
use App\Models\CostCenter;
use App\Models\FiscalYear;
use App\Models\Scopes\BranchScope;
use App\Models\Treasury;
use App\Services\CheckService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CheckController extends Controller
{
    public function __construct(
        protected CheckService $checkService,
    ) {}

    public function report(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('general_accounts.checks_report.view') || $user?->can('general_accounts.checks_transactions.view'),
            403,
            'غير مصرح لك بعرض تقارير الشيكات.'
        );

        $query = $this->scopedChecksQuery($user, $request);

        $allCount = (clone $query)->count();
        $issuedCount = (clone $query)->where('type', Check::TYPE_ISSUED)->count();
        $receivedCount = (clone $query)->where('type', Check::TYPE_RECEIVED)->count();
        $underCollectionCount = (clone $query)->whereIn('status', [Check::STATUS_PENDING, Check::STATUS_DEPOSITED])->count();
        $totalValue = (float) (clone $query)->sum('amount');

        $checks = $query->paginate(20)->withQueryString();

        return Inertia::render('GeneralLedger/Checks/Report', [
            'checks' => $checks,
            'metrics' => [
                'all_count'              => $allCount,
                'issued_count'           => $issuedCount,
                'received_count'         => $receivedCount,
                'under_collection_count' => $underCollectionCount,
                'total_value'            => round($totalValue, 4),
            ],
            'filters' => $request->only(['type', 'status', 'issue_date_from', 'issue_date_to', 'due_date_from', 'due_date_to', 'search', 'branch_id']),
            'branches' => $this->accessibleBranches($user),
            'can' => [
                'create_received' => (bool) $user->can('general_accounts.received_check_create.view'),
                'create_issued'   => (bool) $user->can('general_accounts.issued_check_create.view'),
                'transactions'    => (bool) $user->can('general_accounts.checks_transactions.view'),
                'print'           => (bool) ($user->can('checks.print') || $user->can('general_accounts.checks_report.view')),
                'view_all_branches' => (bool) $user->can('branches.view_all'),
            ],
        ]);
    }

    public function createReceived(Request $request): Response
    {
        abort_unless($request->user()?->can('general_accounts.received_check_create.view'), 403, 'غير مصرح لك بإنشاء شيك وارد.');

        return $this->renderCreateForm($request, Check::TYPE_RECEIVED);
    }

    public function createIssued(Request $request): Response
    {
        abort_unless($request->user()?->can('general_accounts.issued_check_create.view'), 403, 'غير مصرح لك بإنشاء شيك صادر.');

        return $this->renderCreateForm($request, Check::TYPE_ISSUED);
    }

    public function store(StoreCheckRequest $request): RedirectResponse
    {
        try {
            $check = $this->checkService->create($request->validated());
        } catch (ClosedFiscalYearException | MissingAccountException | DomainException $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('general_accounts.checks.show', $check->id)
            ->with('success', "تم تسجيل الشيك رقم {$check->check_number} ({$check->document_number}) بنجاح.");
    }

    public function show(Request $request, int $check): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('general_accounts.checks_report.view')
            || $user?->can('general_accounts.checks_transactions.view')
            || $user?->can('general_accounts.checks_transactions_report.view'),
            403,
            'غير مصرح لك بعرض تفاصيل الشيك.'
        );

        $check = Check::withoutGlobalScope(BranchScope::class)->findOrFail($check);
        $this->assertBranchAccess($user, (int) $check->branch_id);

        $check->load([
            'branch:id,name',
            'fiscalYear:id,name,status',
            'bankAccount:id,bank_name,account_number',
            'contact:id,name,type',
            'contraAccount:id,code,name,name_ar',
            'checksAccount:id,code,name,name_ar',
            'costCenter:id,code,name',
            'creator:id,name',
            'transactions' => fn ($q) => $q->with([
                'treasury:id,name',
                'bankAccount:id,bank_name,account_number',
                'targetAccount:id,code,name,name_ar',
                'contact:id,name',
                'creator:id,name',
            ])->orderBy('id'),
            'journalEntries' => fn ($q) => $q->with([
                'lines' => fn ($lq) => $lq->with('account:id,code,name,name_ar')->orderBy('id'),
            ])->orderBy('id'),
        ]);

        return Inertia::render('GeneralLedger/Checks/Show', [
            'check' => $check,
            'can' => [
                'execute' => (bool) ($user->can('checks.execute') || $user->can('general_accounts.checks_transactions.view')),
                'cancel'  => (bool) ($user->can('checks.cancel') || $user->can('checks.execute') || $user->can('general_accounts.checks_transactions.view')),
                'print'   => (bool) ($user->can('checks.print') || $user->can('general_accounts.checks_report.view')),
            ],
        ]);
    }

    public function transactions(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('general_accounts.checks_transactions.view'), 403, 'غير مصرح لك بعرض حركة الشيكات.');

        $query = $this->scopedChecksQuery($user, $request)
            ->whereIn('status', [Check::STATUS_PENDING, Check::STATUS_DEPOSITED]);

        $receivedCount = (clone $query)->where('type', Check::TYPE_RECEIVED)->count();
        $issuedCount = (clone $query)->where('type', Check::TYPE_ISSUED)->count();

        $checks = $query->paginate(20)->withQueryString();

        $canViewAllBranches = (bool) $user->can('branches.view_all');
        $treasuriesQuery = Treasury::query()->where('is_active', true)->select('id', 'branch_id', 'name')->orderBy('name');
        $banksQuery = BankAccount::query()->where('is_active', true)->select('id', 'branch_id', 'bank_name', 'account_number')->orderBy('bank_name');

        if (! $canViewAllBranches) {
            if ($user->branch_id) {
                $treasuriesQuery->where('branch_id', $user->branch_id);
                $banksQuery->where('branch_id', $user->branch_id);
            } else {
                $treasuriesQuery->whereRaw('1 = 0');
                $banksQuery->whereRaw('1 = 0');
            }
        }

        return Inertia::render('GeneralLedger/Checks/Transactions', [
            'checks' => $checks,
            'counts' => [
                'received' => $receivedCount,
                'issued'   => $issuedCount,
            ],
            'treasuries' => $treasuriesQuery->get(),
            'bankAccounts' => $banksQuery->get(),
            'accounts' => Account::query()
                ->where('is_active', true)
                ->where('is_header', false)
                ->where('is_parent', false)
                ->doesntHave('children')
                ->select('id', 'code', 'name', 'name_ar')
                ->orderBy('code')
                ->get(),
            'contacts' => Contact::query()->select('id', 'name', 'type')->where('is_active', true)->orderBy('name')->get(),
            'filters' => $request->only(['type', 'status', 'search', 'issue_date_from', 'issue_date_to']),
            'can' => [
                'execute' => (bool) ($user->can('checks.execute') || $user->can('general_accounts.checks_transactions.view')),
                'cancel'  => (bool) ($user->can('checks.cancel') || $user->can('checks.execute') || $user->can('general_accounts.checks_transactions.view')),
            ],
        ]);
    }

    public function executeAction(ExecuteCheckActionRequest $request, int $check): RedirectResponse
    {
        $check = Check::withoutGlobalScope(BranchScope::class)->findOrFail($check);
        $this->assertBranchAccess($request->user(), (int) $check->branch_id);

        try {
            $tx = $this->checkService->executeAction($check, $request->validated());
        } catch (ClosedFiscalYearException | MissingAccountException | DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return back()->with('success', "تم تنفيذ الإجراء ({$tx->action}) على الشيك رقم {$check->check_number} بنجاح.");
    }

    public function transactionsReport(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('general_accounts.checks_transactions_report.view'), 403, 'غير مصرح لك بعرض تقرير حركة الشيكات.');

        $canViewAllBranches = (bool) $user->can('branches.view_all');

        $query = CheckTransaction::query()
            ->with([
                'check:id,document_number,type,check_number,bank_name,date,due_date,amount,status,branch_id,contact_id',
                'check.contact:id,name,type',
                'treasury:id,name',
                'bankAccount:id,bank_name,account_number',
                'targetAccount:id,code,name,name_ar',
                'contact:id,name',
                'creator:id,name',
            ])
            ->whereHas('check', function ($q) use ($user, $canViewAllBranches, $request) {
                if (! $canViewAllBranches) {
                    if ($user->branch_id) {
                        $q->where('branch_id', $user->branch_id);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                } elseif ($request->filled('branch_id')) {
                    $q->where('branch_id', (int) $request->input('branch_id'));
                }

                if ($request->filled('type') && in_array($request->input('type'), Check::TYPES, true)) {
                    $q->where('type', $request->input('type'));
                }
            })
            ->orderByDesc('date')
            ->orderByDesc('id');

        if ($request->filled('action') && in_array($request->input('action'), CheckTransaction::ACTIONS, true)) {
            $query->where('action', $request->input('action'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->input('date_to'));
        }

        $activeTxQuery = (clone $query)->where('is_reverted', false)->where('action', '!=', CheckTransaction::ACTION_RETURN);
        $distinctCheckIds = (clone $activeTxQuery)->pluck('check_id')->unique();
        $processedChecks = Check::withoutGlobalScope(BranchScope::class)->whereIn('id', $distinctCheckIds);

        $summary = [
            'total_checks'   => $distinctCheckIds->count(),
            'received_count' => (clone $processedChecks)->where('type', Check::TYPE_RECEIVED)->count(),
            'issued_count'   => (clone $processedChecks)->where('type', Check::TYPE_ISSUED)->count(),
            'total_value'    => round((float) (clone $processedChecks)->sum('amount'), 4),
        ];

        $transactions = $query->paginate(20)->withQueryString();

        $treasuriesQuery = Treasury::query()->where('is_active', true)->select('id', 'branch_id', 'name')->orderBy('name');
        $banksQuery = BankAccount::query()->where('is_active', true)->select('id', 'branch_id', 'bank_name', 'account_number')->orderBy('bank_name');
        if (! $canViewAllBranches && $user->branch_id) {
            $treasuriesQuery->where('branch_id', $user->branch_id);
            $banksQuery->where('branch_id', $user->branch_id);
        }

        return Inertia::render('GeneralLedger/Checks/TransactionsReport', [
            'transactions' => $transactions,
            'summary'      => $summary,
            'treasuries'   => $treasuriesQuery->get(),
            'bankAccounts' => $banksQuery->get(),
            'accounts'     => Account::query()
                ->where('is_active', true)
                ->where('is_header', false)
                ->where('is_parent', false)
                ->doesntHave('children')
                ->select('id', 'code', 'name', 'name_ar')
                ->orderBy('code')
                ->get(),
            'contacts'     => Contact::query()->select('id', 'name', 'type')->where('is_active', true)->orderBy('name')->get(),
            'filters'      => $request->only(['type', 'action', 'date_from', 'date_to', 'branch_id']),
            'can' => [
                'edit_action' => (bool) ($user->can('checks.edit_action') || $user->can('general_accounts.checks_transactions_report.view')),
                'print'       => (bool) ($user->can('checks.print') || $user->can('general_accounts.checks_transactions_report.view')),
            ],
        ]);
    }

    public function revertTransaction(Request $request, int $transaction): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('checks.edit_action') || $user?->can('general_accounts.checks_transactions_report.view'),
            403,
            'غير مصرح لك بإعادة حركة الشيك.'
        );

        $tx = CheckTransaction::with('check')->findOrFail($transaction);
        $this->assertBranchAccess($user, (int) $tx->check->branch_id);

        try {
            $this->checkService->revertTransaction($tx, $request->input('notes'));
        } catch (ClosedFiscalYearException | DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return back()->with('success', "تمت إعادة حركة الشيك رقم {$tx->check->check_number} وعكس قيدها المحاسبي.");
    }

    public function editTransaction(ExecuteCheckActionRequest $request, int $transaction): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('checks.edit_action') || $user?->can('general_accounts.checks_transactions_report.view'),
            403,
            'غير مصرح لك بتعديل حركة الشيك.'
        );

        $tx = CheckTransaction::with('check')->findOrFail($transaction);
        $this->assertBranchAccess($user, (int) $tx->check->branch_id);

        try {
            $this->checkService->editTransaction($tx, $request->validated());
        } catch (ClosedFiscalYearException | MissingAccountException | DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return back()->with('success', "تم تعديل إجراء الشيك رقم {$tx->check->check_number} بنجاح.");
    }

    public function print(Request $request, int $check): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('checks.print') || $user?->can('general_accounts.checks_report.view'),
            403,
            'غير مصرح لك بطباعة الشيك.'
        );

        $check = Check::withoutGlobalScope(BranchScope::class)->findOrFail($check);
        $this->assertBranchAccess($user, (int) $check->branch_id);

        $check->load([
            'branch:id,name',
            'fiscalYear:id,name',
            'bankAccount:id,bank_name,account_number',
            'contact:id,name,type',
            'contraAccount:id,code,name,name_ar',
            'checksAccount:id,code,name,name_ar',
            'costCenter:id,code,name',
            'creator:id,name',
        ]);

        return Inertia::render('GeneralLedger/Checks/Print', [
            'check' => $check,
            'business' => Business::query()->select('id', 'name', 'tax_number', 'phone', 'address', 'logo')->first(),
        ]);
    }

    private function renderCreateForm(Request $request, string $type): Response
    {
        $user = $request->user();
        $canViewAllBranches = (bool) $user->can('branches.view_all');

        $banksQuery = BankAccount::query()->where('is_active', true)->select('id', 'branch_id', 'bank_name', 'account_number')->orderBy('bank_name');
        if (! $canViewAllBranches) {
            if ($user->branch_id) {
                $banksQuery->where('branch_id', $user->branch_id);
            } else {
                $banksQuery->whereRaw('1 = 0');
            }
        }

        $branches = $this->accessibleBranches($user);
        $fiscalYears = FiscalYear::query()->where('status', 'open')->select('id', 'name', 'start_date', 'end_date', 'status')->orderByDesc('start_date')->get();
        $contactsQuery = Contact::query()->where('is_active', true)->select('id', 'name', 'type')->orderBy('name');
        if ($type === Check::TYPE_RECEIVED) {
            $contactsQuery->whereIn('type', ['customer', 'both']);
        } else {
            $contactsQuery->whereIn('type', ['supplier', 'both']);
        }

        $existingCount = Check::query()->where('type', $type)->count();

        return Inertia::render('GeneralLedger/Checks/Form', [
            'type'                => $type,
            'existingCount'       => $existingCount,
            'contacts'            => $contactsQuery->get(),
            'accounts'            => Account::query()
                ->where('is_active', true)
                ->where('is_header', false)
                ->where('is_parent', false)
                ->doesntHave('children')
                ->select('id', 'code', 'name', 'name_ar')
                ->orderBy('code')
                ->get(),
            'bankAccounts'        => $banksQuery->get(),
            'costCenters'         => CostCenter::query()->where('is_active', true)->select('id', 'code', 'name')->orderBy('code')->get(),
            'branches'            => $branches,
            'fiscalYears'         => $fiscalYears,
            'defaultBranchId'     => $user->branch_id ?: ($branches->first()->id ?? null),
            'defaultFiscalYearId' => $fiscalYears->first()->id ?? null,
            'can'                 => ['view_all_branches' => $canViewAllBranches],
        ]);
    }

    private function scopedChecksQuery($user, Request $request)
    {
        $canViewAllBranches = (bool) $user->can('branches.view_all');

        $query = Check::query()
            ->with([
                'branch:id,name',
                'bankAccount:id,bank_name,account_number',
                'contact:id,name,type',
                'contraAccount:id,code,name,name_ar',
                'costCenter:id,code,name',
                'creator:id,name',
            ])
            ->orderByDesc('date')
            ->orderByDesc('id');

        if (! $canViewAllBranches) {
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->input('branch_id'));
        }

        if ($request->filled('type') && in_array($request->input('type'), Check::TYPES, true)) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('status') && in_array($request->input('status'), Check::STATUSES, true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('issue_date_from')) {
            $query->whereDate('date', '>=', $request->input('issue_date_from'));
        }

        if ($request->filled('issue_date_to')) {
            $query->whereDate('date', '<=', $request->input('issue_date_to'));
        }

        if ($request->filled('due_date_from')) {
            $query->whereDate('due_date', '>=', $request->input('due_date_from'));
        }

        if ($request->filled('due_date_to')) {
            $query->whereDate('due_date', '<=', $request->input('due_date_to'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('check_number', 'like', "%{$search}%")
                    ->orWhere('document_number', 'like', "%{$search}%")
                    ->orWhere('bank_name', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    private function accessibleBranches($user)
    {
        return $user->can('branches.view_all')
            ? Branch::query()->select('id', 'name')->where('is_active', true)->orderBy('name')->get()
            : Branch::query()->select('id', 'name')->whereKey($user->branch_id ?: 0)->get();
    }

    private function assertBranchAccess($user, int $branchId): void
    {
        if (! $user->can('branches.view_all') && (int) $user->branch_id !== $branchId) {
            abort(403, 'غير مصرح لك بالوصول إلى شيكات فرع آخر.');
        }
    }
}
