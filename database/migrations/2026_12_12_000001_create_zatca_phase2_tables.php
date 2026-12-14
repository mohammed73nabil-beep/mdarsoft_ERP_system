<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('zatca_egs_units')) {
            Schema::create('zatca_egs_units', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->restrictOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->string('name', 150);
                $table->string('egs_serial', 191)->unique();
                $table->string('portal_mode', 20)->default('developer');
                $table->unsignedBigInteger('icv_counter')->default(0);
                $table->string('last_invoice_hash', 128);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['business_id', 'branch_id'], 'zatca_egs_business_branch_idx');
                $table->unique(['id', 'business_id', 'branch_id'], 'zatca_egs_composite_isolation_uq');
            });
        }

        if (! Schema::hasTable('zatca_egs_certificates')) {
            Schema::create('zatca_egs_certificates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('egs_unit_id')->constrained('zatca_egs_units')->restrictOnDelete();
                $table->string('cert_type', 20); // compliance | production
                $table->text('csr');
                $table->text('private_key_encrypted');
                $table->text('csid')->nullable();
                $table->text('secret_encrypted')->nullable();
                $table->string('request_id', 100)->nullable();
                $table->boolean('is_current')->default(true);
                $table->unsignedTinyInteger('current_lock')
                    ->storedAs("IF(is_current = 1, 1, NULL)");
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();

                $table->unique(['egs_unit_id', 'cert_type', 'current_lock'], 'zatca_cert_single_current_uq');
            });
        }

        if (! Schema::hasTable('zatca_documents')) {
            Schema::create('zatca_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id');
                $table->unsignedBigInteger('branch_id');
                $table->unsignedBigInteger('egs_unit_id');
                $table->string('document_type', 30); // SaleOrder | SaleReturn
                $table->unsignedBigInteger('document_id');
                $table->unsignedSmallInteger('attempt_number')->default(1);
                $table->unsignedBigInteger('supersedes_document_id')->nullable();
                $table->string('invoice_type', 20); // standard | simplified
                $table->string('invoice_type_code', 10); // 388 | 381 | 383
                $table->string('invoice_type_subcode', 7); // 0100000 | 0200000
                $table->char('uuid', 36)->unique();
                $table->unsignedBigInteger('icv');
                $table->string('pih', 128);
                $table->string('invoice_hash', 128);
                $table->text('qr_code')->nullable();
                $table->string('unsigned_xml_path', 255)->nullable();
                $table->string('signed_xml_path', 255)->nullable();
                $table->string('cleared_xml_path', 255)->nullable();
                $table->string('status', 30)->default('signed');
                $table->unsignedTinyInteger('active_lock')
                    ->storedAs("IF(status IN ('pending','signed','submitting','uncertain','cleared','reported','accepted_with_warnings'), 1, NULL)");
                $table->json('zatca_warnings')->nullable();
                $table->json('zatca_response')->nullable();
                $table->text('error_message')->nullable();
                $table->unsignedSmallInteger('last_http_status')->nullable();
                $table->unsignedSmallInteger('send_retries')->default(0);
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamps();

                $table->unique(['document_type', 'document_id', 'attempt_number'], 'zatca_doc_attempt_uq');
                $table->unique(['document_type', 'document_id', 'active_lock'], 'zatca_doc_active_lock_uq');
                $table->unique(['egs_unit_id', 'icv'], 'zatca_doc_egs_icv_uq');
                $table->index(['business_id', 'branch_id', 'status'], 'zatca_doc_scope_status_idx');

                $table->foreign(['egs_unit_id', 'business_id', 'branch_id'], 'zatca_doc_egs_isolation_fk')
                    ->references(['id', 'business_id', 'branch_id'])
                    ->on('zatca_egs_units')
                    ->restrictOnDelete();

                $table->foreign('supersedes_document_id', 'zatca_doc_supersedes_fk')
                    ->references('id')
                    ->on('zatca_documents')
                    ->restrictOnDelete();
            });
        }

        if (Schema::hasTable('taxes')) {
            Schema::table('taxes', function (Blueprint $table) {
                if (! Schema::hasColumn('taxes', 'zatca_category_code')) {
                    $table->string('zatca_category_code', 5)->default('S')->after('tax_type');
                }
                if (! Schema::hasColumn('taxes', 'zatca_exemption_reason_code')) {
                    $table->string('zatca_exemption_reason_code', 30)->nullable()->after('zatca_category_code');
                }
                if (! Schema::hasColumn('taxes', 'zatca_exemption_reason')) {
                    $table->string('zatca_exemption_reason', 255)->nullable()->after('zatca_exemption_reason_code');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('taxes')) {
            Schema::table('taxes', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('taxes', 'zatca_exemption_reason') ? 'zatca_exemption_reason' : null,
                    Schema::hasColumn('taxes', 'zatca_exemption_reason_code') ? 'zatca_exemption_reason_code' : null,
                    Schema::hasColumn('taxes', 'zatca_category_code') ? 'zatca_category_code' : null,
                ]));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        Schema::dropIfExists('zatca_documents');
        Schema::dropIfExists('zatca_egs_certificates');
        Schema::dropIfExists('zatca_egs_units');
    }
};
