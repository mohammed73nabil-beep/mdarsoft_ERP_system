<?php

namespace App\Http\Requests;

use App\Models\Account;
use App\Models\CostCenter;
use App\Models\JournalEntry;
use App\Services\JournalService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJournalEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return (bool) ($user && ($user->can('journal.edit') || $user->can('journal.create') || $user->can('accounting.view')));
    }

    public function rules(): array
    {
        return [
            'date'                    => ['required', 'date'],
            'branch_id'               => ['nullable', 'integer', 'exists:branches,id'],
            'description'             => ['nullable', 'string', 'max:2000'],
            'entry_subtype'           => ['nullable', Rule::in(['manual', 'opening_balance'])],
            'save_as_draft'           => ['nullable', 'boolean'],
            'lines'                   => ['required', 'array', 'min:2'],
            'lines.*.account_id'      => ['required', 'integer', 'exists:accounts,id'],
            'lines.*.cost_center_id'  => ['nullable', 'integer', 'exists:cost_centers,id'],
            'lines.*.description'     => ['nullable', 'string', 'max:500'],
            'lines.*.debit'           => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit'          => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            /** @var JournalEntry|null $entry */
            $entry = $this->route('journalEntry');
            if ($entry && $entry->status !== 'draft') {
                $validator->errors()->add('status', 'لا يمكن تعديل قيد مرحَّل أو معكوس — التصحيح يتم بالعكس المحاسبي.');
                return;
            }

            $lines = $this->input('lines', []);
            if (!is_array($lines) || count($lines) < 2) {
                $validator->errors()->add('lines', 'يجب أن يحتوي القيد على سطرين على الأقل.');
                return;
            }

            $user = $this->user();
            if ($user && !$user->can('branches.view_all') && $this->filled('branch_id')) {
                if ((int) $this->input('branch_id') !== (int) $user->branch_id) {
                    $validator->errors()->add('branch_id', 'غير مصرح لك بنقل القيد لفرع آخر.');
                }
            }

            $journalService = app(JournalService::class);
            $accountIds = array_unique(array_filter(array_map(fn ($l) => (int) ($l['account_id'] ?? 0), $lines)));
            $accounts = Account::whereIn('id', $accountIds)->withCount('children')->get()->keyBy('id');

            $costCenterIds = array_unique(array_filter(array_map(fn ($l) => (int) ($l['cost_center_id'] ?? 0), $lines)));
            $costCenters = !empty($costCenterIds)
                ? CostCenter::whereIn('id', $costCenterIds)->get()->keyBy('id')
                : collect();

            $totalDebitUnits = 0;
            $totalCreditUnits = 0;

            foreach ($lines as $idx => $line) {
                $rowNum = $idx + 1;
                $accountId = (int) ($line['account_id'] ?? 0);
                $account = $accounts->get($accountId);

                if ($account) {
                    if ($account->is_header || $account->is_parent || $account->children_count > 0) {
                        $validator->errors()->add("lines.{$idx}.account_id", "السطر {$rowNum}: لا يمكن الترحيل على حساب رئيسي تجميعي.");
                    }
                    if (!$account->is_active) {
                        $validator->errors()->add("lines.{$idx}.account_id", "السطر {$rowNum}: الحساب المحدد غير نشط.");
                    }
                }

                $ccId = (int) ($line['cost_center_id'] ?? 0);
                if ($ccId > 0) {
                    $cc = $costCenters->get($ccId);
                    if ($cc && !$cc->is_active) {
                        $validator->errors()->add("lines.{$idx}.cost_center_id", "السطر {$rowNum}: مركز التكلفة المحدد غير نشط.");
                    }
                }

                $debitUnits = $journalService->decimalToScaledUnits((string) ($line['debit'] ?? '0'));
                $creditUnits = $journalService->decimalToScaledUnits((string) ($line['credit'] ?? '0'));

                if ($debitUnits < 0 || $creditUnits < 0) {
                    $validator->errors()->add("lines.{$idx}.debit", "السطر {$rowNum}: لا يسمح بالمبالغ السالبة.");
                } elseif ($debitUnits > 0 && $creditUnits > 0) {
                    $validator->errors()->add("lines.{$idx}.debit", "السطر {$rowNum}: لا يمكن إدخال مدين ودائن في السطر نفسه.");
                } elseif ($debitUnits === 0 && $creditUnits === 0) {
                    $validator->errors()->add("lines.{$idx}.debit", "السطر {$rowNum}: يجب إدخال مبلغ مدين أو دائن أكبر من الصفر.");
                }

                $totalDebitUnits += $debitUnits;
                $totalCreditUnits += $creditUnits;
            }

            if ($totalDebitUnits !== $totalCreditUnits) {
                $totalDebit = $journalService->scaledUnitsToDecimal($totalDebitUnits);
                $totalCredit = $journalService->scaledUnitsToDecimal($totalCreditUnits);
                $validator->errors()->add('lines', "القيد غير متوازن: مجموع المدين ({$totalDebit}) لا يساوي مجموع الدائن ({$totalCredit}).");
            }
        });
    }
}
