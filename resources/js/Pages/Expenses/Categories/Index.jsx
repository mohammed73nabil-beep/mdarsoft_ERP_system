import React, { useState, useMemo } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import ModalShell from '@/Components/Sales/ModalShell';
import DataTableToolbar from '@/Components/DataTableToolbar';
import {
    FolderTree,
    Plus,
    Edit3,
    Trash2,
    Search,
    ArrowUpDown,
    CheckCircle2,
    AlertCircle,
    ArrowRight,
} from 'lucide-react';

export default function ExpenseCategoriesIndex({
    categories = { data: [], links: [], from: 0, to: 0, total: 0 },
    expenseAccounts = [],
    filters = {},
    can = {},
}) {
    const { props } = usePage();
    const flashSuccess = props?.flash?.success;
    const flashError = props?.errors?.error || props?.flash?.error;

    const [modalMode, setModalMode] = useState(null); // null | 'create' | 'edit'
    const [editingCategory, setEditingCategory] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [searchVal, setSearchVal] = useState(filters.search || '');

    const [columns, setColumns] = useState([
        { key: 'name', label: 'اسم الفئة', visible: true, accessor: (r) => r.name },
        { key: 'code', label: 'كود الفئة', visible: true, accessor: (r) => r.account?.code || '—' },
        { key: 'actions', label: 'خيار', visible: true },
    ]);

    const visibleMap = useMemo(() => {
        const m = {};
        columns.forEach((c) => { m[c.key] = c.visible; });
        return m;
    }, [columns]);

    const form = useForm({
        name: '',
        account_id: '',
        is_active: true,
    });

    const openCreateModal = () => {
        form.reset();
        form.clearErrors();
        form.setData({ name: '', account_id: '', is_active: true });
        setEditingCategory(null);
        setModalMode('create');
    };

    const openEditModal = (cat) => {
        form.clearErrors();
        form.setData({
            name: cat.name || '',
            account_id: cat.account_id ? String(cat.account_id) : '',
            is_active: Boolean(cat.is_active),
        });
        setEditingCategory(cat);
        setModalMode('edit');
    };

    const closeModal = () => {
        setModalMode(null);
        setEditingCategory(null);
    };

    const submitModal = (e) => {
        e.preventDefault();
        if (modalMode === 'create') {
            form.post('/expenses/categories', {
                preserveScroll: true,
                onSuccess: () => closeModal(),
            });
        } else if (modalMode === 'edit' && editingCategory) {
            form.put(`/expenses/categories/${editingCategory.id}`, {
                preserveScroll: true,
                onSuccess: () => closeModal(),
            });
        }
    };

    const handleDelete = () => {
        if (!deleteTarget) return;
        router.delete(`/expenses/categories/${deleteTarget.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeleteTarget(null),
        });
    };

    const applyParams = (overrides = {}) => {
        router.get('/expenses/categories', {
            search: searchVal,
            sort_by: filters.sort_by || 'name',
            sort_dir: filters.sort_dir || 'asc',
            per_page: filters.per_page || 25,
            ...overrides,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const toggleSort = (field) => {
        const nextDir = filters.sort_by === field && filters.sort_dir === 'asc' ? 'desc' : 'asc';
        applyParams({ sort_by: field, sort_dir: nextDir });
    };

    const rows = categories?.data || [];
    const serverExportUrl = `/expenses/categories?search=${encodeURIComponent(searchVal)}&sort_by=${filters.sort_by || 'name'}&sort_dir=${filters.sort_dir || 'asc'}`;

    return (
        <AppLayout>
            <Head title="فئات المصاريف" />

            <div className="p-4 sm:p-6 space-y-4 text-sm" dir="rtl">
                <PageHeader
                    title="فئات المصاريف"
                    subtitle="اداره فئات المصاريف الخاصه بك"
                    icon={FolderTree}
                    actions={
                        <Link
                            href="/expenses/list"
                            className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-bold text-xs"
                        >
                            <ArrowRight className="w-4 h-4" />
                            <span>قائمة المصاريف</span>
                        </Link>
                    }
                />

                {flashSuccess && (
                    <div className="flex items-center gap-2 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                        <CheckCircle2 className="w-4 h-4 shrink-0" />
                        <span>{flashSuccess}</span>
                    </div>
                )}

                {flashError && (
                    <div className="flex items-center gap-2 p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs font-bold">
                        <AlertCircle className="w-4 h-4 shrink-0" />
                        <span>{flashError}</span>
                    </div>
                )}

                <div className="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                    <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-b border-slate-200">
                        <h2 className="text-base font-extrabold text-slate-800">جميع فئات المصاريف الخاصة بك</h2>

                        <div className="flex items-center gap-2">
                            <div className="relative">
                                <Search className="w-3.5 h-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2" />
                                <input
                                    type="text"
                                    value={searchVal}
                                    onChange={(e) => setSearchVal(e.target.value)}
                                    onKeyDown={(e) => {
                                        if (e.key === 'Enter') applyParams({ search: e.currentTarget.value });
                                    }}
                                    placeholder="بحث ..."
                                    className="pr-8 pl-3 py-1.5 rounded-xl border border-slate-200 text-xs w-48 focus:outline-none focus:ring-1"
                                />
                            </div>
                            {can.create && (
                                <button
                                    type="button"
                                    onClick={openCreateModal}
                                    className="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-white font-bold text-xs shadow-2xs"
                                    style={{ background: 'var(--color-action)' }}
                                >
                                    <Plus className="w-3.5 h-3.5" />
                                    <span>+ إضافة</span>
                                </button>
                            )}
                        </div>
                    </div>

                    <DataTableToolbar
                        title="جميع فئات المصاريف الخاصة بك"
                        filename="expense_categories"
                        columns={columns.filter((c) => c.key !== 'actions')}
                        onToggleColumn={(key) => setColumns((prev) => prev.map((c) => (c.key === key ? { ...c, visible: !c.visible } : c)))}
                        rows={rows}
                        perPage={Number(filters.per_page || 25)}
                        onPerPageChange={(n) => applyParams({ per_page: n })}
                        serverExportUrl={serverExportUrl}
                    />

                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse text-xs">
                            <thead>
                                <tr style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}>
                                    {visibleMap.name && (
                                        <th className="px-4 py-3 font-bold cursor-pointer" onClick={() => toggleSort('name')}>
                                            <span className="inline-flex items-center gap-1">اسم الفئة <ArrowUpDown className="w-3 h-3 opacity-75" /></span>
                                        </th>
                                    )}
                                    {visibleMap.code && (
                                        <th className="px-4 py-3 font-bold cursor-pointer" onClick={() => toggleSort('code')}>
                                            <span className="inline-flex items-center gap-1">كود الفئة <ArrowUpDown className="w-3 h-3 opacity-75" /></span>
                                        </th>
                                    )}
                                    {visibleMap.actions && <th className="px-4 py-3 font-bold w-44">خيار</th>}
                                </tr>
                            </thead>

                            <tbody className="divide-y divide-slate-100">
                                {rows.length === 0 ? (
                                    <tr>
                                        <td colSpan={3} className="px-4 py-8 text-center text-slate-500 font-semibold">
                                            لا توجد بيانات متاحة في الجدول
                                        </td>
                                    </tr>
                                ) : (
                                    rows.map((cat) => (
                                        <tr key={cat.id} className="hover:bg-slate-50/80 transition">
                                            {visibleMap.name && (
                                                <td className="px-4 py-3 font-bold text-slate-800">
                                                    <span>{cat.name}</span>
                                                    {!cat.is_active && (
                                                        <span className="mr-2 px-2 py-0.5 rounded-full text-[10px] bg-slate-100 text-slate-500">
                                                            معطل
                                                        </span>
                                                    )}
                                                </td>
                                            )}
                                            {visibleMap.code && (
                                                <td className="px-4 py-3 font-mono text-slate-600">
                                                    {cat.account ? `${cat.account.code} — ${cat.account.name_ar || cat.account.name}` : '—'}
                                                </td>
                                            )}
                                            {visibleMap.actions && (
                                                <td className="px-4 py-3">
                                                    <div className="flex items-center gap-2">
                                                        {can.edit && (
                                                            <button
                                                                type="button"
                                                                onClick={() => openEditModal(cat)}
                                                                className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-blue-200 text-blue-700 hover:bg-blue-50 font-bold text-xs"
                                                            >
                                                                <Edit3 className="w-3 h-3" />
                                                                <span>تعديل</span>
                                                            </button>
                                                        )}
                                                        {can.delete && (
                                                            <button
                                                                type="button"
                                                                onClick={() => setDeleteTarget(cat)}
                                                                className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-red-200 text-red-700 hover:bg-red-50 font-bold text-xs"
                                                            >
                                                                <Trash2 className="w-3 h-3" />
                                                                <span>حذف</span>
                                                            </button>
                                                        )}
                                                    </div>
                                                </td>
                                            )}
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-slate-200 text-xs text-slate-600">
                        <div>
                            عرض {categories.from || 0} إلى {categories.to || 0} من {categories.total || 0} إدخالات
                        </div>
                        <div className="flex items-center gap-1">
                            {(categories.links || []).map((link, idx) => (
                                <button
                                    key={idx}
                                    type="button"
                                    disabled={!link.url}
                                    onClick={() => link.url && router.visit(link.url, { preserveState: true, preserveScroll: true })}
                                    className={`px-3 py-1.5 rounded-lg border text-xs font-bold transition ${
                                        link.active
                                            ? 'text-white border-transparent'
                                            : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50 disabled:opacity-40'
                                    }`}
                                    style={link.active ? { background: 'var(--color-action)' } : undefined}
                                    dangerouslySetInnerHTML={{
                                        __html: link.label
                                            .replace('&laquo; Previous', 'السابق')
                                            .replace('Next &raquo;', 'التالي')
                                            .replace('Previous', 'السابق')
                                            .replace('Next', 'التالي'),
                                    }}
                                />
                            ))}
                        </div>
                    </div>
                </div>
            </div>

            {/* نافذة إضافة / تعديل فئة مصاريف */}
            <ModalShell
                open={Boolean(modalMode)}
                onClose={closeModal}
                title={modalMode === 'edit' ? 'تعديل فئة المصاريف' : 'اضافة فئة مصاريف'}
            >
                <form onSubmit={submitModal} className="space-y-4">
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">
                            اسم الفئة: <span className="text-red-600">*</span>
                        </label>
                        <input
                            type="text"
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            placeholder="اسم الفئة"
                            className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            required
                        />
                        {form.errors.name && <p className="text-red-600 text-xs mt-1">{form.errors.name}</p>}
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">الحساب المحاسبي (دليل الحسابات):</label>
                        <select
                            value={form.data.account_id}
                            onChange={(e) => form.setData('account_id', e.target.value)}
                            className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                        >
                            <option value="">غير مربوط</option>
                            {expenseAccounts.map((acc) => (
                                <option key={acc.id} value={acc.id}>
                                    {acc.code} — {acc.name_ar || acc.name}
                                </option>
                            ))}
                        </select>
                        {form.errors.account_id && <p className="text-red-600 text-xs mt-1">{form.errors.account_id}</p>}
                    </div>

                    <label className="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input
                            type="checkbox"
                            checked={form.data.is_active}
                            onChange={(e) => form.setData('is_active', e.target.checked)}
                            className="rounded border-slate-300"
                        />
                        <span>فئة نشطة</span>
                    </label>

                    <div className="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="px-5 py-2 rounded-xl text-white text-xs font-bold disabled:opacity-50"
                            style={{ background: 'var(--color-action)' }}
                        >
                            {modalMode === 'edit' ? 'تحديث' : 'حفظ'}
                        </button>
                        <button
                            type="button"
                            onClick={closeModal}
                            className="px-5 py-2 rounded-xl bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold"
                        >
                            إغلاق
                        </button>
                    </div>
                </form>
            </ModalShell>

            {/* تأكيد الحذف */}
            <ModalShell
                open={Boolean(deleteTarget)}
                onClose={() => setDeleteTarget(null)}
                title="تأكيد حذف الفئة"
            >
                <p className="text-sm text-slate-700 mb-4">
                    هل أنت متأكد من حذف فئة المصاريف ({deleteTarget?.name})؟
                </p>
                <div className="flex items-center justify-end gap-2">
                    <button
                        type="button"
                        onClick={() => setDeleteTarget(null)}
                        className="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 text-xs font-bold"
                    >
                        إغلاق
                    </button>
                    <button
                        type="button"
                        onClick={handleDelete}
                        className="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold"
                    >
                        حذف
                    </button>
                </div>
            </ModalShell>
        </AppLayout>
    );
}
