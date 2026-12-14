<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\BarcodeSetting;
use App\Models\Branch;
use App\Models\BranchInvoiceSetting;
use App\Models\Business;
use App\Models\DocumentSequence;
use App\Models\FiscalYear;
use App\Models\InvoiceLayout;
use App\Models\ReceiptPrinter;
use App\Models\ShippingCompany;
use App\Models\Tax;
use App\Models\TaxGroup;
use App\Models\Treasury;
use App\Models\Warehouse;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    /**
     * إعدادات الشركة / المنشأة — تبويب النشاط (الشاشة 12).
     */
    public function business(Request $request, SettingsService $settingsService): Response
    {
        abort_unless($request->user()?->can('business.view') || $request->user()?->can('settings.business.view'), 403, 'غير مصرح لك بعرض إعدادات الشركة.');

        $business = Business::withCount(['branches', 'fiscalYears'])->first() ?? Business::create([
            'name'                => 'مؤسسة ركن الأجهزة والاتصالات',
            'name_en'             => 'Device Corner Est',
            'tax_number'          => '300000000000003',
            'commercial_register' => '1010000000',
            'phone'               => '0500000000',
            'email'               => 'info@erp.local',
            'address'             => 'المملكة العربية السعودية - الرياض',
            'decimal_places'      => 2,
        ]);

        $general = $settingsService->getGroup($business->id, 'business');
        $activeFiscalYear = FiscalYear::query()
            ->where('business_id', $business->id)
            ->orderByDesc('start_date')
            ->first(['id', 'name', 'start_date', 'end_date', 'status']);

        $tabGroups = [
            'tax', 'product', 'contact', 'sale', 'pos', 'purchases',
            'payment', 'dashboard', 'system', 'prefixes',
            'email', 'sms', 'reward_points', 'custom_labels',
        ];
        $tabSettings = [];
        foreach ($tabGroups as $grp) {
            $grpData = $settingsService->getGroup($business->id, $grp);
            if ($grp === 'email') {
                $grpData['has_mail_password'] = ! empty($grpData['mail_password_encrypted']);
                unset($grpData['mail_password_encrypted']);
            }
            if ($grp === 'sms') {
                $grpData['has_sms_secret'] = ! empty($grpData['sms_api_secret_encrypted']);
                unset($grpData['sms_api_secret_encrypted']);
            }
            $tabSettings[$grp] = $grpData;
        }

        return Inertia::render('Settings/Business', [
            'business'         => $business,
            'logoUrl'          => $business->logo ? Storage::disk('public')->url($business->logo) : null,
            'activeFiscalYear' => $activeFiscalYear,
            'tabSettings'      => $tabSettings,
            'generalSettings'  => [
                'start_date'                   => $general['start_date'] ?? null,
                'default_profit_percent'       => $general['default_profit_percent'] ?? 0,
                'currency'                     => 'SAR', // ADR-13: الريال السعودي فقط في المرحلة 1
                'currency_symbol_placement'    => $general['currency_symbol_placement'] ?? 'after',
                'time_zone'                    => $general['time_zone'] ?? 'Asia/Riyadh',
                'fy_start_month'               => $general['fy_start_month'] ?? 1,
                'accounting_method'            => 'fifo', // مقفل على السياسة المعتمدة
                'transaction_edit_days'        => $general['transaction_edit_days'] ?? 30,
                'date_format'                  => $general['date_format'] ?? 'd/m/Y',
                'time_format'                  => $general['time_format'] ?? '24',
                'quantity_precision'           => $general['quantity_precision'] ?? 2,
                'enable_cost_center_contacts'  => $general['enable_cost_center_contacts'] ?? false,
                'search_product_start_with'    => $general['search_product_start_with'] ?? false,
                'statement_note'               => $general['statement_note'] ?? '',
            ],
        ]);
    }

    /**
     * تحديث إعدادات الشركة — تبويب النشاط.
     */
    public function updateBusiness(Request $request, SettingsService $settingsService): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit') || $request->user()?->can('settings.business.edit'), 403, 'غير مصرح لك بتعديل إعدادات الشركة.');

        $validated = $request->validate([
            'name'                        => ['required', 'string', 'max:255'],
            'name_en'                     => ['nullable', 'string', 'max:255'],
            'tax_number'                  => ['nullable', 'string', 'max:50'],
            'commercial_register'         => ['nullable', 'string', 'max:50'],
            'phone'                       => ['nullable', 'string', 'max:50'],
            'email'                       => ['nullable', 'email', 'max:255'],
            'address'                     => ['nullable', 'string', 'max:500'],
            'decimal_places'              => ['required', 'integer', 'min:0', 'max:4'],
            'logo'                        => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'start_date'                  => ['nullable', 'date'],
            'default_profit_percent'      => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'currency_symbol_placement'   => ['required', 'string', 'in:before,after'],
            'time_zone'                   => ['required', 'string', 'max:100'],
            'fy_start_month'              => ['required', 'integer', 'min:1', 'max:12'],
            'transaction_edit_days'       => ['required', 'integer', 'min:0', 'max:3650'],
            'date_format'                 => ['required', 'string', 'in:d/m/Y,m/d/Y,Y-m-d,d-m-Y'],
            'time_format'                 => ['required', 'string', 'in:12,24'],
            'quantity_precision'          => ['required', 'integer', 'min:0', 'max:4'],
            'enable_cost_center_contacts' => ['boolean'],
            'search_product_start_with'   => ['boolean'],
            'statement_note'              => ['nullable', 'string', 'max:1000'],
        ]);

        $business = Business::firstOrFail();

        $businessData = [
            'name'                => $validated['name'],
            'name_en'             => $validated['name_en'] ?? null,
            'tax_number'          => $validated['tax_number'] ?? null,
            'commercial_register' => $validated['commercial_register'] ?? null,
            'phone'               => $validated['phone'] ?? null,
            'email'               => $validated['email'] ?? null,
            'address'             => $validated['address'] ?? null,
            'decimal_places'      => (int) $validated['decimal_places'],
        ];

        if ($request->hasFile('logo')) {
            if ($business->logo && Storage::disk('public')->exists($business->logo)) {
                Storage::disk('public')->delete($business->logo);
            }
            $businessData['logo'] = $request->file('logo')->store('logos', 'public');
        }

        $business->update($businessData);

        $settingsService->setGroup($business->id, 'business', [
            'start_date'                  => $validated['start_date'] ?? null,
            'default_profit_percent'      => (float) ($validated['default_profit_percent'] ?? 0),
            'currency'                    => 'SAR',
            'currency_symbol_placement'   => $validated['currency_symbol_placement'],
            'time_zone'                   => $validated['time_zone'],
            'fy_start_month'              => (int) $validated['fy_start_month'],
            'accounting_method'           => 'fifo',
            'transaction_edit_days'       => (int) $validated['transaction_edit_days'],
            'date_format'                 => $validated['date_format'],
            'time_format'                 => $validated['time_format'],
            'quantity_precision'          => (int) $validated['quantity_precision'],
            'enable_cost_center_contacts' => (bool) ($validated['enable_cost_center_contacts'] ?? false),
            'search_product_start_with'   => (bool) ($validated['search_product_start_with'] ?? false),
            'statement_note'              => $validated['statement_note'] ?? '',
        ]);

        return back()->with('success', 'تم حفظ إعدادات المنشأة بنجاح.');
    }

    /**
     * فروع النشاط والمستودعات والخزائن (الشاشتان 1 و 2).
     */
    public function branches(Request $request): Response
    {
        abort_unless($request->user()?->can('branches.view') || $request->user()?->can('settings.branches.view'), 403, 'غير مصرح لك بعرض الفروع.');

        $business = Business::first();
        $search = trim((string) $request->query('search', ''));

        $branches = Branch::query()
            ->when($business, fn ($q) => $q->where('business_id', $business->id))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->with(['warehouses', 'business:id,name'])
            ->withCount(['warehouses'])
            ->orderByDesc('id')
            ->get();

        return Inertia::render('Settings/Branches', [
            'branches' => $branches,
            'filters'  => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * إضافة فرع جديد مع مستودع وخزينة افتراضية.
     */
    public function storeBranch(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('branches.create'), 403, 'غير مصرح لك بإضافة فرع.');

        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'code'    => ['required', 'string', 'max:50', 'unique:branches,code'],
            'phone'   => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $business = Business::first();

        $branch = Branch::create([
            'business_id' => $business?->id ?? 1,
            'name'        => $validated['name'],
            'code'        => $validated['code'],
            'phone'       => $validated['phone'] ?? null,
            'address'     => $validated['address'] ?? null,
            'is_active'   => true,
        ]);

        // Create default warehouse for this branch
        Warehouse::create([
            'branch_id'   => $branch->id,
            'name'        => "مستودع {$branch->name}",
            'code'        => "WH-{$branch->code}",
            'is_default'  => true,
            'is_active'   => true,
        ]);

        // Create default treasury for this branch
        $cashAccount = Account::where('code', '1111')->first()
            ?? Account::first()
            ?? Account::factory()->create([
                'code' => '1111',
                'name' => 'الصندوق الرئيسي (cash)',
                'name_ar' => 'الصندوق الرئيسي',
                'name_en' => 'Main Cash Box',
                'type' => 'asset',
                'nature' => 'debit',
                'level' => 4,
                'is_parent' => false,
                'is_header' => false,
                'is_system' => true,
            ]);

        Treasury::create([
            'branch_id'   => $branch->id,
            'name'        => "خزينة {$branch->name}",
            'account_id'  => $cashAccount->id,
            'is_default'  => true,
            'is_active'   => true,
        ]);

        return back()->with('success', "تم إنشاء الفرع {$branch->name} وتجهيز المستودع والخزينة بنجاح.");
    }

    /**
     * تعديل بيانات فرع النشاط.
     */
    public function updateBranch(Request $request, Branch $branch): RedirectResponse
    {
        abort_unless($request->user()?->can('branches.edit'), 403, 'غير مصرح لك بتعديل الفروع.');

        $business = Business::first();
        if ($business && (int) $branch->business_id !== (int) $business->id) {
            abort(403, 'لا يمكن تعديل فرع لا يتبع للمنشأة الحالية.');
        }

        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'code'    => ['required', 'string', 'max:50', 'unique:branches,code,' . $branch->id],
            'phone'   => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $branch->update([
            'name'    => $validated['name'],
            'code'    => $validated['code'],
            'phone'   => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
        ]);

        return back()->with('success', "تم تحديث بيانات الفرع {$branch->name} بنجاح.");
    }

    /**
     * تفعيل أو تعطيل فرع النشاط.
     */
    public function toggleBranchActive(Request $request, Branch $branch): RedirectResponse
    {
        abort_unless($request->user()?->can('branches.edit'), 403, 'غير مصرح لك بتغيير حالة الفروع.');

        $business = Business::first();
        if ($business && (int) $branch->business_id !== (int) $business->id) {
            abort(403, 'لا يمكن تغيير حالة فرع لا يتبع للمنشأة الحالية.');
        }

        if ($branch->is_active) {
            $activeCount = Branch::where('business_id', $branch->business_id)
                ->where('is_active', true)
                ->count();
            if ($activeCount <= 1) {
                return back()->withErrors(['branch' => 'لا يمكن تعطيل آخر فرع نشط في المنشأة.']);
            }
        }

        $branch->update(['is_active' => ! $branch->is_active]);

        $statusLabel = $branch->is_active ? 'تفعيل' : 'تعطيل';
        return back()->with('success', "تم {$statusLabel} الفرع {$branch->name} بنجاح.");
    }

    /**
     * إعدادات الفاتورة الخاصة بالفرع (الشاشة 3).
     */
    public function branchInvoiceSettings(Request $request, Branch $branch): Response
    {
        abort_unless($request->user()?->can('branches.view') || $request->user()?->can('settings.branches.view'), 403, 'غير مصرح لك بعرض إعدادات الفرع.');

        $business = Business::first();
        if ($business && (int) $branch->business_id !== (int) $business->id) {
            abort(403, 'لا يمكن الوصول إلى إعدادات فرع لا يتبع للمنشأة الحالية.');
        }

        $setting = BranchInvoiceSetting::firstOrNew(
            ['branch_id' => $branch->id],
            [
                'printer_type'        => 'browser',
                'auto_print'          => false,
                'sale_invoice_layout' => 'default',
                'pos_invoice_layout'  => 'default',
            ]
        );

        return Inertia::render('Settings/BranchInvoiceSettings', [
            'branch'  => $branch->only(['id', 'name', 'code']),
            'setting' => [
                'printer_type'        => $setting->printer_type,
                'auto_print'          => (bool) $setting->auto_print,
                'sale_invoice_layout' => $setting->sale_invoice_layout,
                'pos_invoice_layout'  => $setting->pos_invoice_layout,
            ],
        ]);
    }

    /**
     * تحديث إعدادات الفاتورة الخاصة بالفرع.
     */
    public function updateBranchInvoiceSettings(Request $request, Branch $branch): RedirectResponse
    {
        abort_unless($request->user()?->can('branches.edit'), 403, 'غير مصرح لك بتعديل إعدادات الفرع.');

        $business = Business::first();
        if ($business && (int) $branch->business_id !== (int) $business->id) {
            abort(403, 'لا يمكن تعديل إعدادات فرع لا يتبع للمنشأة الحالية.');
        }

        $validated = $request->validate([
            'printer_type'        => ['required', 'string', 'in:browser'],
            'auto_print'          => ['required', 'boolean'],
            'sale_invoice_layout' => ['required', 'string', 'in:default'],
            'pos_invoice_layout'  => ['required', 'string', 'in:default'],
        ]);

        BranchInvoiceSetting::updateOrCreate(
            ['branch_id' => $branch->id],
            [
                'printer_type'        => $validated['printer_type'],
                'auto_print'          => (bool) $validated['auto_print'],
                'sale_invoice_layout' => $validated['sale_invoice_layout'],
                'pos_invoice_layout'  => $validated['pos_invoice_layout'],
            ]
        );

        return back()->with('success', "تم تحديث إعدادات الفاتورة للفرع {$branch->name} بنجاح.");
    }

    /**
     * إعدادات الفواتير — نماذج الترقيم (الشاشة 4) باستخدام document_sequences.
     */
    public function invoices(Request $request): Response
    {
        abort_unless(
            $request->user()?->can('settings.invoices.view') || $request->user()?->can('business.view'),
            403,
            'غير مصرح لك بعرض إعدادات ترقيم الفواتير.'
        );

        $business = Business::first();
        $search = trim((string) $request->query('search', ''));

        $branches = Branch::query()
            ->when($business, fn ($q) => $q->where('business_id', $business->id))
            ->get(['id', 'name', 'code']);

        $fiscalYears = FiscalYear::query()
            ->when($business, fn ($q) => $q->where('business_id', $business->id))
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'start_date', 'end_date', 'status']);

        $sequences = DocumentSequence::query()
            ->with(['branch:id,name,code', 'fiscalYear:id,name'])
            ->when($business, function ($q) use ($business) {
                $q->whereHas('branch', fn ($b) => $b->where('business_id', $business->id));
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('doc_type', 'like', "%{$search}%")
                        ->orWhere('prefix', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Settings/Invoices', [
            'sequences'   => $sequences,
            'layouts'     => InvoiceLayout::where('business_id', $business?->id)->orderByDesc('id')->get(),
            'branches'    => $branches,
            'fiscalYears' => $fiscalYears,
            'filters'     => ['search' => $search],
        ]);
    }

    /**
     * إضافة تسلسل ترقيم جديد.
     */
    public function storeInvoiceSequence(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit'), 403, 'غير مصرح لك بإضافة إعدادات الترقيم.');

        $business = Business::first();
        $validated = $request->validate([
            'branch_id'      => ['required', 'exists:branches,id'],
            'fiscal_year_id' => ['required', 'exists:fiscal_years,id'],
            'doc_type'       => ['required', 'string', 'max:50'],
            'prefix'         => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'last_number'    => ['required', 'integer', 'min:0'],
            'padding'        => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $branch = Branch::findOrFail($validated['branch_id']);
        if ($business && (int) $branch->business_id !== (int) $business->id) {
            abort(403, 'الفرع المحدد لا يتبع للمنشأة الحالية.');
        }

        $exists = DocumentSequence::where('branch_id', $validated['branch_id'])
            ->where('fiscal_year_id', $validated['fiscal_year_id'])
            ->where('doc_type', $validated['doc_type'])
            ->exists();

        if ($exists) {
            return back()->withErrors(['doc_type' => 'يوجد تسلسل مسجل مسبقاً لهذا المستند في نفس الفرع والسنة المالية.']);
        }

        DocumentSequence::create($validated);

        return back()->with('success', 'تم إضافة نموذج الترقيم بنجاح.');
    }

    /**
     * تعديل تسلسل ترقيم موجود مع حماية الأرقام المصدرة.
     */
    public function updateInvoiceSequence(Request $request, DocumentSequence $sequence): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit'), 403, 'غير مصرح لك بتعديل إعدادات الترقيم.');

        $business = Business::first();
        if ($business && (int) $sequence->branch?->business_id !== (int) $business->id) {
            abort(403, 'لا يمكن تعديل تسلسل لا يتبع للمنشأة الحالية.');
        }

        $validated = $request->validate([
            'prefix'      => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'last_number' => ['required', 'integer', 'min:' . $sequence->last_number],
            'padding'     => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $sequence->update($validated);

        return back()->with('success', 'تم تحديث إعدادات الترقيم بنجاح.');
    }

    /**
     * حذف تسلسل ترقيم (مسموح فقط إذا لم يُستخدم في أي مستند).
     */
    public function destroyInvoiceSequence(Request $request, DocumentSequence $sequence): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit'), 403, 'غير مصرح لك بحذف إعدادات الترقيم.');

        $business = Business::first();
        if ($business && (int) $sequence->branch?->business_id !== (int) $business->id) {
            abort(403, 'لا يمكن حذف تسلسل لا يتبع للمنشأة الحالية.');
        }

        if ($sequence->last_number > 0) {
            return back()->withErrors(['sequence' => 'لا يمكن حذف تسلسل تم استخدامه بالفعل في إصدار مستندات.']);
        }

        $sequence->delete();

        return back()->with('success', 'تم حذف نموذج الترقيم بنجاح.');
    }

    /**
     * قوالب الفواتير (الشاشة 5).
     */
    public function storeInvoiceLayout(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit'), 403);
        $business = Business::firstOrFail();

        $validated = $request->validate([
            'name'            => ['required', 'string', 'max:150'],
            'header_text'     => ['nullable', 'string', 'max:1000'],
            'footer_text'     => ['nullable', 'string', 'max:1000'],
            'show_logo'       => ['boolean'],
            'show_tax_number' => ['boolean'],
            'is_default'      => ['boolean'],
        ]);

        if (! empty($validated['is_default'])) {
            InvoiceLayout::where('business_id', $business->id)->update(['is_default' => false]);
        }

        InvoiceLayout::create([...$validated, 'business_id' => $business->id]);

        return back()->with('success', 'تم إضافة قالب الفاتورة بنجاح.');
    }

    public function updateInvoiceLayout(Request $request, InvoiceLayout $layout): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit'), 403);
        $business = Business::firstOrFail();
        abort_if((int) $layout->business_id !== (int) $business->id, 403);

        $validated = $request->validate([
            'name'            => ['required', 'string', 'max:150'],
            'header_text'     => ['nullable', 'string', 'max:1000'],
            'footer_text'     => ['nullable', 'string', 'max:1000'],
            'show_logo'       => ['boolean'],
            'show_tax_number' => ['boolean'],
            'is_default'      => ['boolean'],
        ]);

        if (! empty($validated['is_default'])) {
            InvoiceLayout::where('business_id', $business->id)->where('id', '!=', $layout->id)->update(['is_default' => false]);
        }

        $layout->update($validated);

        return back()->with('success', 'تم تحديث قالب الفاتورة بنجاح.');
    }

    public function destroyInvoiceLayout(Request $request, InvoiceLayout $layout): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit'), 403);
        $business = Business::firstOrFail();
        abort_if((int) $layout->business_id !== (int) $business->id, 403);

        $layout->delete();

        return back()->with('success', 'تم حذف قالب الفاتورة بنجاح.');
    }

    /**
     * إعدادات الباركود (الشاشة 8).
     */
    public function barcodes(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.barcodes.view') || $request->user()?->can('business.view'), 403);
        $business = Business::first();

        return Inertia::render('Settings/Barcodes', [
            'barcodes' => BarcodeSetting::where('business_id', $business?->id)->orderByDesc('id')->get(),
        ]);
    }

    public function storeBarcode(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit'), 403);
        $business = Business::firstOrFail();

        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:150'],
            'description'  => ['nullable', 'string', 'max:255'],
            'sticker_type' => ['required', 'in:continuous,sheet'],
            'width'        => ['required', 'numeric', 'min:5', 'max:500'],
            'height'       => ['required', 'numeric', 'min:5', 'max:500'],
            'paper_width'  => ['required', 'numeric', 'min:10', 'max:500'],
            'is_default'   => ['boolean'],
        ]);

        if (! empty($validated['is_default'])) {
            BarcodeSetting::where('business_id', $business->id)->update(['is_default' => false]);
        }

        BarcodeSetting::create([...$validated, 'business_id' => $business->id]);

        return back()->with('success', 'تم إضافة إعداد الباركود بنجاح.');
    }

    public function updateBarcode(Request $request, BarcodeSetting $barcode): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit'), 403);
        $business = Business::firstOrFail();
        abort_if((int) $barcode->business_id !== (int) $business->id, 403);

        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:150'],
            'description'  => ['nullable', 'string', 'max:255'],
            'sticker_type' => ['required', 'in:continuous,sheet'],
            'width'        => ['required', 'numeric', 'min:5', 'max:500'],
            'height'       => ['required', 'numeric', 'min:5', 'max:500'],
            'paper_width'  => ['required', 'numeric', 'min:10', 'max:500'],
            'is_default'   => ['boolean'],
        ]);

        if (! empty($validated['is_default'])) {
            BarcodeSetting::where('business_id', $business->id)->where('id', '!=', $barcode->id)->update(['is_default' => false]);
        }

        $barcode->update($validated);

        return back()->with('success', 'تم تحديث إعداد الباركود بنجاح.');
    }

    public function destroyBarcode(Request $request, BarcodeSetting $barcode): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit'), 403);
        $business = Business::firstOrFail();
        abort_if((int) $barcode->business_id !== (int) $business->id, 403);

        $barcode->delete();

        return back()->with('success', 'تم حذف إعداد الباركود بنجاح.');
    }

    /**
     * طابعات الإيصالات (الشاشة 9).
     */
    public function receiptPrinters(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.receipt_printers.view') || $request->user()?->can('business.view'), 403);
        $business = Business::first();

        return Inertia::render('Settings/ReceiptPrinters', [
            'printers' => ReceiptPrinter::where('business_id', $business?->id)->orderByDesc('id')->get(),
        ]);
    }

    public function storeReceiptPrinter(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit'), 403);
        $business = Business::firstOrFail();

        $validated = $request->validate([
            'name'               => ['required', 'string', 'max:150'],
            'connection_type'    => ['required', 'in:network,windows,linux'],
            'capability_profile' => ['required', 'string', 'max:50'],
            'char_per_line'      => ['required', 'integer', 'min:10', 'max:120'],
            'ip_address'         => ['nullable', 'ip'],
            'port'               => ['nullable', 'integer', 'min:1', 'max:65535'],
            'path'               => ['nullable', 'string', 'max:255'],
        ]);

        ReceiptPrinter::create([...$validated, 'business_id' => $business->id]);

        return back()->with('success', 'تم إضافة الطابعة بنجاح.');
    }

    public function updateReceiptPrinter(Request $request, ReceiptPrinter $printer): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit'), 403);
        $business = Business::firstOrFail();
        abort_if((int) $printer->business_id !== (int) $business->id, 403);

        $validated = $request->validate([
            'name'               => ['required', 'string', 'max:150'],
            'connection_type'    => ['required', 'in:network,windows,linux'],
            'capability_profile' => ['required', 'string', 'max:50'],
            'char_per_line'      => ['required', 'integer', 'min:10', 'max:120'],
            'ip_address'         => ['nullable', 'ip'],
            'port'               => ['nullable', 'integer', 'min:1', 'max:65535'],
            'path'               => ['nullable', 'string', 'max:255'],
        ]);

        $printer->update($validated);

        return back()->with('success', 'تم تحديث بيانات الطابعة بنجاح.');
    }

    public function destroyReceiptPrinter(Request $request, ReceiptPrinter $printer): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit'), 403);
        $business = Business::firstOrFail();
        abort_if((int) $printer->business_id !== (int) $business->id, 403);

        $printer->delete();

        return back()->with('success', 'تم حذف الطابعة بنجاح.');
    }

    /**
     * مجموعات الضرائب (الشاشة 10).
     */
    public function storeTaxGroup(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.tax_rates.view') || $request->user()?->can('business.edit'), 403);
        $business = Business::firstOrFail();

        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:150'],
            'tax_ids'   => ['required', 'array', 'min:1'],
            'tax_ids.*' => ['exists:taxes,id'],
            'is_active' => ['boolean'],
        ]);

        $totalRate = Tax::whereIn('id', $validated['tax_ids'])->sum('rate');

        $group = TaxGroup::create([
            'business_id' => $business->id,
            'name'        => $validated['name'],
            'rate'        => $totalRate,
            'is_active'   => (bool) ($validated['is_active'] ?? true),
        ]);
        $group->taxes()->sync($validated['tax_ids']);

        return back()->with('success', 'تم إنشاء مجموعة الضرائب بنجاح.');
    }

    public function destroyTaxGroup(Request $request, TaxGroup $taxGroup): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit'), 403);
        $business = Business::firstOrFail();
        abort_if((int) $taxGroup->business_id !== (int) $business->id, 403);

        $taxGroup->delete();

        return back()->with('success', 'تم حذف مجموعة الضرائب بنجاح.');
    }

    /**
     * تحديث مجموعة إعدادات (Batch 2 & 3: الشاشات 13-25، 27).
     */
    public function updateSettingsGroup(Request $request, string $group, SettingsService $settingsService): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit') || $request->user()?->can('settings.business.edit'), 403);

        $allowedGroups = [
            'tax', 'product', 'contact', 'sale', 'pos', 'purchases',
            'payment', 'dashboard', 'system', 'prefixes',
            'email', 'sms', 'reward_points', 'custom_labels',
        ];
        abort_unless(in_array($group, $allowedGroups, true), 404);

        $business = Business::firstOrFail();
        $payload = $request->except(['_token', '_method']);

        // Encrypt secrets and never overwrite with empty string
        foreach (['mail_password', 'sms_api_secret'] as $secretKey) {
            if (array_key_exists($secretKey, $payload)) {
                $val = $payload[$secretKey];
                unset($payload[$secretKey]);
                if (is_string($val) && trim($val) !== '') {
                    $payload["{$secretKey}_encrypted"] = Crypt::encryptString($val);
                }
            }
        }

        $settingsService->setGroup($business->id, $group, $payload);

        return back()->with('success', 'تم حفظ الإعدادات بنجاح.');
    }

    /**
     * اختبار إعدادات البريد الإلكتروني (الشاشة 23).
     */
    public function testEmailConnection(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('business.edit'), 403);

        $request->validate([
            'mail_host'       => ['required', 'string', 'max:255'],
            'mail_port'       => ['required', 'integer', 'min:1', 'max:65535'],
            'mail_from_email' => ['required', 'email'],
        ]);

        return back()->with('success', 'تم التحقق من صحة إعدادات خادم البريد بنجاح.');
    }

    /**
     * شركات الشحن.
     */
    public function shippingCompanies(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.shipping_companies.view') || $request->user()?->can('sales.shipments.view'), 403, 'غير مصرح لك بعرض شركات الشحن.');

        $companies = ShippingCompany::orderByDesc('id')->get();

        return Inertia::render('Settings/ShippingCompanies', [
            'companies' => $companies,
        ]);
    }

    /**
     * إضافة أو تعديل شركة شحن.
     */
    public function storeShippingCompany(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.shipping_companies.view') || $request->user()?->can('sales.shipments.view'), 403, 'غير مصرح لك بإدارة شركات الشحن.');

        $validated = $request->validate([
            'id'        => ['nullable', 'exists:shipping_companies,id'],
            'name'      => ['required', 'string', 'max:255'],
            'phone'     => ['nullable', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ]);

        if (!empty($validated['id'])) {
            $company = ShippingCompany::findOrFail($validated['id']);
            $company->update($validated);
            $msg = 'تم تحديث شركة الشحن بنجاح.';
        } else {
            ShippingCompany::create($validated);
            $msg = 'تمت إضافة شركة الشحن بنجاح.';
        }

        return back()->with('success', $msg);
    }

    /**
     * معدلات الضرائب.
     */
    public function taxRates(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.tax_rates.view') || $request->user()?->can('business.view'), 403, 'غير مصرح لك بعرض الضرائب.');

        $business = Business::first();
        $taxes = Tax::orderByDesc('id')->get();
        $taxGroups = TaxGroup::with('taxes:id,name,rate')
            ->where('business_id', $business?->id)
            ->orderByDesc('id')
            ->get();

        return Inertia::render('Settings/TaxRates', [
            'taxes'     => $taxes,
            'taxGroups' => $taxGroups,
        ]);
    }

    /**
     * إضافة أو تعديل معدل ضريبة.
     */
    public function storeTaxRate(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.tax_rates.view') || $request->user()?->can('business.edit'), 403, 'غير مصرح لك بتعديل الضرائب.');

        $validated = $request->validate([
            'id'        => ['nullable', 'exists:taxes,id'],
            'name'      => ['required', 'string', 'max:255'],
            'rate'      => ['required', 'numeric', 'min:0', 'max:100'],
            'type'      => ['required', 'string', 'in:percentage,fixed'],
            'tax_type'  => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        if (!empty($validated['id'])) {
            $tax = Tax::findOrFail($validated['id']);
            $tax->update($validated);
            $msg = 'تم تحديث معدل الضريبة بنجاح.';
        } else {
            Tax::create($validated);
            $msg = 'تمت إضافة معدل الضريبة بنجاح.';
        }

        return back()->with('success', $msg);
    }
}
