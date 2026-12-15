<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductSerial;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\SerializedStocktakingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StocktakingReportController extends Controller
{
    /**
     * تقرير جرد الأجهزة بالسيريال (Serialized Stocktaking Report)
     */
    public function serials(Request $request, SerializedStocktakingService $service): Response
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->can('inventory.view') || $user->can('inventory.stocktaking_sale.view') || $user->can('inventory.stocktaking_cost.view')),
            403,
            'غير مصرح لك بعرض تقرير جرد الأجهزة بالسيريال.'
        );

        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        $canViewCost = (bool) ($user->can('inventory.view_cost'));

        $query = $service->buildSerialsQuery($request, $allowedWarehouseIds);
        $kpis = $service->computeKpis($query, $canViewCost);

        $perPage = min(max((int) $request->input('per_page', 25), 10), 100);
        $serials = $query->paginate($perPage)->withQueryString();
        $serials->getCollection()->transform(fn (ProductSerial $s) => $service->transformSerialRow($s, $canViewCost));

        $allowedBranchIds = Warehouse::whereIn('id', $allowedWarehouseIds)->pluck('branch_id')->unique()->filter();

        return Inertia::render('Inventory/Reports/StocktakingSerials', [
            'serials'     => $serials,
            'kpis'        => $kpis,
            'canViewCost' => $canViewCost,
            'filters'     => [
                'branch_id'    => $request->input('branch_id', ''),
                'warehouse_id' => $request->input('warehouse_id', ''),
                'category_id'  => $request->input('category_id', ''),
                'brand_id'     => $request->input('brand_id', ''),
                'status'       => $request->input('status', 'in_stock'),
                'search'       => $request->input('search', ''),
                'per_page'     => $perPage,
            ],
            'branches'    => Branch::whereIn('id', $allowedBranchIds)->select('id', 'name')->get(),
            'warehouses'  => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name', 'branch_id')->get(),
            'categories'  => ProductCategory::select('id', 'name')->orderBy('name')->get(),
            'brands'      => Brand::select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    /**
     * تصدير جرد الأجهزة بالسيريال إلى Excel (.xlsx) أو CSV
     */
    public function exportSerials(Request $request, SerializedStocktakingService $service): StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->can('inventory.view') || $user->can('inventory.stocktaking_sale.view') || $user->can('inventory.stocktaking_cost.view')),
            403,
            'غير مصرح لك بتصدير تقرير جرد الأجهزة بالسيريال.'
        );

        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        $canViewCost = (bool) ($user->can('inventory.view_cost'));

        if ($request->query('format') === 'csv') {
            return $service->exportCsv($request, $allowedWarehouseIds, $canViewCost);
        }

        return $service->exportXlsx($request, $allowedWarehouseIds, $canViewCost);
    }

    /**
     * تقرير جرد بسعر التكلفة (Stocktaking at Cost Price)
     */
    public function cost(Request $request): Response|StreamedResponse
    {
        abort_unless($request->user()?->can('inventory.stocktaking_cost.view'), 403, 'غير مصرح لك بعرض تقرير الجرد بسعر التكلفة.');

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        $canViewCost = $user?->can('inventory.view_cost') ?? false;

        $query = $this->buildBaseBalancesQuery($request, $allowedWarehouseIds, $user);

        if ($request->query('export') === 'csv') {
            return $this->exportCostCsv($query, $canViewCost);
        }

        $perPage = min(max((int) $request->input('per_page', 25), 10), 100);
        $balances = $query->paginate($perPage)->withQueryString();

        $serialCounts = $this->getSerialCounts($allowedWarehouseIds);
        $pageProductIds = $balances->getCollection()->pluck('product_id')->unique()->filter()->values();
        $movementMetrics = $this->getProductMovementMetrics($pageProductIds, $allowedWarehouseIds);

        $totalValuationCost = 0;
        $totalQty = 0;

        $balances->getCollection()->transform(function ($item) use ($serialCounts, $movementMetrics, $canViewCost, &$totalValuationCost, &$totalQty) {
            $product = $item->product;
            if (!$product) {
                return $item;
            }

            if ($product->tracking_type === 'serial') {
                $varKey = $item->variation_id ?? 0;
                $key = "{$item->product_id}_{$item->warehouse_id}_{$varKey}";
                $item->current_stock = (float) ($serialCounts->get($key)?->in_stock_count ?? 0);
            } else {
                $item->current_stock = (float) $item->quantity;
            }

            $item->barcode = $product->barcode ?? $item->variation?->sku ?? $product->sku ?? '';

            $unitCost = $canViewCost ? (float) $item->avg_cost : 0;
            $item->unit_cost = $unitCost;
            $item->total_cost = round($item->current_stock * $unitCost, 4);

            $metrics = $movementMetrics->get($item->product_id) ?? (object) ['sold' => 0, 'transferred' => 0, 'adjusted' => 0];
            $item->sold_quantity = (float) $metrics->sold;
            $item->transferred_quantity = (float) $metrics->transferred;
            $item->adjusted_quantity = (float) $metrics->adjusted;

            $totalQty += $item->current_stock;
            $totalValuationCost += $item->total_cost;

            return $item;
        });

        return Inertia::render('Inventory/Reports/StocktakingCost', [
            'balances'    => $balances,
            'filters'     => $request->only(['warehouse_id', 'category_id', 'search', 'per_page']),
            'warehouses'  => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name')->get(),
            'categories'  => ProductCategory::select('id', 'name')->get(),
            'canViewCost' => $canViewCost,
            'summary'     => [
                'total_quantity' => round($totalQty, 2),
                'total_cost'     => round($totalValuationCost, 2),
            ],
        ]);
    }

    /**
     * تقرير جرد بسعر البيع (Stocktaking at Selling Price)
     */
    public function sale(Request $request): Response|StreamedResponse
    {
        abort_unless($request->user()?->can('inventory.stocktaking_sale.view'), 403, 'غير مصرح لك بعرض تقرير الجرد بسعر البيع.');

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        $canViewCost = $user?->can('inventory.view_cost') ?? false;

        $query = $this->buildBaseBalancesQuery($request, $allowedWarehouseIds, $user);

        if ($request->query('export') === 'csv') {
            return $this->exportSaleCsv($query, $allowedWarehouseIds, $canViewCost);
        }

        $perPage = min(max((int) $request->input('per_page', 25), 10), 100);
        $balances = $query->paginate($perPage)->withQueryString();

        $serialCounts = $this->getSerialCounts($allowedWarehouseIds);

        // Fetch movement metrics (sold, transferred, adjusted) for products on this page
        $pageProductIds = $balances->getCollection()->pluck('product_id')->unique()->filter()->values();
        $movementMetrics = $this->getProductMovementMetrics($pageProductIds, $allowedWarehouseIds);

        $totalValuationSale = 0;
        $totalValuationCost = 0;
        $totalQty = 0;

        $balances->getCollection()->transform(function ($item) use ($serialCounts, $movementMetrics, $canViewCost, &$totalValuationSale, &$totalValuationCost, &$totalQty) {
            $product = $item->product;
            if (!$product) {
                return $item;
            }

            if ($product->tracking_type === 'serial') {
                $varKey = $item->variation_id ?? 0;
                $key = "{$item->product_id}_{$item->warehouse_id}_{$varKey}";
                $item->current_stock = (float) ($serialCounts->get($key)?->in_stock_count ?? 0);
            } else {
                $item->current_stock = (float) $item->quantity;
            }

            $unitSale = (float) ($item->variation?->selling_price ?? $product->selling_price ?? 0);
            $item->barcode = $product->barcode ?? $item->variation?->sku ?? $product->sku ?? '';
            $item->unit_sale_price = $unitSale;
            $item->total_sale = round($item->current_stock * $unitSale, 4);

            // Apply inventory.view_cost: strip cost fields if no permission
            if ($canViewCost) {
                $item->avg_cost   = (float) $item->avg_cost;
                $item->total_cost = round($item->current_stock * (float) $item->avg_cost, 4);
                $totalValuationCost += $item->total_cost;
            } else {
                unset($item->avg_cost);
                unset($item->total_cost);
            }

            $metrics = $movementMetrics->get($item->product_id) ?? (object) ['sold' => 0, 'transferred' => 0, 'adjusted' => 0];
            $item->sold_quantity = (float) $metrics->sold;
            $item->transferred_quantity = (float) $metrics->transferred;
            $item->adjusted_quantity = (float) $metrics->adjusted;

            $totalQty += $item->current_stock;
            $totalValuationSale += $item->total_sale;

            return $item;
        });

        $summary = [
            'total_quantity' => round($totalQty, 2),
            'total_sale'     => round($totalValuationSale, 2),
        ];
        if ($canViewCost) {
            $summary['total_cost'] = round($totalValuationCost, 2);
        }

        return Inertia::render('Inventory/Reports/StocktakingSale', [
            'balances'     => $balances,
            'filters'      => $request->only(['warehouse_id', 'category_id', 'search', 'per_page']),
            'warehouses'   => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name')->get(),
            'categories'   => ProductCategory::select('id', 'name')->get(),
            'canViewCost'  => $canViewCost,
            'summary'      => $summary,
        ]);
    }

    /**
     * تقرير جرد بدون أسعار (Stocktaking without Prices - Physical Count Sheet)
     * Strips cost and price entirely from Inertia props.
     */
    public function noPrice(Request $request): Response|StreamedResponse
    {
        abort_unless($request->user()?->can('inventory.stocktaking_no_price.view'), 403, 'غير مصرح لك بعرض تقرير الجرد بدون أسعار.');

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);

        $query = StockBalance::query()
            ->with([
                'product:id,name,sku,barcode,item_no,supplier_product_code,tracking_type,category_id,unit_id,reorder_level',
                'product.category:id,name',
                'product.unit:id,name,symbol',
                'variation:id,name,sku',
                'warehouse:id,name,branch_id',
                'warehouse.branch:id,name',
            ])
            ->whereIn('warehouse_id', $allowedWarehouseIds);

        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $query->whereHas('warehouse', fn ($wq) => $wq->where('branch_id', $user->branch_id));
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('category_id')) {
            $catId = $request->category_id;
            $query->whereHas('product', fn ($pq) => $pq->where('category_id', $catId));
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->whereHas('product', function ($pq) use ($search) {
                $pq->where('name', 'like', "%{$search}%")
                   ->orWhere('sku', 'like', "%{$search}%")
                   ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($request->query('export') === 'csv') {
            return $this->exportNoPriceCsv($query);
        }

        $perPage = min(max((int) $request->input('per_page', 25), 10), 100);
        $balances = $query->paginate($perPage)->withQueryString();

        $serialCounts = $this->getSerialCounts($allowedWarehouseIds);
        $pageProductIds = $balances->getCollection()->pluck('product_id')->unique()->filter()->values();
        $movementMetrics = $this->getProductMovementMetrics($pageProductIds, $allowedWarehouseIds);
        $totalQty = 0;

        $balances->getCollection()->transform(function ($item) use ($serialCounts, $movementMetrics, &$totalQty) {
            $product = $item->product;
            if (!$product) {
                return $item;
            }

            if ($product->tracking_type === 'serial') {
                $varKey = $item->variation_id ?? 0;
                $key = "{$item->product_id}_{$item->warehouse_id}_{$varKey}";
                $item->current_stock = (float) ($serialCounts->get($key)?->in_stock_count ?? 0);
            } else {
                $item->current_stock = (float) $item->quantity;
            }

            $item->barcode = $product->barcode ?? $item->variation?->sku ?? $product->sku ?? '';
            $metrics = $movementMetrics->get($item->product_id) ?? (object) ['sold' => 0, 'transferred' => 0, 'adjusted' => 0];
            $item->sold_quantity = (float) $metrics->sold;
            $item->transferred_quantity = (float) $metrics->transferred;
            $item->adjusted_quantity = (float) $metrics->adjusted;

            $totalQty += $item->current_stock;

            // Strict stripping of all price/cost attributes
            unset($item->avg_cost);
            unset($item->unit_cost);
            unset($item->total_cost);
            unset($item->unit_sale_price);
            unset($item->total_sale);
            unset($product->cost_price);
            unset($product->selling_price);
            if ($item->variation) {
                unset($item->variation->cost_price);
                unset($item->variation->selling_price);
            }

            return $item;
        });

        return Inertia::render('Inventory/Reports/StocktakingNoPrice', [
            'balances'   => $balances,
            'filters'    => $request->only(['warehouse_id', 'category_id', 'search', 'per_page']),
            'warehouses' => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name')->get(),
            'categories' => ProductCategory::select('id', 'name')->get(),
            'summary'    => [
                'total_quantity' => round($totalQty, 2),
            ],
        ]);
    }

    /**
     * ملخص تقرير المخزون (Inventory Summary Report) - Dynamic Cross-Tab Matrix
     */
    public function summary(Request $request): Response|StreamedResponse
    {
        abort_unless($request->user()?->can('inventory.summary_report.view'), 403, 'غير مصرح لك بعرض ملخص تقرير المخزون.');

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        $canViewCost = $user?->can('inventory.view_cost') ?? false;

        $warehouses = Warehouse::whereIn('id', $allowedWarehouseIds)
            ->select('id', 'name')
            ->orderBy('id')
            ->get();

        $productQuery = Product::query()
            ->with(['unit:id,name,symbol', 'category:id,name'])
            ->where('is_active', true);

        if ($user && !$user->can('branches.view_all') && !$user->branch_id) {
            $productQuery->whereRaw('1 = 0');
        }

        if ($request->filled('category_id')) {
            $productQuery->where('category_id', $request->category_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $productQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($request->query('export') === 'csv') {
            return $this->exportSummaryMatrixCsv($productQuery, $warehouses, $allowedWarehouseIds, $canViewCost);
        }

        $perPage = min(max((int) $request->input('per_page', 25), 10), 100);
        $products = $productQuery->paginate($perPage)->withQueryString();

        $pageProductIds = $products->getCollection()->pluck('id')->toArray();

        // Single aggregate query to fetch stock balances for products on this page across allowed warehouses
        $balances = StockBalance::whereIn('product_id', $pageProductIds)
            ->whereIn('warehouse_id', $allowedWarehouseIds)
            ->groupBy('product_id', 'warehouse_id')
            ->select('product_id', 'warehouse_id', DB::raw('SUM(quantity) as qty'), DB::raw('AVG(avg_cost) as avg_cost'))
            ->get();

        $balancesMap = [];
        foreach ($balances as $b) {
            $balancesMap[$b->product_id][$b->warehouse_id] = (float) $b->qty;
        }

        $products->getCollection()->transform(function ($prod) use ($balancesMap, $warehouses, $canViewCost) {
            $whQuantities = [];
            $rowTotalQty = 0;

            foreach ($warehouses as $wh) {
                $qty = $balancesMap[$prod->id][$wh->id] ?? 0;
                $whQuantities[$wh->id] = $qty;
                $rowTotalQty += $qty;
            }

            $prod->warehouse_quantities = $whQuantities;
            $prod->total_quantity = $rowTotalQty;

            $cost = $canViewCost ? (float) ($prod->cost_price ?? 0) : 0;
            $prod->unit_cost = $cost;
            $prod->total_valuation = round($rowTotalQty * $cost, 2);

            return $prod;
        });

        // Column totals across all allowed warehouses in a single aggregate query
        $warehouseTotalsRaw = StockBalance::whereIn('warehouse_id', $allowedWarehouseIds)
            ->groupBy('warehouse_id')
            ->select('warehouse_id', DB::raw('SUM(quantity) as sum_qty'), DB::raw('SUM(quantity * avg_cost) as sum_cost'))
            ->get()
            ->keyBy('warehouse_id');

        $columnTotals = [];
        $grandTotalQty = 0;
        $grandTotalCost = 0;

        foreach ($warehouses as $wh) {
            $sumQty = (float) ($warehouseTotalsRaw->get($wh->id)?->sum_qty ?? 0);
            $sumCost = (float) ($warehouseTotalsRaw->get($wh->id)?->sum_cost ?? 0);
            $columnTotals[$wh->id] = $sumQty;
            $grandTotalQty += $sumQty;
            $grandTotalCost += $sumCost;
        }

        return Inertia::render('Inventory/Reports/SummaryReport', [
            'products'     => $products,
            'balances'     => $products,
            'warehouses'   => $warehouses,
            'categories'   => ProductCategory::select('id', 'name')->get(),
            'filters'      => $request->only(['category_id', 'search', 'per_page']),
            'canViewCost'  => $canViewCost,
            'columnTotals' => $columnTotals,
            'grandTotals'  => [
                'total_quantity' => round($grandTotalQty, 2),
                'total_cost'     => $canViewCost ? round($grandTotalCost, 2) : 0,
            ],
        ]);
    }

    /**
     * سجل مخزون المنتج (بطاقة الصنف - Product Stock Ledger)
     */
    public function productLedger(Request $request, ?Product $product = null): Response|StreamedResponse
    {
        abort_unless(
            $request->user()?->can('inventory.stocktaking_cost.view') ||
            $request->user()?->can('inventory.stocktaking_sale.view') ||
            $request->user()?->can('inventory.summary_report.view'),
            403,
            'غير مصرح لك بعرض سجل مخزون المنتج.'
        );

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);

        if (!$product) {
            if ($request->filled('product_id')) {
                $product = Product::find($request->product_id);
            }
            if (!$product) {
                $product = Product::where('is_active', true)->first();
            }
        }

        if (!$product) {
            abort(404, 'لم يتم العثور على أي منتج.');
        }

        $product->load(['unit:id,name,symbol', 'category:id,name']);

        $query = StockMovement::query()
            ->with(['warehouse:id,name', 'variation:id,name,sku', 'creator:id,name'])
            ->where('product_id', $product->id)
            ->whereIn('warehouse_id', $allowedWarehouseIds);

        if ($user && !$user->can('branches.view_all') && !$user->branch_id) {
            $query->whereRaw('1 = 0');
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->query('export') === 'csv') {
            return $this->exportLedgerCsv($query, $product);
        }

        $perPage = min(max((int) $request->input('per_page', 25), 10), 100);
        $movements = $query->latest('id')->paginate($perPage)->withQueryString();

        // Calculate running balance for the current view
        $currentBalance = StockBalance::where('product_id', $product->id)
            ->whereIn('warehouse_id', $allowedWarehouseIds)
            ->when($request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->sum('quantity');

        $allProducts = Product::where('is_active', true)->select('id', 'name', 'sku', 'barcode')->orderBy('name')->get();

        return Inertia::render('Inventory/Reports/ProductLedger', [
            'product'        => $product,
            'allProducts'    => $allProducts,
            'movements'      => $movements,
            'currentBalance' => (float) $currentBalance,
            'filters'        => $request->only(['warehouse_id', 'date_from', 'date_to', 'per_page']),
            'warehouses'     => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name')->get(),
        ]);
    }

    private function buildBaseBalancesQuery(Request $request, array $allowedWarehouseIds, ?object $user)
    {
        $query = StockBalance::query()
            ->with([
                'product:id,name,sku,barcode,item_no,supplier_product_code,tracking_type,category_id,unit_id,selling_price,cost_price,reorder_level',
                'product.category:id,name',
                'product.unit:id,name,symbol',
                'variation:id,name,sku,selling_price,cost_price',
                'warehouse:id,name,branch_id',
                'warehouse.branch:id,name',
            ])
            ->whereIn('warehouse_id', $allowedWarehouseIds);

        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $query->whereHas('warehouse', fn ($wq) => $wq->where('branch_id', $user->branch_id));
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('category_id')) {
            $catId = $request->category_id;
            $query->whereHas('product', fn ($pq) => $pq->where('category_id', $catId));
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->whereHas('product', function ($pq) use ($search) {
                $pq->where('name', 'like', "%{$search}%")
                   ->orWhere('sku', 'like', "%{$search}%")
                   ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    private function getSerialCounts(array $allowedWarehouseIds)
    {
        return ProductSerial::where('status', 'in_stock')
            ->whereIn('warehouse_id', $allowedWarehouseIds)
            ->selectRaw('product_id, warehouse_id, COALESCE(variation_id, 0) as var_key, COUNT(*) as in_stock_count')
            ->groupBy('product_id', 'warehouse_id', 'var_key')
            ->get()
            ->keyBy(fn ($item) => "{$item->product_id}_{$item->warehouse_id}_{$item->var_key}");
    }

    private function getProductMovementMetrics($productIds, array $allowedWarehouseIds)
    {
        $movements = StockMovement::whereIn('product_id', $productIds)
            ->whereIn('warehouse_id', $allowedWarehouseIds)
            ->select('product_id', 'type', DB::raw('SUM(quantity) as total_qty'))
            ->groupBy('product_id', 'type')
            ->get();

        $result = collect();
        foreach ($productIds as $pid) {
            $result->put($pid, (object) ['sold' => 0, 'transferred' => 0, 'adjusted' => 0]);
        }

        foreach ($movements as $m) {
            $entry = $result->get($m->product_id);
            if (!$entry) continue;

            if ($m->type === 'sale_out') {
                $entry->sold += (float) $m->total_qty;
            } elseif (in_array($m->type, ['transfer_out', 'transfer_in'])) {
                $entry->transferred += (float) $m->total_qty;
            } elseif (in_array($m->type, ['adjustment_in', 'adjustment_out', 'damaged_out'])) {
                $entry->adjusted += (float) $m->total_qty;
            }
        }

        return $result;
    }

    private function getAllowedWarehouseIds(?object $user): array
    {
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                return Warehouse::where('branch_id', $user->branch_id)->pluck('id')->toArray();
            }
            return [];
        }
        return Warehouse::pluck('id')->toArray();
    }

    private function exportCostCsv($query, bool $canViewCost): StreamedResponse
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="stocktaking_cost_' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($query, $canViewCost) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['الرمز', 'المنتج', 'المستودع', 'الوحدة', 'الكمية الحالية', 'سعر التكلفة (SAR)', 'إجمالي التكلفة (SAR)']);

            $query->lazyByIdDesc(100)->each(function ($item) use ($handle, $canViewCost) {
                $product = $item->product;
                $cost = $canViewCost ? (float) $item->avg_cost : 0;
                $totalCost = $canViewCost ? round((float) $item->quantity * $cost, 2) : 0;

                fputcsv($handle, [
                    $this->sanitizeCsvCell($product?->sku ?? ''),
                    $this->sanitizeCsvCell($product?->name ?? '—'),
                    $this->sanitizeCsvCell($item->warehouse?->name ?? '—'),
                    $this->sanitizeCsvCell($product?->unit?->name ?? '—'),
                    number_format((float) $item->quantity, 2, '.', ''),
                    $canViewCost ? number_format($cost, 2, '.', '') : '—',
                    $canViewCost ? number_format($totalCost, 2, '.', '') : '—',
                ]);
            });

            fclose($handle);
        }, 200, $headers);
    }

    private function exportSaleCsv($query, array $allowedWarehouseIds, bool $canViewCost = false): StreamedResponse
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="stocktaking_sale_' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($query, $allowedWarehouseIds, $canViewCost) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            $header = ['الباركود', 'الرمز', 'المنتج', 'المستودع', 'الوحدة', 'الكمية الحالية', 'سعر البيع (SAR)', 'إجمالي القيمة البيعية (SAR)', 'المباع', 'المحوّل', 'المعدّل'];
            if ($canViewCost) {
                $header[] = 'متوسط التكلفة (SAR)';
                $header[] = 'إجمالي تقييم التكلفة (SAR)';
            }
            fputcsv($handle, $header);

            $query->lazyByIdDesc(100)->each(function ($item) use ($handle, $allowedWarehouseIds, $canViewCost) {
                $product = $item->product;
                $price = (float) ($item->variation?->selling_price ?? $product?->selling_price ?? 0);
                $totalSale = round((float) $item->quantity * $price, 2);

                $metrics = StockMovement::where('product_id', $item->product_id)
                    ->whereIn('warehouse_id', $allowedWarehouseIds)
                    ->select('type', DB::raw('SUM(quantity) as qty'))
                    ->groupBy('type')
                    ->pluck('qty', 'type');

                $sold = (float) ($metrics['sale_out'] ?? 0);
                $transferred = (float) (($metrics['transfer_out'] ?? 0) + ($metrics['transfer_in'] ?? 0));
                $adjusted = (float) (($metrics['adjustment_in'] ?? 0) + ($metrics['adjustment_out'] ?? 0) + ($metrics['damaged_out'] ?? 0));

                $row = [
                    $this->sanitizeCsvCell($product?->barcode ?? ''),
                    $this->sanitizeCsvCell($product?->sku ?? ''),
                    $this->sanitizeCsvCell($product?->name ?? '—'),
                    $this->sanitizeCsvCell($item->warehouse?->name ?? '—'),
                    $this->sanitizeCsvCell($product?->unit?->name ?? '—'),
                    number_format((float) $item->quantity, 2, '.', ''),
                    number_format($price, 2, '.', ''),
                    number_format($totalSale, 2, '.', ''),
                    number_format($sold, 2, '.', ''),
                    number_format($transferred, 2, '.', ''),
                    number_format($adjusted, 2, '.', ''),
                ];
                if ($canViewCost) {
                    $avgCost = (float) ($item->avg_cost ?? 0);
                    $row[] = number_format($avgCost, 2, '.', '');
                    $row[] = number_format(round((float) $item->quantity * $avgCost, 2), 2, '.', '');
                }
                fputcsv($handle, $row);
            });

            fclose($handle);
        }, 200, $headers);
    }

    private function exportNoPriceCsv($query): StreamedResponse
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="stocktaking_no_price_' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['الرمز', 'المنتج', 'المستودع', 'الوحدة', 'الكمية الدفترية', 'الكمية الفعلية (جرد)', 'ملاحظات الفروقات']);

            $query->lazyByIdDesc(100)->each(function ($item) use ($handle) {
                $product = $item->product;
                fputcsv($handle, [
                    $this->sanitizeCsvCell($product?->sku ?? ''),
                    $this->sanitizeCsvCell($product?->name ?? '—'),
                    $this->sanitizeCsvCell($item->warehouse?->name ?? '—'),
                    $this->sanitizeCsvCell($product?->unit?->name ?? '—'),
                    number_format((float) $item->quantity, 2, '.', ''),
                    '', // Empty for physical count entry
                    '', // Notes
                ]);
            });

            fclose($handle);
        }, 200, $headers);
    }

    private function exportSummaryMatrixCsv($productQuery, $warehouses, array $allowedWarehouseIds, bool $canViewCost): StreamedResponse
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="inventory_summary_matrix_' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($productQuery, $warehouses, $allowedWarehouseIds, $canViewCost) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            $columns = ['الرمز', 'المنتج', 'التصنيف', 'الوحدة'];
            foreach ($warehouses as $wh) {
                $columns[] = $wh->name;
            }
            $columns[] = 'إجمالي الكمية';
            if ($canViewCost) {
                $columns[] = 'سعر التكلفة (SAR)';
                $columns[] = 'إجمالي التقييم (SAR)';
            }
            fputcsv($handle, $columns);

            $productQuery->lazyByIdDesc(100)->each(function ($prod) use ($handle, $warehouses, $allowedWarehouseIds, $canViewCost) {
                $balances = StockBalance::where('product_id', $prod->id)
                    ->whereIn('warehouse_id', $allowedWarehouseIds)
                    ->pluck('quantity', 'warehouse_id');

                $row = [
                    $this->sanitizeCsvCell($prod->sku ?? ''),
                    $this->sanitizeCsvCell($prod->name ?? ''),
                    $this->sanitizeCsvCell($prod->category?->name ?? '—'),
                    $this->sanitizeCsvCell($prod->unit?->name ?? '—'),
                ];

                $totalQty = 0;
                foreach ($warehouses as $wh) {
                    $qty = (float) ($balances[$wh->id] ?? 0);
                    $totalQty += $qty;
                    $row[] = number_format($qty, 2, '.', '');
                }

                $row[] = number_format($totalQty, 2, '.', '');

                if ($canViewCost) {
                    $cost = (float) ($prod->cost_price ?? 0);
                    $row[] = number_format($cost, 2, '.', '');
                    $row[] = number_format($totalQty * $cost, 2, '.', '');
                }

                fputcsv($handle, $row);
            });

            fclose($handle);
        }, 200, $headers);
    }

    private function exportLedgerCsv($query, Product $product): StreamedResponse
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="product_ledger_' . $product->sku . '_' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($query, $product) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['التاريخ والوقت', 'نوع الحركة', 'الاتجاه', 'المستودع', 'المستند المرجعي', 'الكمية', 'التكلفة (SAR)', 'المسؤول']);

            $query->lazyByIdDesc(100)->each(function ($m) use ($handle) {
                fputcsv($handle, [
                    $m->created_at ? $m->created_at->format('Y-m-d H:i') : '',
                    $this->getArabicMovementType($m->type),
                    $m->direction === 'in' ? 'وارد (+)' : 'صادر (-)',
                    $this->sanitizeCsvCell($m->warehouse?->name ?? '—'),
                    $this->sanitizeCsvCell(($m->reference_type ?? '') . ' #' . ($m->reference_id ?? '')),
                    number_format((float) $m->quantity, 2, '.', ''),
                    number_format((float) ($m->unit_cost ?? 0), 2, '.', ''),
                    $this->sanitizeCsvCell($m->creator?->name ?? '—'),
                ]);
            });

            fclose($handle);
        }, 200, $headers);
    }

    private function getArabicMovementType(string $type): string
    {
        return match ($type) {
            'purchase_in'         => 'فاتورة مشتريات (وارد)',
            'purchase_return_out' => 'مرتجع مشتريات (صادر)',
            'sale_out'            => 'فاتورة مبيعات (صادر)',
            'sale_return_in'      => 'مرتجع مبيعات (وارد)',
            'transfer_in'         => 'تحويل مخزني (وارد)',
            'transfer_out'        => 'تحويل مخزني (صادر)',
            'adjustment_in'       => 'إذن إضافة (وارد)',
            'adjustment_out'      => 'إذن صرف (صادر)',
            'damaged_out'         => 'مخزون تالف (صادر)',
            'opening_stock'       => 'رصيد أول المدة (وارد)',
            default               => $type,
        };
    }

    private function sanitizeCsvCell(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $first = $value[0] ?? '';
        if (in_array($first, ['=', '+', '-', '@', "\t", "\r"])) {
            return "'" . $value;
        }
        return $value;
    }
}
