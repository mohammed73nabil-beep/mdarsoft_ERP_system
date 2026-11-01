import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    DollarSign,
    Search,
    Printer,
    Download,
    Calendar,
    Building2,
    CreditCard,
    User,
    RefreshCw,
    Receipt,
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

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get('/sales/reports/sales-report', {
            search,
            contact_id: contactId,
            branch_id: branchId,
            payment_method_id: paymentMethodId,
            date_from: dateFrom,
            date_to: dateTo,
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

    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    return (
        <AppLayout title="تقرير مدفوعات المبيعات">
            <Head title="تقرير مدفوعات المبيعات" />

            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div className="flex items-center gap-3">
                        <div className="p-2.5 bg-emerald-500/10 rounded-xl border border-emerald-500/20 text-emerald-400">
                            <DollarSign className="w-6 h-6" />
                        </div>
                        <div>
                            <h1 className="text-xl font-bold text-white tracking-wide">سجل مدفوعات المبيعات</h1>
                            <p className="text-xs text-slate-400">حركات سداد فواتير المبيعات وطرق الدفع والتحصيل</p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <button
                            onClick={() => window.print()}
                            className="flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition shadow-sm"
                        >
                            <Printer className="w-4 h-4" />
                            طباعة
                        </button>
                    </div>
                </div>

                {/* KPI Card */}
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <span className="text-xs text-slate-400 font-medium">إجمالي المبالغ المحصلة</span>
                            <h3 className="text-xl font-bold text-emerald-400 mt-1">{formatCurrency(summary.total_amount)}</h3>
                        </div>
                        <div className="p-3 bg-emerald-500/10 rounded-xl text-emerald-400">
                            <DollarSign className="w-6 h-6" />
                        </div>
                    </div>

                    <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <span className="text-xs text-slate-400 font-medium">عدد حركات التحصيل</span>
                            <h3 className="text-xl font-bold text-white mt-1">{summary.count || 0}</h3>
                        </div>
                        <div className="p-3 bg-blue-500/10 rounded-xl text-blue-400">
                            <Receipt className="w-6 h-6" />
                        </div>
                    </div>
                </div>

                {/* Filters */}
                <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4 print:hidden">
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">بحث بالمرجع أو الفاتورة أو العميل</label>
                            <div className="relative">
                                <Search className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="رقم الفاتورة أو المرجع..."
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none transition"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">العميل</label>
                            <div className="relative">
                                <User className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={contactId}
                                    onChange={(e) => setContactId(e.target.value)}
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none transition"
                                >
                                    <option value="">كل العملاء</option>
                                    {customers.map((c) => (
                                        <option key={c.id} value={c.id}>{c.name}</option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">طريقة الدفع</label>
                            <div className="relative">
                                <CreditCard className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={paymentMethodId}
                                    onChange={(e) => setPaymentMethodId(e.target.value)}
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none transition"
                                >
                                    <option value="">كل طرق الدفع</option>
                                    {paymentMethods.map((pm) => (
                                        <option key={pm.id} value={pm.id}>{pm.name}</option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">الفرع</label>
                            <div className="relative">
                                <Building2 className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={branchId}
                                    onChange={(e) => setBranchId(e.target.value)}
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none transition"
                                >
                                    <option value="">كل الفروع</option>
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">من تاريخ</label>
                            <input
                                type="date"
                                value={dateFrom}
                                onChange={(e) => setDateFrom(e.target.value)}
                                className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none transition"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">إلى تاريخ</label>
                            <input
                                type="date"
                                value={dateTo}
                                onChange={(e) => setDateTo(e.target.value)}
                                className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none transition"
                            />
                        </div>

                        <div className="sm:col-span-2 flex gap-2">
                            <button
                                type="submit"
                                className="flex-1 flex items-center justify-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-sm font-semibold transition"
                            >
                                <RefreshCw className="w-4 h-4" />
                                تطبيق الفلاتر
                            </button>
                            <button
                                type="button"
                                onClick={handleReset}
                                className="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-sm font-medium border border-slate-700 transition"
                            >
                                مسح
                            </button>
                        </div>
                    </form>
                </div>

                {/* Table */}
                <div className="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-sm">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-sm">
                            <thead className="bg-slate-950/60 text-slate-400 text-xs font-medium border-b border-slate-800">
                                <tr>
                                    <th className="px-4 py-3">رقم المرجع</th>
                                    <th className="px-4 py-3">التاريخ</th>
                                    <th className="px-4 py-3">فاتورة البيع</th>
                                    <th className="px-4 py-3">العميل</th>
                                    <th className="px-4 py-3">طريقة الدفع</th>
                                    <th className="px-4 py-3">الفرع</th>
                                    <th className="px-4 py-3 text-left">المبلغ المحصل</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800/60">
                                {payments.data && payments.data.length > 0 ? (
                                    payments.data.map((p) => (
                                        <tr key={p.id} className="hover:bg-slate-800/30 transition">
                                            <td className="px-4 py-3 font-mono text-slate-300 text-xs">{p.reference || `#PAY-${p.id}`}</td>
                                            <td className="px-4 py-3 text-slate-300">{p.date}</td>
                                            <td className="px-4 py-3">
                                                {p.sale_order ? (
                                                    <span className="font-semibold text-blue-400">{p.sale_order.order_number}</span>
                                                ) : (
                                                    <span className="text-slate-500">-</span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-slate-200">{p.sale_order?.contact?.name || 'عميل نقدي'}</td>
                                            <td className="px-4 py-3">
                                                <span className="px-2 py-0.5 rounded text-xs bg-slate-800 text-slate-300 border border-slate-700">
                                                    {p.payment_method?.name || 'نقدي'}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-slate-400 text-xs">{p.sale_order?.branch?.name || '-'}</td>
                                            <td className="px-4 py-3 text-left font-bold text-emerald-400">
                                                {formatCurrency(p.amount)}
                                            </td>
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan="7" className="text-center py-8 text-slate-500">
                                            لا توجد مدفوعات مطابقة لمعايير البحث
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {payments.links && payments.links.length > 3 && (
                        <div className="px-4 py-3 border-t border-slate-800 flex justify-center gap-1 print:hidden">
                            {payments.links.map((link, idx) => (
                                <button
                                    key={idx}
                                    onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                                    disabled={!link.url}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                    className={`px-3 py-1 rounded-lg text-xs font-medium transition ${
                                        link.active
                                            ? 'bg-emerald-600 text-white'
                                            : link.url
                                            ? 'bg-slate-800 text-slate-300 hover:bg-slate-700'
                                            : 'text-slate-600 cursor-not-allowed'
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
