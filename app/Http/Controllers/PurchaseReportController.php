<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\PurchasePayment;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseReportController extends Controller
{
    /**
     * تقرير العناصر (Items Report)
     */
    public function items(Request $request): Response
    {
        abort_unless($request->user()?->can('purchases.items_report.view'), 403, 'غير مصرح لك بعرض تقرير عناصر المشتريات.');

        $query = PurchaseOrderLine::query()
            ->with([
                'product:id,name,sku,category_id,unit_id,description',
                'product.category:id,name',
                'unit:id,name',
                'purchaseOrder:id,order_number,date,contact_id,branch_id,warehouse_id',
                'purchaseOrder.contact:id,name',
                'purchaseOrder.branch:id,name',
                'purchaseOrder.warehouse:id,name',
            ])
            ->whereHas('purchaseOrder', function ($q) use ($request) {
                if ($request->filled('date_from')) {
                    $q->whereDate('date', '>=', $request->date_from);
                }
                if ($request->filled('date_to')) {
                    $q->whereDate('date', '<=', $request->date_to);
                }
                if ($request->filled('contact_id')) {
                    $q->where('contact_id', $request->contact_id);
                }
                if ($request->filled('branch_id')) {
                    $q->where('branch_id', $request->branch_id);
                }
            });

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('product', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                      ->orWhere('sku', 'like', "%{$search}%");
                })->orWhereHas('purchaseOrder', function ($sq) use ($search) {
                    $sq->where('order_number', 'like', "%{$search}%");
                });
            });
        }

        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 25;
        }

        $items = $query->latest('id')->paginate($perPage)->withQueryString();

        $metricsQuery = clone $query;
        $totalQty = (float) $metricsQuery->sum('quantity');
        $totalCost = (float) $metricsQuery->sum('total_amount');

        $suppliers = Contact::whereIn('type', ['supplier', 'both'])->where('is_active', true)->select('id', 'name')->get();
        $branches = \App\Models\Branch::where('is_active', true)->select('id', 'name')->get();

        return Inertia::render('Purchases/Reports/ItemsReport', [
            'items'     => $items,
            'filters'   => $request->only(['search', 'contact_id', 'branch_id', 'date_from', 'date_to', 'per_page']),
            'metrics'   => [
                'total_qty'  => $totalQty,
                'total_cost' => $totalCost,
            ],
            'suppliers' => $suppliers,
            'branches'  => $branches,
        ]);
    }

    /**
     * تقرير مشتريات المنتجات (Products Purchases Report)
     */
    public function products(Request $request): Response
    {
        abort_unless($request->user()?->can('purchases.products_report.view'), 403, 'غير مصرح لك بعرض تقرير مشتريات المنتجات.');

        $query = DB::table('purchase_order_lines')
            ->join('products', 'purchase_order_lines.product_id', '=', 'products.id')
            ->join('purchase_orders', 'purchase_order_lines.purchase_order_id', '=', 'purchase_orders.id')
            ->leftJoin('contacts', 'purchase_orders.contact_id', '=', 'contacts.id')
            ->leftJoin('units', 'products.unit_id', '=', 'units.id')
            ->select(
                'purchase_order_lines.id as line_id',
                'products.id as product_id',
                'products.name as product_name',
                'products.sku as product_sku',
                'contacts.name as supplier_name',
                'purchase_orders.order_number',
                'purchase_orders.date as purchase_date',
                'purchase_order_lines.quantity',
                'units.name as unit_name',
                'purchase_order_lines.unit_cost',
                'purchase_order_lines.total_amount'
            );

        if ($request->filled('date_from')) {
            $query->whereDate('purchase_orders.date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('purchase_orders.date', '<=', $request->date_to);
        }

        if ($request->filled('contact_id')) {
            $query->where('purchase_orders.contact_id', $request->contact_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                  ->orWhere('products.sku', 'like', "%{$search}%")
                  ->orWhere('purchase_orders.order_number', 'like', "%{$search}%")
                  ->orWhere('contacts.name', 'like', "%{$search}%");
            });
        }

        $metricsQuery = clone $query;
        $totalQuantity = (float) $metricsQuery->sum('purchase_order_lines.quantity');
        $totalSpending = (float) $metricsQuery->sum('purchase_order_lines.total_amount');

        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 25;
        }

        $products = $query->orderByDesc('purchase_orders.date')->orderByDesc('purchase_order_lines.id')->paginate($perPage)->withQueryString();

        $suppliers = Contact::whereIn('type', ['supplier', 'both'])->where('is_active', true)->select('id', 'name')->get();

        return Inertia::render('Purchases/Reports/ProductsReport', [
            'products' => $products,
            'suppliers' => $suppliers,
            'metrics' => [
                'total_quantity' => $totalQuantity,
                'total_spending' => $totalSpending,
            ],
            'filters'  => $request->only(['search', 'contact_id', 'date_from', 'date_to', 'per_page']),
        ]);
    }

    /**
     * تقرير مرتجع المنتجات (Products Returns Report)
     */
    public function productsReturns(Request $request): Response
    {
        abort_unless($request->user()?->can('purchases.products_returns_report.view'), 403, 'غير مصرح لك بعرض تقرير مرتجع المنتجات.');

        $query = PurchaseReturnLine::query()
            ->with([
                'product:id,name,sku',
                'purchaseReturn:id,return_number,date,contact_id,original_purchase_id,refund_status,status',
                'purchaseReturn.contact:id,name',
                'purchaseReturn.originalPurchase:id,order_number',
            ])
            ->whereHas('purchaseReturn', function ($q) use ($request) {
                if ($request->filled('date_from')) {
                    $q->whereDate('date', '>=', $request->date_from);
                }
                if ($request->filled('date_to')) {
                    $q->whereDate('date', '<=', $request->date_to);
                }
                if ($request->filled('contact_id')) {
                    $q->where('contact_id', $request->contact_id);
                }
            });

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('product', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"))
                  ->orWhereHas('purchaseReturn', fn ($sq) => $sq->where('return_number', 'like', "%{$search}%"))
                  ->orWhereHas('purchaseReturn.originalPurchase', fn ($sq) => $sq->where('order_number', 'like', "%{$search}%"));
            });
        }

        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 25;
        }

        $returns = $query->latest('id')->paginate($perPage)->withQueryString();

        $metricsQuery = clone $query;
        $totalQuantity = (float) $metricsQuery->sum('quantity');
        $totalAmount = (float) $metricsQuery->sum('total_amount');

        $suppliers = Contact::whereIn('type', ['supplier', 'both'])->where('is_active', true)->select('id', 'name')->get();

        return Inertia::render('Purchases/Reports/ProductsReturnsReport', [
            'returns'   => $returns,
            'suppliers' => $suppliers,
            'metrics'   => [
                'total_quantity' => $totalQuantity,
                'total_amount'   => $totalAmount,
            ],
            'filters'   => $request->only(['search', 'contact_id', 'date_from', 'date_to', 'per_page']),
        ]);
    }

    /**
     * تقرير المشتريات (Purchases Summary / Payments Report)
     * في Ultra Soft ERP: شاشة 10 هي تقرير المدفوعات وسندات الصرف
     */
    public function summary(Request $request): Response
    {
        return $this->payments($request);
    }

    /**
     * تقرير سجل مدفوعات المشتريات (Purchase Payments Report - الشاشة 10 في المرجع)
     */
    public function payments(Request $request): Response
    {
        abort_unless($request->user()?->can('purchases.report.view'), 403, 'غير مصرح لك بعرض تقرير مدفوعات المشتريات.');

        $user = $request->user();
        $query = PurchasePayment::query()
            ->with([
                'purchaseOrder:id,order_number,date,contact_id,branch_id',
                'purchaseOrder.contact:id,name,phone',
                'purchaseOrder.branch:id,name',
                'paymentMethod:id,name',
                'treasury:id,name',
                'bankAccount:id,bank_name,account_number',
                'creator:id,name',
            ]);

        // Branch isolation via purchaseOrder
        if ($user && !$user->can('branches.view_all') && $user->branch_id) {
            $query->whereHas('purchaseOrder', fn ($q) => $q->where('branch_id', $user->branch_id));
        }

        if ($request->filled('branch_id')) {
            $query->whereHas('purchaseOrder', fn ($q) => $q->where('branch_id', $request->branch_id));
        }

        if ($request->filled('contact_id')) {
            $query->whereHas('purchaseOrder', fn ($q) => $q->where('contact_id', $request->contact_id));
        }

        if ($request->filled('payment_method_id')) {
            $query->where('payment_method_id', $request->payment_method_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                  ->orWhereHas('purchaseOrder', fn ($sq) => $sq->where('order_number', 'like', "%{$search}%"))
                  ->orWhereHas('purchaseOrder.contact', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $metricsQuery = clone $query;
        $totalPaid = (float) $metricsQuery->sum('amount');
        $paymentsCount = $metricsQuery->count();

        $payments = $query->latest('date')->latest('id')->paginate(20)->withQueryString();

        $suppliers = Contact::whereIn('type', ['supplier', 'both'])
            ->where('is_active', true)
            ->select('id', 'name')
            ->get();

        $paymentMethods = \App\Models\PaymentMethod::where('is_active', true)->select('id', 'name')->get();

        return Inertia::render('Purchases/Reports/PaymentsReport', [
            'payments'       => $payments,
            'suppliers'      => $suppliers,
            'paymentMethods' => $paymentMethods,
            'metrics'        => [
                'total_paid'     => $totalPaid,
                'payments_count' => $paymentsCount,
            ],
            'filters'        => $request->only(['search', 'contact_id', 'branch_id', 'payment_method_id', 'date_from', 'date_to']),
        ]);
    }
}
