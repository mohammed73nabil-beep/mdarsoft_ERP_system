import React from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import EmailReportsTabs from '@/Components/EmailReports/EmailReportsTabs';
import { DeliveryStatusBadge } from '@/Components/EmailReports/EmailReportStatusBadge';
import {
    Mail,
    CalendarClock,
    CheckCircle2,
    PauseCircle,
    Send,
    AlertTriangle,
    Clock,
    Plus,
    Settings,
    Eye,
    Inbox,
} from 'lucide-react';

export default function EmailReportsIndex({
    stats = {},
    recentLogs = [],
    smtpStatus = {},
    can = {},
}) {
    const { props } = usePage();
    const flashError = props?.flash?.error;
    const flashSuccess = props?.flash?.success;

    const kpis = [
        {
            label: 'إجمالي التقارير المجدولة',
            value: stats.total_scheduled ?? 0,
            icon: CalendarClock,
            accent: 'text-[#0B1F3A] bg-slate-100 dark:bg-slate-800 dark:text-slate-100',
        },
        {
            label: 'التقارير المفعّلة',
            value: stats.active_count ?? 0,
            icon: CheckCircle2,
            accent: 'text-emerald-700 bg-emerald-50 dark:bg-emerald-950/40 dark:text-emerald-300',
        },
        {
            label: 'التقارير المتوقفة',
            value: stats.paused_count ?? 0,
            icon: PauseCircle,
            accent: 'text-slate-700 bg-slate-100 dark:bg-slate-800 dark:text-slate-300',
        },
        {
            label: 'التقارير التي أُرسلت بنجاح',
            value: stats.sent_success_count ?? 0,
            icon: Send,
            accent: 'text-emerald-700 bg-emerald-50 dark:bg-emerald-950/40 dark:text-emerald-300',
        },
        {
            label: 'التقارير التي فشل إرسالها',
            value: stats.failed_count ?? 0,
            icon: AlertTriangle,
            accent: 'text-rose-700 bg-rose-50 dark:bg-rose-950/40 dark:text-rose-300',
        },
        {
            label: 'موعد الإرسال القادم',
            value: stats.next_send_at || 'لا يوجد',
            icon: Clock,
            accent: 'text-[#FF6A00] bg-orange-50 dark:bg-orange-950/40 dark:text-orange-300',
            isText: true,
        },
    ];

    return (
        <AppLayout title="التقارير البريدية - لوحة المتابعة">
            <Head title="التقارير البريدية - لوحة المتابعة" />

            <PageHeader
                title="لوحة متابعة التقارير البريدية"
                icon={Mail}
                breadcrumb="التقارير البريدية"
                actions={
                    can.create && (
                        <Link
                            href="/email-reports/create"
                            className="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-[#FF6A00] hover:bg-[#e55f00] text-white text-xs font-bold shadow-xs transition"
                        >
                            <Plus size={16} />
                            <span>إنشاء تقرير مجدول</span>
                        </Link>
                    )
                }
            />

            <EmailReportsTabs active="dashboard" />

            {flashSuccess && (
                <div className="mb-4 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">
                    {flashSuccess}
                </div>
            )}
            {flashError && (
                <div className="mb-4 px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-semibold">
                    {flashError}
                </div>
            )}

            {/* SMTP Configuration Status Banner */}
            <div className="mb-6 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div className="flex items-center gap-3">
                    <div
                        className={`p-2.5 rounded-xl border ${
                            smtpStatus.configured
                                ? 'bg-emerald-50 border-emerald-200 text-emerald-700 dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-300'
                                : 'bg-amber-50 border-amber-200 text-amber-700 dark:bg-amber-950/40 dark:border-amber-800 dark:text-amber-300'
                        }`}
                    >
                        <Mail size={18} />
                    </div>
                    <div>
                        <div className="text-sm font-bold text-slate-900 dark:text-white">
                            {smtpStatus.configured
                                ? 'إعدادات البريد الإلكتروني (SMTP) مهيأة'
                                : 'إعدادات البريد الإلكتروني (SMTP) غير مكتملة'}
                        </div>
                        <div className="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                            {smtpStatus.configured
                                ? `الخادم: ${smtpStatus.host} — المرسل: ${smtpStatus.from_address}`
                                : 'يرجى استكمال إعدادات خادم البريد في إعدادات الشركة قبل تفعيل الإرسال الآلي.'}
                        </div>
                    </div>
                </div>
                <Link
                    href={smtpStatus.settings_url || '/settings/business'}
                    className="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-bold transition whitespace-nowrap"
                >
                    <Settings size={14} />
                    <span>إعدادات البريد الحالية</span>
                </Link>
            </div>

            {/* KPIs */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
                {kpis.map((kpi) => {
                    const Icon = kpi.icon;
                    return (
                        <div
                            key={kpi.label}
                            className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs flex items-center justify-between gap-3"
                        >
                            <div className="min-w-0">
                                <div className="text-xs font-semibold text-slate-600 dark:text-slate-400 truncate">
                                    {kpi.label}
                                </div>
                                <div
                                    className={`mt-1.5 font-extrabold text-slate-900 dark:text-white ${
                                        kpi.isText ? 'text-sm' : 'text-2xl'
                                    }`}
                                >
                                    {kpi.value}
                                </div>
                            </div>
                            <div className={`p-2.5 rounded-xl shrink-0 ${kpi.accent}`}>
                                <Icon size={20} />
                            </div>
                        </div>
                    );
                })}
            </div>

            {/* Recent Deliveries Table */}
            <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 shadow-2xs overflow-hidden">
                <div className="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div>
                        <h2 className="text-base font-bold text-slate-900 dark:text-white">
                            آخر عمليات الإرسال
                        </h2>
                        <p className="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                            متابعة أحدث عمليات توليد وإرسال التقارير البريدية وحالاتها.
                        </p>
                    </div>
                    <Link
                        href="/email-reports/logs"
                        className="text-xs font-bold text-[#0B1F3A] dark:text-orange-400 hover:underline"
                    >
                        عرض السجل الكامل
                    </Link>
                </div>

                {recentLogs.length === 0 ? (
                    <div className="py-14 px-6 text-center">
                        <div className="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-500 flex items-center justify-center mx-auto mb-3">
                            <Inbox size={24} />
                        </div>
                        <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                            لا توجد عمليات إرسال مسجلة بعد
                        </h3>
                        <p className="text-xs text-slate-600 dark:text-slate-400 mt-1 max-w-md mx-auto">
                            عند جدولة التقارير وتشغيل محرك الإرسال البريدي، ستظهر هنا آخر عمليات التوليد والإرسال وحالة كل عملية.
                        </p>
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse">
                            <thead className="bg-slate-50 dark:bg-slate-800/70 sticky top-0 z-10 border-b border-slate-200 dark:border-slate-700">
                                <tr className="text-xs font-bold text-slate-700 dark:text-slate-200">
                                    <th className="py-3 px-4 whitespace-nowrap">اسم التقرير</th>
                                    <th className="py-3 px-4 whitespace-nowrap">نوع التقرير</th>
                                    <th className="py-3 px-4 whitespace-nowrap">تاريخ التوليد</th>
                                    <th className="py-3 px-4 whitespace-nowrap">تاريخ الإرسال</th>
                                    <th className="py-3 px-4 whitespace-nowrap">المستلمون</th>
                                    <th className="py-3 px-4 whitespace-nowrap">حالة الإرسال</th>
                                    <th className="py-3 px-4 whitespace-nowrap text-center">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                                {recentLogs.map((log) => (
                                    <tr key={log.id} className="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                                        <td className="py-3 px-4 font-bold text-slate-900 dark:text-white whitespace-nowrap">
                                            {log.report_name}
                                        </td>
                                        <td className="py-3 px-4 text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                            {log.report_type_label}
                                        </td>
                                        <td className="py-3 px-4 text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                            {log.generated_at || '—'}
                                        </td>
                                        <td className="py-3 px-4 text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                            {log.sent_at || '—'}
                                        </td>
                                        <td className="py-3 px-4 text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                            {log.recipients_summary || '—'}
                                        </td>
                                        <td className="py-3 px-4 whitespace-nowrap">
                                            <DeliveryStatusBadge status={log.status} />
                                        </td>
                                        <td className="py-3 px-4 whitespace-nowrap text-center">
                                            <Link
                                                href={`/email-reports/${log.report_id}`}
                                                className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold transition"
                                            >
                                                <Eye size={14} />
                                                <span>التفاصيل</span>
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
