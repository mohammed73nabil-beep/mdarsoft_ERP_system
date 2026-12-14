<?php

namespace App\Services;

use App\Exceptions\ClosedFiscalYearException;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankTransfer;
use App\Models\FiscalYear;
use App\Models\Scopes\BranchScope;
use App\Models\Treasury;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BankTransferService
{
    public function __construct(
        protected DocumentSequenceService $sequenceService,
        protected JournalService $journalService,
        protected AccountingService $accountingService,
    ) {}

    public function create(array $data, bool $postImmediately = true): BankTransfer
    {
        return DB::transaction(function () use ($data, $postImmediately) {
            $branchId     = (int) ($data['branch_id'] ?? 0);
            $fiscalYearId = (int) ($data['fiscal_year_id'] ?? 0);
            $date         = (string) ($data['date'] ?? '');
            $type         = (string) ($data['type'] ?? '');

            $this->assertValidType($type);
            [$amountUnits, $amountDecimal] = $this->parseAndAssertPositiveAmount($data['amount'] ?? 0);
            $this->assertZeroFees($data['fees'] ?? '0');

            // Lock order: FiscalYear -> Parties -> Source Account
            $this->assertOpenFiscalYear($fiscalYearId, $date);

            $resolved = $this->resolveAndValidateParties(
                type: $type,
                branchId: $branchId,
                fromTreasuryId: ! empty($data['from_treasury_id']) ? (int) $data['from_treasury_id'] : null,
                fromBankAccountId: ! empty($data['from_bank_account_id']) ? (int) $data['from_bank_account_id'] : null,
                toTreasuryId: ! empty($data['to_treasury_id']) ? (int) $data['to_treasury_id'] : null,
                toBankAccountId: ! empty($data['to_bank_account_id']) ? (int) $data['to_bank_account_id'] : null,
                lockParties: true,
            );

            if ($postImmediately) {
                $this->assertSufficientBalance($resolved['from_account_id'], $branchId, $amountUnits);
            }

            $transferNumber = $this->sequenceService->getNextNumber($branchId, $fiscalYearId, 'bank_transfer');

            $transfer = BankTransfer::create([
                'type'                 => $type,
                'transfer_number'      => $transferNumber,
                'date'                 => $date,
                'fiscal_year_id'       => $fiscalYearId,
                'branch_id'            => $branchId,
                'from_treasury_id'     => $resolved['from_treasury_id'],
                'from_bank_account_id' => $resolved['from_bank_account_id'],
                'to_treasury_id'       => $resolved['to_treasury_id'],
                'to_bank_account_id'   => $resolved['to_bank_account_id'],
                'amount'               => $amountDecimal,
                'fees'                 => '0.0000',
                'cost_center_id'       => ! empty($data['cost_center_id']) ? (int) $data['cost_center_id'] : null,
                'status'               => $postImmediately ? BankTransfer::STATUS_POSTED : BankTransfer::STATUS_DRAFT,
                'reference'            => $data['reference'] ?? null,
                'notes'                => $data['notes'] ?? null,
                'created_by'           => Auth::id() ?? $data['created_by'] ?? 1,
            ]);

            if ($postImmediately) {
                $this->accountingService->postBankTransfer($transfer);
            }

            return $transfer->fresh([
                'branch',
                'fiscalYear',
                'fromTreasury',
                'fromBankAccount',
                'toTreasury',
                'toBankAccount',
                'costCenter',
                'journalEntries',
            ]);
        });
    }

    public function updateDraft(BankTransfer $transfer, array $data): BankTransfer
    {
        return DB::transaction(function () use ($transfer, $data) {
            // Lock order: BankTransfer -> FiscalYear -> Parties
            $transfer = BankTransfer::withoutGlobalScope(BranchScope::class)
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transfer->status !== BankTransfer::STATUS_DRAFT) {
                throw new DomainException('لا يمكن تعديل عملية تحويل بنكي مرحّلة أو ملغاة.');
            }

            $branchId     = (int) ($data['branch_id'] ?? $transfer->branch_id);
            if ($branchId !== (int) $transfer->branch_id) {
                throw new DomainException('لا يمكن تغيير فرع المستند.');
            }

            $fiscalYearId = (int) ($data['fiscal_year_id'] ?? $transfer->fiscal_year_id);
            $date         = (string) ($data['date'] ?? $transfer->date->format('Y-m-d'));
            $type         = (string) ($data['type'] ?? $transfer->type);

            $this->assertValidType($type);
            [, $amountDecimal] = $this->parseAndAssertPositiveAmount($data['amount'] ?? $transfer->amount);
            $this->assertZeroFees($data['fees'] ?? $transfer->fees ?? '0');

            $this->assertOpenFiscalYear($fiscalYearId, $date);

            $fromTreasuryId    = array_key_exists('from_treasury_id', $data) ? ($data['from_treasury_id'] ? (int) $data['from_treasury_id'] : null) : ($transfer->from_treasury_id ? (int) $transfer->from_treasury_id : null);
            $fromBankAccountId = array_key_exists('from_bank_account_id', $data) ? ($data['from_bank_account_id'] ? (int) $data['from_bank_account_id'] : null) : ($transfer->from_bank_account_id ? (int) $transfer->from_bank_account_id : null);
            $toTreasuryId      = array_key_exists('to_treasury_id', $data) ? ($data['to_treasury_id'] ? (int) $data['to_treasury_id'] : null) : ($transfer->to_treasury_id ? (int) $transfer->to_treasury_id : null);
            $toBankAccountId   = array_key_exists('to_bank_account_id', $data) ? ($data['to_bank_account_id'] ? (int) $data['to_bank_account_id'] : null) : ($transfer->to_bank_account_id ? (int) $transfer->to_bank_account_id : null);

            $resolved = $this->resolveAndValidateParties(
                type: $type,
                branchId: $branchId,
                fromTreasuryId: $fromTreasuryId,
                fromBankAccountId: $fromBankAccountId,
                toTreasuryId: $toTreasuryId,
                toBankAccountId: $toBankAccountId,
                lockParties: true,
            );

            $transfer->update([
                'type'                 => $type,
                'date'                 => $date,
                'fiscal_year_id'       => $fiscalYearId,
                'from_treasury_id'     => $resolved['from_treasury_id'],
                'from_bank_account_id' => $resolved['from_bank_account_id'],
                'to_treasury_id'       => $resolved['to_treasury_id'],
                'to_bank_account_id'   => $resolved['to_bank_account_id'],
                'amount'               => $amountDecimal,
                'fees'                 => '0.0000',
                'cost_center_id'       => array_key_exists('cost_center_id', $data) ? ($data['cost_center_id'] ?: null) : $transfer->cost_center_id,
                'reference'            => array_key_exists('reference', $data) ? $data['reference'] : $transfer->reference,
                'notes'                => array_key_exists('notes', $data) ? $data['notes'] : $transfer->notes,
            ]);

            return $transfer->fresh([
                'branch',
                'fiscalYear',
                'fromTreasury',
                'fromBankAccount',
                'toTreasury',
                'toBankAccount',
                'costCenter',
                'journalEntries',
            ]);
        });
    }

    public function post(BankTransfer $transfer): BankTransfer
    {
        return DB::transaction(function () use ($transfer) {
            // Lock order: BankTransfer -> FiscalYear -> Parties -> Source Account
            $transfer = BankTransfer::withoutGlobalScope(BranchScope::class)
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transfer->status === BankTransfer::STATUS_CANCELLED) {
                throw new DomainException('لا يمكن ترحيل عملية تحويل بنكي ملغاة.');
            }

            // Idempotent return on repeated post requests / double clicks
            if ($transfer->status === BankTransfer::STATUS_POSTED) {
                $this->accountingService->postBankTransfer($transfer);

                return $transfer->fresh([
                    'branch',
                    'fiscalYear',
                    'fromTreasury',
                    'fromBankAccount',
                    'toTreasury',
                    'toBankAccount',
                    'costCenter',
                    'journalEntries',
                ]);
            }

            $date = is_string($transfer->date) ? $transfer->date : $transfer->date->format('Y-m-d');

            $this->assertValidType($transfer->type);
            [$amountUnits] = $this->parseAndAssertPositiveAmount($transfer->amount);
            $this->assertZeroFees($transfer->fees ?? '0');
            $this->assertOpenFiscalYear((int) $transfer->fiscal_year_id, $date);

            $resolved = $this->resolveAndValidateParties(
                type: $transfer->type,
                branchId: (int) $transfer->branch_id,
                fromTreasuryId: $transfer->from_treasury_id ? (int) $transfer->from_treasury_id : null,
                fromBankAccountId: $transfer->from_bank_account_id ? (int) $transfer->from_bank_account_id : null,
                toTreasuryId: $transfer->to_treasury_id ? (int) $transfer->to_treasury_id : null,
                toBankAccountId: $transfer->to_bank_account_id ? (int) $transfer->to_bank_account_id : null,
                lockParties: true,
            );

            $this->assertSufficientBalance($resolved['from_account_id'], (int) $transfer->branch_id, $amountUnits);

            $transfer->update(['status' => BankTransfer::STATUS_POSTED]);
            $this->accountingService->postBankTransfer($transfer);

            $freshTransfer = $transfer->fresh([
                'branch',
                'fiscalYear',
                'fromTreasury',
                'fromBankAccount',
                'toTreasury',
                'toBankAccount',
                'costCenter',
                'journalEntries',
            ]);

            DB::afterCommit(function () use ($freshTransfer): void {
                $typeLabels = [
                    'transfer' => 'تحويل بنكي',
                    'deposit' => 'إيداع بنكي',
                    'withdrawal' => 'سحب بنكي',
                ];
                event(new \App\Events\ErpDomainEvent(
                    eventKey: 'bank_transfer.posted',
                    variables: [
                        'transfer_number' => $freshTransfer->transfer_number,
                        'transfer_type' => $typeLabels[$freshTransfer->type] ?? $freshTransfer->type,
                        'amount' => number_format((float) $freshTransfer->amount, 2) . ' ر.س',
                        'transfer_date' => is_string($freshTransfer->date) ? $freshTransfer->date : $freshTransfer->date?->format('Y-m-d'),
                        'branch_name' => $freshTransfer->branch?->name ?? '',
                    ],
                    branchId: $freshTransfer->branch_id ? (int) $freshTransfer->branch_id : null,
                    actionUrl: "/general-ledger/bank-transfers/{$freshTransfer->id}",
                    requiredPermission: 'bank_transfers.view',
                    type: 'info',
                    dedupKey: "bank_transfer.posted:{$freshTransfer->id}",
                ));
            });

            return $freshTransfer;
        });
    }

    public function cancel(BankTransfer $transfer, ?string $reason = null): BankTransfer
    {
        return DB::transaction(function () use ($transfer, $reason) {
            // Lock order: BankTransfer -> FiscalYear
            $transfer = BankTransfer::withoutGlobalScope(BranchScope::class)
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transfer->status !== BankTransfer::STATUS_POSTED) {
                throw new DomainException('يمكن إلغاء العمليات المرحّلة فقط.');
            }

            $fiscalYear = FiscalYear::whereKey($transfer->fiscal_year_id)->lockForUpdate()->firstOrFail();
            if ($fiscalYear->status === 'closed') {
                throw new ClosedFiscalYearException('لا يمكن إلغاء عملية تحويل بنكي في سنة مالية مغلقة.');
            }

            $reversalReason = $reason ?: "إلغاء عملية تحويل بنكي رقم {$transfer->transfer_number}";
            $this->accountingService->reverseForDocument('BankTransfer', $transfer->id, $reversalReason);

            $transfer->update(['status' => BankTransfer::STATUS_CANCELLED]);

            return $transfer->fresh([
                'branch',
                'fiscalYear',
                'fromTreasury',
                'fromBankAccount',
                'toTreasury',
                'toBankAccount',
                'costCenter',
                'journalEntries',
            ]);
        });
    }

    public function deleteDraft(BankTransfer $transfer): void
    {
        DB::transaction(function () use ($transfer) {
            $transfer = BankTransfer::withoutGlobalScope(BranchScope::class)
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transfer->status !== BankTransfer::STATUS_DRAFT) {
                throw new DomainException('لا يمكن حذف عملية تحويل بنكي مرحّلة أو ملغاة؛ يتم التعامل مع المرحّل عبر الإلغاء العكسي.');
            }

            $transfer->delete();
        });
    }

    private function assertValidType(string $type): void
    {
        if (! in_array($type, BankTransfer::TYPES, true)) {
            throw new DomainException('نوع عملية التحويل البنكي غير صالح.');
        }
    }

    /**
     * @return array{0: int, 1: string} [scaledUnits, decimalString]
     */
    private function parseAndAssertPositiveAmount(mixed $rawAmount): array
    {
        $units = $this->journalService->decimalToScaledUnits((string) $rawAmount);
        if ($units <= 0) {
            throw new DomainException('مبلغ التحويل يجب أن يكون أكبر من الصفر.');
        }

        return [$units, $this->journalService->scaledUnitsToDecimal($units)];
    }

    private function assertZeroFees(mixed $rawFees): void
    {
        $feeUnits = $this->journalService->decimalToScaledUnits((string) $rawFees);
        if ($feeUnits !== 0) {
            throw new DomainException('رسوم التحويلات البنكية غير مفعلة حالياً ويجب أن تساوي صفراً.');
        }
    }

    private function assertOpenFiscalYear(int $fiscalYearId, string $date): void
    {
        $fiscalYear = FiscalYear::whereKey($fiscalYearId)->lockForUpdate()->first();
        if (! $fiscalYear) {
            throw new DomainException('السنة المالية المحددة غير موجودة.');
        }

        if ($fiscalYear->status === 'closed') {
            throw new ClosedFiscalYearException('لا يمكن تنفيذ العملية في سنة مالية مغلقة.');
        }

        $startDate = is_string($fiscalYear->start_date) ? $fiscalYear->start_date : $fiscalYear->start_date->format('Y-m-d');
        $endDate   = is_string($fiscalYear->end_date) ? $fiscalYear->end_date : $fiscalYear->end_date->format('Y-m-d');

        if ($date < $startDate || $date > $endDate) {
            throw new DomainException("تاريخ العملية ({$date}) يقع خارج نطاق السنة المالية المفتوحة ({$startDate} إلى {$endDate}).");
        }
    }

    /**
     * Validate party combinations, branch isolation, active status, leaf GL accounts, and distinct parties/accounts.
     *
     * @return array{
     *   from_treasury_id: ?int,
     *   from_bank_account_id: ?int,
     *   to_treasury_id: ?int,
     *   to_bank_account_id: ?int,
     *   from_account_id: int,
     *   to_account_id: int
     * }
     */
    private function resolveAndValidateParties(
        string $type,
        int $branchId,
        ?int $fromTreasuryId,
        ?int $fromBankAccountId,
        ?int $toTreasuryId,
        ?int $toBankAccountId,
        bool $lockParties = false,
    ): array {
        $hasFromTreasury = $fromTreasuryId !== null;
        $hasFromBank     = $fromBankAccountId !== null;
        $hasToTreasury   = $toTreasuryId !== null;
        $hasToBank       = $toBankAccountId !== null;

        if ($hasFromTreasury === $hasFromBank) {
            throw new DomainException('يجب تحديد طرف مصدر واحد فقط (خزينة أو حساب بنكي).');
        }

        if ($hasToTreasury === $hasToBank) {
            throw new DomainException('يجب تحديد طرف مستلم واحد فقط (خزينة أو حساب بنكي).');
        }

        if ($type === BankTransfer::TYPE_DEPOSIT && (! $hasFromTreasury || ! $hasToBank)) {
            throw new DomainException('عملية الإيداع البنكي تتطلب خزينة كمصدر وحساباً بنكياً كوجهة.');
        }

        if ($type === BankTransfer::TYPE_WITHDRAWAL && (! $hasFromBank || ! $hasToTreasury)) {
            throw new DomainException('عملية السحب البنكي تتطلب حساباً بنكياً كمصدر وخزينة كوجهة.');
        }

        if (($hasFromTreasury && $hasToTreasury && $fromTreasuryId === $toTreasuryId)
            || ($hasFromBank && $hasToBank && $fromBankAccountId === $toBankAccountId)) {
            throw new DomainException('لا يمكن التحويل من الطرف إلى نفسه.');
        }

        [$fromEntity, $fromAccount] = $this->resolveSingleParty(
            treasuryId: $fromTreasuryId,
            bankAccountId: $fromBankAccountId,
            branchId: $branchId,
            roleLabel: 'المصدر',
            lock: $lockParties,
        );

        [$toEntity, $toAccount] = $this->resolveSingleParty(
            treasuryId: $toTreasuryId,
            bankAccountId: $toBankAccountId,
            branchId: $branchId,
            roleLabel: 'المستلم',
            lock: $lockParties,
        );

        if ((int) $fromAccount->id === (int) $toAccount->id) {
            throw new DomainException('لا يمكن التحويل بين طرفين مرتبطين بنفس الحساب المحاسبي.');
        }

        return [
            'from_treasury_id'     => $fromEntity instanceof Treasury ? (int) $fromEntity->id : null,
            'from_bank_account_id' => $fromEntity instanceof BankAccount ? (int) $fromEntity->id : null,
            'to_treasury_id'       => $toEntity instanceof Treasury ? (int) $toEntity->id : null,
            'to_bank_account_id'   => $toEntity instanceof BankAccount ? (int) $toEntity->id : null,
            'from_account_id'      => (int) $fromAccount->id,
            'to_account_id'        => (int) $toAccount->id,
        ];
    }

    /**
     * @return array{0: Treasury|BankAccount, 1: Account}
     */
    private function resolveSingleParty(
        ?int $treasuryId,
        ?int $bankAccountId,
        int $branchId,
        string $roleLabel,
        bool $lock,
    ): array {
        if ($treasuryId !== null) {
            $query = Treasury::withoutGlobalScope(BranchScope::class)->whereKey($treasuryId);
            if ($lock) {
                $query->lockForUpdate();
            }
            $treasury = $query->first();

            if (! $treasury) {
                throw new DomainException("خزينة {$roleLabel} غير موجودة.");
            }

            if ((int) $treasury->branch_id !== $branchId) {
                throw new DomainException("خزينة {$roleLabel} لا تتبع فرع العملية؛ التحويل بين الفروع غير مسموح.");
            }

            if (! $treasury->is_active) {
                throw new DomainException("خزينة {$roleLabel} معطلة ولا يمكن استخدامها.");
            }

            $account = $this->assertValidLeafAccount((int) $treasury->account_id, $roleLabel);

            return [$treasury, $account];
        }

        $query = BankAccount::withoutGlobalScope(BranchScope::class)->whereKey($bankAccountId);
        if ($lock) {
            $query->lockForUpdate();
        }
        $bankAccount = $query->first();

        if (! $bankAccount) {
            throw new DomainException("الحساب البنكي لـ{$roleLabel} غير موجود.");
        }

        if ((int) $bankAccount->branch_id !== $branchId) {
            throw new DomainException("الحساب البنكي لـ{$roleLabel} لا يتبع فرع العملية؛ التحويل بين الفروع غير مسموح.");
        }

        if (! $bankAccount->is_active) {
            throw new DomainException("الحساب البنكي لـ{$roleLabel} معطل ولا يمكن استخدامه.");
        }

        $account = $this->assertValidLeafAccount((int) $bankAccount->account_id, $roleLabel);

        return [$bankAccount, $account];
    }

    private function assertValidLeafAccount(int $accountId, string $roleLabel): Account
    {
        $account = Account::whereKey($accountId)->first();
        if (! $account) {
            throw new DomainException("الحساب المحاسبي المرتبط بطرف {$roleLabel} غير موجود.");
        }

        if (! $account->is_active) {
            throw new DomainException("الحساب المحاسبي المرتبط بطرف {$roleLabel} غير نشط.");
        }

        if ($account->is_header || $account->is_parent || $account->children()->exists()) {
            throw new DomainException("الحساب المحاسبي المرتبط بطرف {$roleLabel} حساب تجميعي ولا يقبل الترحيل.");
        }

        return $account;
    }

    private function assertSufficientBalance(int $sourceAccountId, int $branchId, int $requiredUnits): void
    {
        // Lock the source GL account row to serialize concurrent disbursements/transfers
        Account::whereKey($sourceAccountId)->lockForUpdate()->firstOrFail();

        $available      = $this->journalService->accountBalance($sourceAccountId, null, $branchId);
        $availableUnits = $this->journalService->decimalToScaledUnits((string) $available);

        if ($requiredUnits > $availableUnits) {
            $formatted = number_format(max(0, $available), 2);
            throw new DomainException("الرصيد المتاح في الطرف المصدر ({$formatted} ر.س) غير كافٍ لإتمام العملية.");
        }
    }
}
