<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDamagedStockRequest;
use App\Models\DamagedStock;
use App\Models\DamagedStockLine;
use App\Models\FiscalYear;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\StockBalance;
use App\Models\Warehouse;
use App\Services\DamagedStockService;
use App\Services\DocumentSequenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DamagedStockController extends Controller
{
    public function __construct(
        protected DamagedStockService $damagedStockService,
        protected DocumentSequenceService $sequenceService
    ) {}

    /**
     * Display a paginated listing of damaged stock vouchers.
     */
    public function index(Request $request): Response|StreamedResponse
    {
        abort_unless($request->user()?->can('inventory.damaged_list.view'), 403, 'غير مصرح لك بعرض قائمة المخزون التالف.');

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);

        $query = DamagedStock::query()
            ->with(['branch:id,name', 'warehouse:id,name', 'fiscalYear:id,name', 'creator:id,name'])
            ->withCount('lines');

        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }

        // Server-side CSV Export with streaming & injection protection
        if ($request->query('export') === 'csv') {
            return $this->exportCsv($query);
        }

        $perPage = min(max((int) $request->input('per_page', 25), 10), 100);
        $damagedStocks = $query->latest('id')->paginate($perPage)->withQueryString();

        return Inertia::render('Inventory/Damaged/Index', [
            'damagedStocks' => $damagedStocks,
            'filters'       => $request->only(['warehouse_id', 'status', 'date_from', 'date_to', 'search', 'per_page']),
            'warehouses'    => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name')->get(),
        ]);
    }

    /**
     * Show the form for creating a new damaged stock voucher.
     */
    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('inventory.damaged_create.view'), 403, 'غير مصرح لك بإضافة مخزون تالف.');

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);

        $products = Product::where('is_active', true)
            ->with(['variations:id,product_id,name,sku,cost_price', 'unit:id,name,symbol'])
            ->select('id', 'name', 'sku', 'barcode', 'tracking_type', 'cost_price', 'unit_id')
            ->get();

        return Inertia::render('Inventory/Damaged/Create', [
            'warehouses' => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name', 'branch_id')->get(),
            'products'   => $products,
        ]);
    }

    /**
     * Store a newly created damaged stock voucher.
     */
    public function store(StoreDamagedStockRequest $request): RedirectResponse
    {
        $user = $request->user();
        $warehouse = Warehouse::findOrFail($request->warehouse_id);
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        abort_unless(in_array($warehouse->id, $allowedWarehouseIds), 403, 'غير مصرح لك بإجراء عمليات على هذا المستودع.');

        $branchId = $warehouse->branch_id ?? $user->branch_id;
        $fiscalYear = FiscalYear::where('status', 'open')->first() ?? FiscalYear::first();

        $damagedStock = DB::transaction(function () use ($request, $user, $branchId, $fiscalYear, $warehouse) {
            $refNumber = $this->sequenceService->getNextNumber($branchId, $fiscalYear->id, 'damaged', 'DMG');

            $voucher = DamagedStock::create([
                'reference_number' => $refNumber,
                'date'             => $request->date,
                'fiscal_year_id'   => $fiscalYear->id,
                'branch_id'        => $branchId,
                'warehouse_id'     => $warehouse->id,
                'total_cost'       => 0,
                'damage_type'      => $request->input('damage_type', 'normal'),
                'recovered_amount' => $request->input('recovered_amount', 0),
                'status'           => 'draft',
                'notes'            => $request->notes,
                'created_by'       => $user->id,
            ]);

            $totalCost = 0;

            foreach ($request->lines as $lineData) {
                $product = Product::findOrFail($lineData['product_id']);
                $variationId = $lineData['variation_id'] ?? null;

                // Determine accurate unit cost from stock balance avg_cost (ADR-25)
                $stockBalance = StockBalance::where('product_id', $product->id)
                    ->where('warehouse_id', $warehouse->id)
                    ->when($variationId, fn ($q) => $q->where('variation_id', $variationId))
                    ->first();

                $unitCost = $stockBalance && $stockBalance->avg_cost > 0
                    ? (float) $stockBalance->avg_cost
                    : (float) ($lineData['unit_cost'] ?? $product->cost_price ?? 0);

                if ($product->tracking_type === 'serial') {
                    $serialIds = $lineData['serial_ids'] ?? [];
                    if (empty($serialIds) && !empty($lineData['serial_id'])) {
                        $serialIds = [$lineData['serial_id']];
                    }

                    foreach ($serialIds as $sId) {
                        $serial = ProductSerial::where('id', $sId)
                            ->where('warehouse_id', $warehouse->id)
                            ->where('status', 'in_stock')
                            ->firstOrFail();

                        $actualCost = $serial->cost_price > 0 ? (float) $serial->cost_price : $unitCost;

                        DamagedStockLine::create([
                            'damaged_stock_id' => $voucher->id,
                            'product_id'       => $product->id,
                            'variation_id'     => $variationId,
                            'serial_id'        => $serial->id,
                            'quantity'         => 1,
                            'unit_cost'        => $actualCost,
                            'total_cost'       => $actualCost,
                            'notes'            => $lineData['notes'] ?? null,
                        ]);

                        $totalCost += $actualCost;
                    }
                } else {
                    $qty = (float) $lineData['quantity'];
                    $lineTotal = round($qty * $unitCost, 4);

                    DamagedStockLine::create([
                        'damaged_stock_id' => $voucher->id,
                        'product_id'       => $product->id,
                        'variation_id'     => $variationId,
                        'serial_id'        => null,
                        'quantity'         => $qty,
                        'unit_cost'        => $unitCost,
                        'total_cost'       => $lineTotal,
                        'notes'            => $lineData['notes'] ?? null,
                    ]);

                    $totalCost += $lineTotal;
                }
            }

            $voucher->total_cost = round($totalCost, 4);
            $voucher->save();

            if ($request->boolean('auto_post', false)) {
                $this->damagedStockService->post($voucher);
            }

            return $voucher;
        });

        return redirect()->route('inventory.damaged.show', $damagedStock->id)
            ->with('success', 'تم تسجيل سند المخزون التالف بنجاح.');
    }

    /**
     * Display the specified damaged stock voucher.
     */
    public function show(Request $request, DamagedStock $damagedStock): Response
    {
        abort_unless($request->user()?->can('inventory.damaged_list.view'), 403, 'غير مصرح لك بعرض تفاصيل سند التالف.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all')) {
            if (!$user->branch_id || $damagedStock->branch_id !== $user->branch_id) {
                abort(403, 'غير مصرح لك بالوصول لبيانات فرع آخر.');
            }
        }

        $damagedStock->load([
            'branch:id,name',
            'warehouse:id,name',
            'fiscalYear:id,name',
            'creator:id,name',
            'lines.product:id,name,sku,tracking_type',
            'lines.variation:id,name,sku',
            'lines.serial:id,serial_number,imei1,imei2,status',
        ]);

        // Build activity log from existing recorded data without creating a redundant table
        $activityLog = [
            [
                'id'         => 1,
                'action'     => 'إنشاء السند',
                'user'       => $damagedStock->creator?->name ?? 'النظام',
                'created_at' => $damagedStock->created_at?->toDateTimeString() ?? (string) $damagedStock->date,
                'notes'      => 'تم تسجيل مسودة سند التالف برقم ' . $damagedStock->reference_number,
                'status'     => 'مسودة',
            ]
        ];

        if ($damagedStock->status === 'posted') {
            $activityLog[] = [
                'id'         => 2,
                'action'     => 'ترحيل وإهلاك',
                'user'       => $damagedStock->creator?->name ?? 'النظام',
                'created_at' => $damagedStock->updated_at?->toDateTimeString() ?? (string) $damagedStock->date,
                'notes'      => 'تم ترحيل السند وخصم الكميات من المخزون وتغيير حالة السيريالات إلى تالف',
                'status'     => 'مرحل',
            ];
        }

        return Inertia::render('Inventory/Damaged/Show', [
            'damagedStock' => $damagedStock,
            'activityLog'  => $activityLog,
        ]);
    }

    /**
     * Post a draft damaged stock voucher.
     */
    public function post(Request $request, DamagedStock $damagedStock): RedirectResponse
    {
        abort_unless($request->user()?->can('inventory.damaged_create.view'), 403, 'غير مصرح لك بترحيل سند التالف.');

        // Branch isolation on the record itself
        $user = $request->user();
        if ($user && !$user->can('branches.view_all')) {
            $allowed = $this->getAllowedWarehouseIds($user);
            if (empty($allowed) || !in_array($damagedStock->warehouse_id, $allowed)) {
                abort(403, 'غير مصرح لك بترحيل سند تالف تابع لفرع آخر.');
            }
        }

        $this->damagedStockService->post($damagedStock);

        return back()->with('success', 'تم ترحيل سند التالف وخصم الكميات من المخزون بنجاح.');
    }

    /**
     * Delete a draft damaged stock voucher.
     */
    public function destroy(Request $request, DamagedStock $damagedStock): RedirectResponse
    {
        abort_unless($request->user()?->can('inventory.damaged_create.view'), 403, 'غير مصرح لك بحذف سند التالف.');

        // Branch isolation on the record itself
        $user = $request->user();
        if ($user && !$user->can('branches.view_all')) {
            $allowed = $this->getAllowedWarehouseIds($user);
            if (empty($allowed) || !in_array($damagedStock->warehouse_id, $allowed)) {
                abort(403, 'غير مصرح لك بحذف سند تالف تابع لفرع آخر.');
            }
        }

        if ($damagedStock->status === 'posted') {
            abort(422, 'لا يمكن حذف سند التالف بعد ترحيله وتأثيره على المخزون.');
        }

        DB::transaction(function () use ($damagedStock) {
            $damagedStock->lines()->delete();
            $damagedStock->delete();
        });

        return redirect()->route('inventory.damaged.index')->with('success', 'تم حذف مسودة سند التالف بنجاح.');
    }

    private function getAllowedWarehouseIds(?object $user): array
    {
        $branchWarehouses = Warehouse::query();
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $branchWarehouses->where('branch_id', $user->branch_id);
            } else {
                $branchWarehouses->whereRaw('1 = 0');
            }
        }
        return $branchWarehouses->pluck('id')->toArray();
    }

    private function exportCsv($query): StreamedResponse
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="damaged_stock_' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($handle, ['رقم السند', 'المستودع', 'الفرع', 'التاريخ', 'الحالة', 'نوع الإتلاف', 'إجمالي التكلفة (SAR)', 'المبلغ المسترد (SAR)', 'عدد البنود', 'المسؤول', 'السبب / الملاحظات']);

            $query->lazyByIdDesc(100)->each(function ($item) use ($handle) {
                fputcsv($handle, [
                    $this->sanitizeCsvCell($item->reference_number),
                    $this->sanitizeCsvCell($item->warehouse?->name ?? '—'),
                    $this->sanitizeCsvCell($item->branch?->name ?? '—'),
                    $this->sanitizeCsvCell($item->date ? substr((string)$item->date, 0, 10) : ''),
                    $item->status === 'posted' ? 'مرحل' : 'مسودة',
                    $item->damage_type === 'abnormal' ? 'غير عادي' : 'عادي',
                    number_format((float) $item->total_cost, 2, '.', ''),
                    number_format((float) ($item->recovered_amount ?? 0), 2, '.', ''),
                    $item->lines_count ?? 0,
                    $this->sanitizeCsvCell($item->creator?->name ?? '—'),
                    $this->sanitizeCsvCell($item->notes ?? ''),
                ]);
            });

            fclose($handle);
        }, 200, $headers);
    }

    private function sanitizeCsvCell(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }
}
