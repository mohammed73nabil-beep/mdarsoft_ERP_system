<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('expenses.create.view');
    }

    public function rules(): array
    {
        return [
            'branch_id'         => ['required', 'integer', 'exists:branches,id'],
            'category_id'       => ['required', 'integer', 'exists:expense_categories,id'],
            'fiscal_year_id'    => ['required', 'integer', 'exists:fiscal_years,id'],
            'date'              => ['required', 'date'],
            'total_amount'      => ['required', 'numeric', 'gt:0'],
            'tax_id'            => ['nullable', 'integer', 'exists:taxes,id'],
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'treasury_id'       => ['nullable', 'integer', 'exists:treasuries,id'],
            'bank_account_id'   => ['nullable', 'integer', 'exists:bank_accounts,id'],
            'reference'         => ['nullable', 'string', 'max:100'],
            'notes'             => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required'         => 'يرجى اختيار الفرع.',
            'category_id.required'       => 'يرجى اختيار فئة المصروف.',
            'fiscal_year_id.required'    => 'يرجى تحديد السنة المالية.',
            'date.required'              => 'تاريخ المصروف مطلوب.',
            'total_amount.required'      => 'إجمالي المصروف مطلوب.',
            'total_amount.gt'            => 'إجمالي المصروف يجب أن يكون أكبر من الصفر.',
            'payment_method_id.required' => 'يرجى اختيار طريقة الدفع.',
        ];
    }
}
