<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleOrderRequest;
use App\Http\Requests\StoreSalePaymentRequest;
use App\Models\Branch;
use App\Models\Contact;
use App\Models\CostCenter;
use App\Models\Discount;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Representative;
use App\Models\SaleOrder;
use App\Models\SalePayment;
use App\Models\SellingPriceGroup;
use App\Models\Tax;
use App\Models\Treasury;
use App\Models\BankAccount;
use App\Models\Warehouse;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SaleController extends Controller
{
    public function __construct(
        protected SaleService $saleService
    ) {}

    /**
     * Display a listing of sales invoices / orders.
     */
    public function index(Request $request): Response|StreamedResponse
    {
        $user = $request->user();
        abort_unless($user?->can('sales.all.view') || $user?->can('sales.own.view'), 403, 'غير مصرح لك بعرض قائمة المبيعات.');

        $query = SaleOrder::query()
            ->with([
                'contact:id,name,phone,tax_number',
                'branch:id,name',
                'warehouse:id,name',
                'user:id,name',
                'shippingCompany:id,name',
                'discount:id,name,type,value',
                'shipments:id,sale_order_id,status,tracking_number,shipping_cost',
                'returns:id,original_sale_id,total_amount,status',
                'lines.product:id,name,sku,barcode',
                'lines.variation:id,name,sku',
                'payments.paymentMethod:id,name',
                'payments.treasury:id,name',
                'payments.bankAccount:id,bank_name,account_number',
            ])
            ->withCount('lines');

        // Branch isolation
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        // Own-only isolation (ADR-52)
        if ($user && !$user->can('sales.all.view') && $user->can('sales.own.view')) {
            $query->where('user_id', $user->id);
        }

        // Filters
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('contact_id')) {
            $query->where('contact_id', $request->contact_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('contact', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }

        // Server-side CSV Export
        if ($request->query('export') === 'csv' || $request->query('export') === 'excel') {
            $exportSalesQuery = (clone $query)
                ->select([
                    'id', 'order_number', 'date', 'contact_id', 'branch_id', 'warehouse_id', 'user_id',
                    'shipping_company_id', 'subtotal', 'tax_amount', 'discount_amount',
                    'total_amount', 'paid_amount', 'payment_status', 'status', 'notes',
                ])
                ->with([
                    'contact:id,name,phone',
                    'branch:id,name',
                    'warehouse:id,name',
                    'user:id,name',
                    'shippingCompany:id,name',
                    'shipments:id,sale_order_id,status,tracking_number',
                    'returns:id,original_sale_id,total_amount',
                    'payments.paymentMethod:id,name',
                ])
                ->withCount('lines');

            $csvHeaders = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="sales_export_' . date('Y-m-d') . '.csv"',
            ];
            $sanitizeCsvRow = function (array $row) {
                return array_map(function ($val) {
                    if (is_string($val) && strlen($val) > 0 && in_array($val[0], ['=', '+', '-', '@'])) {
                        return "'" . $val;
                    }
                    return $val;
                }, $row);
            };

            $callback = function () use ($exportSalesQuery, $sanitizeCsvRow) {
                $file = fopen('php://output', 'w');
                // UTF-8 BOM for Excel Arabic support
                fputs($file, "\xEF\xBB\xBF");
                fputcsv($file, [
                    'التاريخ',
                    'الفاتورة رقم',
                    'اسم العميل',
                    'رقم الاتصال',
                    'الفرع',
                    'حالة الدفع',
                    'طريقة الدفع',
                    'الإجمالي قبل الضريبة',
                    'إجمالي الضريبة',
                    'الخصم',
                    'الإجمالي',
                    'مرتجعات البيع المستحقة',
                    'بيع مستحق',
                    'حالة الشحن',
                    'أضيفت بواسطة',
                    'مجموع العناصر',
                    'شركة الشحن',
                    'ملاحظة البيع',
                    'ملاحظة الموظفين',
                    'تفاصيل الشحن',
                ]);
                $exportSalesQuery->lazyByIdDesc(200, 'id')->each(function ($s) use ($file, $sanitizeCsvRow) {
                    $returnAmount = (float) $s->returns->sum('total_amount');
                    $dueAmount = max(0, (float) $s->total_amount - (float) $s->paid_amount);
                    $paymentMethods = $s->payments->pluck('paymentMethod.name')->filter()->unique()->implode(', ') ?: 'نقدي';
                    $latestShipment = $s->shipments->first();

                    fputcsv($file, $sanitizeCsvRow([
                        $s->date,
                        $s->order_number,
                        $s->contact?->name ?? 'عميل نقدي',
                        $s->contact?->phone ?? '-',
                        $s->branch?->name ?? '-',
                        $s->payment_status,
                        $paymentMethods,
                        number_format($s->subtotal ?? $s->total_amount, 2, '.', ''),
                        number_format($s->tax_amount ?? 0, 2, '.', ''),
                        number_format($s->discount_amount ?? 0, 2, '.', ''),
                        number_format($s->total_amount, 2, '.', ''),
                        number_format($returnAmount, 2, '.', ''),
                        number_format($dueAmount, 2, '.', ''),
                        $latestShipment?->status ?? 'لا يوجد شحن',
                        $s->user?->name ?? '-',
                        $s->lines_count ?? 0,
                        $s->shippingCompany?->name ?? '-',
                        $s->notes ?? '-',
                        '-',
                        $latestShipment?->tracking_number ?? '-',
                    ]));
                });
                fclose($file);
            };
            return response()->stream($callback, 200, $csvHeaders);
        }

        $sales = $query->orderByDesc('id')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        // Metrics
        $baseMetrics = SaleOrder::query();
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $baseMetrics->where('branch_id', $user->branch_id);
            } else {
                $baseMetrics->whereRaw('1 = 0');
            }
        }

        $metricsData = (clone $baseMetrics)
            ->selectRaw('
                COALESCE(SUM(total_amount), 0) as total_sales,
                COALESCE(SUM(paid_amount), 0) as total_paid,
                COALESCE(SUM(CASE WHEN payment_status = \'unpaid\' THEN total_amount ELSE 0 END), 0) as total_unpaid,
                COUNT(*) as invoices_count
            ')
            ->first();

        $metrics = [
            'total_sales'    => (float) $metricsData->total_sales,
            'total_paid'     => (float) $metricsData->total_paid,
            'total_unpaid'   => (float) $metricsData->total_unpaid,
            'invoices_count' => (int) $metricsData->invoices_count,
        ];

        $branchesQuery = Branch::select('id', 'name');
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $branchesQuery->where('id', $user->branch_id);
            } else {
                $branchesQuery->whereRaw('1 = 0');
            }
        }

        $paymentMethods    = PaymentMethod::where('is_active', true)->select('id', 'name', 'type')->get();
        $treasuries        = Treasury::where('is_active', true)->select('id', 'name', 'branch_id')->get();
        $bankAccounts      = BankAccount::where('is_active', true)->select('id', 'bank_name', 'account_number', 'branch_id')->get();
        $shippingCompanies = \App\Models\ShippingCompany::where('is_active', true)->select('id', 'name')->get();

        return Inertia::render('Sales/Index', [
            'sales'             => $sales,
            'filters'           => $request->only(['branch_id', 'warehouse_id', 'contact_id', 'status', 'payment_status', 'search', 'date_from', 'date_to', 'per_page']),
            'metrics'           => $metrics,
            'branches'          => $branchesQuery->get(),
            'warehouses'        => Warehouse::select('id', 'name', 'branch_id')->get(),
            'customers'         => Contact::whereIn('type', ['customer', 'both'])->select('id', 'name', 'phone')->get(),
            'paymentMethods'    => $paymentMethods,
            'treasuries'        => $treasuries,
            'bankAccounts'      => $bankAccounts,
            'shippingCompanies' => $shippingCompanies,
        ]);
    }

    /**
     * Show the form for creating a new sale invoice.
     */
    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('sales.create.view'), 403, 'غير مصرح لك بإنشاء فاتورة بيع.');

        $user = $request->user();

        $branchesQuery = Branch::select('id', 'name');
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $branchesQuery->where('id', $user->branch_id);
            } else {
                $branchesQuery->whereRaw('1 = 0');
            }
        }

        $products = Product::where('is_active', true)
            ->with([
                'unit:id,name',
                'variations:id,product_id,name,sku,selling_price',
                'serials' => fn ($q) => $q->where('status', 'in_stock')->select('id', 'product_id', 'serial_number', 'imei1', 'warehouse_id', 'cost_price'),
                'stockBalances' => fn ($q) => $q->select('id', 'product_id', 'warehouse_id', 'quantity', 'avg_cost'),
                'priceGroupPrices:id,product_id,variation_id,selling_price_group_id,price',
            ])
            ->select('id', 'name', 'sku', 'barcode', 'type', 'tracking_type', 'unit_id', 'selling_price', 'cost_price', 'tax_id')
            ->get();

        // Copy from existing sale (duplicate without serials/payments)
        $copyFrom = null;
        if ($request->filled('copy_from')) {
            $sourceQuery = SaleOrder::with([
                'lines.product:id,name,sku,selling_price,cost_price,tax_id',
                'lines.variation:id,name,sku,selling_price,cost_price',
                'contact:id,name,phone,credit_limit',
            ]);
            if ($user && !$user->can('branches.view_all')) {
                if ($user->branch_id) {
                    $sourceQuery->where('branch_id', $user->branch_id);
                } else {
                    $sourceQuery->whereRaw('1 = 0');
                }
            }
            $sourceOrder = $sourceQuery->find($request->copy_from);
            if ($sourceOrder) {
                $copyFrom = [
                    'id'                     => $sourceOrder->id,
                    'contact_id'             => $sourceOrder->contact_id,
                    'branch_id'              => $sourceOrder->branch_id,
                    'warehouse_id'           => $sourceOrder->warehouse_id,
                    'cost_center_id'         => $sourceOrder->cost_center_id,
                    'selling_price_group_id' => $sourceOrder->selling_price_group_id,
                    'representative_id'      => $sourceOrder->representative_id,
                    'payment_term_number'    => $sourceOrder->payment_term_number,
                    'payment_term_type'      => $sourceOrder->payment_term_type,
                    'shipping_address'       => $sourceOrder->shipping_address,
                    'notes'                  => $sourceOrder->notes,
                    'contact'                => $sourceOrder->contact ? [
                        'id'           => $sourceOrder->contact->id,
                        'name'         => $sourceOrder->contact->name,
                        'credit_limit' => $sourceOrder->contact->credit_limit,
                    ] : null,
                    'lines'                  => $sourceOrder->lines->map(function ($line) {
                        $currentPrice = (float) ($line->variation?->selling_price ?? $line->product?->selling_price ?? $line->unit_price);
                        return [
                            'product_id'     => $line->product_id,
                            'variation_id'   => $line->variation_id,
                            'unit_id'        => $line->unit_id,
                            'quantity'       => (float) $line->quantity,
                            'unit_price'     => $currentPrice,
                            'original_price' => (float) $line->unit_price,
                            'price_changed'  => abs($currentPrice - (float) $line->unit_price) > 0.0001,
                            'tax_id'         => $line->tax_id ?? $line->product?->tax_id,
                            'discount_type'  => $line->discount_type ?? 'fixed',
                            'discount_value' => (float) ($line->discount_value ?? 0),
                            'notes'          => $line->notes,
                            'serial_ids'     => [], // Serials explicitly reset
                        ];
                    })->values(),
                ];
            }
        } elseif ($request->filled('draft_id')) {
            $draftQuery = \App\Models\SaleDraft::with([
                'lines.product:id,name,sku,selling_price,cost_price,tax_id',
                'lines.variation:id,name,sku,selling_price,cost_price',
                'contact:id,name,phone,credit_limit',
            ]);
            if ($user && !$user->can('branches.view_all')) {
                if ($user->branch_id) {
                    $draftQuery->where('branch_id', $user->branch_id);
                } else {
                    $draftQuery->whereRaw('1 = 0');
                }
            }
            $draft = $draftQuery->find($request->draft_id);
            if ($draft) {
                $copyFrom = [
                    'id'                     => $draft->id,
                    'source_draft_id'        => $draft->id,
                    'contact_id'             => $draft->contact_id,
                    'branch_id'              => $draft->branch_id,
                    'warehouse_id'           => $draft->warehouse_id,
                    'notes'                  => $draft->notes,
                    'contact'                => $draft->contact ? [
                        'id'           => $draft->contact->id,
                        'name'         => $draft->contact->name,
                        'credit_limit' => $draft->contact->credit_limit,
                    ] : null,
                    'lines'                  => $draft->lines->map(function ($line) {
                        $currentPrice = (float) ($line->variation?->selling_price ?? $line->product?->selling_price ?? $line->unit_price);
                        return [
                            'product_id'     => $line->product_id,
                            'variation_id'   => $line->variation_id,
                            'unit_id'        => $line->unit_id,
                            'quantity'       => (float) $line->quantity,
                            'unit_price'     => $currentPrice,
                            'original_price' => (float) $line->unit_price,
                            'price_changed'  => abs($currentPrice - (float) $line->unit_price) > 0.0001,
                            'tax_id'         => $line->tax_id ?? $line->product?->tax_id,
                            'discount_type'  => $line->discount_type ?? 'fixed',
                            'discount_value' => (float) ($line->discount_value ?? 0),
                            'notes'          => $line->notes,
                            'serial_ids'     => [],
                        ];
                    })->values(),
                ];
            }
        } elseif ($request->filled('quotation_id')) {
            $quoteQuery = \App\Models\Quotation::with([
                'lines.product:id,name,sku,selling_price,cost_price,tax_id',
                'lines.variation:id,name,sku,selling_price,cost_price',
                'contact:id,name,phone,credit_limit',
            ]);
            if ($user && !$user->can('branches.view_all')) {
                if ($user->branch_id) {
                    $quoteQuery->where('branch_id', $user->branch_id);
                } else {
                    $quoteQuery->whereRaw('1 = 0');
                }
            }
            $quotation = $quoteQuery->find($request->quotation_id);
            if ($quotation) {
                $copyFrom = [
                    'id'                     => $quotation->id,
                    'source_quotation_id'    => $quotation->id,
                    'contact_id'             => $quotation->contact_id,
                    'branch_id'              => $quotation->branch_id,
                    'warehouse_id'           => $quotation->warehouse_id,
                    'notes'                  => $quotation->notes,
                    'contact'                => $quotation->contact ? [
                        'id'           => $quotation->contact->id,
                        'name'         => $quotation->contact->name,
                        'credit_limit' => $quotation->contact->credit_limit,
                    ] : null,
                    'lines'                  => $quotation->lines->map(function ($line) {
                        $currentPrice = (float) ($line->variation?->selling_price ?? $line->product?->selling_price ?? $line->unit_price);
                        return [
                            'product_id'     => $line->product_id,
                            'variation_id'   => $line->variation_id,
                            'unit_id'        => $line->unit_id,
                            'quantity'       => (float) $line->quantity,
                            'unit_price'     => $currentPrice,
                            'original_price' => (float) $line->unit_price,
                            'price_changed'  => abs($currentPrice - (float) $line->unit_price) > 0.0001,
                            'tax_id'         => $line->tax_id ?? $line->product?->tax_id,
                            'discount_type'  => $line->discount_type ?? 'fixed',
                            'discount_value' => (float) ($line->discount_value ?? 0),
                            'notes'          => $line->notes,
                            'serial_ids'     => [],
                        ];
                    })->values(),
                ];
            }
        }

        return Inertia::render('Sales/Create', [
            'customers'           => Contact::whereIn('type', ['customer', 'both'])->where('is_active', true)->select('id', 'name', 'phone', 'tax_number', 'credit_limit')->get(),
            'customerGroups'      => \App\Models\ContactGroup::select('id', 'name')->get(),
            'branches'            => $branchesQuery->get(),
            'warehouses'          => Warehouse::select('id', 'name', 'branch_id')->get(),
            'products'            => $products,
            'taxes'               => Tax::where('is_active', true)->select('id', 'name', 'rate')->get(),
            'paymentMethods'      => PaymentMethod::where('is_active', true)->whereNotIn('type', ['credit', 'check'])->select('id', 'name', 'type')->get(),
            'treasuries'          => Treasury::where('is_active', true)->select('id', 'name', 'branch_id')->get(),
            'bankAccounts'        => BankAccount::where('is_active', true)->select('id', 'bank_name', 'account_number', 'branch_id')->get(),
            'representatives'     => Representative::select('id', 'name')->get(),
            'discounts'           => Discount::where('is_active', true)->select('id', 'name', 'type', 'value', 'applies_to')->get(),
            'sellingPriceGroups'  => SellingPriceGroup::where('is_active', true)->select('id', 'name')->get(),
            'costCenters'         => CostCenter::where('is_active', true)->select('id', 'code', 'name')->get(),
            'defaultBranchId'     => $user?->branch_id ?? Branch::first()?->id,
            'copyFrom'            => $copyFrom,
            'canCreateContact'    => $user?->can('contacts.create') ?? false,
        ]);
    }

    /**
     * Store a newly created sale invoice in storage.
     */
    public function store(StoreSaleOrderRequest $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $validated = $request->validated();

        // Handle document upload
        if ($request->hasFile('document')) {
            $validated['document_path'] = $request->file('document')
                ->store('sale-documents', 'local');
        }

        // Route to correct service based on save_as
        $saveAs = $validated['save_as'] ?? 'invoice';
        unset($validated['save_as']);

        try {
            if ($saveAs === 'draft') {
                $draft = $this->saleService->createDraft($validated);
                return redirect()->route('sales.drafts.show', $draft->id)
                    ->with('success', "تم حفظ المسودة بنجاح برقم {$draft->draft_number}");
            }

            if ($saveAs === 'quotation') {
                $quotation = $this->saleService->createQuotation($validated);
                return redirect()->route('sales.quotations.show', $quotation->id)
                    ->with('success', "تم إنشاء عرض السعر بنجاح برقم {$quotation->quotation_number}");
            }

            $order = $this->saleService->create($validated);

            return redirect()->route('sales.show', $order->id)
                ->with('success', "تم إنشاء فاتورة المبيعات بنجاح برقم {$order->order_number}");
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors'  => ['error' => [$e->getMessage()]],
                ], 422);
            }

            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    private function authorizeSaleAccess(\App\Models\User $user, SaleOrder $sale, string $message = 'غير مصرح لك بعرض الفاتورة.'): void
    {
        abort_unless($user->can('sales.all.view') || $user->can('sales.own.view'), 403, $message);

        if (!$user->can('branches.view_all') && (!$user->branch_id || $sale->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بعرض فاتورة تابعة لفرع آخر.');
        }

        if (!$user->can('sales.all.view') && $user->can('sales.own.view') && $sale->user_id !== $user->id) {
            abort(403, 'غير مصرح لك بعرض فواتير مستخدم آخر.');
        }
    }

    /**
     * Display the specified sale invoice.
     */
    public function show(Request $request, SaleOrder $sale): Response
    {
        $this->authorizeSaleAccess($request->user(), $sale, 'غير مصرح لك بعرض تفاصيل الفاتورة.');

        $sale->load([
            'contact',
            'branch',
            'warehouse',
            'user',
            'representative',
            'discount',
            'costCenter:id,code,name',
            'sellingPriceGroup:id,name',
            'lines.product.unit',
            'lines.variation',
            'lines.tax',
            'lines.serials.serial',
            'payments.paymentMethod',
            'payments.treasury',
            'payments.bankAccount',
            'payments.creator',
            'returns.lines',
            'shipments',
        ]);

        // Build activity timeline from existing data (no activity_logs table needed)
        $timeline = collect();

        // Sale creation
        $timeline->push([
            'type'   => 'created',
            'date'   => $sale->created_at?->toIso8601String() ?? $sale->date,
            'action' => 'إنشاء الفاتورة',
            'label'  => 'إنشاء الفاتورة',
            'by'     => $sale->user?->name ?? 'مدير النظام',
            'user'   => $sale->user?->name ?? 'مدير النظام',
            'status' => $sale->status === 'final' ? 'نهائي' : ($sale->status === 'draft' ? 'مسودة' : ($sale->status === 'quotation' ? 'عرض سعر' : $sale->status)),
            'note'   => "رقم الفاتورة: {$sale->order_number}",
            'detail' => "بواسطة {$sale->user?->name}",
        ]);

        // Payments
        foreach ($sale->payments as $payment) {
            $pmName = $payment->paymentMethod?->name ?? 'طريقة دفع';
            $timeline->push([
                'type'   => 'payment',
                'date'   => $payment->created_at?->toIso8601String() ?? (string) $payment->date,
                'action' => 'تسجيل دفعة',
                'label'  => 'تسجيل دفعة',
                'by'     => $payment->creator?->name ?? $sale->user?->name ?? '-',
                'user'   => $payment->creator?->name ?? $sale->user?->name ?? '-',
                'status' => 'مكتملة',
                'note'   => "{$pmName} — " . number_format($payment->amount, 2) . ' ر.س' . ($payment->notes ? " [ملاحظة: {$payment->notes}]" : ''),
                'detail' => "{$pmName} — " . number_format($payment->amount, 2) . ' ر.س',
            ]);
        }

        // Returns
        foreach ($sale->returns as $return) {
            $timeline->push([
                'type'   => 'return',
                'date'   => $return->created_at?->toIso8601String() ?? (string) $return->date,
                'action' => 'مرتجع مبيعات',
                'label'  => 'مرتجع مبيعات',
                'by'     => $return->creator?->name ?? '-',
                'user'   => $return->creator?->name ?? '-',
                'status' => $return->status ?? 'مكتمل',
                'note'   => "مرتجع رقم {$return->return_number} بمبلغ " . number_format($return->total_amount, 2) . ' ر.س',
                'detail' => "رقم {$return->return_number} — " . number_format($return->total_amount, 2) . ' ر.س',
            ]);
        }

        // Shipments
        foreach ($sale->shipments as $shipment) {
            $timeline->push([
                'type'   => 'shipment',
                'date'   => $shipment->created_at?->toIso8601String() ?? '-',
                'action' => 'شحنة مبيعات',
                'label'  => 'شحنة',
                'by'     => '-',
                'user'   => '-',
                'status' => $shipment->status,
                'note'   => $shipment->tracking_number ? "رقم التتبع: {$shipment->tracking_number}" : "حالة الشحنة: {$shipment->status}",
                'detail' => "الحالة: {$shipment->status}" . ($shipment->tracking_number ? " — تتبع: {$shipment->tracking_number}" : ''),
            ]);
        }

        $timeline = $timeline->sortByDesc('date')->values();

        return Inertia::render('Sales/Show', [
            'sale'           => $sale,
            'timeline'       => $timeline,
            'paymentMethods' => PaymentMethod::where('is_active', true)->whereNotIn('type', ['credit', 'check'])->select('id', 'name', 'type')->get(),
            'treasuries'     => Treasury::where('branch_id', $sale->branch_id)->where('is_active', true)->select('id', 'name')->get(),
            'bankAccounts'   => BankAccount::where('branch_id', $sale->branch_id)->where('is_active', true)->select('id', 'bank_name', 'account_number')->get(),
        ]);
    }

    /**
     * Record a payment against the sale order.
     */
    public function recordPayment(StoreSalePaymentRequest $request, SaleOrder $sale): RedirectResponse
    {
        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $sale->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بالسداد لفاتورة فرع آخر.');
        }
        if ($user && !$user->can('sales.all.view') && $user->can('sales.own.view') && $sale->user_id !== $user->id) {
            abort(403, 'غير مصرح لك بالسداد لفاتورة مستخدم آخر.');
        }

        $this->saleService->recordPayment($sale, $request->validated());

        return back()->with('success', 'تم تسجيل دفعة المبيعات بنجاح.');
    }

    /**
     * Delete a payment from the sale order.
     */
    public function deletePayment(Request $request, SalePayment $payment): RedirectResponse
    {
        $sale = $payment->saleOrder()->withoutGlobalScopes()->first();
        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || ($sale && $sale->branch_id !== $user->branch_id))) {
            abort(403, 'غير مصرح لك بحذف دفعة لفرع آخر.');
        }

        $this->saleService->deletePayment($payment);

        return back()->with('success', 'تم حذف الدفعة بنجاح وتحديث الرصيد.');
    }

    /**
     * Remove the specified sale invoice from storage.
     * ADR-46: لا تُحذف فاتورة بيع مرحّلة، والتصحيح حصراً عبر مرتجع المبيعات.
     */
    public function destroy(Request $request, SaleOrder $sale)
    {
        abort_unless($request->user()?->can('sales.all.view'), 403, 'غير مصرح لك.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $sale->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بحذف فاتورة فرع آخر.');
        }

        if ($sale->hasLockedZatcaDocument()) {
            abort(422, 'لا يمكن حذف فاتورة مبيعات مقفلة ضريبياً لدى ZATCA؛ التصحيح يكون عبر مرتجع المبيعات.');
        }

        abort(422, 'لا يمكن حذف فاتورة مرحّلة، استخدم مرتجع المبيعات');
    }

    /**
     * طباعة الفاتورة (قياسية أو حرارية).
     */
    public function print(Request $request, SaleOrder $sale): Response
    {
        $this->authorizeSaleAccess($request->user(), $sale, 'غير مصرح لك بعرض طباعة الفاتورة.');

        $sale->load([
            'contact',
            'branch',
            'warehouse',
            'user',
            'shippingCompany',
            'discount',
            'lines.product.unit',
            'lines.variation',
            'lines.tax',
            'lines.serials.serial',
            'payments.paymentMethod',
        ]);

        $business = \App\Models\Business::select('name', 'tax_number')->first();
        $qrBase64 = null;
        if ($business && !empty($business->tax_number)) {
            $qrBase64 = \App\Support\ZatcaTlv::encode(
                $business->name ?? 'المنشأة',
                $business->tax_number,
                $sale->created_at?->toIso8601String() ?? now()->toIso8601String(),
                $sale->total_amount,
                $sale->tax_amount
            );
        }

        return Inertia::render('Sales/Print', [
            'sale'       => $sale,
            'business'   => $business,
            'zatcaQr'    => $qrBase64,
            'type'       => $request->query('type', 'standard'), // 'standard' | 'thermal'
            'hidePrices' => false,
        ]);
    }

    /**
     * طباعة فاتورة بدون أسعار.
     */
    public function printNoPrices(Request $request, SaleOrder $sale): Response
    {
        $this->authorizeSaleAccess($request->user(), $sale, 'غير مصرح لك بعرض طباعة الفاتورة.');

        $sale->load([
            'contact',
            'branch',
            'warehouse',
            'user',
            'shippingCompany',
            'lines.product.unit',
            'lines.variation',
            'lines.serials.serial',
        ]);

        $business = \App\Models\Business::select('name', 'tax_number')->first();

        return Inertia::render('Sales/Print', [
            'sale'       => $sale,
            'business'   => $business,
            'zatcaQr'    => null,
            'type'       => 'no_prices',
            'hidePrices' => true,
        ]);
    }

    /**
     * عرض وطباعة مذكرة توصيل (بدون أسعار).
     */
    public function deliveryNote(Request $request, SaleOrder $sale): Response
    {
        abort_unless($request->user()?->can('sales.all.view'), 403, 'غير مصرح لك بعرض مذكرة التوصيل.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $sale->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بعرض مذكرة توصيل تابعة لفرع آخر.');
        }

        $sale->load([
            'contact',
            'branch',
            'warehouse',
            'user',
            'shippingCompany',
            'shipments',
            'lines.product.unit',
            'lines.variation',
            'lines.serials.serial',
        ]);

        return Inertia::render('Sales/DeliveryNote', [
            'sale' => $sale,
        ]);
    }

    /**
     * توليد رابط موقع ومؤقت للفاتورة (صالح لـ 30 يوماً).
     */
    public function signedUrl(Request $request, SaleOrder $sale): \Illuminate\Http\JsonResponse
    {
        abort_unless($request->user()?->can('sales.all.view'), 403, 'غير مصرح لك بتوليد رابط الفاتورة.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $sale->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بفاتورة فرع آخر.');
        }

        $days = (int) config('sales.signed_url_days', 30);
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'sales.public-show',
            now()->addDays($days),
            ['sale' => $sale->id]
        );

        return response()->json([
            'url'        => $url,
            'expires_at' => now()->addDays($days)->toIso8601String(),
        ]);
    }

    /**
     * عرض الفاتورة العام للقراءة فقط عبر رابط موقع (بدون مصادقة وبدون بيانات حساسة).
     */
    public function publicShow(Request $request, $saleId): Response
    {
        $sale = SaleOrder::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)->findOrFail($saleId);

        $sale->load([
            'contact:id,name,phone,tax_number',
            'branch:id,name',
            'lines.product:id,name,sku',
            'lines.variation:id,name,sku',
            'lines.unit:id,name',
            'lines.tax:id,name,rate',
            'lines.serials.serial:id,serial_number,imei1',
        ]);

        $sale->makeHidden(['cost_price', 'staff_notes', 'created_by', 'user_id', 'pos_session_id', 'source_draft_id', 'source_quotation_id']);
        $sale->lines->each(function ($line) {
            $line->makeHidden(['cost_price']);
        });

        return Inertia::render('Sales/PublicShow', [
            'sale' => $sale,
        ]);
    }

    /**
     * تنزيل الوثيقة المرفقة بالفاتورة.
     */
    public function downloadDocument(Request $request, $sale): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        abort_unless($request->user()?->can('sales.all.view'), 403, 'غير مصرح لك بتنزيل الوثيقة.');

        $saleOrder = $sale instanceof SaleOrder
            ? $sale
            : SaleOrder::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)->findOrFail($sale);

        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $saleOrder->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بتنزيل وثيقة فاتورة تابعة لفرع آخر.');
        }

        if (!$saleOrder->document_path || str_contains($saleOrder->document_path, '..')) {
            abort(404, 'لا يوجد وثيقة مرفقة بهذه الفاتورة.');
        }

        $disk = Storage::disk('local');
        if (!$disk->exists($saleOrder->document_path)) {
            abort(404, 'لا يوجد وثيقة مرفقة بهذه الفاتورة.');
        }

        $rootPath = realpath($disk->path(''));
        $realPath = realpath($disk->path($saleOrder->document_path));

        // Prevent path traversal
        if (!$realPath || !$rootPath || !str_starts_with($realPath, $rootPath)) {
            abort(404, 'لا يوجد وثيقة مرفقة بهذه الفاتورة.');
        }

        return response()->download(
            $realPath,
            'sale-doc-' . $saleOrder->order_number . '.' . pathinfo($saleOrder->document_path, PATHINFO_EXTENSION)
        );
    }
}
