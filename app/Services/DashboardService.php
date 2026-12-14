<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Branch;
use App\Models\Contact;
use App\Models\DamagedStock;
use App\Models\FiscalYear;
use App\Models\InventoryTransfer;
use App\Models\JournalEntry;
use App\Models\OpeningStock;
use App\Models\PosSession;
use App\Models\PurchaseOrder;
use App\Models\PurchasePayment;
use App\Models\PurchaseRequest;
use App\Models\PurchaseReturn;
use App\Models\Quotation;
use App\Models\SaleDraft;
use App\Models\SaleOrder;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\SaleReturnPayment;
use App\Models\Shipment;
use App\Models\StockAdjustment;
use App\Models\StockBalance;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\AccountCodes;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public const CACHE_VERSION_KEY = 'dashboard_cache_version';
    public const CACHE_TTL_SECONDS = 180;

    public static function bumpCacheVersion(): void
    {
        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        Cache::forever(self::CACHE_VERSION_KEY, $version + 1);
    }

    /**
     * بناء كافة بيانات اللوحة الرئيسية وفق الدور والصلاحيات والفرع والفترة الزمنية
     */
    public function build(Request $request, ?User $user): array
    {
        $abilities = $this->resolveAbilities($user);
        $context   = $this->resolveContext($request, $user, $abilities['view_all_branches']);

        // اختصارات الموديولات الستة الأصلية (محافظة على عقد AuditScreenshotFixesTest)
        $modules = $this->resolveModules($user);

        // الاختصارات التشغيلية السريعة الذكية (6-8 مسارات حقيقية فقط)
        $quickActions = $this->resolveQuickActions($user, $abilities['is_admin']);

        // الفروع المتاحة للاختيار في شريط السياق
        $branches = $abilities['view_all_branches']
            ? Branch::where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : ($user?->branch_id ? Branch::where('id', $user->branch_id)->get(['id', 'name']) : collect());

        $cacheKey = $this->makeCacheKey($user, $abilities, $context);
        $forceRefresh = $request->boolean('refresh') || app()->runningUnitTests();

        $computePayload = function () use ($user, $abilities, $context) {
            $stats = null;
            if ($abilities['view_finance']) {
                $stats = $this->computeFinancialStats($user, $abilities, $context);
            }

            $operationalStats = null;
            if (! $abilities['view_finance']) {
                $operationalStats = $this->computeOperationalStats($user, $abilities, $context);
            }

            $recentAccounts = null;
            if ($abilities['view_accounts']) {
                $recentAccounts = Account::where('is_active', true)
                    ->where('is_header', false)
                    ->orderBy('code')
                    ->take(6)
                    ->get(['id', 'code', 'name', 'type', 'nature', 'is_active']);
            }

            $charts = $this->computeCharts($user, $abilities, $context);
            $dues = $this->computeDues($user, $abilities, $context);
            $alerts = $this->computeAlerts($user, $abilities, $context);
            $pending = $this->computePendingOperations($user, $abilities, $context);

            return [
                'stats'            => $stats,
                'operationalStats' => $operationalStats,
                'recentAccounts'   => $recentAccounts,
                'charts'           => $charts,
                'dues'             => $dues,
                'alerts'           => $alerts,
                'pending'          => $pending,
            ];
        };

        $cached = $forceRefresh
            ? tap($computePayload(), fn ($data) => Cache::put($cacheKey, $data, self::CACHE_TTL_SECONDS))
            : Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, $computePayload);

        return [
            ...$cached,
            'modules'      => $modules,
            'quickActions' => $quickActions,
            'branches'     => $branches->values()->all(),
            'filters'      => [
                'period'    => $context['period'],
                'date_from' => $context['date_from'],
                'date_to'   => $context['date_to'],
                'branch_id' => $context['selected_branch_id'] ? (string) $context['selected_branch_id'] : '',
            ],
            'meta'         => [
                'generated_at'    => now()->format('Y-m-d H:i'),
                'fiscal_year'     => $context['fiscal_year'] ? [
                    'id'   => $context['fiscal_year']->id,
                    'name' => $context['fiscal_year']->name,
                ] : null,
                'currency'        => 'ر.س',
            ],
            'abilities'    => $abilities,
        ];
    }

    protected function resolveAbilities(?User $user): array
    {
        $isAdmin = (bool) ($user && ($user->hasRole('admin') || $user->hasRole('مدير النظام')));

        $canViewFinance = (bool) ($user && (
            $user->can('accounting.view')
            || $user->can('reports.profit_loss.view')
            || $user->can('accounts.view')
            || $user->can('general_accounts.view')
        ));

        $canViewAccounts  = (bool) ($user && $user->can('accounts.view'));
        $canCreateJournal = (bool) ($user && ($user->can('accounting.view') || $user->can('journal.create')));
        $canViewAllBranches = (bool) ($user && ($isAdmin || $user->can('branches.view_all')));

        $canViewAllSales = (bool) ($user && ($isAdmin || $user->can('sales.all.view') || $canViewFinance));
        $canViewOwnSales = (bool) ($user && $user->can('sales.own.view'));

        $canViewAllPurchases = (bool) ($user && ($isAdmin || $user->can('purchases.list.view') || $canViewFinance));
        $canViewOwnPurchases = (bool) ($user && $user->can('purchases.own.view'));

        $canViewInventory = (bool) ($user && ($isAdmin || $user->can('inventory.view') || $user->can('products.view') || $user->can('purchases.create')));
        $canViewCost      = (bool) ($user && ($isAdmin || $user->can('inventory.view_cost')));
        $canViewShipments = (bool) ($user && ($isAdmin || $user->can('sales.shipments.view') || $canViewAllSales));
        $canViewVisits    = (bool) ($user && ($isAdmin || $user->can('contacts.upcoming_visits_report.view') || $user->can('contacts.customers.view') || $canViewFinance));
        $canViewPurchaseRequests = (bool) ($user && ($isAdmin || $user->can('purchases.order_request.view') || $canViewAllPurchases));

        return [
            'is_admin'                 => $isAdmin,
            'view_finance'             => $canViewFinance,
            'view_accounts'            => $canViewAccounts,
            'create_journal'           => $canCreateJournal,
            'view_all_branches'        => $canViewAllBranches,
            'view_all_sales'           => $canViewAllSales,
            'view_own_sales'           => $canViewOwnSales,
            'view_sales'               => $canViewAllSales || $canViewOwnSales,
            'view_all_purchases'       => $canViewAllPurchases,
            'view_own_purchases'       => $canViewOwnPurchases,
            'view_purchases'           => $canViewAllPurchases || $canViewOwnPurchases,
            'view_inventory'           => $canViewInventory,
            'view_cost'                => $canViewCost,
            'view_shipments'           => $canViewShipments,
            'view_visits'              => $canViewVisits,
            'view_purchase_requests'   => $canViewPurchaseRequests,
        ];
    }

    protected function resolveContext(Request $request, ?User $user, bool $canViewAllBranches): array
    {
        $today = Carbon::today();
        $fiscalYear = FiscalYear::where('status', 'open')->latest('id')->first()
            ?? FiscalYear::latest('id')->first();

        $period = (string) $request->input('period', 'month');
        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');

        if ($dateFrom && $dateTo) {
            $period = 'custom';
            try {
                $from = Carbon::parse($dateFrom)->toDateString();
                $to   = Carbon::parse($dateTo)->toDateString();
            } catch (\Throwable) {
                $period = 'month';
                $from = $today->copy()->startOfMonth()->toDateString();
                $to   = $today->toDateString();
            }
        } else {
            switch ($period) {
                case 'today':
                    $from = $today->toDateString();
                    $to   = $today->toDateString();
                    break;
                case 'week':
                    $from = $today->copy()->startOfWeek(Carbon::SATURDAY)->toDateString();
                    $to   = $today->toDateString();
                    break;
                case 'quarter':
                    $from = $today->copy()->startOfQuarter()->toDateString();
                    $to   = $today->toDateString();
                    break;
                case 'year':
                    $from = $fiscalYear?->start_date?->toDateString() ?? $today->copy()->startOfYear()->toDateString();
                    $to   = $fiscalYear?->end_date?->toDateString() ?? $today->toDateString();
                    break;
                case 'month':
                default:
                    $period = 'month';
                    $from = $today->copy()->startOfMonth()->toDateString();
                    $to   = $today->toDateString();
                    break;
            }
        }

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        // تحديد نطاق الفروع بصرامة
        $requestedBranchId = $request->input('branch_id') ? (int) $request->input('branch_id') : null;
        $selectedBranchId  = null;
        $allowedBranchIds  = null; // null = جميع الفروع لمن يملك branches.view_all دون فلترة فرع

        if ($canViewAllBranches) {
            if ($requestedBranchId && Branch::where('id', $requestedBranchId)->exists()) {
                $selectedBranchId = $requestedBranchId;
                $allowedBranchIds = [$requestedBranchId];
            }
        } else {
            if ($user?->branch_id) {
                $selectedBranchId = (int) $user->branch_id;
                $allowedBranchIds = [(int) $user->branch_id];
            } else {
                $allowedBranchIds = [-1];
            }
        }

        return [
            'today'              => $today->toDateString(),
            'period'             => $period,
            'date_from'          => $from,
            'date_to'            => $to,
            'fiscal_year'        => $fiscalYear,
            'selected_branch_id' => $selectedBranchId,
            'allowed_branch_ids' => $allowedBranchIds,
        ];
    }

    protected function resolveModules(?User $user): array
    {
        $allModules = [
            ['key' => 'sales',      'title' => 'المبيعات',          'link' => '/sales',      'permission' => 'sales.view',      'color' => 'from-[#1E6CB6] to-[#15528A]'],
            ['key' => 'purchases',  'title' => 'المشتريات',         'link' => '/purchases',  'permission' => 'purchases.view',  'color' => 'from-[#6366F1] to-[#4F46E5]'],
            ['key' => 'inventory',  'title' => 'المخازن',           'link' => '/inventory',  'permission' => 'inventory.view',  'color' => 'from-[#10B981] to-[#059669]'],
            ['key' => 'accounts',   'title' => 'الحسابات والشجرة',  'link' => '/accounts',   'permission' => 'accounts.view',   'color' => 'from-[#0284C7] to-[#0369A1]'],
            ['key' => 'accounting', 'title' => 'القيود والمحاسبة',  'link' => '/accounting', 'permission' => 'accounting.view', 'color' => 'from-[#8B5CF6] to-[#7C3AED]'],
            ['key' => 'products',   'title' => 'المنتجات',          'link' => '/products',   'permission' => 'products.view',   'color' => 'from-[#F97316] to-[#EA580C]'],
        ];

        return array_values(array_filter(
            $allModules,
            fn (array $m) => $user && $user->can($m['permission'])
        ));
    }

    protected function resolveQuickActions(?User $user, bool $isAdmin): array
    {
        if (! $user) {
            return [];
        }

        $candidates = [
            ['key' => 'pos',             'label' => 'نقطة البيع (POS)',    'href' => '/sales/pos',                      'perms' => ['sales.pos.view'],                          'tone' => 'orange'],
            ['key' => 'sale_create',     'label' => 'فاتورة بيع جديدة',    'href' => '/sales/create',                   'perms' => ['sales.create.view'],                       'tone' => 'blue'],
            ['key' => 'sales_list',      'label' => 'سجل المبيعات',        'href' => '/sales/all',                      'perms' => ['sales.all.view', 'sales.own.view'],        'tone' => 'slate'],
            ['key' => 'purchase_create', 'label' => 'فاتورة شراء جديدة',   'href' => '/purchases/create',               'perms' => ['purchases.create', 'purchases.create.view'], 'tone' => 'amber'],
            ['key' => 'product_create',  'label' => 'إضافة منتج',          'href' => '/products/create',                'perms' => ['products.create'],                         'tone' => 'emerald'],
            ['key' => 'customers',       'label' => 'العملاء',             'href' => '/contacts/customers',             'perms' => ['contacts.customers.view'],                 'tone' => 'cyan'],
            ['key' => 'visits',          'label' => 'الزيارات القادمة',    'href' => '/contacts/reports/upcoming-visits', 'perms' => ['contacts.upcoming_visits_report.view'],  'tone' => 'indigo'],
            ['key' => 'stock_summary',   'label' => 'ملخص المخزون',        'href' => '/inventory/reports/summary',      'perms' => ['inventory.summary.view', 'inventory.view'], 'tone' => 'teal'],
            ['key' => 'accounts_tree',   'label' => 'دليل الحسابات',       'href' => '/accounts',                       'perms' => ['accounts.view'],                           'tone' => 'navy'],
        ];

        $allowed = [];
        foreach ($candidates as $item) {
            $hasPerm = $isAdmin;
            if (! $hasPerm) {
                foreach ($item['perms'] as $p) {
                    if ($user->can($p)) {
                        $hasPerm = true;
                        break;
                    }
                }
            }
            if ($hasPerm) {
                $allowed[] = [
                    'key'   => $item['key'],
                    'label' => $item['label'],
                    'href'  => $item['href'],
                    'tone'  => $item['tone'],
                ];
            }
            if (count($allowed) >= 8) {
                break;
            }
        }

        return $allowed;
    }

    protected function makeCacheKey(?User $user, array $abilities, array $context): string
    {
        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        $branchKey = $context['allowed_branch_ids'] === null
            ? 'all'
            : implode('_', $context['allowed_branch_ids']);
        $userKey = ($abilities['view_all_sales'] && $abilities['view_all_purchases'])
            ? 'all'
            : 'u' . ($user?->id ?? 0);
        $permSig = md5(json_encode([
            $abilities['view_finance'],
            $abilities['view_accounts'],
            $abilities['view_cost'],
            $abilities['view_sales'],
            $abilities['view_purchases'],
            $abilities['view_inventory'],
            $abilities['view_shipments'],
            $abilities['view_visits'],
        ]));

        return "dash:v{$version}:{$permSig}:b_{$branchKey}:{$userKey}:{$context['date_from']}:{$context['date_to']}";
    }

    protected function applyBranchFilter($query, array $context, string $column = 'branch_id'): void
    {
        if ($context['allowed_branch_ids'] !== null) {
            $query->whereIn($column, $context['allowed_branch_ids']);
        }
    }

    /**
     * 1. المؤشرات المالية للمدير والمحاسب
     */
    protected function computeFinancialStats(?User $user, array $abilities, array $context): array
    {
        $from  = $context['date_from'];
        $to    = $context['date_to'];
        $today = $context['today'];

        // صافي المبيعات بدون ضريبة + مبيعات اليوم (في استعلام مدمج على sale_orders)
        $salesQuery = SaleOrder::query()->where('status', '!=', 'cancelled');
        $this->applyBranchFilter($salesQuery, $context);
        if (! $abilities['view_all_sales'] && $abilities['view_own_sales']) {
            $salesQuery->where('user_id', $user->id);
        }

        $salesPeriodAgg = (clone $salesQuery)
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->selectRaw('COALESCE(SUM(total_amount - tax_amount), 0) as net_excl_tax, COALESCE(SUM(total_amount), 0) as gross_incl_tax, COUNT(*) as orders_count')
            ->first();

        $salesTodayAgg = (clone $salesQuery)
            ->whereDate('date', '=', $today)
            ->selectRaw('COALESCE(SUM(total_amount - tax_amount), 0) as net_excl_tax, COUNT(*) as orders_count')
            ->first();

        $saleReturnsQuery = SaleReturn::query()->where('status', 'confirmed');
        $this->applyBranchFilter($saleReturnsQuery, $context);
        if (! $abilities['view_all_sales'] && $abilities['view_own_sales']) {
            $saleReturnsQuery->where('user_id', $user->id);
        }
        $saleReturnsExclTax = (float) $saleReturnsQuery
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->selectRaw('COALESCE(SUM(total_amount - tax_amount), 0) as total')
            ->value('total');

        $netSales = round((float) ($salesPeriodAgg->net_excl_tax ?? 0) - $saleReturnsExclTax, 2);
        $todaySales = round((float) ($salesTodayAgg->net_excl_tax ?? 0), 2);
        $todaySalesCount = (int) ($salesTodayAgg->orders_count ?? 0);
        $periodSalesCount = (int) ($salesPeriodAgg->orders_count ?? 0);

        // صافي المشتريات المستلمة (received/completed) + عداد بانتظار الاستلام (confirmed)
        $purchaseQuery = PurchaseOrder::query();
        $this->applyBranchFilter($purchaseQuery, $context);
        if (! $abilities['view_all_purchases'] && $abilities['view_own_purchases']) {
            $purchaseQuery->where('user_id', $user->id);
        }

        $receivedPurchasesExclTax = (float) (clone $purchaseQuery)
            ->whereIn('status', ['received', 'completed'])
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->selectRaw('COALESCE(SUM(total_amount - tax_amount), 0) as total')
            ->value('total');

        $pendingReceiptCount = (int) (clone $purchaseQuery)
            ->where('status', 'confirmed')
            ->count();

        $purchaseReturnsQuery = PurchaseReturn::query()->where('status', 'confirmed');
        $this->applyBranchFilter($purchaseReturnsQuery, $context);
        $purchaseReturnsExclTax = (float) $purchaseReturnsQuery
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->selectRaw('COALESCE(SUM(total_amount - tax_amount), 0) as total')
            ->value('total');

        $netPurchases = round($receivedPurchasesExclTax - $purchaseReturnsExclTax, 2);

        // أرصدة GL (السيولة 1111/1121/1131 حتى date_to، ومجمل الربح 4100 - 5100 ضمن الفترة)
        $journalService = app(JournalService::class);
        $liquidCodes = [AccountCodes::CASH, AccountCodes::BANK, AccountCodes::NETWORK];
        $liquidQuery = DB::table('journal_lines as jl')
            ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
            ->join('accounts as a', 'a.id', '=', 'jl.account_id')
            ->whereIn('je.status', ['posted', 'reversed'])
            ->whereIn('a.code', $liquidCodes)
            ->whereDate('je.date', '<=', $to);
        $journalService->excludeYearOpeningEntries($liquidQuery, 'je');
        if ($context['allowed_branch_ids'] !== null) {
            $liquidQuery->whereIn('je.branch_id', $context['allowed_branch_ids']);
        }
        $liquidAgg = $liquidQuery
            ->selectRaw('COALESCE(SUM(jl.debit - jl.credit), 0) as balance')
            ->first();
        $cashBankBalance = round((float) ($liquidAgg->balance ?? 0), 2);

        // حساب 4100 (إيراد المبيعات) و 5100 (تكلفة البضاعة المباعة) من القيود المرحلة خلال الفترة
        $glPeriodQuery = DB::table('journal_lines as jl')
            ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
            ->join('accounts as a', 'a.id', '=', 'jl.account_id')
            ->whereIn('je.status', ['posted', 'reversed'])
            ->whereIn('a.code', [AccountCodes::SALES_REVENUE, AccountCodes::COGS])
            ->whereDate('je.date', '>=', $from)
            ->whereDate('je.date', '<=', $to);
        $journalService->excludeClosingAndYearOpeningEntries($glPeriodQuery, 'je');
        if ($context['allowed_branch_ids'] !== null) {
            $glPeriodQuery->whereIn('je.branch_id', $context['allowed_branch_ids']);
        }
        $glPeriodRows = $glPeriodQuery
            ->groupBy('a.code')
            ->selectRaw('a.code, COALESCE(SUM(jl.debit), 0) as sum_debit, COALESCE(SUM(jl.credit), 0) as sum_credit')
            ->get()
            ->keyBy('code');

        $glRevenue4100 = isset($glPeriodRows[AccountCodes::SALES_REVENUE])
            ? round((float) $glPeriodRows[AccountCodes::SALES_REVENUE]->sum_credit - (float) $glPeriodRows[AccountCodes::SALES_REVENUE]->sum_debit, 2)
            : 0.0;
        $glCogs5100 = isset($glPeriodRows[AccountCodes::COGS])
            ? round((float) $glPeriodRows[AccountCodes::COGS]->sum_debit - (float) $glPeriodRows[AccountCodes::COGS]->sum_credit, 2)
            : 0.0;

        $grossProfit = round($glRevenue4100 - $glCogs5100, 2);
        $grossMargin = $glRevenue4100 > 0 ? round(($grossProfit / $glRevenue4100) * 100, 1) : 0.0;

        // المقبوضات والمدفوعات الفعلية خلال الفترة
        $receiptsQuery = DB::table('sale_payments as sp')
            ->join('sale_orders as so', 'so.id', '=', 'sp.sale_order_id')
            ->whereNull('so.deleted_at')
            ->where('so.status', '!=', 'cancelled')
            ->whereDate('sp.date', '>=', $from)
            ->whereDate('sp.date', '<=', $to);
        if ($context['allowed_branch_ids'] !== null) {
            $receiptsQuery->whereIn('so.branch_id', $context['allowed_branch_ids']);
        }
        $grossReceipts = (float) ($receiptsQuery->selectRaw('COALESCE(SUM(sp.amount), 0) as total')->value('total') ?? 0);

        $refundsQuery = DB::table('sale_return_payments as srp')
            ->join('sale_returns as sr', 'sr.id', '=', 'srp.sale_return_id')
            ->where('sr.status', 'confirmed')
            ->whereDate('srp.date', '>=', $from)
            ->whereDate('srp.date', '<=', $to);
        if ($context['allowed_branch_ids'] !== null) {
            $refundsQuery->whereIn('sr.branch_id', $context['allowed_branch_ids']);
        }
        $saleRefunds = (float) ($refundsQuery->selectRaw('COALESCE(SUM(srp.amount), 0) as total')->value('total') ?? 0);
        $periodReceipts = round($grossReceipts - $saleRefunds, 2);

        $paymentsQuery = DB::table('purchase_payments as pp')
            ->join('purchase_orders as po', 'po.id', '=', 'pp.purchase_order_id')
            ->whereNull('po.deleted_at')
            ->where('po.status', '!=', 'cancelled')
            ->whereDate('pp.date', '>=', $from)
            ->whereDate('pp.date', '<=', $to);
        if ($context['allowed_branch_ids'] !== null) {
            $paymentsQuery->whereIn('po.branch_id', $context['allowed_branch_ids']);
        }
        $periodPayments = round((float) ($paymentsQuery->selectRaw('COALESCE(SUM(pp.amount), 0) as total')->value('total') ?? 0), 2);

        // قيمة المخزون (محجوبة إذا غابت inventory.view_cost)
        $stockValuation = null;
        if ($abilities['view_cost']) {
            $stockQuery = DB::table('stock_balances as sb')
                ->join('products as p', 'p.id', '=', 'sb.product_id')
                ->join('warehouses as w', 'w.id', '=', 'sb.warehouse_id')
                ->whereNull('p.deleted_at')
                ->where('p.type', '!=', 'service')
                ->where('p.tracking_type', '!=', 'serial');
            if ($context['allowed_branch_ids'] !== null) {
                $stockQuery->whereIn('w.branch_id', $context['allowed_branch_ids']);
            }
            $nonSerialVal = (float) ($stockQuery->selectRaw('COALESCE(SUM(sb.quantity * sb.avg_cost), 0) as val')->value('val') ?? 0);

            $serialQuery = DB::table('product_serials as ps')
                ->join('warehouses as w', 'w.id', '=', 'ps.warehouse_id')
                ->where('ps.status', 'in_stock');
            if ($context['allowed_branch_ids'] !== null) {
                $serialQuery->whereIn('w.branch_id', $context['allowed_branch_ids']);
            }
            $serialVal = (float) ($serialQuery->selectRaw('COALESCE(SUM(ps.cost_price), 0) as val')->value('val') ?? 0);

            $stockValuation = round($nonSerialVal + $serialVal, 2);
        }

        // مجاميع المستحقات من الفواتير المفتوحة (تراكمي بغض النظر عن date_from كي لا تضيع الفواتير القديمة)
        $arDuesQuery = SaleOrder::query()
            ->where('status', '!=', 'cancelled')
            ->whereIn('payment_status', ['unpaid', 'partial']);
        $this->applyBranchFilter($arDuesQuery, $context);
        $totalSalesDue = round((float) ($arDuesQuery->selectRaw('COALESCE(SUM(GREATEST(total_amount - paid_amount, 0)), 0) as due')->value('due') ?? 0), 2);

        $apDuesQuery = PurchaseOrder::query()
            ->whereIn('status', ['received', 'completed'])
            ->whereIn('payment_status', ['unpaid', 'partial']);
        $this->applyBranchFilter($apDuesQuery, $context);
        $totalPurchasesDue = round((float) ($apDuesQuery->selectRaw('COALESCE(SUM(GREATEST(total_amount - paid_amount, 0)), 0) as due')->value('due') ?? 0), 2);

        $journalsCountQuery = JournalEntry::query()->where('status', 'posted');
        $this->applyBranchFilter($journalsCountQuery, $context);

        return [
            // المفاتيح المهيكلة الجديدة
            'netSales'             => number_format($netSales, 2),
            'netSalesRaw'          => $netSales,
            'todaySales'           => number_format($todaySales, 2),
            'todaySalesCount'      => $todaySalesCount,
            'periodSalesCount'     => $periodSalesCount,
            'netPurchases'         => number_format($netPurchases, 2),
            'netPurchasesRaw'      => $netPurchases,
            'pendingReceiptCount'  => $pendingReceiptCount,
            'cashBankBalance'      => number_format($cashBankBalance, 2),
            'cashBankBalanceRaw'   => $cashBankBalance,
            'periodReceipts'       => number_format($periodReceipts, 2),
            'periodPayments'       => number_format($periodPayments, 2),
            'grossProfit'          => number_format($grossProfit, 2),
            'grossProfitRaw'       => $grossProfit,
            'grossMargin'          => $grossMargin,
            'glRevenue4100'        => $glRevenue4100,
            'glCogs5100'           => $glCogs5100,
            'stockValuation'       => $stockValuation !== null ? number_format($stockValuation, 2) : null,
            'totalSalesDue'        => number_format($totalSalesDue, 2),
            'totalPurchasesDue'    => number_format($totalPurchasesDue, 2),
            // التوافق الخلفي مع أسماء الحقول القديمة
            'totalRevenue'         => number_format($netSales, 2),
            'totalExpenses'        => number_format($glCogs5100, 2),
            'netProfit'            => number_format($grossProfit, 2),
            'activeAccountsCount'  => Account::count(),
            'totalJournalsCount'   => (int) $journalsCountQuery->count(),
        ];
    }

    /**
     * 2. المؤشرات التشغيلية غير المالية للكاشير وأمين المخزن
     */
    protected function computeOperationalStats(?User $user, array $abilities, array $context): array
    {
        $result = [];

        if ($user && ($user->can('sales.pos.view') || $user->can('sales.own.view'))) {
            $openSession = PosSession::where('user_id', $user->id)
                ->where('status', 'open')
                ->latest('id')
                ->first(['id', 'session_number', 'opened_at']);

            $myTodayCount = SaleOrder::where('user_id', $user->id)
                ->whereDate('date', $context['today'])
                ->where('status', '!=', 'cancelled')
                ->count();

            $heldCount = SaleDraft::where('is_held', true)->count();

            $result['cashier'] = [
                'openSessionNumber' => $openSession?->session_number,
                'openSessionId'     => $openSession?->id,
                'myTodayCount'      => $myTodayCount,
                'heldDraftsCount'   => $heldCount,
            ];
        }

        if ($abilities['view_inventory']) {
            $lowStockQuery = DB::table('stock_balances as sb')
                ->join('products as p', 'p.id', '=', 'sb.product_id')
                ->join('warehouses as w', 'w.id', '=', 'sb.warehouse_id')
                ->whereNull('p.deleted_at')
                ->where('p.is_active', true)
                ->where('p.type', '!=', 'service')
                ->where('p.reorder_level', '>', 0)
                ->whereColumn('sb.quantity', '<=', 'p.reorder_level');
            if ($context['allowed_branch_ids'] !== null) {
                $lowStockQuery->whereIn('w.branch_id', $context['allowed_branch_ids']);
            }

            $allowedWarehouseIds = Warehouse::query()
                ->when($context['allowed_branch_ids'] !== null, fn ($q) => $q->whereIn('branch_id', $context['allowed_branch_ids']))
                ->pluck('id');

            $incomingTransfers = InventoryTransfer::where('status', 'sent')
                ->whereIn('to_warehouse_id', $allowedWarehouseIds)
                ->count();

            $openingDrafts = OpeningStock::where('status', 'draft');
            $this->applyBranchFilter($openingDrafts, $context);

            $damagedDrafts = DamagedStock::where('status', 'draft');
            $this->applyBranchFilter($damagedDrafts, $context);

            $adjustmentDrafts = StockAdjustment::where('status', 'draft');
            $this->applyBranchFilter($adjustmentDrafts, $context);

            $draftVouchers = (int) $openingDrafts->count()
                + (int) $damagedDrafts->count()
                + (int) $adjustmentDrafts->count();

            $result['storekeeper'] = [
                'lowStockCount'          => (int) $lowStockQuery->count(),
                'incomingTransfersCount' => $incomingTransfers,
                'draftVouchersCount'     => $draftVouchers,
            ];
        }

        return $result;
    }

    /**
     * 3. بيانات الرسوم البيانية (مبيعات مقابل مشتريات + توزيع الفروع / طرق الدفع)
     */
    protected function computeCharts(?User $user, array $abilities, array $context): ?array
    {
        if (! $abilities['view_sales'] && ! $abilities['view_purchases']) {
            return null;
        }

        $toDate = Carbon::parse($context['date_to']);
        $from30 = $toDate->copy()->subDays(29)->toDateString();
        $to30   = $toDate->toDateString();

        // 30-day daily series
        $dailySeries = $this->buildDailySeries($user, $abilities, $context, $from30, $to30);

        // Fiscal year 12-month series
        $fyStart = $context['fiscal_year']?->start_date?->copy() ?? Carbon::today()->startOfYear();
        $fyEnd   = $context['fiscal_year']?->end_date?->copy() ?? Carbon::today()->endOfYear();
        $monthlySeries = $this->buildMonthlySeries($user, $abilities, $context, $fyStart, $fyEnd);

        // توزيع الفروع (عند توفر branches.view_all وأكثر من فرع) أو توزيع طرق الدفع
        $distributionType = 'payment_methods';
        $distributionRows = [];

        $activeBranchesCount = Branch::where('is_active', true)->count();
        if ($abilities['view_all_branches'] && $activeBranchesCount > 1 && $abilities['view_all_sales']) {
            $distributionType = 'branches';
            $branchSales = DB::table('sale_orders as so')
                ->join('branches as b', 'b.id', '=', 'so.branch_id')
                ->whereNull('so.deleted_at')
                ->where('so.status', '!=', 'cancelled')
                ->whereDate('so.date', '>=', $context['date_from'])
                ->whereDate('so.date', '<=', $context['date_to'])
                ->when($context['allowed_branch_ids'] !== null, fn ($q) => $q->whereIn('so.branch_id', $context['allowed_branch_ids']))
                ->groupBy('b.id', 'b.name')
                ->selectRaw('b.id, b.name, COALESCE(SUM(so.total_amount - so.tax_amount), 0) as total')
                ->orderByDesc('total')
                ->get();

            $branchReturns = DB::table('sale_returns as sr')
                ->where('sr.status', 'confirmed')
                ->whereDate('sr.date', '>=', $context['date_from'])
                ->whereDate('sr.date', '<=', $context['date_to'])
                ->when($context['allowed_branch_ids'] !== null, fn ($q) => $q->whereIn('sr.branch_id', $context['allowed_branch_ids']))
                ->groupBy('sr.branch_id')
                ->selectRaw('sr.branch_id, COALESCE(SUM(sr.total_amount - sr.tax_amount), 0) as total')
                ->pluck('total', 'branch_id');

            $merged = $branchSales->map(function ($row) use ($branchReturns) {
                $ret = (float) ($branchReturns[$row->id] ?? 0);
                return [
                    'label' => $row->name,
                    'value' => round(max(0, (float) $row->total - $ret), 2),
                ];
            })->sortByDesc('value')->values();

            $maxVal = max(1, (float) ($merged->max('value') ?? 1));
            $sumVal = max(1, (float) $merged->sum('value'));
            $distributionRows = $merged->map(fn ($r) => [
                ...$r,
                'percent'  => round(($r['value'] / $sumVal) * 100, 1),
                'barWidth' => round(($r['value'] / $maxVal) * 100, 1),
            ])->all();
        } elseif ($abilities['view_sales']) {
            $pmRows = DB::table('sale_payments as sp')
                ->join('sale_orders as so', 'so.id', '=', 'sp.sale_order_id')
                ->join('payment_methods as pm', 'pm.id', '=', 'sp.payment_method_id')
                ->whereNull('so.deleted_at')
                ->where('so.status', '!=', 'cancelled')
                ->whereDate('sp.date', '>=', $context['date_from'])
                ->whereDate('sp.date', '<=', $context['date_to'])
                ->when($context['allowed_branch_ids'] !== null, fn ($q) => $q->whereIn('so.branch_id', $context['allowed_branch_ids']))
                ->when(! $abilities['view_all_sales'] && $abilities['view_own_sales'], fn ($q) => $q->where('so.user_id', $user->id))
                ->groupBy('pm.id', 'pm.name')
                ->selectRaw('pm.name as label, COALESCE(SUM(sp.amount), 0) as value')
                ->orderByDesc('value')
                ->get()
                ->map(fn ($r) => ['label' => $r->label, 'value' => round((float) $r->value, 2)]);

            $maxVal = max(1, (float) ($pmRows->max('value') ?? 1));
            $sumVal = max(1, (float) $pmRows->sum('value'));
            $distributionRows = $pmRows->map(fn ($r) => [
                ...$r,
                'percent'  => round(($r['value'] / $sumVal) * 100, 1),
                'barWidth' => round(($r['value'] / $maxVal) * 100, 1),
            ])->values()->all();
        }

        return [
            'dailySeries'      => $dailySeries,
            'monthlySeries'    => $monthlySeries,
            'distributionType' => $distributionType,
            'distribution'     => $distributionRows,
        ];
    }

    protected function buildDailySeries(?User $user, array $abilities, array $context, string $from, string $to): array
    {
        $salesMap = [];
        $purchasesMap = [];

        if ($abilities['view_sales']) {
            $soRows = DB::table('sale_orders')
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to)
                ->when($context['allowed_branch_ids'] !== null, fn ($q) => $q->whereIn('branch_id', $context['allowed_branch_ids']))
                ->when(! $abilities['view_all_sales'] && $abilities['view_own_sales'], fn ($q) => $q->where('user_id', $user->id))
                ->groupBy(DB::raw('DATE(date)'))
                ->selectRaw('DATE(date) as d, COALESCE(SUM(total_amount - tax_amount), 0) as total')
                ->pluck('total', 'd')
                ->toArray();

            $srRows = DB::table('sale_returns')
                ->where('status', 'confirmed')
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to)
                ->when($context['allowed_branch_ids'] !== null, fn ($q) => $q->whereIn('branch_id', $context['allowed_branch_ids']))
                ->when(! $abilities['view_all_sales'] && $abilities['view_own_sales'], fn ($q) => $q->where('user_id', $user->id))
                ->groupBy(DB::raw('DATE(date)'))
                ->selectRaw('DATE(date) as d, COALESCE(SUM(total_amount - tax_amount), 0) as total')
                ->pluck('total', 'd')
                ->toArray();

            foreach ($soRows as $d => $val) {
                $salesMap[$d] = (float) $val - (float) ($srRows[$d] ?? 0);
            }
            foreach ($srRows as $d => $val) {
                if (! isset($salesMap[$d])) {
                    $salesMap[$d] = -(float) $val;
                }
            }
        }

        if ($abilities['view_purchases']) {
            $poRows = DB::table('purchase_orders')
                ->whereNull('deleted_at')
                ->whereIn('status', ['received', 'completed'])
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to)
                ->when($context['allowed_branch_ids'] !== null, fn ($q) => $q->whereIn('branch_id', $context['allowed_branch_ids']))
                ->when(! $abilities['view_all_purchases'] && $abilities['view_own_purchases'], fn ($q) => $q->where('user_id', $user->id))
                ->groupBy(DB::raw('DATE(date)'))
                ->selectRaw('DATE(date) as d, COALESCE(SUM(total_amount - tax_amount), 0) as total')
                ->pluck('total', 'd')
                ->toArray();

            $prRows = DB::table('purchase_returns')
                ->where('status', 'confirmed')
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to)
                ->when($context['allowed_branch_ids'] !== null, fn ($q) => $q->whereIn('branch_id', $context['allowed_branch_ids']))
                ->groupBy(DB::raw('DATE(date)'))
                ->selectRaw('DATE(date) as d, COALESCE(SUM(total_amount - tax_amount), 0) as total')
                ->pluck('total', 'd')
                ->toArray();

            foreach ($poRows as $d => $val) {
                $purchasesMap[$d] = (float) $val - (float) ($prRows[$d] ?? 0);
            }
        }

        $series = [];
        $cursor = Carbon::parse($from);
        $end    = Carbon::parse($to);
        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $series[] = [
                'date'      => $key,
                'label'     => $cursor->format('m/d'),
                'sales'     => round((float) ($salesMap[$key] ?? 0), 2),
                'purchases' => round((float) ($purchasesMap[$key] ?? 0), 2),
            ];
            $cursor->addDay();
        }

        return $series;
    }

    protected function buildMonthlySeries(?User $user, array $abilities, array $context, Carbon $fyStart, Carbon $fyEnd): array
    {
        $from = $fyStart->toDateString();
        $to   = $fyEnd->toDateString();
        $salesMap = [];
        $purchasesMap = [];

        if ($abilities['view_sales']) {
            $soRows = DB::table('sale_orders')
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to)
                ->when($context['allowed_branch_ids'] !== null, fn ($q) => $q->whereIn('branch_id', $context['allowed_branch_ids']))
                ->when(! $abilities['view_all_sales'] && $abilities['view_own_sales'], fn ($q) => $q->where('user_id', $user->id))
                ->groupBy(DB::raw("DATE_FORMAT(date, '%Y-%m')"))
                ->selectRaw("DATE_FORMAT(date, '%Y-%m') as ym, COALESCE(SUM(total_amount - tax_amount), 0) as total")
                ->pluck('total', 'ym')
                ->toArray();

            $srRows = DB::table('sale_returns')
                ->where('status', 'confirmed')
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to)
                ->when($context['allowed_branch_ids'] !== null, fn ($q) => $q->whereIn('branch_id', $context['allowed_branch_ids']))
                ->when(! $abilities['view_all_sales'] && $abilities['view_own_sales'], fn ($q) => $q->where('user_id', $user->id))
                ->groupBy(DB::raw("DATE_FORMAT(date, '%Y-%m')"))
                ->selectRaw("DATE_FORMAT(date, '%Y-%m') as ym, COALESCE(SUM(total_amount - tax_amount), 0) as total")
                ->pluck('total', 'ym')
                ->toArray();

            foreach ($soRows as $ym => $val) {
                $salesMap[$ym] = (float) $val - (float) ($srRows[$ym] ?? 0);
            }
        }

        if ($abilities['view_purchases']) {
            $poRows = DB::table('purchase_orders')
                ->whereNull('deleted_at')
                ->whereIn('status', ['received', 'completed'])
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to)
                ->when($context['allowed_branch_ids'] !== null, fn ($q) => $q->whereIn('branch_id', $context['allowed_branch_ids']))
                ->when(! $abilities['view_all_purchases'] && $abilities['view_own_purchases'], fn ($q) => $q->where('user_id', $user->id))
                ->groupBy(DB::raw("DATE_FORMAT(date, '%Y-%m')"))
                ->selectRaw("DATE_FORMAT(date, '%Y-%m') as ym, COALESCE(SUM(total_amount - tax_amount), 0) as total")
                ->pluck('total', 'ym')
                ->toArray();

            $prRows = DB::table('purchase_returns')
                ->where('status', 'confirmed')
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to)
                ->when($context['allowed_branch_ids'] !== null, fn ($q) => $q->whereIn('branch_id', $context['allowed_branch_ids']))
                ->groupBy(DB::raw("DATE_FORMAT(date, '%Y-%m')"))
                ->selectRaw("DATE_FORMAT(date, '%Y-%m') as ym, COALESCE(SUM(total_amount - tax_amount), 0) as total")
                ->pluck('total', 'ym')
                ->toArray();

            foreach ($poRows as $ym => $val) {
                $purchasesMap[$ym] = (float) $val - (float) ($prRows[$ym] ?? 0);
            }
        }

        $series = [];
        $cursor = $fyStart->copy()->startOfMonth();
        $limitEnd = $fyEnd->copy()->startOfMonth();
        $months = 0;
        while ($cursor->lte($limitEnd) && $months < 12) {
            $ym = $cursor->format('Y-m');
            $series[] = [
                'date'      => $ym,
                'label'     => $cursor->format('Y-m'),
                'sales'     => round((float) ($salesMap[$ym] ?? 0), 2),
                'purchases' => round((float) ($purchasesMap[$ym] ?? 0), 2),
            ];
            $cursor->addMonth();
            $months++;
        }

        return $series;
    }

    /**
     * 4. مستحقات فواتير المبيعات والمشتريات (Top 8)
     */
    protected function computeDues(?User $user, array $abilities, array $context): array
    {
        $salesDues = [];
        $salesDuesCount = 0;
        $purchasesDues = [];
        $purchasesDuesCount = 0;

        if ($abilities['view_sales']) {
            $query = SaleOrder::query()
                ->with(['contact:id,name,phone', 'branch:id,name'])
                ->where('status', '!=', 'cancelled')
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->whereRaw('(total_amount - paid_amount) > 0.01');
            $this->applyBranchFilter($query, $context);
            if (! $abilities['view_all_sales'] && $abilities['view_own_sales']) {
                $query->where('user_id', $user->id);
            }

            $salesDuesCount = (clone $query)->count();
            $salesDues = $query
                ->orderByRaw('(total_amount - paid_amount) DESC')
                ->limit(8)
                ->get(['id', 'order_number', 'contact_id', 'branch_id', 'date', 'total_amount', 'paid_amount', 'payment_status'])
                ->map(fn (SaleOrder $o) => [
                    'id'           => $o->id,
                    'order_number' => $o->order_number,
                    'contact_id'   => $o->contact_id,
                    'contact_name' => $o->contact?->name ?? 'عميل نقدي',
                    'branch_name'  => $o->branch?->name ?? '—',
                    'date'         => $o->date?->format('Y-m-d'),
                    'due_amount'   => round(max(0, (float) $o->total_amount - (float) $o->paid_amount), 2),
                ])
                ->all();
        }

        if ($abilities['view_purchases']) {
            $query = PurchaseOrder::query()
                ->with(['contact:id,name,phone', 'branch:id,name'])
                ->whereIn('status', ['received', 'completed'])
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->whereRaw('(total_amount - paid_amount) > 0.01');
            $this->applyBranchFilter($query, $context);
            if (! $abilities['view_all_purchases'] && $abilities['view_own_purchases']) {
                $query->where('user_id', $user->id);
            }

            $purchasesDuesCount = (clone $query)->count();
            $purchasesDues = $query
                ->orderByRaw('(total_amount - paid_amount) DESC')
                ->limit(8)
                ->get(['id', 'order_number', 'contact_id', 'branch_id', 'date', 'status', 'total_amount', 'paid_amount'])
                ->map(fn (PurchaseOrder $p) => [
                    'id'           => $p->id,
                    'order_number' => $p->order_number,
                    'contact_id'   => $p->contact_id,
                    'contact_name' => $p->contact?->name ?? 'مورد غير محدد',
                    'branch_name'  => $p->branch?->name ?? '—',
                    'date'         => $p->date?->format('Y-m-d'),
                    'status'       => $p->status,
                    'due_amount'   => round(max(0, (float) $p->total_amount - (float) $p->paid_amount), 2),
                ])
                ->all();
        }

        return [
            'sales'          => $salesDues,
            'salesCount'     => $salesDuesCount,
            'purchases'      => $purchasesDues,
            'purchasesCount' => $purchasesDuesCount,
        ];
    }

    /**
     * 5. تنبيهات نقص المخزون والزيارات القادمة (Top 8)
     */
    protected function computeAlerts(?User $user, array $abilities, array $context): array
    {
        $stockAlerts = [];
        $stockAlertsCount = 0;
        $visits = [];
        $visitsCount = 0;

        if ($abilities['view_inventory']) {
            $stockBase = DB::table('stock_balances as sb')
                ->join('products as p', 'p.id', '=', 'sb.product_id')
                ->join('warehouses as w', 'w.id', '=', 'sb.warehouse_id')
                ->whereNull('p.deleted_at')
                ->where('p.is_active', true)
                ->where('p.type', '!=', 'service')
                ->where('p.reorder_level', '>', 0)
                ->whereColumn('sb.quantity', '<=', 'p.reorder_level');

            if ($context['allowed_branch_ids'] !== null) {
                $stockBase->whereIn('w.branch_id', $context['allowed_branch_ids']);
            }

            $stockAlertsCount = (clone $stockBase)->count();
            $stockAlerts = (clone $stockBase)
                ->select([
                    'p.id as product_id',
                    'p.name as product_name',
                    'p.sku',
                    'p.reorder_level',
                    'w.name as warehouse_name',
                    'sb.quantity',
                ])
                ->orderByRaw('(p.reorder_level - sb.quantity) DESC')
                ->limit(8)
                ->get()
                ->map(fn ($r) => [
                    'product_id'     => $r->product_id,
                    'product_name'   => $r->product_name,
                    'sku'            => $r->sku,
                    'warehouse_name' => $r->warehouse_name,
                    'quantity'       => (float) $r->quantity,
                    'reorder_level'  => (float) $r->reorder_level,
                ])
                ->all();
        }

        if ($abilities['view_visits']) {
            $in3Days = Carbon::today()->addDays(3)->toDateString();
            $visitsBase = Contact::query()
                ->with(['representative:id,name', 'lastVisitBranch:id,name'])
                ->whereIn('type', ['customer', 'both'])
                ->where('is_active', true)
                ->whereNotNull('next_visit_date')
                ->whereDate('next_visit_date', '<=', $in3Days);

            if ($context['allowed_branch_ids'] !== null) {
                $branchIds = $context['allowed_branch_ids'];
                $visitsBase->where(function ($q) use ($branchIds) {
                    $q->whereNull('last_visit_branch_id')
                      ->orWhereIn('last_visit_branch_id', $branchIds);
                });
            }

            $visitsCount = (clone $visitsBase)->count();
            $todayStr = $context['today'];
            $visits = $visitsBase
                ->orderBy('next_visit_date', 'asc')
                ->limit(8)
                ->get(['id', 'name', 'code', 'phone', 'representative_id', 'next_visit_date', 'next_visit_notes'])
                ->map(function (Contact $c) use ($todayStr) {
                    $nextStr = $c->next_visit_date?->toDateString();
                    $diff = $nextStr ? Carbon::parse($todayStr)->diffInDays(Carbon::parse($nextStr), false) : 0;
                    return [
                        'id'                  => $c->id,
                        'name'                => $c->name,
                        'code'                => $c->code,
                        'phone'               => $c->phone,
                        'representative_name' => $c->representative?->name ?? '—',
                        'next_visit_date'     => $nextStr,
                        'is_overdue'          => $diff < 0,
                        'days_diff'           => $diff,
                    ];
                })
                ->all();
        }

        return [
            'stockAlerts'      => $stockAlerts,
            'stockAlertsCount' => $stockAlertsCount,
            'visits'           => $visits,
            'visitsCount'      => $visitsCount,
        ];
    }

    /**
     * 6. العمليات المعلقة (الشحنات + طلبيات وأوامر الشراء + عروض الأسعار والمسودات)
     */
    protected function computePendingOperations(?User $user, array $abilities, array $context): array
    {
        $shipments = [];
        $shipmentsCount = 0;
        $purchaseQueue = [];
        $purchaseQueueCount = 0;
        $salesQueue = [];
        $salesQueueCount = 0;

        if ($abilities['view_shipments']) {
            $shipQuery = Shipment::query()
                ->with(['saleOrder:id,order_number,contact_id,branch_id', 'saleOrder.contact:id,name,phone', 'saleOrder.branch:id,name', 'shippingCompany:id,name'])
                ->whereIn('status', ['pending', 'packed'])
                ->whereHas('saleOrder', function ($q) use ($context, $abilities, $user) {
                    $q->where('status', '!=', 'cancelled');
                    if ($context['allowed_branch_ids'] !== null) {
                        $q->whereIn('branch_id', $context['allowed_branch_ids']);
                    }
                    if (! $abilities['view_all_sales'] && $abilities['view_own_sales']) {
                        $q->where('user_id', $user->id);
                    }
                });

            $shipmentsCount = (clone $shipQuery)->count();
            $shipments = $shipQuery->latest('id')->limit(8)->get()->map(fn (Shipment $s) => [
                'id'            => $s->id,
                'sale_order_id' => $s->sale_order_id,
                'order_number'  => $s->saleOrder?->order_number ?? "#{$s->sale_order_id}",
                'customer_name' => $s->saleOrder?->contact?->name ?? '—',
                'phone'         => $s->saleOrder?->contact?->phone ?? '—',
                'branch_name'   => $s->saleOrder?->branch?->name ?? '—',
                'company_name'  => $s->shippingCompany?->name ?? '—',
                'status'        => $s->status,
                'created_at'    => $s->created_at?->format('Y-m-d'),
            ])->all();
        }

        if ($abilities['view_purchase_requests']) {
            $poPendingQuery = PurchaseOrder::query()
                ->with(['contact:id,name', 'branch:id,name'])
                ->where('status', 'confirmed');
            $this->applyBranchFilter($poPendingQuery, $context);
            if (! $abilities['view_all_purchases'] && $abilities['view_own_purchases']) {
                $poPendingQuery->where('user_id', $user->id);
            }

            $prQuery = PurchaseRequest::query()
                ->with(['supplier:id,name', 'branch:id,name'])
                ->whereIn('status', ['ordered', 'partial']);
            $this->applyBranchFilter($prQuery, $context);

            $purchaseQueueCount = (clone $poPendingQuery)->count() + (clone $prQuery)->count();

            $poRows = $poPendingQuery->latest('id')->limit(5)->get()->map(fn (PurchaseOrder $p) => [
                'kind'          => 'purchase_order',
                'kind_label'    => 'أمر شراء بانتظار الاستلام',
                'id'            => $p->id,
                'ref'           => $p->order_number,
                'supplier_name' => $p->contact?->name ?? '—',
                'branch_name'   => $p->branch?->name ?? '—',
                'date'          => $p->date?->format('Y-m-d'),
                'status'        => $p->status,
                'href'          => "/purchases/{$p->id}",
            ]);

            $prRows = $prQuery->latest('id')->limit(5)->get()->map(fn (PurchaseRequest $pr) => [
                'kind'          => 'purchase_request',
                'kind_label'    => 'طلبية شراء',
                'id'            => $pr->id,
                'ref'           => $pr->request_number,
                'supplier_name' => $pr->supplier?->name ?? '—',
                'branch_name'   => $pr->branch?->name ?? '—',
                'date'          => $pr->date?->format('Y-m-d'),
                'status'        => $pr->status,
                'href'          => "/purchases/order-requests/{$pr->id}",
            ]);

            $purchaseQueue = $poRows->concat($prRows)->sortByDesc('date')->take(8)->values()->all();
        }

        if ($abilities['view_sales']) {
            $qQuery = Quotation::query()->with(['contact:id,name', 'branch:id,name'])->where('status', 'sent');
            $this->applyBranchFilter($qQuery, $context);

            $dQuery = SaleDraft::query()->with(['contact:id,name', 'branch:id,name'])->where('is_held', true);
            $this->applyBranchFilter($dQuery, $context);

            $salesQueueCount = (clone $qQuery)->count() + (clone $dQuery)->count();

            $qRows = $qQuery->latest('id')->limit(5)->get()->map(fn (Quotation $q) => [
                'kind'          => 'quotation',
                'kind_label'    => 'عرض سعر مرسل',
                'id'            => $q->id,
                'ref'           => $q->quotation_number,
                'customer_name' => $q->contact?->name ?? 'عميل عام',
                'branch_name'   => $q->branch?->name ?? '—',
                'total_amount'  => round((float) $q->total_amount, 2),
                'date'          => $q->date?->format('Y-m-d'),
                'href'          => "/sales/quotations/{$q->id}",
            ]);

            $dRows = $dQuery->latest('id')->limit(5)->get()->map(fn (SaleDraft $d) => [
                'kind'          => 'draft',
                'kind_label'    => 'فاتورة معلقة (POS)',
                'id'            => $d->id,
                'ref'           => $d->draft_number,
                'customer_name' => $d->contact?->name ?? 'عميل نقدي',
                'branch_name'   => $d->branch?->name ?? '—',
                'total_amount'  => round((float) $d->total_amount, 2),
                'date'          => $d->date?->format('Y-m-d'),
                'href'          => "/sales/drafts/{$d->id}",
            ]);

            $salesQueue = $qRows->concat($dRows)->sortByDesc('date')->take(8)->values()->all();
        }

        return [
            'shipments'          => $shipments,
            'shipmentsCount'     => $shipmentsCount,
            'purchaseQueue'      => $purchaseQueue,
            'purchaseQueueCount' => $purchaseQueueCount,
            'salesQueue'         => $salesQueue,
            'salesQueueCount'    => $salesQueueCount,
        ];
    }
}
