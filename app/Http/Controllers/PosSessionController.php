<?php

namespace App\Http\Controllers;

use App\Exceptions\OpenPosSessionExistsException;
use App\Models\Branch;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\PosSession;
use App\Models\SaleOrder;
use App\Models\Treasury;
use App\Models\Warehouse;
use App\Services\DocumentSequenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PosSessionController extends Controller
{
    public function __construct(
        protected DocumentSequenceService $sequenceService
    ) {}

    /**
     * Screen 4: قائمة نقطة البيع (POS Invoices List) — فواتير مبيعات الكاشير بالأعمدة المرجعية الـ 18
     */
    public function posInvoices(Request $request)
    {
        abort_unless(
            $request->user()?->can('sales.pos_list.view')
            || $request->user()?->can('sales.all.view')
            || $request->user()?->can('sales.view'),
            403,
            'غير مصرح لك بعرض قائمة نقطة البيع.'
        );

        if ($request->query('tab') === 'sessions') {
            return $this->sessionsList($request);
        }

        $user = $request->user();

        $query = SaleOrder::whereNotNull('pos_session_id')
            ->with([
                'contact:id,name,phone',
                'branch:id,name',
                'warehouse:id,name',
                'user:id,name',
                'payments.paymentMethod:id,name',
                'shipments:id,sale_order_id,status,tracking_number',
                'returns:id,original_sale_id,total_amount',
            ])
            ->withCount('lines');

        // عزل الفروع
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        // الفلاتر
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }
        if ($request->filled('contact_id')) {
            $query->where('contact_id', $request->contact_id);
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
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
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('contact', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
            });
        }

        // تصدير CSV / Excel
        if ($request->query('export') === 'csv' || $request->query('export') === 'excel') {
            $exportQuery = (clone $query)->orderByDesc('id');
            $csvHeaders = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="pos_invoices_' . date('Y-m-d') . '.csv"',
            ];
            $sanitizeCsvRow = function (array $row) {
                return array_map(function ($val) {
                    if (is_string($val) && strlen($val) > 0 && in_array($val[0], ['=', '+', '-', '@'])) {
                        return "'" . $val;
                    }
                    return $val;
                }, $row);
            };

            $callback = function () use ($exportQuery, $sanitizeCsvRow) {
                $file = fopen('php://output', 'w');
                fputs($file, "\xEF\xBB\xBF");
                fputcsv($file, [
                    'التاريخ', 'الفاتورة رقم', 'اسم العميل', 'رقم الاتصال', 'الفرع',
                    'حالة الدفع', 'طريقة الدفع', 'الإجمالي', 'المدفوع', 'بيع مستحق',
                    'مرتجعات البيع المستحقة', 'حالة الشحن', 'مجموع العناصر', 'أضيفت بواسطة',
                    'ملاحظة البيع', 'ملاحظة الموظفين', 'تفاصيل الشحن',
                ]);
                $exportQuery->lazyByIdDesc(200, 'id')->each(function ($s) use ($file, $sanitizeCsvRow) {
                    $returnTotal = (float) $s->returns->sum('total_amount');
                    $dueAmount = max(0, (float) $s->total_amount - (float) $s->paid_amount);
                    fputcsv($file, $sanitizeCsvRow([
                        $s->date,
                        $s->order_number,
                        $s->contact?->name ?? 'عميل نقدي عام',
                        $s->contact?->phone ?? '-',
                        $s->branch?->name ?? '-',
                        $s->payment_status,
                        $s->payments->map(fn ($p) => $p->paymentMethod?->name)->filter()->join(', '),
                        $s->total_amount,
                        $s->paid_amount,
                        $dueAmount,
                        $returnTotal,
                        $s->shipments->first()?->status ?? '-',
                        $s->lines_count ?? 0,
                        $s->user?->name ?? '-',
                        $s->notes ?? '-',
                        $s->staff_notes ?? '-',
                        $s->shipping_address ?? '-',
                    ]));
                });
                fclose($file);
            };
            return response()->stream($callback, 200, $csvHeaders);
        }

        // الإجماليات لصف الجدول السفلي (المجموع المرجعي)
        $baseTotalQuery = clone $query;
        $allIds = (clone $baseTotalQuery)->pluck('id');
        $totalSales = (float) (clone $baseTotalQuery)->sum('total_amount');
        $totalPaid = (float) (clone $baseTotalQuery)->sum('paid_amount');
        $returnsDue = (float) \App\Models\SaleReturn::whereIn('original_sale_id', $allIds)->sum('total_amount');

        $totals = [
            'total_amount' => $totalSales,
            'paid_amount'  => $totalPaid,
            'due_amount'   => max(0, $totalSales - $totalPaid),
            'returns_due'  => $returnsDue,
        ];

        $sales = $query->orderByDesc('id')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        $branchesQuery = Branch::select('id', 'name');
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $branchesQuery->where('id', $user->branch_id);
            } else {
                $branchesQuery->whereRaw('1 = 0');
            }
        }

        return Inertia::render('Pos/InvoicesList', [
            'sales'      => $sales,
            'filters'    => $request->only(['search', 'branch_id', 'warehouse_id', 'contact_id', 'payment_status', 'date_from', 'date_to', 'per_page']),
            'totals'     => $totals,
            'branches'   => $branchesQuery->get(),
            'warehouses' => Warehouse::select('id', 'name', 'branch_id')->get(),
            'customers'  => Contact::whereIn('type', ['customer', 'both'])->select('id', 'name', 'phone')->get(),
        ]);
    }

    /**
     * قائمة جلسات نقطة البيع (شاشة منفصلة).
     */
    public function sessionsList(Request $request): Response
    {
        abort_unless($request->user()?->can('sales.all.view') || $request->user()?->can('pos_sessions.view'), 403, 'غير مصرح لك بعرض جلسات نقطة البيع.');

        $user = $request->user();

        $query = PosSession::with(['branch:id,name', 'warehouse:id,name', 'treasury:id,name', 'user:id,name'])
            ->orderByDesc('id');

        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $sessions = $query->paginate($request->integer('per_page', 15))->withQueryString();

        $openSession = PosSession::where('user_id', $user?->id)
            ->where('status', 'open')
            ->with(['branch:id,name', 'warehouse:id,name', 'treasury:id,name'])
            ->first();

        $branchesQuery = Branch::select('id', 'name');
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $branchesQuery->where('id', $user->branch_id);
            } else {
                $branchesQuery->whereRaw('1 = 0');
            }
        }

        return Inertia::render('Pos/SessionsList', [
            'sessions'    => $sessions,
            'openSession' => $openSession,
            'filters'     => $request->only(['status', 'branch_id', 'per_page']),
            'branches'    => $branchesQuery->get(),
        ]);
    }

    /**
     * قائمة جلسات نقطة البيع (توافق مع المسار القديم).
     */
    public function index(Request $request): Response
    {
        return $this->posInvoices($request);
    }

    /**
     * شاشة فتح جلسة جديدة (أو عرض الجلسة المفتوحة للبدء بالبيع).
     */
    public function posScreen(Request $request): Response
    {
        abort_unless($request->user()?->can('sales.create.view'), 403, 'غير مصرح لك بالوصول لنقطة البيع.');

        $user = $request->user();

        // Check if user has an open session
        $openSession = PosSession::where('user_id', $user?->id)
            ->where('status', 'open')
            ->with(['branch:id,name', 'warehouse:id,name', 'treasury:id,name'])
            ->first();

        $branchesQuery = Branch::select('id', 'name');
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $branchesQuery->where('id', $user->branch_id);
            } else {
                $branchesQuery->whereRaw('1 = 0');
            }
        }

        $customers = [];
        $products = [];
        $paymentMethods = [];
        $categories = [];
        $discounts = [];
        $taxes = [];

        if ($openSession) {
            $customers = \App\Models\Contact::whereIn('type', ['customer', 'both'])
                ->where('is_active', true)
                ->select('id', 'name', 'phone', 'credit_limit')
                ->orderBy('name')
                ->get();

            $paymentMethods = \App\Models\PaymentMethod::where('is_active', true)
                ->whereNotIn('type', ['credit', 'check'])
                ->select('id', 'name', 'type')
                ->get();

            $categories = \App\Models\ProductCategory::select('id', 'name')
                ->orderBy('name')
                ->get();

            $discounts = \App\Models\Discount::where('is_active', true)
                ->where(function ($q) use ($openSession) {
                    $q->whereNull('branch_id')
                      ->orWhere('branch_id', $openSession->branch_id);
                })
                ->where(function ($q) {
                    $now = now()->toDateString();
                    $q->whereNull('start_date')->orWhereDate('start_date', '<=', $now);
                })
                ->where(function ($q) {
                    $now = now()->toDateString();
                    $q->whereNull('end_date')->orWhereDate('end_date', '>=', $now);
                })
                ->orderByDesc('priority')
                ->select('id', 'name', 'type', 'value', 'priority', 'branch_id', 'brand_id', 'category_id', 'selling_price_group_id', 'min_amount')
                ->get();

            $taxes = \App\Models\Tax::where('is_active', true)
                ->select('id', 'name', 'rate')
                ->get();

            $rawProducts = \App\Models\Product::where('is_active', true)
                ->select('id', 'name', 'sku', 'barcode', 'type', 'selling_price', 'min_selling_price', 'tax_id', 'category_id', 'unit_id', 'tracking_type')
                ->with([
                    'unit:id,name,symbol',
                    'category:id,name',
                    'tax:id,name,rate',
                    'variations' => fn ($q) => $q->where('is_active', true)
                        ->select('id', 'product_id', 'name', 'sku', 'barcode', 'selling_price'),
                ])
                ->get();

            $productIds = $rawProducts->pluck('id');

            $stockByProduct = \App\Models\StockBalance::whereIn('product_id', $productIds)
                ->where('warehouse_id', $openSession->warehouse_id)
                ->selectRaw('product_id, SUM(quantity) as total_qty')
                ->groupBy('product_id')
                ->pluck('total_qty', 'product_id');

            $stockByVariation = \App\Models\StockBalance::whereIn('product_id', $productIds)
                ->where('warehouse_id', $openSession->warehouse_id)
                ->whereNotNull('variation_id')
                ->selectRaw('variation_id, SUM(quantity) as total_qty')
                ->groupBy('variation_id')
                ->pluck('total_qty', 'variation_id');

            $serialProductIds = $rawProducts
                ->where('tracking_type', 'serial')
                ->pluck('id');

            $serialsByProduct = $serialProductIds->isNotEmpty()
                ? \App\Models\ProductSerial::whereIn('product_id', $serialProductIds)
                    ->where('warehouse_id', $openSession->warehouse_id)
                    ->where('status', 'in_stock')
                    ->select('id', 'product_id', 'serial_number', 'imei1', 'imei2')
                    ->get()
                    ->groupBy('product_id')
                : collect();

            $products = $rawProducts->map(function ($product) use ($stockByProduct, $stockByVariation, $serialsByProduct) {
                $product->stock_balance = (float) ($stockByProduct[$product->id] ?? 0);
                if ($product->type === 'variable') {
                    $product->variations->each(function ($variation) use ($stockByVariation) {
                        $variation->stock_balance = (float) ($stockByVariation[$variation->id] ?? 0);
                    });
                }
                $product->available_serials = $product->tracking_type === 'serial'
                    ? ($serialsByProduct->get($product->id) ?? collect())->values()
                    : [];

                return $product;
            });

            $cashSummary = $this->calculateSessionCashSummary($openSession);
            $salesIds = $cashSummary['sales_ids'];

            // Products sold in session (Screen 1 details)
            $productsSold = \App\Models\SaleOrderLine::whereIn('sale_order_id', $salesIds)
                ->join('products', 'sale_order_lines.product_id', '=', 'products.id')
                ->groupBy('products.id', 'products.name', 'products.sku')
                ->selectRaw('products.id, products.name, products.sku, CAST(SUM(sale_order_lines.quantity) AS DECIMAL(12,2)) as total_quantity, CAST(SUM(sale_order_lines.total_amount) AS DECIMAL(12,2)) as total_amount')
                ->get()
                ->map(fn ($it) => [
                    'id'             => $it->id,
                    'name'           => $it->name,
                    'sku'            => $it->sku,
                    'total_quantity' => (float) $it->total_quantity,
                    'total_amount'   => (float) $it->total_amount,
                ]);

            // Brands sold in session (Screen 1 details)
            $brandsSold = \App\Models\SaleOrderLine::whereIn('sale_order_id', $salesIds)
                ->join('products', 'sale_order_lines.product_id', '=', 'products.id')
                ->leftJoin('brands', 'products.brand_id', '=', 'brands.id')
                ->groupBy('brands.id', 'brands.name')
                ->selectRaw('COALESCE(brands.name, "بدون علامة تجارية") as brand_name, CAST(SUM(sale_order_lines.quantity) AS DECIMAL(12,2)) as total_quantity, CAST(SUM(sale_order_lines.total_amount) AS DECIMAL(12,2)) as total_amount')
                ->get()
                ->map(fn ($it) => [
                    'brand_name'     => $it->brand_name,
                    'total_quantity' => (float) $it->total_quantity,
                    'total_amount'   => (float) $it->total_amount,
                ]);

            $shiftSummary = [
                'session_number'        => $openSession->session_number,
                'opened_at'             => $openSession->opened_at,
                'opening_balance'       => $cashSummary['opening_balance'],
                'invoices_count'        => $cashSummary['invoices_count'],
                'total_sales'           => $cashSummary['total_sales'],
                'total_paid'            => $cashSummary['total_paid'],
                'total_returns'         => $cashSummary['total_returns'],
                'cash_returns'          => $cashSummary['cash_returns'],
                'net_sales'             => $cashSummary['net_sales'],
                'net_cash'              => $cashSummary['net_cash'],
                'expected_cash'         => $cashSummary['expected_cash'],
                'payment_breakdown'     => $cashSummary['payment_breakdown'],
                'products_sold'         => $productsSold,
                'brands_sold'           => $brandsSold,
            ];
        }

        return Inertia::render('Pos/Screen', [
            'openSession'        => $openSession,
            'shiftSummary'       => $shiftSummary ?? null,
            'branches'           => $branchesQuery->get(),
            'warehouses'         => Warehouse::select('id', 'name', 'branch_id')->get(),
            'treasuries'         => Treasury::where('is_active', true)->select('id', 'name', 'branch_id')->get(),
            'fiscalYears'        => FiscalYear::where('status', 'open')->select('id', 'name')->get(),
            'customers'          => $customers,
            'products'           => $products,
            'paymentMethods'     => $paymentMethods,
            'categories'         => $categories,
            'discounts'          => $discounts,
            'taxes'              => $taxes,
            'representatives'    => \App\Models\Representative::select('id', 'name')->get(),
            'shippingCompanies'  => \App\Models\ShippingCompany::where('is_active', true)->select('id', 'name')->get(),
            'sellingPriceGroups' => \App\Models\SellingPriceGroup::where('is_active', true)->select('id', 'name')->get(),
            'canCreateContact'   => $user?->can('contacts.create') ?? false,
            'userCanDiscount'    => $user?->can('pos.discount') ?? false,
            'userPerms'          => [
                'pos_discount'    => $user?->can('pos.discount') ?? false,
                'pos_hold'        => $user?->can('pos.hold') ?? false,
                'pos_draft'       => $user?->can('pos.draft') ?? false,
                'pos_quotation'   => $user?->can('pos.quotation') ?? false,
                'pos_credit_sale' => $user?->can('pos.credit_sale') ?? false,
                'pos_card'        => $user?->can('pos.card') ?? false,
            ],
            'userCanOverrideMin' => $user?->can('sales.override_min_price') || $user?->can('pos.override_price') || $user?->can('pos.override_min_price'),
            'heldDraftsCount'    => $openSession ? \App\Models\SaleDraft::where('branch_id', $openSession->branch_id)->where('is_held', true)->count() : 0,
            'business'           => \App\Models\Business::select('name', 'name_en', 'tax_number')->first(),
        ]);
    }

    /**
     * فتح جلسة نقطة بيع جديدة.
     */
    public function open(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('sales.create.view'), 403, 'غير مصرح لك بفتح جلسة نقطة بيع.');

        $validated = $request->validate([
            'branch_id'       => ['required', 'exists:branches,id'],
            'warehouse_id'    => ['required', 'exists:warehouses,id'],
            'treasury_id'     => ['required', 'exists:treasuries,id'],
            'fiscal_year_id'  => ['required', 'exists:fiscal_years,id'],
            'opening_balance' => ['required', 'numeric', 'min:0'],
            'notes'           => ['nullable', 'string', 'max:500'],
        ], [
            'branch_id.required'      => 'يجب تحديد الفرع.',
            'warehouse_id.required'   => 'يجب تحديد المستودع.',
            'treasury_id.required'    => 'يجب تحديد الخزينة.',
            'fiscal_year_id.required' => 'يجب تحديد السنة المالية.',
            'opening_balance.required'=> 'يجب إدخال الرصيد الافتتاحي.',
            'opening_balance.min'     => 'الرصيد الافتتاحي يجب أن يكون صفراً أو أكثر.',
        ]);

        $user = $request->user();

        if ($user && ! $user->can('branches.view_all') && (! $user->branch_id || (int) $validated['branch_id'] !== (int) $user->branch_id)) {
            abort(403, 'غير مصرح لك بفتح جلسة نقطة بيع لفرع آخر.');
        }

        $treasury = Treasury::where('id', $validated['treasury_id'])
            ->where('branch_id', $validated['branch_id'])
            ->where('is_active', true)
            ->first();
        if (! $treasury) {
            return back()->withErrors(['treasury_id' => 'الخزينة المحددة غير نشطة أو لا تتبع الفرع المحدد.']);
        }

        // Check if fiscal year is open
        $fiscalYear = FiscalYear::findOrFail($validated['fiscal_year_id']);
        if ($fiscalYear->status !== 'open') {
            return back()->withErrors(['error' => 'لا يمكن فتح جلسة في سنة مالية مغلقة.']);
        }

        try {
            $sessionNumber = $this->sequenceService->getNextNumber(
                $validated['branch_id'],
                $validated['fiscal_year_id'],
                'pos_session',
                'POS'
            );

            $session = PosSession::create([
                'session_number'  => $sessionNumber,
                'branch_id'       => $validated['branch_id'],
                'warehouse_id'    => $validated['warehouse_id'],
                'treasury_id'     => $validated['treasury_id'],
                'user_id'         => $user->id,
                'fiscal_year_id'  => $validated['fiscal_year_id'],
                'opened_at'       => now(),
                'opening_balance' => $validated['opening_balance'],
                'expected_closing'=> $validated['opening_balance'],
                'status'          => 'open',
                'notes'           => $validated['notes'] ?? null,
            ]);

            return redirect()->route('sales.pos.screen')
                ->with('success', "تم فتح جلسة نقطة البيع برقم {$session->session_number}");
        } catch (OpenPosSessionExistsException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * إغلاق جلسة نقطة البيع.
     */
    public function close(Request $request, PosSession $posSession): RedirectResponse
    {
        abort_unless($request->user()?->can('sales.create.view'), 403, 'غير مصرح لك بإغلاق جلسة نقطة البيع.');

        $user = $request->user();

        // Only the session owner or admin can close
        if ($posSession->user_id !== $user->id && !$user->can('branches.view_all')) {
            abort(403, 'لا يمكنك إغلاق جلسة تخص مستخدماً آخر.');
        }

        if ($posSession->status === 'closed') {
            return back()->withErrors(['error' => 'الجلسة مغلقة بالفعل.']);
        }

        $validated = $request->validate([
            'actual_closing' => ['required', 'numeric', 'min:0'],
            'notes'          => ['nullable', 'string', 'max:500'],
        ], [
            'actual_closing.required' => 'يجب إدخال الرصيد الفعلي عند الإغلاق.',
            'actual_closing.min'      => 'الرصيد الفعلي يجب أن يكون صفراً أو أكثر.',
        ]);

        $cashSummary = $this->calculateSessionCashSummary($posSession);
        $posSession->expected_closing = $cashSummary['expected_cash'];
        $posSession->close($validated['actual_closing'], $validated['notes'] ?? null);

        return redirect()->route('sales.pos.sessions')
            ->with('success', "تم إغلاق جلسة نقطة البيع {$posSession->session_number} بنجاح.");
    }

    /**
     * عرض تفاصيل جلسة نقطة بيع.
     */
    public function show(Request $request, PosSession $posSession): Response
    {
        abort_unless($request->user()?->can('sales.all.view'), 403, 'غير مصرح لك بعرض تفاصيل الجلسة.');

        $posSession->load(['branch', 'warehouse', 'treasury', 'user']);

        // Load sales made in this session
        $sales = SaleOrder::where('pos_session_id', $posSession->id)
            ->with(['contact:id,name', 'user:id,name'])
            ->orderByDesc('id')
            ->get(['id', 'order_number', 'date', 'contact_id', 'total_amount', 'paid_amount', 'payment_status', 'user_id']);

        $cashSummary = $this->calculateSessionCashSummary($posSession);

        $sessionMetrics = [
            'total_sales'    => $cashSummary['total_sales'],
            'total_paid'     => $cashSummary['total_paid'],
            'invoices_count' => $cashSummary['invoices_count'],
            'expected_cash'  => $cashSummary['expected_cash'],
            'net_cash'       => $cashSummary['net_cash'],
            'cash_returns'   => $cashSummary['cash_returns'],
        ];

        $paymentBreakdown = $cashSummary['payment_breakdown'];

        return Inertia::render('Pos/SessionShow', [
            'session'          => $posSession,
            'sales'            => $sales,
            'sessionMetrics'   => $sessionMetrics,
            'paymentBreakdown' => $paymentBreakdown,
        ]);
    }

    /**
     * حساب ملخص النقدية المتوقع في الدرج وتوزيع المدفوعات للجلسة بشكل موحد.
     */
    private function calculateSessionCashSummary(PosSession $session): array
    {
        $sessionSales = SaleOrder::where('pos_session_id', $session->id)->get(['id', 'total_amount', 'paid_amount']);
        $salesIds = $sessionSales->pluck('id');

        $breakdown = \App\Models\SalePayment::whereIn('sale_order_id', $salesIds)
            ->join('payment_methods', 'sale_payments.payment_method_id', '=', 'payment_methods.id')
            ->groupBy('payment_methods.id', 'payment_methods.name', 'payment_methods.type')
            ->selectRaw('payment_methods.id, payment_methods.name, payment_methods.type, CAST(SUM(sale_payments.amount) AS DECIMAL(12,2)) as total')
            ->get()
            ->map(fn ($item) => [
                'id'    => $item->id,
                'name'  => $item->name,
                'type'  => $item->type,
                'total' => (float) $item->total,
            ]);

        $sessionReturns = \App\Models\SaleReturn::whereIn('original_sale_id', $salesIds)
            ->where('status', 'confirmed')
            ->get();
        $totalReturns = (float) $sessionReturns->sum('total_amount');
        $cashReturns  = (float) $sessionReturns->where('refund_method', 'cash')->sum('total_amount');

        $cashSales = (float) $breakdown->filter(fn ($item) => ($item['type'] ?? null) === 'cash')->sum('total');
        $netCash   = $cashSales - $cashReturns;
        $openingBalance = (float) ($session->opening_balance ?? 0);

        return [
            'sales_ids'         => $salesIds,
            'opening_balance'   => $openingBalance,
            'invoices_count'    => (int) $sessionSales->count(),
            'total_sales'       => (float) $sessionSales->sum('total_amount'),
            'total_paid'        => (float) $sessionSales->sum('paid_amount'),
            'total_returns'     => $totalReturns,
            'cash_returns'      => $cashReturns,
            'net_sales'         => (float) $sessionSales->sum('total_amount') - $totalReturns,
            'net_cash'          => $netCash,
            'expected_cash'     => $openingBalance + $netCash,
            'payment_breakdown' => $breakdown,
        ];
    }

    /**
     * تنفيذ عملية دفع نقطة البيع (POS Checkout).
     */
    public function checkout(Request $request, \App\Services\PosCheckoutService $checkoutService)
    {
        $user = $request->user();
        abort_unless($user?->can('sales.create.view'), 403, 'غير مصرح لك بإجراء عمليات البيع.');

        $data = $request->all();

        // التحقق من صلاحيات POS التفصيلية
        $hasHeaderDiscount = ((float) ($data['discount_value'] ?? 0) > 0) || !empty($data['discount_id']);
        $hasLineDiscount = collect($data['lines'] ?? [])->contains(fn ($l) => (float) ($l['discount_value'] ?? 0) > 0);
        if ($hasHeaderDiscount || $hasLineDiscount) {
            abort_unless($user->can('pos.discount'), 403, 'غير مصرح لك بتطبيق خصم من نقطة البيع.');
        }

        $paymentMethodIds = collect($data['payments'] ?? [])->pluck('payment_method_id')->filter()->all();
        if (!empty($paymentMethodIds)) {
            $pmTypes = \App\Models\PaymentMethod::whereIn('id', $paymentMethodIds)->pluck('type')->all();
            if (in_array('credit', $pmTypes, true)) {
                abort_unless($user->can('pos.credit_sale'), 403, 'غير مصرح لك بالبيع الآجل من نقطة البيع.');
            }
            if (in_array('network', $pmTypes, true) || in_array('card', $pmTypes, true)) {
                abort_unless($user->can('pos.card'), 403, 'غير مصرح لك بالدفع بالبطاقة من نقطة البيع.');
            }
        }

        try {
            $order = $checkoutService->checkout($data, $request->user());

            if ($request->wantsJson() || $request->ajax()) {
                $business = \App\Models\Business::select('name', 'tax_number')->first();
                $zatcaQr = null;
                if ($business && !empty($business->tax_number)) {
                    $zatcaQr = \App\Support\ZatcaTlv::encode(
                        $business->name ?? 'المنشأة',
                        $business->tax_number,
                        $order->created_at?->toIso8601String() ?? now()->toIso8601String(),
                        $order->total_amount,
                        $order->tax_amount
                    );
                }

                return response()->json([
                    'success'  => true,
                    'message'  => 'تم تسجيل فاتورة البيع بنجاح.',
                    'order'    => $order->load(['lines.product', 'lines.serials.productSerial', 'payments.paymentMethod', 'contact']),
                    'zatca_qr' => $zatcaQr,
                ]);
            }

            return redirect()->route('sales.pos.screen')
                ->with('success', "تم تسجيل الفاتورة بنجاح رقم {$order->order_number}")
                ->with('last_order_id', $order->id);
        } catch (\InvalidArgumentException $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        } catch (\App\Exceptions\InsufficientStockException $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        } catch (\Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    /**
     * تعليق سلة المشتريات كمسودة بيع مع علامة is_held = true
     */
    public function hold(Request $request, \App\Services\SaleService $saleService)
    {
        abort_unless($request->user()?->can('sales.create.view'), 403, 'غير مصرح لك بإجراء عمليات البيع.');
        abort_unless($request->user()?->can('pos.hold'), 403, 'غير مصرح لك بتعليق البيع.');

        $user = $request->user();
        $session = PosSession::where('user_id', $user->id)->where('status', 'open')->first();
        if (!$session) {
            return response()->json(['success' => false, 'message' => 'لا توجد جلسة نقطة بيع مفتوحة.'], 422);
        }

        $items = $request->input('cart_items', []);
        if (empty($items)) {
            return response()->json(['success' => false, 'message' => 'سلة المشتريات فارغة.'], 422);
        }

        $lines = collect($items)->map(function ($it) {
            return [
                'product_id'      => $it['product_id'],
                'quantity'        => $it['quantity'],
                'unit_price'      => $it['unit_price'],
                'discount_amount' => $it['discount_amount'] ?? 0,
                'tax_amount'      => $it['tax_amount'] ?? 0,
                'total_amount'    => $it['total_amount'] ?? ($it['quantity'] * $it['unit_price']),
                'notes'           => !empty($it['selected_serials']) ? json_encode($it['selected_serials']) : null,
            ];
        })->toArray();

        $draft = $saleService->createDraft([
            'branch_id'       => $session->branch_id,
            'warehouse_id'    => $session->warehouse_id,
            'contact_id'      => $request->input('contact_id') ?: null,
            'date'            => now()->toDateString(),
            'is_held'         => true,
            'discount_amount' => $request->input('discount_amount', 0),
            'tax_amount'      => $request->input('tax_amount', 0),
            'notes'           => $request->input('notes') ?? 'فاتورة معلقة من نقطة البيع',
            'lines'           => $lines,
        ]);

        return response()->json([
            'success' => true,
            'message' => "تم تعليق الفاتورة بنجاح برقم {$draft->draft_number}",
            'draft'   => $draft->load('lines.product'),
        ]);
    }

    /**
     * استرجاع الفواتير المعلقة الخاصة بفرع الجلسة الحالية
     */
    public function getHeldDrafts(Request $request)
    {
        abort_unless($request->user()?->can('sales.create.view'), 403, 'غير مصرح لك.');

        $user = $request->user();
        $session = PosSession::where('user_id', $user->id)->where('status', 'open')->first();
        if (!$session) {
            return response()->json(['success' => false, 'message' => 'لا توجد جلسة مفتوحة.'], 422);
        }

        $heldDrafts = \App\Models\SaleDraft::where('branch_id', $session->branch_id)
            ->where('is_held', true)
            ->with(['contact:id,name,phone', 'lines.product:id,name,sku,barcode,selling_price,tracking_type', 'lines.unit:id,name'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'drafts'  => $heldDrafts,
        ]);
    }

    /**
     * استعادة الفاتورة المعلقة إلى السلة مع إعادة التحقق من توفر المخزون والسيريالات
     */
    public function restoreHeldDraft(Request $request, \App\Models\SaleDraft $draft)
    {
        abort_unless($request->user()?->can('sales.create.view'), 403, 'غير مصرح لك.');

        $user = $request->user();
        $session = PosSession::where('user_id', $user->id)->where('status', 'open')->first();
        if (!$session) {
            return response()->json(['success' => false, 'message' => 'لا توجد جلسة مفتوحة.'], 422);
        }

        if (!$draft->is_held) {
            return response()->json(['success' => false, 'message' => 'هذه المسودة ليست فاتورة معلقة.'], 422);
        }

        $draft->load(['lines.product', 'lines.unit']);

        // Check stock availability for all lines
        foreach ($draft->lines as $line) {
            $product = $line->product;
            if (!$product) {
                return response()->json(['success' => false, 'message' => 'أحد الأصناف في الفاتورة المعلقة لم يعد متاحاً.'], 422);
            }

            $currentStock = \App\Models\StockBalance::where('product_id', $product->id)
                ->where('warehouse_id', $session->warehouse_id)
                ->value('quantity') ?? 0;

            if ($currentStock < (float) $line->quantity) {
                return response()->json([
                    'success' => false,
                    'message' => "تعذر استعادة الفاتورة: الصنف ({$product->name}) رصيده الحالي ({$currentStock}) غير كافٍ للكمية المطلوبة ({$line->quantity}).",
                ], 422);
            }
        }

        // Format cart items
        $cartItems = $draft->lines->map(function ($line) use ($session) {
            $prod = $line->product;
            $selectedSerials = [];
            if ($prod->tracking_type === 'serial') {
                $savedSerialIds = $line->notes ? json_decode($line->notes, true) : [];
                if (is_array($savedSerialIds) && !empty($savedSerialIds)) {
                    $selectedSerials = \App\Models\ProductSerial::whereIn('id', $savedSerialIds)
                        ->where('warehouse_id', $session->warehouse_id)
                        ->where('status', 'in_stock')
                        ->get(['id', 'serial_number', 'imei1', 'imei2'])
                        ->toArray();
                }
            }

            return [
                'product_id'       => $prod->id,
                'name'             => $prod->name,
                'sku'              => $prod->sku,
                'barcode'          => $prod->barcode,
                'tracking_type'    => $prod->tracking_type,
                'quantity'         => (float) $line->quantity,
                'unit_price'       => (float) $line->unit_price,
                'discount_amount'  => (float) $line->discount_amount,
                'tax_amount'       => (float) $line->tax_amount,
                'total_amount'     => (float) $line->total_amount,
                'selected_serials' => $selectedSerials,
            ];
        });

        $contactId = $draft->contact_id;
        $draftNotes = $draft->notes;

        // Delete the held draft
        $draft->lines()->delete();
        $draft->delete();

        return response()->json([
            'success'    => true,
            'message'    => 'تم استعادة الفاتورة المعلقة بنجاح.',
            'cart_items' => $cartItems,
            'contact_id' => $contactId,
            'notes'      => $draftNotes,
        ]);
    }

    /**
     * حذف/إلغاء فاتورة معلقة
     */
    public function deleteHeldDraft(Request $request, \App\Models\SaleDraft $draft)
    {
        abort_unless($request->user()?->can('sales.create.view'), 403, 'غير مصرح لك.');

        if ($draft->is_held) {
            $draft->lines()->delete();
            $draft->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'تم حذف الفاتورة المعلقة بنجاح.',
        ]);
    }

    /**
     * حفظ السلة كمسودة بيع عادية من شاشة POS
     */
    public function saveDraft(Request $request, \App\Services\SaleService $saleService)
    {
        abort_unless($request->user()?->can('sales.create.view'), 403, 'غير مصرح لك.');
        abort_unless($request->user()?->can('pos.draft'), 403, 'غير مصرح لك بحفظ مسودة من نقطة البيع.');

        $user = $request->user();
        $session = PosSession::where('user_id', $user->id)->where('status', 'open')->first();
        if (!$session) {
            return response()->json(['success' => false, 'message' => 'لا توجد جلسة مفتوحة.'], 422);
        }

        $items = $request->input('cart_items', []);
        if (empty($items)) {
            return response()->json(['success' => false, 'message' => 'سلة المشتريات فارغة.'], 422);
        }

        $lines = collect($items)->map(function ($it) {
            return [
                'product_id'      => $it['product_id'],
                'quantity'        => $it['quantity'],
                'unit_price'      => $it['unit_price'],
                'discount_amount' => $it['discount_amount'] ?? 0,
                'tax_amount'      => $it['tax_amount'] ?? 0,
                'total_amount'    => $it['total_amount'] ?? ($it['quantity'] * $it['unit_price']),
            ];
        })->toArray();

        $draft = $saleService->createDraft([
            'branch_id'       => $session->branch_id,
            'warehouse_id'    => $session->warehouse_id,
            'contact_id'      => $request->input('contact_id') ?: null,
            'date'            => now()->toDateString(),
            'is_held'         => false,
            'discount_amount' => $request->input('discount_amount', 0),
            'tax_amount'      => $request->input('tax_amount', 0),
            'notes'           => $request->input('notes') ?? 'مسودة من نقطة البيع',
            'lines'           => $lines,
        ]);

        return response()->json([
            'success' => true,
            'message' => "تم حفظ المسودة بنجاح برقم {$draft->draft_number}",
            'draft'   => $draft,
        ]);
    }

    /**
     * تحويل سلة POS إلى عرض سعر
     */
    public function saveQuotation(Request $request, \App\Services\SaleService $saleService)
    {
        abort_unless($request->user()?->can('sales.create.view'), 403, 'غير مصرح لك.');
        abort_unless($request->user()?->can('pos.quotation'), 403, 'غير مصرح لك بحفظ عرض سعر من نقطة البيع.');

        $user = $request->user();
        $session = PosSession::where('user_id', $user->id)->where('status', 'open')->first();
        if (!$session) {
            return response()->json(['success' => false, 'message' => 'لا توجد جلسة مفتوحة.'], 422);
        }

        $items = $request->input('cart_items', []);
        if (empty($items)) {
            return response()->json(['success' => false, 'message' => 'سلة المشتريات فارغة.'], 422);
        }

        $lines = collect($items)->map(function ($it) {
            return [
                'product_id'      => $it['product_id'],
                'quantity'        => $it['quantity'],
                'unit_price'      => $it['unit_price'],
                'discount_amount' => $it['discount_amount'] ?? 0,
                'tax_amount'      => $it['tax_amount'] ?? 0,
                'total_amount'    => $it['total_amount'] ?? ($it['quantity'] * $it['unit_price']),
            ];
        })->toArray();

        $quotation = $saleService->createQuotation([
            'branch_id'       => $session->branch_id,
            'warehouse_id'    => $session->warehouse_id,
            'contact_id'      => $request->input('contact_id') ?: null,
            'date'            => now()->toDateString(),
            'expiry_date'     => now()->addDays(15)->toDateString(),
            'discount_amount' => $request->input('discount_amount', 0),
            'notes'           => $request->input('notes') ?? 'عرض سعر من نقطة البيع',
            'lines'           => $lines,
        ]);

        return response()->json([
            'success'   => true,
            'message'   => "تم إصدار عرض السعر بنجاح برقم {$quotation->quotation_number}",
            'quotation' => $quotation,
        ]);
    }

    /**
     * استعراض آخر العمليات المكتملة في الجلسة الحالية
     */
    public function getRecentSales(Request $request)
    {
        abort_unless($request->user()?->can('sales.create.view'), 403, 'غير مصرح لك.');

        $user = $request->user();
        $session = PosSession::where('user_id', $user->id)->where('status', 'open')->first();
        if (!$session) {
            return response()->json(['success' => false, 'message' => 'لا توجد جلسة مفتوحة.'], 422);
        }

        $recentSales = SaleOrder::where('pos_session_id', $session->id)
            ->with([
                'contact:id,name,phone',
                'lines.product:id,name,sku',
                'lines.serials.serial:id,serial_number,imei1',
                'payments.paymentMethod:id,name',
            ])
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'sales'   => $recentSales,
        ]);
    }
}

