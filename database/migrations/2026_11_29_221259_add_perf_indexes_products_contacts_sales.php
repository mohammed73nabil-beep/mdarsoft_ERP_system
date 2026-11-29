<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Performance indexes — confirmed by EXPLAIN on 50k/100k row perf DB.
 *
 * Evidence:
 *  - products (is_active=1 AND deleted_at IS NULL): type=ALL, rows=49765, 115ms → needs composite index
 *  - contacts (type='customer' AND deleted_at IS NULL): type=ALL, rows=5208, 14ms → needs composite index
 *  - sale_orders SUM×3 (branch_id=1 AND deleted_at IS NULL): 14,000ms each → covering index + combined query (Fix 5)
 *
 * Safe: index-only migration. No data changes. Rollback drops indexes.
 * Note: On large tables, MySQL may briefly lock metadata during index build.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Fix 3: products — full scan on is_active + deleted_at for Sales Create / POS product list
        // EXPLAIN before: type=ALL, key=NULL, rows=49765 (115ms at 50k products)
        // EXPLAIN after: type=ref/range, rows=~50k active → with IS NULL still needs partial index support
        // MySQL doesn't support partial indexes, but a covering composite index (is_active, deleted_at)
        // allows the optimizer to use it for WHERE is_active=1 AND deleted_at IS NULL
        Schema::table('products', function (Blueprint $table) {
            $table->index(['is_active', 'deleted_at'], 'products_is_active_deleted_at_index');
        });

        // Fix 4: contacts — full scan on type filter for customer/supplier dropdowns
        // EXPLAIN before: type=ALL, key=NULL, rows=5208 (14ms at 5k contacts)
        // The existing index contacts_type_contact_group_id_index covers (type, contact_group_id)
        // but NOT deleted_at, so queries with deleted_at IS NULL still scan everything.
        // Adding (type, is_active, deleted_at) covers the common dropdown query.
        Schema::table('contacts', function (Blueprint $table) {
            $table->index(['type', 'is_active', 'deleted_at'], 'contacts_type_is_active_deleted_at_index');
        });

        // Fix 3b: sale_orders — covering index for SUM aggregate queries (Sales Index metrics)
        // EXPLAIN before: type=ref on branch_id_date_index, rows=49542, actual=14,202ms per SUM
        // A covering index with (branch_id, deleted_at) + included columns (total_amount, paid_amount,
        // payment_status) lets MySQL read index pages only, avoiding full row fetches.
        // MySQL BTREE doesn't support include columns like SQL Server, but a composite index
        // (branch_id, deleted_at, payment_status, total_amount, paid_amount) allows index-only reads
        // for the SUM query pattern when all selected cols are in the index.
        Schema::table('sale_orders', function (Blueprint $table) {
            $table->index(
                ['branch_id', 'deleted_at', 'payment_status', 'total_amount', 'paid_amount'],
                'so_branch_metrics_covering_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_is_active_deleted_at_index');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropIndex('contacts_type_is_active_deleted_at_index');
        });

        Schema::table('sale_orders', function (Blueprint $table) {
            $table->dropIndex('so_branch_metrics_covering_idx');
        });
    }
};
