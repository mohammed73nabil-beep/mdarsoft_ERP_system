<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNotificationTemplateRequest;
use App\Http\Requests\UpdateNotificationTemplateRequest;
use App\Models\NotificationTemplate;
use App\Support\NotificationEventRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class NotificationTemplateController extends Controller
{
    private function authorizePermission(Request $request, string $permission): void
    {
        $user = $request->user();
        if (! $user || (! $user->hasRole(['مدير النظام', 'admin']) && ! $user->can($permission))) {
            abort(403, 'ليس لديك صلاحية تنفيذ هذا الإجراء.');
        }
    }

    public function index(Request $request): Response
    {
        $this->authorizePermission($request, 'notification_templates.view');

        $search = trim((string) $request->input('search', ''));
        $event = trim((string) $request->input('event', ''));
        $channel = trim((string) $request->input('channel', ''));
        $status = trim((string) $request->input('status', ''));
        $perPage = (int) $request->input('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50, 100], true) ? $perPage : 15;

        $query = NotificationTemplate::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%");
            });
        }

        if ($event !== '' && in_array($event, NotificationEventRegistry::eventKeys(), true)) {
            $query->where('event', $event);
        }

        if ($channel !== '' && in_array($channel, NotificationTemplate::CHANNELS, true)) {
            $query->where('channel', $channel);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $templates = $query
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $summary = [
            'total' => NotificationTemplate::count(),
            'active' => NotificationTemplate::where('is_active', true)->count(),
            'inactive' => NotificationTemplate::where('is_active', false)->count(),
            'by_channel' => [
                'sms' => NotificationTemplate::where('channel', 'sms')->count(),
                'email' => NotificationTemplate::where('channel', 'email')->count(),
                'whatsapp' => NotificationTemplate::where('channel', 'whatsapp')->count(),
            ],
        ];

        $user = $request->user();
        $isAdmin = $user->hasRole(['مدير النظام', 'admin']);

        return Inertia::render('Notifications/Templates/Index', [
            'templates' => $templates,
            'summary' => $summary,
            'events' => NotificationEventRegistry::events(),
            'filters' => [
                'search' => $search,
                'event' => $event,
                'channel' => $channel,
                'status' => $status,
                'per_page' => $perPage,
            ],
            'can' => [
                'create' => $isAdmin || $user->can('notification_templates.create'),
                'edit' => $isAdmin || $user->can('notification_templates.edit'),
                'delete' => $isAdmin || $user->can('notification_templates.delete'),
            ],
        ]);
    }

    public function show(Request $request, NotificationTemplate $template): JsonResponse
    {
        $this->authorizePermission($request, 'notification_templates.view');

        return response()->json([
            'template' => $template,
            'event_meta' => NotificationEventRegistry::getEvent($template->event),
            'preview' => NotificationEventRegistry::renderPreview(
                $template->event,
                $template->channel,
                $template->subject,
                $template->body
            ),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorizePermission($request, 'notification_templates.create');

        return Inertia::render('Notifications/Templates/Form', [
            'template' => null,
            'events' => NotificationEventRegistry::events(),
        ]);
    }

    public function edit(Request $request, NotificationTemplate $template): Response
    {
        $this->authorizePermission($request, 'notification_templates.edit');

        return Inertia::render('Notifications/Templates/Form', [
            'template' => $template,
            'events' => NotificationEventRegistry::events(),
        ]);
    }

    public function store(StoreNotificationTemplateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        NotificationTemplate::create([
            'name' => $validated['name'],
            'event' => $validated['event'],
            'channel' => $validated['channel'],
            'subject' => $validated['channel'] === 'email' ? ($validated['subject'] ?? null) : null,
            'body' => $validated['body'],
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()
            ->route('notifications.templates.index')
            ->with('success', 'تم إنشاء نموذج الإشعار بنجاح.');
    }

    public function update(UpdateNotificationTemplateRequest $request, NotificationTemplate $template): RedirectResponse
    {
        $validated = $request->validated();

        $template->update([
            'name' => $validated['name'],
            'event' => $validated['event'],
            'channel' => $validated['channel'],
            'subject' => $validated['channel'] === 'email' ? ($validated['subject'] ?? null) : null,
            'body' => $validated['body'],
            'is_active' => (bool) ($validated['is_active'] ?? $template->is_active),
        ]);

        return redirect()
            ->route('notifications.templates.index')
            ->with('success', 'تم تحديث نموذج الإشعار بنجاح.');
    }

    public function toggleActive(Request $request, NotificationTemplate $template): RedirectResponse
    {
        $this->authorizePermission($request, 'notification_templates.edit');

        $template->update([
            'is_active' => ! $template->is_active,
        ]);

        $msg = $template->is_active ? 'تم تفعيل نموذج الإشعار بنجاح.' : 'تم تعطيل نموذج الإشعار بنجاح.';

        return back()->with('success', $msg);
    }

    public function duplicate(Request $request, NotificationTemplate $template): RedirectResponse
    {
        $this->authorizePermission($request, 'notification_templates.create');

        NotificationTemplate::create([
            'name' => mb_substr($template->name, 0, 175) . ' (نسخة)',
            'event' => $template->event,
            'channel' => $template->channel,
            'subject' => $template->subject,
            'body' => $template->body,
            'is_active' => false,
        ]);

        return back()->with('success', 'تم نسخ نموذج الإشعار بنجاح (بحالة غير مفعّل للمراجعة).');
    }

    public function destroy(Request $request, NotificationTemplate $template): RedirectResponse
    {
        $this->authorizePermission($request, 'notification_templates.delete');

        if (! $template->canDelete()) {
            return back()->with('error', 'لا يمكن حذف نموذج إشعار نشط؛ يرجى تعطيله أولاً.');
        }

        $template->delete();

        return back()->with('success', 'تم حذف نموذج الإشعار بنجاح.');
    }

    public function preview(Request $request): JsonResponse
    {
        $this->authorizePermission($request, 'notification_templates.view');

        $validated = $request->validate([
            'event' => ['required', 'string', Rule::in(NotificationEventRegistry::eventKeys())],
            'channel' => ['required', 'string', Rule::in(NotificationTemplate::CHANNELS)],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        return response()->json(
            NotificationEventRegistry::renderPreview(
                $validated['event'],
                $validated['channel'],
                $validated['subject'] ?? null,
                $validated['body']
            )
        );
    }
}
