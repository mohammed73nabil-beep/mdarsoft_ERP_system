<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('import_batches')) {
            Schema::create('import_batches', function (Blueprint $table) {
                $table->id();
                $table->string('batch_number', 50)->unique();
                $table->timestamp('imported_at')->useCurrent();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->unsignedInteger('invoices_count')->default(0);
                $table->decimal('total_amount', 15, 4)->default(0);
                $table->string('status', 30)->default('completed'); // completed, rolled_back
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('sale_orders') && !Schema::hasColumn('sale_orders', 'import_batch_id')) {
            Schema::table('sale_orders', function (Blueprint $table) {
                $table->foreignId('import_batch_id')->nullable()->after('warehouse_id')->constrained('import_batches')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sale_orders') && Schema::hasColumn('sale_orders', 'import_batch_id')) {
            Schema::table('sale_orders', function (Blueprint $table) {
                $table->dropForeign(['import_batch_id']);
                $table->dropColumn('import_batch_id');
            });
        }

        Schema::dropIfExists('import_batches');
    }
};
