import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import ModalShell from '@/Components/Sales/ModalShell';
import {
    ArrowLeftRight,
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

const TYPE_LABELS = {
    transfer: 'تحويل بنكي',
    deposit: 'إيداع بنكي',
    withdrawal: 'سحب بنكي',
};

const TYPE_BADGES = {
    transfer: 'bg-indigo-50 text-indigo-700 border-indigo-200',
    deposit: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    withdrawal: 'bg-amber-50 text-amber-700 border-amber-200',
};

const STATUS_LABELS = {
    draft: 'مسودة',
    posted: 'مرحّل',
    cancelled: 'ملغي',
};

const STATUS_BADGES = {
    draft: 'bg-amber-50 text-amber-700 border-amber-200',
    posted: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    cancelled: 'bg-red-50 text-red-700 border-red-200',
};

function PartyLabel({ treasury, bankAccount }) {
    if (treasury) {
        return <span className="text-sm font-semibold text-slate-800">خزينة: {treasury.name}</span>;
    }
    if (bankAccount) {
        return (
            <span className="text-sm font-semibold text-slate-800">
                بنك: {bankAccount.bank_name} ({bankAccount.account_number})
            </span>
        );
    }
    return <span className="text-sm text-slate-400">—</span>;
}

export default function BankTransfersIndex({
    transfers = { data: [], links: [] },
    treasuries = [],
    bankAccounts = [],
    branches = [],
    summary = {},
    filters = {},
    can = {},
}) {
    const { flash, errors } = usePage().props;

    const [filterState, setFilterState] = useState({
        type: filters.type || '',
        status: filters.status || '',
        treasury_id: filters.treasury_id || '',
        bank_account_id: filters.bank_account_id || '',
        branch_id: filters.branch_id || '',
        date_from: filters.date_from || '',
        date_to: filters.date_to || '',
        transfer_number: filters.transfer_number || '',
    });

    const [cancelTarget, setCancelTarget] = useState(null);
    const [cancelReason, setCancelReason] = useState('');

    const applyFilters = (e) => {
        e?.preventDefault();
        router.get('/general-ledger/bank-transfers', filterState, {
            preserveState: true,
            replace: true,
        });
    };

    const resetFilters = () => {
        const empty = {
            type: '',
            status: '',
            treasury_id: '',
            bank_account_id: '',
            branch_id: '',
            date_from: '',
            date_to: '',
            transfer_number: '',
        };
        setFilterState(empty);
        router.get('/general-ledger/bank-transfers', empty, { preserveState: true, replace: true });
    };

    const handlePost = (id) => {
        router.post(`/general-ledger/bank-transfers/${id}/post`, {}, { preserveScroll: true });
    };

    const handleDelete = (id) => {
        if (!window.confirm('هل أنت متأكد من حذف هذه المسودة؟')) return;
        router.delete(`/general-ledger/bank-transfers/${id}`, { preserveScroll: true });
    };

    const submitCancel = (e) => {
        e.preventDefault();
        if (!cancelTarget) return;
        router.post(
            `/general-ledger/bank-transfers/${cancelTarget.id}/cancel`,
            { reason: cancelReason },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setCancelTarget(null);
                    setCancelReason('');
                },
            }
        );
    };

    return (
        <AppLayout title="التحويلات والإيداعات والسحوبات البنكية">
            <Head title="التحويلات البنكية" />

            <div className="space-y-6 text-sm">
                <PageHeader
                    title="التحويلات والإيداعات والسحوبات البنكية"
                    subtitle="إدارة التحويلات بين الخزائن والحسابات البنكية مع الترحيل المحاسبي الآلي"
                    icon={ArrowLeftRight}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            {can.create_transfer && (
                                <Link
                                    href="/general-ledger/bank-transfers/transfer/create"
                                    className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 text-white font-bold text-sm hover:bg-indigo-700 transition"
                                >
                                    <ArrowLeftRight size={17} />
                                    إنشاء تحويل بنكي
                                </Link>
                            )}
                            {can.create_deposit && (
                                <Link
                                    href="/general-ledger/bank-transfers/deposit/create"
                                    className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 text-white font-bold text-sm hover:bg-emerald-700 transition"
                                >
                                    <ArrowDownLeft size={17} />
                                    إنشاء إيداع بنكي
                                </Link>
                            )}
                            {can.create_withdrawal && (
                                <Link
                                    href="/general-ledger/bank-transfers/withdrawal/create"
                                    className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-600 text-white font-bold text-sm hover:bg-amber-700 transition"
                                >
                                    <ArrowUpRight size={17} />
                                    إنشاء سحب بنكي
                                </Link>
                            )}
                        </div>
                    }
                />

                {flash?.success && (
                    <div className="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 font-semibold flex items-center gap-2">
                        <CheckCircle2 size={18} />
                        <span>{flash.success}</span>
                    </div>
                )}

                {errors?.error && (
                    <div className="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-red-800 font-semibold flex items-center gap-2">
                        <AlertCircle size={18} />
                        <span>{errors.error}</span>
                    </div>
                )}

                {/* بطاقات الملخص */}
                <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                        <p className="text-sm font-bold text-slate-500">إجمالي الإيداعات المرحّلة</p>
                        <p className="text-2xl font-black text-emerald-700 tabular-nums mt-1">
                            {formatAmount(summary.total_deposits)}
                        </p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                        <p className="text-sm font-bold text-slate-500">إجمالي السحوبات المرحّلة</p>
                        <p className="text-2xl font-black text-amber-700 tabular-nums mt-1">
                            {formatAmount(summary.total_withdrawals)}
                        </p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                        <p className="text-sm font-bold text-slate-500">إجمالي التحويلات المرحّلة</p>
                        <p className="text-2xl font-black text-indigo-700 tabular-nums mt-1">
                            {formatAmount(summary.total_transfers)}
                        </p>
                    </div>
                </div>

                {/* الفلاتر */}
                <form
                    onSubmit={applyFilters}
                    className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4"
                >
                    <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1">رقم المستند / البحث</label>
                            <input
                                type="text"
                                value={filterState.transfer_number}
                                onChange={(e) => setFilterState({ ...filterState, transfer_number: e.target.value })}
                                placeholder="TRF-00001 أو مرجع..."
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            />
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1">نوع العملية</label>
                            <select
                                value={filterState.type}
                                onChange={(e) => setFilterState({ ...filterState, type: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">الكل</option>
                                <option value="transfer">تحويل بنكي</option>
                                <option value="deposit">إيداع بنكي</option>
                                <option value="withdrawal">سحب بنكي</option>
                            </select>
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1">الحالة</label>
                            <select
                                value={filterState.status}
                                onChange={(e) => setFilterState({ ...filterState, status: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">الكل</option>
                                <option value="posted">مرحّل</option>
                                <option value="draft">مسودة</option>
                                <option value="cancelled">ملغي</option>
                            </select>
                        </div>

                        {can.view_all_branches && (
                            <div>
                                <label className="block text-sm font-bold text-slate-700 mb-1">الفرع</label>
                                <select
                                    value={filterState.branch_id}
                                    onChange={(e) => setFilterState({ ...filterState, branch_id: e.target.value })}
                                    className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                >
                                    <option value="">كل الفروع</option>
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>
                                            {b.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        )}

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1">الخزينة</label>
                            <select
                                value={filterState.treasury_id}
                                onChange={(e) => setFilterState({ ...filterState, treasury_id: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">كل الخزائن</option>
                                {treasuries.map((t) => (
                                    <option key={t.id} value={t.id}>
                                        {t.name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1">الحساب البنكي</label>
                            <select
                                value={filterState.bank_account_id}
                                onChange={(e) => setFilterState({ ...filterState, bank_account_id: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">كل البنوك</option>
                                {bankAccounts.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {b.bank_name} ({b.account_number})
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1">من تاريخ</label>
                            <input
                                type="date"
                                value={filterState.date_from}
                                onChange={(e) => setFilterState({ ...filterState, date_from: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            />
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1">إلى تاريخ</label>
                            <input
                                type="date"
                                value={filterState.date_to}
                                onChange={(e) => setFilterState({ ...filterState, date_to: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            />
                        </div>
                    </div>

                    <div className="flex items-center gap-3">
                        <button
                            type="submit"
                            className="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-[#1E6CB6] text-white font-bold text-sm hover:bg-[#175795] transition"
                        >
                            <Search size={16} />
                            عرض
                        </button>
                        <button
                            type="button"
                            onClick={resetFilters}
                            className="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-bold text-sm hover:bg-slate-50 transition"
                        >
                            <X size={16} />
                            إعادة تعيين
                        </button>
                    </div>
                </form>

                {/* الجدول */}
                <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse">
                            <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 text-sm">
                                <tr>
                                    <th className="py-3.5 px-4 font-bold">رقم المستند</th>
                                    <th className="py-3.5 px-4 font-bold">النوع</th>
                                    <th className="py-3.5 px-4 font-bold">التاريخ</th>
                                    <th className="py-3.5 px-4 font-bold">الطرف المصدر</th>
                                    <th className="py-3.5 px-4 font-bold">الطرف المستلم</th>
                                    <th className="py-3.5 px-4 font-bold">الفرع</th>
                                    <th className="py-3.5 px-4 font-bold">المبلغ</th>
                                    <th className="py-3.5 px-4 font-bold">الحالة</th>
                                    <th className="py-3.5 px-4 font-bold">تاريخ الإنشاء</th>
                                    <th className="py-3.5 px-4 font-bold">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {transfers.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={10} className="py-10 text-center text-slate-500 text-sm font-semibold">
                                            لا توجد عمليات تحويل أو إيداع أو سحب مطابقة لمعايير البحث.
                                        </td>
                                    </tr>
                                ) : (
                                    transfers.data.map((row) => (
                                        <tr key={row.id} className="hover:bg-slate-50/70 transition">
                                            <td className="py-3 px-4 font-bold text-[#1E6CB6] tabular-nums">
                                                <Link href={`/general-ledger/bank-transfers/${row.id}`}>
                                                    {row.transfer_number}
                                                </Link>
                                            </td>
                                            <td className="py-3 px-4">
                                                <span
                                                    className={`inline-flex items-center px-2.5 py-1 rounded-lg border text-sm font-bold ${
                                                        TYPE_BADGES[row.type] || ''
                                                    }`}
                                                >
                                                    {TYPE_LABELS[row.type] || row.type}
                                                </span>
                                            </td>
                                            <td className="py-3 px-4 tabular-nums text-slate-700">
                                                {String(row.date).slice(0, 10)}
                                            </td>
                                            <td className="py-3 px-4">
                                                <PartyLabel
                                                    treasury={row.from_treasury}
                                                    bankAccount={row.from_bank_account}
                                                />
                                            </td>
                                            <td className="py-3 px-4">
                                                <PartyLabel
                                                    treasury={row.to_treasury}
                                                    bankAccount={row.to_bank_account}
                                                />
                                            </td>
                                            <td className="py-3 px-4 text-slate-700">{row.branch?.name || '—'}</td>
                                            <td className="py-3 px-4 font-black text-slate-900 tabular-nums">
                                                {formatAmount(row.amount)}
                                            </td>
                                            <td className="py-3 px-4">
                                                <span
                                                    className={`inline-flex items-center px-2.5 py-1 rounded-lg border text-sm font-bold ${
                                                        STATUS_BADGES[row.status] || ''
                                                    }`}
                                                >
                                                    {STATUS_LABELS[row.status] || row.status}
                                                </span>
                                            </td>
                                            <td className="py-3 px-4 tabular-nums text-slate-500">
                                                {String(row.created_at || '').slice(0, 10)}
                                            </td>
                                            <td className="py-3 px-4">
                                                <div className="flex items-center gap-1.5">
                                                    <Link
                                                        href={`/general-ledger/bank-transfers/${row.id}`}
                                                        title="عرض التفاصيل"
                                                        className="p-2 rounded-lg text-slate-600 hover:bg-slate-100"
                                                    >
                                                        <Eye size={16} />
                                                    </Link>
                                                    {row.status === 'draft' && can.edit && (
                                                        <Link
                                                            href={`/general-ledger/bank-transfers/${row.id}/edit`}
                                                            title="تعديل المسودة"
                                                            className="p-2 rounded-lg text-blue-600 hover:bg-blue-50"
                                                        >
                                                            <Edit3 size={16} />
                                                        </Link>
                                                    )}
                                                    {row.status === 'draft' && can.post && (
                                                        <button
                                                            type="button"
                                                            onClick={() => handlePost(row.id)}
                                                            title="ترحيل"
                                                            className="p-2 rounded-lg text-emerald-600 hover:bg-emerald-50"
                                                        >
                                                            <CheckCircle2 size={16} />
                                                        </button>
                                                    )}
                                                    {row.status === 'draft' && can.delete && (
                                                        <button
                                                            type="button"
                                                            onClick={() => handleDelete(row.id)}
                                                            title="حذف المسودة"
                                                            className="p-2 rounded-lg text-red-600 hover:bg-red-50"
                                                        >
                                                            <Trash2 size={16} />
                                                        </button>
                                                    )}
                                                    {row.status === 'posted' && can.cancel && (
                                                        <button
                                                            type="button"
                                                            onClick={() => setCancelTarget(row)}
                                                            title="إلغاء وعكس القيد"
                                                            className="p-2 rounded-lg text-amber-600 hover:bg-amber-50"
                                                        >
                                                            <RotateCcw size={16} />
                                                        </button>
                                                    )}
                                                    {can.print && (
                                                        <Link
                                                            href={`/general-ledger/bank-transfers/${row.id}/print`}
                                                            title="طباعة"
                                                            className="p-2 rounded-lg text-slate-600 hover:bg-slate-100"
                                                        >
                                                            <Printer size={16} />
                                                        </Link>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {transfers.links && transfers.links.length > 3 && (
                        <div className="px-4 py-3 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
                            <span className="text-sm text-slate-500">
                                عرض {transfers.from || 0} إلى {transfers.to || 0} من {transfers.total || 0} سجل
                            </span>
                            <div className="flex flex-wrap gap-1">
                                {transfers.links.map((link, idx) => (
                                    <button
                                        key={idx}
                                        type="button"
                                        disabled={!link.url}
                                        onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                        className={`px-3 py-1.5 rounded-lg text-sm font-bold border ${
                                            link.active
                                                ? 'bg-[#1E6CB6] text-white border-[#1E6CB6]'
                                                : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 disabled:opacity-40'
                                        }`}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </div>
            </div>

            {cancelTarget && (
                <ModalShell
                    isOpen={!!cancelTarget}
                    onClose={() => {
                        setCancelTarget(null);
                        setCancelReason('');
                    }}
                    title={`إلغاء العملية رقم ${cancelTarget.transfer_number}`}
                >
                    <form onSubmit={submitCancel} className="space-y-4 text-sm">
                        <p className="text-slate-700">
                            سيتم إنشاء قيد عكسي متوازن وإعادة الأرصدة دون حذف القيد الأصلي. هل تريد المتابعة؟
                        </p>
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">سبب الإلغاء (اختياري)</label>
                            <textarea
                                value={cancelReason}
                                onChange={(e) => setCancelReason(e.target.value)}
                                rows={3}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                placeholder="أدخل سبب الإلغاء..."
                            />
                        </div>
                        <div className="flex items-center justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => {
                                    setCancelTarget(null);
                                    setCancelReason('');
                                }}
                                className="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-700"
                            >
                                تراجع
                            </button>
                            <button
                                type="submit"
                                className="px-5 py-2 rounded-xl bg-red-600 text-white font-bold hover:bg-red-700"
                            >
                                تأكيد الإلغاء وعكس القيد
                            </button>
                        </div>
                    </form>
                </ModalShell>
            )}
        </AppLayout>
    );
}
