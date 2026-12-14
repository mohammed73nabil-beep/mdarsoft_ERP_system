<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Representative;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    // ======================================================
    // وحدات غير مبنية بقرار (ADR-52):
    //   - تعدد الفروع لمستخدم واحد
    //   - الموارد البشرية / البنك / الرواتب / الحقول المخصصة
    //   - العمولة والخصم الأقصى للمستخدم
    //   - صلاحيات وحدات: Essentials, Repair, Crm, RealEstate,
    //     Investment, Manufacturing, Constructions, Superadmin,
    //     Whatsapp, AssetManagement, Installments
    // ======================================================

    // خريطة الوحدات العربية للصلاحيات
    private static array $moduleLabels = [
        'users'              => 'المستخدمون',
        'roles'              => 'الأدوار والصلاحيات',
        'sales'              => 'المبيعات',
        'purchases'          => 'المشتريات',
        'pos'                => 'نقطة البيع',
        'pos_sessions'       => 'جلسات نقطة البيع',
        'inventory'          => 'المخزون',
        'products'           => 'المنتجات',
        'contacts'           => 'جهات التعامل',
        'reports'            => 'التقارير',
        'accounting'         => 'المحاسبة',
        'journal'            => 'قيود اليومية',
        'general_accounts'   => 'الحسابات العامة',
        'bank_accounts'      => 'الحسابات البنكية',
        'branches'           => 'الفروع',
        'warehouses'         => 'المخازن',
        'representatives'    => 'المناديب',
        'settings'           => 'الإعدادات',
        'business'           => 'بيانات المنشأة',
        'taxes'              => 'الضرائب',
        'payment_methods'    => 'طرق الدفع',
        'currencies'         => 'العملات',
        'cost_centers'       => 'مراكز التكلفة',
        'stock_issue'        => 'إذن صرف / إصدار مخزون',
        'stock_issue_cost_centers' => 'صرف بضاعة على مراكز التكلفة',
        'serials'            => 'الأرقام التسلسلية',
        'categories'         => 'التصنيفات',
        'brands'             => 'العلامات التجارية',
        'units'              => 'الوحدات',
        'warranties'         => 'الضمانات',
        'selling_price_groups' => 'مجموعات الأسعار',
        'shipments'          => 'الشحنات',
        'shipping_companies' => 'شركات الشحن',
        'treasuries'         => 'الخزائن',
        'expenses'           => 'المصاريف',
        'document_sequences' => 'تسلسل المستندات',
        'fiscal_years'       => 'السنوات المالية',
        'payment_methods'    => 'طرق الدفع',
        'notification_templates' => 'قوالب الإشعارات',
        'notifications'      => 'مركز الإشعارات',
        'dashboard'          => 'لوحة التحكم',
        'basics'             => 'الأساسيات',
        'contracting'        => 'المقاولات',
        'crm'                => 'إدارة علاقات العملاء',
        'hr'                 => 'الموارد البشرية',
        'maintenance'        => 'الصيانة',
        'manufacturing'      => 'التصنيع',
        'zakat'              => 'الزكاة والضريبة',
    ];

    // وحدات مستبعدة بقرار (غير موجودة في نظامنا)
    private static array $excludedModules = [
        'essentials', 'repair', 'crm', 'realestate', 'investment',
        'manufacturing', 'constructions', 'superadmin', 'whatsapp',
        'assetmanagement', 'installments', 'contracting', 'hr',
        'maintenance',
    ];

    /**
     * قائمة المستخدمين.
     */
    public function index(Request $request): Response
    {
        abort_unless(
            $request->user()?->can('users.manage') || $request->user()?->can('users.view') || $request->user()?->can('users.list.view'),
            403,
            'غير مصرح لك بعرض المستخدمين.'
        );

        $currentUser = $request->user();

        $query = User::with(['branch:id,name', 'roles:id,name'])
            ->orderByDesc('id');

        if ($currentUser && ! $currentUser->can('branches.view_all')) {
            if ($currentUser->branch_id) {
                $query->where('branch_id', $currentUser->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('name', $request->role);
            });
        }

        $perPage = min(max((int) $request->input('per_page', 25), 10), 100);
        $users   = $query->paginate($perPage)->withQueryString();

        $branchesQuery = Branch::select('id', 'name');
        if ($currentUser && ! $currentUser->can('branches.view_all')) {
            if ($currentUser->branch_id) {
                $branchesQuery->where('id', $currentUser->branch_id);
            } else {
                $branchesQuery->whereRaw('1 = 0');
            }
        }

        $rolesQuery = Role::select('id', 'name');
        if ($currentUser && ! ($currentUser->hasRole('مدير النظام') || $currentUser->hasRole('admin'))) {
            $rolesQuery->whereNotIn('name', ['مدير النظام', 'admin']);
        }

        return Inertia::render('Users/Index', [
            'users'    => $users,
            'roles'    => $rolesQuery->get(),
            'branches' => $branchesQuery->get(),
            'filters'  => $request->only(['search', 'branch_id', 'role', 'per_page']),
        ]);
    }

    /**
     * عرض تفاصيل مستخدم.
     */
    public function show(Request $request, User $user): Response
    {
        abort_unless(
            $request->user()?->can('users.manage') || $request->user()?->can('users.view'),
            403,
            'غير مصرح لك بعرض المستخدم.'
        );

        $this->assertUserInAllowedBranch($request->user(), $user);

        return Inertia::render('Users/Show', [
            'user' => $user->load(['branch:id,name', 'roles:id,name']),
        ]);
    }

    /**
     * إضافة مستخدم جديد.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('users.manage') || $request->user()?->can('users.create'),
            403,
            'غير مصرح لك بإضافة مستخدم.'
        );

        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'username'    => ['nullable', 'string', 'max:60', 'unique:users,username', 'regex:/^[a-zA-Z0-9_\.]+$/'],
            'email'       => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password'    => ['required', 'string', 'min:6'],
            'phone'       => ['nullable', 'string', 'max:30'],
            'branch_id'   => ['nullable', 'exists:branches,id'],
            'role'        => ['required', 'string', 'exists:roles,name'],
            'is_active'   => ['boolean'],
            'allow_login' => ['boolean'],
            'must_change_password' => ['boolean'],
        ], [
            'name.required'     => 'الاسم مطلوب.',
            'email.required'    => 'البريد الإلكتروني مطلوب.',
            'email.unique'      => 'البريد الإلكتروني مسجل مسبقاً.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'password.min'      => 'كلمة المرور يجب ألا تقل عن 6 خانات.',
            'role.required'     => 'يجب اختيار دور للمستخدم.',
            'username.unique'   => 'اسم المستخدم مستخدم مسبقاً.',
            'username.regex'    => 'اسم المستخدم يجب أن يحتوي على حروف إنجليزية وأرقام وشرطات سفلية فقط.',
        ]);

        $actor = $request->user();
        $resolvedBranchId = $this->resolveAndAuthorizeTargetBranch($actor, $validated['branch_id'] ?? null);
        $this->ensureCanGrantRole($actor, $validated['role']);

        // توليد username تلقائياً إن تُرك فارغاً
        $username = !empty($validated['username']) ? $validated['username'] : $this->generateUsername($validated['name']);

        $user = User::create([
            'name'                 => $validated['name'],
            'username'             => $username,
            'email'                => $validated['email'],
            'password'             => Hash::make($validated['password']),
            'phone'                => $validated['phone'] ?? null,
            'branch_id'            => $resolvedBranchId,
            'is_active'            => $validated['is_active'] ?? true,
            'allow_login'          => $validated['allow_login'] ?? true,
            'must_change_password' => $validated['must_change_password'] ?? false,
        ]);

        $user->assignRole($validated['role']);
        // Invalidate ACL cache for the new user (defensive — new users have no cache,
        // but ensures correctness if any middleware cached their state prematurely)
        \App\Http\Middleware\HandleInertiaRequests::forgetUserAcl($user->id);

        $warnings = [];
        if (! $user->branch_id && ! $user->hasPermissionTo('branches.view_all')) {
            $warnings[] = "تحذير: المستخدم {$user->name} لا فرع له ولن يرى أي بيانات ما لم تُعطَ له صلاحية branches.view_all.";
        }

        $flash = "تمت إضافة المستخدم {$user->name} بنجاح.";
        if (! empty($warnings)) {
            $flash .= ' ' . implode(' ', $warnings);
        }

        return back()->with('success', $flash);
    }

    /**
     * تعديل بيانات مستخدم.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('users.manage') || $request->user()?->can('users.edit'),
            403,
            'غير مصرح لك بتعديل المستخدم.'
        );

        $actor = $request->user();
        $this->assertUserInAllowedBranch($actor, $user);
        $this->assertCanModifyTargetUser($actor, $user);

        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'username'    => ['nullable', 'string', 'max:60', Rule::unique('users')->ignore($user->id), 'regex:/^[a-zA-Z0-9_\.]+$/'],
            'email'       => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password'    => ['nullable', 'string', 'min:6'],
            'phone'       => ['nullable', 'string', 'max:30'],
            'branch_id'   => ['nullable', 'exists:branches,id'],
            'role'        => ['required', 'string', 'exists:roles,name'],
            'is_active'   => ['boolean'],
            'allow_login' => ['boolean'],
            'must_change_password' => ['boolean'],
        ]);

        $resolvedBranchId = $this->resolveAndAuthorizeTargetBranch($actor, $validated['branch_id'] ?? null);
        $this->ensureCanGrantRole($actor, $validated['role']);

        $data = [
            'name'                 => $validated['name'],
            'username'             => !empty($validated['username']) ? $validated['username'] : $user->username,
            'email'                => $validated['email'],
            'phone'                => $validated['phone'] ?? null,
            'branch_id'            => $resolvedBranchId,
            'is_active'            => $validated['is_active'] ?? true,
            'allow_login'          => $validated['allow_login'] ?? true,
            'must_change_password' => $validated['must_change_password'] ?? false,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);
        $user->syncRoles([$validated['role']]);
        \App\Http\Middleware\HandleInertiaRequests::forgetUserAcl($user->id);

        $warnings = [];
        if (! $user->branch_id && ! $user->hasPermissionTo('branches.view_all')) {
            $warnings[] = "تحذير: المستخدم ليس له فرع ولن يرى أي بيانات.";
        }

        $flash = "تم تحديث بيانات المستخدم {$user->name} بنجاح.";
        if (! empty($warnings)) {
            $flash .= ' ' . implode(' ', $warnings);
        }

        return back()->with('success', $flash);
    }

    /**
     * حذف مستخدم (soft-delete إن له سجلات، حذف فعلي إن لا).
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('users.manage') || $request->user()?->can('users.delete'),
            403,
            'غير مصرح لك بحذف المستخدم.'
        );

        $this->assertUserInAllowedBranch($request->user(), $user);
        $this->assertCanModifyTargetUser($request->user(), $user);

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['error' => 'لا يمكنك حذف حسابك الحالي.']);
        }

        // لا يحذف آخر مدير
        if ($user->hasRole('مدير النظام') || $user->hasRole('admin')) {
            $activeAdmins = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['مدير النظام', 'admin']))
                ->where('is_active', true)
                ->count();
            if ($activeAdmins <= 1) {
                return back()->withErrors(['error' => 'لا يمكن حذف آخر مدير في النظام.']);
            }
        }

        // تحقق وجود سجلات مرتبطة
        $hasRecords = DB::table('stock_adjustments')->where('created_by', $user->id)->exists()
            || DB::table('sale_orders')->where('user_id', $user->id)->exists()
            || DB::table('purchase_orders')->where('user_id', $user->id)->exists()
            || DB::table('pos_sessions')->where('user_id', $user->id)->exists();

        if ($hasRecords) {
            $user->update(['is_active' => false]);
            $user->delete(); // soft delete
            return back()->with('success', "تم تعطيل المستخدم {$user->name} (له سجلات في النظام لا يمكن حذفها).");
        }

        $name = $user->name;
        $user->forceDelete();
        return back()->with('success', "تم حذف المستخدم {$name} بنجاح.");
    }

    /**
     * تفعيل / تعطيل حساب المستخدم.
     */
    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('users.manage') || $request->user()?->can('users.edit'),
            403,
            'غير مصرح لك بتعديل حالة المستخدم.'
        );

        $this->assertUserInAllowedBranch($request->user(), $user);
        $this->assertCanModifyTargetUser($request->user(), $user);

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['error' => 'لا يمكنك تعطيل حسابك الحالي.']);
        }

        // حماية آخر مدير
        if ($user->is_active) {
            if ($user->hasRole('مدير النظام') || $user->hasRole('admin')) {
                $activeAdmins = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['مدير النظام', 'admin']))
                    ->where('is_active', true)
                    ->count();
                if ($activeAdmins <= 1) {
                    return back()->withErrors(['error' => 'لا يمكن تعطيل آخر مدير نشط في النظام.']);
                }
            }
        }

        $user->update(['is_active' => ! $user->is_active]);

        $statusText = $user->is_active ? 'تفعيل' : 'تعطيل';
        return back()->with('success', "تم {$statusText} حساب المستخدم {$user->name} بنجاح.");
    }

    /**
     * إعادة تعيين كلمة مرور المستخدم بيد المدير.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('users.manage') || $request->user()?->can('users.edit'),
            403,
            'غير مصرح لك بإعادة تعيين كلمة المرور.'
        );

        $this->assertUserInAllowedBranch($request->user(), $user);
        $this->assertCanModifyTargetUser($request->user(), $user);

        $newPassword = Str::random(10);
        $user->update([
            'password'             => Hash::make($newPassword),
            'must_change_password' => true,
        ]);

        return back()->with('success', "تم تعيين كلمة مرور جديدة للمستخدم {$user->name}: {$newPassword} (سيُطلب منه تغييرها عند الدخول).");
    }

    /**
     * شاشة الأدوار والصلاحيات.
     */
    public function rolesIndex(Request $request): Response
    {
        abort_unless(
            $request->user()?->can('roles.view') || $request->user()?->can('users.roles.view'),
            403,
            'غير مصرح لك بعرض الصلاحيات.'
        );

        $roles = Role::with(['permissions:id,name'])
            ->withCount('users')
            ->get();

        $permissions = Permission::all(['id', 'name']);

        // قراءة التسميات العربية من الملف المركزي الواحد
        $labelsPath = resource_path('js/config/permissionLabels.json');
        $labelsData = file_exists($labelsPath) ? json_decode(file_get_contents($labelsPath), true) : [];
        $groupLabels = $labelsData['groups'] ?? self::$moduleLabels;

        // تجميع الصلاحيات حسب الوحدة مع تصفية الوحدات المستبعدة
        $groupedPermissions = [];
        foreach ($permissions as $perm) {
            $parts  = explode('.', $perm->name);
            $module = strtolower($parts[0] ?? 'عام');

            // تخطّي الوحدات المستبعدة بقرار ADR-52
            if (in_array($module, self::$excludedModules, true)) {
                continue;
            }

            $label = $groupLabels[$module] ?? self::$moduleLabels[$module] ?? $module;
            $groupedPermissions[$label][] = $perm;
        }
        ksort($groupedPermissions);

        return Inertia::render('Users/Roles', [
            'roles'              => $roles,
            'permissions'        => $permissions,
            'groupedPermissions' => $groupedPermissions,
        ]);
    }

    /**
     * حفظ / تحديث صلاحيات الدور.
     */
    public function rolesStore(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('roles.create') || $request->user()?->can('roles.edit'),
            403,
            'غير مصرح لك بتعديل الأدوار والصلاحيات.'
        );

        $validated = $request->validate([
            'role_id'       => ['nullable', 'exists:roles,id'],
            'name'          => ['required', 'string', 'max:100'],
            'permissions'   => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $isNewRole = empty($validated['role_id']);

        if (! $isNewRole) {
            $role = Role::findOrFail($validated['role_id']);

            // حماية دور المدير
            if (in_array($role->name, ['مدير النظام', 'admin'], true)) {
                return back()->withErrors(['error' => 'لا يمكن تعديل صلاحيات دور المدير.']);
            }

            $role->update(['name' => $validated['name']]);
        } else {
            $role = Role::create(['name' => $validated['name'], 'guard_name' => 'web']);
        }

        $this->ensureCanGrantPermissions($request->user(), $validated['permissions'] ?? []);

        $role->syncPermissions($validated['permissions'] ?? []);
        \App\Http\Middleware\HandleInertiaRequests::bumpAclVersion();

        return back()->with('success', "تم حفظ صلاحيات الدور {$role->name} بنجاح.");
    }

    /**
     * حذف دور.
     */
    public function rolesDestroy(Request $request, Role $role): RedirectResponse
    {
        abort_unless($request->user()?->can('roles.delete'), 403, 'غير مصرح لك بحذف الأدوار.');

        if (in_array($role->name, ['مدير النظام', 'admin'], true)) {
            return back()->withErrors(['error' => 'لا يمكن حذف دور المدير — دور محمي.']);
        }

        if ($role->users()->count() > 0) {
            return back()->withErrors(['error' => "لا يمكن حذف الدور '{$role->name}' لأنه مُعيَّن لمستخدمين. أزل المستخدمين منه أولاً."]);
        }

        $role->delete();
        return back()->with('success', "تم حذف الدور بنجاح.");
    }

    /**
     * شاشة المناديب (بحث، فرز، ترقيم، تصدير CSV/Excel خادمي).
     */
    public function representativesIndex(Request $request): Response|StreamedResponse
    {
        abort_unless(
            $request->user()?->can('users.representatives.view') || $request->user()?->can('representatives.view'),
            403,
            'غير مصرح لك بعرض المناديب.'
        );

        $query = Representative::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $allowedSorts = ['id', 'name', 'email', 'phone', 'address', 'commission_rate'];
        $sortBy  = in_array($request->input('sort_by'), $allowedSorts, true) ? $request->input('sort_by') : 'id';
        $sortDir = $request->input('sort_dir') === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortDir);

        // تصدير CSV / Excel خادمي مع تعقيم صيغ Excel
        if (in_array($request->query('export'), ['csv', 'excel'], true)) {
            $ext = $request->query('export') === 'excel' ? 'xls' : 'csv';
            $headers = [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="representatives_' . date('Y-m-d') . '.' . $ext . '"',
            ];
            $sanitize = function ($val): string {
                $str = (string) ($val ?? '');
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
                    return "'" . $str;
                }
                return $str;
            };
            $exportQuery = clone $query;

            return response()->stream(function () use ($exportQuery, $sanitize) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['الاسم', 'البريد الإلكتروني', 'رقم الاتصال', 'العنوان', 'نسبة عمولة المبيعات (%)', 'الحالة']);
                $exportQuery->lazyById(200)->each(function ($rep) use ($out, $sanitize) {
                    fputcsv($out, [
                        $sanitize($rep->name),
                        $sanitize($rep->email),
                        $sanitize($rep->phone),
                        $sanitize($rep->address),
                        number_format((float) $rep->commission_rate, 2),
                        $rep->is_active ? 'نشط' : 'معطل',
                    ]);
                });
                fclose($out);
            }, 200, $headers);
        }

        $allowedPerPage = [10, 25, 50, 100];
        $perPage = in_array((int) $request->input('per_page', 25), $allowedPerPage, true)
            ? (int) $request->input('per_page', 25)
            : 25;

        $representatives = $query->paginate($perPage)->withQueryString();

        return Inertia::render('Users/Representatives', [
            'representatives' => $representatives,
            'filters'         => [
                'search'   => $request->input('search', ''),
                'per_page' => $perPage,
                'sort_by'  => $sortBy,
                'sort_dir' => $sortDir,
            ],
        ]);
    }

    /**
     * إضافة أو تعديل مندوب.
     */
    public function representativesStore(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('users.representatives.view') || $request->user()?->can('representatives.create'),
            403,
            'غير مصرح لك بإدارة المناديب.'
        );

        $validated = $request->validate([
            'id'              => ['nullable', 'exists:representatives,id'],
            'name'            => ['required', 'string', 'max:255'],
            'phone'           => ['nullable', 'string', 'max:50'],
            'email'           => ['nullable', 'email', 'max:191'],
            'address'         => ['nullable', 'string'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_active'       => ['boolean'],
        ]);

        if (! empty($validated['id'])) {
            $rep = Representative::findOrFail($validated['id']);
            $rep->update($validated);
            $msg = 'تم تحديث بيانات المندوب بنجاح.';
        } else {
            Representative::create($validated);
            $msg = 'تمت إضافة المندوب بنجاح.';
        }

        return back()->with('success', $msg);
    }

    /**
     * حذف مندوب (إذا له فواتير → تعطيل فقط).
     */
    public function representativesDestroy(Request $request, Representative $representative): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('representatives.delete') || $request->user()?->can('representatives.create'),
            403,
            'غير مصرح لك بحذف المناديب.'
        );

        $hasSales = DB::table('sale_orders')->where('representative_id', $representative->id)->exists();

        if ($hasSales) {
            $representative->update(['is_active' => false]);
            return back()->with('success', "تم تعطيل المندوب {$representative->name} (له فواتير مرتبطة، لا يمكن الحذف النهائي).");
        }

        $name = $representative->name;
        $representative->delete();
        return back()->with('success', "تم حذف المندوب {$name} بنجاح.");
    }

    // ======================================================
    // دوال مساعدة
    // ======================================================

    private function assertUserInAllowedBranch(?User $actor, User $target): void
    {
        if (! $actor || $actor->can('branches.view_all')) {
            return;
        }

        if (! $actor->branch_id || (int) $target->branch_id !== (int) $actor->branch_id) {
            abort(403, 'غير مصرح لك بالوصول إلى مستخدم تابع لفرع آخر.');
        }
    }

    private function assertCanModifyTargetUser(?User $actor, User $target): void
    {
        if (! $actor || $actor->hasRole('مدير النظام') || $actor->hasRole('admin')) {
            return;
        }

        if ($target->hasRole('مدير النظام') || $target->hasRole('admin')) {
            abort(403, 'غير مصرح لك بتعديل أو حذف حساب مدير النظام.');
        }
    }

    private function resolveAndAuthorizeTargetBranch(?User $actor, mixed $requestedBranchId): ?int
    {
        $branchId = ($requestedBranchId !== null && $requestedBranchId !== '') ? (int) $requestedBranchId : null;

        if (! $actor || $actor->can('branches.view_all')) {
            return $branchId;
        }

        if (! $actor->branch_id) {
            abort(403, 'غير مصرح لك بإدارة المستخدمين دون ارتباطك بفرع.');
        }

        if ($branchId !== null && $branchId !== (int) $actor->branch_id) {
            abort(403, 'غير مصرح لك بتعيين أو نقل مستخدم إلى فرع آخر.');
        }

        return (int) $actor->branch_id;
    }

    private function ensureCanGrantRole(User $actor, string $roleName): void
    {
        if ($actor->hasRole('مدير النظام') || $actor->hasRole('admin')) {
            return;
        }
        if (in_array($roleName, ['مدير النظام', 'admin'], true)) {
            abort(403, 'لا يمكنك منح دور مدير النظام.');
        }
        $role = Role::where('name', $roleName)->first();
        if (! $role) {
            return;
        }
        $rolePerms = $role->permissions->pluck('name')->all();
        $this->ensureCanGrantPermissions($actor, $rolePerms);
    }

    private function ensureCanGrantPermissions(User $actor, array $permissions): void
    {
        if ($actor->hasRole('مدير النظام') || $actor->hasRole('admin')) {
            return;
        }
        foreach ($permissions as $perm) {
            if (! $actor->can($perm)) {
                abort(403, "لا يمكنك منح صلاحية ({$perm}) لأنك لا تملكها.");
            }
        }
    }

    private function generateUsername(string $name): string
    {
        $base     = Str::slug(Str::ascii($name), '_');
        $base     = preg_replace('/[^a-z0-9_]/', '', strtolower($base));
        $base     = $base ?: 'user';
        $candidate = $base;
        $i = 1;
        while (User::where('username', $candidate)->exists()) {
            $candidate = $base . '_' . $i++;
        }
        return $candidate;
    }
}
