<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Branch;
use App\Models\FinancialStatementItem;
use App\Services\FinancialReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class FinancialReportController extends Controller
{
    public function __construct(
        private readonly FinancialReportService $reportService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorizeReport($request);

        return Inertia::render('Accounting/Reports/Index', [
            'can' => [
                'builder' => (bool) ($request->user()?->can('accounting.reports.builder') || $request->user()?->can('accounting.view')),
            ],
        ]);
    }

    public function ledger(Request $request): Response
    {
        $this->authorizeReport($request);
        [$canViewAllBranches, $selectedBranchId] = $this->resolveBranch($request);

        $accounts = Account::query()->orderBy('code')->get(['id', 'code', 'name', 'name_ar', 'type', 'is_header']);
        $accountId = $request->filled('account_id') ? (int) $request->input('account_id') : ($accounts->firstWhere('is_header', false)?->id ?? null);
        $dateFrom = $request->input('date_from', now()->startOfYear()->toDateString());
        $dateTo = $request->input('date_to', now()->toDateString());

        $report = $accountId
            ? $this->reportService->generalLedger($accountId, $dateFrom, $dateTo, $selectedBranchId)
            : null;

        return Inertia::render('Accounting/Reports/Ledger', [
            'report'   => $report,
            'accounts' => $accounts,
            'branches' => $this->branchesList($canViewAllBranches),
            'filters'  => [
                'account_id' => $accountId ? (string) $accountId : '',
                'date_from'  => $dateFrom,
                'date_to'    => $dateTo,
                'branch_id'  => $selectedBranchId && $selectedBranchId > 0 ? (string) $selectedBranchId : '',
            ],
            'can' => ['view_all_branches' => $canViewAllBranches],
        ]);
    }

    public function trialBalance(Request $request): Response
    {
        $this->authorizeReport($request, ['accounts.trial_balance.view', 'accounts.view']);
        [$canViewAllBranches, $selectedBranchId] = $this->resolveBranch($request);

        $dateFrom = $request->input('date_from', now()->startOfYear()->toDateString());
        $dateTo = $request->input('date_to', now()->toDateString());
        $maxLevel = $request->filled('max_level') ? (int) $request->input('max_level') : null;
        $accountType = (string) $request->input('account_type', 'all');

        $report = $this->reportService->trialBalance($dateFrom, $dateTo, $selectedBranchId, $maxLevel, $accountType);

        return Inertia::render('Accounting/Reports/TrialBalance', [
            'report'   => $report,
            'branches' => $this->branchesList($canViewAllBranches),
            'filters'  => [
                'date_from'    => $dateFrom,
                'date_to'      => $dateTo,
                'branch_id'    => $selectedBranchId && $selectedBranchId > 0 ? (string) $selectedBranchId : '',
                'max_level'    => $maxLevel ? (string) $maxLevel : '',
                'account_type' => $accountType,
            ],
            'can' => ['view_all_branches' => $canViewAllBranches],
        ]);
    }

    public function incomeStatement(Request $request): Response
    {
        $this->authorizeReport($request);
        [$canViewAllBranches, $selectedBranchId] = $this->resolveBranch($request);

        $dateFrom = $request->input('date_from', now()->startOfYear()->toDateString());
        $dateTo = $request->input('date_to', now()->toDateString());

        $report = $this->reportService->incomeStatement($dateFrom, $dateTo, $selectedBranchId);

        return Inertia::render('Accounting/Reports/IncomeStatement', [
            'report'   => $report,
            'branches' => $this->branchesList($canViewAllBranches),
            'filters'  => [
                'date_from' => $dateFrom,
                'date_to'   => $dateTo,
                'branch_id' => $selectedBranchId && $selectedBranchId > 0 ? (string) $selectedBranchId : '',
            ],
            'can' => [
                'view_all_branches' => $canViewAllBranches,
                'builder'           => (bool) ($request->user()?->can('accounting.reports.builder') || $request->user()?->can('accounting.view')),
            ],
        ]);
    }

    public function balanceSheet(Request $request): Response
    {
        $this->authorizeReport($request);
        [$canViewAllBranches, $selectedBranchId] = $this->resolveBranch($request);

        $asOf = $request->input('as_of', now()->toDateString());
        $report = $this->reportService->balanceSheet($asOf, $selectedBranchId);

        return Inertia::render('Accounting/Reports/BalanceSheet', [
            'report'   => $report,
            'branches' => $this->branchesList($canViewAllBranches),
            'filters'  => [
                'as_of'     => $asOf,
                'branch_id' => $selectedBranchId && $selectedBranchId > 0 ? (string) $selectedBranchId : '',
            ],
            'can' => ['view_all_branches' => $canViewAllBranches],
        ]);
    }

    public function cashFlow(Request $request): Response
    {
        $this->authorizeReport($request, ['accounts.cash_flow.view', 'accounts.view']);
        [$canViewAllBranches, $selectedBranchId] = $this->resolveBranch($request);

        $dateFrom = $request->input('date_from', now()->startOfYear()->toDateString());
        $dateTo = $request->input('date_to', now()->toDateString());
        $report = $this->reportService->cashFlow($dateFrom, $dateTo, $selectedBranchId);

        return Inertia::render('Accounting/Reports/CashFlow', [
            'report'   => $report,
            'branches' => $this->branchesList($canViewAllBranches),
            'filters'  => [
                'date_from' => $dateFrom,
                'date_to'   => $dateTo,
                'branch_id' => $selectedBranchId && $selectedBranchId > 0 ? (string) $selectedBranchId : '',
            ],
            'can' => ['view_all_branches' => $canViewAllBranches],
        ]);
    }

    public function builder(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.reports.builder') || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بتعديل باني القوائم المالية.'
        );

        $statementType = $request->input('statement_type', 'income_statement');
        if (!in_array($statementType, ['income_statement', 'balance_sheet'], true)) {
            $statementType = 'income_statement';
        }

        $items = FinancialStatementItem::query()
            ->where('statement_type', $statementType)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $accounts = Account::query()
            ->where('is_header', false)
            ->where('is_parent', false)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'name_ar', 'type']);

        return Inertia::render('Accounting/Reports/Builder', [
            'statementType' => $statementType,
            'items'         => $items,
            'accounts'      => $accounts,
        ]);
    }

    public function saveBuilder(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.reports.builder') || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بحفظ باني القوائم المالية.'
        );

        $validated = $request->validate([
            'statement_type'        => ['required', 'in:income_statement,balance_sheet'],
            'items'                 => ['required', 'array', 'min:1'],
            'items.*.name'          => ['required', 'string', 'max:150'],
            'items.*.item_type'     => ['required', 'in:accounts,formula'],
            'items.*.account_ids'   => ['nullable', 'array'],
            'items.*.account_ids.*' => ['integer', 'exists:accounts,id'],
            'items.*.formula_json'  => ['nullable', 'array'],
        ]);

        // Prevent duplicate account_id and header/parent accounts across items in the same statement
        $seenAccounts = [];
        $allIds = [];
        foreach ($validated['items'] as $item) {
            if ($item['item_type'] === 'accounts') {
                foreach ($item['account_ids'] ?? [] as $accId) {
                    $allIds[] = (int) $accId;
                }
            }
        }
        $accountsMap = !empty($allIds)
            ? Account::whereIn('id', array_unique($allIds))->withCount('children')->get()->keyBy('id')
            : collect();

        foreach ($validated['items'] as $idx => $item) {
            if ($item['item_type'] === 'accounts') {
                foreach ($item['account_ids'] ?? [] as $accId) {
                    $accId = (int) $accId;
                    $acc = $accountsMap->get($accId);
                    if (!$acc || $acc->is_header || $acc->is_parent || $acc->children_count > 0) {
                        return redirect()->back()->withErrors([
                            'error' => 'لا يمكن ربط حساب تجميعي أو رئيسي في باني القوائم المالية لمنع تكرار الاحتساب.',
                        ]);
                    }
                    if (isset($seenAccounts[$accId])) {
                        return redirect()->back()->withErrors([
                            'error' => 'لا يمكن تكرار الحساب نفسه في أكثر من بند داخل نفس القائمة المالية.',
                        ]);
                    }
                    $seenAccounts[$accId] = $idx;
                }
            }
        }

        DB::transaction(function () use ($validated) {
            FinancialStatementItem::where('statement_type', $validated['statement_type'])->delete();

            $createdIds = [];
            foreach ($validated['items'] as $order => $item) {
                $formula = [];
                if ($item['item_type'] === 'formula') {
                    foreach ($item['formula_json'] ?? [] as $part) {
                        $refIndex = (int) ($part['ref_index'] ?? -1);
                        if (isset($createdIds[$refIndex])) {
                            $formula[] = [
                                'item_id'  => $createdIds[$refIndex],
                                'operator' => ($part['operator'] ?? '+') === '-' ? '-' : '+',
                            ];
                        }
                    }
                }

                $created = FinancialStatementItem::create([
                    'statement_type' => $validated['statement_type'],
                    'name'           => $item['name'],
                    'item_type'      => $item['item_type'],
                    'account_ids'    => $item['item_type'] === 'accounts' ? array_values(array_unique(array_map('intval', $item['account_ids'] ?? []))) : null,
                    'formula_json'   => $item['item_type'] === 'formula' ? $formula : null,
                    'sort_order'     => $order + 1,
                ]);
                $createdIds[$order] = $created->id;
            }
        });

        return redirect()->back()->with('success', 'تم حفظ بنود القائمة المالية بنجاح.');
    }

    private function authorizeReport(Request $request, array $extraPermissions = []): void
    {
        $user = $request->user();
        $allowed = $user && ($user->can('accounting.reports.view') || $user->can('accounting.view'));
        if (! $allowed && $user) {
            foreach ($extraPermissions as $perm) {
                if ($user->can($perm)) {
                    $allowed = true;
                    break;
                }
            }
        }

        abort_unless($allowed, 403, 'غير مصرح لك بعرض التقارير المحاسبية.');
    }

    private function resolveBranch(Request $request): array
    {
        $user = $request->user();
        $canViewAllBranches = (bool) ($user && $user->can('branches.view_all'));
        $selectedBranchId = $canViewAllBranches
            ? ($request->filled('branch_id') ? (int) $request->input('branch_id') : null)
            : ($user?->branch_id ? (int) $user->branch_id : -1);

        return [$canViewAllBranches, $selectedBranchId];
    }

    private function branchesList(bool $canViewAllBranches)
    {
        return $canViewAllBranches
            ? Branch::query()->where('is_active', true)->orderBy('id')->get(['id', 'name'])
            : [];
    }
}
