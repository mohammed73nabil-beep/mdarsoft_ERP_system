import React, { useState, useMemo } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import {
    FileOutput,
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
import { InventoryRowActions } from '@/Components/Inventory';
import { exportToCsv, exportToExcel, printTable } from '@/utils/exportUtils';

export default function DeliveryIndex({ vouchers, filters, warehouses, canViewCost = true }) {
    const { auth } = usePage().props;
    const userPermissions = auth?.user?.permissions || [];
    const isAdmin = auth?.user?.roles?.includes('مدير النظام') || auth?.user?.roles?.includes('admin');
    const canCreate = isAdmin || userPermissions.includes('inventory.delivery_voucher.view');

    // Filter states
    const [filterOpen, setFilterOpen] = useState(true);
    const [warehouseId, setWarehouseId] = useState(filters?.warehouse_id || '');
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
        adjustment_number: true,
        contact_name: true,
        contact_phone: true,
        branch: true,
        payment_status: false,
        payment_method: false,
        total_before_tax: true,
        final_total: true,
        paid_amount: false,
        due_amount: false,
        return_due_amount: false,
        shipping_status: false,
        shipping_company: false,
        lines_count: true,
        cost_center: true,
        creator: true,
    });

    const columnsDef = useMemo(() => [
        { key: 'actions', label: 'خيار', visible: columnVisibility.actions },
        { key: 'date', label: 'تاريخ', visible: columnVisibility.date, accessor: (r) => formatDate(r.date || r.created_at) },
        { key: 'adjustment_number', label: 'الفاتورة رقم', visible: columnVisibility.adjustment_number, accessor: (r) => r.adjustment_number },
        { key: 'contact_name', label: 'اسم العميل', visible: columnVisibility.contact_name, accessor: (r) => r.contact?.name || '—' },
        { key: 'contact_phone', label: 'رقم الاتصال', visible: columnVisibility.contact_phone, accessor: (r) => r.contact?.phone || '—' },
        { key: 'branch', label: 'الفرع', visible: columnVisibility.branch, accessor: (r) => r.branch?.name || r.warehouse?.name || '—' },
        { key: 'payment_status', label: 'حالة الدفع', visible: columnVisibility.payment_status, accessor: () => 'إذن صرف' },
        { key: 'payment_method', label: 'طريقة الدفع', visible: columnVisibility.payment_method, accessor: (r) => r.payment_method || '—' },
        { key: 'total_before_tax', label: 'الإجمالي قبل الضريبة', visible: columnVisibility.total_before_tax, accessor: (r) => formatMoney(r.total_before_tax) },
        { key: 'final_total', label: 'الإجمالي', visible: columnVisibility.final_total, accessor: (r) => canViewCost ? formatMoney(r.final_total || r.total_cost) : '—' },
        { key: 'paid_amount', label: 'المدفوع', visible: columnVisibility.paid_amount, accessor: (r) => formatMoney(r.paid_amount) },
        { key: 'due_amount', label: 'بيع مستحق', visible: columnVisibility.due_amount, accessor: (r) => formatMoney(r.due_amount) },
        { key: 'return_due_amount', label: 'مرتجعات البيع المستحقة', visible: columnVisibility.return_due_amount, accessor: (r) => r.return_due_amount ? formatMoney(r.return_due_amount) : '—' },
        { key: 'shipping_status', label: 'حالة الشحن', visible: columnVisibility.shipping_status, accessor: (r) => r.shipping_status || '—' },
        { key: 'shipping_company', label: 'شركة الشحن', visible: columnVisibility.shipping_company, accessor: (r) => r.shipping_company || '—' },
        { key: 'lines_count', label: 'مجموع العناصر', visible: columnVisibility.lines_count, accessor: (r) => Number(r.lines_count || 1).toFixed(2) },
        { key: 'cost_center', label: 'مركز التكلفة', visible: columnVisibility.cost_center, accessor: (r) => r.cost_center?.name || '—' },
        { key: 'creator', label: 'أضيفت بواسطة', visible: columnVisibility.creator, accessor: (r) => r.creator?.name || 'Ultra' },
    ], [columnVisibility, canViewCost]);

    function formatMoney(val) {
        const num = parseFloat(val) || 0;
        return `${num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} SAR`;
    }

    function formatDate(raw) {
        if (!raw) return '—';
        try {
            const d = new Date(raw);
            const day = String(d.getDate()).padStart(2, '0');
            const month = String(d.getMonth() + 1).padStart(2, '0');
            const year = d.getFullYear();
            let hours = d.getHours();
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12 || 12;
            const minutes = String(d.getMinutes()).padStart(2, '0');
            return `${day}-${month}-${year} ${hours}:${minutes} ${ampm}`;
        } catch {
            return String(raw).substring(0, 16);
        }
    }

    const handleToggleColumn = (key) => {
        setColumnVisibility((prev) => ({ ...prev, [key]: !prev[key] }));
    };

    const applyFilters = (customPerPage = perPage) => {
        router.get('/inventory/vouchers/delivery', {
            warehouse_id: warehouseId,
            status,
            date_from: dateFrom,
            date_to: dateTo,
            search,
            per_page: customPerPage,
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
        router.get('/inventory/vouchers/delivery');
    };

    const handlePost = (voucherId) => {
        if (confirm('هل أنت متأكد من رغبتك في ترحيل أذن الصرف؟ سيتم خصم الكميات من المخزون.')) {
            router.post(`/inventory/vouchers/delivery/${voucherId}/post`);
        }
    };

    const handleDelete = (voucherId) => {
        if (!confirm('هل أنت متأكد من رغبتك في حذف مسودة أذن الصرف؟ لن يمكن التراجع.')) {
            return;
        }
        router.delete(`/inventory/vouchers/${voucherId}`, {
            preserveScroll: true,
            onError: (err) => alert(Object.values(err)[0] || 'تعذر الحذف.'),
        });
    };

    // Export Handlers
    const exportColumns = columnsDef.filter(c => c.key !== 'actions' && c.visible);
    const rowsData = vouchers?.data || [];

    const handleExportCsv = () => {
        const params = new URLSearchParams();
        if (warehouseId) params.append('warehouse_id', warehouseId);
        if (status) params.append('status', status);
        if (dateFrom) params.append('date_from', dateFrom);
        if (dateTo) params.append('date_to', dateTo);
        if (search) params.append('search', search);
        params.append('export', 'csv');
        window.location.href = `/inventory/vouchers/delivery?${params.toString()}`;
    };

    const handleExportExcel = () => {
        exportToExcel('delivery_vouchers', exportColumns, rowsData);
    };

    const handlePrint = () => {
        printTable('إذن صرف', exportColumns, rowsData);
    };

    // Calculate totals for current page
    const sumBeforeTax = rowsData.reduce((acc, r) => acc + (parseFloat(r.total_before_tax) || 0), 0);
    const sumFinalTotal = rowsData.reduce((acc, r) => acc + (parseFloat(r.final_total || r.total_cost) || 0), 0);
    const sumPaid = rowsData.reduce((acc, r) => acc + (parseFloat(r.paid_amount) || 0), 0);
    const sumDue = rowsData.reduce((acc, r) => acc + (parseFloat(r.due_amount) || 0), 0);

    return (
        <AppLayout title="إذن صرف">
            <Head title="إذن صرف" />

            {/* Page Header matching reference */}
            <div className="flex items-center justify-between gap-4 mb-4">
                <div className="flex items-center gap-3">
                    <h2 className="text-xl font-bold text-[#172033] tracking-tight">إذن صرف</h2>
                </div>

                {canCreate && (
                    <Link
                        href="/inventory/vouchers/delivery/create"
                        className="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#2167B2] hover:bg-[#1A5290] text-white font-bold text-xs shadow transition cursor-pointer"
                    >
                        <Plus size={16} />
                        <span>إضافة</span>
                    </Link>
                )}
            </div>

            {/* Collapsible Filter Section (التصفية) matching reference */}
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
                            {/* Warehouse Filter */}
                            <div>
                                <label className="block text-[11px] font-bold text-[#344054] mb-1.5 flex items-center gap-1.5">
                                    <WarehouseIcon size={13} className="text-[#475467]" />
                                    <span>المستودع / الفرع:</span>
                                </label>
                                <select
                                    value={warehouseId}
                                    onChange={(e) => setWarehouseId(e.target.value)}
                                    className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] font-medium focus:outline-none focus:border-[#2167B2] transition cursor-pointer"
                                >
                                    <option value="">كل المستودعات</option>
                                    {warehouses?.map((w) => (
                                        <option key={w.id} value={w.id}>{w.name}</option>
                                    ))}
                                </select>
                            </div>

                            {/* Status Filter */}
                            <div>
                                <label className="block text-[11px] font-bold text-[#344054] mb-1.5">حالة الإذن:</label>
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
                {/* Reference Toolbar Layout: Per-page, Action Buttons, and Search */}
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

                {/* 18 Columns Data Table */}
                <div className="inv-table-scroll overflow-x-auto">
                    <table className="w-full text-right border-collapse whitespace-nowrap">
                        <thead>
                            <tr className="bg-inv-table-header-dark text-white text-xs font-bold sticky top-0 z-10 select-none">
                                {columnVisibility.actions && <th className="py-2.5 px-3 text-center border-l border-white/20">خيار</th>}
                                {columnVisibility.date && <th className="py-2.5 px-3 border-l border-white/20">تاريخ</th>}
                                {columnVisibility.adjustment_number && <th className="py-2.5 px-3 border-l border-white/20">الفاتورة رقم</th>}
                                {columnVisibility.contact_name && <th className="py-2.5 px-3 border-l border-white/20">اسم العميل</th>}
                                {columnVisibility.contact_phone && <th className="py-2.5 px-3 border-l border-white/20">رقم الاتصال</th>}
                                {columnVisibility.branch && <th className="py-2.5 px-3 border-l border-white/20">الفرع</th>}
                                {columnVisibility.payment_status && <th className="py-2.5 px-3 text-center border-l border-white/20">حالة الدفع</th>}
                                {columnVisibility.payment_method && <th className="py-2.5 px-3 border-l border-white/20">طريقة الدفع</th>}
                                {columnVisibility.total_before_tax && <th className="py-2.5 px-3 text-left border-l border-white/20">الإجمالي قبل الضريبة</th>}
                                {columnVisibility.final_total && <th className="py-2.5 px-3 text-left border-l border-white/20">الإجمالي</th>}
                                {columnVisibility.paid_amount && <th className="py-2.5 px-3 text-left border-l border-white/20">المدفوع</th>}
                                {columnVisibility.due_amount && <th className="py-2.5 px-3 text-left border-l border-white/20">بيع مستحق</th>}
                                {columnVisibility.return_due_amount && <th className="py-2.5 px-3 text-left border-l border-white/20">مرتجعات البيع المستحقة</th>}
                                {columnVisibility.shipping_status && <th className="py-2.5 px-3 border-l border-white/20">حالة الشحن</th>}
                                {columnVisibility.shipping_company && <th className="py-2.5 px-3 border-l border-white/20">شركة الشحن</th>}
                                {columnVisibility.lines_count && <th className="py-2.5 px-3 text-center border-l border-white/20">مجموع العناصر</th>}
                                {columnVisibility.cost_center && <th className="py-2.5 px-3 border-l border-white/20">مركز التكلفة</th>}
                                {columnVisibility.creator && <th className="py-2.5 px-3">أضيفت بواسطة</th>}
                            </tr>
                        </thead>

                        <tbody className="divide-y divide-[#D5DEE8] text-xs font-semibold text-[#172033]">
                            {rowsData.length === 0 ? (
                                <tr>
                                    <td colSpan="18" className="p-12 text-center text-[#475467] font-medium text-sm">
                                        لا توجد أذونات صرف مسجلة مطابقة لمعايير البحث.
                                    </td>
                                </tr>
                            ) : (
                                rowsData.map((item) => (
                                    <tr key={item.id} className="even:bg-[#F8FAFC] hover:bg-[#EAF2FB] transition">
                                        {/* خيار */}
                                        {columnVisibility.actions && (
                                            <td className="py-2 px-3 text-center border-l border-[#D5DEE8]">
                                                <InventoryRowActions
                                                    viewUrl={`/inventory/vouchers/delivery/${item.id}`}
                                                    onPrint={() => window.open(`/inventory/vouchers/delivery/${item.id}?print=true`, '_blank')}
                                                    onPost={item.status === 'draft' ? () => handlePost(item.id) : null}
                                                    postLabel="ترحيل وخصم المخزون"
                                                    onDelete={item.status === 'draft' ? () => handleDelete(item.id) : null}
                                                    deleteLabel="حذف المسودة"
                                                />
                                            </td>
                                        )}

                                        {/* تاريخ */}
                                        {columnVisibility.date && (
                                            <td className="py-2 px-3 text-[#344054] font-mono text-[11px] tabular-nums border-l border-[#D5DEE8]">
                                                {formatDate(item.date || item.created_at)}
                                            </td>
                                        )}

                                        {/* الفاتورة رقم */}
                                        {columnVisibility.adjustment_number && (
                                            <td className="py-2 px-3 font-mono font-bold text-[#2167B2] border-l border-[#D5DEE8]">
                                                <Link href={`/inventory/vouchers/delivery/${item.id}`} className="hover:underline">
                                                    {item.adjustment_number}
                                                </Link>
                                            </td>
                                        )}

                                        {/* اسم العميل */}
                                        {columnVisibility.contact_name && (
                                            <td className="py-2 px-3 text-[#172033] font-bold border-l border-[#D5DEE8]">
                                                {item.contact?.name || '—'}
                                            </td>
                                        )}

                                        {/* رقم الاتصال */}
                                        {columnVisibility.contact_phone && (
                                            <td className="py-2 px-3 text-[#475467] font-mono border-l border-[#D5DEE8]">
                                                {item.contact?.phone || '—'}
                                            </td>
                                        )}

                                        {/* الفرع */}
                                        {columnVisibility.branch && (
                                            <td className="py-2 px-3 text-[#344054] border-l border-[#D5DEE8]">
                                                {item.branch?.name || item.warehouse?.name || '—'}
                                            </td>
                                        )}

                                        {/* حالة الدفع (Blue pill showing «إذن صرف») */}
                                        {columnVisibility.payment_status && (
                                            <td className="py-2 px-3 text-center border-l border-[#D5DEE8]">
                                                <span className="inline-block px-2.5 py-0.5 rounded-full bg-[#2563EB] text-white font-bold text-[10px] shadow-2xs">
                                                    {item.payment_status || 'إذن صرف'}
                                                </span>
                                            </td>
                                        )}

                                        {/* طريقة الدفع */}
                                        {columnVisibility.payment_method && (
                                            <td className="py-2 px-3 text-[#475467] border-l border-[#D5DEE8]">
                                                {item.payment_method || '—'}
                                            </td>
                                        )}

                                        {/* الإجمالي قبل الضريبة */}
                                        {columnVisibility.total_before_tax && (
                                            <td className="py-2 px-3 font-mono text-left tabular-nums text-[#344054] border-l border-[#D5DEE8]">
                                                {formatMoney(item.total_before_tax)}
                                            </td>
                                        )}

                                        {/* الإجمالي */}
                                        {columnVisibility.final_total && (
                                            <td className="py-2 px-3 font-mono font-bold text-left tabular-nums text-[#172033] border-l border-[#D5DEE8]">
                                                {canViewCost ? formatMoney(item.final_total || item.total_cost) : '—'}
                                            </td>
                                        )}

                                        {/* المدفوع */}
                                        {columnVisibility.paid_amount && (
                                            <td className="py-2 px-3 font-mono text-left tabular-nums text-[#344054] border-l border-[#D5DEE8]">
                                                {formatMoney(item.paid_amount)}
                                            </td>
                                        )}

                                        {/* بيع مستحق */}
                                        {columnVisibility.due_amount && (
                                            <td className="py-2 px-3 font-mono text-left tabular-nums text-[#344054] border-l border-[#D5DEE8]">
                                                {formatMoney(item.due_amount)}
                                            </td>
                                        )}

                                        {/* مرتجعات البيع المستحقة */}
                                        {columnVisibility.return_due_amount && (
                                            <td className="py-2 px-3 font-mono text-left tabular-nums text-[#475467] border-l border-[#D5DEE8]">
                                                {item.return_due_amount ? formatMoney(item.return_due_amount) : '—'}
                                            </td>
                                        )}

                                        {/* حالة الشحن */}
                                        {columnVisibility.shipping_status && (
                                            <td className="py-2 px-3 text-[#475467] border-l border-[#D5DEE8]">
                                                {item.shipping_status || '—'}
                                            </td>
                                        )}

                                        {/* شركة الشحن */}
                                        {columnVisibility.shipping_company && (
                                            <td className="py-2 px-3 text-[#475467] border-l border-[#D5DEE8]">
                                                {item.shipping_company || '—'}
                                            </td>
                                        )}

                                        {/* مجموع العناصر */}
                                        {columnVisibility.lines_count && (
                                            <td className="py-2 px-3 font-mono text-center tabular-nums text-[#172033] border-l border-[#D5DEE8]">
                                                {Number(item.lines_count || 1).toFixed(2)}
                                            </td>
                                        )}

                                        {/* مركز التكلفة */}
                                        {columnVisibility.cost_center && (
                                            <td className="py-2 px-3 text-[#344054] border-l border-[#D5DEE8]">
                                                {item.cost_center?.name || '—'}
                                            </td>
                                        )}

                                        {/* أضيفت بواسطة */}
                                        {columnVisibility.creator && (
                                            <td className="py-2 px-3 text-[#475467]">
                                                {item.creator?.name || 'Ultra'}
                                            </td>
                                        )}
                                    </tr>
                                ))
                            )}
                        </tbody>

                        {/* Table Footer (tfoot) matching reference screenshot */}
                        {rowsData.length > 0 && (
                            <tfoot>
                                <tr className="bg-[#EBF2FA] border-t-2 border-[#D5DEE8] text-xs font-bold text-[#172033]">
                                    {columnVisibility.actions && <td className="py-2.5 px-3 text-center border-l border-[#D5DEE8]">المجموع:</td>}
                                    {columnVisibility.date && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.adjustment_number && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.contact_name && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.contact_phone && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.branch && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.payment_status && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.payment_method && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.total_before_tax && (
                                        <td className="py-2.5 px-3 font-mono text-left tabular-nums border-l border-[#D5DEE8]">
                                            {formatMoney(sumBeforeTax)}
                                        </td>
                                    )}
                                    {columnVisibility.final_total && (
                                        <td className="py-2.5 px-3 font-mono text-left tabular-nums text-[#2167B2] font-extrabold border-l border-[#D5DEE8]">
                                            {canViewCost ? formatMoney(sumFinalTotal) : '—'}
                                        </td>
                                    )}
                                    {columnVisibility.paid_amount && (
                                        <td className="py-2.5 px-3 font-mono text-left tabular-nums border-l border-[#D5DEE8]">
                                            {formatMoney(sumPaid)}
                                        </td>
                                    )}
                                    {columnVisibility.due_amount && (
                                        <td className="py-2.5 px-3 font-mono text-left tabular-nums border-l border-[#D5DEE8]">
                                            {formatMoney(sumDue)}
                                        </td>
                                    )}
                                    {columnVisibility.return_due_amount && <td className="py-2.5 px-3 border-l border-[#D5DEE8]">—</td>}
                                    {columnVisibility.shipping_status && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.shipping_company && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.lines_count && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.cost_center && <td className="py-2.5 px-3 border-l border-[#D5DEE8]"></td>}
                                    {columnVisibility.creator && <td className="py-2.5 px-3"></td>}
                                </tr>
                            </tfoot>
                        )}
                    </table>
                </div>

                {/* Bottom Pagination matching reference */}
                <div className="p-3 border-t border-[#D5DEE8] bg-white flex items-center justify-between gap-2 flex-wrap text-xs">
                    <span className="text-[#475467] font-medium font-mono tabular-nums">
                        عرض {vouchers?.from || 0} إلى {vouchers?.to || 0} من {vouchers?.total || 0} إدخالات
                    </span>
                    {vouchers?.links && vouchers.links.length > 3 && (
                        <div className="flex items-center gap-1">
                            {vouchers.links.map((link, idx) => (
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
