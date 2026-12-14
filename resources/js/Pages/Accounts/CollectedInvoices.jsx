import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import Pagination from '@/Components/Sales/Pagination';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import {
    CheckCircle2,
    FileSpreadsheet,
    Filter,
    Printer,
    Receipt,
    RotateCcw,
    Search,
} from 'lucide-react';

function fmt(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

export default function CollectedInvoices({
    invoices = { data: [], links: [] },
    summary = {},
    branches = [],
    filters = {},
    can = {},
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [paymentStatus, setPaymentStatus] = useState(filters.payment_status || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');

    const buildQuery = (extra = {}) => ({
        search: search.trim() || undefined,
        branch_id: branchId || undefined,
        payment_status: paymentStatus || undefined,
        date_from: dateFrom || undefined,
        date_to: dateTo || undefined,
        ...extra,
    });

    const handleApply = (e) => {
        e?.preventDefault();
        router.get('/accounts/collected-invoices', buildQuery(), { preserveState: true });
    };

    const handleReset = () => {
        setSearch('');
        setBranchId('');
        setPaymentStatus('');
        setDateFrom('');
        setDateTo('');
        router.get('/accounts/collected-invoices');
    };

    const csvHref = () => {
        const params = new URLSearchParams();
        Object.entries(buildQuery({ export: 'csv' })).forEach(([k, v]) => {
            if (v !== undefined && v !== '') params.set(k, String(v));
        });
        return `/accounts/collected-invoices?${params.toString()}`;
    };

    const rows = invoices?.data || [];

    return (
        <AppLayout title="الفواتير المحصلة">
            <Head title="الفواتير المحصلة" />

            <PageHeader
                title="الفواتير المحصلة"
                icon={Receipt}
                actions={
                    <div className="flex items-center gap-2 print:hidden">
                        <a
                            href={csvHref()}
                            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-bold text-slate-700 transition"
                        >
                            <FileSpreadsheet size={15} className="text-emerald-600" />
                            <span>تصدير CSV</span>
                        </a>
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-bold text-slate-700 transition cursor-pointer"
                        >
                            <Printer size={15} />
                            <span>طباعة</span>
                        </button>
                    </div>
                }
            />

            <AccountingTabs active="accounts" />

            {/* Summary KPI Cards */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4" dir="rtl">
                <div className="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                    <div className="text-xs font-bold text-slate-500">عدد الفواتير المحصلة</div>
                    <div className="text-xl font-black text-slate-900 mt-1 font-mono">
                        {Number(summary?.invoices_count || 0)}
                    </div>
                </div>
                <div className="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                    <div className="text-xs font-bold text-slate-500">إجمالي الفواتير</div>
                    <div className="text-xl font-black text-slate-900 mt-1 font-mono">
                        {fmt(summary?.total_amount)}
                    </div>
                </div>
                <div className="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                    <div className="text-xs font-bold text-slate-500">إجمالي المحصّل</div>
                    <div className="text-xl font-black text-emerald-700 mt-1 font-mono">
                        {fmt(summary?.paid_amount)}
                    </div>
                </div>
                <div className="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                    <div className="text-xs font-bold text-slate-500">المتبقي غير المحصّل</div>
                    <div className="text-xl font-black text-amber-700 mt-1 font-mono">
                        {fmt(summary?.remaining_amount)}
                    </div>
                </div>
            </div>

            {/* Filters */}
            <form
                onSubmit={handleApply}
                className="bg-white border border-slate-200 rounded-2xl p-4 mb-4 flex flex-wrap items-end gap-3 shadow-2xs print:hidden"
                dir="rtl"
            >
                <div className="min-w-[200px] flex-1">
                    <label className="block text-xs font-bold text-slate-700 mb-1">بحث (رقم الفاتورة / العميل)</label>
                    <div className="relative">
                        <Search size={14} className="absolute right-3 top-2.5 text-slate-400" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="INV-... أو اسم العميل"
                            className="w-full h-9 pr-9 pl-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                        />
                    </div>
                </div>

                {can.view_all_branches && branches.length > 0 && (
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">الفرع</label>
                        <select
                            value={branchId}
                            onChange={(e) => setBranchId(e.target.value)}
                            className="h-9 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                        >
                            <option value="">كل الفروع</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {b.name}
                                </option>
                            ))}
                        </select>
                    </div>
                )}

                <div>
                    <label className="block text-xs font-bold text-slate-700 mb-1">حالة التحصيل</label>
                    <select
                        value={paymentStatus}
                        onChange={(e) => setPaymentStatus(e.target.value)}
                        className="h-9 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                    >
                        <option value="">الكل (كلي وجزئي)</option>
                        <option value="paid">محصلة بالكامل</option>
                        <option value="partial">محصلة جزئياً</option>
                    </select>
                </div>

                <div>
                    <label className="block text-xs font-bold text-slate-700 mb-1">من تاريخ</label>
                    <input
                        type="date"
                        value={dateFrom}
                        onChange={(e) => setDateFrom(e.target.value)}
                        className="h-9 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                    />
                </div>

                <div>
                    <label className="block text-xs font-bold text-slate-700 mb-1">إلى تاريخ</label>
                    <input
                        type="date"
                        value={dateTo}
                        onChange={(e) => setDateTo(e.target.value)}
                        className="h-9 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                    />
                </div>

                <div className="flex items-center gap-2">
                    <button
                        type="submit"
                        className="inline-flex items-center gap-1.5 h-9 px-4 rounded-xl bg-[#1E6CB6] hover:bg-[#15528A] text-white text-xs font-bold transition cursor-pointer"
                    >
                        <Filter size={14} />
                        <span>تصفية</span>
                    </button>
                    <button
                        type="button"
                        onClick={handleReset}
                        className="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer"
                    >
                        <RotateCcw size={14} />
                        <span>إعادة</span>
                    </button>
                </div>
            </form>

            {/* Table */}
            <div className="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-2xs" dir="rtl">
                <div className="overflow-x-auto">
                    <table className="w-full text-right text-sm border-collapse">
                        <thead className="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-600">
                            <tr>
                                <th className="py-3 px-4">رقم الفاتورة</th>
                                <th className="py-3 px-4">التاريخ</th>
                                <th className="py-3 px-4">العميل</th>
                                <th className="py-3 px-4">الفرع</th>
                                <th className="py-3 px-4">الإجمالي</th>
                                <th className="py-3 px-4">المحصّل</th>
                                <th className="py-3 px-4">المتبقي</th>
                                <th className="py-3 px-4">حالة التحصيل</th>
                                <th className="py-3 px-4">طرق الدفع</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 text-slate-800">
                            {rows.length === 0 ? (
                                <tr>
                                    <td colSpan={9} className="py-10 text-center text-sm text-slate-500">
                                        لا توجد فواتير محصلة مطابقة للفلاتر المحددة.
                                    </td>
                                </tr>
                            ) : (
                                rows.map((row) => (
                                    <tr key={row.id} className="hover:bg-slate-50/70 transition">
                                        <td className="py-3 px-4 font-mono font-bold">
                                            <Link
                                                href={`/sales/${row.id}`}
                                                className="text-[#1E6CB6] hover:underline"
                                            >
                                                {row.order_number}
                                            </Link>
                                        </td>
                                        <td className="py-3 px-4 font-mono text-xs text-slate-600">{row.date}</td>
                                        <td className="py-3 px-4 font-semibold">{row.customer_name}</td>
                                        <td className="py-3 px-4 text-xs text-slate-600">{row.branch_name}</td>
                                        <td className="py-3 px-4 font-mono font-semibold">{fmt(row.total_amount)}</td>
                                        <td className="py-3 px-4 font-mono font-bold text-emerald-700">
                                            {fmt(row.paid_amount)}
                                        </td>
                                        <td className="py-3 px-4 font-mono font-semibold text-amber-700">
                                            {fmt(row.remaining_amount)}
                                        </td>
                                        <td className="py-3 px-4">
                                            {row.payment_status === 'paid' ? (
                                                <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                                                    <CheckCircle2 size={12} /> محصلة بالكامل
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold">
                                                    محصلة جزئياً
                                                </span>
                                            )}
                                        </td>
                                        <td className="py-3 px-4 text-xs text-slate-600">{row.payment_methods}</td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                {invoices?.links && (
                    <div className="p-3 border-t border-slate-100 print:hidden">
                        <Pagination links={invoices.links} />
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
