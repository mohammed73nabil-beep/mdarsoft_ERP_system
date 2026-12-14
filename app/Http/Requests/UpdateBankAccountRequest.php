<?php

namespace App\Http\Requests;

use App\Rules\ValidLeafActiveAccountRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user?->can('bank_accounts.edit')) {
            return false;
        }

        $bankAccount = $this->route('bankAccount');
        if ($bankAccount && ! $user->can('branches.view_all')) {
            return $user->branch_id && (int) $bankAccount->branch_id === (int) $user->branch_id;
        }

        return true;
    }

    public function rules(): array
    {
        $bankAccount = $this->route('bankAccount');

        return [
            'branch_id'      => ['required', 'integer', 'exists:branches,id'],
            'bank_name'      => ['required', 'string', 'max:191'],
            'account_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('bank_accounts', 'account_number')->ignore($bankAccount?->id),
            ],
            'iban'           => ['nullable', 'string', 'max:34'],
            'account_id'     => ['required', 'integer', 'exists:accounts,id', new ValidLeafActiveAccountRule()],
            'is_active'      => ['boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $user = $this->user();
            if ($user && ! $user->can('branches.view_all')) {
                if (! $user->branch_id || (int) $this->input('branch_id') !== (int) $user->branch_id) {
                    $validator->errors()->add('branch_id', 'غير مصرح لك بنقل أو تعديل حساب بنكي لفرع آخر.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'branch_id.required'      => 'يجب تحديد الفرع.',
            'branch_id.exists'        => 'الفرع المحدد غير موجود.',
            'bank_name.required'      => 'اسم البنك مطلوب.',
            'bank_name.max'           => 'اسم البنك يجب ألا يتجاوز 191 حرفاً.',
            'account_number.required' => 'رقم الحساب البنكي مطلوب.',
            'account_number.unique'   => 'رقم الحساب البنكي مسجل مسبقاً.',
            'iban.max'                => 'رقم الآيبان (IBAN) يجب ألا يتجاوز 34 حرفاً.',
            'account_id.required'     => 'يجب ربط الحساب البنكي بحساب محاسبي.',
            'account_id.exists'       => 'الحساب المحاسبي المحدد غير موجود.',
        ];
    }
}
