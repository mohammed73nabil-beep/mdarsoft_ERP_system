<?php

namespace App\Http\Controllers;

use App\Exceptions\ClosedFiscalYearException;
use App\Exceptions\MissingAccountException;
use App\Http\Requests\StoreAccountRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Models\Account;
use App\Models\Branch;
use App\Models\FiscalYear;
use App\Services\AccountingService;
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
        private readonly AccountingService $accountingService,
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

        $existingTables = $this->existingTables(['journal_lines', 'treasuries', 'bank_accounts', 'payment_methods', 'taxes', 'products']);

        // معرفة الحسابات المرتبطة بقيود (على مستوى المؤسسة لحماية التعديل والحذف)
        $journalAccountCounts = isset($existingTables['journal_lines'])
            ? DB::table('journal_lines')
                ->selectRaw('account_id, COUNT(*) as cnt')
                ->groupBy('account_id')
                ->pluck('cnt', 'account_id')
                ->all()
            : [];

        $linkedAccountIds = $this->collectOperationalAccountIds($existingTables);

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
                    'sub_account_type'          => $account->sub_account_type,
                    'account_detail'            => $account->account_detail,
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
                'sub_account_type'          => $account->sub_account_type,
                'account_detail'            => $account->account_detail,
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
                'create'            => (bool) ($user && $user->can('accounts.create')),
                'edit'              => (bool) ($user && $user->can('accounts.edit')),
                'delete'            => (bool) ($user && $user->can('accounts.delete')),
                'toggle_active'     => (bool) ($user && $user->can('accounts.edit')),
                'view_all_branches' => $canViewAllBranches,
            ],
        ]);
    }

    public function store(StoreAccountRequest $request): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('accounts.create'),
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

        $openingBalance = round((float) ($validated['opening_balance'] ?? 0), 4);
        $openingBalanceType = $validated['opening_balance_type'] ?? $validated['nature'];
        $asOfDate = $validated['as_of_date'] ?? now()->toDateString();
        $requestedBranchId = isset($validated['branch_id']) ? (int) $validated['branch_id'] : null;
        unset($validated['opening_balance'], $validated['opening_balance_type'], $validated['as_of_date'], $validated['branch_id']);

        try {
            DB::transaction(function () use ($validated, $openingBalance, $openingBalanceType, $asOfDate, $requestedBranchId, $request) {
                $account = Account::create($validated);

                if ($openingBalance > 0) {
                    $user = $request->user();
                    $canViewAllBranches = (bool) ($user && $user->can('branches.view_all'));
                    $branchId = $canViewAllBranches && $requestedBranchId
                        ? $requestedBranchId
                        : ($user?->branch_id ? (int) $user->branch_id : (int) Branch::query()->where('is_active', true)->orderBy('id')->value('id'));

                    if (!$branchId) {
                        throw new DomainException('يجب تحديد الفرع لتسجيل الرصيد الافتتاحي.');
                    }

                    $fiscalYear = FiscalYear::query()
                        ->where('start_date', '<=', $asOfDate)
                        ->where('end_date', '>=', $asOfDate)
                        ->orderByDesc('id')
                        ->first()
                        ?? FiscalYear::query()->where('status', 'open')->orderByDesc('id')->first();

                    if (!$fiscalYear || $fiscalYear->isClosed()) {
                        throw new ClosedFiscalYearException();
                    }

                    $this->accountingService->postAccountOpeningBalance(
                        account: $account,
                        amount: $openingBalance,
                        balanceType: $openingBalanceType,
                        branchId: $branchId,
                        fiscalYearId: $fiscalYear->id,
                        date: $asOfDate,
                    );
                }
            });
        } catch (ClosedFiscalYearException|MissingAccountException|DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', 'تم إضافة الحساب المحاسبي بنجاح.');
    }

    public function update(UpdateAccountRequest $request, Account $account): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('accounts.edit'),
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
            $request->user()?->can('accounts.edit'),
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
            request()->user()?->can('accounts.delete'),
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

    /**
     * Batch-check table existence in a single query to avoid repeated information_schema queries.
     *
     * @param  array<int, string>  $tables
     * @return array<string, int|string>
     */
    private function existingTables(array $tables): array
    {
        return DB::table('information_schema.tables')
            ->whereRaw('table_schema = schema()')
            ->whereIn('table_name', $tables)
            ->pluck('table_name')
            ->flip()
            ->all();
    }

    private function collectOperationalAccountIds(?array $existingTables = null): array
    {
        $existingTables ??= $this->existingTables(['treasuries', 'bank_accounts', 'payment_methods', 'taxes', 'products']);

        $ids = [];
        foreach (['treasuries', 'bank_accounts', 'payment_methods', 'taxes'] as $table) {
            if (isset($existingTables[$table])) {
                foreach (DB::table($table)->whereNotNull('account_id')->pluck('account_id') as $accId) {
                    $ids[(int) $accId] = true;
                }
            }
        }

        if (isset($existingTables['products'])) {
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

    public function collectedInvoices(Request $request): Response|StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounts.collected_invoices.view') || $user?->can('accounts.view'),
            403,
            'غير مصرح لك بعرض الفواتير المحصلة.'
        );

        $canViewAllBranches = (bool) ($user && $user->can('branches.view_all'));
        $selectedBranchId = $canViewAllBranches
            ? ($request->filled('branch_id') ? (int) $request->input('branch_id') : null)
            : ($user?->branch_id ? (int) $user->branch_id : -1);

        $baseQuery = \App\Models\SaleOrder::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)
            ->where('paid_amount', '>', 0)
            ->whereNotIn('status', ['cancelled', 'draft']);

        if ($selectedBranchId === -1) {
            $baseQuery->whereRaw('1 = 0');
        } elseif ($selectedBranchId !== null && $selectedBranchId > 0) {
            $baseQuery->where('branch_id', $selectedBranchId);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $baseQuery->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('contact', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('payment_status') && in_array($request->input('payment_status'), ['paid', 'partial'], true)) {
            $baseQuery->where('payment_status', $request->input('payment_status'));
        }

        if ($request->filled('date_from')) {
            $baseQuery->whereDate('date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $baseQuery->whereDate('date', '<=', $request->input('date_to'));
        }

        if ($request->query('export') === 'csv') {
            $exportRows = (clone $baseQuery)
                ->with(['contact:id,name', 'branch:id,name', 'payments.paymentMethod:id,name'])
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            return response()->streamDownload(function () use ($exportRows) {
                $handle = fopen('php://output', 'w');
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, ['رقم الفاتورة', 'التاريخ', 'العميل', 'الفرع', 'الإجمالي', 'المحصّل', 'المتبقي', 'حالة الدفع', 'طرق الدفع']);

                foreach ($exportRows as $inv) {
                    $total = round((float) $inv->total_amount, 2);
                    $paid = round((float) $inv->paid_amount, 2);
                    $rem = round(max(0, $total - $paid), 2);
                    $methods = $inv->payments->pluck('paymentMethod.name')->filter()->unique()->implode('، ') ?: '—';
                    fputcsv($handle, [
                        $this->sanitizeCsvCell($inv->order_number),
                        is_string($inv->date) ? $inv->date : $inv->date?->format('Y-m-d'),
                        $this->sanitizeCsvCell($inv->contact?->name ?? 'عميل نقدي عام'),
                        $this->sanitizeCsvCell($inv->branch?->name ?? '—'),
                        number_format($total, 2, '.', ''),
                        number_format($paid, 2, '.', ''),
                        number_format($rem, 2, '.', ''),
                        $inv->payment_status === 'paid' ? 'محصلة بالكامل' : 'محصلة جزئياً',
                        $this->sanitizeCsvCell($methods),
                    ]);
                }

                fclose($handle);
            }, 'collected_invoices_' . now()->format('Y-m-d') . '.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $agg = (clone $baseQuery)
            ->selectRaw('
                COUNT(*) as invoices_count,
                COALESCE(SUM(total_amount), 0) as sum_total,
                COALESCE(SUM(paid_amount), 0) as sum_paid,
                COALESCE(SUM(GREATEST(total_amount - paid_amount, 0)), 0) as sum_remaining
            ')
            ->first();

        $perPage = min(max((int) $request->input('per_page', 25), 10), 100);
        $paginator = (clone $baseQuery)
            ->with(['contact:id,name,phone', 'branch:id,name', 'payments.paymentMethod:id,name'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(function ($inv) {
                $total = round((float) $inv->total_amount, 2);
                $paid = round((float) $inv->paid_amount, 2);
                return [
                    'id'               => $inv->id,
                    'order_number'     => $inv->order_number,
                    'date'             => is_string($inv->date) ? $inv->date : $inv->date?->format('Y-m-d'),
                    'customer_name'    => $inv->contact?->name ?? 'عميل نقدي عام',
                    'branch_name'      => $inv->branch?->name ?? '—',
                    'total_amount'     => $total,
                    'paid_amount'      => $paid,
                    'remaining_amount' => round(max(0, $total - $paid), 2),
                    'payment_status'   => $inv->payment_status,
                    'payment_methods'  => $inv->payments->pluck('paymentMethod.name')->filter()->unique()->implode('، ') ?: '—',
                ];
            });

        return Inertia::render('Accounts/CollectedInvoices', [
            'invoices' => $paginator,
            'summary'  => [
                'invoices_count'   => (int) ($agg->invoices_count ?? 0),
                'total_amount'     => round((float) ($agg->sum_total ?? 0), 2),
                'paid_amount'      => round((float) ($agg->sum_paid ?? 0), 2),
                'remaining_amount' => round((float) ($agg->sum_remaining ?? 0), 2),
            ],
            'branches' => $canViewAllBranches
                ? Branch::query()->where('is_active', true)->orderBy('id')->get(['id', 'name'])
                : [],
            'filters'  => [
                'search'         => (string) $request->input('search', ''),
                'branch_id'      => $selectedBranchId && $selectedBranchId > 0 ? (string) $selectedBranchId : '',
                'payment_status' => (string) $request->input('payment_status', ''),
                'date_from'      => (string) $request->input('date_from', ''),
                'date_to'        => (string) $request->input('date_to', ''),
                'per_page'       => $perPage,
            ],
            'can'      => [
                'view_all_branches' => $canViewAllBranches,
            ],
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
