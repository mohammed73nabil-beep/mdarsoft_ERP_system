<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateNotificationPreferencesRequest;
use App\Models\NotificationPreference;
use App\Models\NotificationTemplate;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class NotificationCenterController extends Controller
{
    private function authorizeView(Request $request): User
    {
        $user = $request->user();
        if (! $user || (! $user->hasRole(['مدير النظام', 'admin']) && ! $user->can('notifications.view'))) {
            abort(403, 'ليس لديك صلاحية الوصول إلى مركز الإشعارات.');
        }

        return $user;
    }

    public function overview(Request $request): Response
    {
        $user = $request->user();
        $isAdmin = $user && $user->hasRole(['مدير النظام', 'admin']);
        $canViewNotifications = $user && ($isAdmin || $user->can('notifications.view'));
        $canViewTemplates = $user && ($isAdmin || $user->can('notification_templates.view'));

        if (! $canViewNotifications && ! $canViewTemplates) {
            abort(403, 'ليس لديك صلاحية الوصول إلى إدارة الإشعارات.');
        }

        $templateStats = null;
        if ($canViewTemplates) {
            $templateStats = [
                'total' => NotificationTemplate::count(),
                'active' => NotificationTemplate::where('is_active', true)->count(),
                'inactive' => NotificationTemplate::where('is_active', false)->count(),
                'by_channel' => [
                    'whatsapp' => NotificationTemplate::where('channel', 'whatsapp')->count(),
                    'sms' => NotificationTemplate::where('channel', 'sms')->count(),
                    'email' => NotificationTemplate::where('channel', 'email')->count(),
                ],
            ];
        }

        $notificationStats = [
            'total' => 0,
            'unread' => 0,
            'read' => 0,
            'today' => 0,
        ];
        $latestNotifications = [];
        $importantAlerts = [];

        if ($canViewNotifications) {
            $notificationStats = [
                'total' => $user->notifications()->count(),
                'unread' => $user->unreadNotifications()->count(),
                'read' => $user->readNotifications()->count(),
                'today' => $user->notifications()->whereDate('created_at', today())->count(),
            ];

            $latestNotifications = $user->notifications()
                ->latest('created_at')
                ->limit(6)
                ->get()
                ->map(fn (DatabaseNotification $n) => self::formatNotification($n, $user))
                ->values()
                ->all();

            $importantAlerts = $user->unreadNotifications()
                ->whereIn('data->type', ['warning', 'danger'])
                ->latest('created_at')
                ->limit(5)
                ->get()
                ->map(fn (DatabaseNotification $n) => self::formatNotification($n, $user))
                ->values()
                ->all();
        }

        return Inertia::render('Notifications/Overview', [
            'templateStats' => $templateStats,
            'notificationStats' => $notificationStats,
            'latestNotifications' => $latestNotifications,
            'importantAlerts' => $importantAlerts,
            'can' => [
                'view_templates' => $canViewTemplates,
                'create_templates' => $user && ($isAdmin || $user->can('notification_templates.create')),
                'view_notifications' => $canViewNotifications,
            ],
        ]);
    }

    public function settings(Request $request): Response
    {
        $user = $this->authorizeView($request);
        $preference = NotificationPreference::forUser($user);

        return Inertia::render('Notifications/Settings', [
            'preferences' => [
                'sound_enabled' => $preference->sound_enabled,
                'sound_volume' => $preference->sound_volume,
                'sound_tone' => $preference->sound_tone,
                'is_muted' => $preference->is_muted,
            ],
        ]);
    }

    public static function formatNotification(DatabaseNotification $notification, User $user): array
    {
        $data = is_array($notification->data) ? $notification->data : [];
        $actionUrl = $data['action_url'] ?? null;
        $requiredPerm = $data['required_permission'] ?? null;
        $isAdmin = $user->hasRole(['مدير النظام', 'admin']);

        $safeActionUrl = null;
        if (
            is_string($actionUrl)
            && str_starts_with($actionUrl, '/')
            && ! str_starts_with($actionUrl, '//')
            && (! $requiredPerm || $isAdmin || $user->can($requiredPerm))
        ) {
            $safeActionUrl = $actionUrl;
        }

        return [
            'id' => $notification->id,
            'title' => (string) ($data['title'] ?? 'إشعار نظام'),
            'message' => (string) ($data['message'] ?? ''),
            'department' => (string) ($data['department'] ?? 'general'),
            'department_label' => (string) ($data['department_label'] ?? 'النظام'),
            'type' => (string) ($data['type'] ?? 'info'),
            'event' => (string) ($data['event'] ?? ''),
            'icon' => (string) ($data['icon'] ?? 'Bell'),
            'action_url' => $safeActionUrl,
            'is_read' => $notification->read_at !== null,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
            'created_at_human' => $notification->created_at?->diffForHumans(),
        ];
    }

    public function index(Request $request): Response
    {
        $user = $this->authorizeView($request);

        $tab = in_array($request->input('tab'), ['all', 'unread', 'read'], true)
            ? (string) $request->input('tab')
            : 'all';
        $department = trim((string) $request->input('department', ''));
        $type = trim((string) $request->input('type', ''));
        $dateFrom = trim((string) $request->input('date_from', ''));
        $dateTo = trim((string) $request->input('date_to', ''));
        $search = trim((string) $request->input('search', ''));
        $perPage = (int) $request->input('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50, 100], true) ? $perPage : 15;

        $query = $user->notifications();

        if ($tab === 'unread') {
            $query->whereNull('read_at');
        } elseif ($tab === 'read') {
            $query->whereNotNull('read_at');
        }

        if ($department !== '') {
            $query->where('data->department', $department);
        }

        if ($type !== '') {
            $query->where('data->type', $type);
        }

        if ($dateFrom !== '') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('data->title', 'like', "%{$search}%")
                    ->orWhere('data->message', 'like', "%{$search}%");
            });
        }

        $notifications = $query
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (DatabaseNotification $n) => self::formatNotification($n, $user));

        $summary = [
            'total' => $user->notifications()->count(),
            'unread' => $user->unreadNotifications()->count(),
            'read' => $user->readNotifications()->count(),
            'today' => $user->notifications()->whereDate('created_at', today())->count(),
        ];

        $preference = NotificationPreference::forUser($user);

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
            'summary' => $summary,
            'preferences' => [
                'sound_enabled' => $preference->sound_enabled,
                'sound_volume' => $preference->sound_volume,
                'sound_tone' => $preference->sound_tone,
                'is_muted' => $preference->is_muted,
            ],
            'filters' => [
                'tab' => $tab,
                'department' => $department,
                'type' => $type,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        $user = $this->authorizeView($request);

        $latest = $user->notifications()
            ->latest('created_at')
            ->limit(10)
            ->get()
            ->map(fn (DatabaseNotification $n) => self::formatNotification($n, $user))
            ->values();

        $preference = NotificationPreference::forUser($user);

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'latest' => $latest,
            'preferences' => [
                'sound_enabled' => $preference->sound_enabled,
                'sound_volume' => $preference->sound_volume,
                'sound_tone' => $preference->sound_tone,
                'is_muted' => $preference->is_muted,
            ],
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function markAsRead(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $user = $this->authorizeView($request);

        $notification = $user->notifications()->where('id', $id)->first();
        if (! $notification) {
            abort(404, 'الإشعار غير موجود أو لا يخص هذا المستخدم.');
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => $user->unreadNotifications()->count(),
            ]);
        }

        return back()->with('success', 'تم تحديد الإشعار كمقروء.');
    }

    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $user = $this->authorizeView($request);

        $user->unreadNotifications()->update(['read_at' => now()]);

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'تم تحديد جميع الإشعارات كمقروءة.');
    }

    public function updatePreferences(UpdateNotificationPreferencesRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $preference = NotificationPreference::forUser($user);
        $preference->update([
            'sound_enabled' => (bool) $validated['sound_enabled'],
            'sound_volume' => (int) $validated['sound_volume'],
            'sound_tone' => (string) $validated['sound_tone'],
            'is_muted' => array_key_exists('is_muted', $validated)
                ? (bool) $validated['is_muted']
                : $preference->is_muted,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'preferences' => [
                    'sound_enabled' => $preference->sound_enabled,
                    'sound_volume' => $preference->sound_volume,
                    'sound_tone' => $preference->sound_tone,
                    'is_muted' => $preference->is_muted,
                ],
            ]);
        }

        return back()->with('success', 'تم حفظ إعدادات الإشعارات والصوت بنجاح.');
    }
}
