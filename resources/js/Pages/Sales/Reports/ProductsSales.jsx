import React, { useState } from 'react';
import { Head, router, Link } from '@inertiajs/react';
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
    ArrowUpRight,
    Filter,
    RotateCcw,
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
        <AppLayout title="تقرير مبيعات المنتجات التفصيلي">
            <Head title="تقرير مبيعات المنتجات التفصيلي" />

            <div className="space-y-6">
                {/* Header & Breadcrumbs */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/" className="hover:text-[#1E6CB6] transition">الرئيسية</Link>
                            <span>/</span>
                            <Link href="/sales/all" className="hover:text-[#1E6CB6] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">تقرير مبيعات المنتجات التفصيلي</span>
                        </div>
                        <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-[#1E6CB6]">
                                <Package className="w-5 h-5" />
                            </div>
                            <span>تقرير مبيعات المنتجات التفصيلي</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-0.5">حركة الأصناف المباعة، الكميات، الأسعار، وإجمالي المبيعات والضرائب</p>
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

                {/* KPI Metrics Summary Cards */}
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4.5 shadow-2xs flex items-center gap-4">
                        <div className="w-12 h-12 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center text-[#1E6CB6] shrink-0">
                            <Package className="w-6 h-6" />
                        </div>
                        <div>
                            <span className="text-slate-500 text-xs font-semibold block">إجمالي الكميات المباعة</span>
                            <span className="text-xl font-bold text-slate-900 block mt-0.5 font-mono">
                                {Number(summary.total_quantity || 0).toLocaleString('ar-SA')}
                            </span>
                        </div>
                    </div>

                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4.5 shadow-2xs flex items-center gap-4">
                        <div className="w-12 h-12 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                            <TrendingUp className="w-6 h-6" />
                        </div>
                        <div>
                            <span className="text-slate-500 text-xs font-semibold block">إجمالي قيمة المبيعات</span>
                            <span className="text-xl font-bold text-slate-900 block mt-0.5 font-mono">
                                {formatCurrency(summary.total_amount)}
                            </span>
                        </div>
                    </div>

                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4.5 shadow-2xs flex items-center gap-4">
                        <div className="w-12 h-12 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600 shrink-0">
                            <Percent className="w-6 h-6" />
                        </div>
                        <div>
                            <span className="text-slate-500 text-xs font-semibold block">إجمالي الضرائب المحتسبة</span>
                            <span className="text-xl font-bold text-slate-900 block mt-0.5 font-mono">
                                {formatCurrency(summary.total_tax)}
                            </span>
                        </div>
                    </div>
                </div>

                {/* Filter Form Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs print:hidden">
                    <form onSubmit={handleFilter} className="space-y-4">
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1.5">بحث بالمنتج أو الكود أو الفاتورة</label>
                                <div className="relative">
                                    <Search className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    <input
                                        type="text"
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        placeholder="اسم المنتج، SKU، باركود..."
                                        className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
                                    />
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1.5">التصنيف</label>
                                <div className="relative">
                                    <Tags className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    <select
                                        value={categoryId}
                                        onChange={(e) => setCategoryId(e.target.value)}
                                        className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
                                    >
                                        <option value="">كل التصنيفات</option>
                                        {categories.map((c) => (
                                            <option key={c.id} value={c.id}>{c.name}</option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1.5">العلامة التجارية</label>
                                <div className="relative">
                                    <Bookmark className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    <select
                                        value={brandId}
                                        onChange={(e) => setBrandId(e.target.value)}
                                        className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
                                    >
                                        <option value="">كل العلامات التجارية</option>
                                        {brands.map((b) => (
                                            <option key={b.id} value={b.id}>{b.name}</option>
                                        ))}
                                    </select>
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
                                        value={dateTo}
                                        onChange={(e) => setDateTo(e.target.value)}
                                        className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
                                    />
                                </div>
                            </div>

                            <div className="flex items-end gap-2">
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
                                    title="إعادة تعيين"
                                >
                                    <RotateCcw className="w-3.5 h-3.5" />
                                    <span>مسح</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                {/* Data Table Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-2xs">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-600 font-bold border-b border-slate-200/90">
                                <tr>
                                    <th className="px-4 py-3.5">الصنف</th>
                                    <th className="px-4 py-3.5">رمز الصنف (SKU)</th>
                                    <th className="px-4 py-3.5">رقم الفاتورة</th>
                                    <th className="px-4 py-3.5">التاريخ</th>
                                    <th className="px-4 py-3.5">العميل</th>
                                    <th className="px-4 py-3.5 text-center">الكمية</th>
                                    <th className="px-4 py-3.5 text-left">سعر الوحدة</th>
                                    <th className="px-4 py-3.5 text-left">الضريبة</th>
                                    <th className="px-4 py-3.5 text-left">الإجمالي</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {lines.data && lines.data.length > 0 ? (
                                    lines.data.map((l) => (
                                        <tr key={l.id} className="hover:bg-slate-50/80 transition">
                                            <td className="px-4 py-3 font-semibold text-slate-900">
                                                {l.product?.name || '-'}
                                                {l.product?.category && (
                                                    <span className="block text-[11px] text-slate-500 font-normal">{l.product.category.name}</span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 font-mono text-slate-600">{l.product?.sku || '-'}</td>
                                            <td className="px-4 py-3">
                                                <Link
                                                    href={`/sales/${l.sale_order?.id}`}
                                                    className="font-bold text-[#1E6CB6] hover:underline"
                                                >
                                                    {l.sale_order?.order_number}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-3 text-slate-600 font-mono text-[11px]">{l.sale_order?.date}</td>
                                            <td className="px-4 py-3 text-slate-700 font-medium">{l.sale_order?.contact?.name || 'عميل نقدي'}</td>
                                            <td className="px-4 py-3 text-center font-bold text-slate-900 font-mono">
                                                {Number(l.quantity)} {l.unit?.name || ''}
                                            </td>
                                            <td className="px-4 py-3 text-left font-mono text-slate-700">{formatCurrency(l.unit_price)}</td>
                                            <td className="px-4 py-3 text-left font-mono text-amber-700 font-semibold">{formatCurrency(l.tax_amount)}</td>
                                            <td className="px-4 py-3 text-left font-bold text-emerald-700 font-mono">
                                                {formatCurrency(l.total_amount)}
                                            </td>
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan="9" className="text-center py-10 text-slate-500 font-medium">
                                            لا توجد بيانات مطابقة لمعايير البحث المحددة
                                        </td>
                                    </tr>
                                )}
                            </tbody>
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
