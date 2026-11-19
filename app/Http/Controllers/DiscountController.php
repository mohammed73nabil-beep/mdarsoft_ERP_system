<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SellingPriceGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DiscountController extends Controller
{
    /**
     * عرض قائمة الخصومات والعروض الترويجية.
     */
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('sales.discounts.view'), 403, 'غير مصرح لك بعرض الخصومات.');

        $user = $request->user();

        $query = Discount::with([
            'branch:id,name',
            'brand:id,name',
            'category:id,name',
            'product:id,name',
            'sellingPriceGroup:id,name',
        ])->orderBy('priority', 'asc')->orderByDesc('id');

        // Branch isolation: restrict to user branch or global discounts
        if ($user && !$user->can('branches.view_all')) {
            if ($user->branch_id) {
                $query->where(function ($q) use ($user) {
                    $q->whereNull('branch_id')->orWhere('branch_id', $user->branch_id);
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhereHas('brand', fn ($bq) => $bq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $perPage = $request->integer('per_page', 15);
        $discounts = $query->paginate($perPage)->withQueryString();

        return Inertia::render('Sales/Discounts', [
            'discounts'          => $discounts,
            'branches'           => Branch::where('is_active', true)->select('id', 'name')->get(),
            'brands'             => Brand::select('id', 'name')->get(),
            'categories'         => ProductCategory::select('id', 'name')->get(),
            'products'           => Product::select('id', 'name')->limit(150)->get(),
            'sellingPriceGroups' => SellingPriceGroup::where('is_active', true)->select('id', 'name')->get(),
            'filters'            => $request->only(['search', 'per_page']),
        ]);
    }

    /**
     * حفظ خصم جديد.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('sales.discounts.view') || $request->user()?->can('sales.create.view'), 403, 'غير مصرح لك بإضافة خصم.');

        $validated = $request->validate([
            'name'                   => ['required', 'string', 'max:191'],
            'branch_id'              => ['nullable', 'exists:branches,id'],
            'type'                   => ['required', 'in:percentage,fixed'],
            'value'                  => ['required', 'numeric', 'gt:0'],
            'priority'               => ['nullable', 'integer'],
            'brand_id'               => ['nullable', 'exists:brands,id'],
            'category_id'            => ['nullable', 'exists:product_categories,id'],
            'target_id'              => ['nullable', 'exists:products,id'],
            'selling_price_group_id' => ['nullable', 'exists:selling_price_groups,id'],
            'applies_to'             => ['nullable', 'in:all,category,product,customer_group,contact_group'],
            'start_date'             => ['nullable', 'date'],
            'end_date'               => ['nullable', 'date', 'after_or_equal:start_date'],
            'min_amount'             => ['nullable', 'numeric', 'min:0'],
            'is_active'              => ['nullable', 'boolean'],
            'applicable_in_cg'       => ['nullable', 'boolean'],
        ]);

        if (empty($validated['applies_to'])) {
            $validated['applies_to'] = !empty($validated['target_id']) ? 'product' : (!empty($validated['category_id']) ? 'category' : 'all');
        }

        Discount::create($validated);

        return back()->with('success', 'تم إضافة الخصم بنجاح.');
    }

    /**
     * تحديث بيانات الخصم.
     */
    public function update(Request $request, Discount $discount): RedirectResponse
    {
        abort_unless($request->user()?->can('sales.discounts.view') || $request->user()?->can('sales.create.view'), 403, 'غير مصرح لك بتعديل الخصم.');

        $validated = $request->validate([
            'name'                   => ['required', 'string', 'max:191'],
            'branch_id'              => ['nullable', 'exists:branches,id'],
            'type'                   => ['required', 'in:percentage,fixed'],
            'value'                  => ['required', 'numeric', 'gt:0'],
            'priority'               => ['nullable', 'integer'],
            'brand_id'               => ['nullable', 'exists:brands,id'],
            'category_id'            => ['nullable', 'exists:product_categories,id'],
            'target_id'              => ['nullable', 'exists:products,id'],
            'selling_price_group_id' => ['nullable', 'exists:selling_price_groups,id'],
            'applies_to'             => ['nullable', 'in:all,category,product,customer_group,contact_group'],
            'start_date'             => ['nullable', 'date'],
            'end_date'               => ['nullable', 'date', 'after_or_equal:start_date'],
            'min_amount'             => ['nullable', 'numeric', 'min:0'],
            'is_active'              => ['nullable', 'boolean'],
            'applicable_in_cg'       => ['nullable', 'boolean'],
        ]);

        if (empty($validated['applies_to'])) {
            $validated['applies_to'] = !empty($validated['target_id']) ? 'product' : (!empty($validated['category_id']) ? 'category' : 'all');
        }

        $discount->update($validated);

        return back()->with('success', 'تم تحديث بيانات الخصم بنجاح.');
    }

    /**
     * تعطيل الخصومات المحددة (deactivate_selected).
     */
    public function deactivateSelected(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('sales.discounts.view') || $user?->can('sales.create.view'), 403, 'غير مصرح لك بتعطيل الخصومات.');

        $ids = $request->input('selected_ids', []);
        if (empty($ids) || !is_array($ids)) {
            return back()->with('warning', 'لم يتم تحديد أي خصومات.');
        }

        // عزل الفروع: لا يمكن لمستخدم فرع تعطيل خصومات تابعة لفرع آخر
        if ($user && !$user->can('branches.view_all') && $user->branch_id) {
            $otherBranchExists = Discount::whereIn('id', $ids)
                ->whereNotNull('branch_id')
                ->where('branch_id', '!=', $user->branch_id)
                ->exists();
            if ($otherBranchExists) {
                abort(403, 'غير مصرح لك بتعطيل خصومات تابعة لفرع آخر.');
            }
        }

        Discount::whereIn('id', $ids)->update(['is_active' => false]);
        return back()->with('success', 'تم تعطيل الخصومات المحددة بنجاح.');
    }

    /**
     * حذف الخصم.
     */
    public function destroy(Request $request, Discount $discount): RedirectResponse
    {
        abort_unless($request->user()?->can('sales.discounts.view') || $request->user()?->can('sales.create.view'), 403, 'غير مصرح لك بحذف الخصم.');

        $discount->delete();

        return back()->with('success', 'تم حذف الخصم بنجاح.');
    }
}
