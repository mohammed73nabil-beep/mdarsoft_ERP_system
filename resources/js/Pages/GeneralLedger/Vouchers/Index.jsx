import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import ModalShell from '@/Components/Sales/ModalShell';
import {
    FileText,
    ArrowDownLeft,
    ArrowUpRight,
    Search,
    Eye,
    Edit3,
    Trash2,
    Printer,
    RotateCcw,
    CheckCircle2,
    AlertCircle,
    X,
} from 'lucide-react';

function formatAmount(val) {
    const num = Number(val || 0);
    return (
        num.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

const STATUS_BADGES = {
    draft: 'bg-amber-50 text-amber-700 border-amber-200',
    posted: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    cancelled: 'bg-red-50 text-red-700 border-red-200',
};

const STATUS_LABELS = {
    draft: 'مسودة',
    posted: 'مرحّل',
    cancelled: 'ملغي',
};

export default function VouchersIndex({
    vouchers = { data: [], links: [] },
    treasuries = [],
    branches = [],
    summary = {},
    filters = {},
    can = {},
}) {
    const { props } = usePage();
    const flashSuccess = props?.flash?.success;
    const flashError = props?.errors?.error || props?.flash?.error;

    const [localFilters, setLocalFilters] = useState({
        type: filters.type || 'all',
        treasury_id: filters.treasury_id || '',
        status: filters.status || 'all',
        date_from: filters.date_from || '',
        date_to: filters.date_to || '',
        search: filters.search || '',
        branch_id: filters.branch_id || '',
        per_page: filters.per_page || 15,
    });

    const [confirmAction, setConfirmAction] = useState(null); // { mode: 'delete'|'cancel', voucher }

    const applyFilters = (overrides = {}) => {
        const next = { ...localFilters, ...overrides };
        setLocalFilters(next);
        router.get('/general-ledger/vouchers', next, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const clearFilters = () => {
        const empty = {
            type: 'all',
            treasury_id: '',
            status: 'all',
            date_from: '',
            date_to: '',
            search: '',
            branch_id: '',
            per_page: 15,
        };
        setLocalFilters(empty);
        router.get('/general-ledger/vouchers', empty, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const executeConfirm = () => {
        if (!confirmAction) return;
        const { mode, voucher } = confirmAction;
        if (mode === 'delete') {
            router.delete(`/general-ledger/vouchers/${voucher.id}`, {
                preserveScroll: true,
                onSuccess: () => setConfirmAction(null),
            });
        } else {
            router.post(`/general-ledger/vouchers/${voucher.id}/cancel`, {}, {
                preserveScroll: true,
                onSuccess: () => setConfirmAction(null),
            });
        }
    };

    const rows = vouchers?.data || [];

    return (
        <AppLayout title="السندات المالية">
            <Head title="السندات المالية" />

            <div className="space-y-6">
                <PageHeader
                    title="عرض السندات النقدية"
                    subtitle="إدارة سندات القبض والصرف النقدية والبنكية المرتبطة بالقيود المحاسبية"
                    icon={FileText}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            {can.create_receipt && (
                                <Link
                                    href="/general-ledger/vouchers/receipt/create"
                                    className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs transition"
                                >
                                    <ArrowDownLeft size={16} />
                                    <span>إنشاء سند استلام نقدي</span>
                                </Link>
                            )}
                            {can.create_payment && (
                                <Link
                                    href="/general-ledger/vouchers/payment/create"
                                    className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#1E6CB6] hover:bg-[#15528A] text-white text-sm font-bold shadow-xs transition"
                                >
                                    <ArrowUpRight size={16} />
                                    <span>إنشاء سند صرف نقدي</span>
                                </Link>
                            )}
                        </div>
                    }
                />

                {flashSuccess && (
                    <div className="flex items-center gap-2 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold">
                        <CheckCircle2 size={18} />
                        <span>{flashSuccess}</span>
                    </div>
                )}

                {flashError && (
                    <div className="flex items-center gap-2 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-bold">
                        <AlertCircle size={18} />
                        <span>{flashError}</span>
                    </div>
                )}

                {/* بطاقات الملخص */}
                <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <span className="text-sm font-bold text-slate-500">إجمالي المقبوضات (استلام)</span>
                        <p className="text-2xl font-black text-emerald-600 mt-1 tabular-nums">
                            {formatAmount(summary.total_receipts)}
                        </p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <span className="text-sm font-bold text-slate-500">إجمالي المدفوعات (صرف)</span>
                        <p className="text-2xl font-black text-orange-600 mt-1 tabular-nums">
                            {formatAmount(summary.total_payments)}
                        </p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <span className="text-sm font-bold text-slate-500">الرصيد الناتج ضمن الفلاتر</span>
                        <p className={`text-2xl font-black mt-1 tabular-nums ${(summary.net_balance ?? 0) >= 0 ? 'text-[#1E6CB6]' : 'text-red-600'}`}>
                            {formatAmount(summary.net_balance)}
                        </p>
                    </div>
                </div>

                {/* الفلاتر */}
                <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                        <div>
                            <label className="block text-sm font-bold text-slate-600 mb-1">نوع السند</label>
                            <select
                                value={localFilters.type}
                                onChange={(e) => setLocalFilters({ ...localFilters, type: e.target.value })}
                                className="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700"
                            >
                                <option value="all">جميع الأنواع</option>
                                <option value="receipt">سند استلام</option>
                                <option value="payment">سند صرف</option>
                            </select>
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-600 mb-1">الخزينة</label>
                            <select
                                value={localFilters.treasury_id}
                                onChange={(e) => setLocalFilters({ ...localFilters, treasury_id: e.target.value })}
                                className="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700"
                            >
                                <option value="">جميع الخزائن</option>
                                {treasuries.map((t) => (
                                    <option key={t.id} value={t.id}>{t.name}</option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-600 mb-1">من تاريخ</label>
                            <input
                                type="date"
                                value={localFilters.date_from}
                                onChange={(e) => setLocalFilters({ ...localFilters, date_from: e.target.value })}
                                className="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-700"
                            />
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-600 mb-1">إلى تاريخ</label>
                            <input
                                type="date"
                                value={localFilters.date_to}
                                onChange={(e) => setLocalFilters({ ...localFilters, date_to: e.target.value })}
                                className="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-700"
                            />
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-600 mb-1">الحالة</label>
                            <select
                                value={localFilters.status}
                                onChange={(e) => setLocalFilters({ ...localFilters, status: e.target.value })}
                                className="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700"
                            >
                                <option value="all">جميع الحالات</option>
                                <option value="posted">مرحّل</option>
                                <option value="draft">مسودة</option>
                                <option value="cancelled">ملغي</option>
                            </select>
                        </div>

                        {can.view_all_branches && (
                            <div>
                                <label className="block text-sm font-bold text-slate-600 mb-1">الفرع</label>
                                <select
                                    value={localFilters.branch_id}
                                    onChange={(e) => setLocalFilters({ ...localFilters, branch_id: e.target.value })}
                                    className="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700"
                                >
                                    <option value="">جميع الفروع</option>
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                            </div>
                        )}
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                        <div className="relative flex-1 min-w-[220px]">
                            <Search className="absolute right-3 top-2.5 text-slate-400" size={16} />
                            <input
                                type="text"
                                value={localFilters.search}
                                onChange={(e) => setLocalFilters({ ...localFilters, search: e.target.value })}
                                onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                                placeholder="بحث برقم السند، الحساب المقابل، الجهة، المرجع، أو البيان..."
                                className="w-full pr-9 pl-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800"
                            />
                        </div>

                        <div className="flex items-center gap-2">
                            <select
                                value={localFilters.per_page}
                                onChange={(e) => applyFilters({ per_page: Number(e.target.value) })}
                                className="px-3 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700"
                            >
                                {[10, 15, 25, 50, 100].map((n) => (
                                    <option key={n} value={n}>عرض {n}</option>
                                ))}
                            </select>
                            <button
                                type="button"
                                onClick={() => applyFilters()}
                                className="px-4 py-2 rounded-xl bg-[#1E6CB6] hover:bg-[#15528A] text-white text-sm font-bold cursor-pointer"
                            >
                                عرض
                            </button>
                            <button
                                type="button"
                                onClick={clearFilters}
                                className="p-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 cursor-pointer"
                                title="مسح الفلاتر"
                            >
                                <X size={16} />
                            </button>
                        </div>
                    </div>
                </div>

                {/* الجدول */}
                <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse">
                            <thead>
                                <tr className="bg-slate-50 border-b border-slate-200 text-sm font-extrabold text-slate-700">
                                    <th className="py-3.5 px-3">#</th>
                                    <th className="py-3.5 px-3">رقم السند</th>
                                    <th className="py-3.5 px-3">نوع السند</th>
                                    <th className="py-3.5 px-3">تاريخ السند</th>
                                    <th className="py-3.5 px-3">الخزينة / البنك</th>
                                    <th className="py-3.5 px-3">اسم الحساب المقابل</th>
                                    <th className="py-3.5 px-3">استلام</th>
                                    <th className="py-3.5 px-3">صرف</th>
                                    <th className="py-3.5 px-3">الملاحظات</th>
                                    <th className="py-3.5 px-3 text-center">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 text-sm">
                                {rows.length === 0 ? (
                                    <tr>
                                        <td colSpan={10} className="py-10 text-center text-slate-500 font-semibold">
                                            لا توجد سندات مطابقة للفلاتر المحددة.
                                        </td>
                                    </tr>
                                ) : (
                                    rows.map((row, idx) => {
                                        const isReceipt = row.type === 'receipt';
                                        const sourceName = row.treasury?.name
                                            || (row.bank_account ? `${row.bank_account.bank_name}` : row.payment_method?.name)
                                            || '—';
                                        const contraLabel = row.contra_account
                                            ? `${row.contra_account.code} - ${row.contra_account.name_ar || row.contra_account.name}`
                                            : '—';

                                        return (
                                            <tr key={row.id} className="hover:bg-slate-50/70 transition">
                                                <td className="py-3 px-3 font-bold text-slate-500 tabular-nums">
                                                    {((vouchers.current_page || 1) - 1) * (vouchers.per_page || 15) + idx + 1}
                                                </td>
                                                <td className="py-3 px-3">
                                                    <div className="flex flex-col gap-1">
                                                        <Link
                                                            href={`/general-ledger/vouchers/${row.id}`}
                                                            className="font-mono font-extrabold text-[#1E6CB6] hover:underline"
                                                        >
                                                            {row.voucher_number}
                                                        </Link>
                                                        <span className={`inline-flex w-fit px-2 py-0.5 rounded border text-xs font-bold ${STATUS_BADGES[row.status] || ''}`}>
                                                            {STATUS_LABELS[row.status] || row.status}
                                                        </span>
                                                    </div>
                                                </td>
                                                <td className="py-3 px-3">
                                                    <span className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-sm font-bold ${
                                                        isReceipt
                                                            ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                            : 'bg-orange-50 text-orange-700 border border-orange-200'
                                                    }`}>
                                                        {isReceipt ? <ArrowDownLeft size={14} /> : <ArrowUpRight size={14} />}
                                                        {isReceipt ? 'سند استلام' : 'سند صرف'}
                                                    </span>
                                                </td>
                                                <td className="py-3 px-3 font-semibold text-slate-700 tabular-nums">
                                                    {String(row.date).slice(0, 10)}
                                                </td>
                                                <td className="py-3 px-3 font-semibold text-slate-800">{sourceName}</td>
                                                <td className="py-3 px-3">
                                                    <div className="font-semibold text-slate-800">{contraLabel}</div>
                                                    {row.contact && (
                                                        <div className="text-sm text-slate-500">{row.contact.name}</div>
                                                    )}
                                                </td>
                                                <td className="py-3 px-3 font-bold text-emerald-700 tabular-nums">
                                                    {isReceipt ? formatAmount(row.amount) : '0.00 ر.س'}
                                                </td>
                                                <td className="py-3 px-3 font-bold text-orange-700 tabular-nums">
                                                    {!isReceipt ? formatAmount(row.amount) : '0.00 ر.س'}
                                                </td>
                                                <td className="py-3 px-3 text-slate-600 max-w-[200px] truncate">
                                                    {row.description || '—'}
                                                </td>
                                                <td className="py-3 px-3">
                                                    <div className="flex items-center justify-center gap-1">
                                                        <Link
                                                            href={`/general-ledger/vouchers/${row.id}`}
                                                            className="p-2 rounded-lg text-slate-600 hover:bg-slate-100"
                                                            title="عرض"
                                                        >
                                                            <Eye size={16} />
                                                        </Link>
                                                        {can.edit && row.status === 'draft' && (
                                                            <Link
                                                                href={`/general-ledger/vouchers/${row.id}/edit`}
                                                                className="p-2 rounded-lg text-blue-600 hover:bg-blue-50"
                                                                title="تعديل المسودة"
                                                            >
                                                                <Edit3 size={16} />
                                                            </Link>
                                                        )}
                                                        {can.delete && row.status === 'draft' && (
                                                            <button
                                                                type="button"
                                                                onClick={() => setConfirmAction({ mode: 'delete', voucher: row })}
                                                                className="p-2 rounded-lg text-red-600 hover:bg-red-50 cursor-pointer"
                                                                title="حذف المسودة"
                                                            >
                                                                <Trash2 size={16} />
                                                            </button>
                                                        )}
                                                        {can.delete && row.status === 'posted' && (
                                                            <button
                                                                type="button"
                                                                onClick={() => setConfirmAction({ mode: 'cancel', voucher: row })}
                                                                className="p-2 rounded-lg text-amber-600 hover:bg-amber-50 cursor-pointer"
                                                                title="إلغاء بعكس القيد"
                                                            >
                                                                <RotateCcw size={16} />
                                                            </button>
                                                        )}
                                                        {can.print && (
                                                            <Link
                                                                href={`/general-ledger/vouchers/${row.id}/print`}
                                                                className="p-2 rounded-lg text-[#1E6CB6] hover:bg-blue-50"
                                                                title="طباعة"
                                                            >
                                                                <Printer size={16} />
                                                            </Link>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                            <tfoot>
                                <tr className="bg-slate-50 border-t-2 border-slate-200 font-extrabold text-sm">
                                    <td colSpan={6} className="py-3 px-3 text-slate-800">
                                        الإجمالي ضمن الفلاتر (الرصيد: {formatAmount(summary.net_balance)})
                                    </td>
                                    <td className="py-3 px-3 text-emerald-700 tabular-nums">{formatAmount(summary.total_receipts)}</td>
                                    <td className="py-3 px-3 text-orange-700 tabular-nums">{formatAmount(summary.total_payments)}</td>
                                    <td colSpan={2} />
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    {/* الترقيم */}
                    {vouchers?.links && vouchers.links.length > 3 && (
                        <div className="px-4 py-3 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span className="text-slate-600 font-semibold">
                                عرض {vouchers.from || 0} إلى {vouchers.to || 0} من أصل {vouchers.total || 0}
                            </span>
                            <div className="flex flex-wrap gap-1">
                                {vouchers.links.map((link, idx) => (
                                    <button
                                        key={idx}
                                        type="button"
                                        disabled={!link.url}
                                        onClick={() => link.url && router.visit(link.url, { preserveState: true })}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                        className={`px-3 py-1.5 rounded-lg border text-sm font-bold ${
                                            link.active
                                                ? 'bg-[#1E6CB6] text-white border-[#1E6CB6]'
                                                : link.url
                                                ? 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 cursor-pointer'
                                                : 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed'
                                        }`}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </div>
            </div>

            <ModalShell
                open={Boolean(confirmAction)}
                onClose={() => setConfirmAction(null)}
                title={confirmAction?.mode === 'delete' ? 'تأكيد حذف مسودة السند' : 'تأكيد إلغاء السند وعكس القيد'}
            >
                <div className="space-y-4">
                    <p className="text-sm text-slate-700 font-semibold leading-relaxed">
                        {confirmAction?.mode === 'delete'
                            ? `هل أنت متأكد من حذف مسودة السند رقم ${confirmAction?.voucher?.voucher_number}؟`
                            : `سيتم إلغاء السند المرحّل رقم ${confirmAction?.voucher?.voucher_number} عبر إنشاء قيد عكسي متوازن في دفتر اليومية دون حذف القيد الأصلي. هل تريد المتابعة؟`}
                    </p>
                    <div className="flex items-center justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            onClick={() => setConfirmAction(null)}
                            className="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-sm font-bold cursor-pointer"
                        >
                            تراجع
                        </button>
                        <button
                            type="button"
                            onClick={executeConfirm}
                            className={`px-5 py-2 rounded-xl text-white text-sm font-bold cursor-pointer ${
                                confirmAction?.mode === 'delete' ? 'bg-red-600 hover:bg-red-700' : 'bg-amber-600 hover:bg-amber-700'
                            }`}
                        >
                            {confirmAction?.mode === 'delete' ? 'تأكيد الحذف' : 'تأكيد الإلغاء والعكس'}
                        </button>
                    </div>
                </div>
            </ModalShell>
        </AppLayout>
    );
}
