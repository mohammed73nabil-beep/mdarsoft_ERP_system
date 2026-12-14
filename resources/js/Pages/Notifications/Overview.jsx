import React from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import NotificationsTabs from '@/Components/Notifications/NotificationsTabs';
import {
    BellRing,
    FileText,
    CheckCircle2,
    Power,
    Bell,
    Mail,
    MessageSquare,
    MessageCircle,
    AlertTriangle,
    ShieldAlert,
    ExternalLink,
    Plus,
    Settings,
    ArrowLeft,
} from 'lucide-react';

export default function NotificationsOverview({
    templateStats = null,
    notificationStats = {},
    latestNotifications = [],
    importantAlerts = [],
    can = {},
}) {
    const totalTemplates = templateStats?.total ?? 0;
    const channelCounts = templateStats?.by_channel ?? { whatsapp: 0, sms: 0, email: 0 };

    const channelRows = [
        {
            key: 'whatsapp',
            label: 'WhatsApp',
            count: channelCounts.whatsapp ?? 0,
            icon: MessageCircle,
            barColor: 'bg-emerald-500',
            textColor: 'text-emerald-700 dark:text-emerald-300',
        },
        {
            key: 'sms',
            label: 'SMS',
            count: channelCounts.sms ?? 0,
            icon: MessageSquare,
            barColor: 'bg-sky-500',
            textColor: 'text-sky-700 dark:text-sky-300',
        },
        {
            key: 'email',
            label: 'Email',
            count: channelCounts.email ?? 0,
            icon: Mail,
            barColor: 'bg-indigo-500',
            textColor: 'text-indigo-700 dark:text-indigo-300',
        },
    ];

    return (
        <AppLayout title="نظرة عامة — إدارة الإشعارات">
            <Head title="نظرة عامة — إدارة الإشعارات" />

            <PageHeader
                title="مركز إدارة الإشعارات"
                icon={BellRing}
                breadcrumb="نظرة عامة"
                actions={
                    <div className="flex items-center gap-2.5 flex-wrap">
                        {can.view_notifications && (
                            <Link
                                href="/notifications/settings"
                                className="inline-flex items-center gap-2 h-10 px-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 text-sm font-bold transition"
                            >
                                <Settings size={16} className="text-[#1E6CB6]" />
                                <span>إعدادات الصوت</span>
                            </Link>
                        )}
                        {can.create_templates && (
                            <Link
                                href="/notifications/templates/create"
                                className="inline-flex items-center gap-2 h-10 px-4 rounded-xl text-white text-sm font-bold shadow-xs transition"
                                style={{ background: 'var(--color-action)' }}
                            >
                                <Plus size={17} />
                                <span>إضافة نموذج جديد</span>
                            </Link>
                        )}
                    </div>
                }
            />

            <NotificationsTabs active="overview" />

            {/* بطاقات KPI هادئة */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                {templateStats !== null && (
                    <>
                        <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-xs font-bold text-slate-500 dark:text-slate-400">إجمالي النماذج</span>
                                <div className="p-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                    <FileText size={16} />
                                </div>
                            </div>
                            <p className="text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">
                                {templateStats.total ?? 0}
                            </p>
                        </div>

                        <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-xs font-bold text-slate-500 dark:text-slate-400">النماذج النشطة</span>
                                <div className="p-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300">
                                    <CheckCircle2 size={16} />
                                </div>
                            </div>
                            <p className="text-2xl font-extrabold text-emerald-700 dark:text-emerald-300 tabular-nums">
                                {templateStats.active ?? 0}
                            </p>
                        </div>

                        <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-xs font-bold text-slate-500 dark:text-slate-400">النماذج المعطلة</span>
                                <div className="p-2 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300">
                                    <Power size={16} />
                                </div>
                            </div>
                            <p className="text-2xl font-extrabold text-amber-700 dark:text-amber-300 tabular-nums">
                                {templateStats.inactive ?? 0}
                            </p>
                        </div>
                    </>
                )}

                <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs">
                    <div className="flex items-center justify-between mb-2">
                        <span className="text-xs font-bold text-slate-500 dark:text-slate-400">الإشعارات غير المقروءة</span>
                        <div className="p-2 rounded-xl bg-orange-50 dark:bg-orange-950/50 text-[#F97316]">
                            <Bell size={16} />
                        </div>
                    </div>
                    <p className="text-2xl font-extrabold text-[#F97316] tabular-nums">
                        {notificationStats.unread ?? 0}
                    </p>
                </div>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
                {/* أحدث نشاط الإشعارات */}
                <div className="lg:col-span-7 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 shadow-2xs overflow-hidden">
                    <div className="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <h2 className="text-sm font-bold text-slate-900 dark:text-white">أحدث نشاط الإشعارات</h2>
                        {can.view_notifications && (
                            <Link
                                href="/notifications"
                                className="inline-flex items-center gap-1 text-xs font-bold text-[#1E6CB6] hover:underline"
                            >
                                <span>عرض السجل الكامل</span>
                                <ArrowLeft size={14} />
                            </Link>
                        )}
                    </div>

                    <div className="divide-y divide-slate-100 dark:divide-slate-800">
                        {latestNotifications.length === 0 ? (
                            <div className="py-12 px-4 text-center text-slate-500 dark:text-slate-400">
                                <Bell size={28} className="mx-auto text-slate-300 dark:text-slate-700 mb-2" />
                                <p className="text-sm font-bold text-slate-700 dark:text-slate-300">لا توجد إشعارات مسجلة حتى الآن</p>
                            </div>
                        ) : (
                            latestNotifications.map((item) => (
                                <div
                                    key={item.id}
                                    className={`px-5 py-3.5 flex items-start justify-between gap-3 ${
                                        !item.is_read ? 'bg-blue-50/40 dark:bg-blue-950/20' : ''
                                    }`}
                                >
                                    <div className="min-w-0">
                                        <div className="flex items-center gap-2">
                                            {!item.is_read && <span className="w-2 h-2 rounded-full bg-[#F97316] shrink-0" />}
                                            <p className="text-sm font-bold text-slate-900 dark:text-white truncate">{item.title}</p>
                                            <span className="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[11px] font-bold">
                                                {item.department_label}
                                            </span>
                                        </div>
                                        {item.message && (
                                            <p className="text-xs text-slate-600 dark:text-slate-400 mt-1 line-clamp-1">
                                                {item.message}
                                            </p>
                                        )}
                                        <span className="text-[11px] text-slate-400 mt-1 block">{item.created_at_human}</span>
                                    </div>
                                    {item.action_url && (
                                        <Link
                                            href={item.action_url}
                                            className="inline-flex items-center gap-1 text-xs font-bold text-[#1E6CB6] shrink-0 hover:underline"
                                        >
                                            <span>فتح</span>
                                            <ExternalLink size={12} />
                                        </Link>
                                    )}
                                </div>
                            ))
                        )}
                    </div>
                </div>

                {/* العمود الجانبي: توزيع القنوات + تنبيهات مهمة */}
                <div className="lg:col-span-5 space-y-5">
                    {templateStats !== null && (
                        <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-5 shadow-2xs">
                            <div className="flex items-center justify-between mb-4">
                                <h2 className="text-sm font-bold text-slate-900 dark:text-white">توزيع القوالب حسب القناة</h2>
                                <Link
                                    href="/notifications/templates"
                                    className="text-xs font-bold text-[#1E6CB6] hover:underline"
                                >
                                    إدارة القوالب
                                </Link>
                            </div>
                            <div className="space-y-3.5">
                                {channelRows.map((ch) => {
                                    const Icon = ch.icon;
                                    const pct = totalTemplates > 0 ? Math.round((ch.count / totalTemplates) * 100) : 0;
                                    return (
                                        <div key={ch.key}>
                                            <div className="flex items-center justify-between text-xs font-bold mb-1.5">
                                                <span className={`inline-flex items-center gap-1.5 ${ch.textColor}`}>
                                                    <Icon size={14} />
                                                    <span>{ch.label}</span>
                                                </span>
                                                <span className="text-slate-700 dark:text-slate-300 tabular-nums">
                                                    {ch.count} قالب ({pct}%)
                                                </span>
                                            </div>
                                            <div className="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                                <div
                                                    className={`h-full rounded-full ${ch.barColor} transition-all`}
                                                    style={{ width: `${pct}%` }}
                                                />
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </div>
                    )}

                    <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-5 shadow-2xs">
                        <div className="flex items-center gap-2 mb-3.5">
                            <AlertTriangle size={16} className="text-[#F97316]" />
                            <h2 className="text-sm font-bold text-slate-900 dark:text-white">تنبيهات مهمة تستحق الانتباه</h2>
                        </div>
                        {importantAlerts.length === 0 ? (
                            <p className="text-xs text-slate-500 dark:text-slate-400 py-4 text-center">
                                لا توجد تنبيهات تحذيرية أو حرجة غير مقروءة حالياً.
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {importantAlerts.map((alert) => (
                                    <div
                                        key={alert.id}
                                        className="p-3 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900/60 flex items-start gap-2.5"
                                    >
                                        {alert.type === 'danger' ? (
                                            <ShieldAlert size={16} className="text-red-600 shrink-0 mt-0.5" />
                                        ) : (
                                            <AlertTriangle size={16} className="text-amber-600 shrink-0 mt-0.5" />
                                        )}
                                        <div className="min-w-0 flex-1">
                                            <p className="text-xs font-bold text-slate-900 dark:text-white">{alert.title}</p>
                                            <p className="text-xs text-slate-600 dark:text-slate-300 mt-0.5 line-clamp-2">
                                                {alert.message}
                                            </p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
