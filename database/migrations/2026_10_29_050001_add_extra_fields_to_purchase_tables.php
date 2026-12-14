<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->unsignedInteger('payment_term_number')->nullable()->after('notes');
            $table->enum('payment_term_type', ['days', 'months'])->nullable()->after('payment_term_number');
            $table->enum('discount_type', ['fixed', 'percentage'])->default('fixed')->after('payment_term_type');
            $table->decimal('discount_rate', 18, 4)->default(0)->after('discount_type');
            $table->decimal('shipping_charges', 18, 4)->default(0)->after('shipping_amount');
            $table->text('shipping_details')->nullable()->after('shipping_charges');
            $table->text('shipping_address')->nullable()->after('shipping_details');
            $table->string('document', 500)->nullable()->after('shipping_address');
            $table->foreignId('cost_center_id')->nullable()->after('user_id');
        });

        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->decimal('discount_percent', 8, 4)->default(0)->after('unit_cost');
            $table->decimal('profit_margin', 8, 4)->default(0)->after('total_amount');
            $table->decimal('selling_price_inc_tax', 18, 4)->default(0)->after('profit_margin');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->dropColumn(['discount_percent', 'profit_margin', 'selling_price_inc_tax']);
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn([
                'payment_term_number',
                'payment_term_type',
                'discount_type',
                'discount_rate',
                'shipping_charges',
                'shipping_details',
                'shipping_address',
                'document',
                'cost_center_id',
            ]);
        });
    }
};
