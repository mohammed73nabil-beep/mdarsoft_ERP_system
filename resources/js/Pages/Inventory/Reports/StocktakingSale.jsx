import React, { useState, useMemo } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import {
    ClipboardList,
    Filter,
    Search,
    DollarSign,
    Package,
    RotateCcw,
    Barcode,
    Warehouse as WarehouseIcon,
    Layers,
    Download,
    Printer,
    FileText
} from 'lucide-react';
import DataTableToolbar from '@/Components/DataTableToolbar';

export default function StocktakingSale({ balances, filters, warehouses, categories, summary }) {
    const [filterOpen, setFilterOpen] = useState(true);
    const [warehouseId, setWarehouseId] = useState(filters?.warehouse_id || '');
    const [categoryId, setCategoryId] = useState(filters?.category_id || '');
    const [search, setSearch] = useState(filters?.search || '');
    const [perPage, setPerPage] = useState(Number(filters?.per_page || 25));

    // Column visibility state
    const [columnVisibility, setColumnVisibility] = useState({
        index: true,
        warehouse: true,
        barcode: true,
        sku: true,
        item_no: false,
        supplier_code: false,
        product_name: true,
        category: true,
        current_stock: true,
        sold_qty: true,
        transferred_qty: true,
        adjusted_qty: true,
        unit_sale_price: true,
        total_sale: true,
        actions: true,
    });

    const columns = useMemo(() => [
        { key: 'index', label: '#', visible: columnVisibility.index, accessor: (_, idx) => idx + 1 },
        { key: 'warehouse', label: 'المستودع', visible: columnVisibility.warehouse, accessor: (b) => b.warehouse?.name || '—' },
        { key: 'barcode', label: 'الباركود', visible: columnVisibility.barcode, accessor: (b) => b.barcode || '—' },
        { key: 'sku', label: 'رمز الصنف (SKU)', visible: columnVisibility.sku, accessor: (b) => b.product?.sku || '—' },
        { key: 'item_no', label: 'رقم الصنف', visible: columnVisibility.item_no, accessor: (b) => b.product?.item_no || '—' },
        { key: 'supplier_code', label: 'كود المورد', visible: columnVisibility.supplier_code, accessor: (b) => b.product?.supplier_product_code || '—' },
        { key: 'product_name', label: 'اسم المنتج', visible: columnVisibility.product_name, accessor: (b) => b.product?.name || '—' },
        { key: 'category', label: 'التصنيف', visible: columnVisibility.category, accessor: (b) => b.product?.category?.name || '—' },
        { key: 'current_stock', label: 'الرصيد المتاح', visible: columnVisibility.current_stock, accessor: (b) => b.current_stock },
        { key: 'sold_qty', label: 'مجموع المباع', visible: columnVisibility.sold_qty, accessor: (b) => b.sold_quantity ?? 0 },
        { key: 'transferred_qty', label: 'مجموع المحوّل', visible: columnVisibility.transferred_qty, accessor: (b) => b.transferred_quantity ?? 0 },
        { key: 'adjusted_qty', label: 'مجموع المعدّل', visible: columnVisibility.adjusted_qty, accessor: (b) => b.adjusted_quantity ?? 0 },
        { key: 'unit_sale_price', label: 'سعر البيع', visible: columnVisibility.unit_sale_price, accessor: (b) => `${Number(b.unit_sale_price || 0).toFixed(2)} SAR` },
        { key: 'total_sale', label: 'إجمالي القيمة البيعية', visible: columnVisibility.total_sale, accessor: (b) => `${Number(b.total_sale || 0).toFixed(2)} SAR` },
        { key: 'actions', label: 'إجراءات', visible: columnVisibility.actions, accessor: () => '' },
    ], [columnVisibility]);

    const handleToggleColumn = (key) => {
        setColumnVisibility((prev) => ({ ...prev, [key]: !prev[key] }));
    };

    const applyFilters = (customPerPage = perPage) => {
        router.get('/inventory/reports/stocktaking-sale', {
            warehouse_id: warehouseId,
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
        setWarehouseId('');
        setCategoryId('');
        setSearch('');
        setPerPage(25);
        router.get('/inventory/reports/stocktaking-sale');
    };

    const getExportUrl = () => {
        const params = new URLSearchParams();
        if (warehouseId) params.append('warehouse_id', warehouseId);
        if (categoryId) params.append('category_id', categoryId);
        if (search) params.append('search', search);
        params.append('export', 'csv');
        return `/inventory/reports/stocktaking-sale?${params.toString()}`;
    };

    return (
        <AppLayout title="تقرير الجرد بسعر البيع">
            <Head title="تقرير الجرد بسعر البيع" />

            {/* Header & Sub-Navigation Tabs */}
            <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-[#475467] mb-1">
                        <Link href="/inventory" className="hover:text-[#2167B2] transition">المخازن</Link>
                        <span>/</span>
                        <span className="text-[#172033] font-bold">تقارير الجرد</span>
                    </div>
                    <h2 className="text-xl font-extrabold text-[#172033] flex items-center gap-2.5">
                        <div className="w-9 h-9 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-[#2167B2]">
                            <ClipboardList size={20} />
                        </div>
                        <span>تقرير الجرد بسعر البيع (Stocktaking at Selling Price)</span>
                    </h2>
                    <p className="text-xs text-[#475467] mt-1">
                        تقييم المخزون المتاح بالأسعار البيعية وتتبع حركات المباع والمحوّل والمعدّل مع بطاقة الصنف
                    </p>
                </div>

                {/* Sub Navigation Tabs */}
                <div className="flex flex-wrap items-center gap-1 bg-white border border-[#D5DEE8] p-1.5 rounded-2xl text-xs shadow-xs">
                    <Link
                        href="/inventory/reports/stocktaking-cost"
                        className="px-3.5 py-1.5 rounded-xl font-semibold text-[#344054] hover:text-[#172033] hover:bg-[#F1F5F9] transition"
                    >
                        الجرد بالتكلفة
                    </Link>
                    <Link
                        href="/inventory/reports/stocktaking-serials"
                        className="px-3.5 py-1.5 rounded-xl font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition"
                    >
                        جرد الأجهزة بالسيريال / تصدير Excel
                    </Link>
                    <Link
                        href="/inventory/reports/stocktaking-sale"
                        className="px-3.5 py-1.5 rounded-xl font-bold bg-[#2167B2] text-white shadow-xs transition"
                    >
                        الجرد بسعر البيع
                    </Link>
                    <Link
                        href="/inventory/reports/stocktaking-no-price"
                        className="px-3.5 py-1.5 rounded-xl font-semibold text-[#344054] hover:text-[#172033] hover:bg-[#F1F5F9] transition"
                    >
                        جرد بدون أسعار
                    </Link>
                    <Link
                        href="/inventory/reports/summary"
                        className="px-3.5 py-1.5 rounded-xl font-semibold text-[#344054] hover:text-[#172033] hover:bg-[#F1F5F9] transition"
                    >
                        ملخص الأرصدة المتقاطع
                    </Link>
                </div>
            </div>

            {/* Summary Cards */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-4 mb-6">
                <div className="bg-white rounded-2xl border border-[#D5DEE8] p-4 flex items-center justify-between shadow-xs">
                    <div>
                        <span className="text-xs font-bold text-[#475467]">إجمالي الكميات المتاحة بالجرد</span>
                        <h3 className="text-2xl font-black text-[#172033] mt-1">
                            {Number(summary?.total_quantity || 0).toLocaleString()}
                        </h3>
                    </div>
                    <div className="w-12 h-12 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-[#2167B2]">
                        <Package size={22} />
                    </div>
                </div>

                <div className="bg-white rounded-2xl border border-[#D5DEE8] p-4 flex items-center justify-between shadow-xs">
                    <div>
                        <span className="text-xs font-bold text-[#475467]">إجمالي تقييم البيع (القيمة السوقية)</span>
                        <h3 className="text-2xl font-black text-purple-700 mt-1">
                            {Number(summary?.total_sale || 0).toLocaleString(undefined, { minimumFractionDigits: 2 })} SAR
                        </h3>
                    </div>
                    <div className="w-12 h-12 rounded-xl bg-purple-50 border border-purple-200 flex items-center justify-center text-purple-700">
                        <DollarSign size={22} />
                    </div>
                </div>
            </div>

            {/* Filters Box */}
            <div className="bg-white border border-[#D5DEE8] rounded-2xl p-4 mb-6 shadow-xs">
                <div className="flex items-center gap-2 mb-3 text-xs font-bold text-[#172033]">
                    <Filter size={15} className="text-[#2167B2]" />
                    <span>تصفية التقرير</span>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div>
                        <label className="block text-xs font-bold text-[#344054] mb-1">المستودع</label>
                        <select
                            value={warehouseId}
                            onChange={(e) => setWarehouseId(e.target.value)}
                            className="w-full bg-[#F8FAFC] border border-[#D5DEE8] rounded-xl px-3 py-2 text-xs font-semibold text-[#172033] focus:ring-1 focus:ring-[#2167B2]"
                        >
                            <option value="">كافة المستودعات</option>
                            {warehouses?.map((w) => (
                                <option key={w.id} value={w.id}>{w.name}</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-[#344054] mb-1">التصنيف</label>
                        <select
                            value={categoryId}
                            onChange={(e) => setCategoryId(e.target.value)}
                            className="w-full bg-[#F8FAFC] border border-[#D5DEE8] rounded-xl px-3 py-2 text-xs font-semibold text-[#172033] focus:ring-1 focus:ring-[#2167B2]"
                        >
                            <option value="">كافة التصنيفات</option>
                            {categories?.map((c) => (
                                <option key={c.id} value={c.id}>{c.name}</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-[#344054] mb-1">بحث سريع (اسم، SKU، باركود)</label>
                        <div className="relative">
                            <input
                                type="text"
                                placeholder="بحث..."
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                                className="w-full bg-[#F8FAFC] border border-[#D5DEE8] rounded-xl pl-3 pr-8 py-2 text-xs font-semibold text-[#172033] focus:ring-1 focus:ring-[#2167B2]"
                            />
                            <Search size={14} className="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#475467]" />
                        </div>
                    </div>

                    <div className="flex items-end gap-2">
                        <button
                            type="button"
                            onClick={() => applyFilters()}
                            className="flex-1 bg-[#2167B2] hover:bg-[#1a5390] text-white rounded-xl py-2 px-3 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-xs cursor-pointer"
                        >
                            <Filter size={14} />
                            <span>تطبيق</span>
                        </button>
                        <button
                            type="button"
                            onClick={resetFilters}
                            className="px-3 py-2 bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#344054] rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1"
                            title="إعادة ضبط"
                        >
                            <RotateCcw size={14} />
                        </button>
                    </div>
                </div>
            </div>

            {/* Actions Bar */}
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

            {/* Table Container */}
            <div className="bg-white border border-[#D5DEE8] rounded-2xl shadow-sm overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-right border-collapse text-xs">
                        <thead>
                            <tr className="bg-inv-table-header-dark text-white font-bold sticky top-0 z-10 select-none">
                                {columnVisibility.index && <th className="py-2.5 px-3 w-10 text-center border-l border-white/20">#</th>}
                                {columnVisibility.warehouse && <th className="py-2.5 px-3 border-l border-white/20">المستودع</th>}
                                {columnVisibility.barcode && <th className="py-2.5 px-3 border-l border-white/20">الباركود</th>}
                                {columnVisibility.sku && <th className="py-2.5 px-3 border-l border-white/20">رمز الصنف (SKU)</th>}
                                {columnVisibility.item_no && <th className="py-2.5 px-3 border-l border-white/20">رقم الصنف</th>}
                                {columnVisibility.supplier_code && <th className="py-2.5 px-3 border-l border-white/20">كود المورد</th>}
                                {columnVisibility.product_name && <th className="py-2.5 px-3 min-w-[150px] border-l border-white/20">اسم المنتج</th>}
                                {columnVisibility.category && <th className="py-2.5 px-3 border-l border-white/20">التصنيف</th>}
                                {columnVisibility.current_stock && <th className="py-2.5 px-3 text-center border-l border-white/20">الرصيد المتاح</th>}
                                {columnVisibility.sold_qty && <th className="py-2.5 px-3 text-center border-l border-white/20">المباع</th>}
                                {columnVisibility.transferred_qty && <th className="py-2.5 px-3 text-center border-l border-white/20">المحوّل</th>}
                                {columnVisibility.adjusted_qty && <th className="py-2.5 px-3 text-center border-l border-white/20">المعدّل</th>}
                                {columnVisibility.unit_sale_price && <th className="py-2.5 px-3 text-left border-l border-white/20">سعر البيع</th>}
                                {columnVisibility.total_sale && <th className="py-2.5 px-3 text-left border-l border-white/20">إجمالي البيع</th>}
                                {columnVisibility.actions && <th className="py-2.5 px-3 text-center w-28">سجل المخزون</th>}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#D5DEE8] text-[#172033] font-semibold">
                            {balances.data?.length === 0 ? (
                                <tr>
                                    <td colSpan="13" className="text-center p-12 text-[#475467] font-medium text-sm">
                                        لا توجد أرصدة مخزنية تطابق الفلاتر المحددة.
                                    </td>
                                </tr>
                            ) : (
                                balances.data?.map((b, idx) => (
                                    <tr key={b.id || idx} className="even:bg-[#F7F9FC] hover:bg-[#EAF2FB] transition">
                                        {columnVisibility.index && (
                                            <td className="py-2.5 px-3 text-center text-[#475467] font-mono tabular-nums">
                                                {(balances.from || 1) + idx}
                                            </td>
                                        )}

                                        {columnVisibility.warehouse && (
                                            <td className="py-2.5 px-3 font-bold text-[#172033]">
                                                {b.warehouse?.name || '—'}
                                            </td>
                                        )}

                                        {columnVisibility.barcode && (
                                            <td className="py-2.5 px-3 font-mono text-[11px] text-[#475467]">
                                                {b.barcode || b.product?.barcode || '—'}
                                            </td>
                                        )}

                                        {columnVisibility.sku && (
                                            <td className="py-2.5 px-3 font-mono text-[11px] text-[#2167B2]">
                                                {b.product?.sku || '—'}
                                            </td>
                                        )}

                                        {columnVisibility.item_no && (
                                            <td className="py-2.5 px-3 font-mono text-[11px] text-[#475467]">
                                                {b.product?.item_no || '—'}
                                            </td>
                                        )}

                                        {columnVisibility.supplier_code && (
                                            <td className="py-2.5 px-3 font-mono text-[11px] text-[#475467]">
                                                {b.product?.supplier_product_code || '—'}
                                            </td>
                                        )}

                                        {columnVisibility.product_name && (
                                            <td className="py-2.5 px-3 font-bold text-[#172033]">
                                                {b.product?.name}
                                                {b.variation && (
                                                    <span className="text-[11px] text-[#475467] block font-normal">({b.variation.name})</span>
                                                )}
                                            </td>
                                        )}

                                        {columnVisibility.category && (
                                            <td className="py-2.5 px-3 text-[#475467]">
                                                {b.product?.category?.name || '—'}
                                            </td>
                                        )}

                                        {columnVisibility.current_stock && (
                                            <td className="py-2.5 px-3 font-mono font-black text-center tabular-nums bg-blue-50/20 text-[#2167B2]">
                                                {Number(b.current_stock || 0).toLocaleString()}
                                            </td>
                                        )}

                                        {columnVisibility.sold_qty && (
                                            <td className="py-2.5 px-3 text-center font-mono text-slate-700">
                                                {Number(b.sold_quantity || 0).toLocaleString()}
                                            </td>
                                        )}

                                        {columnVisibility.transferred_qty && (
                                            <td className="py-2.5 px-3 text-center font-mono text-slate-700">
                                                {Number(b.transferred_quantity || 0).toLocaleString()}
                                            </td>
                                        )}

                                        {columnVisibility.adjusted_qty && (
                                            <td className="py-2.5 px-3 text-center font-mono text-slate-700">
                                                {Number(b.adjusted_quantity || 0).toLocaleString()}
                                            </td>
                                        )}

                                        {columnVisibility.unit_sale_price && (
                                            <td className="py-2.5 px-3 font-mono font-semibold text-left tabular-nums text-[#344054]">
                                                {Number(b.unit_sale_price || 0).toFixed(2)} SAR
                                            </td>
                                        )}

                                        {columnVisibility.total_sale && (
                                            <td className="py-2.5 px-3 font-mono font-extrabold text-left tabular-nums text-purple-700 bg-purple-50/20">
                                                {Number(b.total_sale || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} SAR
                                            </td>
                                        )}

                                        {columnVisibility.actions && (
                                            <td className="py-2.5 px-3 text-center">
                                                <Link
                                                    href={`/inventory/reports/product-ledger/${b.product_id}`}
                                                    className="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold bg-[#F8FAFC] border border-[#D5DEE8] rounded-lg text-[#2167B2] hover:bg-[#2167B2] hover:text-white transition shadow-2xs"
                                                >
                                                    <FileText size={12} />
                                                    <span>سجل المخزون</span>
                                                </Link>
                                            </td>
                                        )}
                                    </tr>
                                ))
                            )}
                        </tbody>

                        {/* Footer Totals */}
                        {balances.data?.length > 0 && (
                            <tfoot>
                                <tr className="bg-[#E5ECF4] border-t-2 border-[#D5DEE8] text-xs font-bold text-[#172033]">
                                    <td colSpan={6} className="py-3 px-4 text-right">المجموع العام للجرد:</td>
                                    <td className="py-3 px-3 font-mono font-black text-center tabular-nums text-[#2167B2] bg-blue-100/50">
                                        {Number(summary.total_quantity || 0).toLocaleString()}
                                    </td>
                                    <td colSpan={3} className="text-center text-[#475467]">—</td>
                                    <td className="py-3 px-3 text-left">—</td>
                                    <td className="py-3 px-3 font-mono font-extrabold text-left tabular-nums text-purple-800 bg-purple-100/50">
                                        {Number(summary.total_sale || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} SAR
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        )}
                    </table>
                </div>

                {/* Pagination */}
                {balances.links && balances.links.length > 3 && (
                    <div className="p-3.5 border-t border-[#D5DEE8] bg-slate-50/80 flex items-center justify-between gap-2 flex-wrap text-xs">
                        <span className="text-[#475467] font-medium font-mono tabular-nums">
                            عرض {balances.from || 0} إلى {balances.to || 0} من أصل {balances.total || 0} صنف
                        </span>
                        <div className="flex items-center gap-1">
                            {balances.links.map((link, key) => (
                                <Link
                                    key={key}
                                    href={link.url || '#'}
                                    preserveScroll
                                    className={`px-3 py-1.5 rounded-lg text-xs font-bold transition ${
                                        link.active
                                            ? 'bg-[#2167B2] text-white'
                                            : link.url
                                            ? 'bg-white border border-[#D5DEE8] text-[#344054] hover:bg-[#EAF2FB]'
                                            : 'bg-[#F1F5F9] text-[#94A3B8] border border-[#E2E8F0] cursor-not-allowed'
                                    }`}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
