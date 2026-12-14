<?php

namespace App\Services\Reports;

use App\Models\Branch;
use App\Models\DamagedStock;
use App\Models\Expense;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Services\JournalService;
use Illuminate\Support\Facades\DB;

class FinancialAnalyticsReportService
{
    public function __construct(private JournalService $journalService)
    {
    }

    private function toUnits(mixed $value): int
    {
        return $this->journalService->decimalToScaledUnits((string) ($value ?? '0'));
    }

    private function fromUnits(int $units): string
    {
        return $this->journalService->scaledUnitsToDecimal($units);
    }

    public function getProfitAndLoss(array $filters, array $allowedBranchIds, bool $canViewCost = true, bool $canViewProfit = true): array
    {
        $branchIds = !empty($filters['branch_id']) && in_array((int) $filters['branch_id'], $allowedBranchIds, true)
            ? [(int) $filters['branch_id']]
            : $allowedBranchIds;

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        // Purchases (non-draft, non-cancelled)
        $purchaseQuery = PurchaseOrder::query()
            ->whereIn('branch_id', $branchIds)
            ->whereNotIn('status', ['draft', 'cancelled']);
        if ($dateFrom) $purchaseQuery->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $purchaseQuery->whereDate('date', '<=', $dateTo);

        $totalPurchaseUnits = $this->toUnits($purchaseQuery->sum('subtotal'));
        $purchaseShippingUnits = $this->toUnits($purchaseQuery->sum('shipping_amount'));
        $purchaseDiscountUnits = $this->toUnits($purchaseQuery->sum('discount_amount'));

        // Purchase Returns (net of tax)
        $purchaseReturnQuery = PurchaseReturn::query()
            ->whereIn('branch_id', $branchIds)
            ->whereNotIn('status', ['draft', 'cancelled']);
        if ($dateFrom) $purchaseReturnQuery->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $purchaseReturnQuery->whereDate('date', '<=', $dateTo);
        $totalPurchaseReturnUnits = $this->toUnits(
            $purchaseReturnQuery->selectRaw('COALESCE(SUM(total_amount - COALESCE(tax_amount, 0)), 0) as net_ret')->value('net_ret')
        );

        // Sales (posted/completed, excluding draft/cancelled)
        $saleQuery = SaleOrder::query()
            ->whereIn('branch_id', $branchIds)
            ->whereNotIn('status', ['draft', 'cancelled']);
        if ($dateFrom) $saleQuery->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $saleQuery->whereDate('date', '<=', $dateTo);

        $totalSaleUnits = $this->toUnits($saleQuery->sum('subtotal'));
        $saleShippingUnits = $this->toUnits($saleQuery->sum('shipping_amount'));
        $saleDiscountUnits = $this->toUnits($saleQuery->sum('discount_amount'));

        // Sale Returns (net of tax)
        $saleReturnQuery = SaleReturn::query()
            ->whereIn('branch_id', $branchIds)
            ->whereNotIn('status', ['draft', 'cancelled']);
        if ($dateFrom) $saleReturnQuery->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $saleReturnQuery->whereDate('date', '<=', $dateTo);
        $totalSaleReturnUnits = $this->toUnits(
            $saleReturnQuery->selectRaw('COALESCE(SUM(total_amount - COALESCE(tax_amount, 0)), 0) as net_ret')->value('net_ret')
        );

        // Damaged Stock
        $damagedQuery = DamagedStock::query()
            ->whereIn('branch_id', $branchIds)
            ->where('status', 'posted');
        if ($dateFrom) $damagedQuery->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $damagedQuery->whereDate('date', '<=', $dateTo);
        $totalDamagedUnits = $this->toUnits($damagedQuery->sum('total_cost'));

        // Expenses
        $expenseQuery = Expense::query()
            ->whereIn('branch_id', $branchIds);
        if ($dateFrom) $expenseQuery->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $expenseQuery->whereDate('date', '<=', $dateTo);
        $totalExpenseUnits = $this->toUnits($expenseQuery->sum('total_amount'));

        // Gross Profit = Net Sales - COGS (from sale_order_lines)
        $cogsQuery = DB::table('sale_order_lines as sol')
            ->join('sale_orders as so', 'so.id', '=', 'sol.sale_order_id')
            ->whereIn('so.branch_id', $branchIds)
            ->whereNotIn('so.status', ['draft', 'cancelled']);
        if ($dateFrom) $cogsQuery->whereDate('so.date', '>=', $dateFrom);
        if ($dateTo) $cogsQuery->whereDate('so.date', '<=', $dateTo);

        $cogsUnits = $this->toUnits($cogsQuery->selectRaw('COALESCE(SUM(sol.quantity * sol.cost_price), 0) as cogs')->value('cogs'));
        $grossProfitUnits = ($totalSaleUnits - $totalSaleReturnUnits) - $cogsUnits;

        // Net Profit = Gross Profit + (Sale Shipping + Purchase Discount) - (Damaged + Expenses + Purchase Shipping + Sale Discount)
        $netProfitUnits = $grossProfitUnits
            + $saleShippingUnits
            + $purchaseDiscountUnits
            - ($totalDamagedUnits + $totalExpenseUnits + $purchaseShippingUnits + $saleDiscountUnits);

        $summary = [
            'total_purchase'        => $canViewCost ? $this->fromUnits($totalPurchaseUnits) : null,
            'total_purchase_return' => $canViewCost ? $this->fromUnits($totalPurchaseReturnUnits) : null,
            'purchase_shipping'     => $canViewCost ? $this->fromUnits($purchaseShippingUnits) : null,
            'purchase_discount'     => $canViewCost ? $this->fromUnits($purchaseDiscountUnits) : null,
            'total_damaged'         => $canViewCost ? $this->fromUnits($totalDamagedUnits) : null,
            'total_expense'         => $this->fromUnits($totalExpenseUnits),
            'total_sale'            => $this->fromUnits($totalSaleUnits),
            'total_sale_return'     => $this->fromUnits($totalSaleReturnUnits),
            'sale_shipping'         => $this->fromUnits($saleShippingUnits),
            'sale_discount'         => $this->fromUnits($saleDiscountUnits),
            'cogs'                  => $canViewCost ? $this->fromUnits($cogsUnits) : null,
            'gross_profit'          => $canViewProfit ? $this->fromUnits($grossProfitUnits) : null,
            'net_profit'            => $canViewProfit ? $this->fromUnits($netProfitUnits) : null,
        ];

        $tabs = $canViewProfit
            ? $this->buildProfitTabs($branchIds, $dateFrom, $dateTo)
            : [
                'products' => [], 'categories' => [], 'brands' => [], 'branches' => [],
                'invoices' => [], 'dates' => [], 'customers' => [], 'days' => [],
            ];

        return [
            'summary' => $summary,
            'tabs'    => $tabs,
        ];
    }

