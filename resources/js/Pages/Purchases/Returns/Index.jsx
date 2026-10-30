import React, { useState, useRef, useEffect } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    CornerUpLeft,
    Plus,
    Search,
    Calendar,
    Building2,
    Warehouse,
    UserCheck,
    Eye,
    Receipt,
    FileText,
    ShoppingBag,
    X,
    Printer,
    Download,
    Columns,
    Filter,
    ChevronDown,
    CheckCircle,
    Clock,
    DollarSign,
    RotateCcw,
} from 'lucide-react';

export default function PurchaseReturnsIndex({
    returns,
    filters = {},
    metrics = {},
    branches = [],
    warehouses = [],
    suppliers = [],
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [warehouseId, setWarehouseId] = useState(filters.warehouse_id || '');
    const [contactId, setContactId] = useState(filters.contact_id || '');
    const [refundStatus, setRefundStatus] = useState(filters.refund_status || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');

    const [showFilters, setShowFilters] = useState(true);
    const [showColumnMenu, setShowColumnMenu] = useState(false);
    const [selectedReturnForModal, setSelectedReturnForModal] = useState(null);
    const columnMenuRef = useRef(null);

    // Columns visibility state
    const [visibleColumns, setVisibleColumns] = useState({
        actions: true,
        date: true,
        return_number: true,
        original_purchase: true,
        branch: true,
        supplier: true,
        refund_status: true,
        total_amount: true,
        tax_amount: true,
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

    const toggleColumn = (key) => {
        setVisibleColumns((prev) => ({ ...prev, [key]: !prev[key] }));
    };

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get(
            '/purchases/returns',
            {
                search,
                branch_id: branchId,
                warehouse_id: warehouseId,
                contact_id: contactId,
                refund_status: refundStatus,
                date_from: dateFrom,
                date_to: dateTo,
            },
            { preserveState: true }
        );
    };

    const handleReset = () => {
        setSearch('');
        setBranchId('');
        setWarehouseId('');
        setContactId('');
        setRefundStatus('');
        setDateFrom('');
        setDateTo('');
        router.get('/purchases/returns', {}, { preserveState: true });
    };

    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    const exportToCsv = () => {
        const rows = returns.data || [];
        if (rows.length === 0) {
            alert('لا توجد بيانات متاحة للتصدير');
            return;
        }

        const headers = ['الرقم المرجعي', 'التاريخ', 'فاتورة الشراء الأصلية', 'الفرع', 'المورد', 'حالة الاسترداد', 'إجمالي المرتجع', 'الضريبة'];
        const csvRows = [
            headers.join(','),
            ...rows.map((r) => [
                `"${r.return_number || ''}"`,
                `"${r.date || ''}"`,
                `"${r.original_purchase?.order_number || ''}"`,
                `"${r.branch?.name || ''}"`,
                `"${r.contact?.name || ''}"`,
                `"${r.refund_status === 'credited' ? 'مخصوم من الحساب' : r.refund_status === 'refunded' ? 'مسترد نقداً' : 'معلق'}"`,
                `"${Number(r.total_amount || 0).toFixed(2)}"`,
                `"${Number(r.tax_amount || 0).toFixed(2)}"`,
            ].join(',')),
        ];

        const blob = new Blob(['\uFEFF' + csvRows.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `purchase_returns_${new Date().toISOString().split('T')[0]}.csv`;
        a.click();
        URL.revokeObjectURL(url);
    };

    const getRefundStatusBadge = (status) => {
        switch (status) {
            case 'credited':
                return (
                    <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <CheckCircle className="w-3 h-3 text-emerald-600" />
                        مخصوم من الحساب
                    </span>
                );
            case 'refunded':
                return (
                    <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-sky-50 text-sky-700 border border-sky-200">
                        <DollarSign className="w-3 h-3 text-sky-600" />
                        مسترد نقداً
                    </span>
                );
            case 'pending':
            default:
                return (
                    <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                        <Clock className="w-3 h-3 text-amber-600" />
                        معلق
                    </span>
                );
        }
    };

    return (
        <AppLayout>
            <Head title="قائمة مرتجع المشتريات" />

            <div className="space-y-6 text-sm text-right">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs print:hidden">
                    <div className="flex items-center gap-3.5">
                        <div className="p-3 bg-rose-50 rounded-2xl border border-rose-100 text-rose-600 shadow-2xs">
                            <CornerUpLeft className="w-6 h-6" />
                        </div>
                        <div>
                            <h1 className="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">جميع مرتجع المشتريات</h1>
                            <p className="text-xs sm:text-sm font-medium text-slate-500 mt-0.5">إدارة البضاعة المسترجعة للموردين وتخفيض رصيد المديونية</p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2.5 flex-wrap">
                        <Link
                            href="/purchases/list"
                            className="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                        >
                            <ShoppingBag className="w-4 h-4 text-emerald-600" />
                            فواتير المشتريات
                        </Link>
                        <Link
                            href="/purchases/returns/create"
                            className="inline-flex items-center gap-2 px-4 py-2.5 bg-[#E11D48] hover:bg-[#BE123C] text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs hover:shadow transition"
                        >
                            <Plus className="w-4 h-4 stroke-[2.5]" />
                            + إضافة مرتجع
                        </Link>
                    </div>
                </div>

                {/* Metrics */}
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 print:hidden">
                    <div className="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs hover:shadow-md transition">
                        <div className="flex items-center justify-between mb-2">
                            <span className="text-xs font-bold text-slate-600">إجمالي المرتجعات</span>
                            <div className="p-2 rounded-xl bg-rose-50 text-rose-600 border border-rose-100">
                                <CornerUpLeft className="w-4 h-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-black text-rose-600 font-mono tracking-tight">
                            {formatCurrency(metrics.total_returns)}
                        </div>
                        <div className="text-xs font-semibold text-slate-500 mt-1">
                            مسترد من حسابات الموردين
                        </div>
                    </div>

                    <div className="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs hover:shadow-md transition">
                        <div className="flex items-center justify-between mb-2">
                            <span className="text-xs font-bold text-slate-600">الضريبة المستردة</span>
                            <div className="p-2 rounded-xl bg-amber-50 text-amber-600 border border-amber-100">
                                <Receipt className="w-4 h-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-black text-amber-600 font-mono tracking-tight">
                            {formatCurrency(metrics.total_tax)}
                        </div>
                        <div className="text-xs font-semibold text-slate-500 mt-1">
                            ضريبة القيمة المضافة المخفضة
                        </div>
                    </div>

                    <div className="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs hover:shadow-md transition">
                        <div className="flex items-center justify-between mb-2">
                            <span className="text-xs font-bold text-slate-600">عدد سندات الإرجاع</span>
                            <div className="p-2 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100">
                                <FileText className="w-4 h-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-black text-slate-900 font-mono tracking-tight">
                            {returns.total || 0}
                        </div>
                        <div className="text-xs font-semibold text-slate-500 mt-1">
                            عمليات إرجاع للموردين
                        </div>
                    </div>
                </div>

                {/* Filter & Toolbar */}
                <div className="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs space-y-4 print:hidden">
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <button
                            type="button"
                            onClick={() => setShowFilters(!showFilters)}
                            className="inline-flex items-center gap-2 text-xs font-bold text-rose-600 hover:text-rose-700 transition"
                        >
                            <Filter className="w-4 h-4" />
                            {showFilters ? 'إخفاء التصفية' : 'إظهار التصفية'}
                        </button>

                        {/* Toolbar: Export, Print, Columns */}
                        <div className="flex items-center gap-2 flex-wrap">
                            <button
                                type="button"
                                onClick={exportToCsv}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold border border-slate-200 shadow-2xs transition"
                                title="تصدير إلى CSV"
                            >
                                <Download className="w-3.5 h-3.5 text-emerald-600" />
                                <span>تصدير إلى CSV</span>
                            </button>

                            <button
                                type="button"
                                onClick={() => window.print()}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold border border-slate-200 shadow-2xs transition"
                                title="طباعة الجدول"
                            >
                                <Printer className="w-3.5 h-3.5 text-blue-600" />
                                <span>طباعة</span>
                            </button>

                            <div className="relative" ref={columnMenuRef}>
                                <button
                                    type="button"
                                    onClick={() => setShowColumnMenu(!showColumnMenu)}
                                    className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold border border-slate-200 shadow-2xs transition"
                                >
                                    <Columns className="w-3.5 h-3.5 text-slate-600" />
                                    <span>رؤية العمود</span>
                                    <ChevronDown className="w-3 h-3 text-slate-400" />
                                </button>

                                {showColumnMenu && (
                                    <div className="absolute left-0 mt-2 w-52 bg-white rounded-xl shadow-xl border border-slate-200 p-2.5 z-50 text-xs space-y-1">
                                        <div className="text-[11px] font-bold text-slate-500 px-2 py-1 border-b border-slate-100">
                                            الأعمدة المعروضة
                                        </div>
                                        {[
                                            { key: 'date', label: 'التاريخ' },
                                            { key: 'return_number', label: 'الرقم المرجعي' },
                                            { key: 'original_purchase', label: 'المشتريات الأصل' },
                                            { key: 'branch', label: 'الفرع' },
                                            { key: 'supplier', label: 'المورد' },
                                            { key: 'refund_status', label: 'حالة الاسترداد' },
                                            { key: 'total_amount', label: 'المجموع' },
                                            { key: 'tax_amount', label: 'الضريبة' },
                                        ].map((col) => (
                                            <label
                                                key={col.key}
                                                className="flex items-center gap-2 p-1.5 hover:bg-slate-50 rounded-lg cursor-pointer text-xs font-medium text-slate-700"
                                            >
                                                <input
                                                    type="checkbox"
                                                    checked={visibleColumns[col.key]}
                                                    onChange={() => toggleColumn(col.key)}
                                                    className="w-3.5 h-3.5 rounded text-rose-600 border-slate-300 focus:ring-0"
                                                />
                                                <span>{col.label}</span>
                                            </label>
                                        ))}
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>

                    {showFilters && (
                        <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-3 pt-3 border-t border-slate-100">
                            <div className="lg:col-span-2">
                                <div className="relative">
                                    <Search className="w-4 h-4 text-slate-400 absolute right-3 top-3.5" />
                                    <input
                                        type="text"
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        placeholder="بحث ... (رقم، مورد، ملاحظات)"
                                        className="w-full pl-3 pr-9 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-rose-500 transition"
                                    />
                                </div>
                            </div>

                            <div>
                                <select
                                    value={contactId}
                                    onChange={(e) => setContactId(e.target.value)}
                                    className="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-rose-500 transition"
                                >
                                    <option value="">كل الموردين</option>
                                    {suppliers.map((s) => (
                                        <option key={s.id} value={s.id}>{s.name}</option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <select
                                    value={warehouseId}
                                    onChange={(e) => setWarehouseId(e.target.value)}
                                    className="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-rose-500 transition"
                                >
                                    <option value="">كل المستودعات</option>
                                    {warehouses.map((w) => (
                                        <option key={w.id} value={w.id}>{w.name}</option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <select
                                    value={refundStatus}
                                    onChange={(e) => setRefundStatus(e.target.value)}
                                    className="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-rose-500 transition"
                                >
                                    <option value="">كل حالات الاسترداد</option>
                                    <option value="credited">مخصوم من الحساب (دائن)</option>
                                    <option value="refunded">مسترد نقداً</option>
                                    <option value="pending">معلق</option>
                                </select>
                            </div>

                            <div>
                                <input
                                    type="date"
                                    value={dateFrom}
                                    onChange={(e) => setDateFrom(e.target.value)}
                                    className="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-rose-500 transition"
                                />
                            </div>

                            <div>
                                <input
                                    type="date"
                                    value={dateTo}
                                    onChange={(e) => setDateTo(e.target.value)}
                                    className="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-rose-500 transition"
                                />
                            </div>

                            <div className="flex items-center gap-1.5">
                                <button
                                    type="submit"
                                    className="flex-1 py-2 px-3 bg-[#E11D48] hover:bg-[#BE123C] text-white rounded-xl text-xs font-bold transition shadow-xs"
                                >
                                    تصفية
                                </button>
                                <button
                                    type="button"
                                    onClick={handleReset}
                                    className="py-2 px-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition"
                                    title="إعادة تعيين"
                                >
                                    <X className="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </form>
                    )}
                </div>

                {/* Table */}
                <div className="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-xs print:border-none print:shadow-none">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50/90 border-b border-slate-200 text-slate-700 font-bold uppercase tracking-wider print:bg-gray-100">
                                <tr>
                                    {visibleColumns.actions && <th className="py-3.5 px-4 text-center print:hidden">خيار</th>}
                                    {visibleColumns.date && <th className="py-3.5 px-4 font-black">تاريخ</th>}
                                    {visibleColumns.return_number && <th className="py-3.5 px-4 font-black">الرقم المرجعي</th>}
                                    {visibleColumns.original_purchase && <th className="py-3.5 px-4 font-black">المشتريات الأصل</th>}
                                    {visibleColumns.branch && <th className="py-3.5 px-4 font-black">الفرع</th>}
                                    {visibleColumns.supplier && <th className="py-3.5 px-4 font-black">المورد</th>}
                                    {visibleColumns.refund_status && <th className="py-3.5 px-4 text-center font-black">حالة الاسترداد</th>}
                                    {visibleColumns.total_amount && <th className="py-3.5 px-4 font-black">المجموع</th>}
                                    {visibleColumns.tax_amount && <th className="py-3.5 px-4 font-black">الضريبة</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 text-slate-800">
                                {returns.data && returns.data.length > 0 ? (
                                    returns.data.map((ret) => (
                                        <tr key={ret.id} className="hover:bg-rose-50/40 transition">
                                            {visibleColumns.actions && (
                                                <td className="py-3.5 px-4 text-center print:hidden">
                                                    <button
                                                        type="button"
                                                        onClick={() => setSelectedReturnForModal(ret)}
                                                        className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-[#1E6CB6] hover:bg-[#185590] text-white shadow-2xs transition cursor-pointer"
                                                        title="فحص المرتجع"
                                                    >
                                                        <Eye className="w-3.5 h-3.5 stroke-[2.5]" />
                                                        <span>فحص</span>
                                                    </button>
                                                </td>
                                            )}
                                            {visibleColumns.date && <td className="py-3.5 px-4 font-mono font-medium text-slate-600">{ret.date}</td>}
                                            {visibleColumns.return_number && (
                                                <td className="py-3.5 px-4 font-bold text-rose-600">
                                                    <Link href={`/purchases/returns/${ret.id}`} className="hover:underline">
                                                        {ret.return_number}
                                                    </Link>
                                                </td>
                                            )}
                                            {visibleColumns.original_purchase && (
                                                <td className="py-3.5 px-4 font-mono font-bold text-blue-600">
                                                    {ret.original_purchase ? (
                                                        <Link href={`/purchases/${ret.original_purchase.id}`} className="hover:underline">
                                                            {ret.original_purchase.order_number}
                                                        </Link>
                                                    ) : '—'}
                                                </td>
                                            )}
                                            {visibleColumns.branch && (
                                                <td className="py-3.5 px-4 font-medium text-slate-700">
                                                    {ret.branch?.name || '—'}
                                                </td>
                                            )}
                                            {visibleColumns.supplier && (
                                                <td className="py-3.5 px-4 font-bold text-slate-900">
                                                    {ret.contact?.name || 'مورد عام'}
                                                </td>
                                            )}
                                            {visibleColumns.refund_status && (
                                                <td className="py-3.5 px-4 text-center">
                                                    {getRefundStatusBadge(ret.refund_status)}
                                                </td>
                                            )}
                                            {visibleColumns.total_amount && (
                                                <td className="py-3.5 px-4 font-black text-rose-600 font-mono">
                                                    {formatCurrency(ret.total_amount)}
                                                </td>
                                            )}
                                            {visibleColumns.tax_amount && (
                                                <td className="py-3.5 px-4 text-amber-600 font-mono font-bold">
                                                    {formatCurrency(ret.tax_amount)}
                                                </td>
                                            )}
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan={9} className="py-12 text-center text-slate-500">
                                            <div className="flex flex-col items-center justify-center gap-2">
                                                <CornerUpLeft className="w-8 h-8 text-slate-400" />
                                                <span className="font-semibold">لا توجد بيانات متاحة في الجدول</span>
                                            </div>
                                        </td>
                                    </tr>
                                )}
                            </tbody>

                            {/* Summary Footer Row */}
                            {returns.data && returns.data.length > 0 && (
                                <tfoot className="bg-slate-50 border-t-2 border-slate-200 font-black text-slate-800">
                                    <tr>
                                        {visibleColumns.actions && <td className="py-3.5 px-4 print:hidden"></td>}
                                        <td colSpan={visibleColumns.date ? 1 : 0} className="py-3.5 px-4 text-rose-600 font-bold">
                                            المجموع:
                                        </td>
                                        {visibleColumns.return_number && <td className="py-3.5 px-4"></td>}
                                        {visibleColumns.original_purchase && <td className="py-3.5 px-4"></td>}
                                        {visibleColumns.branch && <td className="py-3.5 px-4"></td>}
                                        {visibleColumns.supplier && <td className="py-3.5 px-4"></td>}
                                        {visibleColumns.refund_status && <td className="py-3.5 px-4 text-center font-bold text-slate-600">{returns.total} عمليات</td>}
                                        {visibleColumns.total_amount && (
                                            <td className="py-3.5 px-4 font-mono text-rose-600 font-black">
                                                {formatCurrency(metrics.total_returns)}
                                            </td>
                                        )}
                                        {visibleColumns.tax_amount && (
                                            <td className="py-3.5 px-4 font-mono text-amber-600 font-black">
                                                {formatCurrency(metrics.total_tax)}
                                            </td>
                                        )}
                                    </tr>
                                </tfoot>
                            )}
                        </table>
                    </div>

                    {/* Pagination */}
                    {returns.links && returns.links.length > 3 && (
                        <div className="p-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-medium print:hidden">
                            <div>
                                عرض {returns.from || 0} إلى {returns.to || 0} من أصل {returns.total} مرتجع
                            </div>
                            <div className="flex items-center gap-1">
                                {returns.links.map((link, i) => (
                                    <Link
                                        key={i}
                                        href={link.url || '#'}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                        className={`px-3 py-1.5 rounded-lg text-xs font-bold transition ${
                                            link.active
                                                ? 'bg-[#E11D48] text-white shadow-xs'
                                                : link.url
                                                ? 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                                                : 'text-slate-400 cursor-not-allowed'
                                        }`}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </div>

                {/* Return Inspection Modal (نافذة فحص مرتجع المشتريات المنبثقة) */}
                {selectedReturnForModal && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-slate-950/50 backdrop-blur-xs">
                        <div className="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-4xl w-full max-h-[92vh] overflow-y-auto p-6 sm:p-8 space-y-6">
                            <div className="flex items-center justify-between border-b border-slate-100 pb-4">
                                <div className="flex items-center gap-3">
                                    <div className="p-2.5 bg-rose-50 text-rose-600 rounded-2xl border border-rose-100">
                                        <CornerUpLeft className="w-6 h-6" />
                                    </div>
                                    <div>
                                        <h3 className="text-lg sm:text-xl font-black text-slate-900">
                                            فحص سند مرتجع مشتريات #{selectedReturnForModal.return_number}
                                        </h3>
                                        <div className="mt-1">
                                            {getRefundStatusBadge(selectedReturnForModal.refund_status)}
                                        </div>
                                    </div>
                                </div>
                                <button
                                    onClick={() => setSelectedReturnForModal(null)}
                                    className="p-2 text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-100 transition cursor-pointer"
                                >
                                    <X className="w-6 h-6" />
                                </button>
                            </div>

                            {/* Header Info */}
                            <div className="grid grid-cols-2 sm:grid-cols-3 gap-3 bg-slate-50 p-3.5 rounded-xl text-xs">
                                <div>
                                    <span className="text-slate-500 font-medium block">التاريخ:</span>
                                    <span className="font-mono font-bold text-slate-900">{selectedReturnForModal.date}</span>
                                </div>
                                <div>
                                    <span className="text-slate-500 font-medium block">المورد:</span>
                                    <span className="font-bold text-slate-900">{selectedReturnForModal.contact?.name || 'مورد عام'}</span>
                                </div>
                                <div>
                                    <span className="text-slate-500 font-medium block">الفرع:</span>
                                    <span className="font-bold text-slate-900">{selectedReturnForModal.branch?.name || '—'}</span>
                                </div>
                                <div>
                                    <span className="text-slate-500 font-medium block">المستودع:</span>
                                    <span className="font-bold text-slate-900">{selectedReturnForModal.warehouse?.name || '—'}</span>
                                </div>
                                <div>
                                    <span className="text-slate-500 font-medium block">فاتورة الشراء الأصلية:</span>
                                    <span className="font-mono font-bold text-sky-700">
                                        {selectedReturnForModal.original_purchase?.order_number || '—'}
                                    </span>
                                </div>
                                <div>
                                    <span className="text-slate-500 font-medium block">المسؤول:</span>
                                    <span className="font-bold text-slate-900">{selectedReturnForModal.user?.name || '—'}</span>
                                </div>
                            </div>

                            {/* Lines Table */}
                            <div>
                                <h4 className="text-xs font-bold text-slate-800 mb-2">أصناف المرتجع المسجلة:</h4>
                                <div className="border border-slate-200 rounded-xl overflow-hidden">
                                    <table className="w-full text-right text-xs">
                                        <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold">
                                            <tr>
                                                <th className="py-2.5 px-3">المنتج</th>
                                                <th className="py-2.5 px-3 text-center">الكمية</th>
                                                <th className="py-2.5 px-3">سعر الوحدة</th>
                                                <th className="py-2.5 px-3">الضريبة</th>
                                                <th className="py-2.5 px-3 text-left">الإجمالي</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {selectedReturnForModal.lines && selectedReturnForModal.lines.length > 0 ? (
                                                selectedReturnForModal.lines.map((l) => (
                                                    <tr key={l.id}>
                                                        <td className="py-2.5 px-3 font-bold text-slate-900">
                                                            {l.product?.name}
                                                            {l.product?.sku && <span className="text-[10px] text-slate-400 font-mono block">SKU: {l.product.sku}</span>}
                                                        </td>
                                                        <td className="py-2.5 px-3 text-center font-mono font-bold text-rose-700">{Number(l.quantity)}</td>
                                                        <td className="py-2.5 px-3 font-mono">{formatCurrency(l.unit_cost)}</td>
                                                        <td className="py-2.5 px-3 font-mono text-amber-700">{formatCurrency(l.tax_amount)}</td>
                                                        <td className="py-2.5 px-3 text-left font-mono font-bold text-slate-900">{formatCurrency(l.total_amount)}</td>
                                                    </tr>
                                                ))
                                            ) : (
                                                <tr>
                                                    <td colSpan={5} className="py-4 text-center text-slate-400">
                                                        إجمالي قيمة السند: {formatCurrency(selectedReturnForModal.total_amount)}
                                                    </td>
                                                </tr>
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            {/* Totals Summary */}
                            <div className="flex justify-between items-center p-3 bg-slate-50 rounded-xl text-xs font-bold border border-slate-200">
                                <span className="text-slate-600">إجمالي المرتجع النهائي:</span>
                                <span className="font-mono font-black text-rose-700 text-sm">{formatCurrency(selectedReturnForModal.total_amount)}</span>
                            </div>

                            {/* Actions */}
                            <div className="flex items-center justify-between pt-2 border-t border-slate-100">
                                <Link
                                    href={`/purchases/returns/${selectedReturnForModal.id}`}
                                    className="text-xs font-bold text-sky-600 hover:underline"
                                >
                                    فتح الصفحة الكاملة للطباعة والمستندات ←
                                </Link>
                                <div className="flex items-center gap-2">
                                    <button
                                        type="button"
                                        onClick={() => setSelectedReturnForModal(null)}
                                        className="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer"
                                    >
                                        إغلاق
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
