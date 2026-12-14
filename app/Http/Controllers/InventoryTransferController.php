<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInventoryTransferRequest;
use App\Models\FiscalYear;
use App\Models\InventoryTransfer;
use App\Models\InventoryTransferLine;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\StockBalance;
use App\Models\Warehouse;
use App\Services\DocumentSequenceService;
use App\Services\InventoryTransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryTransferController extends Controller
{
    public function __construct(
        protected InventoryTransferService $transferService,
        protected DocumentSequenceService $sequenceService
    ) {}

    /**
     * Display a paginated listing of inventory transfers.
     */
    public function index(Request $request): Response|StreamedResponse
    {
        abort_unless($request->user()?->can('inventory.transfers_list.view'), 403, 'غير مصرح لك بعرض قائمة تحويلات المخزون.');

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        $canViewCost = $user?->can('inventory.view_cost') ?? false;

        $query = InventoryTransfer::query()
            ->with(['fromWarehouse.branch:id,name', 'toWarehouse.branch:id,name', 'fiscalYear:id,name', 'creator:id,name', 'receiver:id,name'])
            ->withCount('lines')
            ->select('inventory_transfers.*')
            ->selectSub(
                InventoryTransferLine::selectRaw('COALESCE(SUM(quantity), 0)')
                    ->whereColumn('inventory_transfers.id', 'inventory_transfer_lines.inventory_transfer_id'),
                'total_quantity'
            );

        if ($canViewCost) {
            $query->selectSub(
                InventoryTransferLine::selectRaw('COALESCE(SUM(quantity * unit_cost), 0)')
                    ->whereColumn('inventory_transfers.id', 'inventory_transfer_lines.inventory_transfer_id'),
                'total_cost'
            );
        } else {
            $query->selectRaw('0 as total_cost');
        }

        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $query->where(function ($q) use ($allowedWarehouseIds) {
                    $q->whereIn('from_warehouse_id', $allowedWarehouseIds)
                      ->orWhereIn('to_warehouse_id', $allowedWarehouseIds);
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('transfer_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($request->filled('from_warehouse_id')) {
            $query->where('from_warehouse_id', $request->from_warehouse_id);
        }

        if ($request->filled('to_warehouse_id')) {
            $query->where('to_warehouse_id', $request->to_warehouse_id);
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

        if ($request->query('export') === 'csv') {
            return $this->exportCsv($query, $canViewCost);
        }

        $perPage = min(max((int) $request->input('per_page', 25), 10), 100);
        $transfers = $query->latest('id')->paginate($perPage)->withQueryString();

        return Inertia::render('Inventory/Transfers/Index', [
            'transfers'     => $transfers,
            'filters'       => $request->only(['from_warehouse_id', 'to_warehouse_id', 'status', 'date_from', 'date_to', 'search', 'per_page']),
            'warehouses'    => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name')->get(),
            'allWarehouses' => Warehouse::select('id', 'name')->get(),
            'canViewCost'   => $canViewCost,
        ]);
    }

    /**
     * Show the form for creating a new transfer.
     */
    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('inventory.transfer_create.view'), 403, 'غير مصرح لك بإنشاء تحويل مخزون.');

        $user = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);

        $products = Product::where('is_active', true)
            ->with(['variations:id,product_id,name,sku,cost_price', 'unit:id,name,symbol'])
            ->select('id', 'name', 'sku', 'barcode', 'tracking_type', 'cost_price', 'unit_id')
            ->get();

        return Inertia::render('Inventory/Transfers/Create', [
            'fromWarehouses' => Warehouse::whereIn('id', $allowedWarehouseIds)->select('id', 'name', 'branch_id')->get(),
            'toWarehouses'   => Warehouse::select('id', 'name', 'branch_id')->get(),
            'products'       => $products,
        ]);
    }

    /**
     * Store a newly created inventory transfer.
     */
    public function store(StoreInventoryTransferRequest $request): RedirectResponse
    {
        $user = $request->user();
        $fromWarehouse = Warehouse::findOrFail($request->from_warehouse_id);
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        abort_unless(in_array($fromWarehouse->id, $allowedWarehouseIds), 403, 'غير مصرح لك بإنشاء تحويل من مستودع تابع لفرع آخر.');

        $branchId = $fromWarehouse->branch_id ?? $user->branch_id;
        $fiscalYear = FiscalYear::where('status', 'open')->first() ?? FiscalYear::first();

        $transfer = DB::transaction(function () use ($request, $user, $branchId, $fiscalYear) {
            $trfNumber = $this->sequenceService->getNextNumber($branchId, $fiscalYear->id, 'transfer', 'ITR');

            $transfer = InventoryTransfer::create([
                'transfer_number'   => $trfNumber,
                'date'              => $request->date,
                'fiscal_year_id'    => $fiscalYear->id,
                'from_warehouse_id' => $request->from_warehouse_id,
                'to_warehouse_id'   => $request->to_warehouse_id,
                'shipping_cost'     => (float) ($request->shipping_cost ?? 0),
                'status'            => 'draft',
                'notes'             => $request->notes,
                'created_by'        => $user->id,
            ]);

            foreach ($request->lines as $lineData) {
                $product = Product::findOrFail($lineData['product_id']);
                $variationId = $lineData['variation_id'] ?? null;

                // Determine unit cost from source balance (ADR-25)
                $sourceBalance = StockBalance::where('product_id', $product->id)
                    ->where('warehouse_id', $request->from_warehouse_id)
                    ->where(function ($q) use ($variationId) {
                        if ($variationId === null) {
                            $q->whereNull('variation_id');
                        } else {
                            $q->where('variation_id', $variationId);
                        }
                    })
                    ->first();
                $unitCost = $sourceBalance ? (float) $sourceBalance->avg_cost : (float) ($product->cost_price ?? 0);

                $unitId = $lineData['unit_id'] ?? $product->unit_id;

                if ($product->tracking_type === 'serial') {
                    $serialIds = $lineData['serial_ids'] ?? [];
                    if (!empty($lineData['serial_id'])) {
                        $serialIds[] = $lineData['serial_id'];
                    }
                    $serialIds = array_unique(array_filter($serialIds));

                    foreach ($serialIds as $sid) {
                        $serial = ProductSerial::find($sid);
                        $itemCost = $serial ? (float) $serial->cost_price : $unitCost;

                        InventoryTransferLine::create([
                            'inventory_transfer_id' => $transfer->id,
                            'product_id'            => $product->id,
                            'variation_id'          => $variationId,
                            'serial_id'             => $sid,
                            'quantity'              => 1,
                            'unit_id'               => $unitId,
                            'unit_cost'             => $itemCost,
                            'notes'                 => $lineData['notes'] ?? null,
                        ]);
                    }
                } else {
                    InventoryTransferLine::create([
                        'inventory_transfer_id' => $transfer->id,
                        'product_id'            => $product->id,
                        'variation_id'          => $variationId,
                        'serial_id'             => null,
                        'quantity'              => (float) $lineData['quantity'],
                        'unit_id'               => $unitId,
                        'unit_cost'             => $unitCost,
                        'notes'                 => $lineData['notes'] ?? null,
                    ]);
                }
            }

            if ($request->input('action') === 'send') {
                $this->transferService->send($transfer);
            }

            return $transfer;
        });

        return redirect()->route('inventory.transfers.show', $transfer->id)
            ->with('success', 'تم إنشاء تحويل المخزون بنجاح.');
    }

    /**
     * Display the specified transfer.
     */
    public function show(Request $request, InventoryTransfer $transfer): Response
    {
        abort_unless($request->user()?->can('inventory.transfers_list.view'), 403, 'غير مصرح لك بعرض تفاصيل التحويل.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all')) {
            $allowed = $this->getAllowedWarehouseIds($user);
            if (!in_array($transfer->from_warehouse_id, $allowed) && !in_array($transfer->to_warehouse_id, $allowed)) {
                abort(403, 'غير مصرح لك بعرض هذا التحويل.');
            }
        }

        $transfer->load([
            'fromWarehouse.branch:id,name',
            'toWarehouse.branch:id,name',
            'fiscalYear:id,name',
            'creator:id,name',
            'receiver:id,name',
            'lines.product:id,name,sku,tracking_type',
            'lines.variation:id,name,sku',
            'lines.serial:id,serial_number,imei1,imei2,status',
        ]);

        $canViewCost = $user?->can('inventory.view_cost') ?? false;
        if (!$canViewCost) {
            foreach ($transfer->lines as $line) {
                $line->unit_cost = 0;
            }
        }

        return Inertia::render('Inventory/Transfers/Show', [
            'transfer'    => $transfer,
            'canViewCost' => $canViewCost,
        ]);
    }

    /**
     * Send transfer (deducts from source warehouse and transitions serials to transferred).
     */
    public function send(Request $request, InventoryTransfer $transfer): RedirectResponse
    {
        abort_unless($request->user()?->can('inventory.transfers_list.view'), 403, 'غير مصرح لك بإرسال التحويل.');

        // Branch isolation: must own the source warehouse
        $user = $request->user();
        if ($user && !$user->can('branches.view_all')) {
            $allowed = $this->getAllowedWarehouseIds($user);
            if (empty($allowed) || !in_array($transfer->from_warehouse_id, $allowed)) {
                abort(403, 'غير مصرح لك بإرسال تحويل من مستودع تابع لفرع آخر.');
            }
        }

        $this->transferService->send($transfer);

        return back()->with('success', 'تم إرسال التحويل وخصم الكميات من المستودع المصدر بنجاح.');
    }

    /**
     * Receive transfer (adds to destination warehouse and transitions serials to in_stock).
     */
    public function receive(Request $request, InventoryTransfer $transfer): RedirectResponse
    {
        abort_unless($request->user()?->can('inventory.transfers_list.view'), 403, 'غير مصرح لك باستلام التحويل.');

        // Branch isolation: must own the destination warehouse
        $user = $request->user();
        if ($user && !$user->can('branches.view_all')) {
            $allowed = $this->getAllowedWarehouseIds($user);
            if (empty($allowed) || !in_array($transfer->to_warehouse_id, $allowed)) {
                abort(403, 'غير مصرح لك باستلام تحويل في مستودع تابع لفرع آخر.');
            }
        }

        $this->transferService->receive($transfer, $request->user()?->id);

        return back()->with('success', 'تم استلام التحويل وإيداع الكميات في المستودع الوجهة بنجاح.');
    }

    /**
     * Delete transfer (Draft only; sent/received returns 422 with Arabic error message).
     */
    public function destroy(Request $request, InventoryTransfer $transfer): RedirectResponse
    {
        abort_unless($request->user()?->can('inventory.transfers_list.view'), 403, 'غير مصرح لك بحذف أمر التحويل.');

        // Branch isolation on the record itself
        $user = $request->user();
        if ($user && !$user->can('branches.view_all')) {
            $allowed = $this->getAllowedWarehouseIds($user);
            if (empty($allowed) || (!in_array($transfer->from_warehouse_id, $allowed) && !in_array($transfer->to_warehouse_id, $allowed))) {
                abort(403, 'غير مصرح لك بحذف تحويل تابع لفرع آخر.');
            }
        }

        if ($transfer->status !== 'draft') {
            abort(422, 'لا يمكن حذف أمر التحويل إلا إذا كان بحالة مسودة. التحويلات المرسلة أو المستلمة لا تُحذف حفاظاً على دقة الأرصدة وسجل الحركات.');
        }

        DB::transaction(function () use ($transfer) {
            $transfer->lines()->delete();
            $transfer->delete();
        });

        return redirect()->route('inventory.transfers.index')->with('success', 'تم حذف مسودة أمر التحويل بنجاح.');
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

    private function exportCsv($query, bool $canViewCost): StreamedResponse
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="inventory_transfers_' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($query, $canViewCost) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM
            fputcsv($handle, ['رقم التحويل', 'من مستودع', 'إلى مستودع', 'التاريخ', 'الحالة', 'تكلفة الشحن (SAR)', 'إجمالي التكلفة (SAR)', 'إجمالي الكمية', 'عدد البنود', 'أنشئ بواسطة', 'الملاحظات']);

            $query->lazyByIdDesc(100)->each(function ($item) use ($handle, $canViewCost) {
                $costStr = $canViewCost ? number_format((float) ($item->total_cost ?? 0), 2, '.', '') : '—';
                fputcsv($handle, [
                    $this->sanitizeCsvCell($item->transfer_number),
                    $this->sanitizeCsvCell($item->fromWarehouse?->name ?? '—'),
                    $this->sanitizeCsvCell($item->toWarehouse?->name ?? '—'),
                    $this->sanitizeCsvCell($item->date ? substr((string)$item->date, 0, 10) : ''),
                    match ($item->status) {
                        'received' => 'مستلم',
                        'sent'     => 'مرسل',
                        default    => 'مسودة',
                    },
                    number_format((float) ($item->shipping_cost ?? 0), 2, '.', ''),
                    $costStr,
                    number_format((float) ($item->total_quantity ?? 0), 2, '.', ''),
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
        $first = $value[0] ?? '';
        if (in_array($first, ['=', '+', '-', '@', "\t", "\r"])) {
            return "'" . $value;
        }
        return $value;
    }
}
