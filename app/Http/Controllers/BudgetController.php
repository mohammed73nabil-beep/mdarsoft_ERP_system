<?php

namespace App\Http\Controllers;

use App\Exceptions\ClosedFiscalYearException;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Budget;
use App\Models\FiscalYear;
use App\Services\BudgetService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BudgetController extends Controller
{
    public function __construct(
        private readonly BudgetService $budgetService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.budgets.view') || $user?->can('accounts.budget.view') || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بعرض الميزانية التقديرية.'
        );

        $canViewAllBranches = (bool) ($user && $user->can('branches.view_all'));
        $selectedBranchId = $canViewAllBranches
            ? ($request->filled('branch_id') ? (int) $request->input('branch_id') : null)
            : ($user?->branch_id ? (int) $user->branch_id : -1);

        $query = Budget::query()
            ->with(['branch:id,name', 'fiscalYear:id,name', 'creator:id,name'])
            ->withSum('lines as planned_total', 'planned_amount');

        if ($selectedBranchId === -1) {
            $query->whereRaw('1 = 0');
        } elseif ($selectedBranchId !== null && $selectedBranchId > 0) {
            $query->where('branch_id', $selectedBranchId);
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where('name', 'like', "%{$s}%");
        }

        $budgets = $query->orderByDesc('id')->paginate(25)->withQueryString();

        return Inertia::render('Accounting/Budgets/Index', [
            'budgets'  => $budgets,
            'branches' => $canViewAllBranches ? Branch::where('is_active', true)->orderBy('id')->get(['id', 'name']) : [],
            'filters'  => [
                'search'    => (string) $request->input('search', ''),
                'status'    => (string) $request->input('status', 'all'),
                'branch_id' => $selectedBranchId && $selectedBranchId > 0 ? (string) $selectedBranchId : '',
            ],
            'can' => [
                'create'            => (bool) $user?->can('accounting.budgets.create'),
                'edit'              => (bool) $user?->can('accounting.budgets.edit'),
                'approve'           => (bool) $user?->can('accounting.budgets.approve'),
                'delete'            => (bool) $user?->can('accounting.budgets.delete'),
                'view_all_branches' => $canViewAllBranches,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.budgets.create'),
            403,
            'غير مصرح لك بإنشاء ميزانية.'
        );

        return Inertia::render('Accounting/Budgets/Form', [
            ...$this->formDeps($request),
            'mode'   => 'create',
            'budget' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.budgets.create'),
            403,
            'غير مصرح لك بإنشاء ميزانية.'
        );

        $validated = $this->validatePayload($request);
        $this->assertTargetBranchAllowed($user, (int) $validated['branch_id']);

        try {
            $budget = $this->budgetService->create($validated, $validated['lines']);
        } catch (ClosedFiscalYearException|DomainException $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage() ?: 'لا يمكن تنفيذ العملية في سنة مالية مغلقة.']);
        }

        return redirect()->route('accounting.budgets.show', $budget->id)->with('success', 'تم إنشاء الميزانية التقديرية بنجاح.');
    }

    public function show(Request $request, Budget $budget): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.budgets.view') || $user?->can('accounts.budget.view') || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بعرض الميزانية.'
        );
        $this->assertBranchAccess($user, $budget);

        $comparison = $this->budgetService->compare($budget);

        return Inertia::render('Accounting/Budgets/Show', [
            'budget'     => $budget,
            'comparison' => $comparison,
            'can'        => [
                'edit'    => (bool) $user?->can('accounting.budgets.edit'),
                'approve' => (bool) $user?->can('accounting.budgets.approve'),
                'delete'  => (bool) $user?->can('accounting.budgets.delete'),
            ],
        ]);
    }

    public function edit(Request $request, Budget $budget): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.budgets.edit'),
            403,
            'غير مصرح لك بتعديل الميزانية.'
        );
        $this->assertBranchAccess($user, $budget);

        if ($budget->status === 'approved') {
            return redirect()->route('accounting.budgets.show', $budget->id)->withErrors(['error' => 'لا يمكن تعديل ميزانية معتمدة.']);
        }

        $budget->load('lines');

        return Inertia::render('Accounting/Budgets/Form', [
            ...$this->formDeps($request),
            'mode'   => 'edit',
            'budget' => $budget,
        ]);
    }

    public function update(Request $request, Budget $budget): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.budgets.edit'),
            403,
            'غير مصرح لك بتعديل الميزانية.'
        );
        $this->assertBranchAccess($user, $budget);

        if ($budget->status === 'approved') {
            return redirect()->back()->withErrors(['error' => 'لا يمكن تعديل ميزانية معتمدة.']);
        }

        $validated = $this->validatePayload($request);
        $this->assertTargetBranchAllowed($user, (int) $validated['branch_id']);

        try {
            $this->budgetService->updateDraft($budget, $validated, $validated['lines']);
        } catch (ClosedFiscalYearException|DomainException $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage() ?: 'لا يمكن تنفيذ العملية في سنة مالية مغلقة.']);
        }

        return redirect()->route('accounting.budgets.show', $budget->id)->with('success', 'تم تحديث الميزانية التقديرية بنجاح.');
    }

    public function approve(Request $request, Budget $budget): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.budgets.approve'),
            403,
            'غير مصرح لك باعتماد الميزانية.'
        );
        $this->assertBranchAccess($user, $budget);

        try {
            $this->budgetService->approve($budget, $user?->id);
        } catch (ClosedFiscalYearException|DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage() ?: 'لا يمكن تنفيذ العملية في سنة مالية مغلقة.']);
        }

        return redirect()->route('accounting.budgets.show', $budget->id)->with('success', 'تم اعتماد الميزانية التقديرية بنجاح.');
    }

    public function destroy(Request $request, Budget $budget): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.budgets.delete'),
            403,
            'غير مصرح لك بحذف الميزانية.'
        );
        $this->assertBranchAccess($user, $budget);

        try {
            $this->budgetService->deleteDraft($budget);
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->route('accounting.budgets')->with('success', 'تم حذف مسودة الميزانية بنجاح.');
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'name'                   => ['required', 'string', 'max:150'],
            'branch_id'              => ['required', 'integer', 'exists:branches,id'],
            'fiscal_year_id'         => ['required', 'integer', 'exists:fiscal_years,id'],
            'period_type'            => ['required', 'in:annual,quarterly,monthly'],
            'start_date'             => ['required', 'date'],
            'end_date'               => ['required', 'date'],
            'notes'                  => ['nullable', 'string'],
            'lines'                  => ['required', 'array', 'min:1'],
            'lines.*.account_id'     => ['required', 'integer', 'exists:accounts,id'],
            'lines.*.planned_amount' => ['required', 'numeric', 'min:0'],
            'lines.*.notes'          => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function assertTargetBranchAllowed($user, int $targetBranchId): void
    {
        if (!$user?->can('branches.view_all')) {
            if (!$user?->branch_id || $targetBranchId !== (int) $user->branch_id) {
                abort(403, 'غير مصرح لك بإنشاء أو نقل ميزانية لفرع آخر.');
            }
        }
    }

    private function assertBranchAccess($user, Budget $budget): void
    {
        if ($user && !$user->can('branches.view_all')) {
            if (!$user->branch_id || (int) $budget->branch_id !== (int) $user->branch_id) {
                abort(403, 'غير مصرح لك بالوصول لميزانية فرع آخر.');
            }
        }
    }

    private function formDeps(Request $request): array
    {
        $user = $request->user();
        $canViewAllBranches = (bool) ($user && $user->can('branches.view_all'));

        return [
            'accounts'           => Account::where('is_active', true)->where('is_header', false)->where('is_parent', false)->whereDoesntHave('children')->orderBy('code')->get(['id', 'code', 'name', 'name_ar', 'type']),
            'branches'           => $canViewAllBranches ? Branch::where('is_active', true)->orderBy('id')->get(['id', 'name']) : Branch::whereKey($user?->branch_id)->get(['id', 'name']),
            'fiscalYears'        => FiscalYear::where('status', 'open')->orderByDesc('id')->get(['id', 'name', 'start_date', 'end_date']),
            'defaultBranchId'    => $user?->branch_id ? (int) $user->branch_id : null,
            'canViewAllBranches' => $canViewAllBranches,
        ];
    }
}
