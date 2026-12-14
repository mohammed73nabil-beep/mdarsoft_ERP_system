<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase D2 – Idempotency guard for auto-generated journal entries.
 *
 * Adds entry_subtype (VARCHAR 40) + a unique index on
 * (journalable_type, journalable_id, entry_subtype) so that posting the same
 * document twice never produces a duplicate journal entry.
 *
 * Known subtypes:
 *   sale_revenue | sale_cogs | purchase_inventory |
 *   sale_return_revenue | sale_return_cogs | purchase_return |
 *   stock_adjustment | opening_stock | damaged_stock |
 *   customer_payment | supplier_payment
 *
 * NULL entry_subtype is allowed for hand-crafted / legacy entries – the
 * unique constraint only fires when the value is NOT NULL (MySQL behaviour).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->string('entry_subtype', 40)->nullable()->after('journalable_id');

            // Partial unique: MySQL ignores NULLs in unique indexes automatically.
            $table->unique(
                ['journalable_type', 'journalable_id', 'entry_subtype'],
                'uq_je_journalable_subtype'
            );
        });
    }

    public function down(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropUnique('uq_je_journalable_subtype');
            $table->dropColumn('entry_subtype');
        });
    }
};
