import React from 'react';
import { Link, usePage } from '@inertiajs/react';
import { LayoutDashboard, FileText, Bell, History, Settings } from 'lucide-react';

export default function NotificationsTabs({ active = 'overview' }) {
    const { props } = usePage();
    const user = props?.auth?.user;
    const roles = user?.roles || [];
    const permissions = user?.permissions || [];
    const isAdmin = roles.includes('admin') || roles.includes('مدير النظام');
    const canPerm = (perm) => isAdmin || permissions.includes(perm);

    const unreadCount = props?.notifications?.unread_count ?? 0;

    const tabs = [
        {
            key: 'overview',
            label: 'نظرة عامة',
            href: '/notifications/overview',
            icon: LayoutDashboard,
            allowed: canPerm('notifications.view') || canPerm('notification_templates.view'),
        },
        {
            key: 'templates',
            label: 'نماذج الإشعارات',
            href: '/notifications/templates',
            icon: FileText,
            allowed: canPerm('notification_templates.view'),
        },
        {
            key: 'center',
            label: 'مركز الإشعارات',
            href: '/notifications?tab=unread',
            icon: Bell,
            badge: unreadCount > 0 ? unreadCount : null,
            allowed: canPerm('notifications.view'),
        },
        {
            key: 'log',
            label: 'سجل الإشعارات',
            href: '/notifications',
            icon: History,
            allowed: canPerm('notifications.view'),
        },
        {
            key: 'settings',
            label: 'إعدادات الإشعارات',
            href: '/notifications/settings',
            icon: Settings,
            allowed: canPerm('notifications.view'),
        },
    ].filter((t) => t.allowed);

    return (
        <div className="mb-5 flex items-center gap-2 flex-wrap bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 rounded-2xl p-2 shadow-2xs print:hidden">
            {tabs.map((tab) => {
                const Icon = tab.icon;
                const isActive = active === tab.key;
                return (
                    <Link
                        key={tab.key}
                        href={tab.href}
                        className={`inline-flex items-center gap-2 h-10 px-4 rounded-xl text-sm font-bold transition ${
                            isActive
                                ? 'text-white shadow-2xs'
                                : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800'
                        }`}
                        style={isActive ? { background: 'var(--color-action)' } : undefined}
                    >
                        <Icon size={16} />
                        <span>{tab.label}</span>
                        {tab.badge && (
                            <span
                                className={`px-2 py-0.5 rounded-full text-xs font-extrabold tabular-nums ${
                                    isActive
                                        ? 'bg-white/20 text-white'
                                        : 'bg-[#F97316]/15 text-[#C2410C] dark:text-orange-300'
                                }`}
                            >
                                {tab.badge > 99 ? '99+' : tab.badge}
                            </span>
                        )}
                    </Link>
                );
            })}
        </div>
    );
}
