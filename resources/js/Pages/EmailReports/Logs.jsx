import React, { useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import ModalShell from '@/Components/Sales/ModalShell';
import Pagination from '@/Components/Sales/Pagination';
import EmailReportsTabs from '@/Components/EmailReports/EmailReportsTabs';
import { DeliveryStatusBadge } from '@/Components/EmailReports/EmailReportStatusBadge';
import {
    History,
    Filter,
    RotateCcw,
    Eye,
    RefreshCw,
    Download,
    Inbox,
} from 'lucide-react';

export default function EmailReportsLogs({
    logs = { data: [] },
    filters = {},
    reportsList = [],
    backendReady = false,
}) {
    const { props } = usePage();
    const flashError = props?.flash?.error;
    const flashSuccess = props?.flash?.success;

    const [localFilters, setLocalFilters] = useState({
        from_date: filters.from_date || '',
        to_date: filters.to_date || '',
        report_id: filters.report_id || '',
        recipient: filters.recipient || '',
        status: filters.status || '',
    });

    const [selectedLog, setSelectedLog] = useState(null);

    const applyFilters = (e) => {
        e?.preventDefault();
        router.get('/email-reports/logs', localFilters, {
            preserveState: true,
            replace: true,
        });
    };

    const resetFilters = () => {
        const empty = { from_date: '', to_date: '', report_id: '', recipient: '', status: '' };
        setLocalFilters(empty);
        router.get('/email-reports/logs', empty, {
            preserveState: true,
            replace: true,
        });
    };

    const rows = logs?.data || [];

    return (
        <AppLayout title="سجل إرسال التقارير البريدية">
            <Head title="سجل إرسال التقارير البريدية" />

            <PageHeader
                title="سجل إرسال التقارير"
                icon={History}
                breadcrumb="سجل الإرسال"
                homeHref="/email-reports"
            />

            <EmailReportsTabs active="logs" />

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

            {/* Filters */}
            <form
                onSubmit={applyFilters}
                className="mb-6 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs"
            >
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            من تاريخ
                        </label>
                        <input
                            type="date"
                            value={localFilters.from_date}
                            onChange={(e) => setLocalFilters({ ...localFilters, from_date: e.target.value })}
                            className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white"
                        />
                    </div>
                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            إلى تاريخ
                        </label>
                        <input
                            type="date"
                            value={localFilters.to_date}
                            onChange={(e) => setLocalFilters({ ...localFilters, to_date: e.target.value })}
                            className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white"
                        />
                    </div>
                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            التقرير
                        </label>
                        <select
                            value={localFilters.report_id}
                            onChange={(e) => setLocalFilters({ ...localFilters, report_id: e.target.value })}
                            className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white"
                        >
                            <option value="">جميع التقارير</option>
                            {reportsList.map((r) => (
                                <option key={r.id} value={r.id}>
                                    {r.name}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            المستلم
                        </label>
                        <input
                            type="text"
                            value={localFilters.recipient}
                            onChange={(e) => setLocalFilters({ ...localFilters, recipient: e.target.value })}
                            placeholder="البريد الإلكتروني..."
                            className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white"
                        />
                    </div>
                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            حالة الإرسال
                        </label>
                        <select
                            value={localFilters.status}
                            onChange={(e) => setLocalFilters({ ...localFilters, status: e.target.value })}
                            className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white"
                        >
                            <option value="">الكل</option>
                            <option value="sent">تم الإرسال</option>
                            <option value="failed">فشل الإرسال</option>
                            <option value="processing">قيد المعالجة</option>
                            <option value="not_sent">لم يتم الإرسال</option>
                        </select>
                    </div>
                </div>

                <div className="mt-3 flex items-center justify-end gap-2">
                    <button
                        type="button"
                        onClick={resetFilters}
                        className="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition cursor-pointer"
                    >
                        <RotateCcw size={14} />
                        <span>إعادة تعيين</span>
                    </button>
                    <button
                        type="submit"
                        className="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-[#0B1F3A] hover:bg-[#132f54] text-white text-xs font-bold transition cursor-pointer"
                    >
                        <Filter size={14} />
                        <span>تطبيق الفلترة</span>
                    </button>
                </div>
            </form>

            {/* Logs Table */}
            <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 shadow-2xs overflow-hidden">
                {rows.length === 0 ? (
                    <div className="py-16 px-6 text-center">
                        <div className="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-500 flex items-center justify-center mx-auto mb-3">
                            <Inbox size={24} />
                        </div>
                        <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                            لا توجد سجلات إرسال مطابقة
                        </h3>
                        <p className="text-xs text-slate-600 dark:text-slate-400 mt-1">
                            ستظهر هنا جميع محاولات توليد وإرسال التقارير البريدية مع تفاصيل الحالة والأخطاء.
                        </p>
                    </div>
                ) : (
                    <>
                        <div className="overflow-x-auto">
                            <table className="w-full text-right border-collapse">
                                <thead className="bg-slate-50 dark:bg-slate-800/70 sticky top-0 z-10 border-b border-slate-200 dark:border-slate-700">
                                    <tr className="text-xs font-bold text-slate-700 dark:text-slate-200">
                                        <th className="py-3 px-4 whitespace-nowrap">رقم العملية</th>
                                        <th className="py-3 px-4 whitespace-nowrap">اسم التقرير</th>
                                        <th className="py-3 px-4 whitespace-nowrap">نوع التقرير</th>
                                        <th className="py-3 px-4 whitespace-nowrap">تاريخ إنشاء الملف</th>
                                        <th className="py-3 px-4 whitespace-nowrap">تاريخ محاولة الإرسال</th>
                                        <th className="py-3 px-4 whitespace-nowrap">المستلم</th>
                                        <th className="py-3 px-4 whitespace-nowrap">صيغة الملف</th>
                                        <th className="py-3 px-4 whitespace-nowrap">حالة الإرسال</th>
                                        <th className="py-3 px-4 whitespace-nowrap">تفاصيل الخطأ عند الفشل</th>
                                        <th className="py-3 px-4 whitespace-nowrap text-center">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                                    {rows.map((log) => (
                                        <tr key={log.id} className="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                                            <td className="py-3 px-4 font-bold whitespace-nowrap">#{log.id}</td>
                                            <td className="py-3 px-4 font-bold text-slate-900 dark:text-white whitespace-nowrap">
                                                {log.report_name}
                                            </td>
                                            <td className="py-3 px-4 whitespace-nowrap">{log.report_type_label}</td>
                                            <td className="py-3 px-4 whitespace-nowrap">{log.generated_at || '—'}</td>
                                            <td className="py-3 px-4 whitespace-nowrap">{log.attempted_at || '—'}</td>
                                            <td className="py-3 px-4 whitespace-nowrap">{log.recipient}</td>
                                            <td className="py-3 px-4 uppercase whitespace-nowrap">{log.file_format}</td>
                                            <td className="py-3 px-4 whitespace-nowrap">
                                                <DeliveryStatusBadge status={log.status} />
                                            </td>
                                            <td className="py-3 px-4 max-w-xs truncate text-xs text-rose-700 dark:text-rose-400">
                                                {log.status === 'failed' ? log.error_message || 'خطأ غير محدد' : '—'}
                                            </td>
                                            <td className="py-3 px-4 whitespace-nowrap">
                                                <div className="flex items-center justify-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        onClick={() => setSelectedLog(log)}
                                                        title="عرض التفاصيل"
                                                        className="p-2 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 cursor-pointer"
                                                    >
                                                        <Eye size={14} />
                                                    </button>
                                                    {backendReady && log.status === 'failed' && (
                                                        <button
                                                            type="button"
                                                            onClick={() => router.post(`/email-reports/logs/${log.id}/retry`)}
                                                            title="إعادة المحاولة"
                                                            className="p-2 rounded-lg bg-orange-50 hover:bg-orange-100 text-[#FF6A00] cursor-pointer"
                                                        >
                                                            <RefreshCw size={14} />
                                                        </button>
                                                    )}
                                                    {log.download_url && (
                                                        <a
                                                            href={log.download_url}
                                                            title="تنزيل الملف"
                                                            className="p-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700"
                                                        >
                                                            <Download size={14} />
                                                        </a>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <Pagination data={logs} />
                    </>
                )}
            </div>

            <ModalShell
                open={Boolean(selectedLog)}
                onClose={() => setSelectedLog(null)}
                title={selectedLog ? `تفاصيل العملية #${selectedLog.id}` : ''}
                maxWidth="max-w-lg"
            >
                {selectedLog && (
                    <div className="space-y-3 text-sm">
                        <div>
                            <span className="font-bold text-slate-600">التقرير: </span>
                            <span className="font-bold text-slate-900 dark:text-white">{selectedLog.report_name}</span>
                        </div>
                        <div>
                            <span className="font-bold text-slate-600">المستلم: </span>
                            <span>{selectedLog.recipient}</span>
                        </div>
                        <div>
                            <span className="font-bold text-slate-600">الحالة: </span>
                            <DeliveryStatusBadge status={selectedLog.status} />
                        </div>
                        {selectedLog.error_message && (
                            <div className="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-mono">
                                {selectedLog.error_message}
                            </div>
                        )}
                    </div>
                )}
            </ModalShell>
        </AppLayout>
    );
}
