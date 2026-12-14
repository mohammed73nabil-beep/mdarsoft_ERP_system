<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

class DocumentSequenceService
{
    /**
     * Generate the next document sequence number safely using lockForUpdate
     */
    public function getNextNumber(int $branchId, int $fiscalYearId, string $docType, ?string $defaultPrefix = null): string
    {
        return DB::transaction(function () use ($branchId, $fiscalYearId, $docType, $defaultPrefix) {
            $sequence = DocumentSequence::where('branch_id', $branchId)
                ->where('fiscal_year_id', $fiscalYearId)
                ->where('doc_type', $docType)
                ->lockForUpdate()
                ->first();

            if (!$sequence) {
                $prefix = $defaultPrefix ?? $this->getDefaultPrefix($docType);

                $sequence = DocumentSequence::create([
                    'branch_id' => $branchId,
                    'fiscal_year_id' => $fiscalYearId,
                    'doc_type' => $docType,
                    'prefix' => $prefix,
                    'last_number' => 0,
                    'padding' => 5,
                ]);

                // Re-fetch with lock to guarantee mutual exclusion
                $sequence = DocumentSequence::where('id', $sequence->id)
                    ->lockForUpdate()
                    ->first();
            }

            do {
                $sequence->last_number += 1;
                $number = sprintf(
                    '%s-%s',
                    $sequence->prefix,
                    str_pad((string) $sequence->last_number, $sequence->padding, '0', STR_PAD_LEFT)
                );
            } while ($this->numberExistsInTargetTable($docType, $number));

            $sequence->save();

            return $number;
        });
    }

    /**
     * Check whether a generated sequence number already exists in its target document table
     * (prevents cross-branch unique index collisions when multiple branches share a global unique column).
     */
    private function numberExistsInTargetTable(string $docType, string $number): bool
    {
        $target = match ($docType) {
            'sale_invoice'     => ['sale_orders', 'order_number'],
            'sale_return'      => ['sale_returns', 'return_number'],
            'sale_draft'       => ['sale_drafts', 'draft_number'],
            'quotation'        => ['quotations', 'quotation_number'],
            'purchase'         => ['purchase_orders', 'order_number'],
            'purchase_request' => ['purchase_requests', 'request_number'],
            'purchase_return'  => ['purchase_returns', 'return_number'],
            'journal_entry'    => ['journal_entries', 'entry_number'],
            'voucher_payment',
            'voucher_receipt'  => ['vouchers', 'voucher_number'],
            'check'            => ['checks', 'document_number'],
            'bank_transfer'    => ['bank_transfers', 'transfer_number'],
            'expense'          => ['expenses', 'expense_number'],
            'stock_adjustment' => ['stock_adjustments', 'adjustment_number'],
            'transfer'         => ['inventory_transfers', 'transfer_number'],
            'pos_session'      => ['pos_sessions', 'session_number'],
            'damaged'          => ['damaged_stock', 'reference_number'],
            default            => null,
        };

        if (! $target) {
            return false;
        }

        [$table, $column] = $target;

        return DB::table($table)->where($column, $number)->exists();
    }

    /**
     * Get default prefix for a document type
     */
    public function getDefaultPrefix(string $docType): string
    {
        return match ($docType) {
            'sale_invoice' => 'INV',
            'sale_return' => 'SRT',
            'sale_draft' => 'DFT',
            'quotation' => 'QUO',
            'purchase' => 'PUR',
            'purchase_request' => 'PR',
            'purchase_return' => 'PRT',
            'journal_entry' => 'JE',
            'opening_balance' => 'OB',
            'voucher_payment' => 'PAY',
            'voucher_receipt' => 'REC',
            'check' => 'CHK',
            'bank_transfer' => 'TRF',
            'expense' => 'EXP',
            'stock_adjustment' => 'ADJ',
            'transfer' => 'ITR',
            'pos_session' => 'POS',
            default => strtoupper(substr($docType, 0, 3)),
        };
    }
}
