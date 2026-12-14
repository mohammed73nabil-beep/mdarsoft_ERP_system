import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import ModalShell from '@/Components/Sales/ModalShell';
import Pagination from '@/Components/Sales/Pagination';
import EmailReportsTabs from '@/Components/EmailReports/EmailReportsTabs';
import { ScheduleStatusBadge } from '@/Components/EmailReports/EmailReportStatusBadge';
import {
    CalendarClock,
    Plus,
    Search,
    Filter,
    Eye,
    Pencil,
    Send,
    Power,
    Trash2,
    RotateCcw,
    Inbox,
} from 'lucide-react';

const FREQUENCY_LABELS = {
    daily: 'يومي',
    weekly: 'أسبوعي',
    monthly: 'شهري',
};

export default function EmailReportsScheduled({
    reports = { data: [] },
    filters = {},
    reportTypes = [],
    branches = [],
    can = {},
}) {
    const { props } = usePage();
    const flashError = props?.flash?.error;
    const flashSuccess = props?.flash?.success;

    const [localFilters, setLocalFilters] = useState({
        search: filters.search || '',
        report_type: filters.report_type || '',
        branch_id: filters.branch_id || '',
        status: filters.status || '',
        frequency: filters.frequency || '',
    });

    const [confirmModal, setConfirmModal] = useState({
        open: false,
        type: null, // 'send_now' | 'toggle' | 'delete'
        report: null,
        processing: false,
    });

    const applyFilters = (e) => {
        e?.preventDefault();
        router.get('/email-reports/scheduled', localFilters, {
            preserveState: true,
            replace: true,
        });
    };

    const resetFilters = () => {
        const empty = { search: '', report_type: '', branch_id: '', status: '', frequency: '' };
        setLocalFilters(empty);
        router.get('/email-reports/scheduled', empty, {
            preserveState: true,
            replace: true,
        });
    };

    const openConfirm = (type, report) => {
        setConfirmModal({ open: true, type, report, processing: false });
    };

    const closeConfirm = () => {
        if (confirmModal.processing) return;
        setConfirmModal({ open: false, type: null, report: null, processing: false });
    };

    const executeConfirmedAction = () => {
        if (!confirmModal.report) return;
        setConfirmModal((prev) => ({ ...prev, processing: true }));

        const id = confirmModal.report.id;
        const options = {
            preserveScroll: true,
            onFinish: () => setConfirmModal({ open: false, type: null, report: null, processing: false }),
        };

        if (confirmModal.type === 'send_now') {
            router.post(`/email-reports/${id}/send-now`, {}, options);
        } else if (confirmModal.type === 'toggle') {
            router.patch(`/email-reports/${id}/toggle`, {}, options);
        } else if (confirmModal.type === 'delete') {
            router.delete(`/email-reports/${id}`, options);
        }
    };

    const rows = reports?.data || [];

    return (
        <AppLayout title="التقارير البريدية المجدولة">
            <Head title="التقارير البريدية المجدولة" />

            <PageHeader
                title="قائمة التقارير المجدولة"
                icon={CalendarClock}
                breadcrumb="التقارير المجدولة"
                homeHref="/email-reports"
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

            {/* Filters */}
            <form
                onSubmit={applyFilters}
                className="mb-6 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs"
            >
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            البحث باسم التقرير
                        </label>
                        <div className="relative">
                            <Search size={15} className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400" />
                            <input
                                type="text"
                                value={localFilters.search}
                                onChange={(e) => setLocalFilters({ ...localFilters, search: e.target.value })}
                                placeholder="ابحث باسم التقرير..."
                                className="w-full h-10 pr-9 pl-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                            />
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            نوع التقرير
                        </label>
                        <select
                            value={localFilters.report_type}
                            onChange={(e) => setLocalFilters({ ...localFilters, report_type: e.target.value })}
                            className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                        >
                            <option value="">الكل</option>
                            {reportTypes.map((rt) => (
                                <option key={rt.key} value={rt.key}>
                                    {rt.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            الفرع
                        </label>
                        <select
                            value={localFilters.branch_id}
                            onChange={(e) => setLocalFilters({ ...localFilters, branch_id: e.target.value })}
                            className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                        >
                            <option value="">جميع الفروع</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {b.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            حالة التقرير
                        </label>
                        <select
                            value={localFilters.status}
                            onChange={(e) => setLocalFilters({ ...localFilters, status: e.target.value })}
                            className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                        >
                            <option value="">الكل</option>
                            <option value="active">مفعّل</option>
                            <option value="paused">متوقف</option>
                        </select>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            دورية الإرسال
                        </label>
                        <select
                            value={localFilters.frequency}
                            onChange={(e) => setLocalFilters({ ...localFilters, frequency: e.target.value })}
                            className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                        >
                            <option value="">الكل</option>
                            <option value="daily">يومي</option>
                            <option value="weekly">أسبوعي</option>
                            <option value="monthly">شهري</option>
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

            {/* Table */}
            <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 shadow-2xs overflow-hidden">
                {rows.length === 0 ? (
                    <div className="py-16 px-6 text-center">
                        <div className="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-500 flex items-center justify-center mx-auto mb-3">
                            <Inbox size={24} />
                        </div>
                        <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                            لا توجد تقارير مجدولة حالياً
                        </h3>
                        <p className="text-xs text-slate-600 dark:text-slate-400 mt-1 max-w-md mx-auto">
                            ابدأ بإنشاء تقرير بريدي مجدول لتحديد نوع التقرير، الفرع، المستلمين، ومواعيد الإرسال التلقائي.
                        </p>
                        {can.create && (
                            <Link
                                href="/email-reports/create"
                                className="mt-4 inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-[#FF6A00] hover:bg-[#e55f00] text-white text-xs font-bold transition"
                            >
                                <Plus size={16} />
                                <span>إنشاء تقرير مجدول</span>
                            </Link>
                        )}
                    </div>
                ) : (
                    <>
                        <div className="overflow-x-auto">
                            <table className="w-full text-right border-collapse">
                                <thead className="bg-slate-50 dark:bg-slate-800/70 sticky top-0 z-10 border-b border-slate-200 dark:border-slate-700">
                                    <tr className="text-xs font-bold text-slate-700 dark:text-slate-200">
                                        <th className="py-3 px-4 whitespace-nowrap">اسم التقرير</th>
                                        <th className="py-3 px-4 whitespace-nowrap">نوع التقرير</th>
                                        <th className="py-3 px-4 whitespace-nowrap">دورية الإرسال</th>
                                        <th className="py-3 px-4 whitespace-nowrap">وقت الإرسال</th>
                                        <th className="py-3 px-4 whitespace-nowrap">الفرع</th>
                                        <th className="py-3 px-4 whitespace-nowrap">عدد المستلمين</th>
                                        <th className="py-3 px-4 whitespace-nowrap">آخر إرسال</th>
                                        <th className="py-3 px-4 whitespace-nowrap">الإرسال القادم</th>
                                        <th className="py-3 px-4 whitespace-nowrap">الحالة</th>
                                        <th className="py-3 px-4 whitespace-nowrap text-center">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                                    {rows.map((report) => (
                                        <tr key={report.id} className="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                                            <td className="py-3 px-4 font-bold text-slate-900 dark:text-white whitespace-nowrap">
                                                {report.name}
                                            </td>
                                            <td className="py-3 px-4 text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                                {report.report_type_label}
                                            </td>
                                            <td className="py-3 px-4 text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                                {FREQUENCY_LABELS[report.frequency] || report.frequency}
                                            </td>
                                            <td className="py-3 px-4 text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                                {report.send_time}
                                            </td>
                                            <td className="py-3 px-4 text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                                {report.branch_name || 'جميع الفروع'}
                                            </td>
                                            <td className="py-3 px-4 text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                                {report.recipients_count ?? 0}
                                            </td>
                                            <td className="py-3 px-4 text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                                {report.last_sent_at || '—'}
                                            </td>
                                            <td className="py-3 px-4 text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                                {report.next_send_at || '—'}
                                            </td>
                                            <td className="py-3 px-4 whitespace-nowrap">
                                                <ScheduleStatusBadge status={report.status} />
                                            </td>
                                            <td className="py-3 px-4 whitespace-nowrap">
                                                <div className="flex items-center justify-center gap-1.5">
                                                    <Link
                                                        href={`/email-reports/${report.id}`}
                                                        title="عرض التفاصيل"
                                                        className="p-2 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition"
                                                    >
                                                        <Eye size={14} />
                                                    </Link>
                                                    {can.edit && (
                                                        <Link
                                                            href={`/email-reports/${report.id}/edit`}
                                                            title="تعديل"
                                                            className="p-2 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition"
                                                        >
                                                            <Pencil size={14} />
                                                        </Link>
                                                    )}
                                                    {can.send && (
                                                        <button
                                                            type="button"
                                                            onClick={() => openConfirm('send_now', report)}
                                                            title="إرسال الآن"
                                                            className="p-2 rounded-lg bg-orange-50 hover:bg-orange-100 text-[#FF6A00] transition cursor-pointer"
                                                        >
                                                            <Send size={14} />
                                                        </button>
                                                    )}
                                                    {can.edit && (
                                                        <button
                                                            type="button"
                                                            onClick={() => openConfirm('toggle', report)}
                                                            title={report.status === 'active' ? 'إيقاف' : 'تفعيل'}
                                                            className="p-2 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition cursor-pointer"
                                                        >
                                                            <Power size={14} />
                                                        </button>
                                                    )}
                                                    {can.delete && (
                                                        <button
                                                            type="button"
                                                            onClick={() => openConfirm('delete', report)}
                                                            title="حذف"
                                                            className="p-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 transition cursor-pointer"
                                                        >
                                                            <Trash2 size={14} />
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <Pagination data={reports} />
                    </>
                )}
            </div>

            {/* Confirmation Modal */}
            <ModalShell
                open={confirmModal.open}
                onClose={closeConfirm}
                title={
                    confirmModal.type === 'send_now'
                        ? 'تأكيد الإرسال الفوري'
                        : confirmModal.type === 'toggle'
                        ? confirmModal.report?.status === 'active'
                            ? 'تأكيد إيقاف التقرير'
                            : 'تأكيد تفعيل التقرير'
                        : 'تأكيد حذف التقرير'
                }
                maxWidth="max-w-md"
            >
                <div className="space-y-4">
                    <p className="text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
                        {confirmModal.type === 'send_now' &&
                            `هل أنت متأكد من إرسال التقرير "${confirmModal.report?.name}" فوراً إلى قائمة المستلمين؟`}
                        {confirmModal.type === 'toggle' &&
                            (confirmModal.report?.status === 'active'
                                ? `هل تريد إيقاف جدولة التقرير "${confirmModal.report?.name}" مؤقتاً؟`
                                : `هل تريد تفعيل جدولة التقرير "${confirmModal.report?.name}"؟`)}
                        {confirmModal.type === 'delete' &&
                            `هل أنت متأكد من حذف التقرير المجدول "${confirmModal.report?.name}"؟ لا يمكن التراجع عن هذا الإجراء.`}
                    </p>
                    <div className="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={closeConfirm}
                            disabled={confirmModal.processing}
                            className="h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer"
                        >
                            إلغاء
                        </button>
                        <button
                            type="button"
                            onClick={executeConfirmedAction}
                            disabled={confirmModal.processing}
                            className={`h-10 px-4 rounded-xl text-white text-xs font-bold transition cursor-pointer ${
                                confirmModal.type === 'delete'
                                    ? 'bg-rose-600 hover:bg-rose-700'
                                    : 'bg-[#0B1F3A] hover:bg-[#132f54]'
                            }`}
                        >
                            {confirmModal.processing ? 'جاري التنفيذ...' : 'تأكيد'}
                        </button>
                    </div>
                </div>
            </ModalShell>
        </AppLayout>
    );
}
