<?php

namespace App\Http\Requests;

use App\Models\ContactGroup;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreContactRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->filled('customer_group_id') && ! $this->filled('contact_group_id')) {
            $merged['contact_group_id'] = $this->input('customer_group_id');
        }

        if ($this->input('credit_limit') === null || $this->input('credit_limit') === '') {
            $merged['credit_limit'] = 0;
        }

        if ($this->input('opening_balance') === null || $this->input('opening_balance') === '') {
            $merged['opening_balance'] = 0;
        }

        if (! $this->has('is_active') || $this->input('is_active') === null) {
            $merged['is_active'] = true;
        }

        if (! empty($merged)) {
            $this->merge($merged);
        }
    }

    public function authorize(): bool
    {
        $type = $this->input('type');
        $user = $this->user();

        if (! $user) {
            return false;
        }

        if ($user->hasRole('مدير النظام') || $user->hasRole('admin')) {
            return true;
        }

        if ($type === 'supplier') {
            return $user->can('contacts.suppliers.view') || $user->can('contacts.create');
        }

        if ($type === 'customer') {
            return $user->can('contacts.customers.view') || $user->can('contacts.create');
        }

        if ($type === 'both') {
            return ($user->can('contacts.suppliers.view') && $user->can('contacts.customers.view'))
                || $user->can('contacts.create');
        }

        return $user->can('contacts.create');
    }

    public function rules(): array
    {
        return [
            'type'                   => ['required', 'in:customer,supplier,both'],
            'name'                   => ['required', 'string', 'max:191'],
            'code'                   => ['nullable', 'string', 'max:50', 'unique:contacts,code'],
            'phone'                  => ['nullable', 'string', 'max:30'],
            'phone_alt'              => ['nullable', 'string', 'max:30'],
            'email'                  => ['nullable', 'email', 'max:191'],
            'address'                => ['nullable', 'string'],
            'tax_number'             => ['nullable', 'string', 'max:50'],
            'contact_group_id'       => ['nullable', 'exists:contact_groups,id'],
            'representative_id'      => ['nullable', 'exists:representatives,id'],
            'selling_price_group_id' => ['nullable', 'exists:selling_price_groups,id'],
            'credit_limit'           => ['nullable', 'numeric', 'min:0'],
            'opening_balance'        => ['nullable', 'numeric', 'min:0'],
            'opening_balance_type'   => ['nullable', 'in:debit,credit'],
            'is_active'              => ['nullable', 'boolean'],
            'notes'                  => ['nullable', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $groupId = $this->input('contact_group_id');
            $type = $this->input('type');

            if ($groupId && $type && in_array($type, ['customer', 'supplier'], true)) {
                $group = ContactGroup::find($groupId);
                if ($group && $group->type !== 'both' && $group->type !== $type) {
                    $validator->errors()->add(
                        'contact_group_id',
                        'المجموعة المختارة غير متوافقة مع نوع جهة التعامل.'
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم جهة التعامل مطلوب.',
            'type.required' => 'نوع جهة التعامل مطلوب.',
            'code.unique'   => 'كود جهة التعامل مستخدم بالفعل.',
            'email.email'   => 'صيغة البريد الإلكتروني غير صحيحة.',
        ];
    }
}
