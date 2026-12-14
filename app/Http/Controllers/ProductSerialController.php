<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSerialBatchRequest;
use App\Models\FiscalYear;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\SerialEvent;
use App\Models\Warehouse;
use App\Services\SerialStateMachine;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductSerialController extends Controller
{
    public function __construct(
        protected SerialStateMachine $serialStateMachine,
        protected StockService $stockService
    ) {}

    /**
     * Serial tracking index: search by serial_number, imei1, imei2 and view event history.
     */
    public function index(Request $request): Response|JsonResponse
    {
        abort_unless($request->user()?->can('serials.view'), 403, 'غير مصرح لك بعرض شاشة تتبع الأرقام التسلسلية.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $allowedWarehouseIds = Warehouse::where('branch_id', $user->branch_id)->pluck('id')->toArray();
            } else {
                $allowedWarehouseIds = [];
            }
        } else {
            $allowedWarehouseIds = Warehouse::pluck('id')->toArray();
        }

        $query = ProductSerial::query()
            ->with(['product:id,name,sku', 'warehouse:id,name', 'events.creator:id,name'])
            ->whereIn('warehouse_id', $allowedWarehouseIds);

        if ($user && !$user->can('branches.view_all') && !$user->branch_id) {
            $query->whereRaw('1 = 0');
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('serial_number', 'like', "%{$search}%")
                    ->orWhere('imei1', 'like', "%{$search}%")
                    ->orWhere('imei2', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $serials = $query->latest('id')->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json($serials);
        }

        return Inertia::render('Products/Serials', [
            'serials' => $serials,
            'filters' => $request->only(['search', 'product_id', 'warehouse_id', 'status']),
            'products' => Product::where('tracking_type', 'serial')->select('id', 'name', 'sku')->get(),
            'warehouses' => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name')->get(),
            'statuses' => [
                ['id' => 'in_stock', 'name' => 'في المخزن (in_stock)'],
                ['id' => 'sold', 'name' => 'تم البيع (sold)'],
                ['id' => 'returned', 'name' => 'مرتجع عميل (returned)'],
                ['id' => 'damaged', 'name' => 'تالف (damaged)'],
                ['id' => 'transferred', 'name' => 'قيد التحويل (transferred)'],
                ['id' => 'returned_to_supplier', 'name' => 'مرتجع لمورد (returned_to_supplier)'],
            ],
        ]);
    }

    /**
     * Store batch of serial numbers / IMEIs atomically.
     */
    public function storeBatch(StoreSerialBatchRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $productId = (int) $data['product_id'];
        $warehouseId = (int) $data['warehouse_id'];
        $product = Product::findOrFail($productId);

        abort_unless($product->tracking_type === 'serial', 422, 'هذا المنتج ليس من النوع متتبع بالسيريال.');

        $insertedSerials = DB::transaction(function () use ($productId, $warehouseId, $product, $data) {
            $serials = [];
            foreach ($data['serials'] as $item) {
                $cost = isset($item['cost_price']) && $item['cost_price'] !== ''
                    ? (float) $item['cost_price']
                    : (float) $product->cost_price;

                $serial = ProductSerial::create([
                    'product_id' => $productId,
                    'variation_id' => null,
                    'warehouse_id' => $warehouseId,
                    'serial_number' => $item['serial_number'],
                    'imei1' => !empty($item['imei1']) ? $item['imei1'] : null,
                    'imei2' => !empty($item['imei2']) ? $item['imei2'] : null,
                    'cost_price' => $cost,
                    'status' => 'in_stock',
                ]);

                // Create initial entry event
                SerialEvent::create([
                    'serial_id' => $serial->id,
                    'event_type' => 'purchased',
                    'from_warehouse_id' => null,
                    'to_warehouse_id' => $warehouseId,
                    'from_status' => null,
                    'to_status' => 'in_stock',
                    'unit_cost' => $cost,
                    'created_by' => Auth::id(),
                    'created_at' => now(),
                    'notes' => 'إدخال سيريال أولي للمنتج',
                ]);

                // Record stock movement (1 movement per serial)
                $this->stockService->recordIn(
                    productId: $productId,
                    variationId: null,
                    warehouseId: $warehouseId,
                    quantity: 1,
                    unitCost: $cost,
                    movementType: 'adjust_in',
                    serialId: $serial->id,
                    notes: "إدخال أولي للجهاز بالسيريال #{$serial->serial_number}"
                );

                $serials[] = $serial;
            }

            return $serials;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'تم حفظ السيريالات بنجاح وتحديث أرصدة المخزون.',
                'count' => count($insertedSerials),
            ], 201);
        }

        return back()->with('success', "تم إدخال " . count($insertedSerials) . " جهاز بنجاح وتحديث المخزون.");
    }

    /**
     * Transition serial status using SerialStateMachine and keep stock_balances synchronized atomically (ADR-22 / ADR-23).
     */
    public function transition(Request $request, ProductSerial $serial): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'to_status'    => ['required', 'string', 'in:in_stock,sold,returned,damaged,transferred,returned_to_supplier'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'notes'        => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $serialWarehouse = Warehouse::find($serial->warehouse_id);
        if ($user && !$user->can('branches.view_all')) {
            if (!$user->branch_id || !$serialWarehouse || (int) $serialWarehouse->branch_id !== (int) $user->branch_id) {
                abort(403, 'غير مصرح لك بتعديل سيريال تابع لفرع آخر.');
            }
            if (!empty($validated['warehouse_id'])) {
                $targetWh = Warehouse::find($validated['warehouse_id']);
                if (!$targetWh || (int) $targetWh->branch_id !== (int) $user->branch_id) {
                    abort(403, 'المستودع الوجهة غير تابع لفرعك.');
                }
            }
        }

        $toStatus = $validated['to_status'];

        $updatedSerial = DB::transaction(function () use ($serial, $toStatus, $validated, $user) {
            /** @var ProductSerial $lockedSerial */
            $lockedSerial = ProductSerial::whereKey($serial->id)->lockForUpdate()->firstOrFail();
            $fromStatus = $lockedSerial->status;
            $fromWarehouseId = (int) $lockedSerial->warehouse_id;
            $targetWarehouseId = (int) ($validated['warehouse_id'] ?? $fromWarehouseId);

            if ($fromStatus === 'returned' && $toStatus === 'in_stock') {
                abort_unless($user?->can('serials.accept_return'), 403, 'ليس لديك صلاحية قبول المرتجع بالمخزن.');
            }

            $enteringStock = ($fromStatus !== 'in_stock' && $toStatus === 'in_stock');
            $leavingStock  = ($fromStatus === 'in_stock' && $toStatus !== 'in_stock');

            $openFy = null;
            if ($enteringStock || $leavingStock) {
                $openFy = FiscalYear::where('status', 'open')->first();
                if (!$openFy) {
                    throw ValidationException::withMessages([
                        'to_status' => 'لا توجد سنة مالية مفتوحة لتسجيل حركة المخزون المصاحبة لانتقال السيريال.',
                    ]);
                }
            }

            $context = [
                'notes'           => $validated['notes'] ?? null,
                'to_warehouse_id' => $targetWarehouseId,
                'warehouse_id'    => $targetWarehouseId,
                'created_by'      => $user?->id,
            ];

            $transitioned = $this->serialStateMachine->transition($lockedSerial, $toStatus, $context);

            if ($enteringStock) {
                $movementType = match ($fromStatus) {
                    'returned'    => 'sale_return_in',
                    'transferred' => 'transfer_in',
                    default       => 'adjust_in',
                };

                $this->stockService->recordIn(
                    productId:     $lockedSerial->product_id,
                    variationId:   $lockedSerial->variation_id,
                    warehouseId:   $targetWarehouseId,
                    quantity:      1,
                    unitCost:      (float) $lockedSerial->cost_price,
                    movementType:  $movementType,
                    referenceType: 'ProductSerial',
                    referenceId:   $lockedSerial->id,
                    serialId:      $lockedSerial->id,
                    fiscalYearId:  $openFy?->id,
                    createdBy:     $user?->id,
                    notes:         $validated['notes'] ?? "انتقال يدوي للسيريال من {$fromStatus} إلى {$toStatus}",
                );
            } elseif ($leavingStock) {
                $movementType = match ($toStatus) {
                    'damaged'              => 'damaged_out',
                    'transferred'          => 'transfer_out',
                    'returned_to_supplier' => 'purchase_return_out',
                    'sold'                 => 'sale_out',
                    default                => 'adjust_out',
                };

                $this->stockService->recordOut(
                    productId:     $lockedSerial->product_id,
                    variationId:   $lockedSerial->variation_id,
                    warehouseId:   $fromWarehouseId,
                    quantity:      1,
                    unitCost:      (float) $lockedSerial->cost_price,
                    movementType:  $movementType,
                    referenceType: 'ProductSerial',
                    referenceId:   $lockedSerial->id,
                    serialId:      $lockedSerial->id,
                    fiscalYearId:  $openFy?->id,
                    createdBy:     $user?->id,
                    notes:         $validated['notes'] ?? "انتقال يدوي للسيريال من {$fromStatus} إلى {$toStatus}",
                );
            }

            return $transitioned;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'تم تحديث حالة السيريال بنجاح.',
                'serial'  => $updatedSerial->fresh(['events']),
            ]);
        }

        return back()->with('success', 'تم تحديث حالة السيريال بنجاح.');
    }
}
