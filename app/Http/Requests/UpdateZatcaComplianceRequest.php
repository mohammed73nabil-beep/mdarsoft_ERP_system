<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateZatcaComplianceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('zakat.settings');
    }

    public function rules(): array
    {
        return [
            'disable_discount'      => ['required', 'boolean'],
            'disable_order_tax'     => ['required', 'boolean'],
            'default_zero_discount' => ['required', 'boolean'],
        ];
    }
}
