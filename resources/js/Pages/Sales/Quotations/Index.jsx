import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import DataTableToolbar from '@/Components/DataTableToolbar';
import FilterPanel, { FilterInput, FilterSelect, FilterDate } from '@/Components/Sales/FilterPanel';
import QuotationRowActions from '@/Components/Sales/QuotationRowActions';
import Pagination from '@/Components/Sales/Pagination';
import { formatDate } from '@/Components/Sales/formatDate';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import {
    FileText,
    Plus,
    Filter,
} from 'lucide-react';

/**
 * Screen 9: قائمة بيان الأسعار (Quotations List)
 * مطابقة حرفية لمرجع docs/screens/sales.md شاشة رقم 9
 */
export default function QuotationIndex({
    quotations,
    filters = {},
    branches = [],
    customers = [],
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [contactId, setContactId] = useState(filters.contact_id || '');
    const [status, setStatus] = useState(filters.status || '');
    const [dateFrom, setDateFrom] = useState(filters.start_date || filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.end_date || filters.date_to || '');
    const [showFilters, setShowFilters] = useState(Boolean(filters.search || filters.branch_id || filters.contact_id || filters.status));

    // الأعمدة الثمانية المرجعية حرفياً من اليمين إلى اليسار
    const [perPage, setPerPage] = useState(Number(filters.per_page || quotations.per_page || 15));
    const [columns, setColumns] = useState([
        { key: 'date', label: 'تاريخ', visible: true, accessor: q => formatDate(q.date) },
        { key: 'quotation_number', label: 'الرقم المرجعي', visible: true, accessor: q => q.quotation_number },
        { key: 'customer', label: 'اسم العميل', visible: true, accessor: q => q.contact?.name || 'عميل نقدي' },
        { key: 'contact_phone', label: 'رقم الاتصال', visible: true, accessor: q => q.contact?.phone || '-' },
        { key: 'branch', label: 'الفرع', visible: true, accessor: q => q.branch?.name || '-' },
        { key: 'total_items', label: 'مجموع العناصر', visible: true, accessor: q => q.lines_count ?? 0 },
        { key: 'added_by', label: 'أضيفت بواسطة', visible: true, accessor: q => q.user?.name || '-' },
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
            '/sales/quotations',
            {
                search,
                branch_id: branchId,
                contact_id: contactId,
                status,
                start_date: dateFrom,
                end_date: dateTo,
                per_page: newPerPage,
            },
            { preserveState: true }
        );
    };

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get(
            '/sales/quotations',
            {
                search,
                branch_id: branchId,
                contact_id: contactId,
                status,
                start_date: dateFrom,
                end_date: dateTo,
                per_page: perPage,
            },
            { preserveState: true }
        );
    };

    const clearFilters = () => {
        setSearch('');
        setBranchId('');
        setContactId('');
        setStatus('');
        setDateFrom('');
        setDateTo('');
        router.get('/sales/quotations');
    };

    const handleDelete = (quotation) => {
        if (confirm(`هل أنت متأكد من حذف عرض السعر رقم ${quotation.quotation_number}؟`)) {
            router.delete(`/sales/quotations/${quotation.id}`);
        }
    };

    return (
        <AppLayout title="قائمة بيان الأسعار">
            <Head title="قائمة بيان الأسعار - عروض الأسعار" />

            <div className="space-y-6">
                {/* Header Section */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/sales/all" className="hover:text-[var(--color-action)] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">قائمة بيان الأسعار</span>
                        </div>
                        <h1 className="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-xl bg-blue-50 text-[var(--color-action)] flex items-center justify-center border border-blue-100 shadow-2xs">
                                <FileText className="w-5 h-5" />
                            </div>
                            <span>قائمة بيان الأسعار</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-1">
                            إدارة عروض وبيانات الأسعار المقدمة للعملاء وتحويلها لفواتير مبيعات
                        </p>
                    </div>

                    <div className="flex items-center gap-2.5">
                        <button
                            type="button"
                            onClick={() => setShowFilters(!showFilters)}
                            className="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                            aria-label="تصفية عروض الأسعار"
                            title="التصفية"
                        >
                            <Filter className="w-4 h-4 text-slate-500" />
                            <span>التصفية</span>
                        </button>

                        {/* زر + قائمة الاقتباس (أزرق - شاشة 9) */}
                        <Link
                            href="/sales/quotations/create"
                            className="inline-flex items-center gap-1.5 px-4 py-2 bg-[var(--color-action)] hover:opacity-90 text-white text-xs font-bold rounded-xl shadow-xs transition"
                            aria-label="إضافة عرض سعر جديد"
                            title="إضافة عرض سعر جديد"
                        >
                            <Plus className="w-4 h-4" />
                            <span>+ قائمة الاقتباس</span>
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
                            placeholder="ابحث برقم العرض أو العميل..."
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
                        <FilterSelect
                            label="الحالة"
                            value={status}
                            onChange={(e) => setStatus(e.target.value)}
                        >
                            <option value="">كل الحالات</option>
                            <option value="draft">مسودة</option>
                            <option value="sent">مرسل</option>
                            <option value="accepted">مقبول</option>
                            <option value="rejected">مرفوض</option>
                        </FilterSelect>
                    </FilterPanel>
                )}

                {/* Table Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                    <DataTableToolbar
                        title="قائمة بيان الأسعار"
                        filename="quotations"
                        columns={columns}
                        onToggleColumn={handleToggleColumn}
                        rows={quotations.data || []}
                        perPage={perPage}
                        onPerPageChange={handlePerPageChange}
                    />

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                <tr>
                                    {isColVisible('date') && <th className="px-4 py-3">تاريخ</th>}
                                    {isColVisible('quotation_number') && <th className="px-4 py-3">الرقم المرجعي</th>}
                                    {isColVisible('customer') && <th className="px-4 py-3">اسم العميل</th>}
                                    {isColVisible('contact_phone') && <th className="px-4 py-3">رقم الاتصال</th>}
                                    {isColVisible('branch') && <th className="px-4 py-3">الفرع</th>}
                                    {isColVisible('total_items') && <th className="px-4 py-3 text-center">مجموع العناصر</th>}
                                    {isColVisible('added_by') && <th className="px-4 py-3">أضيفت بواسطة</th>}
                                    {isColVisible('actions') && <th className="px-4 py-3 text-left">خيار</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 bg-white">
                                {quotations.data?.length === 0 ? (
                                    <tr>
                                        <td colSpan={columns.filter(c => c.visible !== false).length} className="px-4 py-12 text-center text-slate-500 font-medium">
                                            <FileText className="w-10 h-10 mx-auto text-slate-400 mb-2 opacity-50" />
                                            لا توجد عروض أسعار مسجلة تطابق معايير البحث.
                                        </td>
                                    </tr>
                                ) : (
                                    quotations.data.map((q) => (
                                        <tr key={q.id} className="hover:bg-slate-50/60 transition">
                                            {/* 1. تاريخ */}
                                            {isColVisible('date') && (
                                                <td className="px-4 py-3 text-slate-600 font-mono" dir="ltr">
                                                    {formatDate(q.date)}
                                                </td>
                                            )}

                                            {/* 2. الرقم المرجعي */}
                                            {isColVisible('quotation_number') && (
                                                <td className="px-4 py-3 font-semibold text-[var(--color-action)] font-mono">
                                                    <Link
                                                        href={`/sales/quotations/${q.id}`}
                                                        className="hover:underline flex items-center gap-1.5 font-bold"
                                                    >
                                                        <FileText className="w-3.5 h-3.5 text-[var(--color-action)]" />
                                                        <span>{q.quotation_number}</span>
                                                    </Link>
                                                </td>
                                            )}

                                            {/* 3. اسم العميل */}
                                            {isColVisible('customer') && (
                                                <td className="px-4 py-3 font-bold text-slate-900">
                                                    {q.contact?.name || 'عميل نقدي'}
                                                </td>
                                            )}

                                            {/* 4. رقم الاتصال */}
                                            {isColVisible('contact_phone') && (
                                                <td className="px-4 py-3 text-slate-600 font-mono text-[11px]" dir="ltr">
                                                    {q.contact?.phone || '-'}
                                                </td>
                                            )}

                                            {/* 5. الفرع */}
                                            {isColVisible('branch') && (
                                                <td className="px-4 py-3 text-slate-700">
                                                    {q.branch?.name || '-'}
                                                </td>
                                            )}

                                            {/* 6. مجموع العناصر */}
                                            {isColVisible('total_items') && (
                                                <td className="px-4 py-3 text-center font-bold font-mono text-slate-800">
                                                    {q.lines_count ?? 0}
                                                </td>
                                            )}

                                            {/* 7. أضيفت بواسطة */}
                                            {isColVisible('added_by') && (
                                                <td className="px-4 py-3 text-slate-600">
                                                    {q.user?.name || '-'}
                                                </td>
                                            )}

                                            {/* 8. خيار */}
                                            {isColVisible('actions') && (
                                                <td className="px-4 py-3 text-left">
                                                    <QuotationRowActions
                                                        quotation={q}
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
                    {quotations.links && (
                        <div className="p-3.5 bg-slate-50/80 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3.5">
                            <span className="text-xs text-slate-600 font-mono font-semibold">
                                عرض {quotations.from || 0} إلى {quotations.to || 0} من أصل {quotations.total || 0} عرض سعر
                            </span>
                            <Pagination links={quotations.links} />
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
