<?php

namespace App\Services;

use App\Exceptions\ClosedFiscalYearException;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\ContactLedgerEntry;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\PaymentMethod;
use App\Models\Scopes\BranchScope;
use App\Models\Treasury;
use App\Models\Voucher;
use App\Support\AccountCodes;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VoucherService
{
    public function __construct(
        protected DocumentSequenceService $sequenceService,
        protected JournalService $journalService,
        protected AccountingService $accountingService,
    ) {}

    public function create(array $data, bool $postImmediately = true): Voucher
    {
        return DB::transaction(function () use ($data, $postImmediately) {
            $branchId     = (int) $data['branch_id'];
            $fiscalYearId = (int) $data['fiscal_year_id'];
            $date         = (string) $data['date'];
            $type         = (string) $data['type'];
            $amount       = round((float) $data['amount'], 4);

            if ($amount <= 0) {
                throw new DomainException('مبلغ السند يجب أن يكون أكبر من الصفر.');
            }

            $this->assertOpenFiscalYear($fiscalYearId, $date);

            [$treasuryId, $bankAccountId, $sourceAccountId] = $this->resolveAndValidateSource(
                (int) $data['payment_method_id'],
                $branchId,
                isset($data['treasury_id']) ? (int) $data['treasury_id'] : null,
                isset($data['bank_account_id']) ? (int) $data['bank_account_id'] : null,
            );

            $contraAccount = $this->assertValidLeafAccount((int) $data['contra_account_id']);

            if ($postImmediately && $type === 'payment') {
                $this->assertSufficientBalance($sourceAccountId, $branchId, $amount);
            }

            $docType = $type === 'receipt' ? 'voucher_receipt' : 'voucher_payment';
            $voucherNumber = $this->sequenceService->getNextNumber($branchId, $fiscalYearId, $docType);

            $voucher = Voucher::create([
                'type'              => $type,
                'voucher_number'    => $voucherNumber,
                'date'              => $date,
                'fiscal_year_id'    => $fiscalYearId,
                'branch_id'         => $branchId,
                'contact_id'        => ! empty($data['contact_id']) ? (int) $data['contact_id'] : null,
                'payment_method_id' => (int) $data['payment_method_id'],
                'treasury_id'       => $treasuryId,
                'bank_account_id'   => $bankAccountId,
                'contra_account_id' => $contraAccount->id,
                'cost_center_id'    => ! empty($data['cost_center_id']) ? (int) $data['cost_center_id'] : null,
                'amount'            => $amount,
                'status'            => $postImmediately ? 'posted' : 'draft',
                'description'       => $data['description'] ?? null,
                'reference'         => $data['reference'] ?? null,
                'created_by'        => Auth::id() ?? $data['created_by'] ?? 1,
            ]);

            if ($postImmediately) {
                $entry = $this->accountingService->postVoucher($voucher);
                $this->syncContactSubledger($voucher, $contraAccount, $entry);
                $this->dispatchPostedNotification($voucher);
            }

            return $voucher->fresh(['branch', 'treasury', 'bankAccount', 'paymentMethod', 'contraAccount', 'contact', 'costCenter']);
        });
    }

    public function updateDraft(Voucher $voucher, array $data): Voucher
    {
        return DB::transaction(function () use ($voucher, $data) {
            $voucher = Voucher::withoutGlobalScope(BranchScope::class)
                ->whereKey($voucher->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($voucher->status !== 'draft') {
                throw new DomainException('لا يمكن تعديل سند مرحّل أو ملغي.');
            }

            $branchId     = (int) ($data['branch_id'] ?? $voucher->branch_id);
            $fiscalYearId = (int) ($data['fiscal_year_id'] ?? $voucher->fiscal_year_id);
            $date         = (string) ($data['date'] ?? $voucher->date->format('Y-m-d'));
            $amount       = round((float) ($data['amount'] ?? $voucher->amount), 4);

            if ($amount <= 0) {
                throw new DomainException('مبلغ السند يجب أن يكون أكبر من الصفر.');
            }

            $this->assertOpenFiscalYear($fiscalYearId, $date);

            [$treasuryId, $bankAccountId] = $this->resolveAndValidateSource(
                (int) ($data['payment_method_id'] ?? $voucher->payment_method_id),
                $branchId,
                isset($data['treasury_id']) ? (int) $data['treasury_id'] : null,
                isset($data['bank_account_id']) ? (int) $data['bank_account_id'] : null,
            );

            $contraAccount = $this->assertValidLeafAccount((int) ($data['contra_account_id'] ?? $voucher->contra_account_id));

            $voucher->update([
                'date'              => $date,
                'fiscal_year_id'    => $fiscalYearId,
                'contact_id'        => array_key_exists('contact_id', $data) ? ($data['contact_id'] ?: null) : $voucher->contact_id,
                'payment_method_id' => (int) ($data['payment_method_id'] ?? $voucher->payment_method_id),
                'treasury_id'       => $treasuryId,
                'bank_account_id'   => $bankAccountId,
                'contra_account_id' => $contraAccount->id,
                'cost_center_id'    => array_key_exists('cost_center_id', $data) ? ($data['cost_center_id'] ?: null) : $voucher->cost_center_id,
                'amount'            => $amount,
                'description'       => $data['description'] ?? $voucher->description,
                'reference'         => $data['reference'] ?? $voucher->reference,
            ]);

            return $voucher->fresh(['branch', 'treasury', 'bankAccount', 'paymentMethod', 'contraAccount', 'contact', 'costCenter']);
        });
    }

    public function postDraft(Voucher $voucher): Voucher
    {
        return DB::transaction(function () use ($voucher) {
            $voucher = Voucher::withoutGlobalScope(BranchScope::class)
                ->whereKey($voucher->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($voucher->status !== 'draft') {
                throw new DomainException('يمكن ترحيل السندات في وضع المسودة فقط.');
            }

            $date = is_string($voucher->date) ? $voucher->date : $voucher->date->format('Y-m-d');
            $this->assertOpenFiscalYear($voucher->fiscal_year_id, $date);

            [, , $sourceAccountId] = $this->resolveAndValidateSource(
                (int) $voucher->payment_method_id,
                (int) $voucher->branch_id,
                $voucher->treasury_id ? (int) $voucher->treasury_id : null,
                $voucher->bank_account_id ? (int) $voucher->bank_account_id : null,
            );

            $contraAccount = $this->assertValidLeafAccount((int) $voucher->contra_account_id);

            if ($voucher->type === 'payment') {
                $this->assertSufficientBalance($sourceAccountId, (int) $voucher->branch_id, (float) $voucher->amount);
            }

            $voucher->update(['status' => 'posted']);

            $entry = $this->accountingService->postVoucher($voucher);
            $this->syncContactSubledger($voucher, $contraAccount, $entry);
            $this->dispatchPostedNotification($voucher);

            return $voucher->fresh();
        });
    }

    private function dispatchPostedNotification(Voucher $voucher): void
    {
        DB::afterCommit(function () use ($voucher): void {
            $voucher->loadMissing(['contact', 'contraAccount', 'paymentMethod']);
            $isReceipt = $voucher->type === 'receipt';
            $eventKey = $isReceipt ? 'voucher.receipt_posted' : 'voucher.payment_posted';

            event(new \App\Events\ErpDomainEvent(
                eventKey: $eventKey,
                variables: [
                    'voucher_number' => $voucher->voucher_number,
                    'contact_name' => $voucher->contact?->name ?? $voucher->contraAccount?->name ?? '',
                    'amount' => number_format((float) $voucher->amount, 2) . ' ر.س',
                    'voucher_date' => is_string($voucher->date) ? $voucher->date : $voucher->date?->format('Y-m-d'),
                    'payment_method' => $voucher->paymentMethod?->name ?? '',
                ],
                branchId: $voucher->branch_id ? (int) $voucher->branch_id : null,
                actionUrl: "/general-ledger/vouchers/{$voucher->id}",
                requiredPermission: 'vouchers.view',
                type: $isReceipt ? 'success' : 'info',
                dedupKey: "{$eventKey}:{$voucher->id}",
            ));
        });
    }

    public function cancel(Voucher $voucher, ?string $reason = null): Voucher
    {
        return DB::transaction(function () use ($voucher, $reason) {
            $voucher = Voucher::withoutGlobalScope(BranchScope::class)
                ->whereKey($voucher->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($voucher->status !== 'posted') {
                throw new DomainException('يمكن إلغاء السندات المرحّلة فقط.');
            }

            $fiscalYear = FiscalYear::whereKey($voucher->fiscal_year_id)->lockForUpdate()->firstOrFail();
            if ($fiscalYear->status === 'closed') {
                throw new ClosedFiscalYearException('لا يمكن إلغاء سند في سنة مالية مغلقة.');
            }

            $this->accountingService->reverseForDocument(
                'Voucher',
                $voucher->id,
                $reason ?? "إلغاء السند رقم {$voucher->voucher_number}"
            );

            $reversalEntry = JournalEntry::withoutGlobalScope(BranchScope::class)
                ->where('journalable_type', 'Voucher')
                ->where('journalable_id', $voucher->id)
                ->where('status', 'posted')
                ->latest('id')
                ->first();

            $originalSubledger = ContactLedgerEntry::where('reference_type', 'Voucher')
                ->where('reference_id', $voucher->id)
                ->first();

            if ($originalSubledger) {
                ContactLedgerEntry::create([
                    'contact_id'       => $originalSubledger->contact_id,
                    'journal_entry_id' => $reversalEntry?->id,
                    'fiscal_year_id'   => $voucher->fiscal_year_id,
                    'date'             => now()->toDateString(),
                    'debit'            => $originalSubledger->credit,
                    'credit'           => $originalSubledger->debit,
                    'reference_type'   => 'VoucherReversal',
                    'reference_id'     => $voucher->id,
                    'description'      => "عكس {$originalSubledger->description}",
                ]);
            }

            $voucher->update(['status' => 'cancelled']);

            return $voucher->fresh();
        });
    }

    public function deleteDraft(Voucher $voucher): void
    {
        DB::transaction(function () use ($voucher) {
            $voucher = Voucher::withoutGlobalScope(BranchScope::class)
                ->whereKey($voucher->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($voucher->status !== 'draft') {
                throw new DomainException('لا يمكن حذف سند مرحّل أو ملغي مباشرة؛ استخدم الإلغاء العكسي للسندات المرحّلة.');
            }

            $voucher->delete();
        });
    }

    private function assertOpenFiscalYear(int $fiscalYearId, string $date): FiscalYear
    {
        $fiscalYear = FiscalYear::whereKey($fiscalYearId)->lockForUpdate()->firstOrFail();
        if ($fiscalYear->status === 'closed') {
            throw new ClosedFiscalYearException('لا يمكن تنفيذ العملية في سنة مالية مغلقة.');
        }

        $startDate = is_string($fiscalYear->start_date) ? $fiscalYear->start_date : $fiscalYear->start_date->format('Y-m-d');
        $endDate   = is_string($fiscalYear->end_date) ? $fiscalYear->end_date : $fiscalYear->end_date->format('Y-m-d');

        if ($date < $startDate || $date > $endDate) {
            throw new DomainException('تاريخ السند خارج نطاق السنة المالية المفتوحة.');
        }

        return $fiscalYear;
    }

    /**
     * @return array{0: int|null, 1: int|null, 2: int}
     */
    private function resolveAndValidateSource(int $paymentMethodId, int $branchId, ?int $treasuryId, ?int $bankAccountId): array
    {
        $method = PaymentMethod::where('is_active', true)->find($paymentMethodId);
        if (! $method) {
            throw new DomainException('وسيلة الدفع المحددة غير موجودة أو معطلة.');
        }

        if (! in_array($method->type, ['cash', 'bank', 'network'], true)) {
            throw new DomainException('طرق الدفع الآجل والشيكات غير مسموح بها في السندات النقدية.');
        }

        if ($method->type === 'cash') {
            if (! $treasuryId) {
                throw new DomainException('يجب تحديد الخزينة لطريقة الدفع النقدي.');
            }
            $treasury = Treasury::withoutGlobalScope(BranchScope::class)
                ->where('id', $treasuryId)
                ->where('branch_id', $branchId)
                ->where('is_active', true)
                ->first();

            if (! $treasury) {
                throw new DomainException('الخزينة المحددة غير نشطة أو لا تتبع فرع السند.');
            }

            $this->assertValidLeafAccount((int) $treasury->account_id);

            return [$treasury->id, null, (int) $treasury->account_id];
        }

        if ($method->type === 'bank') {
            if (! $bankAccountId) {
                throw new DomainException('يجب تحديد الحساب البنكي لطريقة الدفع البنكي.');
            }
            $bank = BankAccount::withoutGlobalScope(BranchScope::class)
                ->where('id', $bankAccountId)
                ->where('branch_id', $branchId)
                ->where('is_active', true)
                ->first();

            if (! $bank) {
                throw new DomainException('الحساب البنكي المحدد غير نشط أو لا يتبع فرع السند.');
            }

            $this->assertValidLeafAccount((int) $bank->account_id);

            return [null, $bank->id, (int) $bank->account_id];
        }

        // network: uses payment_method.account_id directly
        if (! $method->account_id) {
            throw new DomainException('وسيلة الدفع بالشبكة غير مربوطة بحساب محاسبي.');
        }

        $this->assertValidLeafAccount((int) $method->account_id);

        return [null, null, (int) $method->account_id];
    }

    private function assertValidLeafAccount(int $accountId): Account
    {
        $account = Account::find($accountId);
        if (! $account) {
            throw new DomainException('الحساب المحاسبي المحدد غير موجود.');
        }
        if (! $account->is_active) {
            throw new DomainException("لا يمكن استخدام حساب غير نشط: [{$account->code}] {$account->name}");
        }
        if ($account->is_header || $account->is_parent || $account->children()->exists()) {
            throw new DomainException("لا يمكن الترحيل على حساب تجميعي: [{$account->code}] {$account->name}");
        }

        return $account;
    }

    private function assertSufficientBalance(int $sourceAccountId, int $branchId, float $amount): void
    {
        // Lock the source GL account row to serialize concurrent disbursements
        Account::whereKey($sourceAccountId)->lockForUpdate()->first();

        $available = $this->journalService->accountBalance($sourceAccountId, null, $branchId);
        if ($amount > round($available, 4) + 0.0001) {
            $formatted = number_format(max(0, $available), 2);
            throw new DomainException("الرصيد المتاح في الخزينة أو الحساب البنكي ({$formatted} ر.س) غير كافٍ لصرف هذا المبلغ.");
        }
    }

    private function syncContactSubledger(Voucher $voucher, Account $contraAccount, JournalEntry $entry): void
    {
        if (! $voucher->contact_id) {
            return;
        }

        // Keep AR (1130) & AP (2100) sub-ledgers strictly synchronized with GL
        if (! in_array($contraAccount->code, [AccountCodes::AR, AccountCodes::AP], true)) {
            return;
        }

        $amount = round((float) $voucher->amount, 4);
        $isReceipt = $voucher->type === 'receipt';

        ContactLedgerEntry::create([
            'contact_id'       => $voucher->contact_id,
            'journal_entry_id' => $entry->id,
            'fiscal_year_id'   => $voucher->fiscal_year_id,
            'date'             => is_string($voucher->date) ? $voucher->date : $voucher->date->format('Y-m-d'),
            'debit'            => $isReceipt ? 0 : $amount,
            'credit'           => $isReceipt ? $amount : 0,
            'reference_type'   => 'Voucher',
            'reference_id'     => $voucher->id,
            'description'      => ($isReceipt ? 'سند قبض رقم ' : 'سند صرف رقم ') . $voucher->voucher_number,
        ]);
    }
}
