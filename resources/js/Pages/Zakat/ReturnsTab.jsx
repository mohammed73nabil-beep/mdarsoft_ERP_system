import React, { useState, useMemo } from 'react';
import { router } from '@inertiajs/react';
import DataTableToolbar from '@/Components/DataTableToolbar';
import { Filter, ChevronDown, ChevronUp, Search } from 'lucide-react';

function formatMoney(val) {
    return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ر.س';
}

function ZatcaBadge({ status, error }) {
    if (status === 'accepted') {
        return <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">متزامن بنجاح</span>;
    }
    if (status === 'rejected') {
        return (
            <span title={error || 'فشلت المزامنة'} className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-red-50 text-red-700 border border-red-200 cursor-help">
                متزامن بالفشل
            </span>
        );
    }
    return <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">قيد الانتظار</span>;
}

export default function ReturnsTab({ returns, returnsSummary = {}, branches = [], filters = {}, can = {} }) {
    const [filterOpen, setFilterOpen] = useState(false);
    const [searchVal, setSearchVal] = useState(filters.search || '');

    const [columns, setColumns] = useState([
        { key: 'actions', label: 'خيار', visible: true },
        { key: 'zatca_status', label: 'حالة ZATCA', visible: true, accessor: (r) => r.zatca_status || 'قيد الانتظار' },
        { key: 'date', label: 'تاريخ', visible: true, accessor: (r) => String(r.date || '').slice(0, 10) },
        { key: 'return_number', label: 'الفاتورة رقم', visible: true, accessor: (r) => r.return_number },
        { key: 'original_sale', label: 'بيانات الفاتورة', visible: true, accessor: (r) => r.original_sale?.order_number || '—' },
        { key: 'customer', label: 'اسم العميل', visible: true, accessor: (r) => r.contact?.name || 'عميل نقدي' },
        { key: 'branch', label: 'الفرع', visible: true, accessor: (r) => r.branch?.name || '—' },
        { key: 'payment_status', label: 'حالة الدفع', visible: true, accessor: (r) => (r.payment_status === 'paid' ? 'استلم' : 'مستحق الدفع') },
        { key: 'total_amount', label: 'الإجمالي', visible: true, accessor: (r) => Number(r.total_amount || 0).toFixed(2) },
        { key: 'due_amount', label: 'دفع مستحق', visible: true, accessor: (r) => Number(r.due_amount || 0).toFixed(2) },
    ]);

    const visibleMap = useMemo(() => {
        const m = {};
        columns.forEach((c) => { m[c.key] = c.visible; });
        return m;
    }, [columns]);

    const rows = returns?.data || [];

    const applyFilters = (overrides = {}) => {
        router.get('/tax-zakat', {
            tab: 'returns',
            branch_id: filters.branch_id || '',
            zatca_status: filters.zatca_status || '',
            date_from: filters.date_from || '',
            date_to: filters.date_to || '',
            search: searchVal,
            per_page: filters.per_page || 25,
            ...overrides,
        }, { preserveState: true, preserveScroll: true });
    };

    const serverExportUrl = `/tax-zakat?tab=returns&branch_id=${filters.branch_id || ''}&zatca_status=${filters.zatca_status || ''}&date_from=${filters.date_from || ''}&date_to=${filters.date_to || ''}&search=${encodeURIComponent(searchVal)}`;

    return (
        <div className="space-y-4">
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
                    <div className="p-4 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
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

            <div className="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-b border-slate-200">
                    <h2 className="text-base font-extrabold text-slate-800">كل مرتجعات المبيعات</h2>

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

                <DataTableToolbar
                    title="كل مرتجعات المبيعات — ZATCA"
                    filename="zatca_returns"
                    columns={columns.filter((c) => c.key !== 'actions')}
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
                                {visibleMap.actions && <th className="px-3 py-3 font-bold">خيار</th>}
                                {visibleMap.zatca_status && <th className="px-3 py-3 font-bold">حالة ZATCA</th>}
                                {visibleMap.date && <th className="px-3 py-3 font-bold">تاريخ</th>}
                                {visibleMap.return_number && <th className="px-3 py-3 font-bold">الفاتورة رقم</th>}
                                {visibleMap.original_sale && <th className="px-3 py-3 font-bold">بيانات الفاتورة</th>}
                                {visibleMap.customer && <th className="px-3 py-3 font-bold">اسم العميل</th>}
                                {visibleMap.branch && <th className="px-3 py-3 font-bold">الفرع</th>}
                                {visibleMap.payment_status && <th className="px-3 py-3 font-bold">حالة الدفع</th>}
                                {visibleMap.total_amount && <th className="px-3 py-3 font-bold">الإجمالي</th>}
                                {visibleMap.due_amount && <th className="px-3 py-3 font-bold">دفع مستحق</th>}
                            </tr>
                        </thead>

                        <tbody className="divide-y divide-slate-100">
                            {rows.length === 0 ? (
                                <tr>
                                    <td colSpan={10} className="px-4 py-8 text-center text-slate-500 font-semibold">
                                        لا توجد بيانات متاحة في الجدول
                                    </td>
                                </tr>
                            ) : (
                                rows.map((ret) => (
                                    <tr key={ret.id} className="hover:bg-slate-50/80 transition">
                                        {visibleMap.actions && (
                                            <td className="px-3 py-2.5">
                                                {can.sync && ret.zatca_status !== 'accepted' ? (
                                                    <button
                                                        type="button"
                                                        onClick={() => router.post(`/tax-zakat/returns/${ret.id}/sync`, {}, { preserveScroll: true })}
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
                                                <ZatcaBadge status={ret.zatca_status} error={ret.zatca_error} />
                                            </td>
                                        )}
                                        {visibleMap.date && <td className="px-3 py-2.5 font-mono text-slate-700">{String(ret.date || '').slice(0, 10)}</td>}
                                        {visibleMap.return_number && <td className="px-3 py-2.5 font-mono font-bold text-slate-900">{ret.return_number}</td>}
                                        {visibleMap.original_sale && <td className="px-3 py-2.5 font-mono text-slate-600">{ret.original_sale?.order_number || '—'}</td>}
                                        {visibleMap.customer && <td className="px-3 py-2.5 text-slate-800">{ret.contact?.name || 'عميل نقدي'}</td>}
                                        {visibleMap.branch && <td className="px-3 py-2.5 text-slate-700">{ret.branch?.name || '—'}</td>}
                                        {visibleMap.payment_status && (
                                            <td className="px-3 py-2.5">
                                                {ret.payment_status === 'paid' ? (
                                                    <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">استلم</span>
                                                ) : (
                                                    <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">مستحق الدفع</span>
                                                )}
                                            </td>
                                        )}
                                        {visibleMap.total_amount && <td className="px-3 py-2.5 font-mono font-bold text-slate-900">{formatMoney(ret.total_amount)}</td>}
                                        {visibleMap.due_amount && <td className="px-3 py-2.5 font-mono">{formatMoney(ret.due_amount)}</td>}
                                    </tr>
                                ))
                            )}
                        </tbody>

                        <tfoot>
                            <tr className="bg-slate-100/90 border-t-2 border-slate-200 font-extrabold text-slate-800">
                                <td colSpan={7} className="px-3 py-3">المجموع:</td>
                                <td className="px-3 py-3 text-[11px]">
                                    <div>مستحق الدفع - {returnsSummary.due_count || 0}</div>
                                    <div>استلم - {returnsSummary.received_count || 0}</div>
                                </td>
                                <td className="px-3 py-3 font-mono">{formatMoney(returnsSummary.total_amount)}</td>
                                <td className="px-3 py-3 font-mono">{formatMoney(returnsSummary.due_amount)}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-slate-200 text-xs text-slate-600">
                    <div>عرض {returns?.from || 0} إلى {returns?.to || 0} من {returns?.total || 0} إدخالات</div>
                    <div className="flex items-center gap-1">
                        {(returns?.links || []).map((link, idx) => (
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
