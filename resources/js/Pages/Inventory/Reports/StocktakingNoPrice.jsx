import React, { useState, useMemo } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import {
    ClipboardList,
    Printer,
    Filter,
    Search,
    RotateCcw,
    Barcode,
    Warehouse as WarehouseIcon,
    FileSpreadsheet
} from 'lucide-react';
import DataTableToolbar from '@/Components/DataTableToolbar';

export default function StocktakingNoPrice({ balances, filters, warehouses, categories }) {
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
        unit: true,
        tracking_type: true,
        current_stock: true,
        sold_qty: false,
        transferred_qty: false,
        adjusted_qty: false,
        actual_count: true,
        difference: true,
        signature: true,
        actions: false,
    });

    const columns = useMemo(() => [
        { key: 'index', label: '#', visible: columnVisibility.index, accessor: (_, idx) => idx + 1 },
        { key: 'warehouse', label: 'المستودع', visible: columnVisibility.warehouse, accessor: (b) => b.warehouse?.name || '—' },
        { key: 'barcode', label: 'الباركود', visible: columnVisibility.barcode, accessor: (b) => b.barcode || '—' },
        { key: 'sku', label: 'رمز الصنف (SKU)', visible: columnVisibility.sku, accessor: (b) => b.product?.sku || '—' },
        { key: 'item_no', label: 'رقم الصنف', visible: columnVisibility.item_no, accessor: (b) => b.product?.item_no || '—' },
        { key: 'supplier_code', label: 'كود المورد', visible: columnVisibility.supplier_code, accessor: (b) => b.product?.supplier_product_code || '—' },
        { key: 'product_name', label: 'اسم المنتج / المتغير', visible: columnVisibility.product_name, accessor: (b) => b.product?.name || '—' },
        { key: 'category', label: 'التصنيف', visible: columnVisibility.category, accessor: (b) => b.product?.category?.name || '—' },
        { key: 'unit', label: 'الوحدة', visible: columnVisibility.unit, accessor: (b) => b.product?.unit?.name || 'قطعة' },
        { key: 'tracking_type', label: 'نوع التتبع', visible: columnVisibility.tracking_type, accessor: (b) => b.product?.tracking_type === 'serial' ? 'سيريال' : 'كمية' },
        { key: 'current_stock', label: 'الرصيد الدفتري', visible: columnVisibility.current_stock, accessor: (b) => b.current_stock },
        { key: 'sold_qty', label: 'مجموع المباع', visible: columnVisibility.sold_qty, accessor: (b) => b.sold_quantity ?? 0 },
        { key: 'transferred_qty', label: 'مجموع المحوّل', visible: columnVisibility.transferred_qty, accessor: (b) => b.transferred_quantity ?? 0 },
        { key: 'adjusted_qty', label: 'مجموع المعدّل', visible: columnVisibility.adjusted_qty, accessor: (b) => b.adjusted_quantity ?? 0 },
        { key: 'actual_count', label: 'العدد الفعلي المجرود', visible: columnVisibility.actual_count, accessor: () => '' },
        { key: 'difference', label: 'الفرق (+/-)', visible: columnVisibility.difference, accessor: () => '' },
        { key: 'signature', label: 'توقيع الجارد / ملاحظات', visible: columnVisibility.signature, accessor: () => '' },
        { key: 'actions', label: 'سجل المخزون', visible: columnVisibility.actions, accessor: () => '' },
    ], [columnVisibility]);

    const handleToggleColumn = (key) => {
        setColumnVisibility((prev) => ({ ...prev, [key]: !prev[key] }));
    };

    const applyFilters = (customPerPage = perPage) => {
        router.get('/inventory/reports/stocktaking-no-price', {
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
        router.get('/inventory/reports/stocktaking-no-price');
    };

    const handlePrint = () => {
        window.print();
    };

    return (
        <AppLayout title="استمارة الجرد الميداني (بدون أسعار)">
            <Head title="استمارة الجرد الميداني بدون أسعار" />

            {/* Header & Sub-Navigation Tabs */}
            <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6 print:hidden">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-[#475467] mb-1">
                        <Link href="/inventory" className="hover:text-[#2167B2] transition">المخازن</Link>
                        <span>/</span>
                        <span className="text-[#172033] font-bold">تقارير الجرد</span>
                    </div>
                    <h2 className="text-xl font-extrabold text-[#172033] flex items-center gap-2.5">
                        <div className="w-9 h-9 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-700">
                            <ClipboardList size={20} />
                        </div>
                        <span>استمارة الجرد الميداني الفعلي (بدون أسعار)</span>
                    </h2>
                    <p className="text-xs text-[#475467] mt-1">
                        كشف لحصر وحساب الكميات المادية الملموسة بدون إظهار أي مبالغ أو تقييمات مالية، مخصص للجان الجرد الميداني.
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onClick={handlePrint}
                        className="flex items-center gap-2 px-3.5 py-2 bg-[#FFFFFF] hover:bg-[#F1F5F9] text-[#172033] rounded-xl text-xs font-bold border border-[#D5DEE8] shadow-xs transition"
                    >
                        <Printer size={15} className="text-[#2167B2]" />
                        <span>طباعة الاستمارة للجان الجرد</span>
                    </button>

                    {/* Sub Navigation Tabs */}
                    <div className="flex flex-wrap items-center gap-1.5 bg-[#FFFFFF] border border-[#D5DEE8] p-1.5 rounded-xl shadow-xs text-xs">
                        <Link
                            href="/inventory/reports/stocktaking-cost"
                            className="px-3 py-1.5 rounded-lg font-medium text-[#475467] hover:text-[#172033] hover:bg-[#F1F5F9] transition"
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
                            href="/inventory/reports/stocktaking-no-price"
                            className="px-3 py-1.5 rounded-lg font-bold bg-amber-600 text-white shadow-xs"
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
            </div>

            {/* Filter Panel */}
            <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl p-4 mb-6 shadow-xs print:hidden">
                <div className="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                    <div>
                        <label className="block text-xs font-bold text-[#172033] mb-1">المستودع / المخزن</label>
                        <select
                            value={warehouseId}
                            onChange={(e) => setWarehouseId(e.target.value)}
                            className="w-full bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg px-3 py-2 text-[#172033] text-sm focus:border-amber-600 focus:ring-1 focus:ring-amber-600 focus:outline-none"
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
                            className="w-full bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg px-3 py-2 text-[#172033] text-sm focus:border-amber-600 focus:ring-1 focus:ring-amber-600 focus:outline-none"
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
                                className="w-full bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg pl-3 pr-9 py-2 text-[#172033] text-sm focus:border-amber-600 focus:ring-1 focus:ring-amber-600 focus:outline-none"
                            />
                            <Search className="absolute right-3 top-2.5 text-[#64748B]" size={16} />
                        </div>
                    </div>

                    <div className="flex items-end gap-2">
                        <button
                            type="button"
                            onClick={() => applyFilters()}
                            className="flex-1 flex items-center justify-center gap-1.5 px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-sm font-bold transition shadow-xs"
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
            <div className="print:hidden">
                <DataTableToolbar
                    data={balances.data || []}
                    columns={columns}
                    fileName="stocktaking_physical_count_sheet"
                    perPage={perPage}
                    onPerPageChange={handlePerPageChange}
                    onToggleColumn={handleToggleColumn}
                    totalCount={balances.total}
                />
            </div>

            {/* Printable Count Sheet Table */}
            <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl overflow-hidden shadow-xs print:border-none print:shadow-none">
                <div className="hidden print:block p-4 text-center border-b border-gray-300">
                    <h1 className="text-xl font-black text-gray-900">كشف استمارة الجرد الميداني الفعلي للمخزون</h1>
                    <p className="text-xs text-gray-600 mt-1">
                        تاريخ الطباعة: {new Date().toLocaleDateString('ar-SA')} | عدد الأصناف بالكشف: {balances.total}
                    </p>
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full text-right text-xs whitespace-nowrap border-collapse">
                        <thead className="bg-inv-table-header-dark text-white font-bold sticky top-0 select-none print:bg-gray-100 print:text-black">
                            <tr>
                                {columnVisibility.index && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8] w-12 text-center">#</th>}
                                {columnVisibility.warehouse && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8]">المستودع</th>}
                                {columnVisibility.barcode && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8]">الباركود</th>}
                                {columnVisibility.sku && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8]">رمز الصنف (SKU)</th>}
                                {columnVisibility.item_no && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8]">رقم الصنف</th>}
                                {columnVisibility.supplier_code && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8]">كود المورد</th>}
                                {columnVisibility.product_name && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8]">اسم المنتج / المتغير</th>}
                                {columnVisibility.category && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8]">التصنيف</th>}
                                {columnVisibility.unit && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8]">الوحدة</th>}
                                {columnVisibility.tracking_type && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8]">نوع التتبع</th>}
                                {columnVisibility.current_stock && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8] text-center font-bold">الرصيد الدفتري</th>}
                                {columnVisibility.sold_qty && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8] text-center">مجموع المباع</th>}
                                {columnVisibility.transferred_qty && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8] text-center">مجموع المحوّل</th>}
                                {columnVisibility.adjusted_qty && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8] text-center">مجموع المعدّل</th>}
                                {columnVisibility.actual_count && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8] text-center w-32 print:w-28 font-bold">العدد الفعلي المجرود</th>}
                                {columnVisibility.difference && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8] text-center w-28 print:w-24 font-bold">الفرق (+/-)</th>}
                                {columnVisibility.signature && <th className="py-2.5 px-3 border-l border-white/20 print:p-2 border-b print:border print:border-[#D5DEE8] w-44 print:w-36 font-bold">توقيع الجارد / ملاحظات</th>}
                                {columnVisibility.actions && <th className="py-2.5 px-3 text-center w-28 print:hidden">سجل المخزون</th>}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#D5DEE8] text-[#172033] print:divide-gray-300">
                            {balances.data?.length === 0 ? (
                                <tr>
                                    <td colSpan={10} className="text-center p-8 text-[#64748B]">
                                        لا توجد بيانات مطابقة للفلاتر المحددة.
                                    </td>
                                </tr>
                            ) : (
                                balances.data?.map((b, idx) => (
                                    <tr
                                        key={b.id}
                                        className={idx % 2 === 0 ? 'bg-[#FFFFFF] hover:bg-[#EAF2FB] transition print:hover:bg-transparent' : 'bg-[#F7F9FC] hover:bg-[#EAF2FB] transition print:hover:bg-transparent'}
                                    >
                                        {columnVisibility.index && (
                                            <td className="p-3 print:p-2 text-center text-[#64748B] print:text-black font-mono tabular-nums text-xs print:border border-[#D5DEE8]">
                                                {balances.from + idx}
                                            </td>
                                        )}
                                        {columnVisibility.warehouse && (
                                            <td className="p-3 print:p-2 font-medium text-[#172033] print:text-black print:border border-[#D5DEE8]">
                                                {b.warehouse?.name}
                                            </td>
                                        )}
                                        {columnVisibility.barcode && (
                                            <td className="p-3 print:p-2 font-mono tabular-nums text-xs text-[#475467] print:text-black print:border border-[#D5DEE8]">
                                                {b.barcode || '—'}
                                            </td>
                                        )}
                                        {columnVisibility.sku && (
                                            <td className="p-3 print:p-2 font-mono tabular-nums text-xs font-semibold text-[#2167B2] print:text-black print:border border-[#D5DEE8]">
                                                {b.product?.sku}
                                            </td>
                                        )}
                                        {columnVisibility.item_no && (
                                            <td className="p-3 print:p-2 font-mono tabular-nums text-xs text-[#475467] print:text-black print:border border-[#D5DEE8]">
                                                {b.product?.item_no || '—'}
                                            </td>
                                        )}
                                        {columnVisibility.supplier_code && (
                                            <td className="p-3 print:p-2 font-mono tabular-nums text-xs text-[#475467] print:text-black print:border border-[#D5DEE8]">
                                                {b.product?.supplier_product_code || '—'}
                                            </td>
                                        )}
                                        {columnVisibility.product_name && (
                                            <td className="p-3 print:p-2 font-bold text-[#172033] print:text-black print:border border-[#D5DEE8]">
                                                <span>{b.product?.name}</span>
                                                {b.variation && (
                                                    <span className="text-xs text-[#2167B2] print:text-gray-700 block font-normal">({b.variation.name})</span>
                                                )}
                                            </td>
                                        )}
                                        {columnVisibility.category && (
                                            <td className="p-3 print:p-2 text-xs text-[#475467] print:text-black print:border border-[#D5DEE8]">
                                                {b.product?.category?.name || '—'}
                                            </td>
                                        )}
                                        {columnVisibility.unit && (
                                            <td className="p-3 print:p-2 text-xs text-[#475467] print:text-black print:border border-[#D5DEE8]">
                                                {b.product?.unit?.name || 'قطعة'}
                                            </td>
                                        )}
                                        {columnVisibility.tracking_type && (
                                            <td className="p-3 print:p-2 print:border border-[#D5DEE8]">
                                                {b.product?.tracking_type === 'serial' ? (
                                                    <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200 print:border-none print:text-black">
                                                        <Barcode size={12} className="print:hidden" />
                                                        سيريال
                                                    </span>
                                                ) : (
                                                    <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-[#F1F5F9] text-[#475467] border border-[#D5DEE8] print:border-none print:text-black">
                                                        كمية
                                                    </span>
                                                )}
                                            </td>
                                        )}
                                        {columnVisibility.current_stock && (
                                            <td className="p-3 print:p-2 font-mono tabular-nums font-bold text-center text-[#172033] print:text-black print:border border-[#D5DEE8]">
                                                {b.current_stock}
                                            </td>
                                        )}
                                        {columnVisibility.sold_qty && (
                                            <td className="p-3 print:p-2 font-mono tabular-nums text-center text-[#475467] print:text-black print:border border-[#D5DEE8]">
                                                {b.sold_quantity ?? 0}
                                            </td>
                                        )}
                                        {columnVisibility.transferred_qty && (
                                            <td className="p-3 print:p-2 font-mono tabular-nums text-center text-[#475467] print:text-black print:border border-[#D5DEE8]">
                                                {b.transferred_quantity ?? 0}
                                            </td>
                                        )}
                                        {columnVisibility.adjusted_qty && (
                                            <td className="p-3 print:p-2 font-mono tabular-nums text-center text-[#475467] print:text-black print:border border-[#D5DEE8]">
                                                {b.adjusted_quantity ?? 0}
                                            </td>
                                        )}
                                        {columnVisibility.actual_count && (
                                            <td className="p-3 print:p-2 text-center bg-[#F8FAFC] print:bg-transparent print:border border-[#D5DEE8]">
                                                <div className="h-6 border border-dashed border-[#D5DEE8] rounded bg-white"></div>
                                            </td>
                                        )}
                                        {columnVisibility.difference && (
                                            <td className="p-3 print:p-2 text-center bg-[#F8FAFC] print:bg-transparent print:border border-[#D5DEE8]">
                                                <div className="h-6 border border-dashed border-[#D5DEE8] rounded bg-white"></div>
                                            </td>
                                        )}
                                        {columnVisibility.signature && (
                                            <td className="p-3 print:p-2 text-xs text-[#64748B] print:border border-[#D5DEE8]">
                                                <div className="h-6 border-b border-dashed border-[#D5DEE8]"></div>
                                            </td>
                                        )}
                                        {columnVisibility.actions && (
                                            <td className="p-3 text-center print:hidden">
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
                    </table>
                </div>

                {/* Pagination */}
                {balances.links && balances.links.length > 3 && (
                    <div className="p-4 border-t border-[#D5DEE8] flex justify-center gap-1 bg-[#FFFFFF] print:hidden">
                        {balances.links.map((link, key) => (
                            <Link
                                key={key}
                                href={link.url || '#'}
                                dangerouslySetInnerHTML={{ __html: link.label }}
                                className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition ${
                                    link.active
                                        ? 'bg-amber-600 text-white'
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
