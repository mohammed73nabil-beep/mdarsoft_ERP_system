import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import DataTableToolbar from '@/Components/DataTableToolbar';
import FilterPanel, { FilterInput, FilterSelect, FilterDate } from '@/Components/Sales/FilterPanel';
import DraftRowActions from '@/Components/Sales/DraftRowActions';
import Pagination from '@/Components/Sales/Pagination';
import { formatDate } from '@/Components/Sales/formatDate';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import {
    FileCode,
    Plus,
    Filter,
    RotateCcw,
} from 'lucide-react';

/**
 * Screen 7: المسودات (Drafts List)
 * مطابقة حرفية لمرجع docs/screens/sales.md شاشة رقم 7
 */
export default function DraftIndex({
    drafts,
    filters = {},
    branches = [],
    customers = [],
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [contactId, setContactId] = useState(filters.contact_id || '');
    const [startDate, setStartDate] = useState(filters.start_date || '');
    const [endDate, setEndDate] = useState(filters.end_date || '');
    const [showFilters, setShowFilters] = useState(Boolean(filters.search || filters.branch_id || filters.contact_id || filters.start_date || filters.end_date));

    // الأعمدة الثمانية المرجعية حرفياً من اليمين إلى اليسار
    const [perPage, setPerPage] = useState(Number(filters.per_page || drafts.per_page || 15));
    const [columns, setColumns] = useState([
        { key: 'date', label: 'تاريخ', visible: true, accessor: d => formatDate(d.date) },
        { key: 'draft_number', label: 'الرقم المرجعي', visible: true, accessor: d => d.draft_number },
        { key: 'customer', label: 'اسم العميل', visible: true, accessor: d => d.contact?.name || 'عميل نقدي' },
        { key: 'contact_phone', label: 'رقم الاتصال', visible: true, accessor: d => d.contact?.phone || '-' },
        { key: 'branch', label: 'الفرع', visible: true, accessor: d => d.branch?.name || '-' },
        { key: 'total_items', label: 'مجموع العناصر', visible: true, accessor: d => d.lines_count ?? 0 },
        { key: 'added_by', label: 'أضيفت بواسطة', visible: true, accessor: d => d.user?.name || '-' },
        { key: 'actions', label: 'خيار', visible: true },
    ]);

    const isColVisible = (key) => {
        const col = columns.find(c => c.key === key);
        return col ? col.visible !== false : true;
    };

    const handleToggleColumn = (key) => {
        setColumns(prev => prev.map(c => c.key === key ? { ...c, visible: !c.visible } : c));
    };

    const handlePerPageChange = (newPerPage) => {
        setPerPage(newPerPage);
        router.get(
            '/sales/drafts',
            {
                search,
                branch_id: branchId,
                contact_id: contactId,
                start_date: startDate,
                end_date: endDate,
                per_page: newPerPage,
            },
            { preserveState: true }
        );
    };

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get(
            '/sales/drafts',
            {
                search,
                branch_id: branchId,
                contact_id: contactId,
                start_date: startDate,
                end_date: endDate,
                per_page: perPage,
            },
            { preserveState: true }
        );
    };

    const clearFilters = () => {
        setSearch('');
        setBranchId('');
        setContactId('');
        setStartDate('');
        setEndDate('');
        router.get('/sales/drafts');
    };

    const handleDelete = (draft) => {
        if (confirm(`هل أنت متأكد من حذف مسودة البيع رقم ${draft.draft_number}؟`)) {
            router.delete(`/sales/drafts/${draft.id}`);
        }
    };

    return (
        <AppLayout title="المسودات">
            <Head title="المسودات - قائمة مسودات البيع" />

            <div className="space-y-6">
                {/* Header Section */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/sales/all" className="hover:text-[var(--color-action)] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">المسودات</span>
                        </div>
                        <h1 className="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center border border-purple-100 shadow-2xs">
                                <FileCode className="w-5 h-5" />
                            </div>
                            <span>المسودات</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-1">
                            عرض وإدارة مسودات فواتير المبيعات وتحويلها لفواتير نهائية معتمدة
                        </p>
                    </div>

                    <div className="flex items-center gap-2.5">
                        <button
                            type="button"
                            onClick={() => setShowFilters(!showFilters)}
                            className="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                            aria-label="تصفية مسودات البيع"
                            title="التصفية"
                        >
                            <Filter className="w-4 h-4 text-slate-500" />
                            <span>التصفية</span>
                        </button>

                        {/* زر + قائمة مسودة (أزرق - شاشة 7) */}
                        <Link
                            href="/sales/drafts/create"
                            className="inline-flex items-center gap-1.5 px-4 py-2 bg-[var(--color-action)] hover:opacity-90 text-white text-xs font-bold rounded-xl shadow-xs transition"
                            aria-label="إضافة مسودة جديدة"
                            title="إضافة مسودة جديدة"
                        >
                            <Plus className="w-4 h-4" />
                            <span>+ قائمة مسودة</span>
                        </Link>
                    </div>
                </div>

                {/* Filter Panel */}
                {showFilters && (
                    <FilterPanel onFilter={handleFilter} onReset={clearFilters}>
                        <FilterInput
                            label="بحث (الرقم، العميل...)"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="ابحث برقم المسودة أو العميل..."
                        />
                        <FilterSelect
                            label="الفرع"
                            value={branchId}
                            onChange={(e) => setBranchId(e.target.value)}
                        >
                            <option value="">كل الفروع</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>{b.name}</option>
                            ))}
                        </FilterSelect>
                        <FilterSelect
                            label="العميل"
                            value={contactId}
                            onChange={(e) => setContactId(e.target.value)}
                        >
                            <option value="">كل العملاء</option>
                            {customers.map((c) => (
                                <option key={c.id} value={c.id}>{c.name}</option>
                            ))}
                        </FilterSelect>
                        <FilterDate
                            label="من تاريخ"
                            value={startDate}
                            onChange={(e) => setStartDate(e.target.value)}
                        />
                        <FilterDate
                            label="إلى تاريخ"
                            value={endDate}
                            onChange={(e) => setEndDate(e.target.value)}
                        />
                    </FilterPanel>
                )}

                {/* Table Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                    <DataTableToolbar
                        title="قائمة مسودات البيع"
                        filename="sales_drafts"
                        columns={columns}
                        onToggleColumn={handleToggleColumn}
                        rows={drafts.data || []}
                        perPage={perPage}
                        onPerPageChange={handlePerPageChange}
                    />

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                <tr>
                                    {isColVisible('date') && <th className="px-4 py-3">تاريخ</th>}
                                    {isColVisible('draft_number') && <th className="px-4 py-3">الرقم المرجعي</th>}
                                    {isColVisible('customer') && <th className="px-4 py-3">اسم العميل</th>}
                                    {isColVisible('contact_phone') && <th className="px-4 py-3">رقم الاتصال</th>}
                                    {isColVisible('branch') && <th className="px-4 py-3">الفرع</th>}
                                    {isColVisible('total_items') && <th className="px-4 py-3 text-center">مجموع العناصر</th>}
                                    {isColVisible('added_by') && <th className="px-4 py-3">أضيفت بواسطة</th>}
                                    {isColVisible('actions') && <th className="px-4 py-3 text-left">خيار</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 bg-white">
                                {drafts.data?.length === 0 ? (
                                    <tr>
                                        <td colSpan={columns.filter(c => c.visible !== false).length} className="px-4 py-12 text-center text-slate-500 font-medium">
                                            <FileCode className="w-10 h-10 mx-auto text-slate-400 mb-2 opacity-50" />
                                            لا توجد مسودات بيع مسجلة تطابق معايير البحث.
                                        </td>
                                    </tr>
                                ) : (
                                    drafts.data.map((d) => (
                                        <tr key={d.id} className="hover:bg-slate-50/60 transition">
                                            {/* 1. تاريخ */}
                                            {isColVisible('date') && (
                                                <td className="px-4 py-3 text-slate-600 font-mono" dir="ltr">
                                                    {formatDate(d.date)}
                                                </td>
                                            )}

                                            {/* 2. الرقم المرجعي */}
                                            {isColVisible('draft_number') && (
                                                <td className="px-4 py-3 font-semibold text-purple-700 font-mono">
                                                    <Link
                                                        href={`/sales/drafts/${d.id}`}
                                                        className="hover:underline flex items-center gap-1.5 font-bold"
                                                    >
                                                        <FileCode className="w-3.5 h-3.5 text-purple-600" />
                                                        <span>{d.draft_number}</span>
                                                    </Link>
                                                </td>
                                            )}

                                            {/* 3. اسم العميل */}
                                            {isColVisible('customer') && (
                                                <td className="px-4 py-3 font-bold text-slate-900">
                                                    {d.contact?.name || 'عميل نقدي'}
                                                </td>
                                            )}

                                            {/* 4. رقم الاتصال */}
                                            {isColVisible('contact_phone') && (
                                                <td className="px-4 py-3 text-slate-600 font-mono text-[11px]" dir="ltr">
                                                    {d.contact?.phone || '-'}
                                                </td>
                                            )}

                                            {/* 5. الفرع */}
                                            {isColVisible('branch') && (
                                                <td className="px-4 py-3 text-slate-700">
                                                    {d.branch?.name || '-'}
                                                </td>
                                            )}

                                            {/* 6. مجموع العناصر */}
                                            {isColVisible('total_items') && (
                                                <td className="px-4 py-3 text-center font-bold font-mono text-slate-800">
                                                    {d.lines_count ?? 0}
                                                </td>
                                            )}

                                            {/* 7. أضيفت بواسطة */}
                                            {isColVisible('added_by') && (
                                                <td className="px-4 py-3 text-slate-600">
                                                    {d.user?.name || '-'}
                                                </td>
                                            )}

                                            {/* 8. خيار */}
                                            {isColVisible('actions') && (
                                                <td className="px-4 py-3 text-left">
                                                    <DraftRowActions
                                                        draft={d}
                                                        onDelete={handleDelete}
                                                    />
                                                </td>
                                            )}
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {drafts.links && (
                        <div className="p-3.5 bg-slate-50/80 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3.5">
                            <span className="text-xs text-slate-600 font-mono font-semibold">
                                عرض {drafts.from || 0} إلى {drafts.to || 0} من أصل {drafts.total || 0} مسودة
                            </span>
                            <Pagination links={drafts.links} />
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
