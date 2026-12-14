<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration {
    private const PERMISSIONS = [
        'accounting.reports.view',
        'accounting.reports.builder',
    ];

    public function up(): void
    {
        Schema::create('financial_statement_items', function (Blueprint $table) {
            $table->id();
            $table->enum('statement_type', ['income_statement', 'balance_sheet']);
            $table->string('name', 150);
            $table->enum('item_type', ['accounts', 'formula'])->default('accounts');
            $table->json('account_ids')->nullable();
            $table->json('formula_json')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['statement_type', 'sort_order'], 'idx_fsi_type_order');
        });

        $perms = [];
        foreach (self::PERMISSIONS as $name) {
            $perms[] = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $adminRoles = Role::whereIn('name', ['admin', 'مدير النظام'])->get();
        foreach ($adminRoles as $role) {
            $role->givePermissionTo($perms);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_statement_items');
        Permission::whereIn('name', self::PERMISSIONS)->delete();
    }
};
