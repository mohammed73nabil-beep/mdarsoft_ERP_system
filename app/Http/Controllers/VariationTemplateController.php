<?php

namespace App\Http\Controllers;

use App\Models\VariationTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VariationTemplateController extends Controller
{
    public function index(Request $request): Response|JsonResponse
    {
        abort_unless($request->user()?->can('products.view'), 403, 'غير مصرح لك بعرض التباينات.');

        $search    = $request->input('search', '');
        $perPage   = (int) $request->input('per_page', 25);
        $sortBy    = $request->input('sort_by', 'id');
        $sortDir   = $request->input('sort_direction', 'desc');

        $allowedSorts = ['id', 'name', 'created_at', 'values_count'];
        if (!in_array($sortBy, $allowedSorts, true)) {
            $sortBy = 'id';
        }
        if (!in_array($sortDir, ['asc', 'desc'], true)) {
            $sortDir = 'desc';
        }

        $query = VariationTemplate::withCount('values');

        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        if ($sortBy === 'values_count') {
            $query->orderBy('values_count', $sortDir);
        } else {
            $query->orderBy($sortBy, $sortDir);
        }

        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 25;
        $templates = $query->with('values')->paginate($perPage)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json($templates);
        }

        return Inertia::render('Products/Variations', [
            'templates' => $templates,
            'filters'   => [
                'search'         => $search,
                'per_page'       => $perPage,
                'sort_by'        => $sortBy,
                'sort_direction' => $sortDir,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()?->can('products.create'), 403, 'غير مصرح لك بإضافة تباينات.');

        $data = $request->validate([
            'name'   => ['required', 'string', 'max:191', 'unique:variation_templates,name'],
            'values' => ['nullable', 'array'],
            'values.*' => ['required', 'string', 'max:191'],
        ]);

        $template = VariationTemplate::create(['name' => $data['name']]);

        if (!empty($data['values'])) {
            $rows = collect($data['values'])
                ->filter(fn ($v) => filled($v))
                ->unique()
                ->map(fn ($v) => ['value' => $v, 'variation_template_id' => $template->id, 'created_at' => now(), 'updated_at' => now()])
                ->values()
                ->toArray();
            \DB::table('variation_template_values')->insert($rows);
        }

        $template->load('values');

        if ($request->wantsJson()) {
            return response()->json(['message' => 'تم إضافة قالب التباين بنجاح.', 'template' => $template], 201);
        }

        return back()->with('success', 'تم إضافة قالب التباين بنجاح.');
    }

    public function update(Request $request, VariationTemplate $variationTemplate): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()?->can('products.edit'), 403, 'غير مصرح لك بتعديل التباينات.');

        $data = $request->validate([
            'name'   => ['required', 'string', 'max:191', "unique:variation_templates,name,{$variationTemplate->id}"],
            'values' => ['nullable', 'array'],
            'values.*' => ['required', 'string', 'max:191'],
        ]);

        $variationTemplate->update(['name' => $data['name']]);

        // Replace all values atomically
        $variationTemplate->values()->delete();

        if (!empty($data['values'])) {
            $rows = collect($data['values'])
                ->filter(fn ($v) => filled($v))
                ->unique()
                ->map(fn ($v) => ['value' => $v, 'variation_template_id' => $variationTemplate->id, 'created_at' => now(), 'updated_at' => now()])
                ->values()
                ->toArray();
            \DB::table('variation_template_values')->insert($rows);
        }

        $variationTemplate->load('values');

        if ($request->wantsJson()) {
            return response()->json(['message' => 'تم تحديث قالب التباين بنجاح.', 'template' => $variationTemplate]);
        }

        return back()->with('success', 'تم تحديث قالب التباين بنجاح.');
    }

    public function destroy(Request $request, VariationTemplate $variationTemplate): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()?->can('products.delete'), 403, 'غير مصرح لك بحذف التباينات.');

        if ($variationTemplate->isUsedInProducts()) {
            $msg = 'لا يمكن حذف قالب تباين مستخدم في منتجات.';
            if ($request->wantsJson()) {
                return response()->json(['message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $variationTemplate->values()->delete();
        $variationTemplate->delete();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'تم حذف قالب التباين بنجاح.']);
        }

        return back()->with('success', 'تم حذف قالب التباين بنجاح.');
    }
}
