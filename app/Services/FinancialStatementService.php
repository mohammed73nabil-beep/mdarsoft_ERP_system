<?php

namespace App\Services;

use App\Models\BankAccount;
use App\Models\BankTransfer;
use App\Models\Check;
use App\Models\FiscalYear;
use App\Models\PurchaseOrder;
use App\Models\SaleOrder;
use App\Models\Scopes\BranchScope;
use App\Models\Treasury;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;

class FinancialStatementService
{
    public function __construct(
        protected JournalService $journalService,
    ) {}

    /**
     * Build chronological statement for a GL account (Treasury or BankAccount)
     * using integer scaled units (10000 = 1.0000) and zero float arithmetic.
     */
    public function accountStatement(
        int $accountId,
        ?int $branchId,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?string $entrySubtype = null,
        ?int $fiscalYearId = null,
    ): array {
        if ($branchId === -1) {
            return [
                'opening_balance' => '0.0000',
                'total_debit'     => '0.0000',
                'total_credit'    => '0.0000',
                'closing_balance' => '0.0000',
                'rows'            => [],
            ];
        }

        // 1. Opening balance strictly before dateFrom (within fiscal year if specified)
        $openingUnits = 0;
        if ($dateFrom) {
            $openQuery = DB::table('journal_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
                ->whereIn('journal_entries.status', ['posted', 'reversed'])
                ->where('journal_lines.account_id', $accountId)
                ->where('journal_entries.date', '<', $dateFrom);

            if ($branchId !== null && $branchId > 0) {
                $openQuery->where('journal_entries.branch_id', $branchId);
            }
            if ($fiscalYearId) {
                $openQuery->where('journal_entries.fiscal_year_id', $fiscalYearId);
            } else {
                $this->journalService->excludeYearOpeningEntries($openQuery, 'journal_entries');
            }

            $openRow = $openQuery
                ->selectRaw('COALESCE(SUM(journal_lines.debit), 0) as sum_debit, COALESCE(SUM(journal_lines.credit), 0) as sum_credit')
                ->first();

            $openingUnits = $this->journalService->decimalToScaledUnits((string) ($openRow->sum_debit ?? '0'))
                - $this->journalService->decimalToScaledUnits((string) ($openRow->sum_credit ?? '0'));
        }

        // 2. Period lines ordered chronologically
        $linesQuery = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->leftJoin('branches', 'branches.id', '=', 'journal_entries.branch_id')
            ->whereIn('journal_entries.status', ['posted', 'reversed'])
            ->where('journal_lines.account_id', $accountId)
            ->orderBy('journal_entries.date')
            ->orderBy('journal_entries.id')
            ->orderBy('journal_lines.id')
            ->select([
                'journal_lines.id as line_id',
                'journal_lines.debit',
                'journal_lines.credit',
                'journal_lines.description as line_description',
                'journal_entries.id as entry_id',
                'journal_entries.entry_number',
                'journal_entries.date',
                'journal_entries.description as entry_description',
                'journal_entries.journalable_type',
                'journal_entries.journalable_id',
                'journal_entries.entry_subtype',
                'journal_entries.status as entry_status',
                'branches.name as branch_name',
            ]);

        if ($branchId !== null && $branchId > 0) {
            $linesQuery->where('journal_entries.branch_id', $branchId);
        }
        if ($fiscalYearId) {
            $linesQuery->where('journal_entries.fiscal_year_id', $fiscalYearId);
        } else {
            $this->journalService->excludeYearOpeningEntries($linesQuery, 'journal_entries');
        }
        if ($dateFrom) {
            $linesQuery->where('journal_entries.date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $linesQuery->where('journal_entries.date', '<=', $dateTo);
        }
        if ($entrySubtype) {
            $linesQuery->where('journal_entries.entry_subtype', $entrySubtype);
        }

        $rawRows = $linesQuery->get();
        $docLinks = $this->batchResolveDocumentLinks($rawRows);

        $runningUnits = $openingUnits;
        $totalDebitUnits = 0;
        $totalCreditUnits = 0;
        $rows = [];

        foreach ($rawRows as $r) {
            $debitUnits = $this->journalService->decimalToScaledUnits((string) $r->debit);
            $creditUnits = $this->journalService->decimalToScaledUnits((string) $r->credit);

            $totalDebitUnits += $debitUnits;
            $totalCreditUnits += $creditUnits;
            $runningUnits += ($debitUnits - $creditUnits);

            $docKey = ($r->journalable_type ?? '') . ':' . ($r->journalable_id ?? '');
            $doc = $docLinks[$docKey] ?? null;

            $rows[] = [
                'line_id'          => (int) $r->line_id,
                'entry_id'         => (int) $r->entry_id,
                'entry_number'     => $r->entry_number,
                'date'             => (string) $r->date,
                'branch_name'      => $r->branch_name,
                'entry_subtype'    => $r->entry_subtype,
                'type_label'       => $this->subtypeLabel($r->entry_subtype, $r->journalable_type),
                'entry_status'     => $r->entry_status,
                'description'      => $r->line_description ?: $r->entry_description,
                'document_number'  => $doc['number'] ?? $r->entry_number,
                'document_url'     => $doc['url'] ?? null,
                'debit'            => $this->journalService->scaledUnitsToDecimal($debitUnits),
                'credit'           => $this->journalService->scaledUnitsToDecimal($creditUnits),
                'running_balance'  => $this->journalService->scaledUnitsToDecimal($runningUnits),
            ];
        }

        return [
            'opening_balance' => $this->journalService->scaledUnitsToDecimal($openingUnits),
            'total_debit'     => $this->journalService->scaledUnitsToDecimal($totalDebitUnits),
            'total_credit'    => $this->journalService->scaledUnitsToDecimal($totalCreditUnits),
            'closing_balance' => $this->journalService->scaledUnitsToDecimal($runningUnits),
            'rows'            => $rows,
        ];
    }

    /**
     * Report 3: Treasury Balances Report.
     */
    public function treasuryBalances(?int $branchId, ?string $asOf = null): array
    {
        if ($branchId === -1) {
            return ['rows' => [], 'total_balance' => '0.0000'];
        }

        $query = Treasury::withoutGlobalScope(BranchScope::class)
            ->with(['branch:id,name', 'account:id,code,name,name_ar'])
            ->orderBy('branch_id')
            ->orderBy('name');

        if ($branchId !== null && $branchId > 0) {
            $query->where('branch_id', $branchId);
        }

        $treasuries = $query->get();
        $branchSummaries = [];

        $seenAccounts = [];
        $totalUniqueUnits = 0;
        $rows = [];

        foreach ($treasuries as $t) {
            $bId = (int) $t->branch_id;
            if (! isset($branchSummaries[$bId])) {
                $branchSummaries[$bId] = $this->journalService->accountBalancesSummary($bId, $asOf);
            }

            $stats = $branchSummaries[$bId][(int) $t->account_id] ?? ['debit_units' => 0, 'credit_units' => 0];
            $netUnits = $stats['debit_units'] - $stats['credit_units'];

            $uniqueKey = "{$bId}:{$t->account_id}";
            if (! isset($seenAccounts[$uniqueKey])) {
                $seenAccounts[$uniqueKey] = true;
                $totalUniqueUnits += $netUnits;
            }

            $rows[] = [
                'id'            => $t->id,
                'name'          => $t->name,
                'branch_id'     => $t->branch_id,
                'branch_name'   => $t->branch?->name,
                'account_id'    => $t->account_id,
                'account_code'  => $t->account?->code,
                'account_name'  => $t->account?->name_ar ?: $t->account?->name,
                'is_default'    => (bool) $t->is_default,
                'is_active'     => (bool) $t->is_active,
                'debit'         => $this->journalService->scaledUnitsToDecimal($stats['debit_units']),
                'credit'        => $this->journalService->scaledUnitsToDecimal($stats['credit_units']),
                'balance'       => $this->journalService->scaledUnitsToDecimal($netUnits),
            ];
        }

        return [
            'rows'          => $rows,
            'total_balance' => $this->journalService->scaledUnitsToDecimal($totalUniqueUnits),
        ];
    }

    /**
     * Report 4: Bank Account Balances Report.
     */
    public function bankAccountBalances(?int $branchId, ?string $asOf = null): array
    {
        if ($branchId === -1) {
            return ['rows' => [], 'total_balance' => '0.0000'];
        }

        $query = BankAccount::withoutGlobalScope(BranchScope::class)
            ->with(['branch:id,name', 'account:id,code,name,name_ar'])
            ->orderBy('branch_id')
            ->orderBy('bank_name');

        if ($branchId !== null && $branchId > 0) {
            $query->where('branch_id', $branchId);
        }

        $banks = $query->get();
        $branchSummaries = [];

        $seenAccounts = [];
        $totalUniqueUnits = 0;
        $rows = [];

        foreach ($banks as $b) {
            $bId = (int) $b->branch_id;
            if (! isset($branchSummaries[$bId])) {
                $branchSummaries[$bId] = $this->journalService->accountBalancesSummary($bId, $asOf);
            }

            $stats = $branchSummaries[$bId][(int) $b->account_id] ?? ['debit_units' => 0, 'credit_units' => 0];
            $netUnits = $stats['debit_units'] - $stats['credit_units'];

            $uniqueKey = "{$bId}:{$b->account_id}";
            if (! isset($seenAccounts[$uniqueKey])) {
                $seenAccounts[$uniqueKey] = true;
                $totalUniqueUnits += $netUnits;
            }

            $rows[] = [
                'id'             => $b->id,
                'bank_name'      => $b->bank_name,
                'account_number' => $b->account_number,
                'iban'           => $b->iban,
                'branch_id'      => $b->branch_id,
                'branch_name'    => $b->branch?->name,
                'account_id'     => $b->account_id,
                'account_code'   => $b->account?->code,
                'account_name'   => $b->account?->name_ar ?: $b->account?->name,
                'is_active'      => (bool) $b->is_active,
                'debit'          => $this->journalService->scaledUnitsToDecimal($stats['debit_units']),
                'credit'         => $this->journalService->scaledUnitsToDecimal($stats['credit_units']),
                'balance'        => $this->journalService->scaledUnitsToDecimal($netUnits),
            ];
        }

        return [
            'rows'          => $rows,
            'total_balance' => $this->journalService->scaledUnitsToDecimal($totalUniqueUnits),
        ];
    }

    /**
     * Report 5: Receipts & Payments Report (posted Vouchers only — excludes draft & cancelled).
     */
    public function receiptsAndPaymentsReport(?int $branchId, ?string $dateFrom = null, ?string $dateTo = null, ?string $voucherType = null): array
    {
        if ($branchId === -1) {
            return ['rows' => [], 'total_receipts' => '0.0000', 'total_payments' => '0.0000', 'net' => '0.0000'];
        }

        $query = Voucher::withoutGlobalScope(BranchScope::class)
            ->with(['branch:id,name', 'treasury:id,name', 'bankAccount:id,bank_name', 'paymentMethod:id,name', 'contraAccount:id,code,name,name_ar', 'contact:id,name'])
            ->where('status', 'posted')
            ->orderBy('date')
            ->orderBy('id');

        if ($branchId !== null && $branchId > 0) {
            $query->where('branch_id', $branchId);
        }
        if ($dateFrom) {
            $query->whereDate('date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('date', '<=', $dateTo);
        }
        if ($voucherType && in_array($voucherType, ['receipt', 'payment'], true)) {
            $query->where('type', $voucherType);
        }

        $vouchers = $query->get();
        $receiptUnits = 0;
        $paymentUnits = 0;
        $rows = [];

        foreach ($vouchers as $v) {
            $units = $this->journalService->decimalToScaledUnits((string) $v->amount);
            if ($v->type === 'receipt') {
                $receiptUnits += $units;
            } else {
                $paymentUnits += $units;
            }

            $rows[] = [
                'id'             => $v->id,
                'voucher_number' => $v->voucher_number,
                'type'           => $v->type,
                'date'           => $v->date?->format('Y-m-d'),
                'branch_name'    => $v->branch?->name,
                'channel'        => $v->treasury?->name ?: ($v->bankAccount?->bank_name ?: $v->paymentMethod?->name),
                'contra_account' => $v->contraAccount ? "{$v->contraAccount->code} - " . ($v->contraAccount->name_ar ?: $v->contraAccount->name) : '—',
                'contact_name'   => $v->contact?->name,
                'amount'         => $this->journalService->scaledUnitsToDecimal($units),
                'description'    => $v->description,
                'url'            => "/general-ledger/vouchers/{$v->id}",
            ];
        }

        return [
            'rows'           => $rows,
            'total_receipts' => $this->journalService->scaledUnitsToDecimal($receiptUnits),
            'total_payments' => $this->journalService->scaledUnitsToDecimal($paymentUnits),
            'net'            => $this->journalService->scaledUnitsToDecimal($receiptUnits - $paymentUnits),
        ];
    }

    /**
     * Report 6: Bank Transfers, Deposits & Withdrawals Report (posted only).
     */
    public function bankTransfersReport(?int $branchId, ?string $dateFrom = null, ?string $dateTo = null, ?string $type = null): array
    {
        if ($branchId === -1) {
            return ['rows' => [], 'total_deposits' => '0.0000', 'total_withdrawals' => '0.0000', 'total_transfers' => '0.0000'];
        }

        $query = BankTransfer::withoutGlobalScope(BranchScope::class)
            ->with(['branch:id,name', 'fromTreasury:id,name', 'fromBankAccount:id,bank_name', 'toTreasury:id,name', 'toBankAccount:id,bank_name'])
            ->where('status', BankTransfer::STATUS_POSTED)
            ->orderBy('date')
            ->orderBy('id');

        if ($branchId !== null && $branchId > 0) {
            $query->where('branch_id', $branchId);
        }
        if ($dateFrom) {
            $query->whereDate('date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('date', '<=', $dateTo);
        }
        if ($type && in_array($type, BankTransfer::TYPES, true)) {
            $query->where('type', $type);
        }

        $items = $query->get();
        $depUnits = 0;
        $withUnits = 0;
        $trfUnits = 0;
        $rows = [];

        foreach ($items as $bt) {
            $units = $this->journalService->decimalToScaledUnits((string) $bt->amount);
            if ($bt->type === BankTransfer::TYPE_DEPOSIT) {
                $depUnits += $units;
            } elseif ($bt->type === BankTransfer::TYPE_WITHDRAWAL) {
                $withUnits += $units;
            } else {
                $trfUnits += $units;
            }

            $rows[] = [
                'id'              => $bt->id,
                'transfer_number' => $bt->transfer_number,
                'type'            => $bt->type,
                'date'            => $bt->date?->format('Y-m-d'),
                'branch_name'     => $bt->branch?->name,
                'from_label'      => $bt->fromTreasury?->name ?: ($bt->fromBankAccount?->bank_name ?: '—'),
                'to_label'        => $bt->toTreasury?->name ?: ($bt->toBankAccount?->bank_name ?: '—'),
                'amount'          => $this->journalService->scaledUnitsToDecimal($units),
                'notes'           => $bt->notes,
                'url'             => "/general-ledger/bank-transfers/{$bt->id}",
            ];
        }

        return [
            'rows'              => $rows,
            'total_deposits'    => $this->journalService->scaledUnitsToDecimal($depUnits),
            'total_withdrawals' => $this->journalService->scaledUnitsToDecimal($withUnits),
            'total_transfers'   => $this->journalService->scaledUnitsToDecimal($trfUnits),
        ];
    }

    /**
     * Report 7: Checks Status Summary Report.
     */
    public function checksStatusReport(?int $branchId, ?string $dateFrom = null, ?string $dateTo = null, ?string $type = null, ?string $status = null): array
    {
        if ($branchId === -1) {
            return ['rows' => [], 'by_status' => [], 'total_amount' => '0.0000'];
        }

        $query = Check::withoutGlobalScope(BranchScope::class)
            ->with(['branch:id,name', 'contact:id,name', 'bankAccount:id,bank_name'])
            ->orderBy('date')
            ->orderBy('id');

        if ($branchId !== null && $branchId > 0) {
            $query->where('branch_id', $branchId);
        }
        if ($dateFrom) {
            $query->whereDate('date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('date', '<=', $dateTo);
        }
        if ($type && in_array($type, Check::TYPES, true)) {
            $query->where('type', $type);
        }
        if ($status && in_array($status, Check::STATUSES, true)) {
            $query->where('status', $status);
        }

        $checks = $query->get();
        $totalUnits = 0;
        $byStatus = [];
        $rows = [];

        foreach ($checks as $c) {
            $units = $this->journalService->decimalToScaledUnits((string) $c->amount);
            if ($c->status !== Check::STATUS_CANCELLED) {
                $totalUnits += $units;
            }

            if (! isset($byStatus[$c->status])) {
                $byStatus[$c->status] = ['count' => 0, 'units' => 0];
            }
            $byStatus[$c->status]['count'] += 1;
            $byStatus[$c->status]['units'] += $units;

            $rows[] = [
                'id'              => $c->id,
                'document_number' => $c->document_number,
                'check_number'    => $c->check_number,
                'type'            => $c->type,
                'status'          => $c->status,
                'date'            => $c->date?->format('Y-m-d'),
                'due_date'        => $c->due_date?->format('Y-m-d'),
                'branch_name'     => $c->branch?->name,
                'contact_name'    => $c->contact?->name ?: '—',
                'bank_name'       => $c->bankAccount?->bank_name ?: ($c->bank_name ?: '—'),
                'amount'          => $this->journalService->scaledUnitsToDecimal($units),
                'url'             => "/general-ledger/checks/{$c->id}",
            ];
        }

        $formattedStatuses = [];
        foreach ($byStatus as $st => $info) {
            $formattedStatuses[$st] = [
                'count' => $info['count'],
                'total' => $this->journalService->scaledUnitsToDecimal($info['units']),
            ];
        }

        return [
            'rows'         => $rows,
            'by_status'    => $formattedStatuses,
            'total_amount' => $this->journalService->scaledUnitsToDecimal($totalUnits),
        ];
    }

    /**
     * Report 8: Total Financial Movements during a period (aggregated from posted/reversed journal_entries).
     */
    public function periodMovementsSummary(?int $branchId, ?string $dateFrom = null, ?string $dateTo = null, ?int $fiscalYearId = null): array
    {
        if ($branchId === -1) {
            return ['rows' => [], 'total_debit' => '0.0000', 'total_credit' => '0.0000'];
        }

        $query = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->whereIn('journal_entries.status', ['posted', 'reversed'])
            ->groupBy('journal_entries.journalable_type', 'journal_entries.entry_subtype')
            ->select([
                'journal_entries.journalable_type',
                'journal_entries.entry_subtype',
                DB::raw('COUNT(DISTINCT journal_entries.id) as entries_count'),
                DB::raw('COALESCE(SUM(journal_lines.debit), 0) as sum_debit'),
                DB::raw('COALESCE(SUM(journal_lines.credit), 0) as sum_credit'),
            ])
            ->orderBy('journal_entries.journalable_type')
            ->orderBy('journal_entries.entry_subtype');

        if ($branchId !== null && $branchId > 0) {
            $query->where('journal_entries.branch_id', $branchId);
        }
        if ($fiscalYearId) {
            $query->where('journal_entries.fiscal_year_id', $fiscalYearId);
        } else {
            $this->journalService->excludeYearOpeningEntries($query, 'journal_entries');
        }
        if ($dateFrom) {
            $query->whereDate('journal_entries.date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('journal_entries.date', '<=', $dateTo);
        }

        $raw = $query->get();
        $totalDebitUnits = 0;
        $totalCreditUnits = 0;
        $rows = [];

        foreach ($raw as $r) {
            $dUnits = $this->journalService->decimalToScaledUnits((string) $r->sum_debit);
            $cUnits = $this->journalService->decimalToScaledUnits((string) $r->sum_credit);
            $totalDebitUnits += $dUnits;
            $totalCreditUnits += $cUnits;

            $rows[] = [
                'journalable_type' => $r->journalable_type ?: 'Manual',
                'entry_subtype'    => $r->entry_subtype ?: 'manual',
                'label'            => $this->subtypeLabel($r->entry_subtype, $r->journalable_type),
                'entries_count'    => (int) $r->entries_count,
                'total_debit'      => $this->journalService->scaledUnitsToDecimal($dUnits),
                'total_credit'     => $this->journalService->scaledUnitsToDecimal($cUnits),
            ];
        }

        return [
            'rows'         => $rows,
            'total_debit'  => $this->journalService->scaledUnitsToDecimal($totalDebitUnits),
            'total_credit' => $this->journalService->scaledUnitsToDecimal($totalCreditUnits),
        ];
    }

    private function batchResolveDocumentLinks($rawRows): array
    {
        $byType = [];
        foreach ($rawRows as $r) {
            if ($r->journalable_type && $r->journalable_id) {
                $byType[$r->journalable_type][] = (int) $r->journalable_id;
            }
        }

        $links = [];

        if (! empty($byType['Voucher'])) {
            $vouchers = Voucher::withoutGlobalScope(BranchScope::class)
                ->withTrashed()
                ->whereIn('id', array_unique($byType['Voucher']))
                ->pluck('voucher_number', 'id');
            foreach ($vouchers as $id => $num) {
                $links["Voucher:{$id}"] = ['number' => $num, 'url' => "/general-ledger/vouchers/{$id}"];
            }
        }

        if (! empty($byType['BankTransfer'])) {
            $transfers = BankTransfer::withoutGlobalScope(BranchScope::class)
                ->withTrashed()
                ->whereIn('id', array_unique($byType['BankTransfer']))
                ->pluck('transfer_number', 'id');
            foreach ($transfers as $id => $num) {
                $links["BankTransfer:{$id}"] = ['number' => $num, 'url' => "/general-ledger/bank-transfers/{$id}"];
            }
        }

        if (! empty($byType['Check'])) {
            $checks = Check::withoutGlobalScope(BranchScope::class)
                ->withTrashed()
                ->whereIn('id', array_unique($byType['Check']))
                ->get(['id', 'document_number', 'check_number']);
            foreach ($checks as $c) {
                $links["Check:{$c->id}"] = [
                    'number' => "{$c->document_number} ({$c->check_number})",
                    'url'    => "/general-ledger/checks/{$c->id}",
                ];
            }
        }

        if (! empty($byType['SaleOrder'])) {
            $sales = SaleOrder::withoutGlobalScope(BranchScope::class)
                ->whereIn('id', array_unique($byType['SaleOrder']))
                ->pluck('invoice_number', 'id');
            foreach ($sales as $id => $num) {
                $links["SaleOrder:{$id}"] = ['number' => $num, 'url' => "/sales/invoices/{$id}"];
            }
        }

        if (! empty($byType['PurchaseOrder'])) {
            $purchases = PurchaseOrder::withoutGlobalScope(BranchScope::class)
                ->whereIn('id', array_unique($byType['PurchaseOrder']))
                ->pluck('invoice_number', 'id');
            foreach ($purchases as $id => $num) {
                $links["PurchaseOrder:{$id}"] = ['number' => $num, 'url' => "/purchases/{$id}"];
            }
        }

        return $links;
    }

    private function subtypeLabel(?string $subtype, ?string $journalableType): string
    {
        return match ($subtype) {
            'voucher_receipt'     => 'سند قبض',
            'voucher_payment'     => 'سند صرف',
            'bank_deposit'        => 'إيداع بنكي',
            'bank_withdrawal'     => 'سحب بنكي',
            'bank_transfer'       => 'تحويل بنكي',
            'check_received_create' => 'إنشاء شيك وارد',
            'check_issued_create' => 'إنشاء شيك صادر',
            'sale_revenue'        => 'مبيعات',
            'sale_cogs'           => 'تكلفة مبيعات',
            'purchase_inventory'  => 'مشتريات',
            'customer_payment'    => 'تحصيل عميل',
            'supplier_payment'    => 'سداد مورد',
            default               => match (true) {
                str_starts_with((string) $subtype, 'check_collect') => 'تحصيل / صرف شيك',
                str_starts_with((string) $subtype, 'check_endorse') => 'تظهير شيك',
                str_starts_with((string) $subtype, 'check_bounce')  => 'ارتداد شيك',
                $journalableType === 'Voucher'      => 'سند مالي',
                $journalableType === 'BankTransfer' => 'تحويل بنكي',
                $journalableType === 'Check'        => 'حركة شيك',
                default                             => 'قيد يدوي / عام',
            },
        };
    }
}
