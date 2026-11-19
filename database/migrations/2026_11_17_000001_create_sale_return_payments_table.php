<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sale_return_payments')) {
            Schema::create('sale_return_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sale_return_id')->constrained('sale_returns')->cascadeOnDelete();
                $table->date('date');
                $table->decimal('amount', 18, 4);
                $table->foreignId('payment_method_id')->constrained('payment_methods');
                $table->string('reference', 100)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['sale_return_id', 'date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_return_payments');
    }
};
