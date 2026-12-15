<?php

namespace App\Console\Commands;

use App\Services\StockReconciliationService;
use App\Services\SystemBackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemResetDataCommand extends Command
{
    protected $signature = 'system:reset-data
        {--keep-master : Keep products, variations, contacts, contact groups, and representatives (default)}
        {--keep-catalog : Alias for --keep-master}
        {--wipe-catalog : Also delete products, variations, and contacts (except Walk-in Customer)}
        {--force : Required in production environment}
        {--skip-backup : Skip automatic pre-reset backup (testing only)}';

    protected $description = 'Safely reset all operational transactions and balances to a clean production baseline while preserving master configuration';

    /**
     * Operational tables to clear in reverse foreign-key order.
     */
    private const OPERATIONAL_TABLES = [
        // 1. System logs & queues
        'email_report_logs',
        'notifications',
        'activity_logs',
        'jobs',
        'failed_jobs',
        'cache',
        'cache_locks',
        'sessions',

        // 2. ZATCA operational documents
        'zatca_submission_logs',
        'zatca_documents',

        // 3. Sales, POS & Shipments
        'sale_return_payments',
        'sale_return_line_serials',
        'sale_return_lines',
        'sale_returns',
        'shipment_events',
        'shipments',
        'sale_payments',
        'sale_order_line_serials',
        'sale_order_lines',
        'sale_orders',
        'sale_draft_lines',
        'sale_drafts',
        'quotation_lines',
        'quotations',
        'pos_sessions',

        // 4. Purchases
        'purchase_payments',
        'purchase_return_lines',
        'purchase_returns',
        'purchase_landed_costs',
        'purchase_line_serials',
        'purchase_order_lines',
        'purchase_orders',
        'purchase_request_lines',
        'purchase_requests',

        // 5. Inventory & Serials
        'serial_events',
        'product_serials',
        'stock_movements',
        'stock_adjustment_lines',
        'stock_adjustments',
        'inventory_transfer_lines',
        'inventory_transfers',
        'damaged_stock_lines',
        'damaged_stock',
        'stock_balances',

        // 6. Finance & Accounting
        'check_transactions',
        'checks',
        'bank_transfers',
        'vouchers',
        'expenses',
        'contact_ledger_entries',
        'contact_visits',
        'journal_lines',
        'journal_entries',
    ];

    public function handle(
        SystemBackupService $backupService,
        StockReconciliationService $reconciliationService
    ): int {
        $wipeCatalog = (bool) $this->option('wipe-catalog');
        $isProduction = app()->environment('production');

        if ($isProduction && ! $this->option('force')) {
            $this->error('في بيئة الإنتاج (production) يجب تمرير الخيار --force لتنفيذ التصفير.');
            return self::FAILURE;
        }

        // Show pre-reset record counts summary
        $this->info('ملخص السجلات الحالية قبل التصفير:');
        $summaryRows = [];
        foreach (self::OPERATIONAL_TABLES as $table) {
            if (Schema::hasTable($table)) {
                $count = DB::table($table)->count();
                if ($count > 0) {
                    $summaryRows[] = [$table, $count];
                }
            }
        }
        if ($wipeCatalog) {
            foreach (['products', 'product_variations', 'contacts', 'contact_groups'] as $table) {
                if (Schema::hasTable($table)) {
                    $summaryRows[] = ["{$table} (wipe-catalog)", DB::table($table)->count()];
                }
            }
        }

        if (! empty($summaryRows)) {
            $this->table(['الجدول', 'عدد السجلات'], $summaryRows);
        } else {
            $this->line('لا توجد سجلات تشغيلية حالية في الجداول المستهدفة.');
        }

        // Production double confirmation
        if ($isProduction) {
            $confirm = (string) $this->ask('تحذير: أنت في بيئة الإنتاج! اكتب RESET-CONFIRMED للمتابعة');
            if (trim($confirm) !== 'RESET-CONFIRMED') {
                $this->warn('تم إلغاء العملية لعدم تطابق عبارة التأكيد.');
                return self::FAILURE;
            }
        }

        // 1. Mandatory pre-reset backup
        if (! $this->option('skip-backup')) {
            $this->info('جاري إنشاء نسخة احتياطية إلزامية قبل التصفير...');
            try {
                $manifest = $backupService->createBackup('manual', 'system:reset-data');
                $this->info("✓ تم حفظ النسخة الاحتياطية: {$manifest['filename']}");
            } catch (Throwable $e) {
                $this->error('✗ فشل إنشاء النسخة الاحتياطية قبل التصفير. تم إيقاف العملية لحماية البيانات: ' . $e->getMessage());
                return self::FAILURE;
            }
        }

        $isMysql = DB::getDriverName() === 'mysql';

        try {
            if ($isMysql) {
                DB::statement('SET FOREIGN_KEY_CHECKS=0');
                $this->dropImmutableTriggers();
            }

            // Clear all operational tables
            foreach (self::OPERATIONAL_TABLES as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->delete();
                }
            }

            // Reset document sequences to 0 so numbering starts at 1
            if (Schema::hasTable('document_sequences')) {
                DB::table('document_sequences')->update(['last_number' => 0]);
            }

            // Reset ZATCA EGS unit counters & PIH to initial state
            if (Schema::hasTable('zatca_egs_units')) {
                DB::table('zatca_egs_units')->update([
                    'icv_counter' => 0,
                    'last_invoice_hash' => base64_encode(hash('sha256', '0', true)),
                ]);
            }

            // Reset treasury & bank current balances to 0
            if (Schema::hasTable('treasuries') && Schema::hasColumn('treasuries', 'current_balance')) {
                DB::table('treasuries')->update(['current_balance' => 0]);
            }
            if (Schema::hasTable('bank_accounts') && Schema::hasColumn('bank_accounts', 'current_balance')) {
                DB::table('bank_accounts')->update(['current_balance' => 0]);
            }

            // Ensure active/latest fiscal year is open and ready
            if (Schema::hasTable('fiscal_years')) {
                $latestFyId = DB::table('fiscal_years')->max('id');
                if ($latestFyId) {
                    DB::table('fiscal_years')->where('id', $latestFyId)->update([
                        'status' => 'open',
                        'closed_at' => null,
                        'closed_by' => null,
                    ]);
                }
            }

            // Handle optional catalog tables
            if ($wipeCatalog) {
                if (Schema::hasTable('product_variations')) {
                    DB::table('product_variations')->delete();
                }
                if (Schema::hasTable('products')) {
                    DB::table('products')->delete();
                }
                if (Schema::hasTable('contacts')) {
                    DB::table('contacts')
                        ->where(function ($q) {
                            $q->where('code', '!=', 'WALK-IN')
                                ->orWhereNull('code');
                        })
                        ->where('name', 'not like', '%نقدي%')
                        ->where('name', 'not like', '%Walk-in%')
                        ->delete();

                    DB::table('contacts')->update(['opening_balance' => 0]);
                }
                if (Schema::hasTable('contact_groups')) {
                    DB::table('contact_groups')->delete();
                }
            } else {
                if (Schema::hasTable('contacts') && Schema::hasColumn('contacts', 'opening_balance')) {
                    DB::table('contacts')->update(['opening_balance' => 0]);
                }
            }
        } finally {
            if ($isMysql) {
                $this->recreateImmutableTriggers();
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }

        // Post-reset verification: Accounting Trial Balance == 0
        $trialDiff = 0.0;
        if (Schema::hasTable('journal_lines')) {
            $sums = DB::table('journal_lines')
                ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
                ->first();
            $trialDiff = round((float) ($sums->total_debit ?? 0) - (float) ($sums->total_credit ?? 0), 2);
        }

        if (abs($trialDiff) > 0.001) {
            $this->error("✗ فشل فحص التوازن المحاسبي بعد التصفير! الفرق: {$trialDiff}");
            return self::FAILURE;
        }
        $this->info('✓ التوازن المحاسبي سليم (الفرق = 0.00).');

        // Post-reset verification: Stock Reconciliation == clean
        $stockResult = $reconciliationService->reconcile();
        if (! ($stockResult['is_clean'] ?? false)) {
            $this->error('✗ تم اكتشاف فروقات في مطابقة المخزون بعد التصفير!');
            return self::FAILURE;
        }
        $this->info('✓ مطابقة المخزون سليمة (0 فروقات).');

        if (! app()->environment('testing')) {
            Artisan::call('optimize:clear');
            $this->info('✓ تم مسح الكاش بنجاح.');
        }

        $this->info('✓ تم تصفير البيانات التشغيلية للنظام بنجاح والنظام جاهز للتسليم.');
        return self::SUCCESS;
    }

    private function dropImmutableTriggers(): void
    {
        foreach ([
            'trg_jl_no_update',
            'trg_jl_no_delete',
            'trg_je_no_update',
            'trg_je_no_delete',
            'trg_stock_movements_prevent_update',
            'trg_stock_movements_prevent_delete',
            'trg_serial_events_prevent_update',
            'trg_serial_events_prevent_delete',
        ] as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }
    }

    private function recreateImmutableTriggers(): void
    {
        $this->dropImmutableTriggers();

        if (Schema::hasTable('journal_lines') && Schema::hasTable('journal_entries')) {
            DB::unprepared("
                CREATE TRIGGER trg_jl_no_update
                BEFORE UPDATE ON journal_lines
                FOR EACH ROW
                BEGIN
                    DECLARE v_status VARCHAR(20);
                    SELECT status INTO v_status FROM journal_entries WHERE id = OLD.journal_entry_id;
                    IF v_status IN ('posted', 'reversed') THEN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'لا يمكن تعديل سطر قيد مرحَّل أو معكوس';
                    END IF;
                END
            ");

            DB::unprepared("
                CREATE TRIGGER trg_jl_no_delete
                BEFORE DELETE ON journal_lines
                FOR EACH ROW
                BEGIN
                    DECLARE v_status VARCHAR(20);
                    SELECT status INTO v_status FROM journal_entries WHERE id = OLD.journal_entry_id;
                    IF v_status IN ('posted', 'reversed') THEN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'لا يمكن حذف سطر قيد مرحَّل أو معكوس';
                    END IF;
                END
            ");

            DB::unprepared("
                CREATE TRIGGER trg_je_no_update
                BEFORE UPDATE ON journal_entries
                FOR EACH ROW
                BEGIN
                    IF OLD.status = 'posted' AND NEW.status = 'posted' THEN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'لا يمكن تعديل قيد مرحَّل';
                    END IF;
                    IF OLD.status = 'posted' AND NEW.status = 'draft' THEN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'لا يمكن إرجاع القيد المرحَّل إلى مسودة';
                    END IF;
                    IF OLD.status = 'reversed' THEN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'لا يمكن تعديل أو تغيير حالة القيد المعكوس';
                    END IF;
                END
            ");

            DB::unprepared("
                CREATE TRIGGER trg_je_no_delete
                BEFORE DELETE ON journal_entries
                FOR EACH ROW
                BEGIN
                    IF OLD.status IN ('posted', 'reversed') THEN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'لا يمكن حذف قيد مرحَّل أو معكوس';
                    END IF;
                END
            ");
        }

        if (Schema::hasTable('stock_movements')) {
            DB::unprepared("
                CREATE TRIGGER trg_stock_movements_prevent_update
                BEFORE UPDATE ON stock_movements
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'stock_movements is an immutable ledger and cannot be updated.';
                END
            ");

            DB::unprepared("
                CREATE TRIGGER trg_stock_movements_prevent_delete
                BEFORE DELETE ON stock_movements
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'stock_movements is an immutable ledger and cannot be deleted.';
                END
            ");
        }

        if (Schema::hasTable('serial_events')) {
            DB::unprepared("
                CREATE TRIGGER trg_serial_events_prevent_update
                BEFORE UPDATE ON serial_events
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'serial_events is an immutable ledger and cannot be updated.';
                END
            ");

            DB::unprepared("
                CREATE TRIGGER trg_serial_events_prevent_delete
                BEFORE DELETE ON serial_events
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'serial_events is an immutable ledger and cannot be deleted.';
                END
            ");
        }
    }
}
