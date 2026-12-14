<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockVoucherRequest;
use App\Models\Contact;
use App\Models\CostCenter;
use App\Models\FiscalYear;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentLine;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\DocumentSequenceService;
use App\Services\StockAdjustmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockVoucherController extends Controller
{
    public function __construct(
        protected StockAdjustmentService $adjustmentService,
        protected DocumentSequenceService $sequenceService
    ) {}

    // ─────────────────────────────────────────────────────────────────────────
    // أذن إضافة (Receiving Voucher - In)
    // ─────────────────────────────────────────────────────────────────────────

    public function receivingIndex(Request $request): Response|StreamedResponse
    {
        abort_unless($request->user()?->can('inventory.receiving_voucher.view'), 403, 'غير مصرح لك بعرض أذونات الإضافة.');

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        $canViewCost = $user?->can('inventory.view_cost') ?? false;

        $query = StockAdjustment::query()
            ->where('type', 'receiving_voucher')
            ->select('stock_adjustments.*')
            ->with(['branch:id,name', 'warehouse:id,name', 'creator:id,name', 'contact:id,name,phone', 'costCenter:id,name'])
            ->withCount('lines');

        if ($canViewCost) {
            $query->selectSub(function ($q) {
                $q->from('stock_adjustment_lines')
                  ->whereColumn('stock_adjustment_lines.stock_adjustment_id', 'stock_adjustments.id')
                  ->selectRaw('COALESCE(SUM(adjusted_quantity * unit_cost), 0)');
            }, 'total_cost');
        } else {
            $query->selectRaw('0 as total_cost');
        }

        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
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

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('adjustment_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhere('external_reference', 'like', "%{$search}%")
                  ->orWhereHas('contact', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->query('export') === 'csv') {
            return $this->exportCsv($query, 'أذونات_الإضافة', $canViewCost);
        }

        $perPage = min(max((int) $request->input('per_page', 25), 10), 100);
        $vouchers = $query->latest('id')->paginate($perPage)->withQueryString();

        return Inertia::render('Inventory/Vouchers/ReceivingIndex', [
            'vouchers' => $vouchers,
            'filters'  => $request->only(['warehouse_id', 'status', 'date_from', 'date_to', 'search', 'per_page']),
            'warehouses' => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name')->get(),
            'canViewCost' => $canViewCost,
        ]);
    }

    public function receivingCreate(Request $request): Response
    {
        abort_unless($request->user()?->can('inventory.receiving_voucher.view'), 403, 'غير مصرح لك بإنشاء أذن إضافة.');

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);

        $products = Product::where('is_active', true)
            ->with(['variations:id,product_id,name,sku,cost_price', 'unit:id,name,symbol'])
            ->select('id', 'name', 'sku', 'barcode', 'tracking_type', 'cost_price', 'unit_id')
            ->get();

        return Inertia::render('Inventory/Vouchers/ReceivingCreate', [
            'warehouses'  => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name', 'branch_id')->get(),
            'contacts'    => Contact::whereIn('type', ['supplier', 'both'])->select('id', 'name', 'phone')->get(),
            'costCenters' => CostCenter::select('id', 'name')->get(),
            'units'       => Unit::select('id', 'name', 'symbol')->get(),
            'products'    => $products,
            'canViewCost' => $user?->can('inventory.view_cost') ?? false,
        ]);
    }

    public function receivingStore(StoreStockVoucherRequest $request): RedirectResponse
    {
        $user = $request->user();
        $warehouse = Warehouse::findOrFail($request->warehouse_id);
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        abort_unless(in_array($warehouse->id, $allowedWarehouseIds), 403, 'غير مصرح لك بإجراء عمليات على هذا المستودع.');

        $branchId = $warehouse->branch_id ?? $user->branch_id;
        $fiscalYear = FiscalYear::where('status', 'open')->first() ?? FiscalYear::first();

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('inventory-attachments', 'local');
        }

        $voucher = DB::transaction(function () use ($request, $user, $branchId, $fiscalYear, $warehouse, $attachmentPath) {
            $adjNumber = $this->sequenceService->getNextNumber($branchId, $fiscalYear->id, 'stock_adjustment', 'RCV');

            $stockAdjustment = StockAdjustment::create([
                'adjustment_number'  => $adjNumber,
                'type'               => 'receiving_voucher',
                'date'               => $request->date,
                'fiscal_year_id'     => $fiscalYear->id,
                'branch_id'          => $branchId,
                'warehouse_id'       => $warehouse->id,
                'contact_id'         => $request->contact_id,
                'cost_center_id'     => $request->cost_center_id,
                'external_reference' => $request->external_reference,
                'attachment_path'    => $attachmentPath,
                'status'             => 'draft',
                'notes'              => $request->notes,
                'created_by'         => $user->id,
                'shipping_status'    => $request->shipping_status,
                'shipping_company'   => $request->shipping_company,
                'payment_method'     => $request->payment_method,
                'payment_status'     => $request->payment_status ?? 'إذن إضافة',
                'total_before_tax'   => $request->total_before_tax ?? 0,
                'tax_amount'         => $request->tax_amount ?? 0,
                'discount_amount'    => $request->discount_amount ?? 0,
                'final_total'        => $request->final_total ?? 0,
                'paid_amount'        => $request->paid_amount ?? 0,
                'due_amount'         => $request->due_amount ?? 0,
                'return_due_amount'  => $request->return_due_amount ?? 0,
            ]);

            foreach ($request->lines as $lineData) {
                $product = Product::findOrFail($lineData['product_id']);
                $unitCost = (float) ($lineData['unit_cost'] ?? $product->cost_price ?? 0);
                $variationId = $lineData['variation_id'] ?? null;
                $itemNo = $lineData['item_no'] ?? null;
                $supplierCode = $lineData['supplier_code'] ?? null;
                $customField4 = $lineData['custom_field_4'] ?? null;

                if ($product->tracking_type === 'serial') {
                    $serials = $lineData['serials'] ?? [];
                    if (empty($serials)) {
                        $qty = (int) ($lineData['adjusted_quantity'] ?? 1);
                        for ($i = 1; $i <= $qty; $i++) {
                            $serialNum = 'RCV-' . $stockAdjustment->id . '-' . $product->id . '-' . fake()->unique()->numerify('######');
                            $serial = ProductSerial::create([
                                'product_id'    => $product->id,
                                'variation_id'  => $variationId,
                                'serial_number' => $serialNum,
                                'status'        => 'in_stock',
                                'warehouse_id'  => $warehouse->id,
                                'cost_price'    => $unitCost,
                            ]);
                            StockAdjustmentLine::create([
                                'stock_adjustment_id' => $stockAdjustment->id,
                                'product_id'          => $product->id,
                                'variation_id'        => $variationId,
                                'serial_id'           => $serial->id,
                                'adjusted_quantity'   => 1,
                                'direction'           => 'in',
                                'unit_cost'           => $unitCost,
                                'item_no'             => $itemNo,
                                'supplier_code'       => $supplierCode,
                                'custom_field_4'      => $customField4,
                                'notes'               => $lineData['notes'] ?? null,
                            ]);
                        }
                    } else {
                        foreach ($serials as $serialItem) {
                            $serialNum = trim($serialItem['serial_number'] ?? '');
                            if (!$serialNum) continue;

                            $itemCost = isset($serialItem['cost_price']) && is_numeric($serialItem['cost_price'])
                                ? (float) $serialItem['cost_price']
                                : $unitCost;

                            $serial = ProductSerial::firstOrCreate(
                                ['serial_number' => $serialNum],
                                [
                                    'product_id'   => $product->id,
                                    'variation_id' => $variationId,
                                    'imei1'        => $serialItem['imei1'] ?? null,
                                    'imei2'        => $serialItem['imei2'] ?? null,
                                    'status'       => 'in_stock',
                                    'warehouse_id' => $warehouse->id,
                                    'cost_price'   => $itemCost,
                                ]
                            );

                            StockAdjustmentLine::create([
                                'stock_adjustment_id' => $stockAdjustment->id,
                                'product_id'          => $product->id,
                                'variation_id'        => $variationId,
                                'serial_id'           => $serial->id,
                                'adjusted_quantity'   => 1,
                                'direction'           => 'in',
                                'unit_cost'           => $itemCost,
                                'item_no'             => $itemNo,
                                'supplier_code'       => $supplierCode,
                                'custom_field_4'      => $customField4,
                                'notes'               => $lineData['notes'] ?? null,
                            ]);
                        }
                    }
                } else {
                    StockAdjustmentLine::create([
                        'stock_adjustment_id' => $stockAdjustment->id,
                        'product_id'          => $product->id,
                        'variation_id'        => $variationId,
                        'serial_id'           => null,
                        'adjusted_quantity'   => (float) $lineData['adjusted_quantity'],
                        'direction'           => 'in',
                        'unit_cost'           => $unitCost,
                        'item_no'             => $itemNo,
                        'supplier_code'       => $supplierCode,
                        'custom_field_4'      => $customField4,
                        'notes'               => $lineData['notes'] ?? null,
                    ]);
                }
            }

            if ($request->input('action') === 'post' || $request->boolean('auto_post', true)) {
                $this->adjustmentService->post($stockAdjustment);
            }

            return $stockAdjustment;
        });

        return redirect()->route('inventory.vouchers.receiving.show', $voucher->id)
            ->with('success', 'تم إنشاء أذن الإضافة بنجاح.');
    }

    public function receivingShow(Request $request, StockAdjustment $voucher): Response
    {
        abort_unless($request->user()?->can('inventory.receiving_voucher.view'), 403, 'غير مصرح لك بعرض أذن الإضافة.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all')) {
            $allowed = $this->getAllowedWarehouseIds($user);
            if (!in_array($voucher->warehouse_id, $allowed)) {
                abort(403, 'غير مصرح لك بعرض هذا السند.');
            }
        }

        $voucher->load([
            'branch:id,name',
            'warehouse:id,name',
            'fiscalYear:id,name',
            'creator:id,name',
            'contact:id,name',
            'costCenter:id,name',
            'lines.product:id,name,sku,tracking_type,unit_id',
            'lines.product.unit:id,name,symbol',
            'lines.variation:id,name,sku',
            'lines.serial:id,serial_number,imei1,imei2,status',
        ]);

        $canViewCost = $user?->can('inventory.view_cost') ?? false;
        if (!$canViewCost) {
            foreach ($voucher->lines as $line) {
                $line->unit_cost = 0;
            }
        }

        return Inertia::render('Inventory/Vouchers/ReceivingShow', [
            'voucher'     => $voucher,
            'canViewCost' => $canViewCost,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // أذن صرف (Delivery Voucher - Out)
    // ─────────────────────────────────────────────────────────────────────────

    public function deliveryIndex(Request $request): Response|StreamedResponse
    {
        abort_unless($request->user()?->can('inventory.delivery_voucher.view'), 403, 'غير مصرح لك بعرض أذونات الصرف.');

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        $canViewCost = $user?->can('inventory.view_cost') ?? false;

        $query = StockAdjustment::query()
            ->where('type', 'delivery_voucher')
            ->select('stock_adjustments.*')
            ->with(['branch:id,name', 'warehouse:id,name', 'creator:id,name', 'contact:id,name,phone', 'costCenter:id,name'])
            ->withCount('lines');

        if ($canViewCost) {
            $query->selectSub(function ($q) {
                $q->from('stock_adjustment_lines')
                  ->whereColumn('stock_adjustment_lines.stock_adjustment_id', 'stock_adjustments.id')
                  ->selectRaw('COALESCE(SUM(adjusted_quantity * unit_cost), 0)');
            }, 'total_cost');
        } else {
            $query->selectRaw('0 as total_cost');
        }

        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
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

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('adjustment_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhere('external_reference', 'like', "%{$search}%")
                  ->orWhereHas('contact', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->query('export') === 'csv') {
            return $this->exportCsv($query, 'أذونات_الصرف', $canViewCost);
        }

        $perPage = min(max((int) $request->input('per_page', 25), 10), 100);
        $vouchers = $query->latest('id')->paginate($perPage)->withQueryString();

        return Inertia::render('Inventory/Vouchers/DeliveryIndex', [
            'vouchers' => $vouchers,
            'filters'  => $request->only(['warehouse_id', 'status', 'date_from', 'date_to', 'search', 'per_page']),
            'warehouses' => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name')->get(),
            'canViewCost' => $canViewCost,
        ]);
    }

    public function deliveryCreate(Request $request): Response
    {
        abort_unless($request->user()?->can('inventory.delivery_voucher.view'), 403, 'غير مصرح لك بإنشاء أذن صرف.');

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);

        $products = Product::where('is_active', true)
            ->with(['variations:id,product_id,name,sku,cost_price', 'unit:id,name,symbol'])
            ->select('id', 'name', 'sku', 'barcode', 'tracking_type', 'cost_price', 'unit_id')
            ->get();

        return Inertia::render('Inventory/Vouchers/DeliveryCreate', [
            'warehouses'  => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name', 'branch_id')->get(),
            'contacts'    => Contact::whereIn('type', ['customer', 'both'])->select('id', 'name', 'phone')->get(),
            'costCenters' => CostCenter::select('id', 'name')->get(),
            'units'       => Unit::select('id', 'name', 'symbol')->get(),
            'products'    => $products,
            'canViewCost' => $user?->can('inventory.view_cost') ?? false,
        ]);
    }

    public function deliveryStore(StoreStockVoucherRequest $request): RedirectResponse
    {
        $user = $request->user();
        $warehouse = Warehouse::findOrFail($request->warehouse_id);
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        abort_unless(in_array($warehouse->id, $allowedWarehouseIds), 403, 'غير مصرح لك بإجراء عمليات على هذا المستودع.');

        $branchId = $warehouse->branch_id ?? $user->branch_id;
        $fiscalYear = FiscalYear::where('status', 'open')->first() ?? FiscalYear::first();

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('inventory-attachments', 'local');
        }

        $voucher = DB::transaction(function () use ($request, $user, $branchId, $fiscalYear, $warehouse, $attachmentPath) {
            $adjNumber = $this->sequenceService->getNextNumber($branchId, $fiscalYear->id, 'stock_adjustment', 'DLV');

            $stockAdjustment = StockAdjustment::create([
                'adjustment_number'  => $adjNumber,
                'type'               => 'delivery_voucher',
                'date'               => $request->date,
                'fiscal_year_id'     => $fiscalYear->id,
                'branch_id'          => $branchId,
                'warehouse_id'       => $warehouse->id,
                'contact_id'         => $request->contact_id,
                'cost_center_id'     => $request->cost_center_id,
                'external_reference' => $request->external_reference,
                'attachment_path'    => $attachmentPath,
                'status'             => 'draft',
                'notes'              => $request->notes,
                'created_by'         => $user->id,
                'shipping_status'    => $request->shipping_status,
                'shipping_company'   => $request->shipping_company,
                'payment_method'     => $request->payment_method,
                'payment_status'     => $request->payment_status ?? 'إذن صرف',
                'total_before_tax'   => $request->total_before_tax ?? 0,
                'tax_amount'         => $request->tax_amount ?? 0,
                'discount_amount'    => $request->discount_amount ?? 0,
                'final_total'        => $request->final_total ?? 0,
                'paid_amount'        => $request->paid_amount ?? 0,
                'due_amount'         => $request->due_amount ?? 0,
                'return_due_amount'  => $request->return_due_amount ?? 0,
            ]);

            foreach ($request->lines as $lineData) {
                $product = Product::findOrFail($lineData['product_id']);
                $unitCost = (float) ($lineData['unit_cost'] ?? $product->cost_price ?? 0);
                $variationId = $lineData['variation_id'] ?? null;
                $itemNo = $lineData['item_no'] ?? null;
                $supplierCode = $lineData['supplier_code'] ?? null;
                $customField4 = $lineData['custom_field_4'] ?? null;

                if ($product->tracking_type === 'serial') {
                    $serialIds = $lineData['serial_ids'] ?? [];
                    if (!empty($lineData['serial_id'])) {
                        $serialIds[] = $lineData['serial_id'];
                    }
                    $serialIds = array_unique(array_filter($serialIds));

                    foreach ($serialIds as $sid) {
                        $serial = ProductSerial::find($sid);
                        $cost = $serial ? (float) $serial->cost_price : $unitCost;

                        StockAdjustmentLine::create([
                            'stock_adjustment_id' => $stockAdjustment->id,
                            'product_id'          => $product->id,
                            'variation_id'        => $variationId,
                            'serial_id'           => $sid,
                            'adjusted_quantity'   => 1,
                            'direction'           => 'out',
                            'unit_cost'           => $cost,
                            'item_no'             => $itemNo,
                            'supplier_code'       => $supplierCode,
                            'custom_field_4'      => $customField4,
                            'notes'               => $lineData['notes'] ?? null,
                        ]);
                    }
                } else {
                    StockAdjustmentLine::create([
                        'stock_adjustment_id' => $stockAdjustment->id,
                        'product_id'          => $product->id,
                        'variation_id'        => $variationId,
                        'serial_id'           => null,
                        'adjusted_quantity'   => (float) $lineData['adjusted_quantity'],
                        'direction'           => 'out',
                        'unit_cost'           => $unitCost,
                        'item_no'             => $itemNo,
                        'supplier_code'       => $supplierCode,
                        'custom_field_4'      => $customField4,
                        'notes'               => $lineData['notes'] ?? null,
                    ]);
                }
            }

            if ($request->input('action') === 'post' || $request->boolean('auto_post', true)) {
                $this->adjustmentService->post($stockAdjustment);
            }

            return $stockAdjustment;
        });

        return redirect()->route('inventory.vouchers.delivery.show', $voucher->id)
            ->with('success', 'تم إنشاء أذن الصرف بنجاح.');
    }

    public function deliveryShow(Request $request, StockAdjustment $voucher): Response
    {
        abort_unless($request->user()?->can('inventory.delivery_voucher.view'), 403, 'غير مصرح لك بعرض أذن الصرف.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all')) {
            $allowed = $this->getAllowedWarehouseIds($user);
            if (!in_array($voucher->warehouse_id, $allowed)) {
                abort(403, 'غير مصرح لك بعرض هذا السند.');
            }
        }

        $voucher->load([
            'branch:id,name',
            'warehouse:id,name',
            'fiscalYear:id,name',
            'creator:id,name',
            'contact:id,name',
            'costCenter:id,name',
            'lines.product:id,name,sku,tracking_type,unit_id',
            'lines.product.unit:id,name,symbol',
            'lines.variation:id,name,sku',
            'lines.serial:id,serial_number,imei1,imei2,status',
        ]);

        $canViewCost = $user?->can('inventory.view_cost') ?? false;
        if (!$canViewCost) {
            foreach ($voucher->lines as $line) {
                $line->unit_cost = 0;
            }
        }

        return Inertia::render('Inventory/Vouchers/DeliveryShow', [
            'voucher'     => $voucher,
            'canViewCost' => $canViewCost,
        ]);
    }

    public function post(Request $request, StockAdjustment $voucher): RedirectResponse
    {
        $perm = $voucher->type === 'delivery_voucher'
            ? 'inventory.delivery_voucher.view'
            : 'inventory.receiving_voucher.view';

        abort_unless($request->user()?->can($perm), 403, 'غير مصرح لك بترحيل السند.');

        // Branch isolation on the record itself
        $user = $request->user();
        if ($user && !$user->can('branches.view_all')) {
            $allowed = $this->getAllowedWarehouseIds($user);
            if (empty($allowed) || !in_array($voucher->warehouse_id, $allowed)) {
                abort(403, 'غير مصرح لك بترحيل سند تابع لفرع آخر.');
            }
        }

        $this->adjustmentService->post($voucher);

        return back()->with('success', 'تم ترحيل السند وتحديث المخزون بنجاح.');
    }

    /**
     * Delete a voucher (Drafts only; posted returns 422 with Arabic error message).
     */
    public function destroy(Request $request, StockAdjustment $voucher): RedirectResponse
    {
        $perm = $voucher->type === 'delivery_voucher'
            ? 'inventory.delivery_voucher.view'
            : 'inventory.receiving_voucher.view';

        abort_unless($request->user()?->can($perm), 403, 'غير مصرح لك بحذف هذا السند.');

        // Branch isolation on the record itself
        $user = $request->user();
        if ($user && !$user->can('branches.view_all')) {
            $allowed = $this->getAllowedWarehouseIds($user);
            if (empty($allowed) || !in_array($voucher->warehouse_id, $allowed)) {
                abort(403, 'غير مصرح لك بحذف سند تابع لفرع آخر.');
            }
        }

        if ($voucher->status !== 'draft') {
            abort(422, 'لا يمكن حذف السند إلا إذا كان بحالة مسودة. السندات المرحلة لا تُحذف حفاظاً على دقة الأرصدة والقيود المحاسبية.');
        }

        $type = $voucher->type;
        DB::transaction(function () use ($voucher) {
            $voucher->lines()->delete();
            $voucher->delete();
        });

        $redirectRoute = $type === 'receiving_voucher'
            ? 'inventory.vouchers.receiving'
            : 'inventory.vouchers.delivery';

        return redirect()->route($redirectRoute)->with('success', 'تم حذف مسودة السند بنجاح.');
    }

    /**
     * Download the attachment of a voucher with branch isolation and path-traversal protection.
     * Storage: storage/app/private/inventory-attachments/ (outside public)
     */
    public function downloadAttachment(Request $request, StockAdjustment $voucher): \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\Response
    {
        $perm = $voucher->type === 'delivery_voucher'
            ? 'inventory.delivery_voucher.view'
            : 'inventory.receiving_voucher.view';

        abort_unless($request->user()?->can($perm), 403, 'غير مصرح لك بتنزيل المرفق.');

        // Branch isolation
        $user = $request->user();
        if ($user && !$user->can('branches.view_all')) {
            $allowed = $this->getAllowedWarehouseIds($user);
            if (empty($allowed) || !in_array($voucher->warehouse_id, $allowed)) {
                abort(403, 'غير مصرح لك بتنزيل مرفق سند تابع لفرع آخر.');
            }
        }

        if (!$voucher->attachment_path) {
            abort(404, 'لا يوجد مرفق لهذا السند.');
        }

        // Path-traversal protection: ensure path stays within the allowed directory
        if (str_contains($voucher->attachment_path, '..')) {
            abort(403, 'مسار الملف غير صالح.');
        }

        $storedPath = str_replace('\\', '/', ltrim($voucher->attachment_path, '/\\'));
        $candidates = [
            ['disk' => 'local',  'prefix' => 'inventory-attachments/'],
            ['disk' => 'public', 'prefix' => 'vouchers/'],
        ];

        foreach ($candidates as $candidate) {
            if (! str_starts_with($storedPath, $candidate['prefix'])) {
                continue;
            }
            $disk = \Illuminate\Support\Facades\Storage::disk($candidate['disk']);
            $base = realpath($disk->path(rtrim($candidate['prefix'], '/')));
            $realPath = realpath($disk->path($storedPath));
            if ($base && $realPath && str_starts_with($realPath, $base . DIRECTORY_SEPARATOR) && $disk->exists($storedPath)) {
                return response()->download($realPath, basename($storedPath));
            }
        }

        abort(404, 'الملف غير موجود على القرص.');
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

    private function exportCsv($query, string $prefix, bool $canViewCost): StreamedResponse
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $prefix . '_' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($query, $canViewCost) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM
            fputcsv($handle, [
                'تاريخ',
                'الفاتورة رقم',
                'اسم العميل / الجهة',
                'رقم الاتصال',
                'الفرع',
                'المستودع',
                'حالة الدفع',
                'طريقة الدفع',
                'الإجمالي قبل الضريبة',
                'الإجمالي',
                'المدفوع',
                'بيع مستحق',
                'مرتجعات البيع المستحقة',
                'حالة الشحن',
                'شركة الشحن',
                'مجموع العناصر',
                'مركز التكلفة',
                'أضيفت بواسطة',
                'الملاحظات',
            ]);

            $query->lazyByIdDesc(100)->each(function ($item) use ($handle, $canViewCost) {
                $totalStr = $canViewCost ? number_format((float) ($item->total_cost ?? 0), 2, '.', '') : '0.00';
                $badgeName = $item->type === 'delivery_voucher' ? 'إذن صرف' : 'إذن إضافة';
                fputcsv($handle, [
                    $this->sanitizeCsvCell($item->date ? substr((string)$item->date, 0, 10) : ''),
                    $this->sanitizeCsvCell($item->adjustment_number),
                    $this->sanitizeCsvCell($item->contact?->name ?? '—'),
                    $this->sanitizeCsvCell($item->contact?->phone ?? '—'),
                    $this->sanitizeCsvCell($item->branch?->name ?? '—'),
                    $this->sanitizeCsvCell($item->warehouse?->name ?? '—'),
                    $this->sanitizeCsvCell($item->payment_status ?? $badgeName),
                    $this->sanitizeCsvCell($item->payment_method ?? '—'),
                    '0.00',
                    $totalStr,
                    '0.00',
                    '0.00',
                    '0.00',
                    $this->sanitizeCsvCell($item->shipping_status ?? '—'),
                    $this->sanitizeCsvCell($item->shipping_company ?? '—'),
                    number_format((float) ($item->lines_count ?? 0), 2, '.', ''),
                    $this->sanitizeCsvCell($item->costCenter?->name ?? '—'),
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
        $first = $value[0] ?? '';
        if (in_array($first, ['=', '+', '-', '@', "\t", "\r"])) {
            return "'" . $value;
        }
        return $value;
    }
}
