<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseRequestRequest;
use App\Http\Requests\UpdatePurchaseRequestRequest;
use App\Models\Branch;
use App\Models\Contact;
use App\Models\Product;
use App\Models\PurchaseRequest;
use App\Models\Tax;
use App\Models\Warehouse;
use App\Services\PurchaseRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseRequestController extends Controller
{
    public function __construct(
        private readonly PurchaseRequestService $requestService
    ) {}

    /**
     * قائمة طلبيات الشراء (الشاشة 1 بالمرجع)
     */
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('purchases.order_request.view'), 403, 'غير مصرح لك بعرض طلبيات الشراء.');

        $query = PurchaseRequest::with([
            'supplier:id,name,phone',
            'branch:id,name',
            'warehouse:id,name',
            'creator:id,name',
            'lines.purchaseOrderLines.purchaseOrder',
        ]);

        $user = $request->user();
        if ($user && ! $user->can('branches.view_all') && $user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('shipping_status')) {
            $query->where('shipping_status', $request->shipping_status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('request_number', 'like', "%{$s}%")
                    ->orWhere('shipping_details', 'like', "%{$s}%")
                    ->orWhere('delivered_to', 'like', "%{$s}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$s}%"));
            });
        }

        $perPage = (int) $request->input('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100]) ? $perPage : 10;

        $requests = $query->latest('id')->paginate($perPage)->withQueryString();

        // حساب الكميات المتبقية لكل طلبية وتضمينها
        $requests->through(function ($item) {
            $item->remaining_quantity = $item->remaining_quantity;
            $item->total_ordered_qty = (float) $item->lines->sum('quantity');
            return $item;
        });

        $suppliers = Contact::where('type', 'supplier')->where('is_active', true)->select('id', 'name')->get();
        $branches = Branch::where('is_active', true)->select('id', 'name')->get();
        $warehouses = Warehouse::where('is_active', true)->select('id', 'name', 'branch_id')->get();

        return Inertia::render('Purchases/OrderRequests', [
            'requests'   => $requests,
            'filters'    => $request->only(['branch_id', 'supplier_id', 'status', 'shipping_status', 'date_from', 'date_to', 'search', 'per_page']),
            'suppliers'  => $suppliers,
            'branches'   => $branches,
            'warehouses' => $warehouses,
        ]);
    }

    /**
     * شاشة إضافة طلبية شراء (الشاشة 2 بالمرجع)
     */
    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('purchases.order_request.view'), 403, 'غير مصرح لك بإضافة طلبية شراء.');

        $user = $request->user();
        $branchesQuery = Branch::where('is_active', true);
        if ($user && ! $user->can('branches.view_all') && $user->branch_id) {
            $branchesQuery->where('id', $user->branch_id);
        }

        $suppliers = Contact::where('type', 'supplier')->where('is_active', true)->select('id', 'name', 'phone', 'tax_number')->get();
        $branches = $branchesQuery->select('id', 'name')->get();
        $warehouses = Warehouse::where('is_active', true)->select('id', 'name', 'branch_id')->get();
        $taxes = Tax::where('is_active', true)->select('id', 'name', 'rate')->get();
        $products = Product::where('is_active', true)
            ->with(['unit:id,name', 'variations:id,product_id,name,sku,cost_price'])
            ->select('id', 'name', 'sku', 'barcode', 'cost_price', 'unit_id', 'tracking_type')
            ->get();

        return Inertia::render('Purchases/Requests/Create', [
            'suppliers'  => $suppliers,
            'branches'   => $branches,
            'warehouses' => $warehouses,
            'taxes'      => $taxes,
            'products'   => $products,
        ]);
    }

    /**
     * حفظ طلبية الشراء
     */
    public function store(StorePurchaseRequestRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('document_file')) {
            $data['document'] = $request->file('document_file')->store('purchases/requests/' . now()->year, 'public');
        }

        if ($request->hasFile('shipping_doc_file')) {
            $data['shipping_documents'] = $request->file('shipping_doc_file')->store('purchases/shipping_docs/' . now()->year, 'public');
        }

        $purchaseRequest = $this->requestService->create($data);

        return redirect()->route('purchases.order_requests')
            ->with('success', 'تم إنشاء طلبية الشراء بنجاح رقم ' . $purchaseRequest->request_number);
    }

    /**
     * فحص طلبية الشراء (نافذة منبثقة أو استجابة JSON)
     */
    public function show(Request $request, PurchaseRequest $purchaseRequest): JsonResponse|Response
    {
        abort_unless($request->user()?->can('purchases.order_request.view'), 403, 'غير مصرح لك بعرض طلبية الشراء.');

        $purchaseRequest->load([
            'supplier',
            'branch',
            'warehouse',
            'creator',
            'lines.product.unit',
            'lines.variation',
            'lines.purchaseOrderLines.purchaseOrder',
            'purchaseOrders.creator',
        ]);

        $purchaseRequest->remaining_quantity = $purchaseRequest->remaining_quantity;
        $purchaseRequest->lines->each(function ($line) {
            $line->invoiced_quantity = $line->invoiced_quantity;
            $line->remaining_quantity = $line->remaining_quantity;
        });

        if ($request->wantsJson()) {
            return response()->json($purchaseRequest);
        }

        return Inertia::render('Purchases/Requests/Show', [
            'purchaseRequest' => $purchaseRequest,
        ]);
    }

    /**
     * شاشة تعديل طلبية شراء
     */
    public function edit(Request $request, PurchaseRequest $purchaseRequest): Response|RedirectResponse
    {
        abort_unless($request->user()?->can('purchases.order_request.view'), 403, 'غير مصرح لك بتعديل طلبية الشراء.');

        if ($purchaseRequest->status !== 'ordered') {
            return redirect()->route('purchases.order_requests')
                ->with('error', 'لا يمكن تعديل طلبية شراء تم تحويلها جزئياً أو كلياً.');
        }

        $purchaseRequest->load(['lines.product.unit', 'lines.variation']);

        $user = $request->user();
        $branchesQuery = Branch::where('is_active', true);
        if ($user && ! $user->can('branches.view_all') && $user->branch_id) {
            $branchesQuery->where('id', $user->branch_id);
        }

        $suppliers = Contact::where('type', 'supplier')->where('is_active', true)->select('id', 'name', 'phone', 'tax_number')->get();
        $branches = $branchesQuery->select('id', 'name')->get();
        $warehouses = Warehouse::where('is_active', true)->select('id', 'name', 'branch_id')->get();
        $taxes = Tax::where('is_active', true)->select('id', 'name', 'rate')->get();
        $products = Product::where('is_active', true)
            ->with(['unit:id,name', 'variations:id,product_id,name,sku,cost_price'])
            ->select('id', 'name', 'sku', 'barcode', 'cost_price', 'unit_id', 'tracking_type')
            ->get();

        return Inertia::render('Purchases/Requests/Edit', [
            'purchaseRequest' => $purchaseRequest,
            'suppliers'       => $suppliers,
            'branches'        => $branches,
            'warehouses'      => $warehouses,
            'taxes'           => $taxes,
            'products'        => $products,
        ]);
    }

    /**
     * تحديث طلبية الشراء
     */
    public function update(UpdatePurchaseRequestRequest $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('document_file')) {
            $data['document'] = $request->file('document_file')->store('purchases/requests/' . now()->year, 'public');
        }

        if ($request->hasFile('shipping_doc_file')) {
            $data['shipping_documents'] = $request->file('shipping_doc_file')->store('purchases/shipping_docs/' . now()->year, 'public');
        }

        try {
            $this->requestService->update($purchaseRequest, $data);
            return redirect()->route('purchases.order_requests')
                ->with('success', 'تم تعديل طلبية الشراء بنجاح.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * حذف طلبية الشراء
     */
    public function destroy(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        abort_unless($request->user()?->can('purchases.order_request.view'), 403, 'غير مصرح لك بحذف طلبية الشراء.');

        try {
            $this->requestService->delete($purchaseRequest);
            return redirect()->route('purchases.order_requests')
                ->with('success', 'تم حذف طلبية الشراء بنجاح.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
