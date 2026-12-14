<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\PaymentMethod;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\SaleOrder;
use App\Models\SaleOrderLine;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\SaleReturnLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SalesReportController extends Controller
{
    /**
     * تقرير المشتريات والمبيعات (المقارنة)
     */
    public function purchasesAndSales(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('sales.all.view'), 403, 'غير مصرح لك بعرض هذا التقرير.');

        $branchId = $request->input('branch_id');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        // إذا كان المستخدم مقيد بفرع
        if ($user && !$user->can('branches.view_all')) {
            $branchId = $user->branch_id ?: -1;
        }

        // 1. المبيعات (Sales)
        $salesQuery = SaleOrder::query()->whereNotIn('status', ['draft', 'cancelled']);
        if ($branchId) $salesQuery->where('branch_id', $branchId);
        if ($dateFrom) $salesQuery->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $salesQuery->whereDate('date', '<=', $dateTo);

        $totalSales = (float) $salesQuery->sum('total_amount');
        $totalSalesTax = (float) $salesQuery->sum('tax_amount');
        $totalSalesPaid = (float) $salesQuery->sum('paid_amount');
        $totalSalesDue = max(0, $totalSales - $totalSalesPaid);

        // 2. مرتجع المبيعات (Sale Returns)
        $saleReturnsQuery = SaleReturn::query();
        if ($branchId) $saleReturnsQuery->where('branch_id', $branchId);
        if ($dateFrom) $saleReturnsQuery->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $saleReturnsQuery->whereDate('date', '<=', $dateTo);

        $totalSaleReturns = (float) $saleReturnsQuery->sum('total_amount');
        $totalSaleReturnsTax = (float) $saleReturnsQuery->sum('tax_amount');

        // 3. المشتريات (Purchases)
        $purchasesQuery = PurchaseOrder::query()->whereNotIn('status', ['draft', 'cancelled']);
        if ($branchId) $purchasesQuery->where('branch_id', $branchId);
        if ($dateFrom) $purchasesQuery->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $purchasesQuery->whereDate('date', '<=', $dateTo);

        $totalPurchases = (float) $purchasesQuery->sum('total_amount');
        $totalPurchasesTax = (float) $purchasesQuery->sum('tax_amount');
        $totalPurchasesPaid = (float) $purchasesQuery->sum('paid_amount');
        $totalPurchasesDue = max(0, $totalPurchases - $totalPurchasesPaid);

        // 4. مرتجع المشتريات (Purchase Returns)
        $purchaseReturnsQuery = PurchaseReturn::query();
        if ($branchId) $purchaseReturnsQuery->where('branch_id', $branchId);
        if ($dateFrom) $purchaseReturnsQuery->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $purchaseReturnsQuery->whereDate('date', '<=', $dateTo);

        $totalPurchaseReturns = (float) $purchaseReturnsQuery->sum('total_amount');
        $totalPurchaseReturnsTax = (float) $purchaseReturnsQuery->sum('tax_amount');

        // 5. الصافي والحصيلة
        $netSales = $totalSales - $totalSaleReturns;
        $netPurchases = $totalPurchases - $totalPurchaseReturns;
        $difference = $netSales - $netPurchases;

        $branches = Branch::where('is_active', true)->select('id', 'name')->get();

        return Inertia::render('Sales/Reports/PurchasesAndSales', [
            'metrics' => [
                'total_sales' => $totalSales,
                'total_sales_tax' => $totalSalesTax,
                'total_sales_paid' => $totalSalesPaid,
                'total_sales_due' => $totalSalesDue,
                'total_sale_returns' => $totalSaleReturns,
                'total_sale_returns_tax' => $totalSaleReturnsTax,
                'net_sales' => $netSales,

                'total_purchases' => $totalPurchases,
                'total_purchases_tax' => $totalPurchasesTax,
                'total_purchases_paid' => $totalPurchasesPaid,
                'total_purchases_due' => $totalPurchasesDue,
                'total_purchase_returns' => $totalPurchaseReturns,
                'total_purchase_returns_tax' => $totalPurchaseReturnsTax,
                'net_purchases' => $netPurchases,

                'difference' => $difference,
            ],
            'branches' => $branches,
            'filters' => [
                'branch_id' => $branchId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    /**
     * تقرير سجل مدفوعات المبيعات
     */
    public function salesPaymentReport(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('sales.all.view'), 403, 'غير مصرح لك بعرض سجل المدفوعات.');

        $query = SalePayment::query()
            ->with([
                'saleOrder:id,order_number,date,contact_id,branch_id',
                'saleOrder.contact:id,name,phone,contact_group_id',
                'saleOrder.contact.group:id,name',
                'saleOrder.branch:id,name',
                'paymentMethod:id,name',
            ]);

        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $query->whereHas('saleOrder', fn($q) => $q->where('branch_id', $user->branch_id));
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($request->filled('branch_id')) {
            $query->whereHas('saleOrder', fn($q) => $q->where('branch_id', $request->branch_id));
        }

        if ($request->filled('contact_id')) {
            $query->whereHas('saleOrder', fn($q) => $q->where('contact_id', $request->contact_id));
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
                  ->orWhereHas('saleOrder', function ($sq) use ($search) {
                      $sq->where('order_number', 'like', "%{$search}%")
                         ->orWhereHas('contact', fn($cq) => $cq->where('name', 'like', "%{$search}%"));
                  });
            });
        }

        $totalAmount = (float) (clone $query)->sum('amount');

        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 25;
        }

        $payments = $query->latest('id')->paginate($perPage)->withQueryString();

        $customers = Contact::whereIn('type', ['customer', 'both'])->where('is_active', true)->select('id', 'name')->get();
        $branches = Branch::where('is_active', true)->select('id', 'name')->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->select('id', 'name')->get();

        return Inertia::render('Sales/Reports/SalesPaymentReport', [
            'payments' => $payments,
            'summary' => [
                'total_amount' => $totalAmount,
                'count' => $payments->total(),
            ],
            'customers' => $customers,
            'branches' => $branches,
            'paymentMethods' => $paymentMethods,
            'filters' => $request->only(['search', 'contact_id', 'branch_id', 'payment_method_id', 'date_from', 'date_to', 'per_page']),
        ]);
    }

    /**
     * تقرير مبيعات المنتجات التفصيلي
     */
    public function productsSales(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('sales.all.view'), 403, 'غير مصرح لك بعرض تقرير مبيعات المنتجات.');

        $canViewCost = (bool) $user?->can('reports.view_cost');
        $activeTab = $request->input('tab', 'detailed');

        // حظر خادمي صارم للتبويب الذي يعرض التكلفة أو الربح لمن لا يملك الصلاحية
        if ($activeTab === 'detailed_purchase' && !$canViewCost) {
            abort(403, 'غير مصرح لك بعرض تكلفة الشراء وهوامش الربح.');
        }

        $query = SaleOrderLine::query()
            ->with([
                'product:id,name,sku,barcode,category_id,brand_id',
                'product.category:id,name',
                'product.brand:id,name',
                'unit:id,name',
                'saleOrder:id,order_number,date,contact_id,branch_id',
                'saleOrder.contact:id,name,phone',
                'saleOrder.branch:id,name',
                'saleOrder.payments.paymentMethod:id,name',
            ])
            ->whereHas('saleOrder', function ($q) use ($request, $user) {
                $q->whereNotIn('status', ['draft', 'cancelled']);
                if ($user && !$user->can('branches.view_all')) {
                    if ($user->branch_id) {
                        $q->where('branch_id', $user->branch_id);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                } elseif ($request->filled('branch_id')) {
                    $q->where('branch_id', $request->branch_id);
                }
                if ($request->filled('contact_id')) {
                    $q->where('contact_id', $request->contact_id);
                }
                if ($request->filled('date_from')) {
                    $q->whereDate('date', '>=', $request->date_from);
                }
                if ($request->filled('date_to')) {
                    $q->whereDate('date', '<=', $request->date_to);
                }
            });

        if ($request->filled('category_id')) {
            $query->whereHas('product', fn($q) => $q->where('category_id', $request->category_id));
        }

        if ($request->filled('brand_id')) {
            $query->whereHas('product', fn($q) => $q->where('brand_id', $request->brand_id));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('product', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                       ->orWhere('sku', 'like', "%{$search}%")
                       ->orWhere('barcode', 'like', "%{$search}%");
                })->orWhereHas('saleOrder', function ($sq) use ($search) {
                    $sq->where('order_number', 'like', "%{$search}%");
                });
            });
        }

        $metricsQuery = clone $query;
        $totalQuantity = (float) $metricsQuery->sum('quantity');
        $totalAmount = (float) $metricsQuery->sum('total_amount');
        $totalTax = (float) $metricsQuery->sum('tax_amount');

        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 25;
        }

        $linesQuery = (clone $query)->orderByDesc('sale_order_lines.id');
        $lines = $linesQuery->paginate($perPage)->withQueryString();

        // تجريد بيانات التكلفة والربح خادمياً إن كان المستخدم لا يملك الصلاحية
        $lines->getCollection()->transform(function ($line) use ($canViewCost) {
            if (!$canViewCost) {
                $line->cost_price = null;
                $line->total_cost = null;
                $line->profit = null;
                $line->margin = null;
            } else {
                $cost = (float) ($line->cost_price ?? 0);
                $qty = (float) $line->quantity;
                $line->cost_price = $cost;
                $line->total_cost = round($cost * $qty, 4);
                $line->profit = round((float) $line->total_amount - $line->total_cost, 4);
                $line->margin = $line->total_amount > 0 ? round(($line->profit / $line->total_amount) * 100, 2) : 0;
            }
            return $line;
        });

        // 3. التجميعات الخاصة بالتبويبات الخمسة المرجعية
        $groupedByDate = (clone $query)
            ->reorder()
            ->join('sale_orders', 'sale_order_lines.sale_order_id', '=', 'sale_orders.id')
            ->selectRaw('sale_orders.date as sale_date, COUNT(DISTINCT sale_orders.id) as invoices_count, SUM(sale_order_lines.quantity) as total_quantity, SUM(sale_order_lines.total_amount) as total_amount, SUM(sale_order_lines.tax_amount) as total_tax')
            ->groupBy('sale_orders.date')
            ->orderByDesc('sale_orders.date')
            ->take(50)
            ->get();

        $groupedByCategory = (clone $query)
            ->reorder()
            ->join('products', 'sale_order_lines.product_id', '=', 'products.id')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->selectRaw('COALESCE(product_categories.name, "بدون تصنيف") as category_name, COUNT(DISTINCT products.id) as products_count, SUM(sale_order_lines.quantity) as total_quantity, SUM(sale_order_lines.total_amount) as total_amount')
            ->groupBy('product_categories.name')
            ->orderByDesc('total_amount')
            ->get();

        $groupedByBrand = (clone $query)
            ->reorder()
            ->join('products', 'sale_order_lines.product_id', '=', 'products.id')
            ->leftJoin('brands', 'products.brand_id', '=', 'brands.id')
            ->selectRaw('COALESCE(brands.name, "بدون علامة تجارية") as brand_name, COUNT(DISTINCT products.id) as products_count, SUM(sale_order_lines.quantity) as total_quantity, SUM(sale_order_lines.total_amount) as total_amount')
            ->groupBy('brands.name')
            ->orderByDesc('total_amount')
            ->get();

        $categories = DB::table('product_categories')->where('is_active', true)->select('id', 'name')->get();
        $brands = DB::table('brands')->select('id', 'name')->get();
        $customers = Contact::whereIn('type', ['customer', 'both'])->where('is_active', true)->select('id', 'name')->get();
        $branches = Branch::where('is_active', true)->select('id', 'name')->get();

        return Inertia::render('Sales/Reports/ProductsSales', [
            'lines' => $lines,
            'summary' => [
                'total_quantity' => $totalQuantity,
                'total_amount' => $totalAmount,
                'total_tax' => $totalTax,
                'count' => $lines->total(),
            ],
            'can_view_cost' => $canViewCost,
            'active_tab' => $activeTab,
            'groupedByDate' => $groupedByDate,
            'groupedByCategory' => $groupedByCategory,
            'groupedByBrand' => $groupedByBrand,
            'categories' => $categories,
            'brands' => $brands,
            'customers' => $customers,
            'branches' => $branches,
            'filters' => $request->only(['search', 'category_id', 'brand_id', 'contact_id', 'branch_id', 'date_from', 'date_to', 'per_page', 'tab']),
        ]);
    }

    /**
     * تقرير مرتجع المنتجات التفصيلي
     */
    public function productsReturns(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('sales.all.view'), 403, 'غير مصرح لك بعرض تقرير مرتجع المنتجات.');

        $query = SaleReturnLine::query()
            ->with([
                'product:id,name,sku,barcode,category_id',
                'product.category:id,name',
                'unit:id,name',
                'saleReturn:id,return_number,date,contact_id,branch_id,original_sale_id,refund_method',
                'saleReturn.contact:id,name,phone',
                'saleReturn.branch:id,name',
                'saleReturn.originalSale:id,order_number',
            ])
            ->whereHas('saleReturn', function ($q) use ($request, $user) {
                if ($user && !$user->can('branches.view_all')) {
                    if ($user->branch_id) {
                        $q->where('branch_id', $user->branch_id);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                } elseif ($request->filled('branch_id')) {
                    $q->where('branch_id', $request->branch_id);
                }
                if ($request->filled('contact_id')) {
                    $q->where('contact_id', $request->contact_id);
                }
                if ($request->filled('date_from')) {
                    $q->whereDate('date', '>=', $request->date_from);
                }
                if ($request->filled('date_to')) {
                    $q->whereDate('date', '<=', $request->date_to);
                }
            });

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('product', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                       ->orWhere('sku', 'like', "%{$search}%");
                })->orWhereHas('saleReturn', function ($sq) use ($search) {
                    $sq->where('return_number', 'like', "%{$search}%");
                });
            });
        }

        $metricsQuery = clone $query;
        $totalQuantity = (float) $metricsQuery->sum('quantity');
        $totalAmount = (float) $metricsQuery->sum('total_amount');
        $totalTax = (float) $metricsQuery->sum('tax_amount');

        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 25;
        }

        $lines = $query->latest('id')->paginate($perPage)->withQueryString();

        $customers = Contact::whereIn('type', ['customer', 'both'])->where('is_active', true)->select('id', 'name')->get();
        $branches = Branch::where('is_active', true)->select('id', 'name')->get();

        return Inertia::render('Sales/Reports/ProductsReturns', [
            'lines' => $lines,
            'summary' => [
                'total_quantity' => $totalQuantity,
                'total_amount' => $totalAmount,
                'total_tax' => $totalTax,
                'count' => $lines->total(),
            ],
            'customers' => $customers,
            'branches' => $branches,
            'filters' => $request->only(['search', 'contact_id', 'branch_id', 'date_from', 'date_to', 'per_page']),
        ]);
    }

    /**
     * شاشة الفواتير الإلكترونية ZATCA
     */
    public function zatcaIndex(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('sales.all.view'), 403, 'غير مصرح لك بعرض فواتير ZATCA الإلكترونية.');

        $query = SaleOrder::query()
            ->with([
                'contact:id,name,tax_number,phone',
                'branch:id,name',
                'lines:id,sale_order_id,product_id,quantity,unit_price,discount_amount,tax_amount,total_amount',
                'lines.product:id,name,sku,barcode',
                'payments.paymentMethod:id,name,type',
            ])
            ->whereNotIn('status', ['draft', 'cancelled']);

        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('zatca_status')) {
            $query->where('zatca_status', $request->zatca_status);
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
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('zatca_uuid', 'like', "%{$search}%")
                  ->orWhereHas('contact', fn($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 25;
        }

        $invoices = $query->latest('id')->paginate($perPage)->withQueryString();

        // إحصائيات سريعة ومحايدة (دون إيحاء بالربط الخارجي)
        $baseStatsQuery = SaleOrder::whereNotIn('status', ['draft', 'cancelled']);
        if ($user && !$user->can('branches.view_all') && $user->branch_id) {
            $baseStatsQuery->where('branch_id', $user->branch_id);
        }
        $stats = [
            'total' => (clone $baseStatsQuery)->count(),
            'standard' => (clone $baseStatsQuery)->whereHas('contact', fn($q) => $q->whereNotNull('tax_number')->where('tax_number', '!=', ''))->count(),
            'simplified' => (clone $baseStatsQuery)->where(fn($q) => $q->whereDoesntHave('contact')->orWhereHas('contact', fn($sq) => $sq->whereNull('tax_number')->orWhere('tax_number', '')))->count(),
            'total_vat' => (float) (clone $baseStatsQuery)->sum('tax_amount'),
            'reported' => (clone $baseStatsQuery)->whereIn('zatca_status', ['reported', 'submitted'])->count(),
        ];

        $branches = Branch::where('is_active', true)->select('id', 'name')->get();

        return Inertia::render('Sales/Zatca/Index', [
            'invoices' => $invoices,
            'stats' => $stats,
            'branches' => $branches,
            'filters' => $request->only(['search', 'zatca_status', 'branch_id', 'date_from', 'date_to', 'per_page']),
        ]);
    }
}
