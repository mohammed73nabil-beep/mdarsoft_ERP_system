<?php

namespace App\Http\Requests;

use App\Rules\ValidLeafActiveAccountRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExpenseCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('expenses.categories.edit');
    }

    public function rules(): array
    {
        $categoryId = $this->route('expenseCategory')?->id ?? $this->route('category')?->id;

        return [
            'name'       => ['required', 'string', 'max:191', Rule::unique('expense_categories', 'name')->ignore($categoryId)],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id', new ValidLeafActiveAccountRule()],
            'is_active'  => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم الفئة مطلوب.',
            'name.unique'   => 'اسم فئة المصاريف مسجل مسبقاً.',
            'name.max'      => 'اسم الفئة يجب ألا يتجاوز 191 حرفاً.',
        ];
    }
}
