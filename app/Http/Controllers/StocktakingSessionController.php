<?php

namespace App\Http\Controllers;

use App\Models\FiscalYear;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentLine;
use App\Models\StockBalance;
use App\Models\Warehouse;
use App\Services\DocumentSequenceService;
use App\Services\StockAdjustmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StocktakingSessionController extends Controller
{
    public function __construct(
        private StockAdjustmentService $adjustmentService,
        private DocumentSequenceService $sequenceService
    ) {}

    /**
     * شاشة جلسة الجرد الفعلي وإدخال الفروقات
     */
    public function index(Request $request): Response
    {
        abort_unless(
            $request->user()?->can('inventory.stocktaking_no_price.view') || $request->user()?->can('inventory.adjustments.create'),
            403,
            'غير مصرح لك بالوصول إلى جلسة الجرد الفعلي.'
        );

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        $warehouseId = $request->input('warehouse_id');

        $balances = collect();
        if ($warehouseId && in_array((int) $warehouseId, $allowedWarehouseIds)) {
            $query = StockBalance::query()
                ->with([
                    'product:id,name,sku,barcode,tracking_type,category_id,unit_id',
                    'product.category:id,name',
                    'product.unit:id,name',
                    'variation:id,name,sku',
                ])
                ->where('warehouse_id', $warehouseId)
                ->whereHas('product', fn ($pq) => $pq->where('tracking_type', '!=', 'serial'));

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

            $balances = $query->orderBy('id')->limit(200)->get()->map(function ($item) {
                return [
                    'id'            => $item->id,
                    'product_id'    => $item->product_id,
                    'variation_id'  => $item->variation_id,
                    'product_name'  => $item->product?->name ?? '—',
                    'variation_name'=> $item->variation?->name,
                    'sku'           => $item->product?->sku ?? '—',
                    'category_name' => $item->product?->category?->name ?? '—',
                    'unit_name'     => $item->product?->unit?->name ?? 'قطعة',
                    'book_qty'      => (float) $item->quantity,
                    'avg_cost'      => (float) $item->avg_cost,
                ];
            });
        }

        return Inertia::render('Inventory/Reports/StocktakingSession', [
            'items'      => $balances,
            'filters'    => $request->only(['warehouse_id', 'category_id', 'search']),
            'warehouses' => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name', 'branch_id')->get(),
            'categories' => ProductCategory::select('id', 'name')->get(),
        ]);
    }

    /**
     * حفظ وترحيل تسوية الجرد الفعلي
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('inventory.adjustments.create') || $request->user()?->can('inventory.stocktaking_no_price.view'),
            403,
            'غير مصرح لك بترحيل تسوية الجرد.'
        );

        $validated = $request->validate([
            'warehouse_id'             => ['required', 'integer', 'exists:warehouses,id'],
            'date'                     => ['nullable', 'date'],
            'adjustment_date'          => ['nullable', 'date'],
            'notes'                    => ['nullable', 'string', 'max:1000'],
            'lines'                    => ['required', 'array', 'min:1'],
            'lines.*.product_id'       => ['required', 'integer', 'exists:products,id'],
            'lines.*.variation_id'     => ['nullable', 'integer', 'exists:product_variations,id'],
            'lines.*.serial_id'        => ['nullable', 'integer', 'exists:product_serials,id'],
            'lines.*.counted_quantity' => ['nullable', 'numeric', 'min:0'],
            'lines.*.actual_qty'       => ['nullable', 'numeric', 'min:0'],
            'lines.*.notes'            => ['nullable', 'string', 'max:500'],
        ]);

        $date = $validated['date'] ?? $validated['adjustment_date'] ?? null;
        if (!$date) {
            return redirect()->back()->withErrors(['date' => 'تاريخ جلسة الجرد مطلوب.']);
        }

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        abort_unless(in_array((int) $validated['warehouse_id'], $allowedWarehouseIds, true), 403, 'المستودع غير مصرح به.');

        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || (int) $warehouse->branch_id !== (int) $user->branch_id)) {
            abort(403, 'المستودع لا يتبع فرعك.');
        }

        $fiscalYear = FiscalYear::where('status', 'open')
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->first()
            ?? FiscalYear::where('status', 'open')->first();

        if (!$fiscalYear) {
            return redirect()->back()->withErrors(['date' => 'لا توجد سنة مالية مفتوحة لترحيل تسوية الجرد.']);
        }

        $createdAdjustment = DB::transaction(function () use ($validated, $warehouse, $user, $date, $fiscalYear) {
            $preparedLines = [];

            foreach ($validated['lines'] as $line) {
                $rawCounted = $line['counted_quantity'] ?? $line['actual_qty'] ?? null;
                if ($rawCounted === null) {
                    continue;
                }

                $variationId = $line['variation_id'] ?? null;
                $balance = StockBalance::where('warehouse_id', $warehouse->id)
                    ->where('product_id', $line['product_id'])
                    ->where(function ($q) use ($variationId) {
                        if ($variationId === null) {
                            $q->whereNull('variation_id');
                        } else {
                            $q->where('variation_id', $variationId);
                        }
                    })
                    ->lockForUpdate()
                    ->first();

                $systemQty = round((float) ($balance?->quantity ?? 0), 4);
                $countedQty = round((float) $rawCounted, 4);
                $diff = round($countedQty - $systemQty, 4);

                if (abs($diff) < 0.0001) {
                    continue;
                }

                $unitCost = round((float) ($balance?->avg_cost ?? Product::find($line['product_id'])?->cost_price ?? 0), 4);

                $preparedLines[] = [
                    'product_id'        => (int) $line['product_id'],
                    'variation_id'      => $variationId,
                    'serial_id'         => $line['serial_id'] ?? null,
                    'system_quantity'   => $systemQty,
                    'counted_quantity'  => $countedQty,
                    'adjusted_quantity' => abs($diff),
                    'direction'         => $diff > 0 ? 'in' : 'out',
                    'unit_cost'         => $unitCost,
                    'notes'             => $line['notes'] ?? "جرد فعلي: دفتري ({$systemQty}) / فعلي ({$countedQty})",
                ];
            }

            if (empty($preparedLines)) {
                return null;
            }

            $docNumber = $this->sequenceService->getNextNumber(
                (int) $warehouse->branch_id,
                (int) $fiscalYear->id,
                'stock_adjustment',
                'STK'
            );

            $adjustment = StockAdjustment::create([
                'adjustment_number' => $docNumber,
                'type'              => 'stocktaking',
                'date'              => $date,
                'fiscal_year_id'    => $fiscalYear->id,
                'branch_id'         => $warehouse->branch_id,
                'warehouse_id'      => $warehouse->id,
                'status'            => 'draft',
                'notes'             => $validated['notes'] ?: 'تسوية جرد فعلي',
                'created_by'        => $user->id,
            ]);

            foreach ($preparedLines as $lineAttrs) {
                StockAdjustmentLine::create(array_merge($lineAttrs, [
                    'stock_adjustment_id' => $adjustment->id,
                ]));
            }

            return $this->adjustmentService->post($adjustment);
        });

        if (!$createdAdjustment) {
            return redirect()->back()->with('info', 'لا توجد فروقات بين الرصيد الدفتري والعدد الفعلي.');
        }

        return redirect()->back()->with('success', "تم ترحيل تسوية الجرد الفعلي بنجاح ({$createdAdjustment->adjustment_number}).");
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
