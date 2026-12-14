import React, { useState, useMemo } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import {
    BarChart3,
    Filter,
    Search,
    DollarSign,
    Package,
    RotateCcw,
    Warehouse as WarehouseIcon,
    Download,
    Printer,
    ChevronDown,
    ChevronUp
} from 'lucide-react';
import DataTableToolbar from '@/Components/DataTableToolbar';

export default function SummaryReport({
    products,
    warehouses = [],
    categories = [],
    filters = {},
    canViewCost = false,
    columnTotals = {},
    grandTotals = { total_quantity: 0, total_cost: 0 },
}) {
    const [categoryId, setCategoryId] = useState(filters?.category_id || '');
    const [search, setSearch] = useState(filters?.search || '');
    const [perPage, setPerPage] = useState(Number(filters?.per_page || 25));
    const [showFilter, setShowFilter] = useState(true);

    // Dynamic columns definition
    const columns = useMemo(() => {
        const base = [
            { key: 'sku', label: 'رمز الصنف (SKU)', visible: true },
            { key: 'name', label: 'اسم الصنف', visible: true },
            { key: 'category', label: 'التصنيف', visible: true },
            { key: 'unit', label: 'الوحدة', visible: true },
        ];

        warehouses.forEach((wh) => {
            base.push({
                key: `wh_${wh.id}`,
                label: wh.name,
                visible: true,
                isWarehouse: true,
                warehouseId: wh.id,
            });
        });

        base.push({ key: 'total_quantity', label: 'إجمالي الكمية', visible: true });

        if (canViewCost) {
            base.push({ key: 'unit_cost', label: 'سعر التكلفة', visible: true });
            base.push({ key: 'total_valuation', label: 'إجمالي التقييم', visible: true });
        }

        return base;
    }, [warehouses, canViewCost]);

    const applyFilters = (customPerPage = perPage) => {
        router.get('/inventory/reports/summary', {
            category_id: categoryId,
            search: search,
            per_page: customPerPage,
            page: 1,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handlePerPageChange = (newPerPage) => {
        setPerPage(newPerPage);
        applyFilters(newPerPage);
    };

    const resetFilters = () => {
        setCategoryId('');
        setSearch('');
        setPerPage(25);
        router.get('/inventory/reports/summary');
    };

    const getExportUrl = () => {
        const params = new URLSearchParams();
        if (categoryId) params.append('category_id', categoryId);
        if (search) params.append('search', search);
        params.append('export', 'csv');
        return `/inventory/reports/summary?${params.toString()}`;
    };

    return (
        <AppLayout title="ملخص تقرير المخزون (الجدول المتقاطع)">
            <Head title="ملخص تقرير المخزون" />

            {/* Header & Sub-Navigation Tabs */}
            <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-[#475467] mb-1">
                        <Link href="/inventory" className="hover:text-[#2167B2] transition">المخازن</Link>
                        <span>/</span>
                        <span className="text-[#172033] font-bold">تقارير الجرد</span>
                    </div>
                    <h2 className="text-xl font-extrabold text-[#172033] flex items-center gap-2.5">
                        <div className="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700">
                            <BarChart3 size={20} />
                        </div>
                        <span>ملخص المخزون كجدول متقاطع (Matrix Stock Summary)</span>
                    </h2>
                    <p className="text-xs text-[#475467] mt-1">
                        توزيع أرصدة كافة الأصناف عبر جميع المستودعات المصرح بها في شاشة متقاطعة واحدة
                    </p>
                </div>

                {/* Sub-nav Tabs */}
                <div className="flex flex-wrap items-center gap-2 bg-[#F8FAFC] p-1.5 rounded-xl border border-[#D5DEE8]">
                    <Link
                        href="/inventory/reports/stocktaking-cost"
                        className="px-3.5 py-1.5 text-xs font-bold rounded-lg text-[#475467] hover:text-[#172033] transition"
                    >
                        الجرد بالتكلفة
                    </Link>
                    <Link
                        href="/inventory/reports/stocktaking-sale"
                        className="px-3.5 py-1.5 text-xs font-bold rounded-lg text-[#475467] hover:text-[#172033] transition"
                    >
                        الجرد بسعر البيع
                    </Link>
                    <Link
                        href="/inventory/reports/stocktaking-no-price"
                        className="px-3.5 py-1.5 text-xs font-bold rounded-lg text-[#475467] hover:text-[#172033] transition"
                    >
                        جرد بدون أسعار
                    </Link>
                    <Link
                        href="/inventory/reports/summary"
                        className="px-3.5 py-1.5 text-xs font-bold rounded-lg bg-white text-[#2167B2] shadow-sm border border-[#D5DEE8]"
                    >
                        ملخص الأرصدة المتقاطع
                    </Link>
                </div>
            </div>

            {/* KPI Summary Cards */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                <div className="bg-white rounded-xl border border-[#D5DEE8] p-4 flex items-center justify-between shadow-sm">
                    <div>
                        <div className="text-xs text-[#475467] font-semibold mb-1">إجمالي كميات المخزون بالمستودعات</div>
                        <div className="text-2xl font-black text-[#172033]">
                            {Number(grandTotals.total_quantity || 0).toLocaleString()}
                        </div>
                    </div>
                    <div className="w-12 h-12 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-[#2167B2]">
                        <Package size={24} />
                    </div>
                </div>

                {canViewCost && (
                    <div className="bg-white rounded-xl border border-[#D5DEE8] p-4 flex items-center justify-between shadow-sm">
                        <div>
                            <div className="text-xs text-[#475467] font-semibold mb-1">إجمالي تقييم المخزون (سعر التكلفة)</div>
                            <div className="text-2xl font-black text-emerald-700">
                                {Number(grandTotals.total_cost || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} SAR
                            </div>
                        </div>
                        <div className="w-12 h-12 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-600">
                            <DollarSign size={24} />
                        </div>
                    </div>
                )}

                <div className="bg-white rounded-xl border border-[#D5DEE8] p-4 flex items-center justify-between shadow-sm">
                    <div>
                        <div className="text-xs text-[#475467] font-semibold mb-1">عدد المستودعات النشطة</div>
                        <div className="text-2xl font-black text-[#172033]">
                            {warehouses.length}
                        </div>
                    </div>
                    <div className="w-12 h-12 rounded-xl bg-purple-50 border border-purple-200 flex items-center justify-center text-purple-600">
                        <WarehouseIcon size={24} />
                    </div>
                </div>
            </div>

            {/* Filter Section (Ultra Soft Collapsible Style) */}
            <div className="bg-white rounded-xl border border-[#D5DEE8] mb-6 shadow-sm overflow-hidden">
                <button
                    type="button"
                    onClick={() => setShowFilter(!showFilter)}
                    className="w-full flex items-center justify-between p-4 bg-white hover:bg-slate-50 transition border-b border-[#D5DEE8]/50 text-right"
                >
                    <div className="flex items-center gap-2 text-sm font-bold text-[#172033]">
                        <Filter size={16} className="text-[#2167B2]" />
                        <span>التصفية</span>
                    </div>
                    {showFilter ? <ChevronUp size={16} className="text-[#475467]" /> : <ChevronDown size={16} className="text-[#475467]" />}
                </button>
                {showFilter && (
                    <div className="p-4 bg-white">
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label className="block text-xs font-bold text-[#475467] mb-1">التصنيف</label>
                                <select
                                    value={categoryId}
                                    onChange={(e) => setCategoryId(e.target.value)}
                                    className="w-full bg-[#F8FAFC] border border-[#D5DEE8] rounded-lg px-3 py-2 text-xs font-semibold text-[#172033] focus:ring-1 focus:ring-[#2167B2]"
                                >
                                    <option value="">كافة التصنيفات</option>
                                    {categories.map((c) => (
                                        <option key={c.id} value={c.id}>{c.name}</option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-[#475467] mb-1">بحث بالاسم أو الرمز (SKU)</label>
                                <div className="relative">
                                    <Search size={14} className="absolute right-3 top-1/2 -translate-y-1/2 text-[#475467]" />
                                    <input
                                        type="text"
                                        placeholder="بحث..."
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                                        className="w-full bg-[#F8FAFC] border border-[#D5DEE8] rounded-lg pr-9 pl-3 py-2 text-xs font-semibold text-[#172033] focus:ring-1 focus:ring-[#2167B2]"
                                    />
                                </div>
                            </div>

                            <div className="flex items-end gap-2">
                                <button
                                    type="button"
                                    onClick={() => applyFilters()}
                                    className="flex-1 bg-[#2167B2] text-white rounded-lg px-4 py-2 text-xs font-bold hover:bg-[#1a5390] transition shadow-sm"
                                >
                                    تطبيق الفلتر
                                </button>
                                <button
                                    type="button"
                                    onClick={resetFilters}
                                    className="p-2 border border-[#D5DEE8] rounded-lg text-[#475467] hover:bg-slate-50 transition"
                                    title="إعادة تعيين"
                                >
                                    <RotateCcw size={16} />
                                </button>
                            </div>
                        </div>
                    </div>
                )}
            </div>

            {/* Toolbar: Actions & Export */}
            <div className="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div className="flex items-center gap-2">
                    <span className="text-xs text-[#475467] font-semibold">عرض:</span>
                    <select
                        value={perPage}
                        onChange={(e) => handlePerPageChange(Number(e.target.value))}
                        className="bg-white border border-[#D5DEE8] rounded-lg px-2.5 py-1 text-xs font-bold text-[#172033]"
                    >
                        <option value={10}>10</option>
                        <option value={25}>25</option>
                        <option value={50}>50</option>
                        <option value={100}>100</option>
                    </select>
                    <span className="text-xs text-[#475467]">صنف لكل صفحة</span>
                </div>

                <div className="flex items-center gap-2">
                    <a
                        href={getExportUrl()}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold bg-white border border-[#D5DEE8] rounded-lg text-[#172033] hover:bg-slate-50 transition shadow-sm"
                    >
                        <Download size={14} className="text-[#2167B2]" />
                        <span>تصدير CSV (كامل الخادم)</span>
                    </a>
                    <button
                        type="button"
                        onClick={() => window.print()}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold bg-white border border-[#D5DEE8] rounded-lg text-[#172033] hover:bg-slate-50 transition shadow-sm"
                    >
                        <Printer size={14} className="text-[#475467]" />
                        <span>طباعة</span>
                    </button>
                </div>
            </div>

            {/* Cross-Tab Matrix Table */}
            <div className="bg-white rounded-xl border border-[#D5DEE8] overflow-hidden shadow-sm">
                <div className="overflow-x-auto">
                    <table className="w-full text-right border-collapse text-xs">
                        <thead>
                            <tr className="bg-inv-table-header-dark text-white">
                                <th className="py-3 px-3 font-extrabold w-10 text-center border-l border-white/20">#</th>
                                <th className="py-3 px-3 font-extrabold border-l border-white/20">رمز الصنف</th>
                                <th className="py-3 px-3 font-extrabold min-w-[160px] border-l border-white/20">اسم الصنف</th>
                                <th className="py-3 px-3 font-extrabold border-l border-white/20">التصنيف</th>
                                <th className="py-3 px-3 font-extrabold border-l border-white/20">الوحدة</th>

                                {/* Warehouse Dynamic Columns */}
                                {warehouses.map((wh) => (
                                    <th key={wh.id} className="py-3 px-3 font-extrabold text-center bg-[#184677] border-l border-white/20">
                                        <div className="flex items-center justify-center gap-1 text-white">
                                            <WarehouseIcon size={12} />
                                            <span>{wh.name}</span>
                                        </div>
                                    </th>
                                ))}

                                <th className="py-3 px-3 font-extrabold text-center bg-[#153e6b] font-black border-l border-white/20">
                                    إجمالي الكمية
                                </th>

                                {canViewCost && (
                                    <>
                                        <th className="py-3 px-3 font-extrabold text-left border-l border-white/20">سعر التكلفة</th>
                                        <th className="py-3 px-3 font-extrabold text-left bg-[#12365e]">إجمالي التقييم</th>
                                    </>
                                )}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#D5DEE8]">
                            {products?.data?.length === 0 ? (
                                <tr>
                                    <td colSpan={6 + warehouses.length + (canViewCost ? 2 : 0)} className="text-center py-10 text-[#475467]">
                                        لا توجد بيانات مطابقة لمعايير البحث
                                    </td>
                                </tr>
                            ) : (
                                products?.data?.map((prod, idx) => (
                                    <tr key={prod.id} className="hover:bg-slate-50/80 transition font-semibold text-[#172033]">
                                        <td className="py-3 px-3 text-center text-[#475467] font-normal">
                                            {(products.current_page - 1) * products.per_page + idx + 1}
                                        </td>
                                        <td className="py-3 px-3 font-mono text-xs text-[#2167B2]">
                                            {prod.sku || '—'}
                                        </td>
                                        <td className="py-3 px-3 font-bold">
                                            <Link
                                                href={`/inventory/reports/product-ledger/${prod.id}`}
                                                className="hover:text-[#2167B2] hover:underline"
                                                title="عرض كرت الصنف وحركاته"
                                            >
                                                {prod.name}
                                            </Link>
                                        </td>
                                        <td className="py-3 px-3 text-[#475467]">
                                            {prod.category?.name || '—'}
                                        </td>
                                        <td className="py-3 px-3 text-[#475467]">
                                            {prod.unit?.name || '—'}
                                        </td>

                                        {/* Quantities per Warehouse */}
                                        {warehouses.map((wh) => {
                                            const qty = prod.warehouse_quantities?.[wh.id] ?? 0;
                                            return (
                                                <td key={wh.id} className={`py-3 px-3 text-center border-r border-slate-100 ${qty > 0 ? 'font-bold text-[#172033]' : 'text-slate-300'}`}>
                                                    {qty > 0 ? Number(qty).toLocaleString() : '0'}
                                                </td>
                                            );
                                        })}

                                        {/* Total Quantity */}
                                        <td className="py-3 px-3 text-center font-black bg-slate-50 text-[#172033]">
                                            {Number(prod.total_quantity || 0).toLocaleString()}
                                        </td>

                                        {canViewCost && (
                                            <>
                                                <td className="py-3 px-3 text-left font-mono text-[#475467]">
                                                    {Number(prod.unit_cost || 0).toFixed(2)} SAR
                                                </td>
                                                <td className="py-3 px-3 text-left font-mono font-bold text-emerald-700 bg-emerald-50/30">
                                                    {Number(prod.total_valuation || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} SAR
                                                </td>
                                            </>
                                        )}
                                    </tr>
                                ))
                            )}
                        </tbody>

                        {/* tfoot: Totals Row */}
                        {products?.data?.length > 0 && (
                            <tfoot>
                                <tr className="bg-[#F8FAFC] border-t-2 border-[#D5DEE8] font-black text-[#172033]">
                                    <td colSpan={5} className="py-3 px-4 text-right">
                                        الإجمالي العام للمخزون المصرح:
                                    </td>

                                    {/* Warehouse Column Totals */}
                                    {warehouses.map((wh) => (
                                        <td key={wh.id} className="py-3 px-3 text-center text-[#2167B2] border-r border-slate-200">
                                            {Number(columnTotals[wh.id] || 0).toLocaleString()}
                                        </td>
                                    ))}

                                    {/* Grand Total Quantity */}
                                    <td className="py-3 px-3 text-center bg-slate-200/60 font-black text-slate-900">
                                        {Number(grandTotals.total_quantity || 0).toLocaleString()}
                                    </td>

                                    {canViewCost && (
                                        <>
                                            <td className="py-3 px-3 text-left text-[#475467] font-normal">—</td>
                                            <td className="py-3 px-3 text-left font-mono font-black text-emerald-800 bg-emerald-100/50">
                                                {Number(grandTotals.total_cost || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} SAR
                                            </td>
                                        </>
                                    )}
                                </tr>
                            </tfoot>
                        )}
                    </table>
                </div>

                {/* Pagination Controls */}
                {products?.links && products.links.length > 3 && (
                    <div className="flex items-center justify-between px-4 py-3 border-t border-[#D5DEE8] bg-[#F8FAFC]">
                        <div className="text-xs text-[#475467]">
                            عرض من {products.from || 0} إلى {products.to || 0} من أصل {products.total} صنف
                        </div>
                        <div className="flex items-center gap-1">
                            {products.links.map((link, i) => (
                                <button
                                    key={i}
                                    disabled={!link.url || link.active}
                                    onClick={() => link.url && router.visit(link.url, { preserveScroll: true, preserveState: true })}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                    className={`px-3 py-1 text-xs rounded-lg font-bold transition ${
                                        link.active
                                            ? 'bg-[#2167B2] text-white'
                                            : !link.url
                                            ? 'text-slate-300 cursor-not-allowed'
                                            : 'bg-white border border-[#D5DEE8] text-[#172033] hover:bg-slate-50'
                                    }`}
                                />
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
