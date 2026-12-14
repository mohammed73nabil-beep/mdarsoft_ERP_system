<?php

namespace Database\Seeders\Demo;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $mainBranch = Branch::where('code', 'ELITE-MAIN')->first() ?? Branch::first();
        $secondBranch = Branch::where('code', 'ELITE-JED')->first() ?? $mainBranch;
        $password = Hash::make('Demo@123456');

        $allPermissions = Permission::pluck('name')->toArray();

        $rolesConfig = [
            'مدير النظام' => $allPermissions,
            'مدير الشركة' => $allPermissions,
            'محاسب' => array_values(array_filter($allPermissions, fn ($p) => str_starts_with($p, 'accounting.') || str_starts_with($p, 'journal.') || str_starts_with($p, 'accounts.') || str_starts_with($p, 'reports.'))),
            'موظف مبيعات' => array_values(array_filter($allPermissions, fn ($p) => str_starts_with($p, 'sales.') || str_starts_with($p, 'contacts.') || str_starts_with($p, 'products.view'))),
            'كاشير' => array_values(array_filter($allPermissions, fn ($p) => str_starts_with($p, 'pos.') || str_starts_with($p, 'sales.create') || str_starts_with($p, 'sales.view'))),
            'أمين مخزن' => array_values(array_filter($allPermissions, fn ($p) => str_starts_with($p, 'inventory.') || str_starts_with($p, 'stock.') || str_starts_with($p, 'products.'))),
            'مسؤول مشتريات' => array_values(array_filter($allPermissions, fn ($p) => str_starts_with($p, 'purchases.') || str_starts_with($p, 'contacts.') || str_starts_with($p, 'products.view'))),
        ];

        foreach ($rolesConfig as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            if (! empty($perms)) {
                $role->syncPermissions($perms);
            }
        }

        $users = [
            ['email' => 'demo.admin@elite-tech.local', 'name' => 'مدير النظام التجريبي', 'role' => 'مدير النظام', 'branch_id' => $mainBranch?->id],
            ['email' => 'demo.manager@elite-tech.local', 'name' => 'مدير الشركة التجريبي', 'role' => 'مدير الشركة', 'branch_id' => $mainBranch?->id],
            ['email' => 'demo.accountant@elite-tech.local', 'name' => 'المحاسب التجريبي', 'role' => 'محاسب', 'branch_id' => $mainBranch?->id],
            ['email' => 'demo.sales@elite-tech.local', 'name' => 'موظف المبيعات التجريبي', 'role' => 'موظف مبيعات', 'branch_id' => $mainBranch?->id],
            ['email' => 'demo.cashier@elite-tech.local', 'name' => 'الكاشير التجريبي', 'role' => 'كاشير', 'branch_id' => $mainBranch?->id],
            ['email' => 'demo.storekeeper@elite-tech.local', 'name' => 'أمين المخزن التجريبي', 'role' => 'أمين مخزن', 'branch_id' => $secondBranch?->id],
            ['email' => 'demo.purchaser@elite-tech.local', 'name' => 'مسؤول المشتريات التجريبي', 'role' => 'مسؤول مشتريات', 'branch_id' => $mainBranch?->id],
        ];

        foreach ($users as $u) {
            $user = User::firstOrCreate(
                ['email' => $u['email']],
                [
                    'name'      => $u['name'],
                    'password'  => $password,
                    'branch_id' => $u['branch_id'],
                    'is_active' => true,
                ]
            );
            $user->syncRoles([$u['role']]);
        }
    }
}
