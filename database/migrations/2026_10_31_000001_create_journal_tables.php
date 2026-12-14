<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('entry_number', 30);
            $table->date('date');
            $table->foreignId('fiscal_year_id')->constrained('fiscal_years');
            $table->foreignId('branch_id')->nullable()->constrained('branches');
            $table->text('description')->nullable();
            $table->string('journalable_type', 50)->nullable();
            $table->unsignedBigInteger('journalable_id')->nullable();
            $table->enum('status', ['draft', 'posted', 'reversed'])->default('draft');
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users');
            $table->unsignedBigInteger('reversed_entry_id')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->unique(['fiscal_year_id', 'branch_id', 'entry_number'], 'uq_je_fy_branch_entry_no');

            $table->index(['journalable_type', 'journalable_id']);
            $table->index(['date', 'status', 'fiscal_year_id']);
            $table->index('branch_id');
        });

        // Add foreign key for reversed_entry_id to self
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->foreign('reversed_entry_id')->references('id')->on('journal_entries')->nullOnDelete();
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounts');
            $table->decimal('debit', 18, 4)->default(0);
            $table->decimal('credit', 18, 4)->default(0);
            $table->text('description')->nullable();
            $table->foreignId('contact_id')->nullable()->constrained('contacts');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['journal_entry_id', 'account_id']);
        });

        // MySQL CHECK constraints
        DB::statement('ALTER TABLE journal_lines ADD CONSTRAINT chk_jl_debit_nonneg CHECK (debit >= 0)');
        DB::statement('ALTER TABLE journal_lines ADD CONSTRAINT chk_jl_credit_nonneg CHECK (credit >= 0)');
        DB::statement('ALTER TABLE journal_lines ADD CONSTRAINT chk_jl_not_both_nonzero CHECK (NOT (debit > 0 AND credit > 0))');

        // Trigger 1: Prevent UPDATE on journal_lines of posted or reversed entries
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

        // Trigger 2: Prevent DELETE on journal_lines of posted or reversed entries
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

        // Trigger 3: Prevent UPDATE on journal_entries once posted or reversed,
        // allowing only draft -> posted transition, or posted -> reversed transition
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

        // Trigger 4: Prevent DELETE on posted or reversed journal_entries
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

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_jl_no_update');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_jl_no_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_je_no_update');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_je_no_delete');

        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
    }
};
