import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    Package,
    Search,
    Printer,
    Building2,
    Tags,
    Bookmark,
    User,
    Calendar,
    RefreshCw,
    TrendingUp,
    Percent,
} from 'lucide-react';

export default function ProductsSales({
    lines = { data: [] },
    summary = {},
    categories = [],
    brands = [],
    customers = [],
    branches = [],
    filters = {},
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [categoryId, setCategoryId] = useState(filters.category_id || '');
    const [brandId, setBrandId] = useState(filters.brand_id || '');
    const [contactId, setContactId] = useState(filters.contact_id || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get('/sales/reports/products-sales', {
            search,
            category_id: categoryId,
            brand_id: brandId,
            contact_id: contactId,
            branch_id: branchId,
            date_from: dateFrom,
            date_to: dateTo,
        }, { preserveState: true });
    };

    const handleReset = () => {
        setSearch('');
        setCategoryId('');
        setBrandId('');
        setContactId('');
        setBranchId('');
        setDateFrom('');
        setDateTo('');
        router.get('/sales/reports/products-sales', {}, { preserveState: true });
    };

    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    return (
        <AppLayout title="تقرير مبيعات المنتجات">
            <Head title="تقرير مبيعات المنتجات" />

            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div className="flex items-center gap-3">
                        <div className="p-2.5 bg-indigo-500/10 rounded-xl border border-indigo-500/20 text-indigo-400">
                            <Package className="w-6 h-6" />
                        </div>
                        <div>
                            <h1 className="text-xl font-bold text-white tracking-wide">تقرير مبيعات المنتجات التفصيلي</h1>
                            <p className="text-xs text-slate-400">حركة الأصناف المباعة، الكميات، الأسعار، وإجمالي المبيعات</p>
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
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <span className="text-xs text-slate-400 font-medium">إجمالي الكميات المباعة</span>
                            <h3 className="text-xl font-bold text-white mt-1">{Number(summary.total_quantity || 0).toLocaleString()}</h3>
                        </div>
                        <div className="p-3 bg-blue-500/10 rounded-xl text-blue-400">
                            <Package className="w-6 h-6" />
                        </div>
                    </div>

                    <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <span className="text-xs text-slate-400 font-medium">إجمالي قيمة المبيعات</span>
                            <h3 className="text-xl font-bold text-emerald-400 mt-1">{formatCurrency(summary.total_amount)}</h3>
                        </div>
                        <div className="p-3 bg-emerald-500/10 rounded-xl text-emerald-400">
                            <TrendingUp className="w-6 h-6" />
                        </div>
                    </div>

                    <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <span className="text-xs text-slate-400 font-medium">إجمالي الضرائب المحتسبة</span>
                            <h3 className="text-xl font-bold text-amber-400 mt-1">{formatCurrency(summary.total_tax)}</h3>
                        </div>
                        <div className="p-3 bg-amber-500/10 rounded-xl text-amber-400">
                            <Percent className="w-6 h-6" />
                        </div>
                    </div>
                </div>

                {/* Filters */}
                <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4 print:hidden">
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">بحث بالمنتج أو الكود أو الفاتورة</label>
                            <div className="relative">
                                <Search className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="اسم المنتج، SKU، باركود..."
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">التصنيف</label>
                            <div className="relative">
                                <Tags className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={categoryId}
                                    onChange={(e) => setCategoryId(e.target.value)}
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition"
                                >
                                    <option value="">كل التصنيفات</option>
                                    {categories.map((c) => (
                                        <option key={c.id} value={c.id}>{c.name}</option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">العلامة التجارية</label>
                            <div className="relative">
                                <Bookmark className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={brandId}
                                    onChange={(e) => setBrandId(e.target.value)}
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition"
                                >
                                    <option value="">كل العلامات التجارية</option>
                                    {brands.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">العميل</label>
                            <div className="relative">
                                <User className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={contactId}
                                    onChange={(e) => setContactId(e.target.value)}
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition"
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
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition"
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
                                className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">إلى تاريخ</label>
                            <input
                                type="date"
                                value={dateTo}
                                onChange={(e) => setDateTo(e.target.value)}
                                className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition"
                            />
                        </div>

                        <div className="flex gap-2">
                            <button
                                type="submit"
                                className="flex-1 flex items-center justify-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-sm font-semibold transition"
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
                                    <th className="px-4 py-3">رقم الفاتورة</th>
                                    <th className="px-4 py-3">التاريخ</th>
                                    <th className="px-4 py-3">العميل</th>
                                    <th className="px-4 py-3 text-center">الكمية</th>
                                    <th className="px-4 py-3 text-left">سعر الوحدة</th>
                                    <th className="px-4 py-3 text-left">الضريبة</th>
                                    <th className="px-4 py-3 text-left">الإجمالي</th>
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
                                            <td className="px-4 py-3 text-blue-400 font-semibold">{l.sale_order?.order_number}</td>
                                            <td className="px-4 py-3 text-slate-300 text-xs">{l.sale_order?.date}</td>
                                            <td className="px-4 py-3 text-slate-300">{l.sale_order?.contact?.name || 'عميل نقدي'}</td>
                                            <td className="px-4 py-3 text-center font-bold text-white">
                                                {Number(l.quantity)} {l.unit?.name || ''}
                                            </td>
                                            <td className="px-4 py-3 text-left text-slate-300">{formatCurrency(l.unit_price)}</td>
                                            <td className="px-4 py-3 text-left text-amber-400">{formatCurrency(l.tax_amount)}</td>
                                            <td className="px-4 py-3 text-left font-bold text-emerald-400">
                                                {formatCurrency(l.total_amount)}
                                            </td>
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan="9" className="text-center py-8 text-slate-500">
                                            لا توجد بيانات مطابقة لمعايير البحث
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
                                            ? 'bg-indigo-600 text-white'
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
