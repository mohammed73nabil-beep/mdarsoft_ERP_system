import React, { useState, useRef, useEffect } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    DollarSign,
    Search,
    Printer,
    Download,
    Columns,
    Filter,
    ChevronDown,
    X,
    Eye,
    Receipt,
    Plus,
    Minus,
    Calendar,
    CreditCard,
    ShoppingBag,
    UserCheck,
} from 'lucide-react';

export default function PaymentsReport({
    payments,
    suppliers = [],
    paymentMethods = [],
    metrics = {},
    filters = {},
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [contactId, setContactId] = useState(filters.contact_id || '');
    const [paymentMethodId, setPaymentMethodId] = useState(filters.payment_method_id || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');

    const [showFilters, setShowFilters] = useState(true);
    const [showColumnMenu, setShowColumnMenu] = useState(false);
    const [expandedRows, setExpandedRows] = useState({});
    const [selectedPaymentForModal, setSelectedPaymentForModal] = useState(null);
    const columnMenuRef = useRef(null);

    // Column visibility state matching Ultra Soft ERP Screen 10
    const [visibleColumns, setVisibleColumns] = useState({
        actions: true,
        reference: true,
        paid_on: true,
        amount: true,
        supplier: true,
        payment_method: true,
        purchase_order: true,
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

    const toggleExpandRow = (id) => {
        setExpandedRows((prev) => ({ ...prev, [id]: !prev[id] }));
    };

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get(
            '/purchases/reports/summary',
            {
                search,
                contact_id: contactId,
                payment_method_id: paymentMethodId,
                date_from: dateFrom,
                date_to: dateTo,
            },
            { preserveState: true }
        );
    };

    const handleReset = () => {
        setSearch('');
        setContactId('');
        setPaymentMethodId('');
        setDateFrom('');
        setDateTo('');
        router.get('/purchases/reports/summary', {}, { preserveState: true });
    };

    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    const exportToCsv = () => {
        const rows = payments.data || [];
        if (rows.length === 0) {
            alert('لا توجد بيانات متاحة للتصدير');
            return;
        }

        const headers = ['الرقم المرجعي', 'المدفوعة على', 'المبلغ', 'المورد', 'طريقة الدفع', 'شراء'];
        const csvRows = [
            headers.join(','),
            ...rows.map((p) => [
                `"${p.reference || ''}"`,
                `"${p.date || ''}"`,
                `"${Number(p.amount || 0).toFixed(2)}"`,
                `"${p.purchase_order?.contact?.name || ''}"`,
                `"${p.payment_method?.name || 'نقداً'}"`,
                `"${p.purchase_order?.order_number || ''}"`,
            ].join(',')),
        ];

        const blob = new Blob(['\uFEFF' + csvRows.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `purchase_payments_${new Date().toISOString().split('T')[0]}.csv`;
        a.click();
        URL.revokeObjectURL(url);
    };

    return (
        <AppLayout>
            <Head title="تقرير المشتريات (سجل المدفوعات)" />

            <div className="space-y-6 text-sm text-right">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs print:hidden">
                    <div className="flex items-center gap-3.5">
                        <div className="p-3 bg-emerald-50 rounded-2xl border border-emerald-100 text-emerald-600 shadow-2xs">
                            <Receipt className="w-6 h-6" />
                        </div>
                        <div>
                            <h1 className="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">تقرير المشتريات</h1>
                            <p className="text-xs sm:text-sm font-medium text-slate-500 mt-0.5">سجل سندات الصرف والمدفوعات المسددة للموردين وأرقام الفواتير</p>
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

                {/* Metrics Cards */}
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 print:hidden">
                    <div className="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
                        <div>
                            <div className="text-xs font-bold text-slate-500 mb-1">إجمالي المبالغ المسددة</div>
                            <div className="text-2xl font-black text-emerald-700 font-mono">
                                {formatCurrency(metrics.total_paid)}
                            </div>
                            <div className="text-[11px] text-slate-400 mt-0.5 font-medium">مدفوعات مسجلة للموردين</div>
                        </div>
                        <div className="p-3.5 bg-emerald-50 rounded-2xl border border-emerald-100 text-emerald-600">
                            <DollarSign className="w-6 h-6" />
                        </div>
                    </div>

                    <div className="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
                        <div>
                            <div className="text-xs font-bold text-slate-500 mb-1">عدد سندات الصرف</div>
                            <div className="text-2xl font-black text-slate-900 font-mono">
                                {metrics.payments_count || payments.total || 0}
                            </div>
                            <div className="text-[11px] text-slate-400 mt-0.5 font-medium">سند صرف / دفعة</div>
                        </div>
                        <div className="p-3.5 bg-sky-50 rounded-2xl border border-sky-100 text-sky-600">
                            <Receipt className="w-6 h-6" />
                        </div>
                    </div>
                </div>

                {/* Filter Section */}
                {showFilters && (
                    <div className="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs print:hidden transition-all">
                        <form onSubmit={handleFilter} className="space-y-4">
                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
                                {/* Search */}
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1.5">بحث بالسند أو الفاتورة</label>
                                    <div className="relative">
                                        <Search className="w-4 h-4 text-slate-400 absolute right-3 top-3" />
                                        <input
                                            type="text"
                                            value={search}
                                            onChange={(e) => setSearch(e.target.value)}
                                            placeholder="رقم السند، رقم الفاتورة..."
                                            className="w-full pl-3 pr-9 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 font-medium transition"
                                        />
                                    </div>
                                </div>

                                {/* Supplier */}
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1.5">المورد</label>
                                    <select
                                        value={contactId}
                                        onChange={(e) => setContactId(e.target.value)}
                                        className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 font-medium transition"
                                    >
                                        <option value="">كل الموردين</option>
                                        {suppliers.map((s) => (
                                            <option key={s.id} value={s.id}>{s.name}</option>
                                        ))}
                                    </select>
                                </div>

                                {/* Payment Method */}
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1.5">طريقة الدفع</label>
                                    <select
                                        value={paymentMethodId}
                                        onChange={(e) => setPaymentMethodId(e.target.value)}
                                        className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 font-medium transition"
                                    >
                                        <option value="">كل طرق الدفع</option>
                                        {paymentMethods.map((m) => (
                                            <option key={m.id} value={m.id}>{m.name}</option>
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
                                        className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 font-medium transition"
                                    />
                                </div>

                                {/* Date To */}
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1.5">إلى تاريخ</label>
                                    <input
                                        type="date"
                                        value={dateTo}
                                        onChange={(e) => setDateTo(e.target.value)}
                                        className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 font-medium transition"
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
                                    className="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition"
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
                        <div className="text-xs font-bold text-slate-700">
                            سندات الدفع والتحويلات المسجلة
                        </div>

                        {/* Export & Tools */}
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
                                            <input type="checkbox" checked={visibleColumns.reference} onChange={() => toggleColumn('reference')} className="rounded text-emerald-600" />
                                            الرقم المرجعي
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.paid_on} onChange={() => toggleColumn('paid_on')} className="rounded text-emerald-600" />
                                            المدفوعة على
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.amount} onChange={() => toggleColumn('amount')} className="rounded text-emerald-600" />
                                            المبلغ
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.supplier} onChange={() => toggleColumn('supplier')} className="rounded text-emerald-600" />
                                            المورد
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.payment_method} onChange={() => toggleColumn('payment_method')} className="rounded text-emerald-600" />
                                            طريقة الدفع
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.purchase_order} onChange={() => toggleColumn('purchase_order')} className="rounded text-emerald-600" />
                                            شراء
                                        </label>
                                        <label className="flex items-center gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 rounded-lg cursor-pointer">
                                            <input type="checkbox" checked={visibleColumns.actions} onChange={() => toggleColumn('actions')} className="rounded text-emerald-600" />
                                            خيار
                                        </label>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Table Data matching Ultra Soft Screen 10 */}
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-bold select-none">
                                <tr>
                                    {visibleColumns.reference && <th className="py-3 px-4 font-mono">الرقم المرجعي ⇅</th>}
                                    {visibleColumns.paid_on && <th className="py-3 px-4">المدفوعة على ⇅</th>}
                                    {visibleColumns.amount && <th className="py-3 px-4">المبلغ ⇅</th>}
                                    {visibleColumns.supplier && <th className="py-3 px-4">المورد ⇅</th>}
                                    {visibleColumns.payment_method && <th className="py-3 px-4">طريقة الدفع ⇅</th>}
                                    {visibleColumns.purchase_order && <th className="py-3 px-4 font-mono">شراء ⇅</th>}
                                    {visibleColumns.actions && <th className="py-3 px-4 text-center">خيار</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 text-slate-700 font-medium">
                                {payments.data && payments.data.length > 0 ? (
                                    payments.data.map((row) => {
                                        const isExpanded = expandedRows[row.id];
                                        return (
                                            <React.Fragment key={row.id}>
                                                <tr className="hover:bg-slate-50/70 transition">
                                                    {visibleColumns.reference && (
                                                        <td className="py-3 px-4 font-bold text-slate-900">
                                                            <div className="flex items-center gap-2">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => toggleExpandRow(row.id)}
                                                                    className="w-5 h-5 rounded-full bg-emerald-100 hover:bg-emerald-200 text-emerald-700 flex items-center justify-center transition"
                                                                    title="توسيع تفاصيل السند"
                                                                >
                                                                    {isExpanded ? <Minus className="w-3 h-3" /> : <Plus className="w-3 h-3" />}
                                                                </button>
                                                                <span className="font-mono text-emerald-700">{row.reference}</span>
                                                            </div>
                                                        </td>
                                                    )}
                                                    {visibleColumns.paid_on && (
                                                        <td className="py-3 px-4 font-mono text-slate-600">
                                                            {row.date}
                                                        </td>
                                                    )}
                                                    {visibleColumns.amount && (
                                                        <td className="py-3 px-4 font-mono font-black text-slate-900">
                                                            {formatCurrency(row.amount)}
                                                        </td>
                                                    )}
                                                    {visibleColumns.supplier && (
                                                        <td className="py-3 px-4 font-bold text-slate-900">
                                                            {row.purchase_order?.contact?.name || '—'}
                                                        </td>
                                                    )}
                                                    {visibleColumns.payment_method && (
                                                        <td className="py-3 px-4">
                                                            <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                                                <CreditCard className="w-3 h-3 text-slate-500" />
                                                                {row.payment_method?.name || 'نقداً'}
                                                                {row.treasury && ` (${row.treasury.name})`}
                                                                {row.bank_account && ` (${row.bank_account.bank_name})`}
                                                            </span>
                                                        </td>
                                                    )}
                                                    {visibleColumns.purchase_order && (
                                                        <td className="py-3 px-4 font-mono">
                                                            {row.purchase_order ? (
                                                                <Link
                                                                    href={`/purchases/${row.purchase_order.id}`}
                                                                    className="font-bold text-sky-600 hover:underline"
                                                                >
                                                                    {row.purchase_order.order_number}
                                                                </Link>
                                                            ) : '—'}
                                                        </td>
                                                    )}
                                                    {visibleColumns.actions && (
                                                        <td className="py-3 px-4 text-center">
                                                            <button
                                                                type="button"
                                                                onClick={() => setSelectedPaymentForModal(row)}
                                                                className="inline-flex items-center gap-1 px-3 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold transition border border-slate-200"
                                                            >
                                                                <Eye className="w-3.5 h-3.5 text-sky-600" />
                                                                فحص
                                                            </button>
                                                        </td>
                                                    )}
                                                </tr>

                                                {/* Expanded Details Row */}
                                                {isExpanded && (
                                                    <tr className="bg-slate-50/90 text-xs">
                                                        <td colSpan={7} className="p-4 border-y border-slate-200">
                                                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 text-slate-700">
                                                                <div>
                                                                    <span className="font-bold text-slate-900">المسؤول عن التسجيل: </span>
                                                                    <span>{row.creator?.name || '—'}</span>
                                                                </div>
                                                                <div>
                                                                    <span className="font-bold text-slate-900">الفرع: </span>
                                                                    <span>{row.purchase_order?.branch?.name || '—'}</span>
                                                                </div>
                                                                <div>
                                                                    <span className="font-bold text-slate-900">ملاحظات السند: </span>
                                                                    <span>{row.notes || 'لا توجد ملاحظات'}</span>
                                                                </div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                )}
                                            </React.Fragment>
                                        );
                                    })
                                ) : (
                                    <tr>
                                        <td colSpan={7} className="py-12 text-center text-slate-400 font-medium">
                                            لا توجد بيانات متاحة في الجدول
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                            {/* Summary Footer */}
                            {payments.data && payments.data.length > 0 && (
                                <tfoot className="bg-slate-50/90 border-t-2 border-slate-200 text-xs font-bold text-slate-900">
                                    <tr>
                                        <td colSpan={2} className="py-3 px-4 text-right">
                                            المجموع:
                                        </td>
                                        <td className="py-3 px-4 font-mono font-black text-emerald-700">
                                            {formatCurrency(metrics.total_paid)}
                                        </td>
                                        <td colSpan={4}></td>
                                    </tr>
                                </tfoot>
                            )}
                        </table>
                    </div>

                    {/* Pagination */}
                    {payments.links && (
                        <div className="p-4 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                            <span className="text-slate-500 font-medium">
                                عرض {payments.from || 0} إلى {payments.to || 0} من {payments.total || 0} إدخالات
                            </span>
                            <div className="flex items-center gap-1">
                                {payments.links.map((link, idx) => (
                                    <button
                                        key={idx}
                                        disabled={!link.url}
                                        onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                        className={`px-3 py-1.5 rounded-lg border text-xs font-bold transition ${
                                            link.active
                                                ? 'bg-emerald-600 text-white border-emerald-600 shadow-2xs'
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

                {/* Inspection Modal (فحص السند) */}
                {selectedPaymentForModal && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/40 backdrop-blur-xs">
                        <div className="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-lg w-full p-6 space-y-4">
                            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                                <h3 className="text-base font-bold text-slate-900 flex items-center gap-2">
                                    <Receipt className="w-5 h-5 text-emerald-600" />
                                    تفاصيل سند الصرف {selectedPaymentForModal.reference}
                                </h3>
                                <button
                                    onClick={() => setSelectedPaymentForModal(null)}
                                    className="p-1 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition"
                                >
                                    <X className="w-5 h-5" />
                                </button>
                            </div>

                            <div className="space-y-3 text-xs">
                                <div className="flex justify-between py-1.5 border-b border-slate-100">
                                    <span className="text-slate-500 font-medium">الرقم المرجعي:</span>
                                    <span className="font-mono font-bold text-slate-900">{selectedPaymentForModal.reference}</span>
                                </div>
                                <div className="flex justify-between py-1.5 border-b border-slate-100">
                                    <span className="text-slate-500 font-medium">تاريخ السند:</span>
                                    <span className="font-mono font-bold text-slate-900">{selectedPaymentForModal.date}</span>
                                </div>
                                <div className="flex justify-between py-1.5 border-b border-slate-100">
                                    <span className="text-slate-500 font-medium">المبلغ المسدد:</span>
                                    <span className="font-mono font-black text-emerald-700 text-sm">{formatCurrency(selectedPaymentForModal.amount)}</span>
                                </div>
                                <div className="flex justify-between py-1.5 border-b border-slate-100">
                                    <span className="text-slate-500 font-medium">المورد:</span>
                                    <span className="font-bold text-slate-900">{selectedPaymentForModal.purchase_order?.contact?.name}</span>
                                </div>
                                <div className="flex justify-between py-1.5 border-b border-slate-100">
                                    <span className="text-slate-500 font-medium">طريقة الدفع:</span>
                                    <span className="font-bold text-slate-900">{selectedPaymentForModal.payment_method?.name || 'نقداً'}</span>
                                </div>
                                <div className="flex justify-between py-1.5 border-b border-slate-100">
                                    <span className="text-slate-500 font-medium">فاتورة الشراء الأصلية:</span>
                                    <span className="font-mono font-bold text-sky-700">{selectedPaymentForModal.purchase_order?.order_number}</span>
                                </div>
                                <div className="flex justify-between py-1.5 border-b border-slate-100">
                                    <span className="text-slate-500 font-medium">الفرع:</span>
                                    <span className="font-bold text-slate-900">{selectedPaymentForModal.purchase_order?.branch?.name || '—'}</span>
                                </div>
                                {selectedPaymentForModal.notes && (
                                    <div className="py-1.5">
                                        <span className="text-slate-500 font-medium block mb-1">ملاحظات:</span>
                                        <p className="bg-slate-50 p-2.5 rounded-xl border border-slate-200 text-slate-700 font-medium">{selectedPaymentForModal.notes}</p>
                                    </div>
                                )}
                            </div>

                            <div className="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                                <button
                                    type="button"
                                    onClick={() => setSelectedPaymentForModal(null)}
                                    className="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition"
                                >
                                    إغلاق
                                </button>
                                <button
                                    type="button"
                                    onClick={() => window.print()}
                                    className="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition"
                                >
                                    طباعة السند
                                </button>
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
