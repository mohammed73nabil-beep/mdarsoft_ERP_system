<?php

namespace App\Http\Requests;

use App\Rules\ValidLeafActiveAccountRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $type = $this->input('type');
        if ($type === 'receipt') {
            return $user->can('general_accounts.receipt_voucher_create.view');
        }
        if ($type === 'payment') {
            return $user->can('general_accounts.payment_voucher_create.view');
        }

        return $user->can('general_accounts.receipt_voucher_create.view')
            || $user->can('general_accounts.payment_voucher_create.view');
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();
        if ($user && ! $user->can('branches.view_all') && $user->branch_id && ! $this->filled('branch_id')) {
            $this->merge(['branch_id' => $user->branch_id]);
        }
    }

    public function rules(): array
    {
        return [
            'type'              => ['required', Rule::in(['receipt', 'payment'])],
            'date'              => ['required', 'date'],
            'branch_id'         => ['required', 'integer', 'exists:branches,id'],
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
            'save_as_draft'     => ['boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $user = $this->user();
            if ($user && ! $user->can('branches.view_all')) {
                if (! $user->branch_id || (int) $this->input('branch_id') !== (int) $user->branch_id) {
                    $validator->errors()->add('branch_id', 'غير مصرح لك بإنشاء سند لفرع آخر.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'type.required'              => 'نوع السند مطلوب.',
            'date.required'              => 'تاريخ السند مطلوب.',
            'branch_id.required'         => 'الفرع مطلوب.',
            'fiscal_year_id.required'    => 'السنة المالية مطلوبة.',
            'payment_method_id.required' => 'طريقة الدفع مطلوبة.',
            'contra_account_id.required' => 'الحساب المقابل مطلوب.',
            'amount.required'            => 'مبلغ السند مطلوب.',
            'amount.gt'                  => 'مبلغ السند يجب أن يكون أكبر من الصفر.',
        ];
    }
}
