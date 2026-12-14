import React, { useState, useMemo } from 'react';
import { router } from '@inertiajs/react';
import DataTableToolbar from '@/Components/DataTableToolbar';
import {
    Filter,
    ChevronDown,
    ChevronUp,
    Search,
    RefreshCw,
    ArrowUpDown,
} from 'lucide-react';

function formatMoney(val) {
    return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ر.س';
}

function ZatcaBadge({ status, error }) {
    if (status === 'accepted') {
        return (
            <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                متزامن بنجاح
            </span>
        );
    }
    if (status === 'rejected') {
        return (
            <span
                title={error || 'فشلت المزامنة'}
                className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-red-50 text-red-700 border border-red-200 cursor-help"
            >
                متزامن بالفشل
            </span>
        );
    }
    return (
        <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
            قيد الانتظار
        </span>
    );
}

function PaymentBadge({ status }) {
    const map = {
        paid: { label: 'مدفوع', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
        partial: { label: 'جزئي', cls: 'bg-cyan-50 text-cyan-700 border-cyan-200' },
        unpaid: { label: 'مستحق الدفع', cls: 'bg-amber-50 text-amber-700 border-amber-200' },
    };
    const item = map[status] || map.unpaid;
    return <span className={`px-2.5 py-0.5 rounded-full text-[11px] font-bold border ${item.cls}`}>{item.label}</span>;
}

export default function SalesTab({ sales, branches = [], filters = {}, can = {} }) {
    const [filterOpen, setFilterOpen] = useState(
        Boolean(filters.branch_id || filters.zatca_status || filters.payment_status || filters.date_from || filters.date_to)
    );
    const [selectedIds, setSelectedIds] = useState([]);
    const [searchVal, setSearchVal] = useState(filters.search || '');

    const [columns, setColumns] = useState([
        { key: 'checkbox', label: 'تحديد', visible: true },
        { key: 'actions', label: 'خيار', visible: true },
        { key: 'zatca_status', label: 'حالة ZATCA', visible: true, accessor: (r) => r.zatca_status || 'قيد الانتظار' },
        { key: 'date', label: 'تاريخ', visible: true, accessor: (r) => String(r.date || '').slice(0, 10) },
        { key: 'order_number', label: 'الفاتورة رقم', visible: true, accessor: (r) => r.order_number },
        { key: 'customer', label: 'اسم العميل', visible: true, accessor: (r) => r.contact?.name || 'عميل نقدي' },
        { key: 'phone', label: 'رقم الاتصال', visible: true, accessor: (r) => r.contact?.phone || '—' },
        { key: 'branch', label: 'الفرع', visible: true, accessor: (r) => r.branch?.name || '—' },
        { key: 'payment_status', label: 'حالة الدفع', visible: true, accessor: (r) => r.payment_status },
        { key: 'due_amount', label: 'بيع مستحق', visible: true, accessor: (r) => Number(r.due_amount || 0).toFixed(2) },
        { key: 'paid_amount', label: 'المدفوع', visible: true, accessor: (r) => Number(r.paid_amount || 0).toFixed(2) },
        { key: 'total_amount', label: 'الإجمالي', visible: true, accessor: (r) => Number(r.total_amount || 0).toFixed(2) },
        { key: 'return_due', label: 'مرتجعات البيع المستحقة', visible: true, accessor: (r) => Number(r.return_due_amount || 0).toFixed(2) },
        { key: 'shipping_status', label: 'حالة الشحن', visible: true, accessor: (r) => r.shipments?.[0]?.status || '—' },
        { key: 'total_items', label: 'مجموع العناصر', visible: true, accessor: (r) => Number(r.total_items || 0).toFixed(2) },
        { key: 'created_by', label: 'أضيفت بواسطة', visible: true, accessor: (r) => r.user?.name || '—' },
        { key: 'notes', label: 'ملاحظة البيع', visible: true, accessor: (r) => r.notes || '' },
        { key: 'staff_notes', label: 'ملاحظة الموظفين', visible: true, accessor: (r) => r.staff_notes || '' },
        { key: 'shipping_details', label: 'تفاصيل الشحن', visible: true, accessor: (r) => r.shipping_address || '' },
    ]);

    const visibleMap = useMemo(() => {
        const m = {};
        columns.forEach((c) => { m[c.key] = c.visible; });
        return m;
    }, [columns]);

    const rows = sales?.data || [];

    const applyFilters = (overrides = {}) => {
        router.get('/tax-zakat', {
            tab: 'sales',
            branch_id: filters.branch_id || '',
            zatca_status: filters.zatca_status || '',
            payment_status: filters.payment_status || '',
            date_from: filters.date_from || '',
            date_to: filters.date_to || '',
            search: searchVal,
            sort_by: filters.sort_by || 'date',
            sort_dir: filters.sort_dir || 'desc',
            per_page: filters.per_page || 25,
            ...overrides,
        }, { preserveState: true, preserveScroll: true });
    };

    const toggleSort = (field) => {
        const nextDir = filters.sort_by === field && filters.sort_dir === 'asc' ? 'desc' : 'asc';
        applyFilters({ sort_by: field, sort_dir: nextDir });
    };

    const toggleAll = (checked) => {
        setSelectedIds(checked ? rows.map((r) => r.id) : []);
    };

    const toggleOne = (id) => {
        setSelectedIds((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
    };

    const handleBulkSync = () => {
        if (selectedIds.length === 0) return;
        router.post('/tax-zakat/sales/bulk-sync', { invoice_ids: selectedIds }, {
            preserveScroll: true,
            onSuccess: () => setSelectedIds([]),
        });
    };

    const handleSingleSync = (id) => {
        router.post(`/tax-zakat/sales/${id}/sync`, {}, { preserveScroll: true });
    };

    const serverExportUrl = `/tax-zakat?tab=sales&branch_id=${filters.branch_id || ''}&zatca_status=${filters.zatca_status || ''}&payment_status=${filters.payment_status || ''}&date_from=${filters.date_from || ''}&date_to=${filters.date_to || ''}&search=${encodeURIComponent(searchVal)}`;

    return (
        <div className="space-y-4">
            {/* التصفية */}
            <div className="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                <button
                    type="button"
                    onClick={() => setFilterOpen((v) => !v)}
                    className="w-full flex items-center justify-between px-4 py-3 bg-slate-50/70 hover:bg-slate-100/70 transition text-right"
                >
                    <div className="flex items-center gap-2 font-bold text-slate-700 text-xs">
                        <Filter className="w-4 h-4" style={{ color: 'var(--color-action)' }} />
                        <span>التصفية</span>
                    </div>
                    {filterOpen ? <ChevronUp className="w-4 h-4 text-slate-500" /> : <ChevronDown className="w-4 h-4 text-slate-500" />}
                </button>

                {filterOpen && (
                    <div className="p-4 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
                        <div>
                            <label className="block font-bold text-slate-600 mb-1">الفرع</label>
                            <select
                                value={filters.branch_id || ''}
                                onChange={(e) => applyFilters({ branch_id: e.target.value })}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 bg-white"
                            >
                                <option value="">الكل</option>
                                {branches.map((b) => <option key={b.id} value={b.id}>{b.name}</option>)}
                            </select>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-600 mb-1">حالة ZATCA</label>
                            <select
                                value={filters.zatca_status || ''}
                                onChange={(e) => applyFilters({ zatca_status: e.target.value })}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 bg-white"
                            >
                                <option value="">الكل</option>
                                <option value="pending">قيد الانتظار</option>
                                <option value="accepted">متزامن بنجاح</option>
                                <option value="rejected">متزامن بالفشل</option>
                            </select>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-600 mb-1">حالة الدفع</label>
                            <select
                                value={filters.payment_status || ''}
                                onChange={(e) => applyFilters({ payment_status: e.target.value })}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 bg-white"
                            >
                                <option value="">الكل</option>
                                <option value="paid">مدفوع</option>
                                <option value="partial">جزئي</option>
                                <option value="unpaid">مستحق الدفع</option>
                            </select>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-600 mb-1">من تاريخ</label>
                            <input
                                type="date"
                                value={filters.date_from || ''}
                                onChange={(e) => applyFilters({ date_from: e.target.value })}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 bg-white"
                            />
                        </div>

                        <div>
                            <label className="block font-bold text-slate-600 mb-1">إلى تاريخ</label>
                            <input
                                type="date"
                                value={filters.date_to || ''}
                                onChange={(e) => applyFilters({ date_to: e.target.value })}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 bg-white"
                            />
                        </div>
                    </div>
                )}
            </div>

            {/* جدول كل المبيعات */}
            <div className="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-b border-slate-200">
                    <h2 className="text-base font-extrabold text-slate-800">كل المبيعات</h2>

                    <div className="flex items-center gap-2 flex-wrap">
                        {can.sync && (
                            <button
                                type="button"
                                disabled={selectedIds.length === 0}
                                onClick={handleBulkSync}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-white font-bold text-xs shadow-2xs disabled:opacity-50 transition"
                                style={{ background: 'var(--color-action)' }}
                            >
                                <RefreshCw className="w-3.5 h-3.5" />
                                <span>مزامنة الفواتير المحددة ({selectedIds.length})</span>
                            </button>
                        )}

                        <div className="relative">
                            <Search className="w-3.5 h-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2" />
                            <input
                                type="text"
                                value={searchVal}
                                onChange={(e) => setSearchVal(e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && applyFilters({ search: e.currentTarget.value })}
                                placeholder="بحث ..."
                                className="pr-8 pl-3 py-1.5 rounded-xl border border-slate-200 text-xs w-48 focus:outline-none focus:ring-1"
                            />
                        </div>
                    </div>
                </div>

                <DataTableToolbar
                    title="كل المبيعات — ZATCA"
                    filename="zatca_sales"
                    columns={columns.filter((c) => !['checkbox', 'actions'].includes(c.key))}
                    onToggleColumn={(key) => setColumns((prev) => prev.map((c) => (c.key === key ? { ...c, visible: !c.visible } : c)))}
                    rows={rows}
                    perPage={Number(filters.per_page || 25)}
                    onPerPageChange={(n) => applyFilters({ per_page: n })}
                    serverExportUrl={serverExportUrl}
                />

                <div className="overflow-x-auto">
                    <table className="w-full text-right border-collapse whitespace-nowrap text-xs">
                        <thead>
                            <tr style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}>
                                {visibleMap.checkbox && (
                                    <th className="px-3 py-3">
                                        <input
                                            type="checkbox"
                                            checked={rows.length > 0 && selectedIds.length === rows.length}
                                            onChange={(e) => toggleAll(e.target.checked)}
                                            className="rounded border-slate-300"
                                        />
                                    </th>
                                )}
                                {visibleMap.actions && <th className="px-3 py-3 font-bold">خيار</th>}
                                {visibleMap.zatca_status && <th className="px-3 py-3 font-bold">حالة ZATCA</th>}
                                {visibleMap.date && (
                                    <th className="px-3 py-3 font-bold cursor-pointer" onClick={() => toggleSort('date')}>
                                        <span className="inline-flex items-center gap-1">تاريخ <ArrowUpDown className="w-3 h-3 opacity-75" /></span>
                                    </th>
                                )}
                                {visibleMap.order_number && (
                                    <th className="px-3 py-3 font-bold cursor-pointer" onClick={() => toggleSort('order_number')}>
                                        <span className="inline-flex items-center gap-1">الفاتورة رقم <ArrowUpDown className="w-3 h-3 opacity-75" /></span>
                                    </th>
                                )}
                                {visibleMap.customer && <th className="px-3 py-3 font-bold">اسم العميل</th>}
                                {visibleMap.phone && <th className="px-3 py-3 font-bold">رقم الاتصال</th>}
                                {visibleMap.branch && <th className="px-3 py-3 font-bold">الفرع</th>}
                                {visibleMap.payment_status && <th className="px-3 py-3 font-bold">حالة الدفع</th>}
                                {visibleMap.due_amount && <th className="px-3 py-3 font-bold">بيع مستحق</th>}
                                {visibleMap.paid_amount && <th className="px-3 py-3 font-bold">المدفوع</th>}
                                {visibleMap.total_amount && (
                                    <th className="px-3 py-3 font-bold cursor-pointer" onClick={() => toggleSort('total_amount')}>
                                        <span className="inline-flex items-center gap-1">الإجمالي <ArrowUpDown className="w-3 h-3 opacity-75" /></span>
                                    </th>
                                )}
                                {visibleMap.return_due && <th className="px-3 py-3 font-bold">مرتجعات البيع المستحقة</th>}
                                {visibleMap.shipping_status && <th className="px-3 py-3 font-bold">حالة الشحن</th>}
                                {visibleMap.total_items && <th className="px-3 py-3 font-bold">مجموع العناصر</th>}
                                {visibleMap.created_by && <th className="px-3 py-3 font-bold">أضيفت بواسطة</th>}
                                {visibleMap.notes && <th className="px-3 py-3 font-bold">ملاحظة البيع</th>}
                                {visibleMap.staff_notes && <th className="px-3 py-3 font-bold">ملاحظة الموظفين</th>}
                                {visibleMap.shipping_details && <th className="px-3 py-3 font-bold">تفاصيل الشحن</th>}
                            </tr>
                        </thead>

                        <tbody className="divide-y divide-slate-100">
                            {rows.length === 0 ? (
                                <tr>
                                    <td colSpan={19} className="px-4 py-8 text-center text-slate-500 font-semibold">
                                        لا توجد بيانات متاحة في الجدول
                                    </td>
                                </tr>
                            ) : (
                                rows.map((inv) => (
                                    <tr key={inv.id} className="hover:bg-slate-50/80 transition">
                                        {visibleMap.checkbox && (
                                            <td className="px-3 py-2.5">
                                                <input
                                                    type="checkbox"
                                                    checked={selectedIds.includes(inv.id)}
                                                    onChange={() => toggleOne(inv.id)}
                                                    className="rounded border-slate-300"
                                                />
                                            </td>
                                        )}
                                        {visibleMap.actions && (
                                            <td className="px-3 py-2.5">
                                                {can.sync && inv.zatca_status !== 'accepted' ? (
                                                    <button
                                                        type="button"
                                                        onClick={() => handleSingleSync(inv.id)}
                                                        className="px-3 py-1 rounded-lg border border-blue-200 text-blue-700 hover:bg-blue-50 font-bold text-xs"
                                                    >
                                                        مزامنة
                                                    </button>
                                                ) : (
                                                    <span className="text-slate-400 text-[11px]">—</span>
                                                )}
                                            </td>
                                        )}
                                        {visibleMap.zatca_status && (
                                            <td className="px-3 py-2.5">
                                                <ZatcaBadge status={inv.zatca_status} error={inv.zatca_error} />
                                            </td>
                                        )}
                                        {visibleMap.date && <td className="px-3 py-2.5 font-mono text-slate-700">{String(inv.date || '').slice(0, 10)}</td>}
                                        {visibleMap.order_number && <td className="px-3 py-2.5 font-mono font-bold text-slate-900">{inv.order_number}</td>}
                                        {visibleMap.customer && <td className="px-3 py-2.5 text-slate-800">{inv.contact?.name || 'عميل نقدي'}</td>}
                                        {visibleMap.phone && <td className="px-3 py-2.5 font-mono text-slate-600">{inv.contact?.phone || '—'}</td>}
                                        {visibleMap.branch && <td className="px-3 py-2.5 text-slate-700">{inv.branch?.name || '—'}</td>}
                                        {visibleMap.payment_status && <td className="px-3 py-2.5"><PaymentBadge status={inv.payment_status} /></td>}
                                        {visibleMap.due_amount && <td className="px-3 py-2.5 font-mono">{formatMoney(inv.due_amount)}</td>}
                                        {visibleMap.paid_amount && <td className="px-3 py-2.5 font-mono">{formatMoney(inv.paid_amount)}</td>}
                                        {visibleMap.total_amount && <td className="px-3 py-2.5 font-mono font-bold text-slate-900">{formatMoney(inv.total_amount)}</td>}
                                        {visibleMap.return_due && <td className="px-3 py-2.5 font-mono">{formatMoney(inv.return_due_amount)}</td>}
                                        {visibleMap.shipping_status && <td className="px-3 py-2.5 text-slate-500">{inv.shipments?.[0]?.status || '—'}</td>}
                                        {visibleMap.total_items && <td className="px-3 py-2.5 font-mono">{Number(inv.total_items || 0).toFixed(2)}</td>}
                                        {visibleMap.created_by && <td className="px-3 py-2.5 text-slate-700">{inv.user?.name || '—'}</td>}
                                        {visibleMap.notes && <td className="px-3 py-2.5 text-slate-600 max-w-xs truncate">{inv.notes || ''}</td>}
                                        {visibleMap.staff_notes && <td className="px-3 py-2.5 text-slate-600 max-w-xs truncate">{inv.staff_notes || ''}</td>}
                                        {visibleMap.shipping_details && <td className="px-3 py-2.5 text-slate-600 max-w-xs truncate">{inv.shipping_address || ''}</td>}
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-slate-200 text-xs text-slate-600">
                    <div>عرض {sales?.from || 0} إلى {sales?.to || 0} من {sales?.total || 0} إدخالات</div>
                    <div className="flex items-center gap-1">
                        {(sales?.links || []).map((link, idx) => (
                            <button
                                key={idx}
                                type="button"
                                disabled={!link.url}
                                onClick={() => link.url && router.visit(link.url, { preserveState: true, preserveScroll: true })}
                                className={`px-3 py-1.5 rounded-lg border text-xs font-bold transition ${
                                    link.active ? 'text-white border-transparent' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50 disabled:opacity-40'
                                }`}
                                style={link.active ? { background: 'var(--color-action)' } : undefined}
                                dangerouslySetInnerHTML={{
                                    __html: link.label.replace('&laquo; Previous', 'السابق').replace('Next &raquo;', 'التالي').replace('Previous', 'السابق').replace('Next', 'التالي'),
                                }}
                            />
                        ))}
                    </div>
                </div>
            </div>
        </div>
    );
}
