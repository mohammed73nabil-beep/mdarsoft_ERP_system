<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleDraftRequest;
use App\Http\Requests\UpdateSaleDraftRequest;
use App\Models\Branch;
use App\Models\Contact;
use App\Models\CostCenter;
use App\Models\Product;
use App\Models\Representative;
use App\Models\SaleDraft;
use App\Models\SellingPriceGroup;
use App\Models\Tax;
use App\Models\Warehouse;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SaleDraftController extends Controller
{
    public function __construct(
        protected SaleService $saleService
    ) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('sales.drafts_list.view'), 403, 'غير مصرح لك بعرض قائمة المسودات.');

        $user = $request->user();
        $query = SaleDraft::query()
            ->with([
                'contact:id,name,phone',
                'branch:id,name',
                'warehouse:id,name',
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

        if ($request->filled('start_date')) {
            $query->whereDate('date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('date', '<=', $request->end_date);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('draft_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('contact', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $drafts = $query->orderByDesc('id')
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

        return Inertia::render('Sales/Drafts/Index', [
            'drafts'    => $drafts,
            'filters'   => $request->only(['search', 'branch_id', 'contact_id', 'start_date', 'end_date', 'per_page']),
            'branches'  => $branchesQuery->get(),
            'customers' => Contact::where('type', 'customer')->orWhere('type', 'both')->select('id', 'name')->get(),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('sales.draft_create.view'), 403, 'غير مصرح لك بإضافة مسودة بيع.');

        $user = $request->user();
        $branchesQuery = Branch::select('id', 'name');
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $branchesQuery->where('id', $user->branch_id);
            } else {
                $branchesQuery->whereRaw('1 = 0');
            }
        }

        return Inertia::render('Sales/Drafts/Create', [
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

    public function store(StoreSaleDraftRequest $request): RedirectResponse
    {
        $draft = $this->saleService->createDraft($request->validated());

        return redirect()->route('sales.drafts.index')
            ->with('success', "تم حفظ مسودة البيع بنجاح برقم {$draft->draft_number}");
    }

    public function show(Request $request, SaleDraft $draft): Response
    {
        abort_unless($request->user()?->can('sales.drafts_list.view'), 403, 'غير مصرح لك بعرض تفاصيل مسودة البيع.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $draft->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بعرض مسودة تابعة لفرع آخر.');
        }

        $draft->load([
            'contact',
            'branch',
            'warehouse',
            'user',
            'lines.product.unit',
            'lines.variation',
        ]);

        return Inertia::render('Sales/Drafts/Show', [
            'draft' => $draft,
        ]);
    }

    public function edit(Request $request, SaleDraft $draft): Response
    {
        abort_unless($request->user()?->can('sales.draft_create.view'), 403, 'غير مصرح لك بتعديل مسودة البيع.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $draft->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بتعديل مسودة تابعة لفرع آخر.');
        }

        $branchesQuery = Branch::select('id', 'name');
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $branchesQuery->where('id', $user->branch_id);
            } else {
                $branchesQuery->whereRaw('1 = 0');
            }
        }

        $draft->load(['lines.product.unit', 'lines.variation']);

        return Inertia::render('Sales/Drafts/Edit', [
            'draft'      => $draft,
            'customers'  => Contact::where('type', 'customer')->orWhere('type', 'both')->select('id', 'name', 'phone')->get(),
            'branches'   => $branchesQuery->get(),
            'warehouses' => Warehouse::select('id', 'name', 'branch_id')->get(),
            'products'   => Product::where('is_active', true)->select('id', 'name', 'sku', 'selling_price', 'unit_id')->with('unit:id,name')->get(),
        ]);
    }

    public function update(UpdateSaleDraftRequest $request, SaleDraft $draft): RedirectResponse
    {
        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $draft->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بتعديل مسودة تابعة لفرع آخر.');
        }

        try {
            $this->saleService->updateDraft($draft, $request->validated());

            return redirect()->route('sales.drafts.index')
                ->with('success', "تم تعديل مسودة البيع بنجاح برقم {$draft->draft_number}");
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(Request $request, SaleDraft $draft): RedirectResponse
    {
        abort_unless($request->user()?->can('sales.draft_create.view'), 403, 'غير مصرح لك بحذف مسودة البيع.');

        $user = $request->user();
        if ($user && !$user->can('branches.view_all') && (!$user->branch_id || $draft->branch_id !== $user->branch_id)) {
            abort(403, 'غير مصرح لك بحذف مسودة تابعة لفرع آخر.');
        }

        $draft->delete();

        return back()->with('success', 'تم حذف مسودة البيع بنجاح.');
    }
}
