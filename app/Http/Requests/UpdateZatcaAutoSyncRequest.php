<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateZatcaAutoSyncRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('zakat.settings');
    }

    public function rules(): array
    {
        return [
            'auto_sync_schedule' => ['required', 'in:none,instant,hourly,daily'],
        ];
    }

    public function messages(): array
    {
        return [
            'auto_sync_schedule.in' => 'خيار المزامنة التلقائية غير صالح.',
        ];
    }
}
