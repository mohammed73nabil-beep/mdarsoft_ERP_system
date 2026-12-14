<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Add 'packed' and 'cancelled' to shipments status enum (ADR-42 update).
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE shipments MODIFY COLUMN status ENUM('pending', 'packed', 'shipped', 'delivered', 'cancelled', 'returned') NOT NULL DEFAULT 'pending'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE shipments SET status = 'pending' WHERE status IN ('packed', 'cancelled')");
            DB::statement("ALTER TABLE shipments MODIFY COLUMN status ENUM('pending', 'shipped', 'delivered', 'returned') NOT NULL DEFAULT 'pending'");
        }
    }
};

