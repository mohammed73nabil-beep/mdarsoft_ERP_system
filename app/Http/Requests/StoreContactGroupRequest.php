<?php

namespace App\Http\Requests;

use App\Models\ContactGroup;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreContactGroupRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->input('discount_percent') === null || $this->input('discount_percent') === '') {
            $this->merge(['discount_percent' => 0]);
        }
    }

    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        return $user->hasRole('مدير النظام') || $user->hasRole('admin') || $user->can('contacts.customer_groups.view');
    }

    public function rules(): array
    {
        $groupId = $this->route('group')?->id;

        return [
            'name'                   => [
                'required',
                'string',
                'max:191',
                Rule::unique('contact_groups', 'name')->ignore($groupId),
            ],
            'type'                   => ['required', 'in:customer,supplier,both'],
            'discount_percent'       => ['nullable', 'numeric', 'min:0', 'max:100'],
            'selling_price_group_id' => ['nullable', 'exists:selling_price_groups,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var ContactGroup|null $group */
            $group = $this->route('group');
            $newType = $this->input('type');

            if ($group && $newType && $newType !== $group->type && $newType !== 'both') {
                $hasIncompatible = $group->contacts()
                    ->where('type', '!=', $newType)
                    ->exists();

                if ($hasIncompatible) {
                    $validator->errors()->add(
                        'type',
                        'لا يمكن تغيير نوع المجموعة لوجود جهات تعامل مرتبطة بها من تصنيف مختلف.'
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required'        => 'اسم المجموعة مطلوب.',
            'name.unique'          => 'اسم المجموعة مستخدم بالفعل.',
            'type.required'        => 'نوع المجموعة مطلوب.',
            'discount_percent.max' => 'نسبة الخصم لا يمكن أن تتجاوز 100%.',
        ];
    }
}
