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
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 50)->unique();
            $table->date('date');
            $table->date('delivery_date')->nullable();
            $table->foreignId('supplier_id')->constrained('contacts')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('fiscal_year_id')->constrained('fiscal_years')->restrictOnDelete();
            $table->enum('status', ['ordered', 'partial', 'completed', 'cancelled'])->default('ordered');
            $table->integer('payment_term_number')->nullable();
            $table->enum('payment_term_type', ['days', 'months'])->nullable();
            $table->text('shipping_details')->nullable();
            $table->text('shipping_address')->nullable();
            $table->decimal('shipping_charges', 18, 4)->default(0);
            $table->string('shipping_status', 50)->nullable();
            $table->string('delivered_to', 191)->nullable();
            $table->string('shipping_documents', 500)->nullable();
            $table->string('document', 500)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('cost_center_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_request_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained('purchase_requests')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('variation_id')->nullable()->constrained('product_variations')->nullOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->decimal('unit_cost', 18, 4);
            $table->decimal('discount_percent', 8, 4)->default(0);
            $table->foreignId('tax_id')->nullable();
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('line_total', 18, 4);
            $table->timestamps();
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->foreignId('purchase_request_id')->nullable()->after('contact_id')->constrained('purchase_requests')->nullOnDelete();
        });

        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->foreignId('purchase_request_line_id')->nullable()->after('variation_id')->constrained('purchase_request_lines')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->dropForeign(['purchase_request_line_id']);
            $table->dropColumn('purchase_request_line_id');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropForeign(['purchase_request_id']);
            $table->dropColumn('purchase_request_id');
        });

        Schema::dropIfExists('purchase_request_lines');
        Schema::dropIfExists('purchase_requests');
    }
};
