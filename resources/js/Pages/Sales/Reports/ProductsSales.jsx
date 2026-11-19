import React, { useState } from 'react';
import { Head, router, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import DataTableToolbar from '@/Components/DataTableToolbar';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    Package,
    Search,
    Printer,
    Building2,
    Tags,
    Bookmark,
    User,
    Calendar,
    Filter,
    RotateCcw,
    Layers,
    FileSpreadsheet,
    Clock,
    Tag,
    ShieldAlert,
} from 'lucide-react';

export default function ProductsSales({
    lines = { data: [] },
    summary = {},
    can_view_cost = false,
    active_tab = 'detailed',
    groupedByDate = [],
    groupedByCategory = [],
    groupedByBrand = [],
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

    // التبويبات الخمسة المرجعية (حجب "مفصل مع الشراء" لمن لا يملك الصلاحية)
    const [activeTab, setActiveTab] = useState(filters.tab || active_tab || 'detailed');

    const allTabs = [
        { id: 'detailed', label: 'مفصلة' },
        ...(can_view_cost ? [{ id: 'detailed_purchase', label: 'مفصل (مع الشراء والربح)' }] : []),
        { id: 'grouped_date', label: 'فحص (حسب التاريخ)' },
        { id: 'grouped_category', label: 'بالتصنيف' },
        { id: 'grouped_brand', label: 'حسب العلامة التجارية' },
    ];

    // Common list tools: Columns visibility & Per Page (15 Reference Columns + 4 Cost Columns)
    const [perPage, setPerPage] = useState(Number(filters.per_page || lines.per_page || 15));
    const [columns, setColumns] = useState([
        { key: 'product', label: 'منتج', visible: true, accessor: l => l.product?.name || '-' },
        { key: 'sku', label: 'SKU', visible: true, accessor: l => l.product?.sku || '-' },
        { key: 'barcode', label: 'الباركوود', visible: true, accessor: l => l.product?.barcode || '-' },
        { key: 'item_no', label: 'Item no', visible: true, accessor: l => `#${l.id}` },
        { key: 'customer', label: 'اسم العميل', visible: true, accessor: l => l.sale_order?.contact?.name || 'عميل نقدي' },
        { key: 'contact_phone', label: 'رقم الاتصال', visible: true, accessor: l => l.sale_order?.contact?.phone || '-' },
        { key: 'order_number', label: 'الفاتورة رقم', visible: true, accessor: l => l.sale_order?.order_number || '-' },
        { key: 'date', label: 'تاريخ', visible: true, accessor: l => l.sale_order?.date || '-' },
        { key: 'quantity', label: 'الكمية', visible: true, accessor: l => `${Number(l.quantity)} ${l.unit?.name || ''}` },
        { key: 'unit_price', label: 'سعر الوحدة', visible: true, accessor: l => Number(l.unit_price || 0).toFixed(2) },
        { key: 'discount', label: 'الخصم', visible: true, accessor: l => Number(l.discount_amount || 0).toFixed(2) },
        { key: 'tax_amount', label: 'الضريبة', visible: true, accessor: l => Number(l.tax_amount || 0).toFixed(2) },
        { key: 'price_inc_tax', label: 'السعر شامل الضريبة', visible: true, accessor: l => Number(l.quantity > 0 ? (l.total_amount / l.quantity) : 0).toFixed(2) },
        { key: 'total_amount', label: 'المجموع', visible: true, accessor: l => Number(l.total_amount || 0).toFixed(2) },
        { key: 'payment_method', label: 'طريقة الدفع', visible: true, accessor: l => l.sale_order?.payments?.[0]?.payment_method?.name || 'نقدي' },
        ...(can_view_cost ? [
            { key: 'cost_price', label: 'سعر الشراء', visible: true, accessor: l => Number(l.cost_price || 0).toFixed(2) },
            { key: 'total_cost', label: 'إجمالي التكلفة', visible: true, accessor: l => Number(l.total_cost || 0).toFixed(2) },
            { key: 'profit', label: 'الربح', visible: true, accessor: l => Number(l.profit || 0).toFixed(2) },
            { key: 'margin', label: 'الهامش %', visible: true, accessor: l => `${Number(l.margin || 0).toFixed(1)}%` },
        ] : []),
    ]);

    const isColVisible = (key) => {
        const col = columns.find(c => c.key === key);
        return col ? col.visible !== false : true;
    };

    const handleToggleColumn = (key) => {
        setColumns(prev => prev.map(c => c.key === key ? { ...c, visible: !c.visible } : c));
    };

    const handleTabChange = (tabId) => {
        setActiveTab(tabId);
        router.get('/sales/reports/products-sales', {
            search,
            category_id: categoryId,
            brand_id: brandId,
            contact_id: contactId,
            branch_id: branchId,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: perPage,
            tab: tabId,
        }, { preserveState: true });
    };

    const handlePerPageChange = (newPerPage) => {
        setPerPage(newPerPage);
        router.get('/sales/reports/products-sales', {
            search,
            category_id: categoryId,
            brand_id: brandId,
            contact_id: contactId,
            branch_id: branchId,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: newPerPage,
            tab: activeTab,
        }, { preserveState: true });
    };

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
            per_page: perPage,
            tab: activeTab,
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
        router.get('/sales/reports/products-sales', { tab: 'detailed' }, { preserveState: true });
    };

    return (
        <AppLayout title="تقرير مبيعات المنتجات">
            <Head title="تقرير مبيعات المنتجات" />

            <div className="space-y-6">
                {/* Header & Breadcrumbs */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/" className="hover:text-[#1E6CB6] transition">الرئيسية</Link>
                            <span>/</span>
                            <Link href="/sales/all" className="hover:text-[#1E6CB6] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">تقرير مبيعات المنتجات</span>
                        </div>
                        <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-[#1E6CB6]">
                                <Package className="w-5 h-5" />
                            </div>
                            <span>تقرير مبيعات المنتجات</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-0.5">تحليل أداء مبيعات المنتجات والكميات وهوامش الربحية والتصنيفات</p>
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

                {/* Quick Metrics Bar */}
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 print:hidden">
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
                        <span className="text-xs text-slate-500 font-semibold block">إجمالي الكميات المباعة</span>
                        <div className="text-xl font-bold text-slate-900 mt-1 font-mono">
                            {Number(summary.total_quantity || 0).toLocaleString()}
                        </div>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
                        <span className="text-xs text-[#1E6CB6] font-semibold block">إجمالي المبيعات</span>
                        <div className="text-xl font-bold text-[#1E6CB6] mt-1 font-mono">
                            {formatCurrency(summary.total_amount || 0)}
                        </div>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
                        <span className="text-xs text-slate-600 font-semibold block">إجمالي الضريبة</span>
                        <div className="text-xl font-bold text-slate-800 mt-1 font-mono">
                            {formatCurrency(summary.total_tax || 0)}
                        </div>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
                        <span className="text-xs text-emerald-600 font-semibold block">عدد أسطر المبيعات</span>
                        <div className="text-xl font-bold text-emerald-700 mt-1 font-mono">
                            {summary.count || 0}
                        </div>
                    </div>
                </div>

                {/* Filters */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs print:hidden">
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">بحث بالمنتج أو الفاتورة</label>
                            <div className="relative">
                                <Search className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="اسم المنتج، SKU، الباركود، رقم الفاتورة..."
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
                                />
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
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">التصنيف</label>
                            <div className="relative">
                                <Tags className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={categoryId}
                                    onChange={(e) => setCategoryId(e.target.value)}
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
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
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
                                >
                                    <option value="">كل العلامات</option>
                                    {brands.map((b) => (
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

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">إلى تاريخ</label>
                            <input
                                type="date"
                                dir="ltr"
                                lang="en-CA"
                                value={dateTo}
                                onChange={(e) => setDateTo(e.target.value)}
                                className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
                            />
                        </div>

                        <div className="sm:col-span-2 flex items-end gap-2">
                            <button
                                type="submit"
                                className="flex-1 px-4 py-2 bg-[#1E6CB6] hover:bg-[#165896] text-white rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs"
                            >
                                <Filter className="w-3.5 h-3.5" />
                                <span>تطبيق التصفية</span>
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

                {/* Tabs & Table Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-2xs">
                    {/* Top Report Tabs (التبويبات الـ 5 المرجعية) */}
                    <div className="flex border-b border-slate-200 bg-slate-50/80 px-4 pt-3 overflow-x-auto gap-2">
                        {allTabs.map((tab) => (
                            <button
                                key={tab.id}
                                onClick={() => handleTabChange(tab.id)}
                                className={`px-4 py-2.5 rounded-t-xl text-xs font-bold transition whitespace-nowrap border-b-2 ${
                                    activeTab === tab.id
                                        ? 'bg-white border-[#1E6CB6] text-[#1E6CB6] shadow-2xs'
                                        : 'border-transparent text-slate-500 hover:text-slate-700 hover:bg-slate-100/50'
                                }`}
                            >
                                {tab.label}
                            </button>
                        ))}
                    </div>

                    {/* Common List Tools (للجداول المفصلة) */}
                    {(activeTab === 'detailed' || activeTab === 'detailed_purchase') && (
                        <DataTableToolbar
                            title="تقرير مبيعات المنتجات"
                            filename="products_sales_report"
                            columns={columns}
                            onToggleColumn={handleToggleColumn}
                            rows={lines.data || []}
                            perPage={perPage}
                            onPerPageChange={handlePerPageChange}
                        />
                    )}

                    {/* المحتوى حسب التبويب النشط */}
                    {(activeTab === 'detailed' || activeTab === 'detailed_purchase') && (
                        <div className="overflow-x-auto">
                            <table className="w-full text-right text-xs">
                                <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200/90 whitespace-nowrap">
                                    <tr>
                                        {isColVisible('product') && <th className="px-4 py-3.5">منتج</th>}
                                        {isColVisible('sku') && <th className="px-4 py-3.5">SKU</th>}
                                        {isColVisible('barcode') && <th className="px-4 py-3.5">الباركوود</th>}
                                        {isColVisible('item_no') && <th className="px-4 py-3.5">Item no</th>}
                                        {isColVisible('customer') && <th className="px-4 py-3.5">اسم العميل</th>}
                                        {isColVisible('contact_phone') && <th className="px-4 py-3.5">رقم الاتصال</th>}
                                        {isColVisible('order_number') && <th className="px-4 py-3.5">الفاتورة رقم</th>}
                                        {isColVisible('date') && <th className="px-4 py-3.5">تاريخ</th>}
                                        {isColVisible('quantity') && <th className="px-4 py-3.5 text-center">الكمية</th>}
                                        {isColVisible('unit_price') && <th className="px-4 py-3.5 text-left">سعر الوحدة</th>}
                                        {isColVisible('discount') && <th className="px-4 py-3.5 text-left">الخصم</th>}
                                        {isColVisible('tax_amount') && <th className="px-4 py-3.5 text-left">الضريبة</th>}
                                        {isColVisible('price_inc_tax') && <th className="px-4 py-3.5 text-left">السعر شامل الضريبة</th>}
                                        {isColVisible('total_amount') && <th className="px-4 py-3.5 text-left">المجموع</th>}
                                        {isColVisible('payment_method') && <th className="px-4 py-3.5 text-center">طريقة الدفع</th>}
                                        {activeTab === 'detailed_purchase' && can_view_cost && (
                                            <>
                                                {isColVisible('cost_price') && <th className="px-4 py-3.5 text-left bg-amber-50/50 text-amber-900">سعر الشراء</th>}
                                                {isColVisible('total_cost') && <th className="px-4 py-3.5 text-left bg-amber-50/50 text-amber-900">إجمالي التكلفة</th>}
                                                {isColVisible('profit') && <th className="px-4 py-3.5 text-left bg-emerald-50 text-emerald-900">الربح</th>}
                                                {isColVisible('margin') && <th className="px-4 py-3.5 text-center bg-emerald-50 text-emerald-900">الهامش %</th>}
                                            </>
                                        )}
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
                                                {isColVisible('barcode') && (
                                                    <td className="px-4 py-3 font-mono text-slate-600">
                                                        {l.product?.barcode || '-'}
                                                    </td>
                                                )}
                                                {isColVisible('item_no') && (
                                                    <td className="px-4 py-3 font-mono text-slate-500">
                                                        #{l.id}
                                                    </td>
                                                )}
                                                {isColVisible('customer') && (
                                                    <td className="px-4 py-3 text-slate-800 font-medium">
                                                        {l.sale_order?.contact?.name || 'عميل نقدي'}
                                                    </td>
                                                )}
                                                {isColVisible('contact_phone') && (
                                                    <td className="px-4 py-3 font-mono text-slate-600" dir="ltr">
                                                        {l.sale_order?.contact?.phone || '—'}
                                                    </td>
                                                )}
                                                {isColVisible('order_number') && (
                                                    <td className="px-4 py-3">
                                                        {l.sale_order ? (
                                                            <Link href={`/sales/${l.sale_order.id}`} className="font-bold text-[#1E6CB6] hover:underline font-mono">
                                                                {l.sale_order.order_number}
                                                            </Link>
                                                        ) : (
                                                            <span className="text-slate-400 font-mono">-</span>
                                                        )}
                                                    </td>
                                                )}
                                                {isColVisible('date') && (
                                                    <td className="px-4 py-3 text-slate-600 font-mono text-[11px]" dir="ltr">
                                                        {formatDate(l.sale_order?.date)}
                                                    </td>
                                                )}
                                                {isColVisible('quantity') && (
                                                    <td className="px-4 py-3 text-center font-bold text-slate-900 font-mono">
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
                                                    <td className="px-4 py-3 text-left font-bold text-slate-900 font-mono">
                                                        {formatCurrency(l.total_amount)}
                                                    </td>
                                                )}
                                                {isColVisible('payment_method') && (
                                                    <td className="px-4 py-3 text-center">
                                                        <span className="px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                                            {l.sale_order?.payments?.[0]?.payment_method?.name || 'نقدي'}
                                                        </span>
                                                    </td>
                                                )}
                                                {activeTab === 'detailed_purchase' && can_view_cost && (
                                                    <>
                                                        {isColVisible('cost_price') && (
                                                            <td className="px-4 py-3 text-left font-mono text-amber-900 bg-amber-50/30">
                                                                {formatCurrency(l.cost_price || 0)}
                                                            </td>
                                                        )}
                                                        {isColVisible('total_cost') && (
                                                            <td className="px-4 py-3 text-left font-mono text-amber-900 bg-amber-50/30">
                                                                {formatCurrency(l.total_cost || 0)}
                                                            </td>
                                                        )}
                                                        {isColVisible('profit') && (
                                                            <td className={`px-4 py-3 text-left font-mono font-bold bg-emerald-50/40 ${Number(l.profit) >= 0 ? 'text-emerald-700' : 'text-rose-700'}`}>
                                                                {formatCurrency(l.profit || 0)}
                                                            </td>
                                                        )}
                                                        {isColVisible('margin') && (
                                                            <td className="px-4 py-3 text-center font-mono font-bold text-emerald-800 bg-emerald-50/40">
                                                                {Number(l.margin || 0).toFixed(1)}%
                                                            </td>
                                                        )}
                                                    </>
                                                )}
                                            </tr>
                                        ))
                                    ) : (
                                        <tr>
                                            <td colSpan={20} className="px-4 py-12 text-center text-slate-400">
                                                لا توجد بيانات مطابقة لمعايير البحث.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {/* تبويب: فحص (حسب التاريخ) */}
                    {activeTab === 'grouped_date' && (
                        <div className="overflow-x-auto p-4">
                            <table className="w-full text-right text-xs">
                                <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="px-4 py-3">التاريخ</th>
                                        <th className="px-4 py-3 text-center">عدد الفواتير</th>
                                        <th className="px-4 py-3 text-center">إجمالي الكمية</th>
                                        <th className="px-4 py-3 text-left">إجمالي الضريبة</th>
                                        <th className="px-4 py-3 text-left">إجمالي المبيعات</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {groupedByDate && groupedByDate.length > 0 ? (
                                        groupedByDate.map((row, idx) => (
                                            <tr key={idx} className="hover:bg-slate-50">
                                                <td className="px-4 py-3 font-mono text-slate-800">{formatDate(row.sale_date)}</td>
                                                <td className="px-4 py-3 text-center font-mono font-bold text-[#1E6CB6]">{row.invoices_count}</td>
                                                <td className="px-4 py-3 text-center font-mono">{Number(row.total_quantity).toLocaleString()}</td>
                                                <td className="px-4 py-3 text-left font-mono text-slate-600">{formatCurrency(row.total_tax)}</td>
                                                <td className="px-4 py-3 text-left font-mono font-bold text-emerald-700">{formatCurrency(row.total_amount)}</td>
                                            </tr>
                                        ))
                                    ) : (
                                        <tr><td colSpan={5} className="py-8 text-center text-slate-400">لا توجد بيانات مسجلة.</td></tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {/* تبويب: بالتصنيف */}
                    {activeTab === 'grouped_category' && (
                        <div className="overflow-x-auto p-4">
                            <table className="w-full text-right text-xs">
                                <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="px-4 py-3">اسم التصنيف</th>
                                        <th className="px-4 py-3 text-center">عدد الأصناف</th>
                                        <th className="px-4 py-3 text-center">إجمالي الكمية المباعة</th>
                                        <th className="px-4 py-3 text-left">إجمالي المبيعات</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {groupedByCategory && groupedByCategory.length > 0 ? (
                                        groupedByCategory.map((row, idx) => (
                                            <tr key={idx} className="hover:bg-slate-50">
                                                <td className="px-4 py-3 font-bold text-slate-900">{row.category_name}</td>
                                                <td className="px-4 py-3 text-center font-mono font-bold text-[#1E6CB6]">{row.products_count}</td>
                                                <td className="px-4 py-3 text-center font-mono">{Number(row.total_quantity).toLocaleString()}</td>
                                                <td className="px-4 py-3 text-left font-mono font-bold text-emerald-700">{formatCurrency(row.total_amount)}</td>
                                            </tr>
                                        ))
                                    ) : (
                                        <tr><td colSpan={4} className="py-8 text-center text-slate-400">لا توجد بيانات مسجلة.</td></tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {/* تبويب: حسب العلامة التجارية */}
                    {activeTab === 'grouped_brand' && (
                        <div className="overflow-x-auto p-4">
                            <table className="w-full text-right text-xs">
                                <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="px-4 py-3">العلامة التجارية</th>
                                        <th className="px-4 py-3 text-center">عدد الأصناف</th>
                                        <th className="px-4 py-3 text-center">إجمالي الكمية المباعة</th>
                                        <th className="px-4 py-3 text-left">إجمالي المبيعات</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {groupedByBrand && groupedByBrand.length > 0 ? (
                                        groupedByBrand.map((row, idx) => (
                                            <tr key={idx} className="hover:bg-slate-50">
                                                <td className="px-4 py-3 font-bold text-slate-900">{row.brand_name}</td>
                                                <td className="px-4 py-3 text-center font-mono font-bold text-[#1E6CB6]">{row.products_count}</td>
                                                <td className="px-4 py-3 text-center font-mono">{Number(row.total_quantity).toLocaleString()}</td>
                                                <td className="px-4 py-3 text-left font-mono font-bold text-emerald-700">{formatCurrency(row.total_amount)}</td>
                                            </tr>
                                        ))
                                    ) : (
                                        <tr><td colSpan={4} className="py-8 text-center text-slate-400">لا توجد بيانات مسجلة.</td></tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
