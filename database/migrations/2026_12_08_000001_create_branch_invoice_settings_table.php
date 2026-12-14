<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_invoice_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->unique()->constrained('branches')->cascadeOnDelete();
            $table->string('printer_type', 50)->default('browser');
            $table->boolean('auto_print')->default(false);
            $table->string('sale_invoice_layout', 100)->default('default');
            $table->string('pos_invoice_layout', 100)->default('default');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_invoice_settings');
    }
};
