<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactGroupRequest;
use App\Models\ContactGroup;
use App\Models\SellingPriceGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContactGroupController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('contacts.customer_groups.view') ||
            $user?->can('contacts.view'),
            403,
            'غير مصرح لك بعرض مجموعات جهات التعامل.'
        );

        $query = ContactGroup::query()
            ->with(['sellingPriceGroup:id,name'])
            ->withCount('contacts');

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        $perPage = (int) $request->input('per_page', 15);
        if (! in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $groups = $query->orderBy('name')->paginate($perPage)->withQueryString();
        $sellingPriceGroups = SellingPriceGroup::where('is_active', true)->select('id', 'name')->orderBy('name')->get();

        $isAdmin = $user?->hasRole('admin') || $user?->hasRole('مدير النظام');

        return Inertia::render('Contacts/Groups/Index', [
            'groups'             => $groups,
            'sellingPriceGroups' => $sellingPriceGroups,
            'filters'            => $request->only(['search', 'type', 'per_page']),
            'can'                => [
                'manage' => $isAdmin || (bool) $user?->can('contacts.customer_groups.view'),
                'delete' => $isAdmin || (bool) $user?->can('contacts.customer_groups.delete'),
            ],
        ]);
    }

    public function store(StoreContactGroupRequest $request): RedirectResponse
    {
        ContactGroup::create($request->validated());

        return back()->with('success', 'تم إنشاء مجموعة جهات التعامل بنجاح.');
    }

    public function update(StoreContactGroupRequest $request, ContactGroup $group): RedirectResponse
    {
        $group->update($request->validated());

        return back()->with('success', 'تم تحديث مجموعة جهات التعامل بنجاح.');
    }

    public function destroy(Request $request, ContactGroup $group): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->hasRole('admin') ||
            $user?->hasRole('مدير النظام') ||
            $user?->can('contacts.customer_groups.delete'),
            403,
            'غير مصرح لك بحذف مجموعة جهات التعامل.'
        );

        if ($group->contacts()->exists()) {
            return back()->withErrors([
                'group' => 'لا يمكن حذف المجموعة لأنها تحتوي على جهات تعامل مرتبطة بها.',
            ]);
        }

        $group->delete();

        return back()->with('success', 'تم حذف مجموعة جهات التعامل بنجاح.');
    }
}
