import React, { useState, useMemo } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import {
    ArrowLeftRight,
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

export default function Index({ transfers, filters, warehouses, allWarehouses, canViewCost = true }) {
    const { auth } = usePage().props;
    const userPermissions = auth?.user?.permissions || [];
    const isAdmin = auth?.user?.roles?.includes('مدير النظام') || auth?.user?.roles?.includes('admin');
    const canCreate = isAdmin || userPermissions.includes('inventory.transfer_create.view');

    // Filter states
    const [filterOpen, setFilterOpen] = useState(true);
    const [fromWarehouseId, setFromWarehouseId] = useState(filters?.from_warehouse_id || '');
    const [toWarehouseId, setToWarehouseId] = useState(filters?.to_warehouse_id || '');
    const [status, setStatus] = useState(filters?.status || '');
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [search, setSearch] = useState(filters?.search || '');
    const [perPage, setPerPage] = useState(Number(filters?.per_page || 25));

    // Column visibility menu
    const [columnMenuOpen, setColumnMenuOpen] = useState(false);
    const [columnVisibility, setColumnVisibility] = useState({
        actions: true,
        date: true,
        transfer_number: true,
        from_warehouse: true,
        to_warehouse: true,
        lines_count: true,
        total_quantity: true,
        shipping_cost: true,
        total_cost: true,
        status: true,
        notes: true,
    });

    const columnsDef = useMemo(() => [
        { key: 'actions', label: 'خيار', visible: columnVisibility.actions },
        { key: 'date', label: 'التاريخ', visible: columnVisibility.date, accessor: (t) => t.date ? String(t.date).substring(0, 10) : '—' },
        { key: 'transfer_number', label: 'رقم التحويل', visible: columnVisibility.transfer_number, accessor: (t) => t.transfer_number },
        { key: 'from_warehouse', label: 'من مستودع', visible: columnVisibility.from_warehouse, accessor: (t) => t.from_warehouse?.name || '—' },
        { key: 'to_warehouse', label: 'إلى مستودع', visible: columnVisibility.to_warehouse, accessor: (t) => t.to_warehouse?.name || '—' },
        { key: 'lines_count', label: 'عدد البنود', visible: columnVisibility.lines_count, accessor: (t) => `${t.lines_count || 0}` },
        { key: 'total_quantity', label: 'إجمالي الكمية', visible: columnVisibility.total_quantity, accessor: (t) => Number(t.total_quantity || 0).toLocaleString() },
        { key: 'shipping_cost', label: 'تكلفة الشحن', visible: columnVisibility.shipping_cost, accessor: (t) => `${Number(t.shipping_cost || 0).toFixed(2)} SAR` },
        { key: 'total_cost', label: 'إجمالي التكلفة', visible: columnVisibility.total_cost, accessor: (t) => canViewCost ? `${Number(t.total_cost || 0).toFixed(2)} SAR` : '—' },
        { key: 'status', label: 'الحالة', visible: columnVisibility.status, accessor: (t) => t.status },
        { key: 'notes', label: 'الملاحظات', visible: columnVisibility.notes, accessor: (t) => t.notes || '—' },
    ], [columnVisibility, canViewCost]);

    const handleToggleColumn = (key) => {
        setColumnVisibility((prev) => ({ ...prev, [key]: !prev[key] }));
    };

    const applyFilters = (customPerPage = perPage) => {
        router.get('/inventory/transfers', {
            from_warehouse_id: fromWarehouseId,
            to_warehouse_id: toWarehouseId,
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
        setFromWarehouseId('');
        setToWarehouseId('');
        setStatus('');
        setDateFrom('');
        setDateTo('');
        setSearch('');
        setPerPage(25);
        router.get('/inventory/transfers');
    };

    const handleDelete = (transferId) => {
        if (!confirm('هل أنت متأكد من رغبتك في حذف مسودة التحويل؟ لن يمكن التراجع.')) {
            return;
        }
        router.delete(`/inventory/transfers/${transferId}`, {
            preserveScroll: true,
            onError: (err) => alert(Object.values(err)[0] || 'تعذر الحذف.'),
        });
    };

    // Export Handlers
    const exportColumns = columnsDef.filter(c => c.key !== 'actions' && c.visible);
    const rowsData = transfers?.data || [];

    const handleExportCsv = () => {
        const params = new URLSearchParams();
        if (fromWarehouseId) params.append('from_warehouse_id', fromWarehouseId);
        if (toWarehouseId) params.append('to_warehouse_id', toWarehouseId);
        if (status) params.append('status', status);
        if (dateFrom) params.append('date_from', dateFrom);
        if (dateTo) params.append('date_to', dateTo);
        if (search) params.append('search', search);
        params.append('export', 'csv');
        window.location.href = `/inventory/transfers?${params.toString()}`;
    };

    const handleExportExcel = () => {
        exportToExcel('inventory_transfers', exportColumns, rowsData);
    };

    const handlePrint = () => {
        printTable('تحويلات المخزون', exportColumns, rowsData);
    };

    // Totals for current page
    const sumQty = rowsData.reduce((acc, r) => acc + (parseFloat(r.total_quantity) || 0), 0);
    const sumShipping = rowsData.reduce((acc, r) => acc + (parseFloat(r.shipping_cost) || 0), 0);
    const sumCost = rowsData.reduce((acc, r) => acc + (parseFloat(r.total_cost) || 0), 0);

    return (
        <AppLayout title="قائمة تحويلات المخزون">
            <Head title="تحويلات المخزون" />

            {/* Header */}
            <div className="flex items-center justify-between gap-4 mb-4">
                <div className="flex items-center gap-3">
                    <h2 className="text-xl font-bold text-[#172033] tracking-tight">قائمة تحويلات المخزون</h2>
                </div>

                {canCreate && (
                    <Link
                        href="/inventory/transfers/create"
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
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
                            {/* From Warehouse */}
                            <div>
                                <label className="block text-[11px] font-bold text-[#344054] mb-1.5 flex items-center gap-1.5">
                                    <WarehouseIcon size={13} className="text-[#475467]" />
                                    <span>المستودع المصدر:</span>
                                </label>
                                <select
                                    value={fromWarehouseId}
                                    onChange={(e) => setFromWarehouseId(e.target.value)}
                                    className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] font-medium focus:outline-none focus:border-[#2167B2] transition cursor-pointer"
                                >
                                    <option value="">كل المستودعات المصرحة</option>
                                    {warehouses?.map((w) => (
                                        <option key={w.id} value={w.id}>{w.name}</option>
                                    ))}
                                </select>
                            </div>

                            {/* To Warehouse */}
                            <div>
                                <label className="block text-[11px] font-bold text-[#344054] mb-1.5 flex items-center gap-1.5">
                                    <WarehouseIcon size={13} className="text-[#475467]" />
                                    <span>المستودع الوجهة:</span>
                                </label>
                                <select
                                    value={toWarehouseId}
                                    onChange={(e) => setToWarehouseId(e.target.value)}
                                    className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] font-medium focus:outline-none focus:border-[#2167B2] transition cursor-pointer"
                                >
                                    <option value="">كل المستودعات</option>
                                    {(allWarehouses || warehouses)?.map((w) => (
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
                                    <option value="sent">مرسل (Sent)</option>
                                    <option value="received">مستلم (Received)</option>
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
                                {columnVisibility.transfer_number && <th className="py-2.5 px-3 border-l border-white/20">رقم التحويل</th>}
                                {columnVisibility.from_warehouse && <th className="py-2.5 px-3 border-l border-white/20">من مستودع</th>}
                                {columnVisibility.to_warehouse && <th className="py-2.5 px-3 border-l border-white/20">إلى مستودع</th>}
                                {columnVisibility.lines_count && <th className="py-2.5 px-3 text-center border-l border-white/20">عدد البنود</th>}
                                {columnVisibility.total_quantity && <th className="py-2.5 px-3 text-center border-l border-white/20">إجمالي الكمية</th>}
                                {columnVisibility.shipping_cost && <th className="py-2.5 px-3 text-left border-l border-white/20">تكلفة الشحن</th>}
                                {columnVisibility.total_cost && <th className="py-2.5 px-3 text-left border-l border-white/20">إجمالي التكلفة</th>}
                                {columnVisibility.status && <th className="py-2.5 px-3 text-center border-l border-white/20">الحالة</th>}
                                {columnVisibility.notes && <th className="py-2.5 px-3">الملاحظات</th>}
                            </tr>
                        </thead>

                        <tbody className="divide-y divide-[#D5DEE8] font-semibold text-[#172033]">
                            {rowsData.length === 0 ? (
                                <tr>
                                    <td colSpan="11" className="p-12 text-center text-[#475467] font-medium text-sm">
                                        لا توجد تحويلات مخزنية مسجلة حالياً.
                                    </td>
                                </tr>
                            ) : (
                                rowsData.map((item) => (
                                    <tr key={item.id} className="even:bg-[#F8FAFC] hover:bg-[#EAF2FB] transition">
                                        {columnVisibility.actions && (
                                            <td className="py-2 px-3 text-center border-l border-[#D5DEE8]">
                                                <InventoryRowActions
                                                    viewUrl={`/inventory/transfers/${item.id}`}
                                                    onPrint={() => window.open(`/inventory/transfers/${item.id}?print=true`, '_blank')}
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

                                        {columnVisibility.transfer_number && (
                                            <td className="py-2 px-3 font-mono font-bold text-[#2167B2] border-l border-[#D5DEE8]">
                                                <Link href={`/inventory/transfers/${item.id}`} className="hover:underline">
                                                    {item.transfer_number}
                                                </Link>
                                            </td>
                                        )}

                                        {columnVisibility.from_warehouse && (
                                            <td className="py-2 px-3 font-bold text-[#172033] border-l border-[#D5DEE8]">
                                                {item.from_warehouse?.name || '—'}
                                            </td>
                                        )}

                                        {columnVisibility.to_warehouse && (
                                            <td className="py-2 px-3 font-bold text-[#172033] border-l border-[#D5DEE8]">
                                                {item.to_warehouse?.name || '—'}
                                            </td>
                                        )}

                                        {columnVisibility.lines_count && (
                                            <td className="py-2 px-3 text-center font-mono tabular-nums border-l border-[#D5DEE8]">
                                                {item.lines_count || 0} بنود
                                            </td>
                                        )}

                                        {columnVisibility.total_quantity && (
                                            <td className="py-2 px-3 text-center font-mono font-bold tabular-nums border-l border-[#D5DEE8]">
                                                {Number(item.total_quantity || 0).toLocaleString()}
                                            </td>
                                        )}

                                        {columnVisibility.shipping_cost && (
                                            <td className="py-2 px-3 text-left font-mono font-bold tabular-nums text-amber-700 border-l border-[#D5DEE8]">
                                                {Number(item.shipping_cost || 0).toFixed(2)} SAR
                                            </td>
                                        )}

                                        {columnVisibility.total_cost && (
                                            <td className="py-2 px-3 text-left font-mono font-extrabold tabular-nums text-[#2167B2] border-l border-[#D5DEE8]">
                                                {canViewCost ? `${Number(item.total_cost || 0).toFixed(2)} SAR` : '—'}
                                            </td>
                                        )}

                                        {columnVisibility.status && (
                                            <td className="py-2 px-3 text-center border-l border-[#D5DEE8]">
                                                <InventoryStatusBadge status={item.status} />
                                            </td>
                                        )}

                                        {columnVisibility.notes && (
                                            <td className="py-2 px-3 text-[#475467] max-w-xs truncate" title={item.notes || ''}>
                                                {item.notes || '—'}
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
                                    {columnVisibility.transfer_number && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.from_warehouse && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.to_warehouse && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.lines_count && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.total_quantity && (
                                        <td className="py-2.5 px-3 text-center font-mono font-bold border-l border-[#D5DEE8]">
                                            {sumQty.toLocaleString()}
                                        </td>
                                    )}
                                    {columnVisibility.shipping_cost && (
                                        <td className="py-2.5 px-3 text-left font-mono font-bold text-amber-700 border-l border-[#D5DEE8]">
                                            {sumShipping.toFixed(2)} SAR
                                        </td>
                                    )}
                                    {columnVisibility.total_cost && (
                                        <td className="py-2.5 px-3 text-left font-mono font-extrabold text-[#2167B2] border-l border-[#D5DEE8]">
                                            {canViewCost ? `${sumCost.toFixed(2)} SAR` : '—'}
                                        </td>
                                    )}
                                    {columnVisibility.status && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.notes && <td className="py-2.5 px-3"></td>}
                                </tr>
                            </tfoot>
                        )}
                    </table>
                </div>

                {/* Bottom Pagination */}
                <div className="p-3 border-t border-[#D5DEE8] bg-white flex items-center justify-between gap-2 flex-wrap text-xs">
                    <span className="text-[#475467] font-medium font-mono tabular-nums">
                        عرض {transfers?.from || 0} إلى {transfers?.to || 0} من {transfers?.total || 0} إدخالات
                    </span>
                    {transfers?.links && transfers.links.length > 3 && (
                        <div className="flex items-center gap-1">
                            {transfers.links.map((link, idx) => (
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
