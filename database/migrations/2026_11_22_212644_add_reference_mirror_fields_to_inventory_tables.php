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
        // 1. Add reference mirror fields to stock_adjustments
        Schema::table('stock_adjustments', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_adjustments', 'shipping_status')) {
                $table->string('shipping_status', 50)->nullable()->after('status');
            }
            if (!Schema::hasColumn('stock_adjustments', 'shipping_company')) {
                $table->string('shipping_company', 100)->nullable()->after('shipping_status');
            }
            if (!Schema::hasColumn('stock_adjustments', 'payment_method')) {
                $table->string('payment_method', 50)->nullable()->after('notes');
            }
            if (!Schema::hasColumn('stock_adjustments', 'payment_status')) {
                $table->string('payment_status', 50)->nullable()->after('payment_method');
            }
            if (!Schema::hasColumn('stock_adjustments', 'total_before_tax')) {
                $table->decimal('total_before_tax', 15, 4)->default(0)->after('payment_status');
            }
            if (!Schema::hasColumn('stock_adjustments', 'tax_amount')) {
                $table->decimal('tax_amount', 15, 4)->default(0)->after('total_before_tax');
            }
            if (!Schema::hasColumn('stock_adjustments', 'discount_amount')) {
                $table->decimal('discount_amount', 15, 4)->default(0)->after('tax_amount');
            }
            if (!Schema::hasColumn('stock_adjustments', 'final_total')) {
                $table->decimal('final_total', 15, 4)->default(0)->after('discount_amount');
            }
            if (!Schema::hasColumn('stock_adjustments', 'paid_amount')) {
                $table->decimal('paid_amount', 15, 4)->default(0)->after('final_total');
            }
            if (!Schema::hasColumn('stock_adjustments', 'due_amount')) {
                $table->decimal('due_amount', 15, 4)->default(0)->after('paid_amount');
            }
            if (!Schema::hasColumn('stock_adjustments', 'return_due_amount')) {
                $table->decimal('return_due_amount', 15, 4)->default(0)->after('due_amount');
            }
        });

        // 2. Add item_no, supplier_code, custom_field_4 to stock_adjustment_lines
        Schema::table('stock_adjustment_lines', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_adjustment_lines', 'item_no')) {
                $table->string('item_no', 50)->nullable()->after('variation_id');
            }
            if (!Schema::hasColumn('stock_adjustment_lines', 'supplier_code')) {
                $table->string('supplier_code', 50)->nullable()->after('item_no');
            }
            if (!Schema::hasColumn('stock_adjustment_lines', 'custom_field_4')) {
                $table->string('custom_field_4', 100)->nullable()->after('supplier_code');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_adjustments', function (Blueprint $table) {
            $cols = [
                'shipping_status',
                'shipping_company',
                'payment_method',
                'payment_status',
                'total_before_tax',
                'tax_amount',
                'discount_amount',
                'final_total',
                'paid_amount',
                'due_amount',
                'return_due_amount',
            ];
            foreach ($cols as $c) {
                if (Schema::hasColumn('stock_adjustments', $c)) {
                    $table->dropColumn($c);
                }
            }
        });

        Schema::table('stock_adjustment_lines', function (Blueprint $table) {
            $cols = ['item_no', 'supplier_code', 'custom_field_4'];
                        foreach ($cols as $c) {
                                        if (Schema::hasColumn('stock_adjustment_lines', $c)) {
                                                            $table->dropColumn($c);
                                                                            }
                                                                                        }
                                                                                                });
                                                                                                    }
                                                                                                    };
