<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('sub_category_id')->nullable()->after('category_id')->constrained('product_categories')->restrictOnDelete();
            $table->string('barcode_type', 30)->default('C128')->after('barcode');
            $table->string('egscode', 100)->nullable()->after('barcode_type');
            $table->string('item_no', 100)->nullable()->after('egscode');
            $table->string('supplier_product_code', 100)->nullable()->after('item_no');
            $table->enum('tax_type', ['exclusive', 'inclusive'])->default('exclusive')->after('tax_id');
            $table->decimal('weight', 10, 4)->nullable()->after('tracking_type');
            $table->integer('preparation_time_in_minutes')->nullable()->after('weight');
            $table->string('brochure', 500)->nullable()->after('image');

            $table->index('item_no');
            $table->index('supplier_product_code');
            $table->index('egscode');
        });

        Schema::create('product_rack_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->string('rack_location', 191);
            $table->timestamps();

            $table->unique(['product_id', 'warehouse_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_rack_locations');

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['sub_category_id']);
            $table->dropIndex(['item_no']);
            $table->dropIndex(['supplier_product_code']);
            $table->dropIndex(['egscode']);

            $table->dropColumn([
                'sub_category_id',
                'barcode_type',
                'egscode',
                'item_no',
                'supplier_product_code',
                'tax_type',
                'weight',
                'preparation_time_in_minutes',
                'brochure',
            ]);
        });
    }
};
