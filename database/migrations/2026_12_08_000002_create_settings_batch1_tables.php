<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_layouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('name', 150);
            $table->text('header_text')->nullable();
            $table->text('footer_text')->nullable();
            $table->boolean('show_logo')->default(true);
            $table->boolean('show_tax_number')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('barcode_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('description', 255)->nullable();
            $table->enum('sticker_type', ['continuous', 'sheet'])->default('sheet');
            $table->decimal('width', 8, 2)->default(50.00);
            $table->decimal('height', 8, 2)->default(25.00);
            $table->decimal('paper_width', 8, 2)->default(210.00);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('receipt_printers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('name', 150);
            $table->enum('connection_type', ['network', 'windows', 'linux'])->default('network');
            $table->string('capability_profile', 50)->default('default');
            $table->unsignedInteger('char_per_line')->default(42);
            $table->string('ip_address', 45)->nullable();
            $table->unsignedInteger('port')->nullable()->default(9100);
            $table->string('path', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('tax_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('name', 150);
            $table->decimal('rate', 5, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tax_group_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_group_id')->constrained('tax_groups')->cascadeOnDelete();
            $table->foreignId('tax_id')->constrained('taxes')->cascadeOnDelete();
            $table->unique(['tax_group_id', 'tax_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_group_items');
        Schema::dropIfExists('tax_groups');
        Schema::dropIfExists('receipt_printers');
        Schema::dropIfExists('barcode_settings');
        Schema::dropIfExists('invoice_layouts');
    }
};