    private function buildProfitTabs(array $branchIds, ?string $dateFrom, ?string $dateTo): array
    {
        $base = function () use ($branchIds, $dateFrom, $dateTo) {
            $q = DB::table('sale_order_lines as sol')
                ->join('sale_orders as so', 'so.id', '=', 'sol.sale_order_id')
                ->whereIn('so.branch_id', $branchIds)
                ->whereNotIn('so.status', ['draft', 'cancelled']);
            if ($dateFrom) $q->whereDate('so.date', '>=', $dateFrom);
            if ($dateTo) $q->whereDate('so.date', '<=', $dateTo);
            return $q;
        };

        $profitExpr = 'COALESCE(SUM(sol.total_amount - (sol.quantity * sol.cost_price)), 0) as gross_profit';

        $byProduct = $base()
            ->join('products as p', 'p.id', '=', 'sol.product_id')
            ->groupBy('p.id', 'p.name', 'p.sku')
            ->selectRaw("p.id, CONCAT(p.name, ' (', COALESCE(p.sku, ''), ')') as label, {$profitExpr}")
            ->orderByDesc('gross_profit')
            ->get();

        $byCategory = $base()
            ->join('products as p', 'p.id', '=', 'sol.product_id')
            ->leftJoin('product_categories as pc', 'pc.id', '=', 'p.category_id')
            ->groupBy('pc.id', 'pc.name')
            ->selectRaw("COALESCE(pc.id, 0) as id, COALESCE(pc.name, 'غير مصنف') as label, {$profitExpr}")
            ->orderByDesc('gross_profit')
            ->get();

        $byBrand = $base()
            ->join('products as p', 'p.id', '=', 'sol.product_id')
            ->leftJoin('brands as b', 'b.id', '=', 'p.brand_id')
            ->groupBy('b.id', 'b.name')
            ->selectRaw("COALESCE(b.id, 0) as id, COALESCE(b.name, 'بدون علامة') as label, {$profitExpr}")
            ->orderByDesc('gross_profit')
            ->get();

        $byBranch = $base()
            ->join('branches as br', 'br.id', '=', 'so.branch_id')
            ->groupBy('br.id', 'br.name')
            ->selectRaw("br.id, br.name as label, {$profitExpr}")
            ->orderByDesc('gross_profit')
            ->get();

        $byInvoice = $base()
            ->groupBy('so.id', 'so.order_number')
            ->selectRaw("so.id, so.order_number as label, {$profitExpr}")
            ->orderByDesc('so.id')
            ->limit(200)
            ->get();

        $byDate = $base()
            ->groupBy('so.date')
            ->selectRaw("so.date as id, so.date as label, {$profitExpr}")
            ->orderByDesc('so.date')
            ->get();

        $byCustomer = $base()
            ->leftJoin('contacts as c', 'c.id', '=', 'so.contact_id')
            ->groupBy('c.id', 'c.name')
            ->selectRaw("COALESCE(c.id, 0) as id, COALESCE(c.name, 'عميل نقدي') as label, {$profitExpr}")
            ->orderByDesc('gross_profit')
            ->get();

        $byDay = collect($byDate)
            ->groupBy(fn ($row) => date('l', strtotime((string) $row->label)))
            ->map(function ($group, $dayName) {
                $sumUnits = $group->reduce(fn ($c, $r) => $c + $this->toUnits($r->gross_profit), 0);
                return (object) [
                    'id'           => $dayName,
                    'label'        => $dayName,
                    'gross_profit' => $this->fromUnits($sumUnits),
                ];
            })
            ->values();

        return [
            'products'   => $byProduct,
            'categories' => $byCategory,
            'brands'     => $byBrand,
            'branches'   => $byBranch,
            'invoices'   => $byInvoice,
            'dates'      => $byDate,
            'customers'  => $byCustomer,
            'days'       => $byDay,
        ];
    }

