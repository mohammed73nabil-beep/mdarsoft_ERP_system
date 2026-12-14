<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('zatca_egs_units')) {
            Schema::table('zatca_egs_units', function (Blueprint $table) {
                if (! Schema::hasColumn('zatca_egs_units', 'onboarding_status')) {
                    $table->string('onboarding_status', 30)->default('unregistered')->after('portal_mode');
                }
                if (! Schema::hasColumn('zatca_egs_units', 'invoice_type_mask')) {
                    $table->string('invoice_type_mask', 4)->default('1100')->after('onboarding_status');
                }
                if (! Schema::hasColumn('zatca_egs_units', 'csr_metadata')) {
                    $table->json('csr_metadata')->nullable()->after('invoice_type_mask');
                }
            });
        }

        if (Schema::hasTable('zatca_egs_certificates')) {
            Schema::table('zatca_egs_certificates', function (Blueprint $table) {
                if (! Schema::hasColumn('zatca_egs_certificates', 'portal_mode')) {
                    $table->string('portal_mode', 20)->default('developer')->after('cert_type');
                }
                if (! Schema::hasColumn('zatca_egs_certificates', 'invoice_type_mask')) {
                    $table->string('invoice_type_mask', 4)->default('1100')->after('portal_mode');
                }
                if (! Schema::hasColumn('zatca_egs_certificates', 'status')) {
                    $table->string('status', 30)->default('active')->after('invoice_type_mask');
                }
                if (! Schema::hasColumn('zatca_egs_certificates', 'compliance_checks')) {
                    $table->json('compliance_checks')->nullable()->after('request_id');
                }
                if (! Schema::hasColumn('zatca_egs_certificates', 'compliance_completed_at')) {
                    $table->timestamp('compliance_completed_at')->nullable()->after('compliance_checks');
                }
                if (! Schema::hasColumn('zatca_egs_certificates', 'last_error')) {
                    $table->text('last_error')->nullable()->after('compliance_completed_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('zatca_egs_certificates')) {
            Schema::table('zatca_egs_certificates', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('zatca_egs_certificates', 'last_error') ? 'last_error' : null,
                    Schema::hasColumn('zatca_egs_certificates', 'compliance_completed_at') ? 'compliance_completed_at' : null,
                    Schema::hasColumn('zatca_egs_certificates', 'compliance_checks') ? 'compliance_checks' : null,
                    Schema::hasColumn('zatca_egs_certificates', 'status') ? 'status' : null,
                    Schema::hasColumn('zatca_egs_certificates', 'invoice_type_mask') ? 'invoice_type_mask' : null,
                    Schema::hasColumn('zatca_egs_certificates', 'portal_mode') ? 'portal_mode' : null,
                ]));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('zatca_egs_units')) {
            Schema::table('zatca_egs_units', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('zatca_egs_units', 'csr_metadata') ? 'csr_metadata' : null,
                    Schema::hasColumn('zatca_egs_units', 'invoice_type_mask') ? 'invoice_type_mask' : null,
                    Schema::hasColumn('zatca_egs_units', 'onboarding_status') ? 'onboarding_status' : null,
                ]));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
