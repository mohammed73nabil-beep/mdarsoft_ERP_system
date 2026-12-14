import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import ModalShell from '@/Components/Sales/ModalShell';
import Pagination from '@/Components/Sales/Pagination';
import EmailReportsTabs from '@/Components/EmailReports/EmailReportsTabs';
import { DeliveryStatusBadge, ScheduleStatusBadge } from '@/Components/EmailReports/EmailReportStatusBadge';
import {
    FileText,
    ArrowRight,
    Pencil,
    Send,
    Power,
    History,
    Inbox,
} from 'lucide-react';

export default function EmailReportShow({
    report = null,
    reportId = null,
    logs = { data: [] },
    can = {},
}) {
    const { props } = usePage();
    const flashError = props?.flash?.error;
    const flashSuccess = props?.flash?.success;

    const [activeTab, setActiveTab] = useState('details');
    const [confirmModal, setConfirmModal] = useState({ open: false, type: null, processing: false });

    const executeAction = () => {
        const id = report?.id || reportId;
        setConfirmModal((prev) => ({ ...prev, processing: true }));
        const opts = {
            preserveScroll: true,
            onFinish: () => setConfirmModal({ open: false, type: null, processing: false }),
        };
        if (confirmModal.type === 'send_now') {
            router.post(`/email-reports/${id}/send-now`, {}, opts);
        } else if (confirmModal.type === 'toggle') {
            router.patch(`/email-reports/${id}/toggle`, {}, opts);
        }
    };

    const logRows = logs?.data || [];

    return (
        <AppLayout title="تفاصيل التقرير المجدول">
            <Head title="تفاصيل التقرير المجدول" />

            <PageHeader
                title={report ? report.name : `تفاصيل التقرير #${reportId}`}
                icon={FileText}
                breadcrumb="تفاصيل التقرير"
                homeHref="/email-reports"
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        {report && can.edit && (
                            <Link
                                href={`/email-reports/${report.id}/edit`}
                                className="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-[#0B1F3A] hover:bg-[#132f54] text-white text-xs font-bold transition"
                            >
                                <Pencil size={14} />
                                <span>تعديل التقرير</span>
                            </Link>
                        )}
                        {report && can.send && (
                            <button
                                type="button"
                                onClick={() => setConfirmModal({ open: true, type: 'send_now', processing: false })}
                                className="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-[#FF6A00] hover:bg-[#e55f00] text-white text-xs font-bold transition cursor-pointer"
                            >
                                <Send size={14} />
                                <span>إرسال الآن</span>
                            </button>
                        )}
                        {report && can.edit && (
                            <button
                                type="button"
                                onClick={() => setConfirmModal({ open: true, type: 'toggle', processing: false })}
                                className="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-bold transition cursor-pointer"
                            >
                                <Power size={14} />
                                <span>{report.status === 'active' ? 'إيقاف' : 'تفعيل'}</span>
                            </button>
                        )}
                        <Link
                            href="/email-reports/scheduled"
                            className="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-bold transition"
                        >
                            <ArrowRight size={14} />
                            <span>الرجوع للقائمة</span>
                        </Link>
                    </div>
                }
            />

            <EmailReportsTabs active="scheduled" />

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

            {!report ? (
                <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-12 text-center shadow-2xs">
                    <div className="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-500 flex items-center justify-center mx-auto mb-3">
                        <Inbox size={24} />
                    </div>
                    <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                        لا توجد بيانات لهذا التقرير حالياً
                    </h3>
                    <p className="text-xs text-slate-600 dark:text-slate-400 mt-1">
                        لم يتم العثور على سجل التقرير المطلوب أو أن قاعدة بيانات التقارير البريدية بانتظار التفعيل.
                    </p>
                </div>
            ) : (
                <div className="space-y-6">
                    {/* Sub-tabs */}
                    <div className="flex items-center gap-2 border-b border-slate-200 dark:border-slate-800 pb-2">
                        <button
                            type="button"
                            onClick={() => setActiveTab('details')}
                            className={`inline-flex items-center gap-1.5 h-9 px-4 rounded-xl text-xs font-bold transition cursor-pointer ${
                                activeTab === 'details'
                                    ? 'bg-[#0B1F3A] text-white'
                                    : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                            }`}
                        >
                            <FileText size={14} />
                            <span>بيانات التقرير</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveTab('logs')}
                            className={`inline-flex items-center gap-1.5 h-9 px-4 rounded-xl text-xs font-bold transition cursor-pointer ${
                                activeTab === 'logs'
                                    ? 'bg-[#0B1F3A] text-white'
                                    : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                            }`}
                        >
                            <History size={14} />
                            <span>سجل عمليات هذا التقرير</span>
                        </button>
                    </div>

                    {activeTab === 'details' ? (
                        <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-6 shadow-2xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                            <div>
                                <div className="text-xs font-semibold text-slate-500">اسم التقرير</div>
                                <div className="mt-1 text-sm font-bold text-slate-900 dark:text-white">{report.name}</div>
                            </div>
                            <div>
                                <div className="text-xs font-semibold text-slate-500">الحالة</div>
                                <div className="mt-1">
                                    <ScheduleStatusBadge status={report.status} />
                                </div>
                            </div>
                            <div>
                                <div className="text-xs font-semibold text-slate-500">نوع التقرير</div>
                                <div className="mt-1 text-sm font-bold text-slate-900 dark:text-white">{report.report_type_label}</div>
                            </div>
                            <div>
                                <div className="text-xs font-semibold text-slate-500">نطاق البيانات</div>
                                <div className="mt-1 text-sm font-bold text-slate-900 dark:text-white">{report.data_scope_label || '—'}</div>
                            </div>
                            <div>
                                <div className="text-xs font-semibold text-slate-500">الفرع</div>
                                <div className="mt-1 text-sm font-bold text-slate-900 dark:text-white">{report.branch_name || 'جميع الفروع'}</div>
                            </div>
                            <div>
                                <div className="text-xs font-semibold text-slate-500">دورية الإرسال</div>
                                <div className="mt-1 text-sm font-bold text-slate-900 dark:text-white">{report.frequency_label}</div>
                            </div>
                            <div>
                                <div className="text-xs font-semibold text-slate-500">وقت الإرسال</div>
                                <div className="mt-1 text-sm font-bold text-slate-900 dark:text-white">{report.send_time}</div>
                            </div>
                            <div>
                                <div className="text-xs font-semibold text-slate-500">صيغة الملف</div>
                                <div className="mt-1 text-sm font-bold text-slate-900 dark:text-white uppercase">{report.file_format}</div>
                            </div>
                            <div>
                                <div className="text-xs font-semibold text-slate-500">آخر إرسال / الإرسال القادم</div>
                                <div className="mt-1 text-sm font-bold text-slate-900 dark:text-white">
                                    {report.last_sent_at || '—'} / {report.next_send_at || '—'}
                                </div>
                            </div>
                            <div>
                                <div className="text-xs font-semibold text-slate-500">تاريخ الإنشاء وآخر تعديل</div>
                                <div className="mt-1 text-sm font-bold text-slate-900 dark:text-white">
                                    {report.created_at} — {report.updated_at}
                                </div>
                            </div>
                            <div className="sm:col-span-2">
                                <div className="text-xs font-semibold text-slate-500 mb-1.5">المستلمون</div>
                                <div className="flex flex-wrap gap-2">
                                    {(report.recipients || []).map((email) => (
                                        <span
                                            key={email}
                                            className="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-slate-200"
                                        >
                                            {email}
                                        </span>
                                    ))}
                                </div>
                            </div>
                        </div>
                    ) : (
                        <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 shadow-2xs overflow-hidden">
                            {logRows.length === 0 ? (
                                <div className="py-12 text-center text-sm text-slate-600 dark:text-slate-400">
                                    لا توجد عمليات إرسال مسجلة لهذا التقرير.
                                </div>
                            ) : (
                                <>
                                    <div className="overflow-x-auto">
                                        <table className="w-full text-right border-collapse">
                                            <thead className="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-700">
                                                <tr className="text-xs font-bold text-slate-700 dark:text-slate-200">
                                                    <th className="py-3 px-4">رقم العملية</th>
                                                    <th className="py-3 px-4">تاريخ التوليد</th>
                                                    <th className="py-3 px-4">تاريخ الإرسال</th>
                                                    <th className="py-3 px-4">المستلم</th>
                                                    <th className="py-3 px-4">الحالة</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                                                {logRows.map((log) => (
                                                    <tr key={log.id}>
                                                        <td className="py-3 px-4 font-bold">#{log.id}</td>
                                                        <td className="py-3 px-4">{log.generated_at || '—'}</td>
                                                        <td className="py-3 px-4">{log.sent_at || '—'}</td>
                                                        <td className="py-3 px-4">{log.recipient}</td>
                                                        <td className="py-3 px-4">
                                                            <DeliveryStatusBadge status={log.status} />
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
                    )}
                </div>
            )}

            <ModalShell
                open={confirmModal.open}
                onClose={() => !confirmModal.processing && setConfirmModal({ open: false, type: null, processing: false })}
                title={confirmModal.type === 'send_now' ? 'تأكيد الإرسال الفوري' : 'تأكيد تغيير الحالة'}
                maxWidth="max-w-md"
            >
                <div className="space-y-4">
                    <p className="text-sm text-slate-700 dark:text-slate-300">
                        {confirmModal.type === 'send_now'
                            ? 'هل أنت متأكد من إرسال هذا التقرير الآن؟'
                            : 'هل أنت متأكد من تغيير حالة تفعيل هذا التقرير؟'}
                    </p>
                    <div className="flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={() => setConfirmModal({ open: false, type: null, processing: false })}
                            className="h-10 px-4 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer"
                        >
                            إلغاء
                        </button>
                        <button
                            type="button"
                            onClick={executeAction}
                            disabled={confirmModal.processing}
                            className="h-10 px-4 rounded-xl bg-[#0B1F3A] text-white text-xs font-bold cursor-pointer"
                        >
                            تأكيد
                        </button>
                    </div>
                </div>
            </ModalShell>
        </AppLayout>
    );
}
