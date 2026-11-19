<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSalePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date'              => ['required', 'date'],
            'amount'            => ['required', 'numeric', 'gt:0'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'treasury_id'       => ['nullable', 'exists:treasuries,id'],
            'bank_account_id'   => ['nullable', 'exists:bank_accounts,id'],
            'reference'         => ['nullable', 'string', 'max:100'],
            'notes'             => ['nullable', 'string', 'max:500'],
            'note'              => ['nullable', 'string', 'max:500'],
        ];
    }

    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);
        if (is_array($validated)) {
            if (!empty($validated['note']) && empty($validated['notes'])) {
                $validated['notes'] = $validated['note'];
            }
        }
        return $validated;
    }

    public function messages(): array
    {
        return [
            'date.required'              => 'تاريخ الدفعة مطلوب.',
            'amount.required'            => 'مبلغ الدفعة مطلوب.',
            'amount.gt'                  => 'مبلغ الدفعة يجب أن يكون أكبر من الصفر.',
            'payment_method_id.required' => 'طريقة الدفع مطلوبة.',
        ];
    }
}
