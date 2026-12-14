<?php

namespace App\Http\Requests;

use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\Scopes\BranchScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateContactRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->filled('customer_group_id') && ! $this->filled('contact_group_id')) {
            $merged['contact_group_id'] = $this->input('customer_group_id');
        }

        if ($this->has('credit_limit') && ($this->input('credit_limit') === null || $this->input('credit_limit') === '')) {
            $merged['credit_limit'] = 0;
        }

        if (! empty($merged)) {
            $this->merge($merged);
        }
    }

    public function authorize(): bool
    {
        /** @var Contact|null $contact */
        $contact = $this->route('contact');
        $user = $this->user();

        if (! $user) {
            return false;
        }

        if ($user->hasRole('مدير النظام') || $user->hasRole('admin')) {
            return true;
        }

        if (! $contact || ! $user->can('contacts.edit')) {
            return false;
        }

        $hasScopedTypePerms = $user->can('contacts.suppliers.view') || $user->can('contacts.customers.view');
        if (! $hasScopedTypePerms) {
            return true;
        }

        if ($contact->type === 'supplier') {
            return $user->can('contacts.suppliers.view');
        }

        if ($contact->type === 'customer') {
            return $user->can('contacts.customers.view');
        }

        if ($contact->type === 'both') {
            return $user->can('contacts.suppliers.view') && $user->can('contacts.customers.view');
        }

        return false;
    }

    public function rules(): array
    {
        $contactId = $this->route('contact')?->id ?? $this->input('id');

        return [
            'type'                   => ['required', 'in:customer,supplier,both'],
            'name'                   => ['required', 'string', 'max:191'],
            'code'                   => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('contacts', 'code')->ignore($contactId),
            ],
            'phone'                  => ['nullable', 'string', 'max:30'],
            'phone_alt'              => ['nullable', 'string', 'max:30'],
            'email'                  => ['nullable', 'email', 'max:191'],
            'address'                => ['nullable', 'string'],
            'tax_number'             => ['nullable', 'string', 'max:50'],
            'contact_group_id'       => ['nullable', 'exists:contact_groups,id'],
            'representative_id'      => ['nullable', 'exists:representatives,id'],
            'selling_price_group_id' => ['nullable', 'exists:selling_price_groups,id'],
            'credit_limit'           => ['nullable', 'numeric', 'min:0'],
            'is_active'              => ['nullable', 'boolean'],
            'notes'                  => ['nullable', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var Contact|null $contact */
            $contact = $this->route('contact');
            if (! $contact) {
                return;
            }

            // منع التلاعب بالرصيد الافتتاحي بعد الإنشاء
            if ($this->has('opening_balance') && $this->input('opening_balance') !== null && $this->input('opening_balance') !== '') {
                if (abs((float) $this->input('opening_balance') - (float) $contact->opening_balance) > 0.0001) {
                    $validator->errors()->add(
                        'opening_balance',
                        'لا يمكن تعديل الرصيد الافتتاحي بعد إنشاء جهة التعامل حفاظاً على سلامة كشف الحساب.'
                    );
                }
            }

            if ($this->filled('opening_balance_type') && (float) $contact->opening_balance > 0) {
                if ($this->input('opening_balance_type') !== $contact->opening_balance_type) {
                    $validator->errors()->add(
                        'opening_balance_type',
                        'لا يمكن تغيير طبيعة الرصيد الافتتاحي بعد إنشاء جهة التعامل.'
                    );
                }
            }

            // منع تغيير النوع بما يخل بالمعاملات القائمة
            $newType = $this->input('type');
            if ($newType && $newType !== $contact->type) {
                $hasActivity = $contact->ledgerEntries()->exists()
                    || $contact->purchaseOrders()->withoutGlobalScope(BranchScope::class)->exists()
                    || $contact->saleOrders()->withoutGlobalScope(BranchScope::class)->exists()
                    || $contact->purchaseReturns()->withoutGlobalScope(BranchScope::class)->exists()
                    || $contact->saleReturns()->withoutGlobalScope(BranchScope::class)->exists()
                    || $contact->quotations()->withoutGlobalScope(BranchScope::class)->exists()
                    || $contact->saleDrafts()->withoutGlobalScope(BranchScope::class)->exists()
                    || $contact->purchaseRequests()->withoutGlobalScope(BranchScope::class)->exists()
                    || $contact->stockAdjustments()->withoutGlobalScope(BranchScope::class)->exists()
                    || $contact->journalLines()->exists();

                // يُسمح فقط بالتوسيع إلى 'both' إذا كان النشاط قائماً، ويُمنع التحويل العكسي أو التبديل بين عميل ومورد
                if ($hasActivity && $newType !== 'both') {
                    $validator->errors()->add(
                        'type',
                        'لا يمكن تغيير تصنيف جهة التعامل بعد تسجيل معاملات أو حركات مالية عليها.'
                    );
                }
            }

            // توافق المجموعة مع النوع
            $groupId = $this->input('contact_group_id');
            if ($groupId && $newType && in_array($newType, ['customer', 'supplier'], true)) {
                $group = ContactGroup::find($groupId);
                if ($group && $group->type !== 'both' && $group->type !== $newType) {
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