    public function getCustomerProfitability(array $filters, array $allowedBranchIds, bool $canViewProfit = true): array
    {
        $branchIds = !empty($filters['branch_id']) && in_array((int) $filters['branch_id'], $allowedBranchIds, true)
            ? [(int) $filters['branch_id']]
            : $allowedBranchIds;

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $q = DB::table('sale_orders as so')
            ->leftJoin('contacts as c', 'c.id', '=', 'so.contact_id')
            ->join('sale_order_lines as sol', 'sol.sale_order_id', '=', 'so.id')
            ->whereIn('so.branch_id', $branchIds)
            ->whereNotIn('so.status', ['draft', 'cancelled']);

        if ($dateFrom) $q->whereDate('so.date', '>=', $dateFrom);
        if ($dateTo) $q->whereDate('so.date', '<=', $dateTo);

        $rows = $q->groupBy('c.id', 'c.name')
            ->selectRaw("
                COALESCE(c.id, 0) as id,
                COALESCE(c.name, 'عميل نقدي') as customer_name,
                COUNT(DISTINCT so.id) as invoices_count,
                COALESCE(SUM(sol.total_amount), 0) as total_sales,
                COALESCE(SUM(sol.quantity * sol.cost_price), 0) as total_cost,
                COALESCE(SUM(sol.total_amount - (sol.quantity * sol.cost_price)), 0) as gross_profit
            ")
            ->orderByDesc('total_sales')
            ->get()
            ->map(function ($row) use ($canViewProfit) {
                $salesUnits = $this->toUnits($row->total_sales);
                $profitUnits = $this->toUnits($row->gross_profit);
                $marginPct = '0.00';
                if ($salesUnits > 0) {
                    $bp = intdiv($profitUnits * 10000, $salesUnits);
                    $sign = $bp < 0 ? '-' : '';
                    $absBp = abs($bp);
                    $marginPct = $sign . intdiv($absBp, 100) . '.' . str_pad((string) ($absBp % 100), 2, '0', STR_PAD_LEFT);
                }

                return [
                    'id'             => $row->id,
                    'customer_name'  => $row->customer_name,
                    'invoices_count' => (int) $row->invoices_count,
                    'total_sales'    => $this->fromUnits($salesUnits),
                    'total_cost'     => $canViewProfit ? $this->fromUnits($this->toUnits($row->total_cost)) : null,
                    'gross_profit'   => $canViewProfit ? $this->fromUnits($profitUnits) : null,
                    'margin_pct'     => $canViewProfit ? $marginPct : null,
                ];
            })
            ->values();

        return ['rows' => $rows];
    }

    public function getTaxReport(array $filters, array $allowedBranchIds): array
    {
        $branchIds = !empty($filters['branch_id']) && in_array((int) $filters['branch_id'], $allowedBranchIds, true)
            ? [(int) $filters['branch_id']]
            : $allowedBranchIds;

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        // Input Tax (Purchases)
        $inQ = PurchaseOrder::query()
            ->with('contact:id,name')
            ->whereIn('branch_id', $branchIds)
            ->whereNotIn('status', ['draft', 'cancelled']);
        if ($dateFrom) $inQ->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $inQ->whereDate('date', '<=', $dateTo);

        $inputRows = $inQ->orderByDesc('date')->get()->map(fn ($po) => [
            'id'         => $po->id,
            'date'       => (string) $po->date,
            'ref_no'     => $po->order_number,
            'party_name' => $po->contact?->name ?? '—',
            'tax_number' => $po->contact?->tax_number ?? '—',
            'subtotal'   => $this->fromUnits($this->toUnits($po->subtotal)),
            'tax_amount' => $this->fromUnits($this->toUnits($po->tax_amount)),
            'total'      => $this->fromUnits($this->toUnits($po->total_amount)),
        ]);

        // Output Tax (Sales)
        $outQ = SaleOrder::query()
            ->with('contact:id,name')
            ->whereIn('branch_id', $branchIds)
            ->whereNotIn('status', ['draft', 'cancelled']);
        if ($dateFrom) $outQ->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $outQ->whereDate('date', '<=', $dateTo);

        $outputRows = $outQ->orderByDesc('date')->get()->map(fn ($so) => [
            'id'         => $so->id,
            'date'       => (string) $so->date,
            'ref_no'     => $so->order_number,
            'party_name' => $so->contact?->name ?? 'عميل نقدي',
            'subtotal'   => $this->fromUnits($this->toUnits($so->subtotal)),
            'tax_amount' => $this->fromUnits($this->toUnits($so->tax_amount)),
            'total'      => $this->fromUnits($this->toUnits($so->total_amount)),
        ]);

        // Expense Tax
        $expQ = Expense::query()
            ->with('category:id,name')
            ->whereIn('branch_id', $branchIds);
        if ($dateFrom) $expQ->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $expQ->whereDate('date', '<=', $dateTo);

        $expenseRows = $expQ->orderByDesc('date')->get()->map(fn ($ex) => [
            'id'         => $ex->id,
            'date'       => (string) $ex->date,
            'ref_no'     => $ex->expense_number ?? $ex->reference ?? ('EXP-' . $ex->id),
            'party_name' => $ex->category?->name ?? 'مصروف',
            'subtotal'   => $this->fromUnits($this->toUnits($ex->amount ?? $ex->total_amount)),
            'tax_amount' => $this->fromUnits($this->toUnits($ex->tax_amount ?? 0)),
            'total'      => $this->fromUnits($this->toUnits($ex->total_amount)),
        ]);

        $inputTaxUnits = $inputRows->reduce(fn ($c, $r) => $c + $this->toUnits($r['tax_amount']), 0);
        $outputTaxUnits = $outputRows->reduce(fn ($c, $r) => $c + $this->toUnits($r['tax_amount']), 0);
        $expenseTaxUnits = $expenseRows->reduce(fn ($c, $r) => $c + $this->toUnits($r['tax_amount']), 0);
        $netTaxUnits = $outputTaxUnits - $inputTaxUnits - $expenseTaxUnits;

        return [
            'summary' => [
                'output_tax'  => $this->fromUnits($outputTaxUnits),
                'input_tax'   => $this->fromUnits($inputTaxUnits),
                'expense_tax' => $this->fromUnits($expenseTaxUnits),
                'net_tax'     => $this->fromUnits($netTaxUnits),
            ],
            'tabs' => [
                'input'   => $inputRows->values(),
                'output'  => $outputRows->values(),
                'expense' => $expenseRows->values(),
            ],
        ];
    }
}
