import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import {
    FileText,
    Filter,
    Search,
    Package,
    RotateCcw,
    Barcode,
    Warehouse as WarehouseIcon,
    Download,
    Printer,
    ArrowUpRight,
    ArrowDownLeft,
    Calendar,
    ChevronDown,
    ChevronUp
} from 'lucide-react';

export default function ProductLedger({
    product,
    allProducts = [],
    movements,
    currentBalance = 0,
    filters = {},
    warehouses = [],
}) {
    const [selectedProductId, setSelectedProductId] = useState(product?.id || '');
    const [warehouseId, setWarehouseId] = useState(filters?.warehouse_id || '');
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [perPage, setPerPage] = useState(Number(filters?.per_page || 25));
    const [showFilter, setShowFilter] = useState(true);

    const applyFilters = (customPerPage = perPage, prodId = selectedProductId) => {
        router.get(`/inventory/reports/product-ledger/${prodId}`, {
            warehouse_id: warehouseId,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: customPerPage,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleProductChange = (newId) => {
        setSelectedProductId(newId);
        applyFilters(perPage, newId);
    };

    const resetFilters = () => {
        setWarehouseId('');
        setDateFrom('');
        setDateTo('');
        setPerPage(25);
        router.get(`/inventory/reports/product-ledger/${product.id}`);
    };

    const getExportUrl = () => {
        const params = new URLSearchParams();
        if (warehouseId) params.append('warehouse_id', warehouseId);
        if (dateFrom) params.append('date_from', dateFrom);
        if (dateTo) params.append('date_to', dateTo);
        params.append('export', 'csv');
        return `/inventory/reports/product-ledger/${product.id}?${params.toString()}`;
    };

    const formatMovementType = (type) => {
        switch (type) {
            case 'purchase_in':
                return { label: 'فاتورة مشتريات', dir: 'in', color: 'text-emerald-700 bg-emerald-50 border-emerald-200' };
            case 'purchase_return_out':
                return { label: 'مرتجع مشتريات', dir: 'out', color: 'text-rose-700 bg-rose-50 border-rose-200' };
            case 'sale_out':
                return { label: 'فاتورة مبيعات', dir: 'out', color: 'text-blue-700 bg-blue-50 border-blue-200' };
            case 'sale_return_in':
                return { label: 'مرتجع مبيعات', dir: 'in', color: 'text-emerald-700 bg-emerald-50 border-emerald-200' };
            case 'transfer_in':
                return { label: 'تحويل وارد', dir: 'in', color: 'text-purple-700 bg-purple-50 border-purple-200' };
            case 'transfer_out':
                return { label: 'تحويل صادر', dir: 'out', color: 'text-amber-700 bg-amber-50 border-amber-200' };
            case 'adjustment_in':
                return { label: 'إذن إضافة', dir: 'in', color: 'text-teal-700 bg-teal-50 border-teal-200' };
            case 'adjustment_out':
                return { label: 'إذن صرف', dir: 'out', color: 'text-amber-700 bg-amber-50 border-amber-200' };
            case 'damaged_out':
                return { label: 'مخزون تالف', dir: 'out', color: 'text-red-700 bg-red-50 border-red-200' };
            case 'opening_stock':
                return { label: 'بضاعة أول المدة', dir: 'in', color: 'text-indigo-700 bg-indigo-50 border-indigo-200' };
            default:
                return { label: type, dir: 'in', color: 'text-slate-700 bg-slate-50 border-slate-200' };
        }
    };

    return (
        <AppLayout title={`سجل مخزون المنتج: ${product?.name || ''}`}>
            <Head title={`سجل مخزون: ${product?.name || ''}`} />

            {/* Header */}
            <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-[#475467] mb-1">
                        <Link href="/inventory" className="hover:text-[#2167B2] transition">المخازن</Link>
                        <span>/</span>
                        <Link href="/inventory/reports/stocktaking-sale" className="hover:text-[#2167B2] transition">تقارير الجرد</Link>
                        <span>/</span>
                        <span className="text-[#172033] font-bold">بطاقة الصنف</span>
                    </div>
                    <h2 className="text-xl font-extrabold text-[#172033] flex items-center gap-2.5">
                        <div className="w-9 h-9 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-[#2167B2]">
                            <FileText size={20} />
                        </div>
                        <span>سجل مخزون المنتج / بطاقة الصنف (Product Stock Ledger)</span>
                    </h2>
                    <p className="text-xs text-[#475467] mt-1">
                        تتبع زمني تفصيلي لكافة الحركات المخزنية الواردة والصادرة للصنف عبر الفترات والمستودعات
                    </p>
                </div>

                <div className="flex items-center gap-2">
                    <a
                        href={getExportUrl()}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold bg-white border border-[#D5DEE8] rounded-lg text-[#172033] hover:bg-slate-50 transition shadow-sm"
                    >
                        <Download size={14} className="text-[#2167B2]" />
                        <span>تصدير كشف الحركة CSV</span>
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

            {/* Product Summary Header Card */}
            <div className="bg-white border border-[#D5DEE8] rounded-2xl p-5 mb-6 shadow-sm">
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div className="flex-1">
                        <label className="block text-xs font-bold text-[#475467] mb-1.5">اختر صنفاً آخر لعرض بطاقته</label>
                        <select
                            value={selectedProductId}
                            onChange={(e) => handleProductChange(e.target.value)}
                            className="w-full md:max-w-md bg-[#F8FAFC] border border-[#D5DEE8] rounded-xl px-3 py-2 text-xs font-bold text-[#172033] focus:ring-1 focus:ring-[#2167B2]"
                        >
                            {allProducts.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.name} {p.sku ? `(${p.sku})` : ''}
                                </option>
                            ))}
                        </select>
                    </div>

                    {/* KPI metrics for this product */}
                    <div className="flex items-center gap-6 border-r md:border-r-0 md:border-l border-[#D5DEE8] pr-0 md:pl-6">
                        <div>
                            <span className="text-xs text-[#475467] font-semibold block">رمز الصنف (SKU)</span>
                            <span className="text-sm font-mono font-bold text-[#2167B2]">{product.sku || '—'}</span>
                        </div>
                        <div>
                            <span className="text-xs text-[#475467] font-semibold block">الوحدة الأساسية</span>
                            <span className="text-sm font-bold text-[#172033]">{product.unit?.name || '—'}</span>
                        </div>
                        <div>
                            <span className="text-xs text-[#475467] font-semibold block">الرصيد المتاح الحالي</span>
                            <span className="text-xl font-black text-emerald-700">
                                {Number(currentBalance).toLocaleString()}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {/* Filter Section (Collapsible Ultra Soft Style) */}
            <div className="bg-white border border-[#D5DEE8] rounded-xl mb-6 shadow-sm overflow-hidden">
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
                        <div className="grid grid-cols-1 md:grid-cols-4 gap-3">
                            <div>
                                <label className="block text-xs font-bold text-[#475467] mb-1">المستودع</label>
                                <select
                                    value={warehouseId}
                                    onChange={(e) => setWarehouseId(e.target.value)}
                                    className="w-full bg-[#F8FAFC] border border-[#D5DEE8] rounded-lg px-3 py-2 text-xs font-semibold text-[#172033] focus:ring-1 focus:ring-[#2167B2]"
                                >
                                    <option value="">كافة المستودعات</option>
                                    {warehouses.map((w) => (
                                        <option key={w.id} value={w.id}>{w.name}</option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-[#475467] mb-1">من تاريخ</label>
                                <input
                                    type="date"
                                    value={dateFrom}
                                    onChange={(e) => setDateFrom(e.target.value)}
                                    className="w-full bg-[#F8FAFC] border border-[#D5DEE8] rounded-lg px-3 py-2 text-xs font-semibold text-[#172033] focus:ring-1 focus:ring-[#2167B2]"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-[#475467] mb-1">إلى تاريخ</label>
                                <input
                                    type="date"
                                    value={dateTo}
                                    onChange={(e) => setDateTo(e.target.value)}
                                    className="w-full bg-[#F8FAFC] border border-[#D5DEE8] rounded-lg px-3 py-2 text-xs font-semibold text-[#172033] focus:ring-1 focus:ring-[#2167B2]"
                                />
                            </div>

                            <div className="flex items-end gap-2">
                                <button
                                    type="button"
                                    onClick={() => applyFilters()}
                                    className="flex-1 bg-[#2167B2] text-white rounded-lg px-4 py-2 text-xs font-bold hover:bg-[#1a5390] transition shadow-sm"
                                >
                                    تطبيق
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
                        onChange={(e) => {
                            setPerPage(Number(e.target.value));
                            applyFilters(Number(e.target.value));
                        }}
                        className="bg-white border border-[#D5DEE8] rounded-lg px-2.5 py-1 text-xs font-bold text-[#172033]"
                    >
                        <option value={10}>10</option>
                        <option value={25}>25</option>
                        <option value={50}>50</option>
                        <option value={100}>100</option>
                    </select>
                    <span className="text-xs text-[#475467]">حركة لكل صفحة</span>
                </div>

                <div className="flex items-center gap-2">
                    <a
                        href={getExportUrl()}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold bg-white border border-[#D5DEE8] rounded-lg text-[#172033] hover:bg-slate-50 transition shadow-sm"
                    >
                        <Download size={14} className="text-[#2167B2]" />
                        <span>تصدير CSV</span>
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

            {/* Movements Table */}
            <div className="bg-white border border-[#D5DEE8] rounded-2xl shadow-sm overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-right border-collapse text-xs">
                        <thead>
                            <tr className="bg-[#1C538C] text-white font-bold">
                                <th className="py-3 px-3 w-10 text-center border-l border-white/20">#</th>
                                <th className="py-3 px-3 min-w-[120px] border-l border-white/20">التاريخ والوقت</th>
                                <th className="py-3 px-3 border-l border-white/20">نوع الحركة</th>
                                <th className="py-3 px-3 border-l border-white/20">المستودع</th>
                                <th className="py-3 px-3 border-l border-white/20">المستند المرجعي</th>
                                <th className="py-3 px-3 text-center border-l border-white/20">الوارد (+)</th>
                                <th className="py-3 px-3 text-center border-l border-white/20">الصادر (-)</th>
                                <th className="py-3 px-3 text-left border-l border-white/20">التكلفة</th>
                                <th className="py-3 px-3">المسؤول</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#D5DEE8]">
                            {movements?.data?.length === 0 ? (
                                <tr>
                                    <td colSpan="9" className="text-center py-12 text-[#475467]">
                                        لا توجد حركات مخزنية مسجلة لهذا الصنف وفق المعايير المحددة.
                                    </td>
                                </tr>
                            ) : (
                                movements?.data?.map((m, idx) => {
                                    const meta = formatMovementType(m.type);
                                    const isIn = m.direction === 'in';
                                    return (
                                        <tr key={m.id} className="hover:bg-slate-50/80 transition font-semibold text-[#172033]">
                                            <td className="py-3 px-3 text-center text-[#475467] font-normal">
                                                {(movements.current_page - 1) * movements.per_page + idx + 1}
                                            </td>
                                            <td className="py-3 px-3 font-mono text-[11px] text-[#475467]">
                                                {m.created_at ? new Date(m.created_at).toLocaleString('ar-SA', { dateStyle: 'short', timeStyle: 'short' }) : '—'}
                                            </td>
                                            <td className="py-3 px-3">
                                                <span className={`inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border ${meta.color}`}>
                                                    {isIn ? <ArrowDownLeft size={11} /> : <ArrowUpRight size={11} />}
                                                    <span>{meta.label}</span>
                                                </span>
                                            </td>
                                            <td className="py-3 px-3 font-bold">
                                                {m.warehouse?.name || '—'}
                                            </td>
                                            <td className="py-3 px-3 font-mono text-xs text-[#2167B2]">
                                                {m.reference_type ? `${m.reference_type} #${m.reference_id}` : '—'}
                                            </td>
                                            <td className="py-3 px-3 text-center font-mono font-bold text-emerald-700 bg-emerald-50/20">
                                                {isIn ? `+${Number(m.quantity).toLocaleString()}` : '—'}
                                            </td>
                                            <td className="py-3 px-3 text-center font-mono font-bold text-rose-700 bg-rose-50/20">
                                                {!isIn ? `-${Number(m.quantity).toLocaleString()}` : '—'}
                                            </td>
                                            <td className="py-3 px-3 text-left font-mono text-[#475467]">
                                                {Number(m.unit_cost || 0).toFixed(2)} SAR
                                            </td>
                                            <td className="py-3 px-3 text-[#475467]">
                                                {m.creator?.name || '—'}
                                            </td>
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>
                    </table>
                </div>

                {/* Pagination */}
                {movements?.links && movements.links.length > 3 && (
                    <div className="flex items-center justify-between px-4 py-3 border-t border-[#D5DEE8] bg-[#F8FAFC]">
                        <div className="text-xs text-[#475467]">
                            عرض من {movements.from || 0} إلى {movements.to || 0} من أصل {movements.total} حركة
                        </div>
                        <div className="flex items-center gap-1">
                            {movements.links.map((link, i) => (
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
