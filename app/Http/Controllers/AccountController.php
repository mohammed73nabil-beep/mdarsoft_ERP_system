<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAccountRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Models\Account;
use App\Models\Branch;
use App\Services\JournalService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
    ) {}

    public function index(Request $request): Response|StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounts.view') || $user?->can('accounts.list.view'),
            403,
            'غير مصرح لك بعرض دليل الحسابات.'
        );

        $canViewAllBranches = (bool) ($user && $user->can('branches.view_all'));
        $selectedBranchId = $canViewAllBranches
            ? ($request->filled('branch_id') ? (int) $request->input('branch_id') : null)
            : ($user?->branch_id ? (int) $user->branch_id : -1);

        $accounts = Account::query()->orderBy('code')->get();
        $accountsById = $accounts->keyBy('id');

        // استخدام JournalService كمرجع محاسبي معتمد لحساب الأرصدة بدقة 4 منازل عشرية وعزل الفروع
        $directStats = $this->journalService->accountBalancesSummary($selectedBranchId);

        // معرفة الحسابات المرتبطة بقيود (على مستوى المؤسسة لحماية التعديل والحذف)
        $journalAccountCounts = Schema::hasTable('journal_lines')
            ? DB::table('journal_lines')
                ->selectRaw('account_id, COUNT(*) as cnt')
                ->groupBy('account_id')
                ->pluck('cnt', 'account_id')
                ->all()
            : [];

        $linkedAccountIds = $this->collectOperationalAccountIds();

        // بناء الشجرة الخماسية كاملة في الذاكرة دون استعلامات متكررة (Zero N+1)
        $groupedByParent = $accounts->groupBy(fn (Account $acc) => $acc->parent_id ? (int) $acc->parent_id : 0);
        $rolledTotals = [];
        $journalService = $this->journalService;

        $buildTree = function (int $parentId) use (
            &$buildTree,
            &$rolledTotals,
            $groupedByParent,
            $accountsById,
            $directStats,
            $journalAccountCounts,
            $linkedAccountIds,
            $journalService
        ): array {
            $nodes = [];
            foreach ($groupedByParent->get($parentId, collect()) as $account) {
                $children = $buildTree((int) $account->id);
                $direct = $directStats[(int) $account->id] ?? ['debit_units' => 0, 'credit_units' => 0];

                $debitUnits = $direct['debit_units'];
                $creditUnits = $direct['credit_units'];
                $hasJournalLines = isset($journalAccountCounts[$account->id]) && (int) $journalAccountCounts[$account->id] > 0;
                $hasSubtreeJournalLines = $hasJournalLines;

                foreach ($children as $child) {
                    $debitUnits += $child['_debit_units'];
                    $creditUnits += $child['_credit_units'];
                    if ($child['has_subtree_journal_lines']) {
                        $hasSubtreeJournalLines = true;
                    }
                }

                $netUnits = $debitUnits - $creditUnits;
                $naturalUnits = $account->nature === 'credit'
                    ? ($creditUnits - $debitUnits)
                    : $netUnits;

                $debitDecimal = $journalService->scaledUnitsToDecimal($debitUnits);
                $creditDecimal = $journalService->scaledUnitsToDecimal($creditUnits);
                $netDecimal = $journalService->scaledUnitsToDecimal($netUnits);
                $naturalDecimal = $journalService->scaledUnitsToDecimal($naturalUnits);

                $rolledTotals[(int) $account->id] = [
                    'debit_units'               => $debitUnits,
                    'credit_units'              => $creditUnits,
                    'natural_units'             => $naturalUnits,
                    'balance'                   => (float) $netDecimal,
                    'natural_balance'           => (float) $naturalDecimal,
                    'debit_total'               => (float) $debitDecimal,
                    'credit_total'              => (float) $creditDecimal,
                    'balance_decimal'           => $netDecimal,
                    'natural_balance_decimal'   => $naturalDecimal,
                    'debit_total_decimal'       => $debitDecimal,
                    'credit_total_decimal'      => $creditDecimal,
                    'children_count'            => count($children),
                    'has_subtree_journal_lines' => $hasSubtreeJournalLines,
                ];

                $parent = $account->parent_id ? $accountsById->get($account->parent_id) : null;
                $hasOperationalLinks = isset($linkedAccountIds[(int) $account->id]);
                $isSummary = (bool) ($account->is_header || $account->is_parent || count($children) > 0);

                $nodes[] = [
                    'id'                        => (int) $account->id,
                    'parent_id'                 => $account->parent_id ? (int) $account->parent_id : null,
                    'parent_code'               => $parent?->code,
                    'parent_name'               => $parent?->name_ar ?: $parent?->name,
                    'code'                      => $account->code,
                    'name'                      => $account->name,
                    'name_ar'                   => $account->name_ar ?: $account->name,
                    'name_en'                   => $account->name_en,
                    'type'                      => $account->type,
                    'nature'                    => $account->nature,
                    'level'                     => (int) $account->level,
                    'is_header'                 => $isSummary,
                    'is_parent'                 => $isSummary,
                    'is_system'                 => (bool) $account->is_system,
                    'is_active'                 => (bool) $account->is_active,
                    'description'               => $account->description,
                    'debit_total'               => (float) $debitDecimal,
                    'credit_total'              => (float) $creditDecimal,
                    'balance'                   => (float) $netDecimal,
                    'natural_balance'           => (float) $naturalDecimal,
                    'debit_total_decimal'       => $debitDecimal,
                    'credit_total_decimal'      => $creditDecimal,
                    'balance_decimal'           => $netDecimal,
                    'natural_balance_decimal'   => $naturalDecimal,
                    'children_count'            => count($children),
                    'has_journal_lines'         => $hasJournalLines,
                    'has_subtree_journal_lines' => $hasSubtreeJournalLines,
                    'has_operational_links'     => $hasOperationalLinks,
                    '_debit_units'              => $debitUnits,
                    '_credit_units'             => $creditUnits,
                    '_natural_units'            => $naturalUnits,
                    'children'                  => $children,
                ];
            }

            return $nodes;
        };

        $stripInternalFields = function (array $nodes) use (&$stripInternalFields): array {
            return array_map(function (array $node) use (&$stripInternalFields) {
                unset($node['_debit_units'], $node['_credit_units'], $node['_natural_units']);
                $node['children'] = $stripInternalFields($node['children']);

                return $node;
            }, $nodes);
        };

        $rootTreeRaw = $buildTree(0);

        // حساب الملخص المالي من وحدات الجذور الصحيحة (دون تراكم أخطاء float أو جمع مكرر)
        $rootSumUnits = ['asset' => 0, 'liability' => 0, 'equity' => 0, 'revenue' => 0, 'expense' => 0];
        foreach ($rootTreeRaw as $root) {
            if (array_key_exists($root['type'], $rootSumUnits)) {
                $rootSumUnits[$root['type']] += $root['_natural_units'];
            }
        }

        $accountsTree = $stripInternalFields($rootTreeRaw);

        $flatAccounts = $accounts->map(function (Account $account) use ($accountsById, $rolledTotals, $journalAccountCounts, $linkedAccountIds) {
            $totals = $rolledTotals[(int) $account->id] ?? [
                'balance'                   => 0.0,
                'natural_balance'           => 0.0,
                'debit_total'               => 0.0,
                'credit_total'              => 0.0,
                'balance_decimal'           => '0.0000',
                'natural_balance_decimal'   => '0.0000',
                'debit_total_decimal'       => '0.0000',
                'credit_total_decimal'      => '0.0000',
                'children_count'            => 0,
                'has_subtree_journal_lines' => false,
            ];
            $parent = $account->parent_id ? $accountsById->get($account->parent_id) : null;
            $hasJournalLines = isset($journalAccountCounts[$account->id]) && (int) $journalAccountCounts[$account->id] > 0;
            $hasOperationalLinks = isset($linkedAccountIds[(int) $account->id]);
            $isSummary = (bool) ($account->is_header || $account->is_parent || $totals['children_count'] > 0);

            return [
                'id'                        => (int) $account->id,
                'parent_id'                 => $account->parent_id ? (int) $account->parent_id : null,
                'parent_code'               => $parent?->code,
                'parent_name'               => $parent?->name_ar ?: $parent?->name,
                'code'                      => $account->code,
                'name'                      => $account->name,
                'name_ar'                   => $account->name_ar ?: $account->name,
                'name_en'                   => $account->name_en,
                'type'                      => $account->type,
                'nature'                    => $account->nature,
                'level'                     => (int) $account->level,
                'is_header'                 => $isSummary,
                'is_parent'                 => $isSummary,
                'is_system'                 => (bool) $account->is_system,
                'is_active'                 => (bool) $account->is_active,
                'description'               => $account->description,
                'debit_total'               => $totals['debit_total'],
                'credit_total'              => $totals['credit_total'],
                'balance'                   => $totals['balance'],
                'natural_balance'           => $totals['natural_balance'],
                'debit_total_decimal'       => $totals['debit_total_decimal'],
                'credit_total_decimal'      => $totals['credit_total_decimal'],
                'balance_decimal'           => $totals['balance_decimal'],
                'natural_balance_decimal'   => $totals['natural_balance_decimal'],
                'children_count'            => $totals['children_count'],
                'has_journal_lines'         => $hasJournalLines,
                'has_subtree_journal_lines' => $totals['has_subtree_journal_lines'],
                'has_operational_links'     => $hasOperationalLinks,
            ];
        })->values();

        if ($request->input('export') === 'csv') {
            return $this->exportCsv($request, $flatAccounts);
        }

        $metrics = [
            'assets'         => (float) $this->journalService->scaledUnitsToDecimal($rootSumUnits['asset']),
            'liabilities'    => (float) $this->journalService->scaledUnitsToDecimal($rootSumUnits['liability']),
            'equity'         => (float) $this->journalService->scaledUnitsToDecimal($rootSumUnits['equity']),
            'revenue'        => (float) $this->journalService->scaledUnitsToDecimal($rootSumUnits['revenue']),
            'expense'        => (float) $this->journalService->scaledUnitsToDecimal($rootSumUnits['expense']),
            'total_accounts' => $flatAccounts->count(),
            'header_count'   => $flatAccounts->where('is_header', true)->count(),
            'leaf_count'     => $flatAccounts->where('is_header', false)->count(),
            'active_count'   => $flatAccounts->where('is_active', true)->count(),
        ];

        $canMutate = (bool) ($user && ($user->can('accounts.view') || $user->can('accounting.view')));

        return Inertia::render('Accounts/Index', [
            'accountsTree' => $accountsTree,
            'flatAccounts' => $flatAccounts,
            'metrics'      => $metrics,
            'branches'     => $canViewAllBranches
                ? Branch::query()->where('is_active', true)->orderBy('id')->get(['id', 'name'])
                : [],
            'filters'      => [
                'search'    => (string) $request->input('search', ''),
                'type'      => (string) $request->input('type', 'all'),
                'is_active' => (string) $request->input('is_active', 'all'),
                'branch_id' => $selectedBranchId > 0 ? (string) $selectedBranchId : '',
            ],
            'ledgerRoute'  => Route::has('accounting.ledger')
                ? route('accounting.ledger', [], false)
                : null,
            'can'          => [
                'create'            => $canMutate,
                'edit'              => $canMutate,
                'delete'            => $canMutate,
                'toggle_active'     => $canMutate,
                'view_all_branches' => $canViewAllBranches,
            ],
        ]);
    }

    public function store(StoreAccountRequest $request): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('accounts.view') || $request->user()?->can('accounting.view'),
            403,
            'غير مصرح لك بإضافة حساب.'
        );

        $validated = $request->validated();

        $level = 1;
        if (!empty($validated['parent_id'])) {
            $parent = Account::find($validated['parent_id']);
            if ($parent) {
                $level = $parent->level + 1;
                $validated['type'] = $parent->type;
                $validated['nature'] = $validated['nature'] ?? $parent->nature;
            }
        }

        $validated['nature'] = $validated['nature']
            ?? (in_array($validated['type'], ['asset', 'expense'], true) ? 'debit' : 'credit');
        $isSummary = (bool) (($validated['is_header'] ?? false) || ($validated['is_parent'] ?? false));
        $validated['is_header'] = $isSummary;
        $validated['is_parent'] = $isSummary;
        $validated['level'] = $level;
        $validated['is_active'] = $validated['is_active'] ?? true;

        try {
            DB::transaction(fn () => Account::create($validated));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', 'تم إضافة الحساب المحاسبي بنجاح.');
    }

    public function update(UpdateAccountRequest $request, Account $account): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('accounts.view') || $request->user()?->can('accounting.view'),
            403,
            'غير مصرح لك بتعديل حساب.'
        );

        $validated = $request->validated();

        if (!empty($validated['parent_id'])) {
            $parent = Account::find($validated['parent_id']);
            if ($parent) {
                $validated['level'] = $parent->level + 1;
                $validated['type'] = $parent->type;
            }
        } else {
            $validated['parent_id'] = null;
            $validated['level'] = 1;
        }

        if (array_key_exists('is_header', $validated) || array_key_exists('is_parent', $validated)) {
            $isSummary = (bool) (($validated['is_header'] ?? false) || ($validated['is_parent'] ?? false));
            $validated['is_header'] = $isSummary;
            $validated['is_parent'] = $isSummary;
        }

        try {
            DB::transaction(fn () => $account->update($validated));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', 'تم تحديث بيانات الحساب المحاسبي بنجاح.');
    }

    public function toggleActive(Request $request, Account $account): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('accounts.view') || $request->user()?->can('accounting.view'),
            403,
            'غير مصرح لك بتغيير حالة الحساب.'
        );

        try {
            DB::transaction(fn () => $account->update(['is_active' => ! $account->is_active]));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        $msg = $account->is_active ? 'تم تفعيل الحساب بنجاح.' : 'تم تعطيل الحساب بنجاح.';

        return redirect()->back()->with('success', $msg);
    }

    public function destroy(Account $account): RedirectResponse
    {
        abort_unless(
            request()->user()?->can('accounts.view') || request()->user()?->can('accounting.view'),
            403,
            'غير مصرح لك بحذف حساب.'
        );

        try {
            DB::transaction(fn () => $account->delete());
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        } catch (QueryException $e) {
            return redirect()->back()->withErrors(['error' => 'لا يمكن حذف هذا الحساب لارتباطه بسجلات مالية أو تشغيلية قائمة.']);
        }

        return redirect()->back()->with('success', 'تم حذف الحساب المحاسبي بنجاح.');
    }

    private function collectOperationalAccountIds(): array
    {
        $ids = [];
        foreach (['treasuries', 'bank_accounts', 'payment_methods', 'taxes'] as $table) {
            if (Schema::hasTable($table)) {
                foreach (DB::table($table)->whereNotNull('account_id')->pluck('account_id') as $accId) {
                    $ids[(int) $accId] = true;
                }
            }
        }

        if (Schema::hasTable('products')) {
            $prodRows = DB::table('products')
                ->where(fn ($q) => $q
                    ->whereNotNull('income_account_id')
                    ->orWhereNotNull('cogs_account_id')
                    ->orWhereNotNull('inventory_account_id')
                )
                ->get(['income_account_id', 'cogs_account_id', 'inventory_account_id']);

            foreach ($prodRows as $row) {
                if ($row->income_account_id) {
                    $ids[(int) $row->income_account_id] = true;
                }
                if ($row->cogs_account_id) {
                    $ids[(int) $row->cogs_account_id] = true;
                }
                if ($row->inventory_account_id) {
                    $ids[(int) $row->inventory_account_id] = true;
                }
            }
        }

        return $ids;
    }

    private function exportCsv(Request $request, $flatAccounts): StreamedResponse
    {
        $search = mb_strtolower(trim((string) $request->input('search', '')));
        $type = (string) $request->input('type', 'all');
        $isActive = (string) $request->input('is_active', 'all');

        $filtered = $flatAccounts->filter(function (array $row) use ($search, $type, $isActive) {
            if ($type !== '' && $type !== 'all' && $row['type'] !== $type) {
                return false;
            }
            if ($isActive === '1' && ! $row['is_active']) {
                return false;
            }
            if ($isActive === '0' && $row['is_active']) {
                return false;
            }
            if ($search !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    $row['code'] ?? '',
                    $row['name_ar'] ?? '',
                    $row['name_en'] ?? '',
                    $row['name'] ?? '',
                ]));
                if (! str_contains($haystack, $search)) {
                    return false;
                }
            }

            return true;
        });

        $typeLabels = [
            'asset'     => 'أصول',
            'liability' => 'خصوم',
            'equity'    => 'حقوق ملكية',
            'revenue'   => 'إيرادات',
            'expense'   => 'مصروفات',
        ];

        $filename = 'chart_of_accounts_' . date('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($filtered, $typeLabels) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'كود الحساب',
                'اسم الحساب (عربي)',
                'اسم الحساب (إنجليزي)',
                'الحساب الأب',
                'المستوى',
                'النوع',
                'الطبيعة',
                'التصنيف',
                'إجمالي المدين',
                'إجمالي الدائن',
                'الرصيد',
                'الحالة',
            ]);

            foreach ($filtered as $row) {
                $classLabel = $row['is_header']
                    ? 'رئيسي تجميعي'
                    : ($row['is_system'] ? 'فرعي نظامي' : 'فرعي');

                fputcsv($handle, [
                    $this->sanitizeCsvCell($row['code']),
                    $this->sanitizeCsvCell($row['name_ar']),
                    $this->sanitizeCsvCell($row['name_en'] ?? ''),
                    $this->sanitizeCsvCell($row['parent_code'] ? "{$row['parent_code']} - {$row['parent_name']}" : '—'),
                    $row['level'],
                    $this->sanitizeCsvCell($typeLabels[$row['type']] ?? $row['type']),
                    $row['nature'] === 'debit' ? 'مدين' : 'دائن',
                    $classLabel,
                    $row['debit_total_decimal'] ?? number_format((float) $row['debit_total'], 4, '.', ''),
                    $row['credit_total_decimal'] ?? number_format((float) $row['credit_total'], 4, '.', ''),
                    $row['natural_balance_decimal'] ?? number_format((float) $row['natural_balance'], 4, '.', ''),
                    $row['is_active'] ? 'نشط' : 'معطل',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function sanitizeCsvCell(mixed $val): string
    {
        $str = (string) ($val ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }
}
