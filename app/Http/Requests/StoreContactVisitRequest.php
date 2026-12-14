<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContactVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        return $user->hasRole('admin')
            || $user->hasRole('مدير النظام')
            || $user->can('contacts.upcoming_visits_report.view')
            || $user->can('contacts.create')
            || $user->can('contacts.customers.view');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'visited'            => filter_var($this->input('visited', false), FILTER_VALIDATE_BOOLEAN),
            'visit_date'         => $this->input('visit_date') ?: null,
            'next_visit_date'    => $this->input('next_visit_date') ?: null,
            'branch_id'          => $this->input('branch_id') ?: null,
            'representative_id'  => $this->input('representative_id') ?: null,
            'follow_up_interval' => $this->input('follow_up_interval') !== '' && $this->input('follow_up_interval') !== null
                ? (int) $this->input('follow_up_interval')
                : null,
            'follow_up_unit'     => $this->input('follow_up_unit') ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'visited'            => ['required', 'boolean'],
            'visit_date'         => ['nullable', 'required_if:visited,true', 'date'],
            'visit_notes'        => ['nullable', 'string', 'max:2000'],
            'next_visit_date'    => ['required', 'date'],
            'next_visit_notes'   => ['nullable', 'string', 'max:1000'],
            'follow_up_interval' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'follow_up_unit'     => ['nullable', Rule::in(['day', 'week', 'month'])],
            'branch_id'          => ['nullable', Rule::exists('branches', 'id')],
            'representative_id'  => ['nullable', Rule::exists('representatives', 'id')],
        ];
    }

    public function messages(): array
    {
        return [
            'visit_date.required_if'   => 'يرجى تحديد تاريخ الزيارة الفعلي عند تأكيد تنفيذ الزيارة.',
            'visit_date.date'          => 'صيغة تاريخ الزيارة غير صالحة.',
            'next_visit_date.required' => 'يرجى تحديد تاريخ المتابعة / الزيارة القادمة.',
            'next_visit_date.date'     => 'صيغة تاريخ الزيارة القادمة غير صالحة.',
            'follow_up_unit.in'        => 'وحدة مدة المتابعة يجب أن تكون يوم أو أسبوع أو شهر.',
            'branch_id.exists'         => 'الفرع المحدد غير موجود.',
            'representative_id.exists' => 'المندوب المحدد غير موجود.',
        ];
    }
}
