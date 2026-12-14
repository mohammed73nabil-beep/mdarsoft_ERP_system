<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\Business;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SeedDevRolesCommand extends Command
{
    protected $signature = 'dev:seed-roles';
    protected $description = 'إنشاء أدوار جاهزة ومستخدمين تجريبيين للبيئة المحلية فقط';

    public function handle(): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('هذا الأمر مخصص للبيئة المحلية فقط (APP_ENV=local).');
            return self::FAILURE;
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $expandPerms = function (array $patterns): array {
            $all = Permission::pluck('name')->all();
            $result = [];
            foreach ($patterns as $pat) {
                if (str_ends_with($pat, '.*')) {
                    $prefix = substr($pat, 0, -1);
                    foreach ($all as $p) {
                        if (str_starts_with($p, $prefix)) {
                            $result[] = $p;
                        }
                    }
                } else {
                    if (in_array($pat, $all, true)) {
                        $result[] = $pat;
                    }
                }
            }
            return array_values(array_unique($result));
        };

        $cashierPatterns = [
            'dashboard.view',
            'pos_sessions.*',
            'pos.discount', 'pos.hold', 'pos.draft', 'pos.quotation', 'pos.card',
            'sales.view', 'sales.pos.view', 'sales.pos_list.view', 'sales.create.view', 'sales.own.view',
            'products.view', 'products.list.view',
            'contacts.view', 'contacts.customers.view',
        ];

        $branchManagerPatterns = array_merge($cashierPatterns, [
            'users.view', 'users.list.view', 'users.create', 'users.edit',
            'contacts.create', 'contacts.edit',
            'branches.view',
            'reports.view', 'reports.sales_summary.view',
            'inventory.view', 'sales.all.view', 'purchases.view', 'purchases.list.view',
        ]);

        $storekeeperPatterns = [
            'dashboard.view',
            'inventory.*',
            'products.view', 'products.list.view',
            'branches.view',
        ];

        $accountantPatterns = [
            'dashboard.view',
            'accounting.*', 'journal.*', 'general_accounts.*', 'accounts.*',
            'reports.*', 'expenses.*',
            'sales.view', 'sales.all.view', 'purchases.view', 'purchases.list.view',
            'contacts.view', 'branches.view_all',
        ];

        $rolesMap = [
            'كاشير'     => $expandPerms($cashierPatterns),
            'مدير فرع'  => $expandPerms($branchManagerPatterns),
            'أمين مخزن' => $expandPerms($storekeeperPatterns),
            'محاسب'     => $expandPerms($accountantPatterns),
        ];

        foreach ($rolesMap as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($perms);
        }

        $business = Business::first();
        $branch1 = Branch::orderBy('id')->first();
        if (! $branch1 && $business) {
            $branch1 = Branch::create(['business_id' => $business->id, 'code' => 'MAIN', 'name' => 'الفرع الرئيسي', 'is_active' => true]);
        }

        $branch2 = Branch::where('id', '!=', $branch1?->id)->orderBy('id')->first();
        if (! $branch2 && $business) {
            $branch2 = Branch::create(['business_id' => $business->id, 'code' => 'BR-2', 'name' => 'الفرع الثاني', 'is_active' => true]);
        }

        $usersSpec = [
            ['name' => 'كاشير فرع 1',    'username' => 'cashier1',       'email' => 'cashier1@erp.local',        'password' => 'cashier123', 'role' => 'كاشير',     'branch' => $branch1],
            ['name' => 'مدير فرع 1',     'username' => 'branch_manager1','email' => 'branch_manager1@erp.local', 'password' => 'manager123', 'role' => 'مدير فرع',  'branch' => $branch1],
            ['name' => 'أمين مخزن فرع 1', 'username' => 'storekeeper1',   'email' => 'storekeeper1@erp.local',    'password' => 'store123',   'role' => 'أمين مخزن', 'branch' => $branch1],
            ['name' => 'أمين مخزن فرع 2', 'username' => 'storekeeper2',   'email' => 'storekeeper2@erp.local',    'password' => 'store123',   'role' => 'أمين مخزن', 'branch' => $branch2],
            ['name' => 'محاسب',          'username' => 'accountant',     'email' => 'accountant@erp.local',      'password' => 'account123', 'role' => 'محاسب',     'branch' => null],
        ];

        $rows = [];
        foreach ($usersSpec as $u) {
            $user = User::firstOrCreate(
                ['email' => $u['email']],
                [
                    'name'        => $u['name'],
                    'username'    => $u['username'],
                    'password'    => Hash::make($u['password']),
                    'branch_id'   => $u['branch']?->id,
                    'is_active'   => true,
                    'allow_login' => true,
                ]
            );
            $user->syncRoles([$u['role']]);

            $rows[] = [
                $u['role'],
                $u['name'],
                $u['email'],
                $u['username'],
                $u['password'],
                $u['branch']?->name ?? 'كل الفروع (null)',
            ];
        }

        $this->table(['الدور', 'الاسم', 'البريد', 'اسم المستخدم', 'كلمة المرور', 'الفرع'], $rows);

        return self::SUCCESS;
    }
}
