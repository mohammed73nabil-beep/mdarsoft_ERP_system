<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            $table->string('name', 191);
            $table->string('report_type', 60);
            $table->text('description')->nullable();
            $table->string('data_scope', 60);
            $table->date('date_from')->nullable();
            $table->date('date_to')->nullable();
            $table->enum('frequency', ['daily', 'weekly', 'monthly']);
            $table->time('send_time');
            $table->string('day_of_week', 16)->nullable();
            $table->unsignedTinyInteger('day_of_month')->nullable();
            $table->json('recipients');
            $table->enum('file_format', ['pdf', 'excel'])->default('pdf');
            $table->enum('status', ['active', 'paused'])->default('active');
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamp('next_send_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['business_id', 'status', 'next_send_at'], 'idx_email_reports_biz_status_next');
            $table->index(['business_id', 'branch_id'], 'idx_email_reports_biz_branch');
        });

        Schema::create('email_report_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            $table->foreignId('email_report_id')->nullable()->constrained('email_reports')->nullOnDelete();
            $table->string('report_name', 191);
            $table->string('report_type', 60);
            $table->string('branch_name', 191)->nullable();
            $table->string('idempotency_key', 64)->unique('uq_email_report_logs_idempotency');
            $table->enum('trigger_type', ['scheduled', 'manual', 'retry'])->default('scheduled');
            $table->json('recipients');
            $table->enum('file_format', ['pdf', 'excel'])->default('pdf');
            $table->string('file_path', 255)->nullable();
            $table->timestamp('file_deleted_at')->nullable();
            $table->enum('status', ['not_sent', 'processing', 'sent', 'failed'])->default('not_sent');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('locked_until')->nullable();
            $table->string('worker_token', 64)->nullable();
            $table->string('failure_stage', 32)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('attempted_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['business_id', 'status', 'created_at'], 'idx_email_report_logs_biz_status_created');
            $table->index(['email_report_id', 'created_at'], 'idx_email_report_logs_report_created');
            $table->index(['status', 'locked_until'], 'idx_email_report_logs_status_locked');
            $table->index(['status', 'next_attempt_at'], 'idx_email_report_logs_status_next_attempt');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_report_logs');
        Schema::dropIfExists('email_reports');
    }
};
