import React, { useState, useMemo } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import {
    AlertTriangle,
    Plus,
    Filter,
    Calendar,
    Warehouse as WarehouseIcon,
    RotateCcw,
    Search,
    ChevronDown,
    ChevronUp,
    Printer,
    FileSpreadsheet,
    FileText,
    SlidersHorizontal,
    Check
} from 'lucide-react';
import InventoryRowActions from '@/Components/Inventory/InventoryRowActions';
import InventoryStatusBadge from '@/Components/Inventory/InventoryStatusBadge';
import { exportToExcel, printTable } from '@/utils/exportUtils';

export default function Index({ damagedStocks, filters, warehouses }) {
    const { auth } = usePage().props;
    const userPermissions = auth?.user?.permissions || [];
    const isAdmin = auth?.user?.roles?.includes('مدير النظام') || auth?.user?.roles?.includes('admin');
    const canCreate = isAdmin || userPermissions.includes('inventory.damaged_create.view');

    // Filter states
    const [filterOpen, setFilterOpen] = useState(true);
    const [warehouseId, setWarehouseId] = useState(filters?.warehouse_id || '');
    const [status, setStatus] = useState(filters?.status || '');
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [search, setSearch] = useState(filters?.search || '');
    const [perPage, setPerPage] = useState(Number(filters?.per_page || 25));

    // Column visibility
    const [columnMenuOpen, setColumnMenuOpen] = useState(false);
    const [columnVisibility, setColumnVisibility] = useState({
        actions: true,
        date: true,
        reference_number: true,
        warehouse: true,
        damage_type: true,
        lines_count: true,
        total_cost: true,
        recovered_amount: true,
        status: true,
        notes: true,
        creator: true,
    });

    const columnsDef = useMemo(() => [
        { key: 'actions', label: 'خيار', visible: columnVisibility.actions },
        { key: 'date', label: 'التاريخ', visible: columnVisibility.date, accessor: (d) => d.date ? String(d.date).substring(0, 10) : '—' },
        { key: 'reference_number', label: 'رقم السند', visible: columnVisibility.reference_number, accessor: (d) => d.reference_number },
        { key: 'warehouse', label: 'المستودع', visible: columnVisibility.warehouse, accessor: (d) => d.warehouse?.name || '—' },
        { key: 'damage_type', label: 'نوع التلف', visible: columnVisibility.damage_type, accessor: (d) => d.damage_type === 'abnormal' ? 'غير عادي' : 'عادي' },
        { key: 'lines_count', label: 'عدد البنود', visible: columnVisibility.lines_count, accessor: (d) => `${d.lines_count || 0}` },
        { key: 'total_cost', label: 'إجمالي التكلفة', visible: columnVisibility.total_cost, accessor: (d) => `${Number(d.total_cost || 0).toFixed(2)} SAR` },
        { key: 'recovered_amount', label: 'المبلغ المسترد', visible: columnVisibility.recovered_amount, accessor: (d) => `${Number(d.recovered_amount || 0).toFixed(2)} SAR` },
        { key: 'status', label: 'الحالة', visible: columnVisibility.status, accessor: (d) => d.status },
        { key: 'notes', label: 'السبب / الملاحظات', visible: columnVisibility.notes, accessor: (d) => d.notes || '—' },
        { key: 'creator', label: 'أضيفت بواسطة', visible: columnVisibility.creator, accessor: (d) => d.creator?.name || 'Ultra' },
    ], [columnVisibility]);

    const handleToggleColumn = (key) => {
        setColumnVisibility((prev) => ({ ...prev, [key]: !prev[key] }));
    };

    const applyFilters = (customPerPage = perPage) => {
        router.get('/inventory/damaged', {
            warehouse_id: warehouseId,
            status,
            date_from: dateFrom,
            date_to: dateTo,
            search,
            per_page: customPerPage,
            page: 1,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const resetFilters = () => {
        setWarehouseId('');
        setStatus('');
        setDateFrom('');
        setDateTo('');
        setSearch('');
        setPerPage(25);
        router.get('/inventory/damaged');
    };

    const handleDelete = (id) => {
        if (!confirm('هل أنت متأكد من حذف مسودة إتلاف المخزون؟')) return;
        router.delete(`/inventory/damaged/${id}`, {
            preserveScroll: true,
            onError: (err) => alert(Object.values(err)[0] || 'تعذر الحذف.'),
        });
    };

    // Export Handlers
    const exportColumns = columnsDef.filter(c => c.key !== 'actions' && c.visible);
    const rowsData = damagedStocks?.data || [];

    const handleExportCsv = () => {
        const params = new URLSearchParams();
        if (warehouseId) params.append('warehouse_id', warehouseId);
        if (status) params.append('status', status);
        if (dateFrom) params.append('date_from', dateFrom);
        if (dateTo) params.append('date_to', dateTo);
        if (search) params.append('search', search);
        params.append('export', 'csv');
        window.location.href = `/inventory/damaged?${params.toString()}`;
    };

    const handleExportExcel = () => {
        exportToExcel('damaged_stocks', exportColumns, rowsData);
    };

    const handlePrint = () => {
        printTable('المخزون التالف', exportColumns, rowsData);
    };

    // Totals for current page
    const sumLines = rowsData.reduce((acc, r) => acc + (parseInt(r.lines_count) || 0), 0);
    const sumCost = rowsData.reduce((acc, r) => acc + (parseFloat(r.total_cost) || 0), 0);
    const sumRecovered = rowsData.reduce((acc, r) => acc + (parseFloat(r.recovered_amount) || 0), 0);

    return (
        <AppLayout title="قائمة المخزون التالف">
            <Head title="المخزون التالف" />

            {/* Header */}
            <div className="flex items-center justify-between gap-4 mb-4">
                <div className="flex items-center gap-3">
                    <h2 className="text-xl font-bold text-[#172033] tracking-tight">قائمة المخزون التالف</h2>
                </div>

                {canCreate && (
                    <Link
                        href="/inventory/damaged/create"
                        className="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#2167B2] hover:bg-[#1A5290] text-white font-bold text-xs shadow transition cursor-pointer"
                    >
                        <Plus size={16} />
                        <span>إضافة</span>
                    </Link>
                )}
            </div>

            {/* Collapsible Filter Section (التصفية) */}
            <div className="bg-white border border-[#D5DEE8] rounded-xl mb-4 shadow-2xs overflow-hidden">
                <button
                    type="button"
                    onClick={() => setFilterOpen(!filterOpen)}
                    className="w-full px-4 py-2.5 bg-[#F8FAFC] border-b border-[#D5DEE8] flex items-center justify-between text-xs font-bold text-[#2167B2] hover:bg-[#F1F5F9] transition"
                >
                    <div className="flex items-center gap-2">
                        <Filter size={15} />
                        <span>التصفية</span>
                    </div>
                    {filterOpen ? <ChevronUp size={16} /> : <ChevronDown size={16} />}
                </button>

                {filterOpen && (
                    <div className="p-4 bg-white">
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                            {/* Warehouse */}
                            <div>
                                <label className="block text-[11px] font-bold text-[#344054] mb-1.5 flex items-center gap-1.5">
                                    <WarehouseIcon size={13} className="text-[#475467]" />
                                    <span>المستودع:</span>
                                </label>
                                <select
                                    value={warehouseId}
                                    onChange={(e) => setWarehouseId(e.target.value)}
                                    className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] font-medium focus:outline-none focus:border-[#2167B2] transition cursor-pointer"
                                >
                                    <option value="">كل المستودعات المصرحة</option>
                                    {warehouses?.map((w) => (
                                        <option key={w.id} value={w.id}>{w.name}</option>
                                    ))}
                                </select>
                            </div>

                            {/* Status */}
                            <div>
                                <label className="block text-[11px] font-bold text-[#344054] mb-1.5">الحالة:</label>
                                <select
                                    value={status}
                                    onChange={(e) => setStatus(e.target.value)}
                                    className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] font-medium focus:outline-none focus:border-[#2167B2] transition cursor-pointer"
                                >
                                    <option value="">الكل</option>
                                    <option value="draft">مسودة (Draft)</option>
                                    <option value="posted">مرحل (Posted)</option>
                                </select>
                            </div>

                            {/* Date From */}
                            <div>
                                <label className="block text-[11px] font-bold text-[#344054] mb-1.5 flex items-center gap-1.5">
                                    <Calendar size={13} className="text-[#475467]" />
                                    <span>من تاريخ:</span>
                                </label>
                                <input
                                    type="date"
                                    value={dateFrom}
                                    onChange={(e) => setDateFrom(e.target.value)}
                                    className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] font-mono focus:outline-none focus:border-[#2167B2] transition"
                                />
                            </div>

                            {/* Date To */}
                            <div>
                                <label className="block text-[11px] font-bold text-[#344054] mb-1.5 flex items-center gap-1.5">
                                    <Calendar size={13} className="text-[#475467]" />
                                    <span>إلى تاريخ:</span>
                                </label>
                                <input
                                    type="date"
                                    value={dateTo}
                                    onChange={(e) => setDateTo(e.target.value)}
                                    className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] font-mono focus:outline-none focus:border-[#2167B2] transition"
                                />
                            </div>
                        </div>

                        <div className="flex items-center justify-end gap-2.5 mt-3.5 pt-3 border-t border-[#D5DEE8]">
                            <button
                                onClick={resetFilters}
                                type="button"
                                className="px-3.5 py-1.5 rounded-lg bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#344054] font-bold text-xs transition flex items-center gap-1.5 cursor-pointer"
                            >
                                <RotateCcw size={14} />
                                <span>إعادة ضبط</span>
                            </button>
                            <button
                                onClick={() => applyFilters()}
                                type="button"
                                className="px-4 py-1.5 rounded-lg bg-[#2167B2] hover:bg-[#1A5290] text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer"
                            >
                                <Filter size={14} />
                                <span>تطبيق الفلترة</span>
                            </button>
                        </div>
                    </div>
                )}
            </div>

            {/* Table Container Card */}
            <div className="bg-white border border-[#D5DEE8] rounded-xl shadow-xs overflow-hidden">
                {/* Reference Toolbar Layout */}
                <div className="flex flex-wrap items-center justify-between gap-3 p-3 bg-white border-b border-[#D5DEE8] text-xs">
                    {/* Per Page Select on Right in RTL */}
                    <div className="flex items-center gap-2">
                        <span className="text-[#475467] font-semibold text-xs">عرض</span>
                        <select
                            value={perPage}
                            onChange={(e) => {
                                const newP = Number(e.target.value);
                                setPerPage(newP);
                                applyFilters(newP);
                            }}
                            className="bg-white border border-[#D5DEE8] rounded px-2.5 py-1 text-xs text-[#172033] font-bold focus:outline-none focus:border-[#2167B2] cursor-pointer"
                        >
                            <option value={10}>10</option>
                            <option value={25}>25</option>
                            <option value={50}>50</option>
                            <option value={100}>100</option>
                        </select>
                        <span className="text-[#475467] font-semibold text-xs">إدخالات</span>
                    </div>

                    {/* Middle Action Buttons */}
                    <div className="flex items-center gap-1.5 flex-wrap">
                        <button
                            type="button"
                            onClick={handleExportCsv}
                            className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-white hover:bg-[#F8FAFC] text-[#344054] font-bold border border-[#D5DEE8] shadow-2xs transition cursor-pointer"
                        >
                            <FileText size={13} className="text-[#2167B2]" />
                            <span>تصدير إلى CSV</span>
                        </button>

                        <button
                            type="button"
                            onClick={handleExportExcel}
                            className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-white hover:bg-[#F8FAFC] text-[#344054] font-bold border border-[#D5DEE8] shadow-2xs transition cursor-pointer"
                        >
                            <FileSpreadsheet size={13} className="text-emerald-600" />
                            <span>تصدير إلى Excel</span>
                        </button>

                        <button
                            type="button"
                            onClick={handlePrint}
                            className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-white hover:bg-[#F8FAFC] text-[#344054] font-bold border border-[#D5DEE8] shadow-2xs transition cursor-pointer"
                        >
                            <Printer size={13} className="text-slate-600" />
                            <span>طباعة</span>
                        </button>

                        {/* Column Visibility Dropdown */}
                        <div className="relative">
                            <button
                                type="button"
                                onClick={() => setColumnMenuOpen(!columnMenuOpen)}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-white hover:bg-[#F8FAFC] text-[#344054] font-bold border border-[#D5DEE8] shadow-2xs transition cursor-pointer"
                            >
                                <SlidersHorizontal size={13} className="text-[#2167B2]" />
                                <span>رؤية الأعمدة</span>
                                <ChevronDown size={12} />
                            </button>

                            {columnMenuOpen && (
                                <div className="absolute left-0 mt-1.5 w-56 bg-white border border-[#D5DEE8] rounded-lg shadow-lg z-30 p-2 max-h-80 overflow-y-auto">
                                    <div className="text-[11px] font-bold text-[#475467] px-2 py-1 border-b border-slate-100 mb-1">
                                        تخصيص الأعمدة المعروضة
                                    </div>
                                    {columnsDef.map((col) => (
                                        <button
                                            key={col.key}
                                            type="button"
                                            onClick={() => handleToggleColumn(col.key)}
                                            className="w-full flex items-center justify-between px-2.5 py-1.5 rounded text-xs text-right hover:bg-[#F1F5F9] transition cursor-pointer"
                                        >
                                            <span className={col.visible ? 'font-bold text-[#172033]' : 'text-slate-400'}>
                                                {col.label}
                                            </span>
                                            {col.visible && <Check size={14} className="text-[#2167B2]" />}
                                        </button>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Search Input on Left in RTL */}
                    <div className="flex items-center gap-1.5">
                        <span className="text-[#475467] font-semibold text-xs">بحث:</span>
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                            className="bg-white border border-[#D5DEE8] rounded px-3 py-1 text-xs text-[#172033] font-medium focus:outline-none focus:border-[#2167B2] w-48 transition"
                        />
                    </div>
                </div>

                {/* Data Table */}
                <div className="inv-table-scroll overflow-x-auto">
                    <table className="w-full text-right border-collapse whitespace-nowrap text-xs">
                        <thead>
                            <tr className="bg-inv-table-header-dark text-white font-bold sticky top-0 z-10 select-none">
                                {columnVisibility.actions && <th className="py-2.5 px-3 text-center border-l border-white/20">خيار</th>}
                                {columnVisibility.date && <th className="py-2.5 px-3 border-l border-white/20">التاريخ</th>}
                                {columnVisibility.reference_number && <th className="py-2.5 px-3 border-l border-white/20">رقم السند</th>}
                                {columnVisibility.warehouse && <th className="py-2.5 px-3 border-l border-white/20">المستودع</th>}
                                {columnVisibility.damage_type && <th className="py-2.5 px-3 text-center border-l border-white/20">نوع التلف</th>}
                                {columnVisibility.lines_count && <th className="py-2.5 px-3 text-center border-l border-white/20">عدد البنود</th>}
                                {columnVisibility.total_cost && <th className="py-2.5 px-3 text-left border-l border-white/20">إجمالي التكلفة</th>}
                                {columnVisibility.recovered_amount && <th className="py-2.5 px-3 text-left border-l border-white/20">المبلغ المسترد</th>}
                                {columnVisibility.status && <th className="py-2.5 px-3 text-center border-l border-white/20">الحالة</th>}
                                {columnVisibility.notes && <th className="py-2.5 px-3 border-l border-white/20">السبب / الملاحظات</th>}
                                {columnVisibility.creator && <th className="py-2.5 px-3">أضيفت بواسطة</th>}
                            </tr>
                        </thead>

                        <tbody className="divide-y divide-[#D5DEE8] font-semibold text-[#172033]">
                            {rowsData.length === 0 ? (
                                <tr>
                                    <td colSpan="11" className="p-12 text-center text-[#475467] font-medium text-sm">
                                        لا توجد سجلات مخزون تالف مطابقة للمعايير.
                                    </td>
                                </tr>
                            ) : (
                                rowsData.map((item) => (
                                    <tr key={item.id} className="even:bg-[#F8FAFC] hover:bg-[#EAF2FB] transition">
                                        {columnVisibility.actions && (
                                            <td className="py-2 px-3 text-center border-l border-[#D5DEE8]">
                                                <InventoryRowActions
                                                    viewUrl={`/inventory/damaged/${item.id}`}
                                                    onPrint={() => window.open(`/inventory/damaged/${item.id}?print=true`, '_blank')}
                                                    onDelete={canCreate && item.status === 'draft' ? () => handleDelete(item.id) : null}
                                                    deleteLabel="حذف المسودة"
                                                />
                                            </td>
                                        )}

                                        {columnVisibility.date && (
                                            <td className="py-2 px-3 text-[#344054] font-mono text-[11px] tabular-nums border-l border-[#D5DEE8]">
                                                {item.date ? String(item.date).substring(0, 10) : '—'}
                                            </td>
                                        )}

                                        {columnVisibility.reference_number && (
                                            <td className="py-2 px-3 font-mono font-bold text-[#2167B2] border-l border-[#D5DEE8]">
                                                <Link href={`/inventory/damaged/${item.id}`} className="hover:underline">
                                                    {item.reference_number}
                                                </Link>
                                            </td>
                                        )}

                                        {columnVisibility.warehouse && (
                                            <td className="py-2 px-3 font-bold text-[#172033] border-l border-[#D5DEE8]">
                                                {item.warehouse?.name || '—'}
                                            </td>
                                        )}

                                        {columnVisibility.damage_type && (
                                            <td className="py-2 px-3 text-center border-l border-[#D5DEE8]">
                                                <span className={`inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold ${
                                                    item.damage_type === 'abnormal'
                                                        ? 'bg-rose-100 text-rose-700 border border-rose-200'
                                                        : 'bg-amber-100 text-amber-700 border border-amber-200'
                                                }`}>
                                                    {item.damage_type === 'abnormal' ? 'غير عادي' : 'عادي'}
                                                </span>
                                            </td>
                                        )}

                                        {columnVisibility.lines_count && (
                                            <td className="py-2 px-3 text-center font-mono tabular-nums border-l border-[#D5DEE8]">
                                                {item.lines_count || 0}
                                            </td>
                                        )}

                                        {columnVisibility.total_cost && (
                                            <td className="py-2 px-3 text-left font-mono font-extrabold tabular-nums text-rose-700 border-l border-[#D5DEE8]">
                                                {Number(item.total_cost || 0).toFixed(2)} SAR
                                            </td>
                                        )}

                                        {columnVisibility.recovered_amount && (
                                            <td className="py-2 px-3 text-left font-mono font-bold tabular-nums text-emerald-700 border-l border-[#D5DEE8]">
                                                {Number(item.recovered_amount || 0).toFixed(2)} SAR
                                            </td>
                                        )}

                                        {columnVisibility.status && (
                                            <td className="py-2 px-3 text-center border-l border-[#D5DEE8]">
                                                <InventoryStatusBadge status={item.status} />
                                            </td>
                                        )}

                                        {columnVisibility.notes && (
                                            <td className="py-2 px-3 text-[#475467] max-w-xs truncate border-l border-[#D5DEE8]" title={item.notes || ''}>
                                                {item.notes || '—'}
                                            </td>
                                        )}

                                        {columnVisibility.creator && (
                                            <td className="py-2 px-3 text-[#475467]">
                                                {item.creator?.name || 'Ultra'}
                                            </td>
                                        )}
                                    </tr>
                                ))
                            )}
                        </tbody>

                        {/* Table Footer Totals */}
                        {rowsData.length > 0 && (
                            <tfoot>
                                <tr className="bg-[#EBF2FA] border-t-2 border-[#D5DEE8] text-xs font-bold text-[#172033]">
                                    {columnVisibility.actions && <td className="py-2.5 px-3 text-center border-l border-[#D5DEE8]">المجموع:</td>}
                                    {columnVisibility.date && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.reference_number && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.warehouse && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.damage_type && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.lines_count && (
                                        <td className="py-2.5 px-3 text-center font-mono font-bold border-l border-[#D5DEE8]">
                                            {sumLines} بنود
                                        </td>
                                    )}
                                    {columnVisibility.total_cost && (
                                        <td className="py-2.5 px-3 text-left font-mono font-extrabold text-rose-700 border-l border-[#D5DEE8]">
                                            {sumCost.toFixed(2)} SAR
                                        </td>
                                    )}
                                    {columnVisibility.recovered_amount && (
                                        <td className="py-2.5 px-3 text-left font-mono font-extrabold text-emerald-700 border-l border-[#D5DEE8]">
                                            {sumRecovered.toFixed(2)} SAR
                                        </td>
                                    )}
                                    {columnVisibility.status && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.notes && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.creator && <td className="py-2.5 px-3"></td>}
                                </tr>
                            </tfoot>
                        )}
                    </table>
                </div>

                {/* Bottom Pagination */}
                <div className="p-3 border-t border-[#D5DEE8] bg-white flex items-center justify-between gap-2 flex-wrap text-xs">
                    <span className="text-[#475467] font-medium font-mono tabular-nums">
                        عرض {damagedStocks?.from || 0} إلى {damagedStocks?.to || 0} من {damagedStocks?.total || 0} إدخالات
                    </span>
                    {damagedStocks?.links && damagedStocks.links.length > 3 && (
                        <div className="flex items-center gap-1">
                            {damagedStocks.links.map((link, idx) => (
                                <Link
                                    key={idx}
                                    href={link.url || '#'}
                                    preserveScroll
                                    className={`px-3 py-1.5 rounded text-xs font-bold transition ${
                                        link.active
                                            ? 'bg-[#2167B2] text-white shadow-xs'
                                            : link.url
                                            ? 'bg-white border border-[#D5DEE8] text-[#344054] hover:bg-[#F8FAFC]'
                                            : 'bg-[#F1F5F9] text-[#94A3B8] border border-[#E2E8F0] cursor-not-allowed'
                                    }`}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
