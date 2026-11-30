<?php

namespace App\Services;

use App\Exceptions\ClosedFiscalYearException;
use App\Exceptions\HeaderAccountPostingException;
use App\Exceptions\ImmutableJournalException;
use App\Exceptions\UnbalancedJournalException;
use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class JournalService
{
    public function __construct(
        protected DocumentSequenceService $sequenceService
    ) {
    }

    /**
     * Create a draft journal entry with its lines inside a transaction.
     *
     * @param array $entryData [date, fiscal_year_id, branch_id, description, journalable_type, journalable_id]
     * @param array $lines [['account_id', 'debit', 'credit', 'description'?, 'contact_id'?], ...]
     */
    public function create(array $entryData, array $lines): JournalEntry
    {
        return DB::transaction(function () use ($entryData, $lines) {
            $this->validateLines($lines);

            $fiscalYear = FiscalYear::findOrFail($entryData['fiscal_year_id']);
            if ($fiscalYear->status === 'closed') {
                throw new ClosedFiscalYearException();
            }

            if (empty($entryData['branch_id'])) {
                throw new DomainException('يجب تحديد الفرع لإنشاء القيد اليومي.');
            }

            $entryNumber = $this->sequenceService->getNextNumber(
                $entryData['branch_id'],
                $entryData['fiscal_year_id'],
                'journal_entry'
            );

            $entry = JournalEntry::create([
                'entry_number'     => $entryNumber,
                'date'             => $entryData['date'],
                'fiscal_year_id'   => $entryData['fiscal_year_id'],
                'branch_id'        => $entryData['branch_id'],
                'description'      => $entryData['description'] ?? null,
                'journalable_type' => $entryData['journalable_type'] ?? null,
                'journalable_id'   => $entryData['journalable_id'] ?? null,
                'entry_subtype'    => $entryData['entry_subtype'] ?? null,
                'status'           => 'draft',
                'created_by'       => Auth::id() ?? $entryData['created_by'] ?? 1,
            ]);

            foreach ($lines as $line) {
                JournalLine::create([
                    'journal_entry_id' => $entry->id,
                    'account_id'       => $line['account_id'],
                    'debit'            => $line['debit'] ?? 0,
                    'credit'           => $line['credit'] ?? 0,
                    'description'      => $line['description'] ?? null,
                    'contact_id'       => $line['contact_id'] ?? null,
                ]);
            }

            return $entry->fresh(['lines']);
        });
    }

    /**
     * Post a draft journal entry.
     */
    public function post(JournalEntry $entry): JournalEntry
    {
        return DB::transaction(function () use ($entry) {
            if ($entry->status !== 'draft') {
                throw new ImmutableJournalException('يمكن ترحيل القيود في وضع المسودة فقط.');
            }

            if (empty($entry->branch_id)) {
                throw new DomainException('يجب تحديد الفرع لترحيل القيد اليومي.');
            }

            $fiscalYear = FiscalYear::findOrFail($entry->fiscal_year_id);
            if ($fiscalYear->status === 'closed') {
                throw new ClosedFiscalYearException();
            }

            $entryDate = is_string($entry->date) ? $entry->date : $entry->date->format('Y-m-d');
            $startDate = is_string($fiscalYear->start_date) ? $fiscalYear->start_date : $fiscalYear->start_date->format('Y-m-d');
            $endDate = is_string($fiscalYear->end_date) ? $fiscalYear->end_date : $fiscalYear->end_date->format('Y-m-d');

            if ($entryDate < $startDate || $entryDate > $endDate) {
                throw new DomainException('تاريخ القيد خارج نطاق السنة المالية المحددة.');
            }

            $lines = $entry->lines()->with('account')->get();

            if ($lines->count() < 2) {
                throw new UnbalancedJournalException('يجب أن يحتوي القيد على سطرين على الأقل للترحيل.');
            }

            foreach ($lines as $line) {
                $account = $line->account;
                if (!$account) {
                    throw new DomainException("الحساب المحدد في السطر غير موجود.");
                }

                if ($account->is_header) {
                    throw new HeaderAccountPostingException(
                        "لا يمكن الترحيل على حساب رئيسي: [{$account->code}] {$account->name}"
                    );
                }

                if (!$account->is_active) {
                    throw new DomainException(
                        "لا يمكن الترحيل على حساب غير نشط: [{$account->code}] {$account->name}"
                    );
                }
            }

            $totalDebit = round($lines->sum('debit'), 2);
            $totalCredit = round($lines->sum('credit'), 2);

            if ($totalDebit !== $totalCredit) {
                throw new UnbalancedJournalException(
                    "القيد غير متوازن — مجموع المدين ({$totalDebit}) لا يساوي مجموع الدائن ({$totalCredit})."
                );
            }

            $entry->update([
                'status'    => 'posted',
                'posted_at' => now(),
                'posted_by' => Auth::id() ?? $entry->created_by,
            ]);

            return $entry->fresh(['lines']);
        });
    }

    /**
     * Reverse a posted entry with a mirror entry swapping debit/credit.
     */
    public function reverse(JournalEntry $entry, ?string $description = null): JournalEntry
    {
        return DB::transaction(function () use ($entry, $description) {
            if ($entry->status !== 'posted') {
                throw new ImmutableJournalException('يمكن عكس القيود المرحَّلة فقط.');
            }

            if ($entry->reversed_entry_id !== null) {
                throw new ImmutableJournalException('تم عكس هذا القيد مسبقاً — لا يمكن عكسه مرة أخرى.');
            }

            $fiscalYear = FiscalYear::findOrFail($entry->fiscal_year_id);
            if ($fiscalYear->status === 'closed') {
                throw new ClosedFiscalYearException();
            }

            $originalLines = $entry->lines()->get();
            $reversedLines = [];

            foreach ($originalLines as $l) {
                $reversedLines[] = [
                    'account_id'  => $l->account_id,
                    'debit'       => $l->credit,
                    'credit'      => $l->debit,
                    'description' => $l->description ? "عكس: {$l->description}" : null,
                    'contact_id'  => $l->contact_id,
                ];
            }

            $reversedEntry = $this->create([
                'date'             => now()->format('Y-m-d'),
                'fiscal_year_id'   => $entry->fiscal_year_id,
                'branch_id'        => $entry->branch_id,
                'description'      => $description ?? "قيد عكسي للقيد رقم: {$entry->entry_number}",
                'journalable_type' => $entry->journalable_type,
                'journalable_id'   => $entry->journalable_id,
            ], $reversedLines);

            $this->post($reversedEntry);

            // Update original entry status and point to reversal entry
            DB::table('journal_entries')
                ->where('id', $entry->id)
                ->update([
                    'status'            => 'reversed',
                    'reversed_entry_id' => $reversedEntry->id,
                    'updated_at'        => now(),
                ]);

            return $reversedEntry->fresh(['lines']);
        });
    }

    /**
     * Calculate account balance from posted journal_lines.
     * Balance = Sum(Debit) - Sum(Credit).
     */
    public function accountBalance(Account|int $account, ?string $asOf = null): float
    {
        $accountId = $account instanceof Account ? $account->id : $account;

        $query = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->whereIn('journal_entries.status', ['posted', 'reversed'])
            ->where('journal_lines.account_id', $accountId);

        if ($asOf) {
            $query->where('journal_entries.date', '<=', $asOf);
        }

        $result = $query->selectRaw('COALESCE(SUM(debit), 0) - COALESCE(SUM(credit), 0) as balance')->first();

        return round((float) ($result->balance ?? 0), 4);
    }

    /**
     * Generate trial balance as of a given date from posted entries.
     */
    public function trialBalance(?string $asOf = null): array
    {
        $query = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->whereIn('journal_entries.status', ['posted', 'reversed']);

        if ($asOf) {
            $query->where('journal_entries.date', '<=', $asOf);
        }

        $rows = $query->select([
            'journal_lines.account_id',
            'accounts.code as account_code',
            'accounts.name as account_name',
            DB::raw('COALESCE(SUM(journal_lines.debit), 0) as total_debit'),
            DB::raw('COALESCE(SUM(journal_lines.credit), 0) as total_credit'),
        ])
            ->groupBy('journal_lines.account_id', 'accounts.code', 'accounts.name')
            ->orderBy('accounts.code')
            ->get();

        return $rows->map(fn ($r) => [
            'account_id'   => (int) $r->account_id,
            'account_code' => $r->account_code,
            'account_name' => $r->account_name,
            'debit'        => round((float) $r->total_debit, 4),
            'credit'       => round((float) $r->total_credit, 4),
        ])->all();
    }

    /**
     * Validate lines array for negative amounts or conflicting debit/credit.
     */
    private function validateLines(array $lines): void
    {
        if (empty($lines)) {
            throw new DomainException('يجب إضافة أسطر للقيد اليومي.');
        }

        foreach ($lines as $index => $line) {
            $debit = (float) ($line['debit'] ?? 0);
            $credit = (float) ($line['credit'] ?? 0);

            if ($debit < 0 || $credit < 0) {
                throw new DomainException("السطر [" . ($index + 1) . "]: لا يمكن أن تكون المبالغ سالبة.");
            }

            if ($debit > 0 && $credit > 0) {
                throw new DomainException("السطر [" . ($index + 1) . "]: لا يمكن تسجيل مدين ودائن معاً في سطر واحد.");
            }
        }
    }
}
