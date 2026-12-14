<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public const ACL_VERSION_KEY = 'inertia_acl_cache_version';
    public const ACL_TTL_SECONDS = 120;

    public static function forgetUserAcl(int $userId): void
    {
        $version = (int) Cache::get(self::ACL_VERSION_KEY, 1);
        Cache::forget("user_inertia_acl_{$userId}_v{$version}");
    }

    public static function bumpAclVersion(): void
    {
        $version = (int) Cache::get(self::ACL_VERSION_KEY, 1);
        Cache::forever(self::ACL_VERSION_KEY, $version + 1);
    }
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $acl = null;
        if ($user) {
            $version = (int) Cache::get(self::ACL_VERSION_KEY, 1);
            $acl = Cache::remember(
                "user_inertia_acl_{$user->id}_v{$version}",
                self::ACL_TTL_SECONDS,
                fn () => [
                    'roles' => $user->getRoleNames()->values()->all(),
                    'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                ]
            );
        }

        $company = null;
        $activeFiscalYear = null;
        $userBranch = null;
        $notificationSummary = null;

        if ($user) {
            $company = \App\Models\Business::query()->first(['id', 'name', 'name_en', 'tax_number', 'commercial_register', 'phone', 'address', 'logo']);
            $activeFiscalYear = \App\Models\FiscalYear::query()
                ->where('status', 'open')
                ->latest('id')
                ->first(['id', 'name', 'start_date', 'end_date']);
            if ($user->branch_id) {
                $userBranch = \App\Models\Branch::query()->find($user->branch_id, ['id', 'name']);
            }

            $canViewNotifications = in_array('مدير النظام', $acl['roles'], true)
                || in_array('admin', $acl['roles'], true)
                || in_array('notifications.view', $acl['permissions'], true);

            if ($canViewNotifications && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                $preference = \App\Models\NotificationPreference::forUser($user);
                $latest = $user->notifications()
                    ->latest('created_at')
                    ->limit(8)
                    ->get()
                    ->map(fn ($n) => \App\Http\Controllers\NotificationCenterController::formatNotification($n, $user))
                    ->values()
                    ->all();

                $notificationSummary = [
                    'unread_count' => $user->unreadNotifications()->count(),
                    'latest' => $latest,
                    'preferences' => [
                        'sound_enabled' => $preference->sound_enabled,
                        'sound_volume' => $preference->sound_volume,
                        'sound_tone' => $preference->sound_tone,
                        'is_muted' => $preference->is_muted,
                    ],
                ];
            }
        }

        return [
            ...parent::share($request),
            'csrf_token' => csrf_token(),
            'company' => $company ? [
                'id'   => $company->id,
                'name' => $company->name,
            ] : null,
            'activeFiscalYear' => $activeFiscalYear ? [
                'id'         => $activeFiscalYear->id,
                'name'       => $activeFiscalYear->name,
                'start_date' => $activeFiscalYear->start_date?->format('Y-m-d'),
                'end_date'   => $activeFiscalYear->end_date?->format('Y-m-d'),
            ] : null,
            'activeBranch' => $userBranch ? [
                'id'   => $userBranch->id,
                'name' => $userBranch->name,
            ] : null,
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'branch_id' => $user->branch_id,
                    'must_change_password' => (bool) $user->must_change_password,
                    'roles' => $acl['roles'],
                    'permissions' => $acl['permissions'],
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'notifications' => $notificationSummary,
        ];
    }
}
