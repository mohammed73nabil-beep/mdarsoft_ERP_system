import React, { useMemo, useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import ModalShell from '@/Components/Sales/ModalShell';
import {
    Wallet,
    Plus,
    Search,
    Edit3,
    Power,
    Trash2,
    Landmark,
    CheckCircle2,
    AlertCircle,
    Star,
    Building2,
} from 'lucide-react';

function formatAmount(val) {
    const num = Number(val || 0);
    return (
        num.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 4,
        }) + ' ر.س'
    );
}

export default function TreasuriesIndex({
    treasuries = [],
    branches = [],
    accounts = [],
    metrics = {},
    filters = {},
    defaultBranchId = null,
    can = {},
}) {
    const { props } = usePage();
    const flashSuccess = props?.flash?.success;
    const flashError = props?.errors?.error || props?.flash?.error;

    const [search, setSearch] = useState(filters.search || '');
    const [branchFilter, setBranchFilter] = useState(filters.branch_id || '');
    const [statusFilter, setStatusFilter] = useState(filters.is_active || 'all');

    const [formOpen, setFormOpen] = useState(false);
    const [editing, setEditing] = useState(null);
    const [deletingItem, setDeletingItem] = useState(null);

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        branch_id: defaultBranchId ? String(defaultBranchId) : (branches[0]?.id ? String(branches[0].id) : ''),
        name: '',
        account_id: '',
        is_default: false,
        is_active: true,
    });

    const filteredRows = useMemo(() => {
        const q = search.trim().toLowerCase();
        return treasuries.filter((row) => {
            if (branchFilter && String(row.branch_id) !== String(branchFilter)) return false;
            if (statusFilter === '1' && !row.is_active) return false;
            if (statusFilter === '0' && row.is_active) return false;
            if (!q) return true;
            const hay = `${row.name} ${row.branch_name || ''} ${row.account_code || ''} ${row.account_name || ''}`.toLowerCase();
            return hay.includes(q);
        });
    }, [treasuries, search, branchFilter, statusFilter]);

    const openCreate = () => {
        clearErrors();
        setEditing(null);
        setData({
            branch_id: defaultBranchId ? String(defaultBranchId) : (branches[0]?.id ? String(branches[0].id) : ''),
            name: '',
            account_id: accounts[0]?.id ? String(accounts[0].id) : '',
            is_default: false,
            is_active: true,
        });
        setFormOpen(true);
    };

    const openEdit = (row) => {
        clearErrors();
        setEditing(row);
        setData({
            branch_id: String(row.branch_id),
            name: row.name,
            account_id: String(row.account_id),
            is_default: Boolean(row.is_default),
            is_active: Boolean(row.is_active),
        });
        setFormOpen(true);
    };

    const submitForm = (e) => {
        e.preventDefault();
        if (editing) {
            put(`/general-ledger/treasuries/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    setFormOpen(false);
                    setEditing(null);
                    reset();
                },
            });
        } else {
            post('/general-ledger/treasuries', {
                preserveScroll: true,
                onSuccess: () => {
                    setFormOpen(false);
                    reset();
                },
            });
        }
    };

    const handleToggleActive = (row) => {
        router.post(`/general-ledger/treasuries/${row.id}/toggle-active`, {}, { preserveScroll: true });
    };

    const confirmDelete = () => {
        if (!deletingItem) return;
        router.delete(`/general-ledger/treasuries/${deletingItem.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeletingItem(null),
        });
    };

    return (
        <AppLayout title="إدارة الخزائن">
            <Head title="إدارة الخزائن" />

            <div className="space-y-6">
                <PageHeader
                    title="إدارة الخزائن النقدية"
                    subtitle="إدارة خزائن الفروع وربطها بالحسابات المحاسبية الفرعية في دليل الحسابات"
                    icon={Wallet}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <Link
                                href="/general-ledger"
                                className="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold transition"
                            >
                                الحسابات العامة
                            </Link>
                            <Link
                                href="/general-ledger/bank-accounts"
                                className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold transition"
                            >
                                <Landmark size={16} />
                                <span>الحسابات البنكية</span>
                            </Link>
                            {can.create && (
                                <button
                                    type="button"
                                    onClick={openCreate}
                                    className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#1E6CB6] hover:bg-[#15528A] text-white text-sm font-bold shadow-xs transition cursor-pointer"
                                >
                                    <Plus size={16} />
                                    <span>إضافة خزينة</span>
                                </button>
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
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <span className="text-sm font-bold text-slate-500">إجمالي الخزائن</span>
                        <p className="text-2xl font-black text-slate-900 mt-1 tabular-nums">{metrics.total_count ?? 0}</p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <span className="text-sm font-bold text-slate-500">الخزائن النشطة</span>
                        <p className="text-2xl font-black text-emerald-600 mt-1 tabular-nums">{metrics.active_count ?? 0}</p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <span className="text-sm font-bold text-slate-500">الخزائن الافتراضية</span>
                        <p className="text-2xl font-black text-[#1E6CB6] mt-1 tabular-nums">{metrics.default_count ?? 0}</p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <span className="text-sm font-bold text-slate-500">إجمالي الأرصدة المحاسبية</span>
                        <p className="text-2xl font-black text-slate-900 mt-1 tabular-nums">{formatAmount(metrics.total_balance)}</p>
                    </div>
                </div>

                {/* الفلاتر */}
                <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-wrap items-center gap-3">
                    <div className="relative flex-1 min-w-[220px]">
                        <Search className="absolute right-3 top-2.5 text-slate-400" size={16} />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="بحث باسم الخزينة، الفرع، أو كود/اسم الحساب..."
                            className="w-full pr-9 pl-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:border-[#1E6CB6]"
                        />
                    </div>

                    {can.view_all_branches && (
                        <select
                            value={branchFilter}
                            onChange={(e) => setBranchFilter(e.target.value)}
                            className="px-3 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700 focus:outline-none focus:border-[#1E6CB6]"
                        >
                            <option value="">جميع الفروع</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {b.name}
                                </option>
                            ))}
                        </select>
                    )}

                    <select
                        value={statusFilter}
                        onChange={(e) => setStatusFilter(e.target.value)}
                        className="px-3 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700 focus:outline-none focus:border-[#1E6CB6]"
                    >
                        <option value="all">جميع الحالات</option>
                        <option value="1">نشط</option>
                        <option value="0">معطل</option>
                    </select>
                </div>

                {/* الجدول */}
                <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse">
                            <thead>
                                <tr className="bg-slate-50 border-b border-slate-200 text-sm font-extrabold text-slate-700">
                                    <th className="py-3.5 px-4">#</th>
                                    <th className="py-3.5 px-4">اسم الخزينة</th>
                                    <th className="py-3.5 px-4">الفرع</th>
                                    <th className="py-3.5 px-4">الحساب المحاسبي المرتبط</th>
                                    <th className="py-3.5 px-4">الرصيد المحاسبي</th>
                                    <th className="py-3.5 px-4">الافتراضية</th>
                                    <th className="py-3.5 px-4">الحالة</th>
                                    <th className="py-3.5 px-4 text-center">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 text-sm">
                                {filteredRows.length === 0 ? (
                                    <tr>
                                        <td colSpan={8} className="py-10 text-center text-slate-500 font-semibold">
                                            لا توجد خزائن مطابقة للبحث.
                                        </td>
                                    </tr>
                                ) : (
                                    filteredRows.map((row, idx) => (
                                        <tr key={row.id} className="hover:bg-slate-50/70 transition">
                                            <td className="py-3 px-4 font-bold text-slate-500 tabular-nums">{idx + 1}</td>
                                            <td className="py-3 px-4 font-extrabold text-slate-900">{row.name}</td>
                                            <td className="py-3 px-4 text-slate-700 font-semibold">
                                                <span className="inline-flex items-center gap-1.5">
                                                    <Building2 size={14} className="text-slate-400" />
                                                    {row.branch_name || '—'}
                                                </span>
                                            </td>
                                            <td className="py-3 px-4">
                                                <span className="font-mono font-bold text-[#1E6CB6] ml-1.5">{row.account_code}</span>
                                                <span className="font-semibold text-slate-700">{row.account_name}</span>
                                            </td>
                                            <td className="py-3 px-4 font-bold text-slate-900 tabular-nums">
                                                {formatAmount(row.balance)}
                                            </td>
                                            <td className="py-3 px-4">
                                                {row.is_default ? (
                                                    <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 text-sm font-bold">
                                                        <Star size={14} />
                                                        افتراضية
                                                    </span>
                                                ) : (
                                                    <span className="text-slate-400 font-semibold">—</span>
                                                )}
                                            </td>
                                            <td className="py-3 px-4">
                                                <span
                                                    className={`inline-flex px-2.5 py-1 rounded-lg text-sm font-bold ${
                                                        row.is_active
                                                            ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                            : 'bg-red-50 text-red-700 border border-red-200'
                                                    }`}
                                                >
                                                    {row.is_active ? 'نشط' : 'معطل'}
                                                </span>
                                            </td>
                                            <td className="py-3 px-4">
                                                <div className="flex items-center justify-center gap-1.5">
                                                    {can.edit && (
                                                        <button
                                                            type="button"
                                                            onClick={() => openEdit(row)}
                                                            className="p-2 rounded-lg text-blue-600 hover:bg-blue-50 transition cursor-pointer"
                                                            title="تعديل"
                                                        >
                                                            <Edit3 size={16} />
                                                        </button>
                                                    )}
                                                    {can.toggle_active && (
                                                        <button
                                                            type="button"
                                                            onClick={() => handleToggleActive(row)}
                                                            disabled={row.is_active && (row.is_default || row.has_open_session)}
                                                            className={`p-2 rounded-lg transition ${
                                                                row.is_active && (row.is_default || row.has_open_session)
                                                                    ? 'text-slate-300 cursor-not-allowed'
                                                                    : row.is_active
                                                                    ? 'text-amber-600 hover:bg-amber-50 cursor-pointer'
                                                                    : 'text-emerald-600 hover:bg-emerald-50 cursor-pointer'
                                                            }`}
                                                            title={
                                                                row.is_default
                                                                    ? 'لا يمكن تعطيل الخزينة الافتراضية'
                                                                    : row.has_open_session
                                                                    ? 'مرتبطة بجلسة نقطة بيع مفتوحة'
                                                                    : row.is_active
                                                                    ? 'تعطيل'
                                                                    : 'تفعيل'
                                                            }
                                                        >
                                                            <Power size={16} />
                                                        </button>
                                                    )}
                                                    {can.delete && (
                                                        <button
                                                            type="button"
                                                            onClick={() => setDeletingItem(row)}
                                                            disabled={row.is_default || row.has_operational_links}
                                                            className={`p-2 rounded-lg transition ${
                                                                row.is_default || row.has_operational_links
                                                                    ? 'text-slate-300 cursor-not-allowed'
                                                                    : 'text-red-600 hover:bg-red-50 cursor-pointer'
                                                            }`}
                                                            title={
                                                                row.is_default
                                                                    ? 'لا يمكن حذف الخزينة الافتراضية'
                                                                    : row.has_operational_links
                                                                    ? 'مرتبطة بعمليات مالية أو جلسات POS'
                                                                    : 'حذف'
                                                            }
                                                        >
                                                            <Trash2 size={16} />
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {/* نافذة الإضافة والتعديل */}
            <ModalShell
                open={formOpen}
                onClose={() => setFormOpen(false)}
                title={editing ? 'تعديل بيانات الخزينة' : 'إضافة خزينة جديدة'}
            >
                <form onSubmit={submitForm} className="space-y-4">
                    <div>
                        <label className="block text-sm font-bold text-slate-700 mb-1.5">
                            الفرع <span className="text-red-500">*</span>
                        </label>
                        <select
                            value={data.branch_id}
                            onChange={(e) => setData('branch_id', e.target.value)}
                            disabled={!can.view_all_branches}
                            required
                            className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-800 focus:outline-none focus:border-[#1E6CB6] disabled:bg-slate-100"
                        >
                            <option value="">اختر الفرع</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {b.name}
                                </option>
                            ))}
                        </select>
                        {errors.branch_id && <p className="text-sm text-red-600 font-semibold mt-1">{errors.branch_id}</p>}
                    </div>

                    <div>
                        <label className="block text-sm font-bold text-slate-700 mb-1.5">
                            اسم الخزينة <span className="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            required
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            placeholder="مثال: خزينة المعرض الرئيسية"
                            className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-800 focus:outline-none focus:border-[#1E6CB6]"
                        />
                        {errors.name && <p className="text-sm text-red-600 font-semibold mt-1">{errors.name}</p>}
                    </div>

                    <div>
                        <label className="block text-sm font-bold text-slate-700 mb-1.5">
                            الحساب المحاسبي (فرعي نشط وغير تجميعي) <span className="text-red-500">*</span>
                        </label>
                        <select
                            value={data.account_id}
                            onChange={(e) => setData('account_id', e.target.value)}
                            required
                            className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-800 focus:outline-none focus:border-[#1E6CB6]"
                        >
                            <option value="">اختر الحساب المحاسبي</option>
                            {accounts.map((acc) => (
                                <option key={acc.id} value={acc.id}>
                                    {acc.code} - {acc.name}
                                </option>
                            ))}
                        </select>
                        {errors.account_id && <p className="text-sm text-red-600 font-semibold mt-1">{errors.account_id}</p>}
                    </div>

                    <div className="flex flex-wrap items-center gap-6 pt-1">
                        <label className="inline-flex items-center gap-2 text-sm font-bold text-slate-700 cursor-pointer">
                            <input
                                type="checkbox"
                                checked={data.is_default}
                                onChange={(e) => {
                                    const checked = e.target.checked;
                                    setData((prev) => ({
                                        ...prev,
                                        is_default: checked,
                                        is_active: checked ? true : prev.is_active,
                                    }));
                                }}
                                className="rounded border-slate-300 text-[#1E6CB6] focus:ring-[#1E6CB6]"
                            />
                            <span>خزينة افتراضية للفرع</span>
                        </label>

                        <label className="inline-flex items-center gap-2 text-sm font-bold text-slate-700 cursor-pointer">
                            <input
                                type="checkbox"
                                checked={data.is_active}
                                disabled={data.is_default}
                                onChange={(e) => setData('is_active', e.target.checked)}
                                className="rounded border-slate-300 text-[#1E6CB6] focus:ring-[#1E6CB6]"
                            />
                            <span>نشط</span>
                        </label>
                    </div>
                    {errors.is_active && <p className="text-sm text-red-600 font-semibold">{errors.is_active}</p>}

                    <div className="flex items-center justify-end gap-2 pt-4 border-t border-slate-200">
                        <button
                            type="button"
                            onClick={() => setFormOpen(false)}
                            className="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-sm font-bold hover:bg-slate-50 transition cursor-pointer"
                        >
                            إلغاء
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="px-5 py-2 rounded-xl bg-[#1E6CB6] hover:bg-[#15528A] text-white text-sm font-bold transition disabled:opacity-50 cursor-pointer"
                        >
                            {processing ? 'جاري الحفظ...' : editing ? 'حفظ التعديلات' : 'حفظ الخزينة'}
                        </button>
                    </div>
                </form>
            </ModalShell>

            {/* نافذة تأكيد الحذف */}
            <ModalShell
                open={Boolean(deletingItem)}
                onClose={() => setDeletingItem(null)}
                title="تأكيد حذف الخزينة"
            >
                <div className="space-y-4">
                    <p className="text-sm text-slate-700 font-semibold leading-relaxed">
                        هل أنت متأكد من حذف الخزينة <span className="font-black text-slate-900">{deletingItem?.name}</span>؟
                        لا يمكن التراجع عن هذا الإجراء.
                    </p>
                    <div className="flex items-center justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            onClick={() => setDeletingItem(null)}
                            className="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-sm font-bold hover:bg-slate-50 cursor-pointer"
                        >
                            إلغاء
                        </button>
                        <button
                            type="button"
                            onClick={confirmDelete}
                            className="px-5 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-bold cursor-pointer"
                        >
                            تأكيد الحذف
                        </button>
                    </div>
                </div>
            </ModalShell>
        </AppLayout>
    );
}
