import React from 'react';
import { Link } from '@inertiajs/react';
import { LayoutDashboard, CalendarClock, PlusCircle, History } from 'lucide-react';

const TABS = [
    {
        key: 'dashboard',
        label: 'لوحة المتابعة',
        href: '/email-reports',
        icon: LayoutDashboard,
    },
    {
        key: 'scheduled',
        label: 'التقارير المجدولة',
        href: '/email-reports/scheduled',
        icon: CalendarClock,
    },
    {
        key: 'create',
        label: 'إنشاء تقرير مجدول',
        href: '/email-reports/create',
        icon: PlusCircle,
    },
    {
        key: 'logs',
        label: 'سجل الإرسال',
        href: '/email-reports/logs',
        icon: History,
    },
];

export default function EmailReportsTabs({ active = 'dashboard' }) {
    return (
        <div className="mb-6 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-1.5 shadow-2xs overflow-x-auto">
            <nav className="flex items-center gap-1.5 min-w-max" aria-label="تبويبات التقارير البريدية">
                {TABS.map((tab) => {
                    const Icon = tab.icon;
                    const isActive = active === tab.key;
                    return (
                        <Link
                            key={tab.key}
                            href={tab.href}
                            className={`inline-flex items-center gap-2 h-10 px-4 rounded-xl text-xs font-bold transition whitespace-nowrap ${
                                isActive
                                    ? 'bg-[#0B1F3A] text-white shadow-xs'
                                    : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white'
                            }`}
                        >
                            <Icon size={15} className={isActive ? 'text-[#FF6A00]' : 'text-slate-400'} />
                            <span>{tab.label}</span>
                        </Link>
                    );
                })}
            </nav>
        </div>
    );
}
