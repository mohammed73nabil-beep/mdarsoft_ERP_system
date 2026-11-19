<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuotationRequest;
use App\Http\Requests\UpdateQuotationRequest;
use App\Models\Branch;
use App\Models\Contact;
use App\Models\CostCenter;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Representative;
use App\Models\SellingPriceGroup;
use App\Models\Tax;
use App\Models\Warehouse;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuotationController extends Controller
{
    public function __construct(
        protected SaleService $saleService
    ) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('sales.quotations_list.view'), 403, 'غير مصرح لك بعرض قائمة عروض الأسعار.');

        $user = $request->user();
        $query = Quotation::query()
            ->with([
                'contact:id,name,phone',
                'branch:id,name',
                'user:id,name',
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

        if ($request->filled('contact_id')) {
            $query->where('contact_id', $request->contact_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('quotation_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('contact', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $quotations = $query->orderByDesc('id')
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

        return Inertia::render('Sales/Quotations/Index', [
            'quotations' => $quotations,
            'filters'    => $request->only(['branch_id', 'contact_id', 'status', 'search', 'per_page']),
            'branches'   => $branchesQuery->get(),
            'customers'  => Contact::where('type', 'customer')->orWhere('type', 'both')->select('id', 'name')->get(),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('sales.quotation_create.view'), 403, 'غير مصرح لك بإنشاء عرض سعر.');

        $user = $request->user();
        $branchesQuery = Branch::select('id', 'name');
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $branchesQuery->where('id', $user->branch_id);
            } else {
                $branchesQuery->whereRaw('1 = 0');
            }
        }

        return Inertia::render('Sales/Quotations/Create', [
            'customers'          => Contact::where('type', 'customer')->orWhere('type', 'both')->select('id', 'name', 'phone')->get(),
            'branches'           => $branchesQuery->get(),
            'warehouses'         => Warehouse::select('id', 'name', 'branch_id')->get(),
            'products'           => Product::where('is_active', true)->select('id', 'name', 'sku', 'selling_price', 'unit_id')->with('unit:id,name')->get(),
            'representatives'    => Representative::where('is_active', true)->select('id', 'name')->get(),
            'costCenters'        => CostCenter::where('is_active', true)->select('id', 'name', 'code')->get(),
            'taxes'              => Tax::where('is_active', true)->select('id', 'name', 'rate')->get(),
            'sellingPriceGroups' => SellingPriceGroup::where('is_active', true)->select('id', 'name')->get(),
            'defaultBranchId'    => $user?->branch_id ?? Branch::first()?->id,
        ]);
    }

    public function store(StoreQuotationRequest $request): RedirectResponse
    {
        $quotation = $this->saleService->createQuotation($request->validated());

        return redirect()->route('sales.quotations.index')
            ->with('success', "تم إنشاء عرض السعر بنجاح برقم {$quotation->quotation_number}");
    }

    public function show(Request $request, Quotation $quotation): Response
    {
        abort_unless($request->user()?->can('sales.quotations_list.view'), 403, 'غير مصرح لك بعرض تفاصيل عرض السعر.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $quotation->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بعرض عرض سعر تابع لفرع آخر.');
        }

        $quotation->load([
            'contact',
            'branch',
            'warehouse',
            'user',
            'lines.product.unit',
            'lines.variation',
        ]);

        return Inertia::render('Sales/Quotations/Show', [
            'quotation' => $quotation,
        ]);
    }

    public function edit(Request $request, Quotation $quotation): Response|RedirectResponse
    {
        abort_unless($request->user()?->can('sales.quotation_create.view'), 403, 'غير مصرح لك بتعديل عرض السعر.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $quotation->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بتعديل عرض سعر تابع لفرع آخر.');
        }

        if ($quotation->status === 'accepted') {
            return redirect()->route('sales.quotations.show', $quotation->id)
                ->withErrors(['status' => 'لا يمكن تعديل عرض سعر تم قبوله.']);
        }

        $user = $request->user();
        $branchesQuery = Branch::select('id', 'name');
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $branchesQuery->where('id', $user->branch_id);
            } else {
                $branchesQuery->whereRaw('1 = 0');
            }
        }

        $quotation->load(['lines.product.unit', 'lines.variation']);

        return Inertia::render('Sales/Quotations/Edit', [
            'quotation'  => $quotation,
            'customers'  => Contact::where('type', 'customer')->orWhere('type', 'both')->select('id', 'name', 'phone')->get(),
            'branches'   => $branchesQuery->get(),
            'warehouses' => Warehouse::select('id', 'name', 'branch_id')->get(),
            'products'   => Product::where('is_active', true)->select('id', 'name', 'sku', 'selling_price', 'unit_id')->with('unit:id,name')->get(),
        ]);
    }

    public function update(UpdateQuotationRequest $request, Quotation $quotation): RedirectResponse
    {
        abort_unless($request->user()?->can('sales.quotation_create.view'), 403, 'غير مصرح لك بتعديل عرض السعر.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $quotation->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بتعديل عرض سعر تابع لفرع آخر.');
        }

        if ($quotation->status === 'accepted') {
            return back()->withErrors(['status' => 'لا يمكن تعديل عرض سعر تم قبوله.']);
        }

        try {
            $this->saleService->updateQuotation($quotation, $request->validated());
            return redirect()->route('sales.quotations.index')
                ->with('success', "تم تعديل عرض السعر بنجاح برقم {$quotation->quotation_number}");
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(Request $request, Quotation $quotation): RedirectResponse
    {
        abort_unless($request->user()?->can('sales.quotation_create.view'), 403, 'غير مصرح لك بحذف عرض السعر.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $quotation->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بحذف عرض سعر تابع لفرع آخر.');
        }

        if ($quotation->status === 'accepted') {
            return back()->withErrors(['status' => 'لا يمكن حذف عرض سعر تم قبوله.']);
        }

        try {
            $this->saleService->deleteQuotation($quotation);
            return redirect()->route('sales.quotations.index')
                ->with('success', 'تم حذف عرض السعر بنجاح.');
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function convertToSale(Request $request, Quotation $quotation): RedirectResponse
    {
        abort_unless($request->user()?->can('sales.create.view'), 403, 'غير مصرح لك بتحويل عرض السعر إلى فاتورة بيع.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $quotation->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بتحويل عرض سعر تابع لفرع آخر.');
        }

        if ($quotation->status === 'accepted') {
            return back()->withErrors(['status' => 'لا يمكن تحويل عرض سعر تم قبوله وتحويله مسبقاً.']);
        }

        if ($quotation->status === 'rejected') {
            return back()->withErrors(['status' => 'لا يمكن تحويل عرض سعر مرفوض.']);
        }

        if ($quotation->status === 'expired' || ($quotation->expiry_date && $quotation->expiry_date->isPast())) {
            return back()->withErrors(['status' => 'لا يمكن تحويل عرض سعر منتهي الصلاحية.']);
        }

        try {
            $saleOrder = $this->saleService->convertQuotationToSale($quotation);
            return redirect()->route('sales.show', $saleOrder->id)
                ->with('success', "تم تحويل عرض السعر بنجاح إلى فاتورة بيع برقم {$saleOrder->order_number}");
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function updateStatus(Request $request, Quotation $quotation): RedirectResponse
    {
        abort_unless($request->user()?->can('sales.quotations_list.view'), 403, 'غير مصرح لك بتحديث حالة عرض السعر.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $quotation->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بتحديث حالة عرض سعر تابع لفرع آخر.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:draft,sent,accepted,rejected,expired'],
        ]);

        if ($quotation->status === 'accepted' && $validated['status'] !== 'accepted') {
            return back()->withErrors(['status' => 'لا يمكن تغيير حالة عرض سعر تم قبوله مسبقاً.']);
        }

        $quotation->update(['status' => $validated['status']]);

        return back()->with('success', 'تم تحديث حالة عرض السعر بنجاح.');
    }
}
