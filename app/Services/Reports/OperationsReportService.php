<?php

namespace App\Services\Reports;

use App\Models\Expense;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\SellingPriceGroup;
use App\Services\JournalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OperationsReportService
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

    public function getSerialsProfit(array $filters, array $allowedBranchIds, bool $canViewCost = true, bool $canViewProfit = true): array
    {
        $branchIds = !empty($filters['branch_id']) && in_array((int) $filters['branch_id'], $allowedBranchIds, true)
            ? [(int) $filters['branch_id']]
            : $allowedBranchIds;

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $q = DB::table('sale_line_serials as sls')
            ->join('product_serials as ps', 'ps.id', '=', 'sls.serial_id')
            ->join('sale_order_lines as sol', 'sol.id', '=', 'sls.sale_order_line_id')
            ->join('sale_orders as so', 'so.id', '=', 'sol.sale_order_id')
            ->join('products as p', 'p.id', '=', 'ps.product_id')
            ->whereIn('so.branch_id', $branchIds)
            ->whereNotIn('so.status', ['draft', 'cancelled'])
            ->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('sale_return_line_serials as srls')
                    ->join('sale_return_lines as srl', 'srl.id', '=', 'srls.sale_return_line_id')
                    ->join('sale_returns as sr', 'sr.id', '=', 'srl.sale_return_id')
                    ->whereColumn('srls.serial_id', 'sls.serial_id')
                    ->where('sr.status', 'confirmed')
                    ->where(function ($link) {
                        $link->whereColumn('srl.original_line_id', 'sol.id')
                             ->orWhere(function ($fallback) {
                                 $fallback->whereNull('srl.original_line_id')
                                          ->whereColumn('sr.original_sale_id', 'so.id');
                             });
                    });
            });

        if ($dateFrom) {
            $q->whereDate('so.date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $q->whereDate('so.date', '<=', $dateTo);
        }
        if (!empty($filters['warehouse_id'])) {
            $q->where('so.warehouse_id', (int) $filters['warehouse_id']);
        }
        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $q->where(function ($w) use ($search) {
                $w->where('ps.serial_number', 'like', "%{$search}%")
                  ->orWhere('ps.imei1', 'like', "%{$search}%")
                  ->orWhere('ps.imei2', 'like', "%{$search}%");
            });
        }

        $rawRows = $q->selectRaw('
                ps.id,
                ps.serial_number,
                ps.imei1,
                ps.imei2,
                p.name as product_name,
                so.order_number,
                DATE(so.date) as order_date,
                sol.quantity as line_quantity,
                sol.unit_price as unit_price,
                sol.discount_amount as line_discount_amount,
                so.subtotal as order_subtotal,
                so.discount_amount as order_discount_amount,
                sls.cost_price as cost_price
            ')
            ->orderByDesc('so.date')
            ->orderByDesc('sls.id')
            ->limit(500)
            ->get();

        $totalSaleUnits = 0;
        $totalCostUnits = 0;
        $dailyBuckets = [];

        $rows = $rawRows->map(function ($r) use ($canViewCost, $canViewProfit, &$totalSaleUnits, &$totalCostUnits, &$dailyBuckets) {
            $qty = max(1.0, (float) ($r->line_quantity ?? 1));
            $grossLine = (float) $r->unit_price * $qty;
            $lineNet = max(0.0, $grossLine - (float) ($r->line_discount_amount ?? 0));
            $orderSub = (float) ($r->order_subtotal ?? 0);
            $orderDisc = (float) ($r->order_discount_amount ?? 0);
            $headerShare = ($orderSub > 0 && $orderDisc > 0)
                ? ($orderDisc * ($lineNet / $orderSub))
                : 0.0;
            $netUnitPrice = max(0.0, ($lineNet - $headerShare) / $qty);

            $saleUnits = $this->toUnits(round($netUnitPrice, 2));
            $costUnits = $this->toUnits($r->cost_price);
            $profitUnits = $saleUnits - $costUnits;

            $totalSaleUnits += $saleUnits;
            $totalCostUnits += $costUnits;

            $dateKey = (string) $r->order_date;
            if (!isset($dailyBuckets[$dateKey])) {
                $dailyBuckets[$dateKey] = [
                    'date'          => $dateKey,
                    'devices_count' => 0,
                    'sale_units'    => 0,
                    'cost_units'    => 0,
                ];
            }
            $dailyBuckets[$dateKey]['devices_count']++;
            $dailyBuckets[$dateKey]['sale_units'] += $saleUnits;
            $dailyBuckets[$dateKey]['cost_units'] += $costUnits;

            return [
                'id'             => $r->id,
                'serial_number'  => $r->serial_number,
                'imei_1'         => $r->imei1 ?: '—',
                'imei_2'         => $r->imei2 ?: '—',
                'product_name'   => $r->product_name,
                'order_number'   => $r->order_number,
                'order_date'     => $dateKey,
                'sale_price'     => $this->fromUnits($saleUnits),
                'net_sale_price' => $this->fromUnits($saleUnits),
                'cost_price'     => $canViewCost ? $this->fromUnits($costUnits) : null,
                'profit'         => $canViewProfit ? $this->fromUnits($profitUnits) : null,
            ];
        })->values();

        krsort($dailyBuckets);
        $dailySummary = collect($dailyBuckets)->map(function ($bucket) use ($canViewCost, $canViewProfit) {
            $sales = $this->fromUnits($bucket['sale_units']);
            $cost = $this->fromUnits($bucket['cost_units']);
            $profitUnits = $bucket['sale_units'] - $bucket['cost_units'];
            $profit = $this->fromUnits($profitUnits);
            $margin = $sales > 0 ? round(($profit / $sales) * 100, 2) : 0.0;

            return [
                'date'            => $bucket['date'],
                'devices_count'   => $bucket['devices_count'],
                'total_net_sales' => $sales,
                'total_cost'      => $canViewCost ? $cost : null,
                'total_profit'    => $canViewProfit ? $profit : null,
                'profit_margin'   => $canViewProfit ? $margin : null,
            ];
        })->values();

        $totalSales = $this->fromUnits($totalSaleUnits);
        $totalCost = $this->fromUnits($totalCostUnits);
        $totalProfit = $this->fromUnits($totalSaleUnits - $totalCostUnits);
        $overallMargin = $totalSales > 0 ? round(($totalProfit / $totalSales) * 100, 2) : 0.0;

        return [
            'rows'          => $rows,
            'daily_summary' => $dailySummary,
            'summary'       => [
                'devices_count'   => $rows->count(),
                'total_net_sales' => $totalSales,
                'total_cost'      => $canViewCost ? $totalCost : null,
                'total_profit'    => $canViewProfit ? $totalProfit : null,
                'profit_margin'   => $canViewProfit ? $overallMargin : null,
            ],
        ];
    }

    public function getExpensesReport(array $filters, array $allowedBranchIds): array
    {
        $branchIds = !empty($filters['branch_id']) && in_array((int) $filters['branch_id'], $allowedBranchIds, true)
            ? [(int) $filters['branch_id']]
            : $allowedBranchIds;

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $q = Expense::query()
            ->with(['category:id,name', 'branch:id,name'])
            ->whereIn('branch_id', $branchIds);

        if ($dateFrom) $q->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $q->whereDate('date', '<=', $dateTo);

        $expenses = $q->orderByDesc('date')->get();

        $rows = $expenses->map(fn ($e) => [
            'id'           => $e->id,
            'expense_date' => (string) $e->date,
            'reference_no' => $e->expense_number ?? $e->reference ?? ('EXP-' . $e->id),
            'category'     => $e->category?->name ?? 'عام',
            'branch'       => $e->branch?->name ?? '—',
            'total_amount' => $this->fromUnits($this->toUnits($e->total_amount)),
            'notes'        => $e->notes ?? '—',
        ]);

        $chart = $expenses->groupBy(fn ($e) => $e->category?->name ?? 'عام')
            ->map(function ($group, $label) {
                $sumUnits = $group->reduce(fn ($c, $e) => $c + $this->toUnits($e->total_amount), 0);
                return [
                    'label' => $label,
                    'value' => $this->fromUnits($sumUnits),
                ];
            })->values();

        $totalUnits = $expenses->reduce(fn ($c, $e) => $c + $this->toUnits($e->total_amount), 0);

        return [
            'summary' => [
                'total_expenses' => $this->fromUnits($totalUnits),
                'count'          => $expenses->count(),
            ],
            'chart' => $chart,
            'rows'  => $rows->values(),
        ];
    }

    public function getShiftRegisterReport(array $filters, array $allowedBranchIds): array
    {
        $branchIds = !empty($filters['branch_id']) && in_array((int) $filters['branch_id'], $allowedBranchIds, true)
            ? [(int) $filters['branch_id']]
            : $allowedBranchIds;

        $sessions = PosSession::query()
            ->with(['user:id,name', 'branch:id,name'])
            ->whereIn('branch_id', $branchIds)
            ->orderByDesc('opened_at')
            ->limit(200)
            ->get();

        $rows = $sessions->map(function ($s) {
            $openUnits = $this->toUnits($s->opening_balance ?? 0);
            $expectedUnits = $this->toUnits($s->expected_closing ?? 0);
            $actualUnits = $this->toUnits($s->actual_closing ?? 0);
            $diffUnits = $s->difference !== null
                ? $this->toUnits($s->difference)
                : ($actualUnits - $expectedUnits);

            return [
                'id'              => $s->id,
                'session_number'  => $s->session_number ?? ('POS-' . $s->id),
                'user_name'       => $s->user?->name ?? '—',
                'branch_name'     => $s->branch?->name ?? '—',
                'opened_at'       => (string) $s->opened_at,
                'closed_at'       => $s->closed_at ? (string) $s->closed_at : 'مفتوحة',
                'status'          => $s->status ?? ($s->closed_at ? 'closed' : 'open'),
                'opening_cash'    => $this->fromUnits($openUnits),
                'expected_cash'   => $this->fromUnits($expectedUnits),
                'closing_cash'    => $this->fromUnits($actualUnits),
                'difference'      => $this->fromUnits($diffUnits),
            ];
        });

        return ['rows' => $rows->values()];
    }

    public function getShiftRegisterDetails(int $sessionId, array $allowedBranchIds): ?array
    {
        $session = PosSession::query()
            ->with(['user:id,name', 'branch:id,name', 'warehouse:id,name', 'treasury:id,name'])
            ->whereIn('branch_id', $allowedBranchIds)
            ->find($sessionId);

        if (!$session) {
            return null;
        }

        $ordersStats = DB::table('sale_orders')
            ->where('pos_session_id', $session->id)
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->selectRaw('COUNT(*) as orders_count, COALESCE(SUM(total_amount), 0) as orders_total, COALESCE(SUM(paid_amount), 0) as paid_total')
            ->first();

        return [
            'id'               => $session->id,
            'session_number'   => $session->session_number ?? ('POS-' . $session->id),
            'user_name'        => $session->user?->name ?? '—',
            'branch_name'      => $session->branch?->name ?? '—',
            'warehouse_name'   => $session->warehouse?->name ?? '—',
            'treasury_name'    => $session->treasury?->name ?? '—',
            'opened_at'        => (string) $session->opened_at,
            'closed_at'        => $session->closed_at ? (string) $session->closed_at : 'مفتوحة',
            'status'           => $session->status ?? 'open',
            'opening_balance'  => $this->fromUnits($this->toUnits($session->opening_balance ?? 0)),
            'expected_closing' => $this->fromUnits($this->toUnits($session->expected_closing ?? 0)),
            'actual_closing'   => $this->fromUnits($this->toUnits($session->actual_closing ?? 0)),
            'difference'       => $this->fromUnits($this->toUnits($session->difference ?? 0)),
            'orders_count'     => (int) ($ordersStats->orders_count ?? 0),
            'orders_total'     => $this->fromUnits($this->toUnits($ordersStats->orders_total ?? 0)),
            'paid_total'       => $this->fromUnits($this->toUnits($ordersStats->paid_total ?? 0)),
            'notes'            => $session->notes ?? '—',
        ];
    }

    public function getDamagedStockDetails(int $damagedStockId, array $allowedBranchIds): ?array
    {
        $record = \App\Models\DamagedStock::query()
            ->with(['warehouse:id,name', 'branch:id,name', 'creator:id,name', 'lines.product:id,name,sku'])
            ->whereIn('branch_id', $allowedBranchIds)
            ->find($damagedStockId);

        if (!$record) {
            return null;
        }

        return [
            'id'               => $record->id,
            'reference_number' => $record->reference_number ?? ('DMG-' . $record->id),
            'date'             => (string) $record->date,
            'branch_name'      => $record->branch?->name ?? '—',
            'warehouse_name'   => $record->warehouse?->name ?? '—',
            'damage_type'      => $record->damage_type === 'abnormal' ? 'غير عادي' : 'عادي',
            'status'           => $record->status,
            'total_cost'       => $this->fromUnits($this->toUnits($record->total_cost ?? 0)),
            'recovered_amount' => $this->fromUnits($this->toUnits($record->recovered_amount ?? 0)),
            'notes'            => $record->notes ?? '—',
            'creator_name'     => $record->creator?->name ?? '—',
            'lines'            => $record->lines->map(fn ($l) => [
                'id'           => $l->id,
                'product_name' => $l->product?->name ?? '—',
                'sku'          => $l->product?->sku ?? '—',
                'quantity'     => (float) $l->quantity,
                'unit_cost'    => $this->fromUnits($this->toUnits($l->unit_cost ?? 0)),
                'total_cost'   => $this->fromUnits($this->toUnits($l->total_cost ?? 0)),
            ])->values(),
        ];
    }

    public function updateProductPrice(int $productId, string $sellingPrice, ?int $groupId = null): array
    {
        $product = Product::findOrFail($productId);
        $units = $this->toUnits($sellingPrice);
        $normalized = $this->fromUnits($units);

        if ($groupId !== null) {
            $group = SellingPriceGroup::where('is_active', true)->find($groupId);
            if (!$group) {
                abort(422, 'مجموعة الأسعار غير موجودة أو غير نشطة.');
            }

            $existing = \App\Models\ProductPriceGroupPrice::query()
                ->where('product_id', $product->id)
                ->whereNull('variation_id')
                ->where('selling_price_group_id', $groupId)
                ->first();

            $oldPrice = $existing ? (string) $existing->price : null;

            \App\Models\ProductPriceGroupPrice::updateOrCreate(
                [
                    'product_id'             => $product->id,
                    'variation_id'           => null,
                    'selling_price_group_id' => $groupId,
                ],
                ['price' => $normalized]
            );

            \App\Services\ActivityLogService::log(
                'price_group_updated',
                'Product',
                $product->id,
                ['selling_price_group_id' => $groupId, 'price' => $oldPrice],
                ['selling_price_group_id' => $groupId, 'price' => $normalized]
            );

            return [
                'id'                     => $product->id,
                'selling_price_group_id' => $groupId,
                'selling_price'          => $normalized,
            ];
        }

        $oldPrice = (string) $product->selling_price;
        $product->selling_price = $normalized;
        $product->save();

        \App\Services\ActivityLogService::log(
            'price_updated',
            'Product',
            $product->id,
            ['selling_price' => $oldPrice],
            ['selling_price' => $normalized]
        );

        return [
            'id'            => $product->id,
            'selling_price' => $normalized,
        ];
    }

    public function getPriceListReport(array $filters): array
    {
        $groups = SellingPriceGroup::query()
            ->where('is_active', true)
            ->select('id', 'name')
            ->orderBy('id')
            ->get();

        $groupPrices = \App\Models\ProductPriceGroupPrice::query()
            ->whereNull('variation_id')
            ->get()
            ->groupBy('product_id');

        $q = Product::query()
            ->with(['category:id,name'])
            ->select('id', 'name', 'sku', 'category_id', 'selling_price');

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $q->where(fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
        }

        $products = $q->orderBy('name')
            ->limit(500)
            ->get()
            ->map(function ($p) use ($groups, $groupPrices) {
                $row = [
                    'id'            => $p->id,
                    'name'          => $p->name,
                    'sku'           => $p->sku ?? '—',
                    'category'      => $p->category?->name ?? '—',
                    'selling_price' => $this->fromUnits($this->toUnits($p->selling_price ?? 0)),
                ];

                $pPrices = ($groupPrices->get($p->id) ?? collect())->keyBy('selling_price_group_id');
                foreach ($groups as $g) {
                    $gp = $pPrices->get($g->id);
                    $row['group_' . $g->id] = $gp ? $this->fromUnits($this->toUnits($gp->price)) : null;
                }

                return $row;
            });

        return [
            'groups' => $groups,
            'rows'   => $products->values(),
        ];
    }

    public function getActivityLogReport(array $filters, ?int $onlyUserId = null): array
    {
        if (!Schema::hasTable('activity_logs')) {
            return [
                'available' => false,
                'rows'      => [],
            ];
        }

        $q = \App\Models\ActivityLog::query()->with('user:id,name');

        if ($onlyUserId !== null) {
            $q->where('user_id', $onlyUserId);
        }

        if (!empty($filters['action'])) {
            $q->where('action', $filters['action']);
        }

        if (!empty($filters['search'])) {
            $s = trim((string) $filters['search']);
            $q->where(fn ($aq) => $aq->where('action', 'like', "%{$s}%")->orWhere('model_type', 'like', "%{$s}%"));
        }

        $rows = $q->orderByDesc('id')
            ->limit(300)
            ->get()
            ->map(fn ($r) => [
                'id'         => $r->id,
                'created_at' => (string) $r->created_at,
                'user_name'  => $r->user?->name ?? 'النظام',
                'action'     => $r->action,
                'subject'    => $r->model_type . ' #' . $r->model_id,
                'ip_address' => $r->ip_address ?? '—',
            ]);

        return [
            'available' => true,
            'rows'      => $rows->values(),
        ];
    }
}
