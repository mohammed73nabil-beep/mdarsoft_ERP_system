<?php

namespace App\Http\Controllers;

use App\Exceptions\MissingAccountException;
use App\Http\Requests\StoreSaleReturnRequest;
use App\Models\Branch;
use App\Models\Contact;
use App\Models\JournalEntry;
use App\Models\PaymentMethod;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\SaleReturnPayment;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\SaleService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class SaleReturnController extends Controller
{
    public function __construct(
        protected SaleService $saleService
    ) {}

    /**
     * Display a listing of sale returns.
     */
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('sales.returns_list.view'), 403, 'غير مصرح لك بعرض قائمة مرتجع المبيعات.');

        $user = $request->user();
        $query = SaleReturn::query()
            ->with([
                'originalSale:id,order_number',
                'contact:id,name,phone',
                'branch:id,name',
                'warehouse:id,name',
                'user:id,name',
                'payments.paymentMethod:id,name',
                'payments.user:id,name',
                'lines.product:id,name,sku',
                'lines.unit:id,name',
            ])
            ->withCount('lines');

        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('contact_id')) {
            $query->where('contact_id', $request->contact_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('return_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('contact', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('originalSale', fn ($sq) => $sq->where('order_number', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }

        $returns = $query->orderByDesc('id')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        // حساب مجاميع صف الملخص السفلي (المجموع، استلم، مستحق الدفع)
        $metricsQuery = clone $query;
        $totalAmount  = (float) (clone $metricsQuery)->sum('total_amount');
        $paidCount    = (clone $metricsQuery)->where('refund_method', 'cash')->where('status', 'confirmed')->count();
        $dueCount     = (clone $metricsQuery)->where(function ($q) {
            $q->where('refund_method', '!=', 'cash')->orWhere('status', '!=', 'confirmed');
        })->count();
        $dueAmount    = (float) (clone $metricsQuery)->where(function ($q) {
            $q->where('refund_method', '!=', 'cash')->orWhere('status', '!=', 'confirmed');
        })->sum('total_amount');

        $summaryMetrics = [
            'total_amount' => $totalAmount,
            'paid_count'   => $paidCount,
            'due_count'    => $dueCount,
            'due_amount'   => max(0.0, $dueAmount),
        ];

        $branchesQuery = Branch::select('id', 'name');
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $branchesQuery->where('id', $user->branch_id);
            } else {
                $branchesQuery->whereRaw('1 = 0');
            }
        }

        return Inertia::render('Sales/Returns/Index', [
            'returns'        => $returns,
            'summaryMetrics' => $summaryMetrics,
            'filters'        => $request->only(['branch_id', 'warehouse_id', 'contact_id', 'search', 'date_from', 'date_to', 'per_page']),
            'branches'       => $branchesQuery->get(),
            'warehouses'     => Warehouse::select('id', 'name', 'branch_id')->get(),
            'customers'      => Contact::whereIn('type', ['customer', 'both'])->select('id', 'name')->get(),
            'paymentMethods' => PaymentMethod::where('is_active', true)->select('id', 'name')->get(),
        ]);
    }

    /**
     * Show the form for creating a new sale return.
     */
    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('sales.returns_list.view'), 403, 'غير مصرح لك بإنشاء مرتجع مبيعات.');

        $user = $request->user();
        $selectedSale = null;

        if ($request->filled('sale_id')) {
            $selectedSale = SaleOrder::with([
                'lines.product.unit',
                'lines.variation',
                'lines.serials.serial',
            ])->find($request->sale_id);

            if ($selectedSale) {
                $lineIds = $selectedSale->lines->pluck('id')->all();
                $priorStats = \App\Models\SaleReturnLine::whereIn('original_line_id', $lineIds)
                    ->whereHas('saleReturn', fn ($q) => $q->where('status', '!=', 'cancelled'))
                    ->groupBy('original_line_id')
                    ->selectRaw('original_line_id, COALESCE(SUM(quantity), 0) as qty_sum, COALESCE(SUM(tax_amount), 0) as tax_sum, COALESCE(SUM(total_amount), 0) as total_sum')
                    ->get()
                    ->keyBy('original_line_id');

                $selectedSale->lines->each(function ($line) use ($priorStats) {
                    $stat = $priorStats->get($line->id);
                    $retQty = (float) ($stat->qty_sum ?? 0);
                    $retTax = (float) ($stat->tax_sum ?? 0);
                    $retTotal = (float) ($stat->total_sum ?? 0);
                    $retNet = max(0.0, $retTotal - $retTax);

                    $line->setAttribute('already_returned_qty', round($retQty, 4));
                    $line->setAttribute('already_returned_tax', round($retTax, 4));
                    $line->setAttribute('already_returned_total', round($retTotal, 4));
                    $line->setAttribute('already_returned_net', round($retNet, 4));
                    $line->setAttribute('available_to_return', round(max(0.0, (float) $line->quantity - $retQty), 4));
                });
            }
        }

        $salesQuery = SaleOrder::where('status', '!=', 'cancelled')
            ->select('id', 'order_number', 'date', 'contact_id', 'branch_id', 'warehouse_id', 'total_amount');

        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $salesQuery->where('branch_id', $user->branch_id);
            } else {
                $salesQuery->whereRaw('1 = 0');
            }
        }

        return Inertia::render('Sales/Returns/Create', [
            'sales'        => $salesQuery->orderByDesc('id')->limit(50)->get(),
            'selectedSale' => $selectedSale,
        ]);
    }

    /**
     * Store a newly created sale return in storage.
     */
    public function store(StoreSaleReturnRequest $request): RedirectResponse
    {
        $return = $this->saleService->createReturn($request->validated());

        return redirect()->route('sales.returns.show', $return->id)
            ->with('success', "تم تسجيل مرتجع المبيعات بنجاح برقم {$return->return_number}");
    }

    /**
     * Display the specified sale return.
     */
    public function show(Request $request, SaleReturn $saleReturn): Response
    {
        abort_unless($request->user()?->can('sales.returns_list.view'), 403, 'غير مصرح لك بعرض تفاصيل مرتجع المبيعات.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $saleReturn->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بعرض مرتجع تابع لفرع آخر.');
        }

        $saleReturn->load([
            'originalSale:id,order_number,date,total_amount',
            'contact',
            'branch',
            'warehouse',
            'user',
            'payments.paymentMethod:id,name',
            'payments.user:id,name',
            'lines.product.unit',
            'lines.variation',
            'lines.serials.serial',
        ]);

        $activities = [
            [
                'date'   => $saleReturn->created_at?->format('Y-m-d H:i') ?? $saleReturn->date,
                'action' => 'إنشاء المرتجع',
                'user'   => $saleReturn->user?->name ?? 'مدير النظام',
                'notes'  => $saleReturn->notes ?? 'تم إنشاء مرتجع المبيعات بنجاح',
            ],
        ];
        if ($saleReturn->status === 'confirmed') {
            $activities[] = [
                'date'   => $saleReturn->updated_at?->format('Y-m-d H:i') ?? $saleReturn->date,
                'action' => 'تأكيد المرتجع وإعادة المخزون',
                'user'   => $saleReturn->user?->name ?? 'مدير النظام',
                'notes'  => 'تم تأكيد المرتجع واستلام البضاعة في المستودع',
            ];
        }

        return Inertia::render('Sales/Returns/Show', [
            'saleReturn'     => $saleReturn,
            'activities'     => $activities,
            'paymentMethods' => PaymentMethod::where('is_active', true)->select('id', 'name')->get(),
        ]);
    }

    /**
     * تعديل المرتجع (SaleReturn Edit)
     */
    public function update(Request $request, SaleReturn $saleReturn): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('sales.returns_list.view'), 403, 'غير مصرح لك بتعديل المرتجع.');

        if ($user && !$user->can('branches.view_all') && $user->branch_id && $user->branch_id != $saleReturn->branch_id) {
            abort(403, 'غير مصرح لك بتعديل مرتجع تابع لفرع آخر.');
        }

        $data = $request->validate([
            'date'          => 'nullable|date',
            'refund_method' => 'nullable|in:cash,credit,replacement',
            'status'        => 'nullable|in:draft,confirmed,cancelled',
            'notes'         => 'nullable|string|max:1000',
        ]);

        if ($saleReturn->hasLockedZatcaDocument()) {
            abort(422, 'لا يمكن تعديل مرتجع مبيعات مقفل ضريبياً لدى ZATCA.');
        }

        if ($this->isProtectedReturn($saleReturn)) {
            $currentDate = $saleReturn->date instanceof \DateTimeInterface
                ? $saleReturn->date->format('Y-m-d')
                : (string) $saleReturn->date;

            $changesProtectedField = (isset($data['date']) && $data['date'] !== $currentDate)
                || (isset($data['refund_method']) && $data['refund_method'] !== $saleReturn->refund_method)
                || (isset($data['status']) && $data['status'] !== $saleReturn->status);

            if ($changesProtectedField) {
                abort(422, 'لا يمكن تعديل التاريخ أو طريقة الاسترداد أو الحالة لمرتجع مبيعات مؤكد أو مرحّل.');
            }

            if (array_key_exists('notes', $data)) {
                $saleReturn->update(['notes' => $data['notes']]);
            }

            return back()->with('success', 'تم تحديث ملاحظات المرتجع بنجاح.');
        }

        $saleReturn->update(array_filter($data, fn ($val) => $val !== null));

        return back()->with('success', 'تم تعديل بيانات المرتجع بنجاح.');
    }

    /**
     * حذف المرتجع (SaleReturn Delete)
     */
    public function destroy(Request $request, SaleReturn $saleReturn): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('sales.returns_list.view'), 403, 'غير مصرح لك بحذف المرتجع.');

        if ($user && !$user->can('branches.view_all') && $user->branch_id && $user->branch_id != $saleReturn->branch_id) {
            abort(403, 'غير مصرح لك بحذف مرتجع تابع لفرع آخر.');
        }

        if ($saleReturn->hasLockedZatcaDocument() || $this->isProtectedReturn($saleReturn) || $saleReturn->payments()->exists()) {
            abort(422, 'لا يمكن حذف مرتجع مبيعات مؤكد أو مقفل ضريبياً لدى ZATCA أو مرتبط بقيود محاسبية أو حركات مخزون.');
        }

        DB::transaction(function () use ($saleReturn) {
            // حذف الأقساط والأسطر ثم المرتجع
            $saleReturn->payments()->delete();
            $saleReturn->lines()->delete();
            $saleReturn->delete();
        });

        return back()->with('success', 'تم حذف مرتجع المبيعات بنجاح.');
    }

    /**
     * إضافة قسط للمرتجع (Add Return Installment)
     */
    public function storePayment(Request $request, SaleReturn $saleReturn): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->can('sales.returns_list.view'), 403, 'غير مصرح لك بإضافة قسط للمرتجع.');

        if ($user && !$user->can('branches.view_all') && $user->branch_id && $user->branch_id != $saleReturn->branch_id) {
            abort(403, 'غير مصرح لك بإضافة قسط لمرتجع تابع لفرع آخر.');
        }

        $data = $request->validate([
            'amount'            => 'required|numeric|min:0.01',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'date'              => 'required|date',
            'reference'         => 'nullable|string|max:100',
            'notes'             => 'nullable|string|max:500',
        ]);

        try {
            $this->saleService->recordReturnPayment($saleReturn, [
                ...$data,
                'user_id' => Auth::id() ?? $user?->id,
            ]);
        } catch (InvalidArgumentException | MissingAccountException | DomainException $e) {
            if ($request->wantsJson() && ! $request->header('X-Inertia')) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['amount' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'تم تسجيل قسط استرداد المرتجع بنجاح.');
    }

    /**
     * عرض مدفوعات المرتجع كجدول أقساط منفصل (JSON Endpoint)
     */
    public function getPayments(Request $request, SaleReturn $saleReturn): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->can('sales.returns_list.view'), 403, 'غير مصرح لك بعرض أقساط المرتجع.');

        if ($user && !$user->can('branches.view_all') && $user->branch_id && $user->branch_id != $saleReturn->branch_id) {
            abort(403, 'غير مصرح لك بعرض أقساط مرتجع تابع لفرع آخر.');
        }

        $payments = $saleReturn->payments()
            ->with(['paymentMethod:id,name', 'user:id,name'])
            ->latest('id')
            ->get();

        return response()->json([
            'payments'      => $payments,
            'return_number' => $saleReturn->return_number,
            'total_amount'  => (float) $saleReturn->total_amount,
            'paid_amount'   => (float) $saleReturn->paid_amount,
            'due_amount'    => max(0.0, (float) $saleReturn->total_amount - (float) $saleReturn->paid_amount),
        ]);
    }

    /**
     * حذف قسط من أقساط المرتجع
     */
    public function destroyPayment(Request $request, SaleReturnPayment $payment): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('sales.returns_list.view'), 403, 'غير مصرح لك بحذف قسط المرتجع.');

        $saleReturn = $payment->saleReturn;
        if ($user && !$user->can('branches.view_all') && $user->branch_id && $user->branch_id != $saleReturn->branch_id) {
            abort(403, 'غير مصرح لك بحذف قسط لمرتجع تابع لفرع آخر.');
        }

        $this->saleService->deleteReturnPayment($payment);

        return back()->with('success', 'تم حذف قسط المرتجع بنجاح.');
    }

    private function isProtectedReturn(SaleReturn $saleReturn): bool
    {
        if ($saleReturn->status === 'confirmed') {
            return true;
        }

        $hasJournal = JournalEntry::where('journalable_type', 'SaleReturn')
            ->where('journalable_id', $saleReturn->id)
            ->whereIn('status', ['posted', 'reversed'])
            ->exists();

        if ($hasJournal) {
            return true;
        }

        return StockMovement::where('reference_type', 'SaleReturn')
            ->where('reference_id', $saleReturn->id)
            ->exists();
    }
}
