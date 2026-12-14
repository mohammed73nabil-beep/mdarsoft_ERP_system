<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReceivePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('purchases.create.view') ?? true;
    }

    public function rules(): array
    {
        return [
            'receive_data'                          => ['nullable', 'array'],
            'receive_data.*.serial_ids'             => ['nullable', 'array'],
            'receive_data.*.serial_ids.*'           => ['integer', 'exists:product_serials,id'],
            'receive_data.*.serials'                => ['nullable', 'array'],
            'receive_data.*.serials.*.serial_number' => ['required', 'string', 'max:100'],
            'receive_data.*.serials.*.imei1'        => ['nullable', 'string', 'max:50'],
            'receive_data.*.serials.*.imei2'        => ['nullable', 'string', 'max:50'],
        ];
    }
}
