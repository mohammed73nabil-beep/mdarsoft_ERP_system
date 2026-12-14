<?php

namespace App\Http\Requests;

use App\Models\NotificationPreference;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNotificationPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->hasRole(['مدير النظام', 'admin']) || $user->can('notifications.view'));
    }

    public function rules(): array
    {
        return [
            'sound_enabled' => ['required', 'boolean'],
            'sound_volume' => ['required', 'integer', 'min:0', 'max:100'],
            'sound_tone' => ['required', 'string', Rule::in(NotificationPreference::TONES)],
            'is_muted' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'sound_volume.min' => 'مستوى الصوت يجب أن يكون بين 0 و 100.',
            'sound_volume.max' => 'مستوى الصوت يجب أن يكون بين 0 و 100.',
            'sound_tone.in' => 'النغمة المختارة غير مدعومة.',
        ];
    }
}
