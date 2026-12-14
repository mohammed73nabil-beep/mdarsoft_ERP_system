<?php

namespace App\Http\Controllers;

use App\Models\DamagedStock;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class InventoryAnalyticsReportController extends Controller
{
    public function stock(Request $request): Response
    {
        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);

        $query = StockBalance::query()
            ->with(['product:id,name,sku,reorder_level,tracking_type,cost_price,selling_price', 'warehouse:id,name'])
            ->whereIn('warehouse_id', $allowedWarehouseIds);

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->boolean('low_stock_only')) {
            $query->whereHas('product', function ($pq) {
                $pq->where('reorder_level', '>', 0);
            })->whereRaw('stock_balances.quantity <= (SELECT reorder_level FROM products WHERE products.id = stock_balances.product_id)');
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->whereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
        }

        $balances = $query->paginate(25)->withQueryString();

        return Inertia::render('Reports/StockReport', [
            'balances'   => $balances,
            'filters'    => $request->only(['warehouse_id', 'low_stock_only', 'search']),
            'warehouses' => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name')->get(),
        ]);
    }

    public function serialTracking(Request $request): Response
    {
        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);

        $query = ProductSerial::query()
            ->with(['product:id,name,sku', 'warehouse:id,name'])
            ->where(function ($q) use ($allowedWarehouseIds) {
                $q->whereIn('warehouse_id', $allowedWarehouseIds)->orWhereNull('warehouse_id');
            });

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('serial_number', 'like', "%{$search}%")
                  ->orWhere('imei_1', 'like', "%{$search}%")
                  ->orWhere('imei_2', 'like', "%{$search}%")
                  ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
            });
        }

        $serials = $query->orderByDesc('id')->paginate(25)->withQueryString();

        return Inertia::render('Reports/SerialTrackingReport', [
            'serials'    => $serials,
            'filters'    => $request->only(['status', 'warehouse_id', 'search']),
            'warehouses' => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name')->get(),
        ]);
    }

    public function damagedStock(Request $request): Response
    {
        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);

        $query = DamagedStock::query()
            ->with(['warehouse:id,name', 'creator:id,name'])
            ->whereIn('warehouse_id', $allowedWarehouseIds);

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('date', '<=', $request->to_date);
        }

        $records = $query->orderByDesc('date')->paginate(25)->withQueryString();

        return Inertia::render('Reports/DamagedStockReport', [
            'records'    => $records,
            'filters'    => $request->only(['warehouse_id', 'from_date', 'to_date']),
            'warehouses' => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name')->get(),
        ]);
    }

    public function trendingProducts(Request $request): Response
    {
        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);

        $rows = StockMovement::query()
            ->select(
                'product_id',
                DB::raw("SUM(CASE WHEN type IN ('sale_out', 'pos_out') THEN ABS(quantity) ELSE 0 END) as sold_qty"),
                DB::raw("COUNT(*) as movements_count")
            )
            ->whereIn('warehouse_id', $allowedWarehouseIds)
            ->groupBy('product_id')
            ->orderByDesc('sold_qty')
            ->limit(50)
            ->get();

        $productIds = $rows->pluck('product_id');
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        $items = $rows->map(function ($r) use ($products) {
            $p = $products->get($r->product_id);
            return [
                'product_id'      => $r->product_id,
                'name'            => $p?->name ?? '—',
                'sku'             => $p?->sku ?? '—',
                'sold_qty'        => (float) $r->sold_qty,
                'movements_count' => (int) $r->movements_count,
            ];
        });

        return Inertia::render('Reports/TrendingProductsReport', [
            'items' => $items,
        ]);
    }

    private function getAllowedWarehouseIds(?object $user): array
    {
        if (!$user) {
            return [];
        }

        $query = Warehouse::query();
        if (!$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                return [];
            }
        }

        return $query->pluck('id')->toArray();
    }
}
