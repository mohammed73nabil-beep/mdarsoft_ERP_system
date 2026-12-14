<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('discounts', function (Blueprint $table) {
            if (!Schema::hasColumn('discounts', 'priority')) {
                $table->integer('priority')->default(1)->after('value');
            }
            if (!Schema::hasColumn('discounts', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('priority')->constrained('branches')->nullOnDelete();
            }
            if (!Schema::hasColumn('discounts', 'brand_id')) {
                $table->foreignId('brand_id')->nullable()->after('branch_id')->constrained('brands')->nullOnDelete();
            }
            if (!Schema::hasColumn('discounts', 'category_id')) {
                $table->foreignId('category_id')->nullable()->after('brand_id')->constrained('product_categories')->nullOnDelete();
            }
            if (!Schema::hasColumn('discounts', 'selling_price_group_id')) {
                $table->foreignId('selling_price_group_id')->nullable()->after('category_id')->constrained('selling_price_groups')->nullOnDelete();
            }
            if (!Schema::hasColumn('discounts', 'applicable_in_cg')) {
                $table->boolean('applicable_in_cg')->default(false)->after('is_active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('discounts', function (Blueprint $table) {
            if (Schema::hasColumn('discounts', 'selling_price_group_id')) {
                $table->dropForeign(['selling_price_group_id']);
                $table->dropColumn('selling_price_group_id');
            }
            if (Schema::hasColumn('discounts', 'category_id')) {
                $table->dropForeign(['category_id']);
                $table->dropColumn('category_id');
            }
            if (Schema::hasColumn('discounts', 'brand_id')) {
                $table->dropForeign(['brand_id']);
                $table->dropColumn('brand_id');
            }
            if (Schema::hasColumn('discounts', 'branch_id')) {
                $table->dropForeign(['branch_id']);
                $table->dropColumn('branch_id');
            }
            if (Schema::hasColumn('discounts', 'priority')) {
                $table->dropColumn('priority');
            }
            if (Schema::hasColumn('discounts', 'applicable_in_cg')) {
                $table->dropColumn('applicable_in_cg');
            }
        });
    }
};
