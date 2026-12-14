<?php

namespace App\Http\Requests;

use App\Models\BankTransfer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBankTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        return match ($this->input('type')) {
            BankTransfer::TYPE_TRANSFER => $user->can('bank_transfers.create'),
            BankTransfer::TYPE_DEPOSIT => $user->can('bank_transfers.create') || $user->can('general_accounts.bank_deposit_create.view'),
            BankTransfer::TYPE_WITHDRAWAL => $user->can('bank_transfers.create') || $user->can('general_accounts.bank_withdrawal_create.view'),
            default => $user->can('bank_transfers.create')
                || $user->can('general_accounts.bank_deposit_create.view')
                || $user->can('general_accounts.bank_withdrawal_create.view'),
        };
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();
        if ($user && ! $user->can('branches.view_all') && $user->branch_id) {
            $this->merge(['branch_id' => $user->branch_id]);
        }

        if (! $this->filled('fees')) {
            $this->merge(['fees' => 0]);
        }
    }

    public function rules(): array
    {
        return [
            'type'                 => ['required', Rule::in(BankTransfer::TYPES)],
            'date'                 => ['required', 'date'],
            'fiscal_year_id'       => ['required', 'integer', 'exists:fiscal_years,id'],
            'branch_id'            => ['required', 'integer', 'exists:branches,id'],
            'from_treasury_id'     => ['nullable', 'integer', 'exists:treasuries,id'],
            'from_bank_account_id' => ['nullable', 'integer', 'exists:bank_accounts,id'],
            'to_treasury_id'       => ['nullable', 'integer', 'exists:treasuries,id'],
            'to_bank_account_id'   => ['nullable', 'integer', 'exists:bank_accounts,id'],
            'amount'               => ['required', 'numeric', 'gt:0'],
            'fees'                 => ['nullable', 'numeric', 'in:0'],
            'cost_center_id'       => ['nullable', 'integer', 'exists:cost_centers,id'],
            'reference'            => ['nullable', 'string', 'max:100'],
            'notes'                => ['nullable', 'string', 'max:2000'],
            'save_as_draft'        => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required'   => 'يرجى تحديد نوع العملية.',
            'type.in'         => 'نوع العملية غير صالح.',
            'date.required'   => 'تاريخ العملية مطلوب.',
            'amount.required' => 'مبلغ العملية مطلوب.',
            'amount.gt'       => 'يجب أن يكون مبلغ العملية أكبر من الصفر.',
            'fees.in'         => 'رسوم التحويلات غير مفعلة حالياً ويجب أن تساوي صفراً.',
        ];
    }
}
