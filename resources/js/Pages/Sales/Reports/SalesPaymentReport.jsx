import React, { useState } from 'react';
import { Head, router, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import DataTableToolbar from '@/Components/DataTableToolbar';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    DollarSign,
    Search,
    Printer,
    Calendar,
    Building2,
    CreditCard,
    User,
    Filter,
    RotateCcw,
    Receipt,
    Eye,
    Plus,
} from 'lucide-react';

export default function SalesPaymentReport({
    payments = { data: [] },
    summary = {},
    customers = [],
    branches = [],
    paymentMethods = [],
    filters = {},
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [contactId, setContactId] = useState(filters.contact_id || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [paymentMethodId, setPaymentMethodId] = useState(filters.payment_method_id || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');

    // Common list tools: Columns visibility & Per Page
    const [perPage, setPerPage] = useState(Number(filters.per_page || payments.per_page || 15));
    const [columns, setColumns] = useState([
        { key: 'reference', label: 'الرقم المرجعي', visible: true, accessor: p => p.reference || `#PAY-${p.id}` },
        { key: 'date', label: 'المدفوعة على', visible: true, accessor: p => p.date },
        { key: 'amount', label: 'المبلغ', visible: true, accessor: p => Number(p.amount || 0).toFixed(2) },
        { key: 'customer', label: 'العميل', visible: true, accessor: p => p.sale_order?.contact?.name || 'عميل نقدي' },
        { key: 'customer_group', label: 'مجموعة العملاء', visible: true, accessor: p => p.sale_order?.contact?.group?.name || '—' },
        { key: 'payment_method', label: 'طريقة الدفع', visible: true, accessor: p => p.payment_method?.name || 'نقدي' },
        { key: 'sale_order', label: 'موديول المبيعات', visible: true, accessor: p => p.sale_order?.order_number || '-' },
        { key: 'action', label: 'خيار', visible: true },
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
        router.get('/sales/reports/sales-report', {
            search,
            contact_id: contactId,
            branch_id: branchId,
            payment_method_id: paymentMethodId,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: newPerPage,
        }, { preserveState: true });
    };

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get('/sales/reports/sales-report', {
            search,
            contact_id: contactId,
            branch_id: branchId,
            payment_method_id: paymentMethodId,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: perPage,
        }, { preserveState: true });
    };

    const handleReset = () => {
        setSearch('');
        setContactId('');
        setBranchId('');
        setPaymentMethodId('');
        setDateFrom('');
        setDateTo('');
        router.get('/sales/reports/sales-report', {}, { preserveState: true });
    };

    return (
        <AppLayout title="تقرير مدفوعات المبيعات">
            <Head title="تقرير مدفوعات المبيعات" />

            <div className="space-y-6">
                {/* Header & Breadcrumbs */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/" className="hover:text-[#1E6CB6] transition">الرئيسية</Link>
                            <span>/</span>
                            <Link href="/sales/all" className="hover:text-[#1E6CB6] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">سجل مدفوعات المبيعات</span>
                        </div>
                        <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-600">
                                <DollarSign className="w-5 h-5" />
                            </div>
                            <span>سجل مدفوعات المبيعات</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-0.5">حركات سداد فواتير المبيعات وطرق الدفع والتحصيل للعملاء</p>
                    </div>

                    <div className="flex items-center gap-2">
                        <button
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-2xs transition"
                        >
                            <Printer className="w-4 h-4 text-slate-500" />
                            <span>طباعة السجل</span>
                        </button>
                    </div>
                </div>

                {/* KPI Cards */}
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4.5 shadow-2xs flex items-center gap-4">
                        <div className="w-12 h-12 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                            <DollarSign className="w-6 h-6" />
                        </div>
                        <div>
                            <span className="text-slate-500 text-xs font-semibold block">إجمالي المبالغ المحصلة</span>
                            <span className="text-xl font-bold text-emerald-700 block mt-0.5 font-mono">
                                {formatCurrency(summary.total_amount)}
                            </span>
                        </div>
                    </div>

                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4.5 shadow-2xs flex items-center gap-4">
                        <div className="w-12 h-12 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center text-[#1E6CB6] shrink-0">
                            <Receipt className="w-6 h-6" />
                        </div>
                        <div>
                            <span className="text-slate-500 text-xs font-semibold block">عدد حركات التحصيل</span>
                            <span className="text-xl font-bold text-slate-900 block mt-0.5 font-mono">
                                {summary.count || 0}
                            </span>
                        </div>
                    </div>
                </div>

                {/* Filters */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs print:hidden">
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">بحث بالمرجع أو الفاتورة أو العميل</label>
                            <div className="relative">
                                <Search className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="رقم الفاتورة أو المرجع..."
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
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
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
                                >
                                    <option value="">كل العملاء</option>
                                    {customers.map((c) => (
                                        <option key={c.id} value={c.id}>{c.name}</option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">طريقة الدفع</label>
                            <div className="relative">
                                <CreditCard className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={paymentMethodId}
                                    onChange={(e) => setPaymentMethodId(e.target.value)}
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
                                >
                                    <option value="">كل طرق الدفع</option>
                                    {paymentMethods.map((pm) => (
                                        <option key={pm.id} value={pm.id}>{pm.name}</option>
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
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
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
                            <div className="relative">
                                <Calendar className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="date"
                                    dir="ltr"
                                    lang="en-CA"
                                    value={dateFrom}
                                    onChange={(e) => setDateFrom(e.target.value)}
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">إلى تاريخ</label>
                            <div className="relative">
                                <Calendar className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="date"
                                    dir="ltr"
                                    lang="en-CA"
                                    value={dateTo}
                                    onChange={(e) => setDateTo(e.target.value)}
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
                                />
                            </div>
                        </div>

                        <div className="sm:col-span-2 flex gap-2">
                            <button
                                type="submit"
                                className="flex-1 flex items-center justify-center gap-1.5 px-4 py-2 bg-[#1E6CB6] hover:bg-[#165896] text-white rounded-xl text-xs font-bold shadow-xs transition"
                            >
                                <Filter className="w-3.5 h-3.5" />
                                <span>تطبيق الفلاتر</span>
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

                {/* Table Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-2xs">
                    {/* Common List Tools */}
                    <DataTableToolbar
                        title="تقرير مدفوعات المبيعات"
                        filename="sales_payments_report"
                        columns={columns}
                        onToggleColumn={handleToggleColumn}
                        rows={payments.data || []}
                        perPage={perPage}
                        onPerPageChange={handlePerPageChange}
                    />

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-600 font-bold border-b border-slate-200/90">
                                <tr>
                                    {isColVisible('reference') && <th className="px-4 py-3.5">رقم المرجع</th>}
                                    {isColVisible('date') && <th className="px-4 py-3.5">التاريخ</th>}
                                    {isColVisible('sale_order') && <th className="px-4 py-3.5">فاتورة البيع</th>}
                                    {isColVisible('customer') && <th className="px-4 py-3.5">العميل</th>}
                                    {isColVisible('payment_method') && <th className="px-4 py-3.5">طريقة الدفع</th>}
                                    {isColVisible('branch') && <th className="px-4 py-3.5">الفرع</th>}
                                    {isColVisible('amount') && <th className="px-4 py-3.5 text-left">المبلغ المحصل</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {payments.data && payments.data.length > 0 ? (
                                    payments.data.map((p) => (
                                        <tr key={p.id} className="hover:bg-slate-50/80 transition">
                                            {isColVisible('reference') && (
                                                <td className="px-4 py-3 font-mono text-slate-800 font-bold flex items-center gap-1.5">
                                                    <span className="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                                        <Plus className="w-3 h-3" />
                                                    </span>
                                                    <span>{p.reference || `#PAY-${p.id}`}</span>
                                                </td>
                                            )}
                                            {isColVisible('date') && (
                                                <td className="px-4 py-3 text-slate-600 font-mono text-[11px]" dir="ltr">
                                                    {formatDate(p.date)}
                                                </td>
                                            )}
                                            {isColVisible('amount') && (
                                                <td className="px-4 py-3 text-right font-bold text-emerald-700 font-mono">
                                                    {formatCurrency(p.amount)}
                                                </td>
                                            )}
                                            {isColVisible('customer') && (
                                                <td className="px-4 py-3 text-slate-800 font-medium">
                                                    {p.sale_order?.contact?.name || 'عميل نقدي'}
                                                </td>
                                            )}
                                            {isColVisible('customer_group') && (
                                                <td className="px-4 py-3 text-slate-600">
                                                    {p.sale_order?.contact?.group?.name || '—'}
                                                </td>
                                            )}
                                            {isColVisible('payment_method') && (
                                                <td className="px-4 py-3">
                                                    <span className="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-[#1E6CB6] border border-blue-200">
                                                        {p.payment_method?.name || 'نقدي'}
                                                    </span>
                                                </td>
                                            )}
                                            {isColVisible('sale_order') && (
                                                <td className="px-4 py-3">
                                                    {p.sale_order ? (
                                                        <Link
                                                            href={`/sales/${p.sale_order.id}`}
                                                            className="font-bold text-[#1E6CB6] hover:underline font-mono"
                                                        >
                                                            {p.sale_order.order_number}
                                                        </Link>
                                                    ) : (
                                                        <span className="text-slate-400 font-mono">-</span>
                                                    )}
                                                </td>
                                            )}
                                            {isColVisible('action') && (
                                                <td className="px-4 py-3 text-center">
                                                    {p.sale_order ? (
                                                        <Link
                                                            href={`/sales/${p.sale_order.id}`}
                                                            className="inline-flex items-center gap-1 px-3 py-1 rounded-lg text-xs font-bold bg-blue-50 text-[#1E6CB6] hover:bg-blue-100 border border-blue-200 transition"
                                                        >
                                                            <Eye className="w-3.5 h-3.5" />
                                                            <span>فحص</span>
                                                        </Link>
                                                    ) : (
                                                        <span className="text-slate-400">—</span>
                                                    )}
                                                </td>
                                            )}
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan={columns.filter(c => c.visible !== false).length} className="text-center py-10 text-slate-500 font-medium">
                                            لا توجد مدفوعات مطابقة لمعايير البحث
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {payments.links && payments.links.length > 3 && (
                        <div className="px-4 py-3 border-t border-slate-200/80 bg-slate-50/50 flex justify-center gap-1.5 print:hidden">
                            {payments.links.map((link, idx) => (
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
