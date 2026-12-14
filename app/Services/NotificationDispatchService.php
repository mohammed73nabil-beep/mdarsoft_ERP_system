<?php

namespace App\Services;

use App\Events\ErpDomainEvent;
use App\Models\Business;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Notifications\ErpSystemNotification;
use App\Support\NotificationEventRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationDispatchService
{
    public function dispatch(ErpDomainEvent $event): int
    {
        if (! Schema::hasTable('notifications')) {
            return 0;
        }

        $meta = NotificationEventRegistry::getEvent($event->eventKey);
        if (! $meta) {
            return 0;
        }

        $companyName = Business::query()->value('name') ?? 'نظام ERP المحاسبي';
        $variables = array_merge(['company_name' => $companyName], $event->variables);

        $title = $event->customTitle ?? $meta['label'];
        $message = $event->customMessage;

        if ($message === null && Schema::hasTable('notification_templates')) {
            $activeTemplate = NotificationTemplate::query()
                ->where('event', $event->eventKey)
                ->where('is_active', true)
                ->latest('id')
                ->first();

            if ($activeTemplate) {
                $message = NotificationEventRegistry::renderText($event->eventKey, $activeTemplate->body, $variables);
                if (! empty($activeTemplate->subject)) {
                    $title = NotificationEventRegistry::renderText($event->eventKey, $activeTemplate->subject, $variables);
                }
            }
        }

        if ($message === null) {
            $message = $this->buildDefaultMessage($meta['label'], $variables);
        }

        $dedupKey = $event->dedupKey !== '' ? $event->dedupKey : null;

        $users = User::query()
            ->where('is_active', true)
            ->where('allow_login', true)
            ->with(['roles', 'permissions'])
            ->get();

        $notifiedCount = 0;

        foreach ($users as $user) {
            if (! $this->shouldNotifyUser($user, $event)) {
                continue;
            }

            if ($dedupKey !== null) {
                $alreadyExists = DB::table('notifications')
                    ->where('notifiable_type', User::class)
                    ->where('notifiable_id', $user->id)
                    ->where('dedup_key', $dedupKey)
                    ->exists();

                if ($alreadyExists) {
                    continue;
                }
            }

            $user->notify(new ErpSystemNotification([
                'title' => $title,
                'message' => $message,
                'department' => $meta['department'],
                'department_label' => $meta['department_label'],
                'type' => $event->type,
                'event' => $event->eventKey,
                'icon' => $meta['icon'],
                'action_url' => $event->actionUrl,
                'required_permission' => $event->requiredPermission,
            ], $dedupKey));

            $notifiedCount++;
        }

        return $notifiedCount;
    }

    private function shouldNotifyUser(User $user, ErpDomainEvent $event): bool
    {
        $isAdmin = $user->hasRole(['مدير النظام', 'admin']);

        if (! $isAdmin && ! $user->can('notifications.view')) {
            return false;
        }

        if (! $isAdmin && $event->requiredPermission && ! $user->can($event->requiredPermission)) {
            return false;
        }

        if ($event->branchId !== null && ! $isAdmin && ! $user->can('branches.view_all')) {
            if ((int) $user->branch_id !== (int) $event->branchId) {
                return false;
            }
        }

        return true;
    }

    private function buildDefaultMessage(string $label, array $variables): string
    {
        $parts = [];
        foreach (['invoice_number', 'purchase_number', 'return_number', 'voucher_number', 'transfer_number', 'check_number', 'product_name', 'customer_name', 'supplier_name', 'contact_name', 'total_amount', 'amount', 'paid_amount'] as $key) {
            if (! empty($variables[$key])) {
                $parts[] = (string) $variables[$key];
            }
        }

        return $parts === [] ? $label : $label . ' — ' . implode(' | ', array_slice($parts, 0, 3));
    }
}
