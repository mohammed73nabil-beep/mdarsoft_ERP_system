import React, { useState, useMemo } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import ModalShell from '@/Components/Sales/ModalShell';
import DataTableToolbar from '@/Components/DataTableToolbar';
import {
    Receipt,
    Plus,
    Filter,
    ChevronDown,
    ChevronUp,
    Search,
    Eye,
    Edit3,
    Trash2,
    Printer,
    CheckCircle2,
    AlertCircle,
    ArrowUpDown,
    Send,
    FolderTree,
} from 'lucide-react';

function formatMoney(val) {
    const num = Number(val || 0);
    return (
        num.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

export default function ExpensesIndex({
    expenses = { data: [], links: [], from: 0, to: 0, total: 0 },
    branches = [],
    categories = [],
    paymentMethods = [],
    summary = { tax_total: '0.0000', grand_total: '0.0000', due_total: '0.0000' },
    filters = {},
    can = {},
}) {
    const { props } = usePage();
    const flashSuccess = props?.flash?.success;
    const flashError = props?.errors?.error || props?.flash?.error;

    const [filterOpen, setFilterOpen] = useState(false);
    const [openActionRow, setOpenActionRow] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);

    const [localFilters, setLocalFilters] = useState({
        branch_id: filters.branch_id || '',
        category_id: filters.category_id || '',
        payment_method_id: filters.payment_method_id || '',
        date_from: filters.date_from || '',
        date_to: filters.date_to || '',
        search: filters.search || '',
        sort_by: filters.sort_by || 'date',
        sort_dir: filters.sort_dir || 'desc',
        per_page: filters.per_page || 25,
    });

    const [columns, setColumns] = useState([
        { key: 'actions', label: 'خيار', visible: true },
        { key: 'date', label: 'تاريخ', visible: true, accessor: (r) => (r.date || '').slice(0, 10) },
        { key: 'reference', label: 'الرقم المرجعي', visible: true, accessor: (r) => r.reference || r.expense_number },
        { key: 'recurring', label: 'تفاصيل متكررة', visible: true, accessor: () => '—' },
        { key: 'category', label: 'فئة المصروف', visible: true, accessor: (r) => r.category?.name || '—' },
        { key: 'sub_category', label: 'الصنف الفرعي', visible: true, accessor: () => '—' },
        { key: 'branch', label: 'الفرع', visible: true, accessor: (r) => r.branch?.name || '—' },
        { key: 'payment_status', label: 'حالة الدفع', visible: true, accessor: () => 'مدفوع' },
        { key: 'tax_amount', label: 'الضريبة', visible: true, accessor: (r) => Number(r.tax_amount || 0).toFixed(2) },
        { key: 'total_amount', label: 'الاجمالي', visible: true, accessor: (r) => Number(r.total_amount || 0).toFixed(2) },
        { key: 'due_amount', label: 'دفع مستحق', visible: true, accessor: () => '0.00' },
        { key: 'expense_for', label: 'مصروف ل', visible: true, accessor: () => '—' },
        { key: 'contact', label: 'جهة اتصال', visible: true, accessor: () => '—' },
        { key: 'notes', label: 'ملاحظة حول المصاريف', visible: true, accessor: (r) => r.notes || '—' },
        { key: 'created_by', label: 'أضيفت بواسطة', visible: true, accessor: (r) => r.creator?.name || '—' },
    ]);

    const visibleMap = useMemo(() => {
        const map = {};
        columns.forEach((c) => { map[c.key] = c.visible; });
        return map;
    }, [columns]);

    const toggleColumn = (key) => {
        setColumns((prev) => prev.map((c) => (c.key === key ? { ...c, visible: !c.visible } : c)));
    };

    const applyFilters = (overrides = {}) => {
        const next = { ...localFilters, ...overrides };
        setLocalFilters(next);
        router.get('/expenses/list', next, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const clearFilters = () => {
        const empty = {
            branch_id: '',
            category_id: '',
            payment_method_id: '',
            date_from: '',
            date_to: '',
            search: '',
            sort_by: 'date',
            sort_dir: 'desc',
            per_page: 25,
        };
        setLocalFilters(empty);
        router.get('/expenses/list', empty, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const toggleSort = (field) => {
        const nextDir = localFilters.sort_by === field && localFilters.sort_dir === 'asc' ? 'desc' : 'asc';
        applyFilters({ sort_by: field, sort_dir: nextDir });
    };

    const serverExportUrl = useMemo(() => {
        const params = new URLSearchParams();
        Object.entries(localFilters).forEach(([k, v]) => {
            if (v !== '' && v !== null && v !== undefined) {
                params.set(k, String(v));
            }
        });
        return `/expenses/list?${params.toString()}`;
    }, [localFilters]);

    const handleDelete = () => {
        if (!deleteTarget) return;
        router.delete(`/expenses/${deleteTarget.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeleteTarget(null),
        });
    };

    const handlePost = (expense) => {
        setOpenActionRow(null);
        router.post(`/expenses/${expense.id}/post`, {}, { preserveScroll: true });
    };

    const rows = expenses?.data || [];

    return (
        <AppLayout>
            <Head title="المصاريف" />

            <div className="p-4 sm:p-6 space-y-4 text-sm" dir="rtl">
                <PageHeader
                    title="المصاريف"
                    subtitle="إدارة ومراجعة المصاريف التشغيلية والضرائب والربط المحاسبي"
                    icon={Receipt}
                    actions={
                        <div className="flex items-center gap-2">
                            <Link
                                href="/expenses/categories"
                                className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-bold text-xs shadow-2xs transition"
                            >
                                <FolderTree className="w-4 h-4" />
                                <span>فئات المصاريف</span>
                            </Link>
                            {can.create && (
                                <Link
                                    href="/expenses/create"
                                    className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-white font-bold text-xs shadow-sm transition"
                                    style={{ background: 'var(--color-action)' }}
                                >
                                    <Plus className="w-4 h-4" />
                                    <span>+ إضافة</span>
                                </Link>
                            )}
                        </div>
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

                {/* صندوق التصفية القابل للطي */}
                <div className="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                    <button
                        type="button"
                        onClick={() => setFilterOpen((v) => !v)}
                        className="w-full flex items-center justify-between px-4 py-3 bg-slate-50/70 hover:bg-slate-100/70 transition text-right"
                    >
                        <div className="flex items-center gap-2 font-bold text-slate-700">
                            <Filter className="w-4 h-4" style={{ color: 'var(--color-action)' }} />
                            <span>التصفية</span>
                        </div>
                        {filterOpen ? (
                            <ChevronUp className="w-4 h-4 text-slate-500" />
                        ) : (
                            <ChevronDown className="w-4 h-4 text-slate-500" />
                        )}
                    </button>

                    {filterOpen && (
                        <div className="p-4 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                            <div>
                                <label className="block text-xs font-bold text-slate-600 mb-1">الفرع</label>
                                <select
                                    value={localFilters.branch_id}
                                    onChange={(e) => applyFilters({ branch_id: e.target.value })}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white"
                                >
                                    <option value="">الكل</option>
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-600 mb-1">فئة المصروف</label>
                                <select
                                    value={localFilters.category_id}
                                    onChange={(e) => applyFilters({ category_id: e.target.value })}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white"
                                >
                                    <option value="">الكل</option>
                                    {categories.map((c) => (
                                        <option key={c.id} value={c.id}>{c.name}</option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-600 mb-1">طريقة الدفع</label>
                                <select
                                    value={localFilters.payment_method_id}
                                    onChange={(e) => applyFilters({ payment_method_id: e.target.value })}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white"
                                >
                                    <option value="">الكل</option>
                                    {paymentMethods.map((m) => (
                                        <option key={m.id} value={m.id}>{m.name}</option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-600 mb-1">من تاريخ</label>
                                <input
                                    type="date"
                                    value={localFilters.date_from}
                                    onChange={(e) => applyFilters({ date_from: e.target.value })}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-600 mb-1">إلى تاريخ</label>
                                <div className="flex items-center gap-2">
                                    <input
                                        type="date"
                                        value={localFilters.date_to}
                                        onChange={(e) => applyFilters({ date_to: e.target.value })}
                                        className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white"
                                    />
                                    <button
                                        type="button"
                                        onClick={clearFilters}
                                        className="px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 shrink-0"
                                    >
                                        مسح
                                    </button>
                                </div>
                            </div>
                        </div>
                    )}
                </div>

                {/* بطاقة جدول كل المصاريف */}
                <div className="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                    <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-b border-slate-200">
                        <h2 className="text-base font-extrabold text-slate-800">كل المصاريف</h2>

                        <div className="flex items-center gap-2">
                            <div className="relative">
                                <Search className="w-3.5 h-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2" />
                                <input
                                    type="text"
                                    value={localFilters.search}
                                    onChange={(e) => setLocalFilters((prev) => ({ ...prev, search: e.target.value }))}
                                    onKeyDown={(e) => {
                                        if (e.key === 'Enter') applyFilters({ search: e.currentTarget.value });
                                    }}
                                    placeholder="بحث ..."
                                    className="pr-8 pl-3 py-1.5 rounded-xl border border-slate-200 text-xs w-52 focus:outline-none focus:ring-1"
                                />
                            </div>
                            {can.create && (
                                <Link
                                    href="/expenses/create"
                                    className="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-white font-bold text-xs"
                                    style={{ background: 'var(--color-action)' }}
                                >
                                    <Plus className="w-3.5 h-3.5" />
                                    <span>إضافة</span>
                                </Link>
                            )}
                        </div>
                    </div>

                    <DataTableToolbar
                        title="كل المصاريف"
                        filename="expenses"
                        columns={columns.filter((c) => c.key !== 'actions')}
                        onToggleColumn={toggleColumn}
                        rows={rows}
                        perPage={Number(localFilters.per_page)}
                        onPerPageChange={(n) => applyFilters({ per_page: n })}
                        serverExportUrl={serverExportUrl}
                    />

                    {/* الجدول ذو الأعمدة الـ 15 بالترتيب المرجعي */}
                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse whitespace-nowrap text-xs">
                            <thead>
                                <tr style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}>
                                    {visibleMap.actions && <th className="px-3 py-3 font-bold">خيار</th>}
                                    {visibleMap.date && (
                                        <th className="px-3 py-3 font-bold cursor-pointer" onClick={() => toggleSort('date')}>
                                            <span className="inline-flex items-center gap-1">تاريخ <ArrowUpDown className="w-3 h-3 opacity-75" /></span>
                                        </th>
                                    )}
                                    {visibleMap.reference && (
                                        <th className="px-3 py-3 font-bold cursor-pointer" onClick={() => toggleSort('reference')}>
                                            <span className="inline-flex items-center gap-1">الرقم المرجعي <ArrowUpDown className="w-3 h-3 opacity-75" /></span>
                                        </th>
                                    )}
                                    {visibleMap.recurring && <th className="px-3 py-3 font-bold">تفاصيل متكررة</th>}
                                    {visibleMap.category && <th className="px-3 py-3 font-bold">فئة المصروف</th>}
                                    {visibleMap.sub_category && <th className="px-3 py-3 font-bold">الصنف الفرعي</th>}
                                    {visibleMap.branch && <th className="px-3 py-3 font-bold">الفرع</th>}
                                    {visibleMap.payment_status && <th className="px-3 py-3 font-bold">حالة الدفع</th>}
                                    {visibleMap.tax_amount && (
                                        <th className="px-3 py-3 font-bold cursor-pointer" onClick={() => toggleSort('tax_amount')}>
                                            <span className="inline-flex items-center gap-1">الضريبة <ArrowUpDown className="w-3 h-3 opacity-75" /></span>
                                        </th>
                                    )}
                                    {visibleMap.total_amount && (
                                        <th className="px-3 py-3 font-bold cursor-pointer" onClick={() => toggleSort('total_amount')}>
                                            <span className="inline-flex items-center gap-1">الاجمالي <ArrowUpDown className="w-3 h-3 opacity-75" /></span>
                                        </th>
                                    )}
                                    {visibleMap.due_amount && <th className="px-3 py-3 font-bold">دفع مستحق</th>}
                                    {visibleMap.expense_for && <th className="px-3 py-3 font-bold">مصروف ل</th>}
                                    {visibleMap.contact && <th className="px-3 py-3 font-bold">جهة اتصال</th>}
                                    {visibleMap.notes && (
                                        <th className="px-3 py-3 font-bold cursor-pointer" onClick={() => toggleSort('notes')}>
                                            <span className="inline-flex items-center gap-1">ملاحظة حول المصاريف <ArrowUpDown className="w-3 h-3 opacity-75" /></span>
                                        </th>
                                    )}
                                    {visibleMap.created_by && <th className="px-3 py-3 font-bold">أضيفت بواسطة</th>}
                                </tr>
                            </thead>

                            <tbody className="divide-y divide-slate-100">
                                {rows.length === 0 ? (
                                    <tr>
                                        <td colSpan={15} className="px-4 py-8 text-center text-slate-500 font-semibold">
                                            لا توجد بيانات متاحة في الجدول
                                        </td>
                                    </tr>
                                ) : (
                                    rows.map((exp) => (
                                        <tr key={exp.id} className="hover:bg-slate-50/80 transition">
                                            {visibleMap.actions && (
                                                <td className="px-3 py-2.5 relative">
                                                    <button
                                                        type="button"
                                                        onClick={() => setOpenActionRow(openActionRow === exp.id ? null : exp.id)}
                                                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs"
                                                    >
                                                        <span>خيار</span>
                                                        <ChevronDown className="w-3 h-3" />
                                                    </button>

                                                    {openActionRow === exp.id && (
                                                        <div className="absolute right-3 top-10 z-30 w-40 bg-white border border-slate-200 rounded-xl shadow-lg py-1 text-xs">
                                                            <Link
                                                                href={`/expenses/${exp.id}`}
                                                                className="flex items-center gap-2 px-3 py-2 hover:bg-slate-50 text-slate-700"
                                                            >
                                                                <Eye className="w-3.5 h-3.5" />
                                                                <span>عرض</span>
                                                            </Link>
                                                            {can.print && (
                                                                <Link
                                                                    href={`/expenses/${exp.id}/print`}
                                                                    className="flex items-center gap-2 px-3 py-2 hover:bg-slate-50 text-slate-700"
                                                                >
                                                                    <Printer className="w-3.5 h-3.5" />
                                                                    <span>طباعة</span>
                                                                </Link>
                                                            )}
                                                            {!exp.is_posted && exp.category?.account_id && (can.edit || can.create) && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => handlePost(exp)}
                                                                    className="w-full flex items-center gap-2 px-3 py-2 hover:bg-emerald-50 text-emerald-700 text-right"
                                                                >
                                                                    <Send className="w-3.5 h-3.5" />
                                                                    <span>ترحيل محاسبي</span>
                                                                </button>
                                                            )}
                                                            {!exp.is_posted && can.edit && (
                                                                <Link
                                                                    href={`/expenses/${exp.id}/edit`}
                                                                    className="flex items-center gap-2 px-3 py-2 hover:bg-slate-50 text-blue-700"
                                                                >
                                                                    <Edit3 className="w-3.5 h-3.5" />
                                                                    <span>تعديل</span>
                                                                </Link>
                                                            )}
                                                            {can.delete && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => {
                                                                        setOpenActionRow(null);
                                                                        setDeleteTarget(exp);
                                                                    }}
                                                                    className="w-full flex items-center gap-2 px-3 py-2 hover:bg-red-50 text-red-700 text-right"
                                                                >
                                                                    <Trash2 className="w-3.5 h-3.5" />
                                                                    <span>{exp.is_posted ? 'إلغاء وحذف' : 'حذف'}</span>
                                                                </button>
                                                            )}
                                                        </div>
                                                    )}
                                                </td>
                                            )}

                                            {visibleMap.date && (
                                                <td className="px-3 py-2.5 font-mono text-slate-700">
                                                    {(exp.date || '').slice(0, 10)}
                                                </td>
                                            )}
                                            {visibleMap.reference && (
                                                <td className="px-3 py-2.5 font-bold text-slate-800">
                                                    <Link href={`/expenses/${exp.id}`} className="hover:underline" style={{ color: 'var(--color-action)' }}>
                                                        {exp.reference || exp.expense_number}
                                                    </Link>
                                                    {exp.reference && (
                                                        <span className="block text-[11px] text-slate-400 font-normal">{exp.expense_number}</span>
                                                    )}
                                                </td>
                                            )}
                                            {visibleMap.recurring && <td className="px-3 py-2.5 text-slate-400">—</td>}
                                            {visibleMap.category && <td className="px-3 py-2.5 font-semibold text-slate-700">{exp.category?.name || '—'}</td>}
                                            {visibleMap.sub_category && <td className="px-3 py-2.5 text-slate-400">—</td>}
                                            {visibleMap.branch && <td className="px-3 py-2.5 text-slate-700">{exp.branch?.name || '—'}</td>}
                                            {visibleMap.payment_status && (
                                                <td className="px-3 py-2.5">
                                                    <div className="flex items-center gap-1.5">
                                                        <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                            مدفوع
                                                        </span>
                                                        {exp.is_posted ? (
                                                            <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                                                مرحّل
                                                            </span>
                                                        ) : (
                                                            <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                                غير مرحّل
                                                            </span>
                                                        )}
                                                    </div>
                                                </td>
                                            )}
                                            {visibleMap.tax_amount && <td className="px-3 py-2.5 font-mono text-slate-700">{formatMoney(exp.tax_amount)}</td>}
                                            {visibleMap.total_amount && <td className="px-3 py-2.5 font-mono font-bold text-slate-900">{formatMoney(exp.total_amount)}</td>}
                                            {visibleMap.due_amount && <td className="px-3 py-2.5 font-mono text-slate-500">{formatMoney(0)}</td>}
                                            {visibleMap.expense_for && <td className="px-3 py-2.5 text-slate-400">—</td>}
                                            {visibleMap.contact && <td className="px-3 py-2.5 text-slate-400">—</td>}
                                            {visibleMap.notes && (
                                                <td className="px-3 py-2.5 text-slate-600 max-w-xs truncate" title={exp.notes || ''}>
                                                    {exp.notes || '—'}
                                                </td>
                                            )}
                                            {visibleMap.created_by && <td className="px-3 py-2.5 text-slate-700">{exp.creator?.name || '—'}</td>}
                                        </tr>
                                    ))
                                )}
                            </tbody>

                            {/* صف الإجمالي المحاسبي الموحد */}
                            <tfoot>
                                <tr className="bg-slate-100/90 border-t-2 border-slate-200 font-extrabold text-slate-800">
                                    {visibleMap.actions && <td className="px-3 py-3">المجموع:</td>}
                                    {visibleMap.date && <td className="px-3 py-3" />}
                                    {visibleMap.reference && <td className="px-3 py-3" />}
                                    {visibleMap.recurring && <td className="px-3 py-3" />}
                                    {visibleMap.category && <td className="px-3 py-3" />}
                                    {visibleMap.sub_category && <td className="px-3 py-3" />}
                                    {visibleMap.branch && <td className="px-3 py-3" />}
                                    {visibleMap.payment_status && <td className="px-3 py-3" />}
                                    {visibleMap.tax_amount && <td className="px-3 py-3 font-mono">{formatMoney(summary.tax_total)}</td>}
                                    {visibleMap.total_amount && <td className="px-3 py-3 font-mono">{formatMoney(summary.grand_total)}</td>}
                                    {visibleMap.due_amount && <td className="px-3 py-3 font-mono">{formatMoney(summary.due_total)}</td>}
                                    {visibleMap.expense_for && <td className="px-3 py-3" />}
                                    {visibleMap.contact && <td className="px-3 py-3" />}
                                    {visibleMap.notes && <td className="px-3 py-3" />}
                                    {visibleMap.created_by && <td className="px-3 py-3" />}
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    {/* تذييل الترقيم */}
                    <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-slate-200 text-xs text-slate-600">
                        <div>
                            عرض {expenses.from || 0} إلى {expenses.to || 0} من {expenses.total || 0} إدخالات
                        </div>
                        <div className="flex items-center gap-1">
                            {(expenses.links || []).map((link, idx) => (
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

            <ModalShell
                open={Boolean(deleteTarget)}
                onClose={() => setDeleteTarget(null)}
                title={deleteTarget?.is_posted ? 'تأكيد إلغاء وحذف المصروف المرحّل' : 'تأكيد حذف المصروف'}
            >
                <p className="text-sm text-slate-700 mb-4">
                    {deleteTarget?.is_posted
                        ? `سيتم عكس القيد المحاسبي للمصروف (${deleteTarget?.expense_number}) ثم حذفه. هل أنت متأكد؟`
                        : `هل أنت متأكد من حذف المصروف (${deleteTarget?.expense_number})؟`}
                </p>
                <div className="flex items-center justify-end gap-2">
                    <button
                        type="button"
                        onClick={() => setDeleteTarget(null)}
                        className="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 text-xs font-bold hover:bg-slate-50"
                    >
                        إغلاق
                    </button>
                    <button
                        type="button"
                        onClick={handleDelete}
                        className="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold"
                    >
                        تأكيد الحذف
                    </button>
                </div>
            </ModalShell>
        </AppLayout>
    );
}
