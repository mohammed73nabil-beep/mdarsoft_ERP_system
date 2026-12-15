import React, { useMemo, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import Pagination from '@/Components/Sales/Pagination';
import {
    Barcode,
    CheckCircle2,
    FileSpreadsheet,
    FileDown,
    Filter,
    Printer,
    RotateCcw,
    Search,
    Smartphone,
    TrendingUp,
    Wallet,
} from 'lucide-react';

const STATUS_BADGES = {
    in_stock: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    sold: 'bg-blue-50 text-[#1E6CB6] border-blue-200',
    returned: 'bg-amber-50 text-amber-700 border-amber-200',
    damaged: 'bg-rose-50 text-rose-700 border-rose-200',
    transferred: 'bg-indigo-50 text-indigo-700 border-indigo-200',
};

function fmtMoney(val) {
    return Number(val || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

export default function StocktakingSerials({
    serials,
    kpis = {},
    canViewCost = false,
    filters = {},
    branches = [],
    warehouses = [],
    categories = [],
    brands = [],
}) {
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [warehouseId, setWarehouseId] = useState(filters.warehouse_id || '');
    const [categoryId, setCategoryId] = useState(filters.category_id || '');
    const [brandId, setBrandId] = useState(filters.brand_id || '');
    const [status, setStatus] = useState(filters.status ?? 'in_stock');
    const [search, setSearch] = useState(filters.search || '');
    const [perPage, setPerPage] = useState(filters.per_page || 25);

    const filteredWarehouses = useMemo(() => {
        if (!branchId) return warehouses;
        return warehouses.filter((w) => String(w.branch_id) === String(branchId));
    }, [warehouses, branchId]);

    const applyFilters = (overrides = {}) => {
        const params = {
            branch_id: overrides.branch_id !== undefined ? overrides.branch_id : branchId,
            warehouse_id: overrides.warehouse_id !== undefined ? overrides.warehouse_id : warehouseId,
            category_id: overrides.category_id !== undefined ? overrides.category_id : categoryId,
            brand_id: overrides.brand_id !== undefined ? overrides.brand_id : brandId,
            status: overrides.status !== undefined ? overrides.status : status,
            search: overrides.search !== undefined ? overrides.search : search,
            per_page: overrides.per_page !== undefined ? overrides.per_page : perPage,
        };

        Object.keys(params).forEach((k) => {
            if (params[k] === '' || params[k] === null || params[k] === undefined) {
                delete params[k];
            }
        });

        router.get('/inventory/reports/stocktaking-serials', params, {
            preserveState: true,
            replace: true,
        });
    };

    const resetFilters = () => {
        setBranchId('');
        setWarehouseId('');
        setCategoryId('');
        setBrandId('');
        setStatus('in_stock');
        setSearch('');
        setPerPage(25);
        router.get('/inventory/reports/stocktaking-serials', { status: 'in_stock' }, {
            preserveState: true,
            replace: true,
        });
    };

    const buildExportUrl = (format = 'xlsx') => {
        const params = new URLSearchParams();
        if (branchId) params.append('branch_id', branchId);
        if (warehouseId) params.append('warehouse_id', warehouseId);
        if (categoryId) params.append('category_id', categoryId);
        if (brandId) params.append('brand_id', brandId);
        if (status) params.append('status', status);
        if (search) params.append('search', search);
        params.append('format', format);
        return `/inventory/reports/stocktaking-serials/export?${params.toString()}`;
    };

    const rows = serials?.data || [];

    return (
        <AppLayout title="تقرير جرد الأجهزة بالسيريال">
            <Head title="تقرير جرد الأجهزة بالسيريال" />

            <div className="space-y-5">
                {/* Header & Actions */}
                <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4 print:hidden">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/inventory" className="hover:text-[#1E6CB6] transition">المخازن</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">جرد الأجهزة بالسيريال</span>
                        </div>
                        <h1 className="text-xl font-black text-slate-900 flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-[#1E6CB6]">
                                <Smartphone size={20} />
                            </div>
                            <span>جرد الأجهزة بالسيريال (Serialized Stocktaking)</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-1">
                            تقرير تفصيلي لكل جهاز (Serial / IMEI 1 / IMEI 2) مع الأسعار قبل وبعد الضريبة وتصدير Excel متعدد الأوراق.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <a
                            href={buildExportUrl('xlsx')}
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition"
                        >
                            <FileSpreadsheet size={15} />
                            <span>تصدير Excel (.xlsx)</span>
                        </a>
                        <a
                            href={buildExportUrl('csv')}
                            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-bold shadow-2xs transition"
                        >
                            <FileDown size={15} className="text-[#1E6CB6]" />
                            <span>CSV</span>
                        </a>
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#1E6CB6] hover:bg-[#15528A] text-white text-xs font-bold shadow-xs transition cursor-pointer"
                        >
                            <Printer size={15} />
                            <span>طباعة</span>
                        </button>
                    </div>
                </div>

                {/* KPI Summary Cards */}
                <div className={`grid grid-cols-1 sm:grid-cols-2 ${canViewCost ? 'lg:grid-cols-5' : 'lg:grid-cols-3'} gap-3.5`}>
                    <div className="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                        <div className="flex items-center justify-between text-xs font-bold text-slate-500 mb-1.5">
                            <span>إجمالي عدد الأجهزة</span>
                            <Smartphone size={16} className="text-[#1E6CB6]" />
                        </div>
                        <div className="text-2xl font-black text-slate-900 font-mono">
                            {kpis.total_devices ?? 0}
                        </div>
                    </div>

                    {canViewCost && (
                        <>
                            <div className="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                                <div className="flex items-center justify-between text-xs font-bold text-slate-500 mb-1.5">
                                    <span>التكلفة (قبل الضريبة)</span>
                                    <Wallet size={16} className="text-amber-600" />
                                </div>
                                <div className="text-lg font-black text-slate-900 font-mono">
                                    {fmtMoney(kpis.total_cost_pre_tax)} <span className="text-xs font-sans text-slate-500">ر.س</span>
                                </div>
                            </div>

                            <div className="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                                <div className="flex items-center justify-between text-xs font-bold text-slate-500 mb-1.5">
                                    <span>التكلفة (بعد الضريبة)</span>
                                    <Wallet size={16} className="text-amber-700" />
                                </div>
                                <div className="text-lg font-black text-amber-700 font-mono">
                                    {fmtMoney(kpis.total_cost_post_tax)} <span className="text-xs font-sans text-slate-500">ر.س</span>
                                </div>
                            </div>
                        </>
                    )}

                    <div className="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                        <div className="flex items-center justify-between text-xs font-bold text-slate-500 mb-1.5">
                            <span>القيمة البيعية (قبل الضريبة)</span>
                            <TrendingUp size={16} className="text-emerald-600" />
                        </div>
                        <div className="text-lg font-black text-slate-900 font-mono">
                            {fmtMoney(kpis.total_sale_pre_tax)} <span className="text-xs font-sans text-slate-500">ر.س</span>
                        </div>
                    </div>

                    <div className="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                        <div className="flex items-center justify-between text-xs font-bold text-slate-500 mb-1.5">
                            <span>القيمة البيعية (بعد الضريبة)</span>
                            <CheckCircle2 size={16} className="text-emerald-700" />
                        </div>
                        <div className="text-lg font-black text-emerald-700 font-mono">
                            {fmtMoney(kpis.total_sale_post_tax)} <span className="text-xs font-sans text-slate-500">ر.س</span>
                        </div>
                    </div>
                </div>

                {/* Filters Bar */}
                <div className="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs space-y-3 print:hidden">
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                        <div className="lg:col-span-2">
                            <label className="block text-[11px] font-bold text-slate-600 mb-1">بحث سريع (سيريال / IMEI / اسم / SKU / باركود)</label>
                            <div className="relative">
                                <Search size={14} className="absolute right-3 top-2.5 text-slate-400" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                                    placeholder="ابحث..."
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-9 pl-3 py-1.5 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-[11px] font-bold text-slate-600 mb-1">الفرع</label>
                            <select
                                value={branchId}
                                onChange={(e) => {
                                    setBranchId(e.target.value);
                                    setWarehouseId('');
                                    applyFilters({ branch_id: e.target.value, warehouse_id: '' });
                                }}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs font-semibold text-slate-800"
                            >
                                <option value="">كل الفروع</option>
                                {branches.map((b) => (
                                    <option key={b.id} value={b.id}>{b.name}</option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block text-[11px] font-bold text-slate-600 mb-1">المستودع</label>
                            <select
                                value={warehouseId}
                                onChange={(e) => {
                                    setWarehouseId(e.target.value);
                                    applyFilters({ warehouse_id: e.target.value });
                                }}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs font-semibold text-slate-800"
                            >
                                <option value="">كل المستودعات</option>
                                {filteredWarehouses.map((w) => (
                                    <option key={w.id} value={w.id}>{w.name}</option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block text-[11px] font-bold text-slate-600 mb-1">الحالة</label>
                            <select
                                value={status}
                                onChange={(e) => {
                                    setStatus(e.target.value);
                                    applyFilters({ status: e.target.value });
                                }}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs font-semibold text-slate-800"
                            >
                                <option value="in_stock">متاح بالمخزون</option>
                                <option value="all">الكل</option>
                                <option value="sold">مباع</option>
                                <option value="returned">مرتجع</option>
                                <option value="damaged">تالف</option>
                                <option value="transferred">محوّل</option>
                            </select>
                        </div>

                        <div className="flex items-end gap-2">
                            <button
                                type="button"
                                onClick={() => applyFilters()}
                                className="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#1E6CB6] hover:bg-[#15528A] text-white text-xs font-bold cursor-pointer transition"
                            >
                                <Filter size={13} />
                                <span>تطبيق</span>
                            </button>
                            <button
                                type="button"
                                onClick={resetFilters}
                                title="إعادة ضبط"
                                className="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 cursor-pointer transition"
                            >
                                <RotateCcw size={14} />
                            </button>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                        <div>
                            <label className="block text-[11px] font-bold text-slate-600 mb-1">التصنيف</label>
                            <select
                                value={categoryId}
                                onChange={(e) => {
                                    setCategoryId(e.target.value);
                                    applyFilters({ category_id: e.target.value });
                                }}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs font-semibold text-slate-800"
                            >
                                <option value="">كل التصنيفات</option>
                                {categories.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-[11px] font-bold text-slate-600 mb-1">العلامة التجارية</label>
                            <select
                                value={brandId}
                                onChange={(e) => {
                                    setBrandId(e.target.value);
                                    applyFilters({ brand_id: e.target.value });
                                }}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs font-semibold text-slate-800"
                            >
                                <option value="">كل العلامات التجارية</option>
                                {brands.map((b) => (
                                    <option key={b.id} value={b.id}>{b.name}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-[11px] font-bold text-slate-600 mb-1">عدد الصفوف بالصفحة</label>
                            <select
                                value={perPage}
                                onChange={(e) => {
                                    setPerPage(Number(e.target.value));
                                    applyFilters({ per_page: Number(e.target.value) });
                                }}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs font-semibold text-slate-800"
                            >
                                <option value={25}>25</option>
                                <option value={50}>50</option>
                                <option value={100}>100</option>
                            </select>
                        </div>
                    </div>
                </div>

                {/* Data Table */}
                <div className="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-[#10243E] text-white font-bold">
                                <tr>
                                    <th className="px-3 py-3 text-center">#</th>
                                    <th className="px-3 py-3">اسم المنتج</th>
                                    <th className="px-3 py-3">التباين</th>
                                    <th className="px-3 py-3">SKU</th>
                                    <th className="px-3 py-3">الباركود</th>
                                    <th className="px-3 py-3">التصنيف / العلامة</th>
                                    <th className="px-3 py-3">الفرع / المستودع</th>
                                    <th className="px-3 py-3">السيريال</th>
                                    <th className="px-3 py-3">IMEI 1</th>
                                    <th className="px-3 py-3">IMEI 2</th>
                                    <th className="px-3 py-3 text-center">الحالة</th>
                                    <th className="px-3 py-3 text-center">الكمية</th>
                                    {canViewCost && (
                                        <>
                                            <th className="px-3 py-3">التكلفة قبل الضريبة</th>
                                            <th className="px-3 py-3">ضريبة التكلفة</th>
                                            <th className="px-3 py-3">التكلفة بعد الضريبة</th>
                                        </>
                                    )}
                                    <th className="px-3 py-3 text-center">الضريبة %</th>
                                    <th className="px-3 py-3">البيع قبل الضريبة</th>
                                    <th className="px-3 py-3">ضريبة البيع</th>
                                    <th className="px-3 py-3">البيع بعد الضريبة</th>
                                    <th className="px-3 py-3">ملاحظات / التاريخ</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {rows.length === 0 ? (
                                    <tr>
                                        <td colSpan={canViewCost ? 20 : 17} className="px-4 py-12 text-center text-slate-400 font-bold">
                                            لا توجد أجهزة مطابقة للفلاتر المحددة.
                                        </td>
                                    </tr>
                                ) : (
                                    rows.map((row, idx) => (
                                        <tr key={row.id} className="hover:bg-slate-50/70 transition">
                                            <td className="px-3 py-2.5 text-center font-mono text-slate-500">
                                                {((serials?.current_page || 1) - 1) * (serials?.per_page || 25) + idx + 1}
                                            </td>
                                            <td className="px-3 py-2.5 font-bold text-slate-900 whitespace-nowrap">{row.product_name}</td>
                                            <td className="px-3 py-2.5 text-slate-700 whitespace-nowrap">{row.variation}</td>
                                            <td className="px-3 py-2.5 font-mono text-slate-600">{row.sku || '—'}</td>
                                            <td className="px-3 py-2.5 font-mono text-slate-600">{row.barcode || '—'}</td>
                                            <td className="px-3 py-2.5 text-slate-600 whitespace-nowrap">
                                                <div>{row.category}</div>
                                                <div className="text-[10px] text-slate-400">{row.brand}</div>
                                            </td>
                                            <td className="px-3 py-2.5 text-slate-700 whitespace-nowrap">
                                                <div className="font-semibold">{row.branch}</div>
                                                <div className="text-[10px] text-slate-500">{row.warehouse}</div>
                                            </td>
                                            <td className="px-3 py-2.5 font-mono font-bold text-[#1E6CB6] whitespace-nowrap">{row.serial_number}</td>
                                            <td className="px-3 py-2.5 font-mono text-slate-700 whitespace-nowrap">{row.imei1 || '—'}</td>
                                            <td className="px-3 py-2.5 font-mono text-slate-500 whitespace-nowrap">{row.imei2 || '—'}</td>
                                            <td className="px-3 py-2.5 text-center whitespace-nowrap">
                                                <span className={`px-2 py-0.5 rounded-full text-[11px] font-bold border ${STATUS_BADGES[row.status] || 'bg-slate-100 text-slate-700 border-slate-200'}`}>
                                                    {row.status_label}
                                                </span>
                                            </td>
                                            <td className="px-3 py-2.5 text-center font-mono font-bold text-slate-800">{row.quantity}</td>
                                            {canViewCost && (
                                                <>
                                                    <td className="px-3 py-2.5 font-mono text-slate-700 whitespace-nowrap">{fmtMoney(row.cost_pre_tax)}</td>
                                                    <td className="px-3 py-2.5 font-mono text-slate-500 whitespace-nowrap">{fmtMoney(row.cost_tax)}</td>
                                                    <td className="px-3 py-2.5 font-mono font-bold text-amber-700 whitespace-nowrap">{fmtMoney(row.cost_post_tax)}</td>
                                                </>
                                            )}
                                            <td className="px-3 py-2.5 text-center font-mono text-slate-600">{row.tax_rate}%</td>
                                            <td className="px-3 py-2.5 font-mono text-slate-700 whitespace-nowrap">{fmtMoney(row.sale_pre_tax)}</td>
                                            <td className="px-3 py-2.5 font-mono text-slate-500 whitespace-nowrap">{fmtMoney(row.sale_tax)}</td>
                                            <td className="px-3 py-2.5 font-mono font-bold text-emerald-700 whitespace-nowrap">{fmtMoney(row.sale_post_tax)}</td>
                                            <td className="px-3 py-2.5 text-slate-500 whitespace-nowrap">
                                                {row.notes && <div className="truncate max-w-[140px]">{row.notes}</div>}
                                                <div className="text-[10px] font-mono text-slate-400">{row.created_at}</div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {serials?.links && (
                        <div className="p-3 border-t border-slate-100">
                            <Pagination links={serials.links} />
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
