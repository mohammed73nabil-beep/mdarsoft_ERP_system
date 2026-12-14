<?php

namespace App\Services;

use App\Exceptions\ClosedFiscalYearException;
use App\Exceptions\MissingAccountException;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Check;
use App\Models\CheckTransaction;
use App\Models\ContactLedgerEntry;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\Scopes\BranchScope;
use App\Models\Treasury;
use App\Support\AccountCodes;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckService
{
    public function __construct(
        protected DocumentSequenceService $sequenceService,
        protected JournalService $journalService,
        protected AccountingService $accountingService,
    ) {}

    public function create(array $data): Check
    {
        return DB::transaction(function () use ($data) {
            $type         = (string) ($data['type'] ?? '');
            $branchId     = (int) ($data['branch_id'] ?? 0);
            $fiscalYearId = (int) ($data['fiscal_year_id'] ?? 0);
            $date         = (string) ($data['date'] ?? '');

            if (! in_array($type, Check::TYPES, true)) {
                throw new DomainException('نوع الشيك غير صالح.');
            }

            $units = $this->journalService->decimalToScaledUnits((string) ($data['amount'] ?? 0));
            if ($units <= 0) {
                throw new DomainException('قيمة الشيك يجب أن تكون أكبر من الصفر.');
            }
            $amountDecimal = $this->journalService->scaledUnitsToDecimal($units);

            $this->assertOpenFiscalYear($fiscalYearId, $date);

            $checksCode = $type === Check::TYPE_RECEIVED
                ? AccountCodes::NOTES_RECEIVABLE
                : AccountCodes::NOTES_PAYABLE;

            $checksAccount = Account::where('code', $checksCode)->first();
            if (! $checksAccount) {
                throw new MissingAccountException("حساب أوراق القبض/الدفع ({$checksCode}) غير موجود في دليل الحسابات.");
            }

            $contactId = ! empty($data['contact_id']) ? (int) $data['contact_id'] : null;

            if (! empty($data['contra_account_id'])) {
                $contraAccount = $this->assertValidLeafAccount((int) $data['contra_account_id'], 'الحساب المقابل');
            } elseif ($contactId) {
                $defaultCode = $type === Check::TYPE_RECEIVED ? AccountCodes::AR : AccountCodes::AP;
                $contraAccount = Account::where('code', $defaultCode)->first();
                if (! $contraAccount) {
                    throw new MissingAccountException("حساب الذمم ({$defaultCode}) غير موجود.");
                }
            } else {
                throw new DomainException('يرجى تحديد الحساب المقابل أو جهة التعامل للشيك.');
            }

            $bankAccountId = ! empty($data['bank_account_id']) ? (int) $data['bank_account_id'] : null;
            $bankName = $data['bank_name'] ?? null;

            if ($bankAccountId !== null) {
                $bank = $this->resolveActiveBank($bankAccountId, $branchId);
                $bankName = $bankName ?: $bank->bank_name;
            }

            $docNumber = $this->sequenceService->getNextNumber($branchId, $fiscalYearId, 'check');

            $check = Check::create([
                'document_number'   => $docNumber,
                'type'              => $type,
                'check_number'      => trim((string) $data['check_number']),
                'bank_name'         => $bankName,
                'bank_account_id'   => $bankAccountId,
                'date'              => $date,
                'due_date'          => ! empty($data['due_date']) ? $data['due_date'] : null,
                'amount'            => $amountDecimal,
                'contact_id'        => $contactId,
                'contra_account_id' => $contraAccount->id,
                'checks_account_id' => $checksAccount->id,
                'cost_center_id'    => ! empty($data['cost_center_id']) ? (int) $data['cost_center_id'] : null,
                'status'            => Check::STATUS_PENDING,
                'fiscal_year_id'    => $fiscalYearId,
                'branch_id'         => $branchId,
                'notes'             => $data['notes'] ?? null,
                'created_by'        => Auth::id() ?? $data['created_by'] ?? 1,
            ]);

            $entry = $this->accountingService->postCheckCreation($check);

            if ($contactId && in_array($contraAccount->code, [AccountCodes::AR, AccountCodes::AP], true)) {
                $isCreditSide = $type === Check::TYPE_RECEIVED;
                $this->recordContactLedger(
                    contactId: $contactId,
                    fiscalYearId: $fiscalYearId,
                    date: $date,
                    debit: $isCreditSide ? 0.0 : (float) $amountDecimal,
                    credit: $isCreditSide ? (float) $amountDecimal : 0.0,
                    refType: 'Check',
                    refId: $check->id,
                    journalEntryId: $entry->id,
                    description: ($type === Check::TYPE_RECEIVED ? 'شيك وارد رقم ' : 'شيك صادر رقم ') . $check->check_number,
                );
            }

            return $check->fresh(['branch', 'fiscalYear', 'bankAccount', 'contact', 'contraAccount', 'checksAccount', 'costCenter', 'journalEntries']);
        });
    }

    public function executeAction(Check $check, array $data): CheckTransaction
    {
        return DB::transaction(function () use ($check, $data) {
            $check = Check::withoutGlobalScope(BranchScope::class)
                ->whereKey($check->id)
                ->lockForUpdate()
                ->firstOrFail();

            $action = (string) ($data['action'] ?? '');
            $date   = (string) ($data['date'] ?? now()->format('Y-m-d'));
            $notes  = $data['notes'] ?? null;

            if (! in_array($action, [
                CheckTransaction::ACTION_DEPOSIT,
                CheckTransaction::ACTION_COLLECT,
                CheckTransaction::ACTION_ENDORSE,
                CheckTransaction::ACTION_BOUNCE,
                CheckTransaction::ACTION_CANCEL,
            ], true)) {
                throw new DomainException('إجراء حركة الشيك غير صالح.');
            }

            $this->assertOpenFiscalYear((int) $check->fiscal_year_id, $date);

            $fromStatus = $check->status;
            $toStatus = $this->resolveNextStatus($check, $action);

            $treasuryId = ! empty($data['treasury_id']) ? (int) $data['treasury_id'] : null;
            $bankAccountId = ! empty($data['bank_account_id']) ? (int) $data['bank_account_id'] : null;
            $targetAccountId = ! empty($data['target_account_id']) ? (int) $data['target_account_id'] : null;
            $endorseContactId = ! empty($data['contact_id']) ? (int) $data['contact_id'] : null;
            $targetAccount = null;

            if ($action === CheckTransaction::ACTION_DEPOSIT) {
                if (! $bankAccountId) {
                    throw new DomainException('يرجى تحديد الحساب البنكي لحافظة الشيكات.');
                }
                $bank = $this->resolveActiveBank($bankAccountId, (int) $check->branch_id);
                $targetAccountId = (int) $bank->account_id;
            } elseif ($action === CheckTransaction::ACTION_COLLECT) {
                if (($treasuryId === null && $bankAccountId === null) || ($treasuryId !== null && $bankAccountId !== null)) {
                    throw new DomainException('يرجى تحديد الخزينة أو الحساب البنكي لتحصيل/صرف الشيك.');
                }

                if ($treasuryId !== null) {
                    $treasury = $this->resolveActiveTreasury($treasuryId, (int) $check->branch_id);
                    $targetAccountId = (int) $treasury->account_id;
                } else {
                    $bank = $this->resolveActiveBank($bankAccountId, (int) $check->branch_id);
                    $targetAccountId = (int) $bank->account_id;
                }

                if ($check->type === Check::TYPE_ISSUED) {
                    $units = $this->journalService->decimalToScaledUnits((string) $check->amount);
                    $this->assertSufficientBalance($targetAccountId, (int) $check->branch_id, $units);
                }
            } elseif ($action === CheckTransaction::ACTION_ENDORSE) {
                if (! $targetAccountId) {
                    throw new DomainException('يرجى تحديد الحساب المستفيد لتظهير الشيك.');
                }
                $targetAccount = $this->assertValidLeafAccount($targetAccountId, 'الحساب المستفيد');
            }

            $tx = CheckTransaction::create([
                'check_id'          => $check->id,
                'action'            => $action,
                'date'              => $date,
                'from_status'       => $fromStatus,
                'to_status'         => $toStatus,
                'treasury_id'       => $treasuryId,
                'bank_account_id'   => $bankAccountId,
                'target_account_id' => $targetAccountId,
                'contact_id'        => $endorseContactId,
                'notes'             => $notes,
                'created_by'        => Auth::id() ?? $data['created_by'] ?? 1,
            ]);

            $journalEntryId = null;

            if ($action === CheckTransaction::ACTION_CANCEL) {
                $creationSubtype = $check->type === Check::TYPE_RECEIVED
                    ? 'check_received_create'
                    : 'check_issued_create';

                $creationEntry = JournalEntry::withoutGlobalScope(BranchScope::class)
                    ->where('journalable_type', 'Check')
                    ->where('journalable_id', $check->id)
                    ->where('entry_subtype', $creationSubtype)
                    ->where('status', 'posted')
                    ->latest('id')
                    ->first()
                    ?? JournalEntry::withoutGlobalScope(BranchScope::class)
                        ->where('journalable_type', 'Check')
                        ->where('journalable_id', $check->id)
                        ->where('status', 'posted')
                        ->latest('id')
                        ->first();

                if ($creationEntry) {
                    $reversedEntry = $this->journalService->reverse(
                        $creationEntry,
                        "عكس قيد إنشاء الشيك رقم {$check->check_number} عند الإلغاء"
                    );
                    $journalEntryId = $reversedEntry->id;
                    $this->mirrorContactLedgerForJournal($creationEntry->id, $reversedEntry->id, "عكس إلغاء الشيك رقم {$check->check_number}");
                }
            } else {
                $entry = $this->accountingService->postCheckTransaction($check, $tx);
                if ($entry) {
                    $journalEntryId = $entry->id;
                }
            }

            if ($journalEntryId !== null) {
                DB::table('check_transactions')
                    ->where('id', $tx->id)
                    ->update(['journal_entry_id' => $journalEntryId, 'updated_at' => now()]);
                $tx->refresh();
            }

            $checkUpdates = ['status' => $toStatus];
            if ($action === CheckTransaction::ACTION_DEPOSIT && $bankAccountId !== null) {
                $checkUpdates['bank_account_id'] = $bankAccountId;
            }
            $check->update($checkUpdates);

            $amountFloat = (float) $this->journalService->scaledUnitsToDecimal(
                $this->journalService->decimalToScaledUnits((string) $check->amount)
            );

            if ($action === CheckTransaction::ACTION_ENDORSE && $endorseContactId && $targetAccount && in_array($targetAccount->code, [AccountCodes::AR, AccountCodes::AP], true)) {
                $this->recordContactLedger(
                    contactId: $endorseContactId,
                    fiscalYearId: (int) $check->fiscal_year_id,
                    date: $date,
                    debit: $amountFloat,
                    credit: 0.0,
                    refType: 'CheckTransaction',
                    refId: $tx->id,
                    journalEntryId: $journalEntryId,
                    description: "تظهير شيك وارد رقم {$check->check_number}",
                );
            } elseif ($action === CheckTransaction::ACTION_BOUNCE && $check->contact_id) {
                $contraAccount = Account::whereKey($check->contra_account_id)->first();
                if ($contraAccount && in_array($contraAccount->code, [AccountCodes::AR, AccountCodes::AP], true)) {
                    $isReceived = $check->type === Check::TYPE_RECEIVED;
                    $this->recordContactLedger(
                        contactId: (int) $check->contact_id,
                        fiscalYearId: (int) $check->fiscal_year_id,
                        date: $date,
                        debit: $isReceived ? $amountFloat : 0.0,
                        credit: $isReceived ? 0.0 : $amountFloat,
                        refType: 'CheckTransaction',
                        refId: $tx->id,
                        journalEntryId: $journalEntryId,
                        description: "ارتداد شيك رقم {$check->check_number}",
                    );
                }
            }

            if ($action === CheckTransaction::ACTION_COLLECT) {
                DB::afterCommit(function () use ($check, $tx): void {
                    $check->loadMissing('contact');
                    event(new \App\Events\ErpDomainEvent(
                        eventKey: 'check.collected',
                        variables: [
                            'check_number' => $check->check_number,
                            'check_type' => $check->type === Check::TYPE_RECEIVED ? 'شيك وارد' : 'شيك صادر',
                            'amount' => number_format((float) $check->amount, 2) . ' ر.س',
                            'due_date' => is_string($check->due_date) ? $check->due_date : ($check->due_date?->format('Y-m-d') ?? ''),
                            'contact_name' => $check->contact?->name ?? '',
                        ],
                        branchId: $check->branch_id ? (int) $check->branch_id : null,
                        actionUrl: "/general-ledger/checks/{$check->id}",
                        requiredPermission: 'checks.view',
                        type: 'success',
                        dedupKey: "check.collected:{$tx->id}",
                    ));
                });
            } elseif ($action === CheckTransaction::ACTION_BOUNCE) {
                DB::afterCommit(function () use ($check, $tx, $date): void {
                    $check->loadMissing('contact');
                    event(new \App\Events\ErpDomainEvent(
                        eventKey: 'check.bounced',
                        variables: [
                            'check_number' => $check->check_number,
                            'check_type' => $check->type === Check::TYPE_RECEIVED ? 'شيك وارد' : 'شيك صادر',
                            'amount' => number_format((float) $check->amount, 2) . ' ر.س',
                            'contact_name' => $check->contact?->name ?? '',
                            'bounce_date' => $date,
                        ],
                        branchId: $check->branch_id ? (int) $check->branch_id : null,
                        actionUrl: "/general-ledger/checks/{$check->id}",
                        requiredPermission: 'checks.view',
                        type: 'danger',
                        dedupKey: "check.bounced:{$tx->id}",
                    ));
                });
            }

            return $tx->fresh(['check', 'treasury', 'bankAccount', 'targetAccount', 'contact', 'journalEntry']);
        });
    }

    public function revertTransaction(CheckTransaction $tx, ?string $notes = null): Check
    {
        return DB::transaction(function () use ($tx, $notes) {
            $tx = CheckTransaction::whereKey($tx->id)->lockForUpdate()->firstOrFail();
            $check = Check::withoutGlobalScope(BranchScope::class)
                ->whereKey($tx->check_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($tx->is_reverted || $tx->action === CheckTransaction::ACTION_RETURN) {
                throw new DomainException('تمت إعادة هذه الحركة مسبقاً.');
            }

            if ($check->status !== $tx->to_status) {
                throw new DomainException('يمكن إعادة أحدث حركة نافذة على الشيك فقط.');
            }

            $fiscalYear = FiscalYear::whereKey($check->fiscal_year_id)->lockForUpdate()->firstOrFail();
            if ($fiscalYear->status === 'closed') {
                throw new ClosedFiscalYearException('لا يمكن إعادة حركة شيك في سنة مالية مغلقة.');
            }

            if ($tx->journal_entry_id) {
                $entry = JournalEntry::withoutGlobalScope(BranchScope::class)
                    ->whereKey($tx->journal_entry_id)
                    ->lockForUpdate()
                    ->first();

                if ($entry && $entry->status === 'posted') {
                    $reversedEntry = $this->journalService->reverse(
                        $entry,
                        "عكس حركة الشيك رقم {$check->check_number} عند الإعادة"
                    );
                    $this->mirrorContactLedgerForJournal($entry->id, $reversedEntry->id, "عكس إعادة حركة الشيك رقم {$check->check_number}");
                }
            }

            $tx->update([
                'is_reverted' => true,
                'reverted_at' => now(),
            ]);

            $check->update(['status' => $tx->from_status]);

            CheckTransaction::create([
                'check_id'    => $check->id,
                'action'      => CheckTransaction::ACTION_RETURN,
                'date'        => now()->format('Y-m-d'),
                'from_status' => $tx->to_status,
                'to_status'   => $tx->from_status,
                'notes'       => $notes ?: "إعادة الحركة رقم {$tx->id}",
                'created_by'  => Auth::id() ?? 1,
            ]);

            return $check->fresh(['transactions', 'journalEntries']);
        });
    }

    public function editTransaction(CheckTransaction $tx, array $newData): CheckTransaction
    {
        return DB::transaction(function () use ($tx, $newData) {
            $check = $this->revertTransaction($tx, 'تعديل إجراء الشيك');

            return $this->executeAction($check, $newData);
        });
    }

    private function resolveNextStatus(Check $check, string $action): string
    {
        if ($check->type === Check::TYPE_RECEIVED) {
            return match ($action) {
                CheckTransaction::ACTION_DEPOSIT => $check->status === Check::STATUS_PENDING
                    ? Check::STATUS_DEPOSITED
                    : throw new DomainException('يمكن إيداع الشيك الوارد في حافظة البنك من حالة معلق فقط.'),
                CheckTransaction::ACTION_COLLECT => in_array($check->status, [Check::STATUS_PENDING, Check::STATUS_DEPOSITED], true)
                    ? Check::STATUS_COLLECTED
                    : throw new DomainException('يمكن تحصيل الشيك الوارد من حالة معلق أو حافظة بنك فقط.'),
                CheckTransaction::ACTION_ENDORSE => $check->status === Check::STATUS_PENDING
                    ? Check::STATUS_ENDORSED
                    : throw new DomainException('يمكن تظهير الشيك الوارد من حالة معلق فقط.'),
                CheckTransaction::ACTION_BOUNCE => in_array($check->status, [Check::STATUS_PENDING, Check::STATUS_DEPOSITED], true)
                    ? Check::STATUS_BOUNCED
                    : throw new DomainException('لا يمكن تسجيل ارتداد للشيك في حالته الحالية.'),
                CheckTransaction::ACTION_CANCEL => in_array($check->status, [Check::STATUS_PENDING, Check::STATUS_DEPOSITED], true)
                    ? Check::STATUS_CANCELLED
                    : throw new DomainException('لا يمكن إلغاء الشيك بعد تحصيله أو تظهيره أو ارتداده.'),
                default => throw new DomainException('إجراء غير مدعوم للشيك الوارد.'),
            };
        }

        return match ($action) {
            CheckTransaction::ACTION_COLLECT => $check->status === Check::STATUS_PENDING
                ? Check::STATUS_COLLECTED
                : throw new DomainException('يمكن صرف الشيك الصادر من حالة معلق فقط.'),
            CheckTransaction::ACTION_BOUNCE => $check->status === Check::STATUS_PENDING
                ? Check::STATUS_BOUNCED
                : throw new DomainException('يمكن تسجيل ارتداد الشيك الصادر من حالة معلق فقط.'),
            CheckTransaction::ACTION_CANCEL => $check->status === Check::STATUS_PENDING
                ? Check::STATUS_CANCELLED
                : throw new DomainException('لا يمكن إلغاء الشيك الصادر بعد صرفه أو ارتداده.'),
            default => throw new DomainException('هذا الإجراء مخصص للشيكات الواردة فقط.'),
        };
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

    private function resolveActiveTreasury(int $treasuryId, int $branchId): Treasury
    {
        $treasury = Treasury::withoutGlobalScope(BranchScope::class)->lockForUpdate()->find($treasuryId);
        if (! $treasury) {
            throw new DomainException('الخزينة المحددة غير موجودة.');
        }
        if ((int) $treasury->branch_id !== $branchId) {
            throw new DomainException('الخزينة المحددة لا تتبع فرع الشيك.');
        }
        if (! $treasury->is_active) {
            throw new DomainException('الخزينة المحددة معطلة.');
        }
        $this->assertValidLeafAccount((int) $treasury->account_id, 'الخزينة');

        return $treasury;
    }

    private function resolveActiveBank(int $bankAccountId, int $branchId): BankAccount
    {
        $bank = BankAccount::withoutGlobalScope(BranchScope::class)->lockForUpdate()->find($bankAccountId);
        if (! $bank) {
            throw new DomainException('الحساب البنكي المحدد غير موجود.');
        }
        if ((int) $bank->branch_id !== $branchId) {
            throw new DomainException('الحساب البنكي المحدد لا يتبع فرع الشيك.');
        }
        if (! $bank->is_active) {
            throw new DomainException('الحساب البنكي المحدد معطل.');
        }
        $this->assertValidLeafAccount((int) $bank->account_id, 'الحساب البنكي');

        return $bank;
    }

    private function assertValidLeafAccount(int $accountId, string $label): Account
    {
        $account = Account::whereKey($accountId)->first();
        if (! $account) {
            throw new DomainException("{$label} غير موجود في دليل الحسابات.");
        }
        if (! $account->is_active) {
            throw new DomainException("{$label} غير نشط.");
        }
        if ($account->is_header || $account->is_parent || $account->children()->exists()) {
            throw new DomainException("{$label} حساب تجميعي ولا يقبل الترحيل.");
        }

        return $account;
    }

    private function assertSufficientBalance(int $sourceAccountId, int $branchId, int $requiredUnits): void
    {
        Account::whereKey($sourceAccountId)->lockForUpdate()->firstOrFail();

        $available      = $this->journalService->accountBalance($sourceAccountId, null, $branchId);
        $availableUnits = $this->journalService->decimalToScaledUnits((string) $available);

        if ($requiredUnits > $availableUnits) {
            $formatted = number_format(max(0, $available), 2);
            throw new DomainException("الرصيد المتاح في الطرف المصدر ({$formatted} ر.س) غير كافٍ لصرف الشيك.");
        }
    }

    private function recordContactLedger(
        int $contactId,
        int $fiscalYearId,
        string $date,
        float $debit,
        float $credit,
        string $refType,
        int $refId,
        ?int $journalEntryId,
        string $description,
    ): void {
        ContactLedgerEntry::create([
            'contact_id'       => $contactId,
            'journal_entry_id' => $journalEntryId,
            'fiscal_year_id'   => $fiscalYearId,
            'date'             => $date,
            'debit'            => round($debit, 4),
            'credit'           => round($credit, 4),
            'reference_type'   => $refType,
            'reference_id'     => $refId,
            'description'      => $description,
        ]);
    }

    private function mirrorContactLedgerForJournal(int $originalJournalEntryId, int $reversedJournalEntryId, string $description): void
    {
        $entries = ContactLedgerEntry::where('journal_entry_id', $originalJournalEntryId)->get();

        foreach ($entries as $entry) {
            $this->recordContactLedger(
                contactId: (int) $entry->contact_id,
                fiscalYearId: (int) $entry->fiscal_year_id,
                date: now()->format('Y-m-d'),
                debit: (float) $entry->credit,
                credit: (float) $entry->debit,
                refType: (string) $entry->reference_type,
                refId: (int) $entry->reference_id,
                journalEntryId: $reversedJournalEntryId,
                description: $description,
            );
        }
    }
}
