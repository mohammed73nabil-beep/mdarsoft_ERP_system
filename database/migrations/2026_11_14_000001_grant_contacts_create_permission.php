<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Models\User;

return new class extends Migration
{
    public function up(): void
    {
        $contactPerm = Permission::firstOrCreate([
            'name'       => 'contacts.create',
            'guard_name' => 'web',
        ]);

        // 1. منح الصلاحية لأدوار المدير
        $adminRoles = Role::whereIn('name', ['admin', 'مدير النظام'])->get();
        foreach ($adminRoles as $role) {
            if (!$role->hasPermissionTo('contacts.create')) {
                $role->givePermissionTo($contactPerm);
            }
        }

        $salesCreatePerm = Permission::where('name', 'sales.create.view')->first();
        if ($salesCreatePerm) {
            // 2. منح الصلاحية لأي دور يملك sales.create.view
            $rolesWithSalesCreate = Role::whereHas('permissions', fn ($q) =>
                $q->where('name', 'sales.create.view')
            )->get();

            foreach ($rolesWithSalesCreate as $role) {
                if (!$role->hasPermissionTo('contacts.create')) {
                    $role->givePermissionTo($contactPerm);
                }
            }

            // 3. منح الصلاحية لأي مستخدم يملك sales.create.view بشكل مباشر
            $usersWithDirectSalesCreate = User::permission('sales.create.view')->get();
            foreach ($usersWithDirectSalesCreate as $u) {
                if (!$u->hasPermissionTo('contacts.create')) {
                    $u->givePermissionTo($contactPerm);
                }
            }
        }
    }

    public function down(): void
    {
        // إبقاء الصلاحية لأنها قد تكون مستخدمة
    }
};
