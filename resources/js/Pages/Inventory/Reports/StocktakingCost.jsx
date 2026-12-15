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
    TrendingUp
} from 'lucide-react';
import DataTableToolbar from '@/Components/DataTableToolbar';

export default function StocktakingCost({ balances, filters, warehouses, categories, summary }) {
    const [warehouseId, setWarehouseId] = useState(filters?.warehouse_id || '');
    const [categoryId, setCategoryId] = useState(filters?.category_id || '');
    const [search, setSearch] = useState(filters?.search || '');
    const [perPage, setPerPage] = useState(Number(filters?.per_page || 25));

    // Column visibility state
    const [columnVisibility, setColumnVisibility] = useState({
        index: true,
        warehouse: true,
        barcode: false,
        sku: true,
        item_no: false,
        supplier_code: false,
        product_name: true,
        category: true,
        tracking_type: true,
        current_stock: true,
        sold_qty: false,
        transferred_qty: false,
        adjusted_qty: false,
        unit_cost: true,
        total_cost: true,
        unit_sale_price: true,
        total_sale: true,
        actions: true,
    });

    const columns = useMemo(() => [
        { key: 'index', label: '#', visible: columnVisibility.index, accessor: (_, idx) => idx + 1 },
        { key: 'warehouse', label: 'المخزن', visible: columnVisibility.warehouse, accessor: (b) => b.warehouse?.name || '—' },
        { key: 'barcode', label: 'الباركود', visible: columnVisibility.barcode, accessor: (b) => b.barcode || '—' },
        { key: 'sku', label: 'رمز الصنف (SKU)', visible: columnVisibility.sku, accessor: (b) => b.product?.sku || '—' },
        { key: 'item_no', label: 'رقم الصنف', visible: columnVisibility.item_no, accessor: (b) => b.product?.item_no || '—' },
        { key: 'supplier_code', label: 'كود المورد', visible: columnVisibility.supplier_code, accessor: (b) => b.product?.supplier_product_code || '—' },
        { key: 'product_name', label: 'اسم المنتج', visible: columnVisibility.product_name, accessor: (b) => b.product?.name || '—' },
        { key: 'category', label: 'التصنيف', visible: columnVisibility.category, accessor: (b) => b.product?.category?.name || '—' },
        { key: 'tracking_type', label: 'نوع التتبع', visible: columnVisibility.tracking_type, accessor: (b) => b.product?.tracking_type === 'serial' ? 'سيريال' : 'كمية' },
        { key: 'current_stock', label: 'الرصيد المتاح', visible: columnVisibility.current_stock, accessor: (b) => b.current_stock },
        { key: 'sold_qty', label: 'مجموع المباع', visible: columnVisibility.sold_qty, accessor: (b) => b.sold_quantity ?? 0 },
        { key: 'transferred_qty', label: 'مجموع المحوّل', visible: columnVisibility.transferred_qty, accessor: (b) => b.transferred_quantity ?? 0 },
        { key: 'adjusted_qty', label: 'مجموع المعدّل', visible: columnVisibility.adjusted_qty, accessor: (b) => b.adjusted_quantity ?? 0 },
        { key: 'unit_cost', label: 'متوسط التكلفة', visible: columnVisibility.unit_cost, accessor: (b) => `${Number(b.unit_cost || 0).toFixed(2)} SAR` },
        { key: 'total_cost', label: 'إجمالي تقييم التكلفة', visible: columnVisibility.total_cost, accessor: (b) => `${Number(b.total_cost || 0).toFixed(2)} SAR` },
        { key: 'unit_sale_price', label: 'سعر البيع للوحدة', visible: columnVisibility.unit_sale_price, accessor: (b) => `${Number(b.unit_sale_price || 0).toFixed(2)} SAR` },
        { key: 'total_sale', label: 'إجمالي القيمة البيعية', visible: columnVisibility.total_sale, accessor: (b) => `${Number(b.total_sale || 0).toFixed(2)} SAR` },
        { key: 'actions', label: 'سجل المخزون', visible: columnVisibility.actions, accessor: () => '' },
    ], [columnVisibility]);

    const handleToggleColumn = (key) => {
        setColumnVisibility((prev) => ({ ...prev, [key]: !prev[key] }));
    };

    const applyFilters = (customPerPage = perPage) => {
        router.get('/inventory/reports/stocktaking-cost', {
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
        router.get('/inventory/reports/stocktaking-cost');
    };

    return (
        <AppLayout title="تقرير الجرد بسعر التكلفة">
            <Head title="تقرير الجرد بسعر التكلفة" />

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
                        <span>تقرير الجرد بسعر التكلفة (Stocktaking at Cost Price)</span>
                    </h2>
                    <p className="text-xs text-[#475467] mt-1">
                        تقييم بضاعة آخر المدة بالاعتماد على متوسط التكلفة المرجح (ADR-25) لحساب قيمة المخزون الدفتري بدقة.
                    </p>
                </div>

                {/* Sub Navigation Tabs */}
                <div className="flex flex-wrap items-center gap-1.5 bg-[#FFFFFF] border border-[#D5DEE8] p-1.5 rounded-xl shadow-xs text-xs">
                    <Link
                        href="/inventory/reports/stocktaking-cost"
                        className="px-3 py-1.5 rounded-lg font-bold bg-[#2167B2] text-white shadow-xs"
                    >
                        الجرد بالتكلفة
                    </Link>
                    <Link
                        href="/inventory/reports/stocktaking-sale"
                        className="px-3 py-1.5 rounded-lg font-medium text-[#475467] hover:text-[#172033] hover:bg-[#F1F5F9] transition"
                    >
                        الجرد بسعر البيع
                    </Link>
                    <Link
                        href="/inventory/reports/stocktaking-serials"
                        className="px-3 py-1.5 rounded-lg font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition"
                    >
                        جرد الأجهزة بالسيريال / تصدير Excel
                    </Link>
                    <Link
                        href="/inventory/reports/stocktaking-no-price"
                        className="px-3 py-1.5 rounded-lg font-medium text-[#475467] hover:text-[#172033] hover:bg-[#F1F5F9] transition"
                    >
                        استمارة الجرد الميداني
                    </Link>
                    <Link
                        href="/inventory/reports/summary"
                        className="px-3 py-1.5 rounded-lg font-medium text-[#475467] hover:text-[#172033] hover:bg-[#F1F5F9] transition"
                    >
                        ملخص الأرصدة
                    </Link>
                </div>
            </div>

            {/* Metric / Summary Cards */}
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl p-4 flex items-center gap-3.5 shadow-xs">
                    <div className="w-11 h-11 rounded-lg bg-blue-50 border border-blue-200 flex items-center justify-center text-[#2167B2]">
                        <Package size={22} />
                    </div>
                    <div>
                        <span className="text-xs font-semibold text-[#475467] block">إجمالي الكميات (الصفحة)</span>
                        <span className="text-xl font-bold text-[#172033] font-mono tabular-nums">
                            {Number(summary?.total_quantity || 0).toLocaleString('en-US')}
                        </span>
                    </div>
                </div>

                <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl p-4 flex items-center gap-3.5 shadow-xs">
                    <div className="w-11 h-11 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700">
                        <TrendingUp size={22} />
                    </div>
                    <div>
                        <span className="text-xs font-semibold text-[#475467] block">إجمالي تقييم التكلفة (الصفحة)</span>
                        <div className="flex items-center gap-1 font-mono tabular-nums text-emerald-700 font-extrabold text-xl">
                            <span>{Number(summary?.total_cost || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })}</span>
                            <span className="text-xs font-semibold text-[#475467] font-sans">SAR</span>
                        </div>
                    </div>
                </div>

                <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl p-4 flex items-center gap-3.5 shadow-xs">
                    <div className="w-11 h-11 rounded-lg bg-purple-50 border border-purple-200 flex items-center justify-center text-purple-700">
                        <DollarSign size={22} />
                    </div>
                    <div>
                        <span className="text-xs font-semibold text-[#475467] block">إجمالي القيمة البيعية المقابلة</span>
                        <div className="flex items-center gap-1 font-mono tabular-nums text-purple-700 font-extrabold text-xl">
                            <span>{Number(summary?.total_sale || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })}</span>
                            <span className="text-xs font-semibold text-[#475467] font-sans">SAR</span>
                        </div>
                    </div>
                </div>
            </div>

            {/* Filter Panel */}
            <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl p-4 mb-6 shadow-xs">
                <div className="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                    <div>
                        <label className="block text-xs font-bold text-[#172033] mb-1">المستودع / المخزن</label>
                        <select
                            value={warehouseId}
                            onChange={(e) => setWarehouseId(e.target.value)}
                            className="w-full bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg px-3 py-2 text-[#172033] text-sm focus:border-[#2167B2] focus:ring-1 focus:ring-[#2167B2] focus:outline-none"
                        >
                            <option value="">جميع المخازن المصرح بها</option>
                            {warehouses?.map((w) => (
                                <option key={w.id} value={w.id}>{w.name}</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-[#172033] mb-1">تصنيف المنتجات</label>
                        <select
                            value={categoryId}
                            onChange={(e) => setCategoryId(e.target.value)}
                            className="w-full bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg px-3 py-2 text-[#172033] text-sm focus:border-[#2167B2] focus:ring-1 focus:ring-[#2167B2] focus:outline-none"
                        >
                            <option value="">جميع التصنيفات</option>
                            {categories?.map((c) => (
                                <option key={c.id} value={c.id}>{c.name}</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-[#172033] mb-1">بحث بالاسم أو الباركود أو SKU</label>
                        <div className="relative">
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                                placeholder="اكتب واضغط Enter..."
                                className="w-full bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg pl-3 pr-9 py-2 text-[#172033] text-sm focus:border-[#2167B2] focus:ring-1 focus:ring-[#2167B2] focus:outline-none"
                            />
                            <Search className="absolute right-3 top-2.5 text-[#64748B]" size={16} />
                        </div>
                    </div>

                    <div className="flex items-end gap-2">
                        <button
                            type="button"
                            onClick={() => applyFilters()}
                            className="flex-1 flex items-center justify-center gap-1.5 px-4 py-2 bg-[#2167B2] hover:bg-[#1A5290] text-white rounded-lg text-sm font-bold transition shadow-xs"
                        >
                            <Filter size={15} />
                            <span>تصفية</span>
                        </button>
                        <button
                            type="button"
                            onClick={resetFilters}
                            className="p-2 bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#475467] rounded-lg transition border border-[#D5DEE8]"
                            title="إعادة ضبط الفلاتر"
                        >
                            <RotateCcw size={16} />
                        </button>
                    </div>
                </div>
            </div>

            {/* Standard Data Table Toolbar */}
            <DataTableToolbar
                data={balances.data || []}
                columns={columns}
                fileName="stocktaking_cost_report"
                perPage={perPage}
                onPerPageChange={handlePerPageChange}
                onToggleColumn={handleToggleColumn}
                totalCount={balances.total}
            />

            {/* Data Table */}
            <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl overflow-hidden shadow-xs">
                <div className="overflow-x-auto">
                    <table className="w-full text-right text-xs whitespace-nowrap border-collapse">
                        <thead className="bg-inv-table-header-dark text-white font-bold sticky top-0 select-none">
                            <tr>
                                {columnVisibility.index && <th className="py-2.5 px-3 w-12 text-center border-l border-white/20">#</th>}
                                {columnVisibility.warehouse && <th className="py-2.5 px-3 border-l border-white/20">المخزن</th>}
                                {columnVisibility.barcode && <th className="py-2.5 px-3 border-l border-white/20">الباركود</th>}
                                {columnVisibility.sku && <th className="py-2.5 px-3 border-l border-white/20">رمز الصنف (SKU)</th>}
                                {columnVisibility.item_no && <th className="py-2.5 px-3 border-l border-white/20">رقم الصنف</th>}
                                {columnVisibility.supplier_code && <th className="py-2.5 px-3 border-l border-white/20">كود المورد</th>}
                                {columnVisibility.product_name && <th className="py-2.5 px-3 border-l border-white/20">اسم المنتج</th>}
                                {columnVisibility.category && <th className="py-2.5 px-3 border-l border-white/20">التصنيف</th>}
                                {columnVisibility.tracking_type && <th className="py-2.5 px-3 text-center border-l border-white/20">نوع التتبع</th>}
                                {columnVisibility.current_stock && <th className="py-2.5 px-3 text-center border-l border-white/20">الرصيد المتاح</th>}
                                {columnVisibility.sold_qty && <th className="py-2.5 px-3 text-center border-l border-white/20">المباع</th>}
                                {columnVisibility.transferred_qty && <th className="py-2.5 px-3 text-center border-l border-white/20">المحوّل</th>}
                                {columnVisibility.adjusted_qty && <th className="py-2.5 px-3 text-center border-l border-white/20">المعدّل</th>}
                                {columnVisibility.unit_cost && <th className="py-2.5 px-3 text-left border-l border-white/20">متوسط التكلفة</th>}
                                {columnVisibility.total_cost && <th className="py-2.5 px-3 text-left border-l border-white/20">إجمالي التكلفة</th>}
                                {columnVisibility.unit_sale_price && <th className="py-2.5 px-3 text-left border-l border-white/20">سعر البيع</th>}
                                {columnVisibility.total_sale && <th className="py-2.5 px-3 text-left border-l border-white/20">إجمالي البيع</th>}
                                {columnVisibility.actions && <th className="py-2.5 px-3 text-center w-28">سجل المخزون</th>}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#D5DEE8] text-[#172033]">
                            {balances.data?.length === 0 ? (
                                <tr>
                                    <td colSpan={11} className="text-center p-8 text-[#64748B]">
                                        لا توجد أرصدة تطابق الفلاتر المحددة.
                                    </td>
                                </tr>
                            ) : (
                                balances.data?.map((b, idx) => (
                                    <tr
                                        key={b.id}
                                        className={idx % 2 === 0 ? 'bg-[#FFFFFF] hover:bg-[#EAF2FB] transition' : 'bg-[#F7F9FC] hover:bg-[#EAF2FB] transition'}
                                    >
                                        {columnVisibility.index && (
                                            <td className="p-3 text-center text-[#64748B] font-mono tabular-nums text-xs">
                                                {balances.from + idx}
                                            </td>
                                        )}
                                        {columnVisibility.warehouse && (
                                            <td className="p-3 font-medium text-[#172033]">
                                                {b.warehouse?.name}
                                            </td>
                                        )}
                                        {columnVisibility.barcode && (
                                            <td className="p-3 font-mono tabular-nums text-xs text-[#475467]">
                                                {b.barcode || '—'}
                                            </td>
                                        )}
                                        {columnVisibility.sku && (
                                            <td className="p-3 font-mono tabular-nums text-xs font-semibold text-[#2167B2]">
                                                {b.product?.sku}
                                            </td>
                                        )}
                                        {columnVisibility.item_no && (
                                            <td className="p-3 font-mono tabular-nums text-xs text-[#475467]">
                                                {b.product?.item_no || '—'}
                                            </td>
                                        )}
                                        {columnVisibility.supplier_code && (
                                            <td className="p-3 font-mono tabular-nums text-xs text-[#475467]">
                                                {b.product?.supplier_product_code || '—'}
                                            </td>
                                        )}
                                        {columnVisibility.product_name && (
                                            <td className="p-3 font-bold text-[#172033]">
                                                <span>{b.product?.name}</span>
                                                {b.variation && (
                                                    <span className="text-xs text-[#2167B2] block font-normal">({b.variation.name})</span>
                                                )}
                                            </td>
                                        )}
                                        {columnVisibility.category && (
                                            <td className="p-3 text-xs text-[#475467]">
                                                {b.product?.category?.name || '—'}
                                            </td>
                                        )}
                                        {columnVisibility.tracking_type && (
                                            <td className="p-3">
                                                {b.product?.tracking_type === 'serial' ? (
                                                    <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                                        <Barcode size={12} />
                                                        سيريال
                                                    </span>
                                                ) : (
                                                    <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-[#F1F5F9] text-[#475467] border border-[#D5DEE8]">
                                                        كمية
                                                    </span>
                                                )}
                                            </td>
                                        )}
                                        {columnVisibility.current_stock && (
                                            <td className="p-3 font-mono tabular-nums font-bold text-center text-[#172033]">
                                                {b.current_stock}
                                            </td>
                                        )}
                                        {columnVisibility.sold_qty && (
                                            <td className="p-3 font-mono tabular-nums text-center text-[#475467]">
                                                {b.sold_quantity ?? 0}
                                            </td>
                                        )}
                                        {columnVisibility.transferred_qty && (
                                            <td className="p-3 font-mono tabular-nums text-center text-[#475467]">
                                                {b.transferred_quantity ?? 0}
                                            </td>
                                        )}
                                        {columnVisibility.adjusted_qty && (
                                            <td className="p-3 font-mono tabular-nums text-center text-[#475467]">
                                                {b.adjusted_quantity ?? 0}
                                            </td>
                                        )}
                                        {columnVisibility.unit_cost && (
                                            <td className="p-3 font-mono tabular-nums text-left text-xs font-medium text-[#475467]">
                                                {Number(b.unit_cost || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} SAR
                                            </td>
                                        )}
                                        {columnVisibility.total_cost && (
                                            <td className="p-3 font-mono tabular-nums font-bold text-left text-emerald-700">
                                                {Number(b.total_cost || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} SAR
                                            </td>
                                        )}
                                        {columnVisibility.unit_sale_price && (
                                            <td className="p-3 font-mono tabular-nums text-left text-xs text-[#475467]">
                                                {Number(b.unit_sale_price || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} SAR
                                            </td>
                                        )}
                                        {columnVisibility.total_sale && (
                                            <td className="p-3 font-mono tabular-nums font-bold text-left text-purple-700">
                                                {Number(b.total_sale || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} SAR
                                            </td>
                                        )}
                                        {columnVisibility.actions && (
                                            <td className="p-3 text-center">
                                                <Link
                                                    href={`/inventory/reports/product-ledger/${b.product_id}?warehouse_id=${b.warehouse_id}`}
                                                    className="inline-flex items-center gap-1 px-2.5 py-1 bg-[#EBF3FE] text-[#2167B2] hover:bg-[#2167B2] hover:text-white rounded text-xs font-bold transition"
                                                >
                                                    سجل المخزون
                                                </Link>
                                            </td>
                                        )}
                                    </tr>
                                ))
                            )}
                        </tbody>
                        {/* Table Footer Totals */}
                        <tfoot className="bg-[#E5ECF4] border-t-2 border-[#D5DEE8] font-bold text-xs text-[#172033]">
                            <tr>
                                <td colSpan={columnVisibility.index && columnVisibility.warehouse && columnVisibility.sku && columnVisibility.product_name && columnVisibility.category && columnVisibility.tracking_type ? 6 : 4} className="p-3 text-left">
                                    الإجمالي (الصفحة الحالية):
                                </td>
                                {columnVisibility.current_stock && (
                                    <td className="p-3 text-center font-mono tabular-nums text-sm">
                                        {Number(summary?.total_quantity || 0).toLocaleString('en-US')}
                                    </td>
                                )}
                                {columnVisibility.unit_cost && <td className="p-3"></td>}
                                {columnVisibility.total_cost && (
                                    <td className="p-3 text-left font-mono tabular-nums text-sm text-emerald-800">
                                        {Number(summary?.total_cost || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} SAR
                                    </td>
                                )}
                                {columnVisibility.unit_sale_price && <td className="p-3"></td>}
                                {columnVisibility.total_sale && (
                                    <td className="p-3 text-left font-mono tabular-nums text-sm text-purple-800">
                                        {Number(summary?.total_sale || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} SAR
                                    </td>
                                )}
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {/* Pagination */}
                {balances.links && balances.links.length > 3 && (
                    <div className="p-4 border-t border-[#D5DEE8] flex justify-center gap-1 bg-[#FFFFFF]">
                        {balances.links.map((link, key) => (
                            <Link
                                key={key}
                                href={link.url || '#'}
                                dangerouslySetInnerHTML={{ __html: link.label }}
                                className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition ${
                                    link.active
                                        ? 'bg-[#2167B2] text-white'
                                        : 'bg-[#F1F5F9] text-[#475467] hover:text-[#172033] hover:bg-[#E2E8F0]'
                                } ${!link.url ? 'opacity-40 cursor-not-allowed' : ''}`}
                            />
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
