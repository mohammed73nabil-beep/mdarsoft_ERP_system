<?php

namespace App\Http\Requests;

use App\Rules\ValidLeafActiveAccountRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTreasuryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('treasuries.create');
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
        $branchId = $this->input('branch_id');

        return [
            'branch_id'  => ['required', 'integer', 'exists:branches,id'],
            'name'       => [
                'required',
                'string',
                'max:100',
                Rule::unique('treasuries', 'name')->where(fn ($q) => $q->where('branch_id', $branchId)),
            ],
            'account_id' => ['required', 'integer', 'exists:accounts,id', new ValidLeafActiveAccountRule()],
            'is_default' => ['boolean'],
            'is_active'  => ['boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $user = $this->user();
            if ($user && ! $user->can('branches.view_all')) {
                if (! $user->branch_id || (int) $this->input('branch_id') !== (int) $user->branch_id) {
                    $validator->errors()->add('branch_id', 'غير مصرح لك بإضافة خزينة لفرع آخر.');
                }
            }

            if ($this->boolean('is_default') && $this->has('is_active') && ! $this->boolean('is_active')) {
                $validator->errors()->add('is_active', 'لا يمكن تعيين خزينة معطلة كخزينة افتراضية للفرع.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'branch_id.required'  => 'يجب تحديد الفرع.',
            'branch_id.exists'    => 'الفرع المحدد غير موجود.',
            'name.required'       => 'اسم الخزينة مطلوب.',
            'name.max'            => 'اسم الخزينة يجب ألا يتجاوز 100 حرف.',
            'name.unique'         => 'يوجد خزينة بنفس الاسم في هذا الفرع.',
            'account_id.required' => 'يجب ربط الخزينة بحساب محاسبي.',
            'account_id.exists'   => 'الحساب المحاسبي المحدد غير موجود.',
        ];
    }
}
