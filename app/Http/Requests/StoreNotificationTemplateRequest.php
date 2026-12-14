<?php

namespace App\Http\Requests;

use App\Models\NotificationTemplate;
use App\Support\NotificationEventRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreNotificationTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->hasRole(['مدير النظام', 'admin']) || $user->can('notification_templates.create'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'event' => ['required', 'string', Rule::in(NotificationEventRegistry::eventKeys())],
            'channel' => ['required', 'string', Rule::in(NotificationTemplate::CHANNELS)],
            'subject' => ['nullable', 'required_if:channel,email', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم النموذج مطلوب.',
            'event.required' => 'الحدث المرتبط مطلوب.',
            'event.in' => 'الحدث المحدد غير مدعوم.',
            'channel.required' => 'قناة الإرسال مطلوبة.',
            'channel.in' => 'قناة الإرسال يجب أن تكون SMS أو Email أو WhatsApp.',
            'subject.required_if' => 'عنوان الرسالة مطلوب عند اختيار قناة البريد الإلكتروني.',
            'body.required' => 'محتوى الرسالة مطلوب.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $event = (string) $this->input('event', '');
            if ($event === '' || ! NotificationEventRegistry::getEvent($event)) {
                return;
            }

            $unsupported = NotificationEventRegistry::findUnsupportedVariables(
                $event,
                (string) $this->input('subject', ''),
                (string) $this->input('body', '')
            );

            if ($unsupported !== []) {
                $list = implode(', ', array_map(fn ($v) => '{{' . $v . '}}', $unsupported));
                $validator->errors()->add(
                    'body',
                    "تحتوي الرسالة على متغيرات غير مدعومة لهذا الحدث: {$list}"
                );
            }
        });
    }
}
