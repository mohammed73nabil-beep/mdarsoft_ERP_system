<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('variation_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191)->unique();
            $table->timestamps();
        });

        Schema::create('variation_template_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variation_template_id')->constrained('variation_templates')->cascadeOnDelete();
            $table->string('value', 191);
            $table->timestamps();

            $table->unique(['variation_template_id', 'value'], 'var_tpl_val_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('variation_template_values');
        Schema::dropIfExists('variation_templates');
    }
};
