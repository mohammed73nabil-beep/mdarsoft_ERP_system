<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        // 1. إضافة file_hash إلى import_batches لمنع تكرار رفع الملف نفسه في نفس الفرع
        if (Schema::hasTable('import_batches') && !Schema::hasColumn('import_batches', 'file_hash')) {
            Schema::table('import_batches', function (Blueprint $table) {
                $table->string('file_hash', 64)->nullable()->after('warehouse_id')->index();
            });
        }

        // 2. صلاحية sales.import (idempotent)
        $permImport = Permission::firstOrCreate(['name' => 'sales.import', 'guard_name' => 'web']);

        // إسناد sales.import لكل دور يملك sales.create.view
        $salesRoles = Role::whereHas('permissions', fn ($q) =>
            $q->whereIn('name', ['sales.create.view', 'sales.all.view'])
        )->get();

        foreach ($salesRoles as $role) {
            if (!$role->hasPermissionTo('sales.import')) {
                $role->givePermissionTo($permImport);
            }
        }

        // 3. صلاحية reports.view_cost (idempotent) خاصة بالمدير فقط
        $permCost = Permission::firstOrCreate(['name' => 'reports.view_cost', 'guard_name' => 'web']);
        $adminRoles = Role::whereIn('name', ['admin', 'مدير النظام'])->get();
        foreach ($adminRoles as $role) {
            if (!$role->hasPermissionTo('reports.view_cost')) {
                $role->givePermissionTo($permCost);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('import_batches') && Schema::hasColumn('import_batches', 'file_hash')) {
            Schema::table('import_batches', function (Blueprint $table) {
                $table->dropIndex(['file_hash']);
                $table->dropColumn('file_hash');
            });
        }

        Permission::whereIn('name', [
            'sales.import',
            'reports.view_cost',
        ])->delete();
    }
};
