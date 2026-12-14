<?php

namespace App\Providers;

use App\Events\ErpDomainEvent;
use App\Http\Middleware\HandleInertiaRequests;
use App\Listeners\DispatchErpNotificationListener;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Events\PermissionAttached;
use Spatie\Permission\Events\PermissionDetached;
use Spatie\Permission\Events\RoleAttached;
use Spatie\Permission\Events\RoleDetached;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $invalidateAcl = function (object $event): void {
            if ($event->model instanceof User) {
                HandleInertiaRequests::forgetUserAcl($event->model->id);
            } else {
                HandleInertiaRequests::bumpAclVersion();
            }
        };

        Event::listen([
            RoleAttached::class,
            RoleDetached::class,
            PermissionAttached::class,
            PermissionDetached::class,
        ], $invalidateAcl);

        Role::deleted(fn () => HandleInertiaRequests::bumpAclVersion());

        Event::listen(ErpDomainEvent::class, DispatchErpNotificationListener::class);
    }
}
