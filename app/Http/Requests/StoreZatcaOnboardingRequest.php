<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreZatcaOnboardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('zakat.onboarding');
    }

    public function rules(): array
    {
        return [
            'portal_mode'         => ['required', 'in:developer,simulation,core'],
            'otp'                 => ['required', 'string', 'max:20'],
            'email'               => ['required', 'email', 'max:191'],
            'common_name'         => ['required', 'string', 'max:191'],
            'country_code'        => ['required', 'string', 'size:2'],
            'organizational_unit' => ['required', 'string', 'max:191'],
            'organization_name'   => ['required', 'string', 'max:191'],
            'egs_serial'          => ['required', 'string', 'max:191'],
            'vat_number'          => ['required', 'string', 'regex:/^3\d{13}3$/'],
            'vat_name'            => ['required', 'string', 'max:191'],
            'invoice_type'        => ['required', 'string', 'max:50'],
            'registered_address'  => ['required', 'string', 'max:255'],
            'business_category'   => ['required', 'string', 'max:191'],
            'crn'                 => ['required', 'string', 'regex:/^\d{10}$/'],
            'street_name'         => ['required', 'string', 'max:191'],
            'building_number'     => ['required', 'string', 'regex:/^\d{4}$/'],
            'plot_identification' => ['required', 'string', 'regex:/^\d{4}$/'],
            'subdivision'         => ['required', 'string', 'max:191'],
            'city_name'           => ['required', 'string', 'max:191'],
            'postal_zone'         => ['required', 'string', 'regex:/^\d{5}$/'],
            'country_name'        => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'vat_number.regex'          => 'رقم ضريبة القيمة المضافة يجب أن يتكون من 15 رقماً يبدأ وينتهي بالرقم 3.',
            'crn.regex'                 => 'رقم السجل التجاري يجب أن يتكون من 10 أرقام.',
            'building_number.regex'     => 'رقم المبنى يجب أن يتكون من 4 أرقام.',
            'plot_identification.regex' => 'رقم قطعة الأرض يجب أن يتكون من 4 أرقام.',
            'postal_zone.regex'         => 'الرمز البريدي يجب أن يتكون من 5 أرقام.',
        ];
    }
}
