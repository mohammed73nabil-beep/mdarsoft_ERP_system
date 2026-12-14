<?php

namespace App\Http\Requests;

use App\Rules\ValidLeafActiveAccountRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user?->can('vouchers.edit')) {
            return false;
        }

        $voucher = $this->route('voucher');
        if ($voucher && ! $user->can('branches.view_all')) {
            return $user->branch_id && (int) $voucher->branch_id === (int) $user->branch_id;
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'date'              => ['required', 'date'],
            'fiscal_year_id'    => ['required', 'integer', 'exists:fiscal_years,id'],
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'treasury_id'       => ['nullable', 'integer', 'exists:treasuries,id'],
            'bank_account_id'   => ['nullable', 'integer', 'exists:bank_accounts,id'],
            'contra_account_id' => ['required', 'integer', 'exists:accounts,id', new ValidLeafActiveAccountRule()],
            'contact_id'        => ['nullable', 'integer', 'exists:contacts,id'],
            'cost_center_id'    => ['nullable', 'integer', 'exists:cost_centers,id'],
            'amount'            => ['required', 'numeric', 'gt:0'],
            'description'       => ['nullable', 'string', 'max:1000'],
            'reference'         => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required'              => 'تاريخ السند مطلوب.',
            'fiscal_year_id.required'    => 'السنة المالية مطلوبة.',
            'payment_method_id.required' => 'طريقة الدفع مطلوبة.',
            'contra_account_id.required' => 'الحساب المقابل مطلوب.',
            'amount.required'            => 'مبلغ السند مطلوب.',
            'amount.gt'                  => 'مبلغ السند يجب أن يكون أكبر من الصفر.',
        ];
    }
}
