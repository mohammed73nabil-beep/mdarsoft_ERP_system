<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sale_orders')) {
            Schema::table('sale_orders', function (Blueprint $table) {
                if (! Schema::hasColumn('sale_orders', 'zatca_portal_mode')) {
                    $table->enum('zatca_portal_mode', ['developer', 'simulation', 'core'])
                        ->nullable()
                        ->after('zatca_submitted_at');
                }
                if (! Schema::hasColumn('sale_orders', 'zatca_error')) {
                    $table->text('zatca_error')
                        ->nullable()
                        ->after('zatca_portal_mode');
                }
            });
        }

        if (Schema::hasTable('sale_returns')) {
            Schema::table('sale_returns', function (Blueprint $table) {
                if (! Schema::hasColumn('sale_returns', 'zatca_uuid')) {
                    $table->char('zatca_uuid', 36)->nullable()->after('notes');
                }
                if (! Schema::hasColumn('sale_returns', 'invoice_hash')) {
                    $table->string('invoice_hash', 64)->nullable()->after('zatca_uuid');
                }
                if (! Schema::hasColumn('sale_returns', 'qr_code')) {
                    $table->text('qr_code')->nullable()->after('invoice_hash');
                }
                if (! Schema::hasColumn('sale_returns', 'zatca_status')) {
                    $table->enum('zatca_status', ['pending', 'submitted', 'accepted', 'rejected'])
                        ->nullable()
                        ->after('qr_code');
                }
                if (! Schema::hasColumn('sale_returns', 'zatca_submitted_at')) {
                    $table->timestamp('zatca_submitted_at')->nullable()->after('zatca_status');
                }
                if (! Schema::hasColumn('sale_returns', 'zatca_portal_mode')) {
                    $table->enum('zatca_portal_mode', ['developer', 'simulation', 'core'])
                        ->nullable()
                        ->after('zatca_submitted_at');
                }
                if (! Schema::hasColumn('sale_returns', 'zatca_error')) {
                    $table->text('zatca_error')->nullable()->after('zatca_portal_mode');
                }
            });
        }

        if (! Schema::hasTable('zatca_settings')) {
            Schema::create('zatca_settings', function (Blueprint $table) {
                $table->id();
                $table->boolean('disable_discount')->default(false);
                $table->boolean('disable_order_tax')->default(false);
                $table->boolean('default_zero_discount')->default(true);
                $table->enum('auto_sync_schedule', ['none', 'instant', 'hourly', 'daily'])->default('none');
                $table->timestamps();
            });

            DB::table('zatca_settings')->insert([
                'disable_discount'      => false,
                'disable_order_tax'     => false,
                'default_zero_discount' => true,
                'auto_sync_schedule'    => 'none',
                'created_at'            => now(),
                'updated_at'            => now(),
            ]);
        }

        if (! Schema::hasTable('zatca_branch_configs')) {
            Schema::create('zatca_branch_configs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->unique()->constrained('branches')->cascadeOnDelete();
                $table->enum('portal_mode', ['developer', 'simulation', 'core'])->default('developer');
                $table->string('otp', 20)->nullable();
                $table->string('email', 191)->nullable();
                $table->string('common_name', 191)->nullable();
                $table->string('country_code', 5)->default('SA');
                $table->string('organizational_unit', 191)->nullable();
                $table->string('organization_name', 191)->nullable();
                $table->string('egs_serial', 191)->nullable();
                $table->string('vat_number', 20)->nullable();
                $table->string('vat_name', 191)->nullable();
                $table->string('invoice_type', 50)->default('Together (B2B & B2C Invoice)');
                $table->string('registered_address', 255)->nullable();
                $table->string('business_category', 191)->nullable();
                $table->string('crn', 20)->nullable();
                $table->string('street_name', 191)->nullable();
                $table->string('building_number', 10)->nullable();
                $table->string('plot_identification', 10)->nullable();
                $table->string('subdivision', 191)->nullable();
                $table->string('city_name', 191)->nullable();
                $table->string('postal_zone', 10)->nullable();
                $table->string('country_name', 100)->default('المملكة العربية السعودية');
                $table->boolean('is_onboarded')->default(false);
                $table->timestamp('onboarded_at')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('zatca_sync_logs')) {
            Schema::create('zatca_sync_logs', function (Blueprint $table) {
                $table->id();
                $table->string('document_type', 30);
                $table->unsignedBigInteger('document_id');
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->string('portal_mode', 20);
                $table->string('status', 20);
                $table->json('request_payload')->nullable();
                $table->json('response_payload')->nullable();
                $table->text('error_message')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['document_type', 'document_id'], 'idx_zatca_sync_doc');
                $table->index(['branch_id', 'status'], 'idx_zatca_sync_branch_status');
            });
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'zakat.view',
            'zakat.sync',
            'zakat.onboarding',
            'zakat.settings',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        foreach (['مدير النظام', 'محاسب'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($permissions);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('zatca_sync_logs');
        Schema::dropIfExists('zatca_branch_configs');
        Schema::dropIfExists('zatca_settings');

        if (Schema::hasTable('sale_returns')) {
            Schema::table('sale_returns', function (Blueprint $table) {
                foreach (['zatca_uuid', 'invoice_hash', 'qr_code', 'zatca_status', 'zatca_submitted_at', 'zatca_portal_mode', 'zatca_error'] as $col) {
                    if (Schema::hasColumn('sale_returns', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('sale_orders')) {
            Schema::table('sale_orders', function (Blueprint $table) {
                foreach (['zatca_portal_mode', 'zatca_error'] as $col) {
                    if (Schema::hasColumn('sale_orders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
