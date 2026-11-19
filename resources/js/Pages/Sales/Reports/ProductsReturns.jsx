import React, { useState } from 'react';
import { Head, router, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import DataTableToolbar from '@/Components/DataTableToolbar';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    Undo2,
    Search,
    Printer,
    Building2,
    User,
    Calendar,
    Filter,
    RotateCcw,
    TrendingDown,
    Package,
} from 'lucide-react';

export default function ProductsReturns({
    lines = { data: [] },
    summary = {},
    customers = [],
    branches = [],
    filters = {},
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [contactId, setContactId] = useState(filters.contact_id || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');

    // Common list tools: Columns visibility & Per Page (14 Reference Columns)
    const [perPage, setPerPage] = useState(Number(filters.per_page || lines.per_page || 15));
    const [columns, setColumns] = useState([
        { key: 'product', label: 'منتج', visible: true, accessor: l => l.product?.name || '-' },
        { key: 'sku', label: 'SKU', visible: true, accessor: l => l.product?.sku || '-' },
        { key: 'customer', label: 'اسم العميل', visible: true, accessor: l => l.sale_return?.contact?.name || 'عميل نقدي' },
        { key: 'contact_phone', label: 'رقم الاتصال', visible: true, accessor: l => l.sale_return?.contact?.phone || '-' },
        { key: 'return_number', label: 'الفاتورة رقم', visible: true, accessor: l => l.sale_return?.return_number || '-' },
        { key: 'date', label: 'تاريخ', visible: true, accessor: l => l.sale_return?.date || '-' },
        { key: 'return_type', label: 'نوع المرتجع', visible: true, accessor: l => l.sale_return?.original_sale_id ? 'مرتبط بفاتورة' : 'مباشر' },
        { key: 'quantity', label: 'الكمية', visible: true, accessor: l => `${Number(l.quantity)} ${l.unit?.name || ''}` },
        { key: 'unit_price', label: 'سعر الوحدة', visible: true, accessor: l => Number(l.unit_price || 0).toFixed(2) },
        { key: 'discount', label: 'الخصم', visible: true, accessor: l => Number(l.discount_amount || 0).toFixed(2) },
        { key: 'tax_amount', label: 'الضريبة', visible: true, accessor: l => Number(l.tax_amount || 0).toFixed(2) },
        { key: 'price_inc_tax', label: 'السعر شامل الضريبة', visible: true, accessor: l => Number(l.quantity > 0 ? (l.total_amount / l.quantity) : 0).toFixed(2) },
        { key: 'total_amount', label: 'المجموع', visible: true, accessor: l => Number(l.total_amount || 0).toFixed(2) },
        { key: 'payment_method', label: 'طريقة الدفع', visible: true, accessor: l => l.sale_return?.refund_method || 'نقدي' },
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
        router.get('/sales/reports/products-returns', {
            search,
            contact_id: contactId,
            branch_id: branchId,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: newPerPage,
        }, { preserveState: true });
    };

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get('/sales/reports/products-returns', {
            search,
            contact_id: contactId,
            branch_id: branchId,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: perPage,
        }, { preserveState: true });
    };

    const handleReset = () => {
        setSearch('');
        setContactId('');
        setBranchId('');
        setDateFrom('');
        setDateTo('');
        router.get('/sales/reports/products-returns', {}, { preserveState: true });
    };

    // تجميع كميات الوحدات لصف المجاميع
    const unitQuantities = (lines.data || []).reduce((acc, row) => {
        const unitName = row.unit?.name || 'قطعة';
        acc[unitName] = (acc[unitName] || 0) + Number(row.quantity || 0);
        return acc;
    }, {});

    const unitQuantitiesText = Object.entries(unitQuantities)
        .map(([unit, qty]) => `${qty} ${unit}`)
        .join(' / ') || `${summary.total_quantity || 0} قطعة`;

    return (
        <AppLayout title="تقرير مرتجع المنتجات">
            <Head title="تقرير مرتجع المنتجات" />

            <div className="space-y-6">
                {/* Header & Breadcrumbs */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/" className="hover:text-[#1E6CB6] transition">الرئيسية</Link>
                            <span>/</span>
                            <Link href="/sales/all" className="hover:text-[#1E6CB6] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">تقرير مرتجع المنتجات</span>
                        </div>
                        <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-xl bg-rose-50 border border-rose-200 flex items-center justify-center text-rose-600">
                                <Undo2 className="w-5 h-5" />
                            </div>
                            <span>تقرير مرتجع المنتجات</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-0.5">تحليل وتفصيل كافة الأصناف المسترجعة وقيمتها وأسبابها وطرق إرجاعها</p>
                    </div>

                    <div className="flex items-center gap-2">
                        <button
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-2xs transition"
                        >
                            <Printer className="w-4 h-4 text-slate-500" />
                            <span>طباعة التقرير</span>
                        </button>
                    </div>
                </div>

                {/* Quick Metric Cards */}
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 print:hidden">
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
                        <span className="text-xs text-slate-500 font-semibold block">إجمالي الكميات المرتجعة</span>
                        <div className="text-xl font-bold text-rose-600 mt-1 font-mono">
                            {Number(summary.total_quantity || 0).toLocaleString()}
                        </div>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
                        <span className="text-xs text-slate-500 font-semibold block">إجمالي قيمة المرتجعات</span>
                        <div className="text-xl font-bold text-rose-700 mt-1 font-mono">
                            {formatCurrency(summary.total_amount)}
                        </div>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
                        <span className="text-xs text-slate-500 font-semibold block">ضريبة المرتجعات</span>
                        <div className="text-xl font-bold text-slate-700 mt-1 font-mono">
                            {formatCurrency(summary.total_tax)}
                        </div>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
                        <span className="text-xs text-slate-500 font-semibold block">عدد العمليات</span>
                        <div className="text-xl font-bold text-slate-900 mt-1 font-mono">
                            {summary.count || lines.total || 0}
                        </div>
                    </div>
                </div>

                {/* Filters */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs print:hidden">
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">بحث</label>
                            <div className="relative">
                                <Search className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="اسم الصنف أو رقم المرتجع..."
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">العميل</label>
                            <div className="relative">
                                <User className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={contactId}
                                    onChange={(e) => setContactId(e.target.value)}
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
                                >
                                    <option value="">كل العملاء</option>
                                    {customers.map((c) => (
                                        <option key={c.id} value={c.id}>{c.name}</option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">الفرع</label>
                            <div className="relative">
                                <Building2 className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={branchId}
                                    onChange={(e) => setBranchId(e.target.value)}
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
                                >
                                    <option value="">كل الفروع</option>
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">من تاريخ</label>
                            <input
                                type="date"
                                dir="ltr"
                                lang="en-CA"
                                value={dateFrom}
                                onChange={(e) => setDateFrom(e.target.value)}
                                className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
                            />
                        </div>

                        <div className="flex gap-2">
                            <button
                                type="submit"
                                className="flex-1 flex items-center justify-center gap-1.5 px-4 py-2 bg-[#1E6CB6] hover:bg-[#165896] text-white rounded-xl text-xs font-bold shadow-xs transition"
                            >
                                <Filter className="w-3.5 h-3.5" />
                                <span>تطبيق</span>
                            </button>
                            <button
                                type="button"
                                onClick={handleReset}
                                className="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition flex items-center gap-1"
                            >
                                <RotateCcw className="w-3.5 h-3.5" />
                                <span>مسح</span>
                            </button>
                        </div>
                    </form>
                </div>

                {/* Table Card (14 Reference Columns) */}
                <div className="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-2xs">
                    <DataTableToolbar
                        title="تقرير مرتجع المنتجات"
                        filename="products_returns_report"
                        columns={columns}
                        onToggleColumn={handleToggleColumn}
                        rows={lines.data || []}
                        perPage={perPage}
                        onPerPageChange={handlePerPageChange}
                    />

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200/90 whitespace-nowrap">
                                <tr>
                                    {isColVisible('product') && <th className="px-4 py-3.5">منتج</th>}
                                    {isColVisible('sku') && <th className="px-4 py-3.5">SKU</th>}
                                    {isColVisible('customer') && <th className="px-4 py-3.5">اسم العميل</th>}
                                    {isColVisible('contact_phone') && <th className="px-4 py-3.5">رقم الاتصال</th>}
                                    {isColVisible('return_number') && <th className="px-4 py-3.5">الفاتورة رقم</th>}
                                    {isColVisible('date') && <th className="px-4 py-3.5">تاريخ</th>}
                                    {isColVisible('return_type') && <th className="px-4 py-3.5 text-center">نوع المرتجع</th>}
                                    {isColVisible('quantity') && <th className="px-4 py-3.5 text-center">الكمية</th>}
                                    {isColVisible('unit_price') && <th className="px-4 py-3.5 text-left">سعر الوحدة</th>}
                                    {isColVisible('discount') && <th className="px-4 py-3.5 text-left">الخصم</th>}
                                    {isColVisible('tax_amount') && <th className="px-4 py-3.5 text-left">الضريبة</th>}
                                    {isColVisible('price_inc_tax') && <th className="px-4 py-3.5 text-left">السعر شامل الضريبة</th>}
                                    {isColVisible('total_amount') && <th className="px-4 py-3.5 text-left">المجموع</th>}
                                    {isColVisible('payment_method') && <th className="px-4 py-3.5 text-center">طريقة الدفع</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 whitespace-nowrap">
                                {lines.data && lines.data.length > 0 ? (
                                    lines.data.map((l) => (
                                        <tr key={l.id} className="hover:bg-slate-50/80 transition">
                                            {isColVisible('product') && (
                                                <td className="px-4 py-3 font-bold text-slate-900">
                                                    {l.product?.name || '-'}
                                                </td>
                                            )}
                                            {isColVisible('sku') && (
                                                <td className="px-4 py-3 font-mono text-[#1E6CB6]">
                                                    {l.product?.sku || '-'}
                                                </td>
                                            )}
                                            {isColVisible('customer') && (
                                                <td className="px-4 py-3 text-slate-800 font-medium">
                                                    {l.sale_return?.contact?.name || 'عميل نقدي'}
                                                </td>
                                            )}
                                            {isColVisible('contact_phone') && (
                                                <td className="px-4 py-3 font-mono text-slate-600" dir="ltr">
                                                    {l.sale_return?.contact?.phone || '—'}
                                                </td>
                                            )}
                                            {isColVisible('return_number') && (
                                                <td className="px-4 py-3 font-mono font-bold text-rose-600">
                                                    {l.sale_return?.return_number || '-'}
                                                </td>
                                            )}
                                            {isColVisible('date') && (
                                                <td className="px-4 py-3 text-slate-600 font-mono text-[11px]" dir="ltr">
                                                    {formatDate(l.sale_return?.date)}
                                                </td>
                                            )}
                                            {isColVisible('return_type') && (
                                                <td className="px-4 py-3 text-center">
                                                    <span className="px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                                        {l.sale_return?.original_sale_id ? 'مرتبط بفاتورة' : 'مباشر'}
                                                    </span>
                                                </td>
                                            )}
                                            {isColVisible('quantity') && (
                                                <td className="px-4 py-3 text-center font-bold text-rose-600 font-mono">
                                                    {Number(l.quantity)} {l.unit?.name || ''}
                                                </td>
                                            )}
                                            {isColVisible('unit_price') && (
                                                <td className="px-4 py-3 text-left font-mono text-slate-700">
                                                    {formatCurrency(l.unit_price)}
                                                </td>
                                            )}
                                            {isColVisible('discount') && (
                                                <td className="px-4 py-3 text-left font-mono text-slate-600">
                                                    {formatCurrency(l.discount_amount || 0)}
                                                </td>
                                            )}
                                            {isColVisible('tax_amount') && (
                                                <td className="px-4 py-3 text-left font-mono text-slate-600">
                                                    {formatCurrency(l.tax_amount)}
                                                </td>
                                            )}
                                            {isColVisible('price_inc_tax') && (
                                                <td className="px-4 py-3 text-left font-mono text-slate-800">
                                                    {formatCurrency(Number(l.quantity > 0 ? (l.total_amount / l.quantity) : 0))}
                                                </td>
                                            )}
                                            {isColVisible('total_amount') && (
                                                <td className="px-4 py-3 text-left font-bold text-rose-700 font-mono">
                                                    {formatCurrency(l.total_amount)}
                                                </td>
                                            )}
                                            {isColVisible('payment_method') && (
                                                <td className="px-4 py-3 text-center">
                                                    <span className="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-50 text-[#1E6CB6] border border-blue-200">
                                                        {l.sale_return?.refund_method || 'نقدي'}
                                                    </span>
                                                </td>
                                            )}
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan={columns.filter(c => c.visible !== false).length} className="text-center py-10 text-slate-500 font-medium">
                                            لا توجد مرتجعات مطابقة لمعايير البحث
                                        </td>
                                    </tr>
                                )}
                            </tbody>

                            {/* صف الإجمالي السفلي طبقاً للمرجع */}
                            {lines.data && lines.data.length > 0 && (
                                <tfoot className="bg-slate-100/90 font-bold text-slate-900 border-t-2 border-slate-300">
                                    <tr>
                                        <td colSpan={6} className="px-4 py-3 text-right">
                                            المجموع:
                                        </td>
                                        <td colSpan={2} className="px-4 py-3 text-center text-rose-700 font-mono font-black text-xs">
                                            {unitQuantitiesText}
                                        </td>
                                        <td colSpan={2} className="px-4 py-3"></td>
                                        <td className="px-4 py-3 text-left font-mono text-slate-700">
                                            {formatCurrency(summary.total_tax)}
                                        </td>
                                        <td></td>
                                        <td className="px-4 py-3 text-left font-mono font-black text-rose-700 text-sm">
                                            {formatCurrency(summary.total_amount)}
                                        </td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            )}
                        </table>
                    </div>

                    {/* Pagination */}
                    {lines.links && lines.links.length > 3 && (
                        <div className="px-4 py-3 border-t border-slate-200/80 bg-slate-50/50 flex justify-center gap-1.5 print:hidden">
                            {lines.links.map((link, idx) => (
                                <button
                                    key={idx}
                                    onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                                    disabled={!link.url}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                    className={`px-3 py-1 rounded-lg text-xs font-bold transition ${
                                        link.active
                                            ? 'bg-[#1E6CB6] text-white shadow-2xs'
                                            : link.url
                                            ? 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'
                                            : 'text-slate-400 cursor-not-allowed'
                                    }`}
                                />
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
