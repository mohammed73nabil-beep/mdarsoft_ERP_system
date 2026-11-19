<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add is_held to sale_drafts
        Schema::table('sale_drafts', function (Blueprint $table) {
            $table->boolean('is_held')->default(false)->after('notes');
        });

        // 2. Add discount_amount and tax_amount to sale_draft_lines
        Schema::table('sale_draft_lines', function (Blueprint $table) {
            $table->decimal('discount_amount', 18, 4)->default(0)->after('unit_price');
            $table->decimal('tax_amount', 18, 4)->default(0)->after('discount_amount');
        });

        // 3. Add payment_term_number, payment_term_type, and cost_center_id to sale_orders
        Schema::table('sale_orders', function (Blueprint $table) {
            $table->unsignedInteger('payment_term_number')->nullable()->after('discount_id');
            $table->string('payment_term_type', 20)->nullable()->after('payment_term_number');
            $table->foreignId('cost_center_id')->nullable()->after('payment_term_type')->constrained('cost_centers')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sale_orders', function (Blueprint $table) {
            $table->dropForeign(['cost_center_id']);
            $table->dropColumn(['cost_center_id', 'payment_term_type', 'payment_term_number']);
        });

        Schema::table('sale_draft_lines', function (Blueprint $table) {
            $table->dropColumn(['tax_amount', 'discount_amount']);
        });

        Schema::table('sale_drafts', function (Blueprint $table) {
            $table->dropColumn('is_held');
        });
    }
};

