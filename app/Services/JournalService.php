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

            $fiscalYear = FiscalYear::whereKey($entryData['fiscal_year_id'])->lockForUpdate()->firstOrFail();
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
            $entry = JournalEntry::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)
                ->whereKey($entry->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($entry->status !== 'draft') {
                throw new ImmutableJournalException('يمكن ترحيل القيود في وضع المسودة فقط.');
            }

            if (empty($entry->branch_id)) {
                throw new DomainException('يجب تحديد الفرع لترحيل القيد اليومي.');
            }

            $fiscalYear = FiscalYear::whereKey($entry->fiscal_year_id)->lockForUpdate()->firstOrFail();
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

            $totalDebitUnits = 0;
            $totalCreditUnits = 0;

            foreach ($lines as $line) {
                $account = $line->account;
                if (!$account) {
                    throw new DomainException("الحساب المحدد في السطر غير موجود.");
                }

                if ($account->is_header || $account->is_parent || $account->children()->exists()) {
                    throw new HeaderAccountPostingException(
                        "لا يمكن الترحيل على حساب رئيسي: [{$account->code}] {$account->name}"
                    );
                }

                if (!$account->is_active) {
                    throw new DomainException(
                        "لا يمكن الترحيل على حساب غير نشط: [{$account->code}] {$account->name}"
                    );
                }

                $totalDebitUnits += $this->decimalToScaledUnits((string) $line->debit);
                $totalCreditUnits += $this->decimalToScaledUnits((string) $line->credit);
            }

            if ($totalDebitUnits !== $totalCreditUnits) {
                $totalDebit = $this->scaledUnitsToDecimal($totalDebitUnits);
                $totalCredit = $this->scaledUnitsToDecimal($totalCreditUnits);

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
            $entry = JournalEntry::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)
                ->whereKey($entry->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($entry->status !== 'posted') {
                throw new ImmutableJournalException('يمكن عكس القيود المرحَّلة فقط.');
            }

            if ($entry->reversed_entry_id !== null) {
                throw new ImmutableJournalException('تم عكس هذا القيد مسبقاً — لا يمكن عكسه مرة أخرى.');
            }

            $fiscalYear = FiscalYear::whereKey($entry->fiscal_year_id)->lockForUpdate()->firstOrFail();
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
     * Calculate account balance from posted/reversed journal_lines.
     * Balance = Sum(Debit) - Sum(Credit).
     */
    public function accountBalance(Account|int $account, ?string $asOf = null, ?int $branchId = null): float
    {
        if ($branchId === -1) {
            return 0.0;
        }

        $accountId = $account instanceof Account ? $account->id : $account;

        $query = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->whereIn('journal_entries.status', ['posted', 'reversed'])
            ->where('journal_lines.account_id', $accountId);

        if ($asOf) {
            $query->where('journal_entries.date', '<=', $asOf);
        }

        if ($branchId !== null && $branchId > 0) {
            $query->where('journal_entries.branch_id', $branchId);
        }

        $result = $query->selectRaw('COALESCE(SUM(debit), 0) as sum_debit, COALESCE(SUM(credit), 0) as sum_credit')->first();
        $netUnits = $this->decimalToScaledUnits((string) ($result->sum_debit ?? '0'))
            - $this->decimalToScaledUnits((string) ($result->sum_credit ?? '0'));

        return (float) $this->scaledUnitsToDecimal($netUnits);
    }

    /**
     * إرجاع مجاميع المدين والدائن لكل حساب بوحدات صحيحة (10000 = 1.0000) دون تقريب float غير دقيق.
     *
     * @return array<int, array{debit_units: int, credit_units: int}>
     */
    public function accountBalancesSummary(?int $branchId = null, ?string $asOf = null): array
    {
        if ($branchId === -1) {
            return [];
        }

        $query = DB::table('journal_lines as jl')
            ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
            ->whereIn('je.status', ['posted', 'reversed']);

        if ($branchId !== null && $branchId > 0) {
            $query->where('je.branch_id', $branchId);
        }

        if ($asOf) {
            $query->where('je.date', '<=', $asOf);
        }

        $rows = $query
            ->selectRaw('jl.account_id, COALESCE(SUM(jl.debit), 0) as total_debit, COALESCE(SUM(jl.credit), 0) as total_credit')
            ->groupBy('jl.account_id')
            ->get();

        $summary = [];
        foreach ($rows as $row) {
            $summary[(int) $row->account_id] = [
                'debit_units'  => $this->decimalToScaledUnits((string) $row->total_debit),
                'credit_units' => $this->decimalToScaledUnits((string) $row->total_credit),
            ];
        }

        return $summary;
    }

    /**
     * تحويل سلسلة رقمية إلى وحدات صحيحة بمقياس 4 خانات عشرية دون فقدان الدقة عبر float.
     */
    public function decimalToScaledUnits(string|int|float $value): int
    {
        $raw = trim((string) $value);
        if ($raw === '' || $raw === '0') {
            return 0;
        }

        $negative = false;
        if (str_starts_with($raw, '-')) {
            $negative = true;
            $raw = substr($raw, 1);
        } elseif (str_starts_with($raw, '+')) {
            $raw = substr($raw, 1);
        }

        $parts = explode('.', $raw, 2);
        $whole = preg_replace('/\D/', '', $parts[0] ?? '0') ?: '0';
        $fracRaw = preg_replace('/\D/', '', $parts[1] ?? '');
        $fracPadded = str_pad(substr($fracRaw, 0, 4), 4, '0', STR_PAD_RIGHT);

        $units = ((int) $whole * 10000) + (int) $fracPadded;

        // تقريب النصف للأعلى إذا وُجدت خانة خامسة >= 5
        if (strlen($fracRaw) > 4 && (int) $fracRaw[4] >= 5) {
            $units += 1;
        }

        return $negative ? -$units : $units;
    }

    /**
     * تنسيق وحدات المقياس (10000) إلى نص عشري مضبوط بأربع خانات.
     */
    public function scaledUnitsToDecimal(int $units): string
    {
        $sign = $units < 0 ? '-' : '';
        $abs = abs($units);
        $whole = intdiv($abs, 10000);
        $frac = str_pad((string) ($abs % 10000), 4, '0', STR_PAD_LEFT);

        return "{$sign}{$whole}.{$frac}";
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

            if ($debit <= 0 && $credit <= 0) {
                throw new DomainException("السطر [" . ($index + 1) . "]: يجب أن يحتوي السطر على مبلغ مدين أو دائن أكبر من الصفر.");
            }
        }
    }
}
