import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    Undo2,
    Search,
    Printer,
    Building2,
    User,
    Calendar,
    RefreshCw,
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

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get('/sales/reports/products-returns', {
            search,
            contact_id: contactId,
            branch_id: branchId,
            date_from: dateFrom,
            date_to: dateTo,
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

    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    return (
        <AppLayout title="تقرير مرتجع منتجات المبيعات">
            <Head title="تقرير مرتجع منتجات المبيعات" />

            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div className="flex items-center gap-3">
                        <div className="p-2.5 bg-rose-500/10 rounded-xl border border-rose-500/20 text-rose-400">
                            <Undo2 className="w-6 h-6" />
                        </div>
                        <div>
                            <h1 className="text-xl font-bold text-white tracking-wide">تقرير مرتجع منتجات المبيعات</h1>
                            <p className="text-xs text-slate-400">سجل بالأصناف المرتجعة من العملاء وأسباب الإرجاع والإجماليات</p>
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

                {/* KPI Summary Cards */}
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <span className="text-xs text-slate-400 font-medium">إجمالي الكميات المرتجعة</span>
                            <h3 className="text-xl font-bold text-rose-400 mt-1">{Number(summary.total_quantity || 0).toLocaleString()}</h3>
                        </div>
                        <div className="p-3 bg-rose-500/10 rounded-xl text-rose-400">
                            <Package className="w-6 h-6" />
                        </div>
                    </div>

                    <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <span className="text-xs text-slate-400 font-medium">إجمالي قيمة المرتجعات</span>
                            <h3 className="text-xl font-bold text-rose-400 mt-1">{formatCurrency(summary.total_amount)}</h3>
                        </div>
                        <div className="p-3 bg-rose-500/10 rounded-xl text-rose-400">
                            <TrendingDown className="w-6 h-6" />
                        </div>
                    </div>
                </div>

                {/* Filters */}
                <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4 print:hidden">
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">بحث بالمنتج أو رقم المرتجع</label>
                            <div className="relative">
                                <Search className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="اسم الصنف، SKU، أو المرتجع..."
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-rose-500 focus:border-transparent outline-none transition"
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
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-rose-500 focus:border-transparent outline-none transition"
                                >
                                    <option value="">كل العملاء</option>
                                    {customers.map((c) => (
                                        <option key={c.id} value={c.id}>{c.name}</option>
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
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-rose-500 focus:border-transparent outline-none transition"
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
                                className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 focus:ring-2 focus:ring-rose-500 focus:border-transparent outline-none transition"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">إلى تاريخ</label>
                            <input
                                type="date"
                                value={dateTo}
                                onChange={(e) => setDateTo(e.target.value)}
                                className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 focus:ring-2 focus:ring-rose-500 focus:border-transparent outline-none transition"
                            />
                        </div>

                        <div className="sm:col-span-2 flex gap-2">
                            <button
                                type="submit"
                                className="flex-1 flex items-center justify-center gap-1.5 px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-sm font-semibold transition"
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
                                    <th className="px-4 py-3">الصنف</th>
                                    <th className="px-4 py-3">SKU</th>
                                    <th className="px-4 py-3">رقم المرتجع</th>
                                    <th className="px-4 py-3">الفاتورة الأصلية</th>
                                    <th className="px-4 py-3">التاريخ</th>
                                    <th className="px-4 py-3">العميل</th>
                                    <th className="px-4 py-3 text-center">الكمية المرتجعة</th>
                                    <th className="px-4 py-3 text-left">سعر الوحدة</th>
                                    <th className="px-4 py-3 text-left">إجمالي المرتجع</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800/60">
                                {lines.data && lines.data.length > 0 ? (
                                    lines.data.map((l) => (
                                        <tr key={l.id} className="hover:bg-slate-800/30 transition">
                                            <td className="px-4 py-3 font-medium text-white">
                                                {l.product?.name || '-'}
                                                {l.product?.category && (
                                                    <span className="block text-xs text-slate-500">{l.product.category.name}</span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 font-mono text-xs text-slate-400">{l.product?.sku || '-'}</td>
                                            <td className="px-4 py-3 text-rose-400 font-semibold">{l.sale_return?.return_number}</td>
                                            <td className="px-4 py-3 text-blue-400 text-xs font-mono">
                                                {l.sale_return?.original_sale?.order_number || '-'}
                                            </td>
                                            <td className="px-4 py-3 text-slate-300 text-xs">{l.sale_return?.date}</td>
                                            <td className="px-4 py-3 text-slate-300">{l.sale_return?.contact?.name || 'عميل نقدي'}</td>
                                            <td className="px-4 py-3 text-center font-bold text-rose-400">
                                                {Number(l.quantity)} {l.unit?.name || ''}
                                            </td>
                                            <td className="px-4 py-3 text-left text-slate-300">{formatCurrency(l.unit_price)}</td>
                                            <td className="px-4 py-3 text-left font-bold text-rose-400">
                                                {formatCurrency(l.total_amount)}
                                            </td>
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan="9" className="text-center py-8 text-slate-500">
                                            لا توجد مرتجعات مطابقة لمعايير البحث
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {lines.links && lines.links.length > 3 && (
                        <div className="px-4 py-3 border-t border-slate-800 flex justify-center gap-1 print:hidden">
                            {lines.links.map((link, idx) => (
                                <button
                                    key={idx}
                                    onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                                    disabled={!link.url}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                    className={`px-3 py-1 rounded-lg text-xs font-medium transition ${
                                        link.active
                                            ? 'bg-rose-600 text-white'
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
