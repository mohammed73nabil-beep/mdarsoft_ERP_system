import React, { useState, useRef, useEffect } from 'react';
import { Head, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    CornerUpLeft,
    Search,
    Printer,
    Download,
    Columns,
    Filter,
    ChevronDown,
    Building2,
    Calendar,
    ShoppingBag,
} from 'lucide-react';

export default function ProductsReturnsReport({
    returns,
    suppliers = [],
    metrics = {},
    filters = {},
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [contactId, setContactId] = useState(filters.contact_id || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');
    const [perPage, setPerPage] = useState(filters.per_page || 25);

    const [showFilters, setShowFilters] = useState(true);
    const [showColumnMenu, setShowColumnMenu] = useState(false);
    const columnMenuRef = useRef(null);

    // Columns matching Ultra Soft ERP Screen 9
    const [visibleColumns, setVisibleColumns] = useState({
        product: true,
        sku: true,
        supplier: true,
        reference: true,
        date: true,
        return_type: true,
        quantity: true,
        unit_cost: true,
        total: true,
        payment_method: true,
    });

    useEffect(() => {
        const handleClickOutside = (e) => {
            if (columnMenuRef.current && !columnMenuRef.current.contains(e.target)) {
                setShowColumnMenu(false);
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    const toggleColumn = (col) => {
        setVisibleColumns((prev) => ({ ...prev, [col]: !prev[col] }));
    };

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get('/purchases/reports/products-returns', {
            search,
            contact_id: contactId,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: perPage,
        }, { preserveState: true });
    };

    const handleReset = () => {
        setSearch('');
        setContactId('');
        setDateFrom('');
        setDateTo('');
        setPerPage(25);
        router.get('/purchases/reports/products-returns', {}, { preserveState: true });
    };

    const handlePerPageChange = (val) => {
        setPerPage(val);
        router.get('/purchases/reports/products-returns', {
            search,
            contact_id: contactId,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: val,
        }, { preserveState: true });
    };

    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    const getRefundLabel = (status) => {
        switch (status) {
            case 'credited':
                return 'خصم من الحساب';
            case 'refunded':
                return 'مسترد نقداً';
            case 'pending':
            default:
                return 'قيد التسوية';
        }
    };

    const exportToCsv = () => {
        const rows = returns.data || [];
        if (rows.length === 0) {
            alert('لا توجد بيانات متاحة للتصدير');
            return;
        }

        const headers = ['منتج', 'SKU', 'المورد', 'الرقم المرجعي', 'تاريخ', 'نوع المرتجع', 'الكمية', 'سعر شراء الوحدة', 'المجموع', 'طريقة الدفع'];
        const csvRows = [
            headers.join(','),
            ...rows.map((r) => [
                `"${r.product?.name || ''}"`,
                `"${r.product?.sku || ''}"`,
                `"${r.purchase_return?.contact?.name || ''}"`,
                `"${r.purchase_return?.return_number || ''}"`,
                `"${r.purchase_return?.date || ''}"`,
                `"مرتجع مشتريات"`,
                `"${Number(r.quantity || 0).toFixed(2)}"`,
                `"${Number(r.unit_cost || 0).toFixed(2)}"`,
                `"${Number(r.total_amount || 0).toFixed(2)}"`,
                `"${getRefundLabel(r.purchase_return?.refund_status)}"`,
            ].join(',')),
        ];

        const blob = new Blob(['\uFEFF' + csvRows.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `products_returns_report_${new Date().toISOString().split('T')[0]}.csv`;
        a.click();
        URL.revokeObjectURL(url);
    };

    return (
        <AppLayout>
            <Head title="تقرير مرتجع المنتجات" />

            <div className="space-y-6 text-sm text-right">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs print:hidden">
                    <div className="flex items-center gap-3.5">
                        <div className="p-3 bg-rose-50 rounded-2xl border border-rose-100 text-rose-600 shadow-2xs">
                            <CornerUpLeft className="w-6 h-6" />
                        </div>
                        <div>
                            <h1 className="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">تقرير مرتجع المنتجات</h1>
                            <p className="text-xs sm:text-sm font-medium text-slate-500 mt-0.5">تفاصيل بنود المنتجات المرتجعة للموردين مع أسعار الشراء وطرق التسوية</p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2.5">
                        <button
                            type="button"
                            onClick={() => setShowFilters(!showFilters)}
                            className="inline-flex items-center gap-2 px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-bold rounded-xl transition"
                        >
                            <Filter className="w-4 h-4 text-slate-500" />
                            {showFilters ? 'إخفاء التصفية' : 'إظهار التصفية'}
                        </button>
                    </div>
                </div>

                {/* Filter Section */}
                {showFilters && (
                    <div className="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs print:hidden transition-all">
                        <form onSubmit={handleFilter} className="space-y-4">
                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                                {/* Search */}
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1.5">بحث بالمنتج أو SKU أو رقم المرتجع</label>
                                    <div className="relative">
                                        <Search className="w-4 h-4 text-slate-400 absolute right-3 top-3" />
                                        <input
                                            type="text"
                                            value={search}
                                            onChange={(e) => setSearch(e.target.value)}
                                            placeholder="اسم المنتج، SKU، رقم المرتجع..."
                                            className="w-full pl-3 pr-9 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 font-medium transition"
                                        />
                                    </div>
                                </div>

                                {/* Supplier */}
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1.5">المورد</label>
                                    <select
                                        value={contactId}
                                        onChange={(e) => setContactId(e.target.value)}
                                        className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 font-medium transition"
                                    >
                                        <option value="">كل الموردين</option>
                                        {suppliers.map((s) => (
                                            <option key={s.id} value={s.id}>{s.name}</option>
                                        ))}
                                    </select>
                                </div>

                                {/* Date From */}
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1.5">من تاريخ</label>
                                    <input
                                        type="date"
                                        value={dateFrom}
                                        onChange={(e) => setDateFrom(e.target.value)}
                                        className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 font-medium transition"
                                    />
                                </div>

                                {/* Date To */}
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1.5">إلى تاريخ</label>
                                    <input
                                        type="date"
                                        value={dateTo}
                                        onChange={(e) => setDateTo(e.target.value)}
                                        className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 font-medium transition"
                                    />
                                </div>
                            </div>

                            <div className="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                                <button
                                    type="button"
                                    onClick={handleReset}
                                    className="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition"
                                >
                                    إعادة ضبط
                                </button>
                                <button
                                    type="submit"
                                    className="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow-xs transition"
                                >
                                    تطبيق التصفية
                                </button>
                            </div>
                        </form>
                    </div>
                )}

                {/* Table Section */}
                <div className="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    {/* Action Bar */}
                    <div className="p-4 sm:p-5 border-b border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-4">
                        <div className="flex items-center gap-2">
                            <span className="text-xs font-bold text-slate-600">عرض</span>
                            <select
                                value={perPage}
                                onChange={(e) => handlePerPageChange(Number(e.target.value))}
                                className="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold text-slate-800 focus:outline-none"
                            >
                                <option value={10}>10</option>
                                <option value={25}>25</option>
                                <option value={50}>50</option>
                                <option value={100}>100</option>
                            </select>
                            <span className="text-xs font-bold text-slate-600">إدخالات</span>
                        </div>

                        {/* Export & Columns Tools */}
                        <div className="flex items-center gap-2 flex-wrap justify-end">
                            <button
                                type="button"
                                onClick={exportToCsv}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold transition border border-slate-200"
                            >
                                <Download className="w-3.5 h-3.5" />
                                تصدير إلى CSV
                            </button>

                            <button
                                type="button"
                                onClick={() => window.print()}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold transition border border-slate-200"
                            >
                                <Printer className="w-3.5 h-3.5" />
                                طباعة
                            </button>

                            {/* Column Visibility */}
                            <div className="relative" ref={columnMenuRef}>
                                <button
                                    type="button"
                                    onClick={() => setShowColumnMenu(!showColumnMenu)}
                                    className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold transition border border-slate-200"
                                >
                                    <Columns className="w-3.5 h-3.5" />
                                    رؤية العمود
                                    <ChevronDown className="w-3 h-3 mr-0.5" />
                                </button>

                                {showColumnMenu && (
                                    <div className="absolute left-0 mt-1.5 w-48 bg-white border border-slate-200 rounded-xl shadow-lg p-2 z-30 space-y-1">
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.product} onChange={() => toggleColumn('product')} className="rounded text-rose-600" />
                                            منتج
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.sku} onChange={() => toggleColumn('sku')} className="rounded text-rose-600" />
                                            SKU
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.supplier} onChange={() => toggleColumn('supplier')} className="rounded text-rose-600" />
                                            المورد
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.reference} onChange={() => toggleColumn('reference')} className="rounded text-rose-600" />
                                            الرقم المرجعي
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.date} onChange={() => toggleColumn('date')} className="rounded text-rose-600" />
                                            تاريخ
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.return_type} onChange={() => toggleColumn('return_type')} className="rounded text-rose-600" />
                                            نوع المرتجع
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.quantity} onChange={() => toggleColumn('quantity')} className="rounded text-rose-600" />
                                            الكمية
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.unit_cost} onChange={() => toggleColumn('unit_cost')} className="rounded text-rose-600" />
                                            سعر شراء الوحدة
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.total} onChange={() => toggleColumn('total')} className="rounded text-rose-600" />
                                            المجموع
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.payment_method} onChange={() => toggleColumn('payment_method')} className="rounded text-rose-600" />
                                            طريقة الدفع
                                        </label>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Table Data */}
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-bold select-none">
                                <tr>
                                    {visibleColumns.product && <th className="py-3 px-4">منتج ⇅</th>}
                                    {visibleColumns.sku && <th className="py-3 px-4 font-mono">SKU ⇅</th>}
                                    {visibleColumns.supplier && <th className="py-3 px-4">المورد ⇅</th>}
                                    {visibleColumns.reference && <th className="py-3 px-4 font-mono">الرقم المرجعي ⇅</th>}
                                    {visibleColumns.date && <th className="py-3 px-4">تاريخ ⇅</th>}
                                    {visibleColumns.return_type && <th className="py-3 px-4">نوع المرتجع ⇅</th>}
                                    {visibleColumns.quantity && <th className="py-3 px-4 text-center">الكمية ⇅</th>}
                                    {visibleColumns.unit_cost && <th className="py-3 px-4">سعر شراء الوحدة ⇅</th>}
                                    {visibleColumns.total && <th className="py-3 px-4 text-left">المجموع ⇅</th>}
                                    {visibleColumns.payment_method && <th className="py-3 px-4">طريقة الدفع ⇅</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 text-slate-700 font-medium">
                                {returns.data && returns.data.length > 0 ? (
                                    returns.data.map((row) => (
                                        <tr key={row.id} className="hover:bg-slate-50/70 transition">
                                            {visibleColumns.product && (
                                                <td className="py-3 px-4 font-bold text-slate-900">
                                                    {row.product?.name}
                                                </td>
                                            )}
                                            {visibleColumns.sku && (
                                                <td className="py-3 px-4 font-mono text-slate-500">
                                                    {row.product?.sku || '—'}
                                                </td>
                                            )}
                                            {visibleColumns.supplier && (
                                                <td className="py-3 px-4 text-slate-800">
                                                    {row.purchase_return?.contact?.name || '—'}
                                                </td>
                                            )}
                                            {visibleColumns.reference && (
                                                <td className="py-3 px-4 font-mono font-bold text-rose-700">
                                                    {row.purchase_return?.return_number}
                                                </td>
                                            )}
                                            {visibleColumns.date && (
                                                <td className="py-3 px-4 font-mono text-slate-600">
                                                    {row.purchase_return?.date}
                                                </td>
                                            )}
                                            {visibleColumns.return_type && (
                                                <td className="py-3 px-4 text-slate-600">
                                                    مرتجع مشتريات
                                                </td>
                                            )}
                                            {visibleColumns.quantity && (
                                                <td className="py-3 px-4 text-center font-mono font-bold text-rose-700">
                                                    {Number(row.quantity).toLocaleString()}
                                                </td>
                                            )}
                                            {visibleColumns.unit_cost && (
                                                <td className="py-3 px-4 font-mono text-slate-700">
                                                    {formatCurrency(row.unit_cost)}
                                                </td>
                                            )}
                                            {visibleColumns.total && (
                                                <td className="py-3 px-4 text-left font-bold text-slate-900 font-mono">
                                                    {formatCurrency(row.total_amount)}
                                                </td>
                                            )}
                                            {visibleColumns.payment_method && (
                                                <td className="py-3 px-4 font-medium text-slate-700">
                                                    {getRefundLabel(row.purchase_return?.refund_status)}
                                                </td>
                                            )}
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan={10} className="py-12 text-center text-slate-400 font-medium">
                                            لا توجد بيانات متاحة في الجدول
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                            {/* Summary Footer Row */}
                            {returns.data && returns.data.length > 0 && (
                                <tfoot className="bg-slate-50/90 border-t-2 border-slate-200 text-xs font-bold text-slate-900">
                                    <tr>
                                        <td colSpan={visibleColumns.product ? 6 : 5} className="py-3 px-4 text-right">
                                            المجموع:
                                        </td>
                                        {visibleColumns.quantity && (
                                            <td className="py-3 px-4 text-center font-mono text-rose-700">
                                                {Number(metrics.total_quantity || 0).toLocaleString()}
                                            </td>
                                        )}
                                        {visibleColumns.unit_cost && <td></td>}
                                        {visibleColumns.total && (
                                            <td className="py-3 px-4 text-left font-mono font-black text-rose-700">
                                                {formatCurrency(metrics.total_amount)}
                                            </td>
                                        )}
                                        {visibleColumns.payment_method && <td></td>}
                                    </tr>
                                </tfoot>
                            )}
                        </table>
                    </div>

                    {/* Pagination */}
                    {returns.links && (
                        <div className="p-4 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                            <span className="text-slate-500 font-medium">
                                عرض {returns.from || 0} إلى {returns.to || 0} من {returns.total || 0} إدخالات
                            </span>
                            <div className="flex items-center gap-1">
                                {returns.links.map((link, idx) => (
                                    <button
                                        key={idx}
                                        disabled={!link.url}
                                        onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                        className={`px-3 py-1.5 rounded-lg border text-xs font-bold transition ${
                                            link.active
                                                ? 'bg-rose-600 text-white border-rose-600 shadow-2xs'
                                                : link.url
                                                ? 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200'
                                                : 'bg-slate-50 text-slate-300 border-slate-100 cursor-not-allowed'
                                        }`}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
