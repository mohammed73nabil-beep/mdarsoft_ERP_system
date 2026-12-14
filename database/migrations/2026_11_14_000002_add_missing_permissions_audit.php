<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $perm1 = Permission::firstOrCreate(['name' => 'pos.discount', 'guard_name' => 'web']);
        $perm2 = Permission::firstOrCreate(['name' => 'selling_price_groups.delete', 'guard_name' => 'web']);

        $adminRoles = Role::whereIn('name', ['admin', 'مدير النظام'])->get();
        foreach ($adminRoles as $role) {
            $role->givePermissionTo([$perm1, $perm2]);
        }

        // منح pos.discount لأي دور يملك sales.create.view أو pos.override_price
        $salesRoles = Role::whereHas('permissions', fn ($q) =>
            $q->whereIn('name', ['sales.create.view', 'pos.override_price', 'pos.override_min_price'])
        )->get();

        foreach ($salesRoles as $role) {
            if (!$role->hasPermissionTo('pos.discount')) {
                $role->givePermissionTo($perm1);
            }
        }
    }

    public function down(): void
    {
        Permission::whereIn('name', [
            'pos.discount',
            'selling_price_groups.delete',
        ])->delete();
    }
};

