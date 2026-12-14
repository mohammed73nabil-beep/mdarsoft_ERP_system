<?php

namespace App\Services;

use App\Exceptions\ClosedFiscalYearException;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\PaymentMethod;
use App\Models\Scopes\BranchScope;
use App\Models\Tax;
use App\Models\Treasury;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ExpenseService
{
    public function __construct(
        protected DocumentSequenceService $sequenceService,
        protected JournalService $journalService,
        protected AccountingService $accountingService,
    ) {}

    public function create(array $data): Expense
    {
        return DB::transaction(function () use ($data) {
            $branchId     = (int) $data['branch_id'];
            $fiscalYearId = (int) $data['fiscal_year_id'];
            $date         = (string) $data['date'];

            $this->assertOpenFiscalYear($fiscalYearId, $date);

            $category = ExpenseCategory::findOrFail((int) $data['category_id']);
            if (! $category->is_active) {
                throw new DomainException('فئة المصروف المحددة معطلة ولا يمكن استخدامها.');
            }

            [$treasuryId, $bankAccountId, $sourceAccountId] = $this->resolveAndValidateSource(
                (int) $data['payment_method_id'],
                $branchId,
                isset($data['treasury_id']) ? (int) $data['treasury_id'] : null,
                isset($data['bank_account_id']) ? (int) $data['bank_account_id'] : null,
            );

            $taxId = ! empty($data['tax_id']) ? (int) $data['tax_id'] : null;
            [$amountStr, $taxAmountStr, $totalAmountStr, $totalUnits] = $this->calculateAmounts(
                (string) $data['total_amount'],
                $taxId
            );

            if ($category->account_id) {
                $this->assertSufficientBalance($sourceAccountId, $branchId, $totalUnits);
            }

            $expenseNumber = $this->sequenceService->getNextNumber($branchId, $fiscalYearId, 'expense');

            $expense = Expense::create([
                'expense_number'    => $expenseNumber,
                'date'              => $date,
                'fiscal_year_id'    => $fiscalYearId,
                'category_id'       => $category->id,
                'branch_id'         => $branchId,
                'amount'            => $amountStr,
                'tax_id'            => $taxId,
                'tax_amount'        => $taxAmountStr,
                'total_amount'      => $totalAmountStr,
                'payment_method_id' => (int) $data['payment_method_id'],
                'treasury_id'       => $treasuryId,
                'bank_account_id'   => $bankAccountId,
                'reference'         => ! empty($data['reference']) ? trim((string) $data['reference']) : null,
                'notes'             => ! empty($data['notes']) ? trim((string) $data['notes']) : null,
                'created_by'        => Auth::id() ?? $data['created_by'] ?? 1,
            ]);

            if ($category->account_id) {
                $this->accountingService->postExpense($expense);
            }

            return $expense->fresh([
                'branch',
                'category.account',
                'tax',
                'paymentMethod',
                'treasury',
                'bankAccount',
                'creator',
                'journalEntries',
            ]);
        });
    }

    public function update(Expense $expense, array $data): Expense
    {
        return DB::transaction(function () use ($expense, $data) {
            $expense = Expense::withoutGlobalScope(BranchScope::class)
                ->whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($expense->hasPostedJournalEntry()) {
                throw new DomainException('لا يمكن تعديل مصروف مرحّل محاسبياً. يرجى إلغاؤه عبر عكس القيد المحاسبي.');
            }

            $branchId     = (int) ($data['branch_id'] ?? $expense->branch_id);
            $fiscalYearId = (int) ($data['fiscal_year_id'] ?? $expense->fiscal_year_id);
            $date         = (string) ($data['date'] ?? $expense->date->format('Y-m-d'));

            $this->assertOpenFiscalYear($fiscalYearId, $date);

            $category = ExpenseCategory::findOrFail((int) ($data['category_id'] ?? $expense->category_id));
            if (! $category->is_active) {
                throw new DomainException('فئة المصروف المحددة معطلة ولا يمكن استخدامها.');
            }

            [$treasuryId, $bankAccountId, $sourceAccountId] = $this->resolveAndValidateSource(
                (int) ($data['payment_method_id'] ?? $expense->payment_method_id),
                $branchId,
                array_key_exists('treasury_id', $data) ? ($data['treasury_id'] ? (int) $data['treasury_id'] : null) : $expense->treasury_id,
                array_key_exists('bank_account_id', $data) ? ($data['bank_account_id'] ? (int) $data['bank_account_id'] : null) : $expense->bank_account_id,
            );

            $taxId = array_key_exists('tax_id', $data)
                ? (! empty($data['tax_id']) ? (int) $data['tax_id'] : null)
                : $expense->tax_id;

            [$amountStr, $taxAmountStr, $totalAmountStr, $totalUnits] = $this->calculateAmounts(
                (string) ($data['total_amount'] ?? $expense->total_amount),
                $taxId
            );

            if ($category->account_id) {
                $this->assertSufficientBalance($sourceAccountId, $branchId, $totalUnits);
            }

            $expense->update([
                'date'              => $date,
                'fiscal_year_id'    => $fiscalYearId,
                'category_id'       => $category->id,
                'branch_id'         => $branchId,
                'amount'            => $amountStr,
                'tax_id'            => $taxId,
                'tax_amount'        => $taxAmountStr,
                'total_amount'      => $totalAmountStr,
                'payment_method_id' => (int) ($data['payment_method_id'] ?? $expense->payment_method_id),
                'treasury_id'       => $treasuryId,
                'bank_account_id'   => $bankAccountId,
                'reference'         => array_key_exists('reference', $data)
                    ? (! empty($data['reference']) ? trim((string) $data['reference']) : null)
                    : $expense->reference,
                'notes'             => array_key_exists('notes', $data)
                    ? (! empty($data['notes']) ? trim((string) $data['notes']) : null)
                    : $expense->notes,
            ]);

            if ($category->account_id) {
                $this->accountingService->postExpense($expense);
            }

            return $expense->fresh([
                'branch',
                'category.account',
                'tax',
                'paymentMethod',
                'treasury',
                'bankAccount',
                'creator',
                'journalEntries',
            ]);
        });
    }

    public function post(Expense $expense): JournalEntry
    {
        return DB::transaction(function () use ($expense) {
            $expense = Expense::withoutGlobalScope(BranchScope::class)
                ->whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = JournalEntry::withoutGlobalScope(BranchScope::class)
                ->where('journalable_type', 'Expense')
                ->where('journalable_id', $expense->id)
                ->where('entry_subtype', 'expense_payment')
                ->where('status', 'posted')
                ->first();

            if ($existing) {
                return $existing;
            }

            $date = is_string($expense->date) ? $expense->date : $expense->date->format('Y-m-d');
            $this->assertOpenFiscalYear((int) $expense->fiscal_year_id, $date);

            [, , $sourceAccountId] = $this->resolveAndValidateSource(
                (int) $expense->payment_method_id,
                (int) $expense->branch_id,
                $expense->treasury_id ? (int) $expense->treasury_id : null,
                $expense->bank_account_id ? (int) $expense->bank_account_id : null,
            );

            $totalUnits = $this->journalService->decimalToScaledUnits((string) $expense->total_amount);
            $this->assertSufficientBalance($sourceAccountId, (int) $expense->branch_id, $totalUnits);

            return $this->accountingService->postExpense($expense);
        });
    }

    public function delete(Expense $expense): void
    {
        DB::transaction(function () use ($expense) {
            $expense = Expense::withoutGlobalScope(BranchScope::class)
                ->whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            $date = is_string($expense->date) ? $expense->date : $expense->date->format('Y-m-d');
            $this->assertOpenFiscalYear((int) $expense->fiscal_year_id, $date);

            if ($expense->hasPostedJournalEntry()) {
                $this->accountingService->reverseForDocument(
                    'Expense',
                    (int) $expense->id,
                    "إلغاء مصروف رقم {$expense->expense_number}"
                );
            }

            $expense->delete();
        });
    }

    /**
     * Calculate exact net amount, tax amount, and total amount using integer scaled units (10000ths).
     * Never uses float/double arithmetic.
     *
     * @return array{0: string, 1: string, 2: string, 3: int}
     */
    private function calculateAmounts(string $totalInput, ?int $taxId): array
    {
        $totalUnits = $this->journalService->decimalToScaledUnits($totalInput);
        if ($totalUnits <= 0) {
            throw new DomainException('إجمالي المصروف يجب أن يكون أكبر من الصفر.');
        }

        $taxUnits = 0;
        if ($taxId) {
            $tax = Tax::findOrFail($taxId);
            if (! $tax->is_active) {
                throw new DomainException('الضريبة المحددة معطلة ولا يمكن استخدامها.');
            }

            if ($tax->type === 'percentage') {
                $rateScaled = $this->journalService->decimalToScaledUnits((string) $tax->rate);
                if ($rateScaled > 0) {
                    // total = amount * (1 + rate/100) => amount = total * 1_000_000 / (1_000_000 + rateScaled)
                    $divisor     = 1_000_000 + $rateScaled;
                    $numerator   = $totalUnits * 1_000_000;
                    $amountUnits = intdiv($numerator + intdiv($divisor, 2), $divisor);
                    $taxUnits    = $totalUnits - $amountUnits;
                }
            } else {
                $fixedUnits = $this->journalService->decimalToScaledUnits((string) $tax->rate);
                if ($fixedUnits >= $totalUnits) {
                    throw new DomainException('قيمة الضريبة الثابتة يجب أن تكون أقل من إجمالي المصروف.');
                }
                $taxUnits = $fixedUnits;
            }
        }

        $amountUnits = $totalUnits - $taxUnits;
        if ($amountUnits <= 0) {
            throw new DomainException('صافي قيمة المصروف بعد الضريبة يجب أن يكون أكبر من الصفر.');
        }

        return [
            $this->journalService->scaledUnitsToDecimal($amountUnits),
            $this->journalService->scaledUnitsToDecimal($taxUnits),
            $this->journalService->scaledUnitsToDecimal($totalUnits),
            $totalUnits,
        ];
    }

    private function assertOpenFiscalYear(int $fiscalYearId, string $date): FiscalYear
    {
        $fy = FiscalYear::whereKey($fiscalYearId)->lockForUpdate()->firstOrFail();
        if ($fy->status === 'closed') {
            throw new ClosedFiscalYearException('لا يمكن تنفيذ العملية في سنة مالية مغلقة.');
        }

        $start = $fy->start_date instanceof \DateTimeInterface ? $fy->start_date->format('Y-m-d') : (string) $fy->start_date;
        $end   = $fy->end_date instanceof \DateTimeInterface ? $fy->end_date->format('Y-m-d') : (string) $fy->end_date;

        if ($date < $start || $date > $end) {
            throw new ClosedFiscalYearException("تاريخ المصروف ({$date}) يقع خارج نطاق السنة المالية المفتوحة ({$start} إلى {$end}).");
        }

        return $fy;
    }

    /**
     * @return array{0: int|null, 1: int|null, 2: int}
     */
    private function resolveAndValidateSource(int $paymentMethodId, int $branchId, ?int $treasuryId, ?int $bankAccountId): array
    {
        $method = PaymentMethod::with('account')->findOrFail($paymentMethodId);
        if (! $method->is_active) {
            throw new DomainException('وسيلة الدفع المحددة معطلة.');
        }

        if (! in_array($method->type, ['cash', 'bank', 'network'], true)) {
            throw new DomainException('نوع وسيلة الدفع غير مدعوم للمصاريف؛ المسموح: نقدي، بنكي، أو شبكة.');
        }

        if ($method->type === 'cash') {
            if (! $treasuryId) {
                throw new DomainException('يرجى اختيار الخزينة للدفع النقدي.');
            }
            $treasury = Treasury::withoutGlobalScope(BranchScope::class)->with('account')->findOrFail($treasuryId);
            if (! $treasury->is_active) {
                throw new DomainException('الخزينة المحددة معطلة.');
            }
            if ((int) $treasury->branch_id !== $branchId) {
                throw new DomainException('الخزينة المحددة لا تتبع نفس الفرع.');
            }
            if (! $treasury->account_id || ! $treasury->account?->is_active || $treasury->account?->is_header) {
                throw new DomainException('الخزينة غير مربوطة بحساب محاسبي فرعي نشط.');
            }

            return [$treasury->id, null, (int) $treasury->account_id];
        }

        if ($method->type === 'bank') {
            if (! $bankAccountId) {
                throw new DomainException('يرجى اختيار الحساب البنكي للدفع البنكي.');
            }
            $bank = BankAccount::withoutGlobalScope(BranchScope::class)->with('account')->findOrFail($bankAccountId);
            if (! $bank->is_active) {
                throw new DomainException('الحساب البنكي المحدد معطل.');
            }
            if ((int) $bank->branch_id !== $branchId) {
                throw new DomainException('الحساب البنكي المحدد لا يتبع نفس الفرع.');
            }
            if (! $bank->account_id || ! $bank->account?->is_active || $bank->account?->is_header) {
                throw new DomainException('الحساب البنكي غير مربوط بحساب محاسبي فرعي نشط.');
            }

            return [null, $bank->id, (int) $bank->account_id];
        }

        // network
        if (! $method->account_id || ! $method->account?->is_active || $method->account?->is_header) {
            throw new DomainException('وسيلة الدفع (شبكة) غير مربوطة بحساب محاسبي فرعي نشط.');
        }

        return [null, null, (int) $method->account_id];
    }

    private function assertSufficientBalance(int $accountId, int $branchId, int $requiredUnits): void
    {
        Account::whereKey($accountId)->lockForUpdate()->first();

        $summary = $this->journalService->accountBalancesSummary($branchId);
        $balanceUnits = 0;
        if (isset($summary[$accountId])) {
            $balanceUnits = (int) $summary[$accountId]['debit_units'] - (int) $summary[$accountId]['credit_units'];
        }

        if ($balanceUnits < $requiredUnits) {
            $availStr = $this->journalService->scaledUnitsToDecimal($balanceUnits);
            $reqStr   = $this->journalService->scaledUnitsToDecimal($requiredUnits);
            throw new DomainException("الرصيد المتاح ({$availStr}) غير كافٍ لتغطية مبلغ المصروف ({$reqStr}).");
        }
    }
}
