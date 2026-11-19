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
        Schema::table('sale_orders', function (Blueprint $table) {
            $table->foreignId('selling_price_group_id')
                ->nullable()
                ->after('cost_center_id')
                ->constrained('selling_price_groups')
                ->nullOnDelete();

            $table->text('staff_notes')->nullable()->after('notes');
            $table->string('document_path', 500)->nullable()->after('staff_notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sale_orders', function (Blueprint $table) {
            $table->dropForeign(['selling_price_group_id']);
            $table->dropColumn(['selling_price_group_id', 'staff_notes', 'document_path']);
        });
    }
};

