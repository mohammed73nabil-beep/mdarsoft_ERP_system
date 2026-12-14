import React, { useEffect, useMemo, useRef, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import DataTableToolbar from '@/Components/DataTableToolbar';
import Pagination from '@/Components/Sales/Pagination';
import ModalShell from '@/Components/Sales/ModalShell';
import {
    BookOpenCheck,
    Scale,
    Plus,
    Search,
    ChevronDown,
    Eye,
    Edit3,
    Trash2,
    CheckCircle2,
    RotateCcw,
    Printer,
    AlertCircle,
    ArrowUpDown,
} from 'lucide-react';

function formatAmount(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

const STATUS_BADGES = {
    posted: { label: 'مرحّل', bg: 'var(--color-badge-paid-bg)', text: 'var(--color-badge-paid-text)', border: 'var(--color-badge-paid-border)' },
    draft: { label: 'مسودة', bg: 'var(--color-badge-partial-bg)', text: 'var(--color-badge-partial-text)', border: 'var(--color-badge-partial-border)' },
    reversed: { label: 'معكوس', bg: 'var(--color-badge-draft-bg)', text: 'var(--color-badge-draft-text)', border: 'var(--color-badge-draft-border)' },
};

function EntryActionsDropdown({ entry, can, onDelete, onReverse, onPost }) {
    const [open, setOpen] = useState(false);
    const ref = useRef(null);

    useEffect(() => {
        const handler = (e) => {
            if (ref.current && !ref.current.contains(e.target)) {
                setOpen(false);
            }
        };
        document.addEventListener('mousedown', handler);
        return () => document.removeEventListener('mousedown', handler);
    }, []);

    return (
        <div ref={ref} className="relative inline-block">
            <button
                type="button"
                onClick={() => setOpen((prev) => !prev)}
                className="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-white text-xs font-bold shadow-2xs transition cursor-pointer"
                style={{ background: 'var(--color-action)' }}
            >
                <span>خيارات</span>
                <ChevronDown size={13} />
            </button>

            {open && (
                <div className="absolute right-0 mt-1 w-44 bg-white border border-slate-200 rounded-xl shadow-lg z-30 py-1 text-right text-xs font-bold">
                    <Link
                        href={`/accounting/journals/${entry.id}`}
                        className="flex items-center gap-2 px-3 py-2 text-slate-700 hover:bg-slate-50"
                        onClick={() => setOpen(false)}
                    >
                        <Eye size={14} className="text-blue-600" />
                        <span>فحص</span>
                    </Link>

                    {can.print && (
                        <Link
                            href={`/accounting/journals/${entry.id}/print`}
                            className="flex items-center gap-2 px-3 py-2 text-slate-700 hover:bg-slate-50"
                            onClick={() => setOpen(false)}
                        >
                            <Printer size={14} className="text-slate-600" />
                            <span>طباعة</span>
                        </Link>
                    )}

                    {entry.status === 'draft' && can.edit && (
                        <Link
                            href={`/accounting/journals/${entry.id}/edit`}
                            className="flex items-center gap-2 px-3 py-2 text-slate-700 hover:bg-slate-50"
                            onClick={() => setOpen(false)}
                        >
                            <Edit3 size={14} className="text-amber-600" />
                            <span>تعديل</span>
                        </Link>
                    )}

                    {entry.status === 'draft' && can.post && (
                        <button
                            type="button"
                            onClick={() => {
                                setOpen(false);
                                onPost(entry);
                            }}
                            className="w-full flex items-center gap-2 px-3 py-2 text-emerald-700 hover:bg-emerald-50 text-right cursor-pointer"
                        >
                            <CheckCircle2 size={14} />
                            <span>ترحيل</span>
                        </button>
                    )}

                    {entry.status === 'draft' && can.delete && (
                        <button
                            type="button"
                            onClick={() => {
                                setOpen(false);
                                onDelete(entry);
                            }}
                            className="w-full flex items-center gap-2 px-3 py-2 text-red-600 hover:bg-red-50 text-right cursor-pointer"
                        >
                            <Trash2 size={14} />
                            <span>حذف المسودة</span>
                        </button>
                    )}

                    {entry.status === 'posted' && !entry.reversed_entry_id && can.reverse && (
                        <button
                            type="button"
                            onClick={() => {
                                setOpen(false);
                                onReverse(entry);
                            }}
                            className="w-full flex items-center gap-2 px-3 py-2 text-orange-700 hover:bg-orange-50 text-right cursor-pointer"
                        >
                            <RotateCcw size={14} />
                            <span>عكس القيد</span>
                        </button>
                    )}
                </div>
            )}
        </div>
    );
}

export default function JournalEntriesList({
    entries = { data: [] },
    branches = [],
    filters = {},
    can = {},
    openingOnly = false,
}) {
    const { flash = {}, errors: pageErrors = {} } = usePage().props;

    const baseRoute = openingOnly ? '/accounting/opening-balances' : '/accounting/journals';
    const createRoute = openingOnly ? '/accounting/opening-balances/create' : '/accounting/journals/create';

    const [search, setSearch] = useState(filters?.search || '');
    const [status, setStatus] = useState(filters?.status || 'all');
    const [entryType, setEntryType] = useState(filters?.entry_type || 'all');
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [branchId, setBranchId] = useState(filters?.branch_id || '');

    const [deleteTarget, setDeleteTarget] = useState(null);
    const [reverseTarget, setReverseTarget] = useState(null);
    const [reverseReason, setReverseReason] = useState('');

    const [columns, setColumns] = useState([
        { key: 'actions', label: 'خيار', visible: true },
        { key: 'date', label: 'تاريخ القيد', visible: true, accessor: (r) => r.date },
        { key: 'entry_number', label: 'الرقم المرجعي', visible: true, accessor: (r) => r.entry_number },
        { key: 'status', label: 'الحالة', visible: true, accessor: (r) => STATUS_BADGES[r.status]?.label || r.status },
        { key: 'created_by', label: 'أضيفت بواسطة', visible: true, accessor: (r) => r.created_by_name },
        { key: 'debit_accounts', label: 'اسم الحساب (مدين)', visible: true, accessor: (r) => r.debit_accounts },
        { key: 'total_debit', label: 'مدين', visible: true, accessor: (r) => r.total_debit_decimal },
        { key: 'credit_accounts', label: 'اسم الحساب (دائن)', visible: true, accessor: (r) => r.credit_accounts },
        { key: 'total_credit', label: 'دائن', visible: true, accessor: (r) => r.total_credit_decimal },
        { key: 'description', label: 'البيان', visible: true, accessor: (r) => r.description || '' },
    ]);

    const visibleMap = useMemo(() => {
        const map = {};
        columns.forEach((c) => {
            map[c.key] = c.visible !== false;
        });
        return map;
    }, [columns]);

    const toggleColumn = (key) => {
        setColumns((prev) =>
            prev.map((c) => (c.key === key ? { ...c, visible: !c.visible } : c))
        );
    };

    const applyFilters = (overrides = {}) => {
        const next = {
            search: overrides.search !== undefined ? overrides.search : search,
            status: overrides.status !== undefined ? overrides.status : status,
            entry_type: overrides.entry_type !== undefined ? overrides.entry_type : entryType,
            date_from: overrides.date_from !== undefined ? overrides.date_from : dateFrom,
            date_to: overrides.date_to !== undefined ? overrides.date_to : dateTo,
            branch_id: overrides.branch_id !== undefined ? overrides.branch_id : branchId,
            sort_by: overrides.sort_by || filters?.sort_by || 'date',
            sort_dir: overrides.sort_dir || filters?.sort_dir || 'desc',
            per_page: overrides.per_page || filters?.per_page || 25,
        };

        const params = {};
        if (next.search) params.search = next.search;
        if (next.status && next.status !== 'all') params.status = next.status;
        if (!openingOnly && next.entry_type && next.entry_type !== 'all') params.entry_type = next.entry_type;
        if (next.date_from) params.date_from = next.date_from;
        if (next.date_to) params.date_to = next.date_to;
        if (next.branch_id) params.branch_id = next.branch_id;
        params.sort_by = next.sort_by;
        params.sort_dir = next.sort_dir;
        params.per_page = next.per_page;

        router.get(baseRoute, params, { preserveState: true, preserveScroll: true });
    };

    const toggleSort = (col) => {
        const currentBy = filters?.sort_by || 'date';
        const currentDir = filters?.sort_dir || 'desc';
        const nextDir = currentBy === col && currentDir === 'desc' ? 'asc' : 'desc';
        applyFilters({ sort_by: col, sort_dir: nextDir });
    };

    const exportUrl = useMemo(() => {
        const params = new URLSearchParams();
        if (search) params.set('search', search);
        if (status && status !== 'all') params.set('status', status);
        if (!openingOnly && entryType && entryType !== 'all') params.set('entry_type', entryType);
        if (dateFrom) params.set('date_from', dateFrom);
        if (dateTo) params.set('date_to', dateTo);
        if (branchId) params.set('branch_id', branchId);
        const qs = params.toString();
        return qs ? `${baseRoute}?${qs}` : baseRoute;
    }, [baseRoute, search, status, entryType, dateFrom, dateTo, branchId, openingOnly]);

    const handlePost = (entry) => {
        router.post(`/accounting/journals/${entry.id}/post`, {}, { preserveScroll: true });
    };

    const confirmDelete = () => {
        if (!deleteTarget) return;
        router.delete(`/accounting/journals/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleteTarget(null),
        });
    };

    const confirmReverse = () => {
        if (!reverseTarget) return;
        router.post(
            `/accounting/journals/${reverseTarget.id}/reverse`,
            { reason: reverseReason || undefined },
            {
                preserveScroll: true,
                onFinish: () => {
                    setReverseTarget(null);
                    setReverseReason('');
                },
            }
        );
    };

    const rows = entries?.data || [];

    return (
        <AppLayout title={openingOnly ? 'القيود الافتتاحية' : 'قيود اليومية'}>
            <Head title={openingOnly ? 'القيود الافتتاحية' : 'قيود اليومية'} />

            <PageHeader
                title={openingOnly ? 'القيود الافتتاحية' : 'قيود اليومية'}
                subtitle={
                    openingOnly
                        ? 'إدارة الأرصدة والقيود الافتتاحية للسنة المالية'
                        : 'استعراض وإدارة قيود اليومية اليدوية والآلية'
                }
                icon={openingOnly ? Scale : BookOpenCheck}
                actions={
                    can.create && (
                        <Link
                            href={createRoute}
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-white text-sm font-bold shadow-2xs transition"
                            style={{ background: 'var(--color-action)' }}
                        >
                            <Plus size={16} />
                            <span>{openingOnly ? 'إضافة قيد افتتاحي' : 'إضافة قيد'}</span>
                        </Link>
                    )
                }
            />

            <AccountingTabs active={openingOnly ? 'opening' : 'journals'} />

            {flash?.success && (
                <div className="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-2">
                    <CheckCircle2 size={18} className="text-emerald-600 shrink-0" />
                    <span>{flash.success}</span>
                </div>
            )}

            {(pageErrors?.error || Object.keys(pageErrors || {}).length > 0) && (
                <div className="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-semibold flex items-center gap-2">
                    <AlertCircle size={18} className="text-red-600 shrink-0" />
                    <span>{pageErrors.error || Object.values(pageErrors)[0]}</span>
                </div>
            )}

            {/* شريط الفلاتر */}
            <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs mb-4 print:hidden">
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                    <div className="lg:col-span-4">
                        <label className="text-xs font-bold text-slate-700 mb-1 block">بحث سريع</label>
                        <div className="relative">
                            <Search className="w-4 h-4 text-slate-400 absolute right-3 top-2.5" />
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                                placeholder="رقم القيد، البيان، اسم أو كود الحساب..."
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-9 pl-3 py-2 text-sm text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                    </div>

                    <div className="lg:col-span-2">
                        <label className="text-xs font-bold text-slate-700 mb-1 block">الحالة</label>
                        <select
                            value={status}
                            onChange={(e) => {
                                setStatus(e.target.value);
                                applyFilters({ status: e.target.value });
                            }}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-800"
                        >
                            <option value="all">الكل</option>
                            <option value="posted">مرحّل</option>
                            <option value="draft">مسودة</option>
                            <option value="reversed">معكوس</option>
                        </select>
                    </div>

                    {!openingOnly && (
                        <div className="lg:col-span-2">
                            <label className="text-xs font-bold text-slate-700 mb-1 block">النوع</label>
                            <select
                                value={entryType}
                                onChange={(e) => {
                                    setEntryType(e.target.value);
                                    applyFilters({ entry_type: e.target.value });
                                }}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-800"
                            >
                                <option value="all">الكل</option>
                                <option value="manual">يدوي</option>
                                <option value="opening_balance">افتتاحي</option>
                                <option value="auto">آلي (عمليات)</option>
                            </select>
                        </div>
                    )}

                    <div className="lg:col-span-2">
                        <label className="text-xs font-bold text-slate-700 mb-1 block">من تاريخ</label>
                        <input
                            type="date"
                            value={dateFrom}
                            onChange={(e) => setDateFrom(e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono text-slate-800"
                        />
                    </div>

                    <div className="lg:col-span-2">
                        <label className="text-xs font-bold text-slate-700 mb-1 block">إلى تاريخ</label>
                        <input
                            type="date"
                            value={dateTo}
                            onChange={(e) => setDateTo(e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono text-slate-800"
                        />
                    </div>

                    {can.view_all_branches && branches.length > 0 && (
                        <div className="lg:col-span-3">
                            <label className="text-xs font-bold text-slate-700 mb-1 block">الفرع</label>
                            <select
                                value={branchId}
                                onChange={(e) => {
                                    setBranchId(e.target.value);
                                    applyFilters({ branch_id: e.target.value });
                                }}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-800"
                            >
                                <option value="">كل الفروع</option>
                                {branches.map((b) => (
                                    <option key={b.id} value={String(b.id)}>
                                        {b.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                    )}

                    <div className="lg:col-span-2 flex gap-2">
                        <button
                            type="button"
                            onClick={() => applyFilters()}
                            className="px-4 py-2 rounded-xl text-white text-sm font-bold cursor-pointer"
                            style={{ background: 'var(--color-action)' }}
                        >
                            بحث
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                setSearch('');
                                setStatus('all');
                                setEntryType('all');
                                setDateFrom('');
                                setDateTo('');
                                setBranchId('');
                                router.get(baseRoute);
                            }}
                            className="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold cursor-pointer"
                        >
                            إعادة
                        </button>
                    </div>
                </div>
            </div>

            {/* جدول القيود */}
            <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                <DataTableToolbar
                    title={openingOnly ? 'القيود الافتتاحية' : 'قيود اليومية'}
                    filename={openingOnly ? 'opening-balances' : 'journal-entries'}
                    columns={columns.filter((c) => c.key !== 'actions')}
                    onToggleColumn={toggleColumn}
                    rows={rows}
                    perPage={Number(filters?.per_page || 25)}
                    onPerPageChange={(nextPerPage) => applyFilters({ per_page: nextPerPage })}
                    serverExportUrl={exportUrl}
                />

                <div className="overflow-x-auto">
                    <table className="w-full text-right border-collapse text-sm">
                        <thead>
                            <tr
                                className="text-xs font-bold border-b border-slate-200"
                                style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}
                            >
                                {visibleMap.actions && <th className="px-3 py-3 whitespace-nowrap print:hidden">خيار</th>}
                                {visibleMap.date && (
                                    <th className="px-3 py-3 whitespace-nowrap cursor-pointer" onClick={() => toggleSort('date')}>
                                        <span className="inline-flex items-center gap-1">
                                            <span>تاريخ القيد</span>
                                            <ArrowUpDown size={12} />
                                        </span>
                                    </th>
                                )}
                                {visibleMap.entry_number && (
                                    <th className="px-3 py-3 whitespace-nowrap cursor-pointer" onClick={() => toggleSort('entry_number')}>
                                        <span className="inline-flex items-center gap-1">
                                            <span>الرقم المرجعي</span>
                                            <ArrowUpDown size={12} />
                                        </span>
                                    </th>
                                )}
                                {visibleMap.status && (
                                    <th className="px-3 py-3 whitespace-nowrap cursor-pointer" onClick={() => toggleSort('status')}>
                                        <span className="inline-flex items-center gap-1">
                                            <span>الحالة</span>
                                            <ArrowUpDown size={12} />
                                        </span>
                                    </th>
                                )}
                                {visibleMap.created_by && <th className="px-3 py-3 whitespace-nowrap">أضيفت بواسطة</th>}
                                {visibleMap.debit_accounts && <th className="px-3 py-3 whitespace-nowrap">اسم الحساب (مدين)</th>}
                                {visibleMap.total_debit && <th className="px-3 py-3 whitespace-nowrap">مدين</th>}
                                {visibleMap.credit_accounts && <th className="px-3 py-3 whitespace-nowrap">اسم الحساب (دائن)</th>}
                                {visibleMap.total_credit && <th className="px-3 py-3 whitespace-nowrap">دائن</th>}
                                {visibleMap.description && <th className="px-3 py-3 whitespace-nowrap">البيان</th>}
                            </tr>
                        </thead>
                        <tbody>
                            {rows.length > 0 ? (
                                rows.map((entry) => {
                                    const st = STATUS_BADGES[entry.status] || STATUS_BADGES.draft;
                                    return (
                                        <tr key={entry.id} className="border-b border-slate-100 hover:bg-slate-50/70">
                                            {visibleMap.actions && (
                                                <td className="px-3 py-2.5 whitespace-nowrap print:hidden">
                                                    <EntryActionsDropdown
                                                        entry={entry}
                                                        can={can}
                                                        onDelete={setDeleteTarget}
                                                        onReverse={setReverseTarget}
                                                        onPost={handlePost}
                                                    />
                                                </td>
                                            )}
                                            {visibleMap.date && (
                                                <td className="px-3 py-2.5 font-mono text-slate-700 whitespace-nowrap">{entry.date}</td>
                                            )}
                                            {visibleMap.entry_number && (
                                                <td className="px-3 py-2.5 whitespace-nowrap">
                                                    <Link
                                                        href={`/accounting/journals/${entry.id}`}
                                                        className="inline-flex items-center gap-1 font-mono font-bold text-[#1E6CB6] hover:underline"
                                                    >
                                                        <Eye size={13} />
                                                        <span>{entry.entry_number}</span>
                                                    </Link>
                                                </td>
                                            )}
                                            {visibleMap.status && (
                                                <td className="px-3 py-2.5 whitespace-nowrap">
                                                    <span
                                                        className="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold border"
                                                        style={{ background: st.bg, color: st.text, borderColor: st.border }}
                                                    >
                                                        {st.label}
                                                    </span>
                                                </td>
                                            )}
                                            {visibleMap.created_by && (
                                                <td className="px-3 py-2.5 text-slate-700 whitespace-nowrap">{entry.created_by_name}</td>
                                            )}
                                            {visibleMap.debit_accounts && (
                                                <td className="px-3 py-2.5 text-slate-700 max-w-[200px] truncate" title={entry.debit_accounts}>
                                                    {entry.debit_accounts}
                                                </td>
                                            )}
                                            {visibleMap.total_debit && (
                                                <td className="px-3 py-2.5 font-mono font-bold text-slate-900 whitespace-nowrap tabular-nums">
                                                    {formatAmount(entry.total_debit)}
                                                </td>
                                            )}
                                            {visibleMap.credit_accounts && (
                                                <td className="px-3 py-2.5 text-slate-700 max-w-[200px] truncate" title={entry.credit_accounts}>
                                                    {entry.credit_accounts}
                                                </td>
                                            )}
                                            {visibleMap.total_credit && (
                                                <td className="px-3 py-2.5 font-mono font-bold text-slate-900 whitespace-nowrap tabular-nums">
                                                    {formatAmount(entry.total_credit)}
                                                </td>
                                            )}
                                            {visibleMap.description && (
                                                <td className="px-3 py-2.5 text-slate-600 max-w-[220px] truncate" title={entry.description || ''}>
                                                    {entry.description || '—'}
                                                </td>
                                            )}
                                        </tr>
                                    );
                                })
                            ) : (
                                <tr>
                                    <td colSpan={10} className="px-6 py-12 text-center text-sm text-slate-500">
                                        لا توجد قيود مطابقة لمعايير البحث الحالية.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                {entries?.links && <Pagination paginator={entries} label="قيد" />}
            </div>

            {/* نافذة تأكيد حذف المسودة */}
            <ModalShell
                open={Boolean(deleteTarget)}
                onClose={() => setDeleteTarget(null)}
                title="تأكيد حذف مسودة القيد"
                maxWidth="max-w-md"
            >
                {deleteTarget && (
                    <div className="space-y-4">
                        <p className="text-sm text-slate-700">
                            هل أنت متأكد من حذف مسودة القيد رقم{' '}
                            <span className="font-mono font-bold text-slate-900">{deleteTarget.entry_number}</span>؟
                        </p>
                        <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <button
                                type="button"
                                onClick={() => setDeleteTarget(null)}
                                className="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer"
                            >
                                إلغاء
                            </button>
                            <button
                                type="button"
                                onClick={confirmDelete}
                                className="px-4 py-2 rounded-xl bg-red-600 text-white text-xs font-bold cursor-pointer"
                            >
                                تأكيد الحذف
                            </button>
                        </div>
                    </div>
                )}
            </ModalShell>

            {/* نافذة تأكيد عكس القيد */}
            <ModalShell
                open={Boolean(reverseTarget)}
                onClose={() => {
                    setReverseTarget(null);
                    setReverseReason('');
                }}
                title="عكس القيد المحاسبي"
                maxWidth="max-w-md"
            >
                {reverseTarget && (
                    <div className="space-y-4">
                        <p className="text-sm text-slate-700">
                            سيتم إنشاء قيد عكسي مرحّل يعكس أطراف القيد رقم{' '}
                            <span className="font-mono font-bold text-slate-900">{reverseTarget.entry_number}</span>.
                        </p>
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">سبب العكس (اختياري)</label>
                            <textarea
                                rows={2}
                                value={reverseReason}
                                onChange={(e) => setReverseReason(e.target.value)}
                                placeholder="اذكر سبب العكس..."
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-800"
                            />
                        </div>
                        <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <button
                                type="button"
                                onClick={() => {
                                    setReverseTarget(null);
                                    setReverseReason('');
                                }}
                                className="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer"
                            >
                                إلغاء
                            </button>
                            <button
                                type="button"
                                onClick={confirmReverse}
                                className="px-4 py-2 rounded-xl bg-orange-600 text-white text-xs font-bold cursor-pointer"
                            >
                                تنفيذ العكس المحاسبي
                            </button>
                        </div>
                    </div>
                )}
            </ModalShell>
        </AppLayout>
    );
}
