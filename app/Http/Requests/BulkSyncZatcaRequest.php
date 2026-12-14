<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkSyncZatcaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('zakat.sync');
    }

    public function rules(): array
    {
        return [
            'invoice_ids'   => ['required', 'array', 'min:1'],
            'invoice_ids.*' => ['required', 'integer', 'exists:sale_orders,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'invoice_ids.required' => 'يرجى تحديد فاتورة واحدة على الأقل للمزامنة.',
            'invoice_ids.min'      => 'يرجى تحديد فاتورة واحدة على الأقل للمزامنة.',
        ];
    }
}
