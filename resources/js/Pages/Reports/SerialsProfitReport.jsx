import React, { useMemo, useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportDataTable from '@/Components/Reports/ReportDataTable';

export default function SerialsProfitReport({
    rows = [],
    daily_summary = [],
    summary = {},
    filters = {},
    branches = [],
    warehouses = [],
}) {
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [branchId, setBranchId] = useState(filters?.branch_id || '');
    const [warehouseId, setWarehouseId] = useState(filters?.warehouse_id || '');
    const [search, setSearch] = useState(filters?.search || '');
    const [activeTab, setActiveTab] = useState('daily');

    const filteredWarehouses = useMemo(() => {
        if (!branchId) return warehouses;
        return warehouses.filter((w) => String(w.branch_id) === String(branchId));
    }, [warehouses, branchId]);

    const applyFilters = () => {
        router.get(
            '/reports/serials-profit',
            {
                date_from: dateFrom || undefined,
                date_to: dateTo || undefined,
                branch_id: branchId || undefined,
                warehouse_id: warehouseId || undefined,
                search: search.trim() || undefined,
            },
            { preserveState: true }
        );
    };

    const formatNum = (val) => {
        if (val === null || val === undefined) return '—';
        return Number(val).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    const detailColumns = [
        { key: 'serial_number', label: 'السريال' },
        { key: 'imei_1', label: 'IMEI 1' },
        { key: 'product_name', label: 'المنتج' },
        { key: 'order_number', label: 'رقم الفاتورة' },
        { key: 'order_date', label: 'التاريخ' },
        { key: 'net_sale_price', label: 'صافي سعر البيع', type: 'currency' },
        { key: 'cost_price', label: 'التكلفة', type: 'currency' },
        { key: 'profit', label: 'صافي الربح', type: 'currency', highlightSign: true },
    ];

    const dailyColumns = [
        { key: 'date', label: 'التاريخ' },
        { key: 'devices_count', label: 'عدد الأجهزة المباعة' },
        { key: 'total_net_sales', label: 'إجمالي صافي البيع', type: 'currency' },
        { key: 'total_cost', label: 'إجمالي التكلفة', type: 'currency' },
        { key: 'total_profit', label: 'صافي الربح اليومي', type: 'currency', highlightSign: true },
        { key: 'profit_margin', label: 'هامش الربح %' },
    ];

    const dailyRows = useMemo(
        () =>
            daily_summary.map((d) => ({
                ...d,
                profit_margin:
                    d.profit_margin === null || d.profit_margin === undefined
                        ? '—'
                        : `${Number(d.profit_margin).toFixed(2)}%`,
            })),
        [daily_summary]
    );

    return (
        <ReportsLayout title="تقرير أرباح السيريالات" subtitle="ربحية الأجهزة المباعة حسب الرقم التسلسلي / IMEI والتجميع اليومي">
            <ReportFilters
                dateFrom={dateFrom}
                dateTo={dateTo}
                onDateFromChange={setDateFrom}
                onDateToChange={setDateTo}
                branchId={branchId}
                onBranchChange={(val) => {
                    setBranchId(val);
                    setWarehouseId('');
                }}
                branches={branches}
                onApply={applyFilters}
                onReset={() => router.get('/reports/serials-profit')}
            >
                {warehouses.length > 0 && (
                    <div>
                        <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">المستودع</label>
                        <select
                            value={warehouseId}
                            onChange={(e) => setWarehouseId(e.target.value)}
                            className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A] bg-white focus:outline-none focus:border-[#FF6A00]"
                        >
                            <option value="">كل المستودعات</option>
                            {filteredWarehouses.map((w) => (
                                <option key={w.id} value={w.id}>
                                    {w.name}
                                </option>
                            ))}
                        </select>
                    </div>
                )}

                <div>
                    <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">بحث (السريال / IMEI)</label>
                    <input
                        type="text"
                        dir="ltr"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Serial أو IMEI..."
                        className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A] bg-white focus:outline-none focus:border-[#FF6A00]"
                    />
                </div>
            </ReportFilters>

            {/* Summary KPI Cards */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 my-4" dir="rtl">
                <div className="bg-white border border-[#D5DEE8] rounded-xl p-4">
                    <div className="text-xs font-semibold text-slate-500">الأجهزة المباعة</div>
                    <div className="text-xl font-black text-[#0B1F3A] mt-1 font-mono">
                        {Number(summary?.devices_count ?? rows.length)}
                    </div>
                </div>
                <div className="bg-white border border-[#D5DEE8] rounded-xl p-4">
                    <div className="text-xs font-semibold text-slate-500">إجمالي صافي البيع</div>
                    <div className="text-xl font-black text-[#0B1F3A] mt-1 font-mono">
                        {formatNum(summary?.total_net_sales ?? 0)}
                    </div>
                </div>
                <div className="bg-white border border-[#D5DEE8] rounded-xl p-4">
                    <div className="text-xs font-semibold text-slate-500">إجمالي التكلفة</div>
                    <div className="text-xl font-black text-slate-700 mt-1 font-mono">
                        {formatNum(summary?.total_cost)}
                    </div>
                </div>
                <div className="bg-white border border-[#D5DEE8] rounded-xl p-4">
                    <div className="text-xs font-semibold text-slate-500">
                        صافي الربح
                        {summary?.profit_margin !== null && summary?.profit_margin !== undefined && (
                            <span className="mr-2 text-[11px] font-mono text-emerald-700">
                                ({Number(summary.profit_margin).toFixed(2)}%)
                            </span>
                        )}
                    </div>
                    <div
                        className={`text-xl font-black mt-1 font-mono ${
                            Number(summary?.total_profit ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-700'
                        }`}
                    >
                        {formatNum(summary?.total_profit)}
                    </div>
                </div>
            </div>

            {/* Tabs: Daily Summary vs Detailed Serials */}
            <div className="flex items-center gap-2 mb-3 print:hidden" dir="rtl">
                <button
                    type="button"
                    onClick={() => setActiveTab('daily')}
                    className={`px-4 py-2 rounded-lg text-sm font-bold transition cursor-pointer ${
                        activeTab === 'daily'
                            ? 'bg-[#0B1F3A] text-white'
                            : 'bg-white border border-[#D5DEE8] text-[#0B1F3A] hover:bg-slate-50'
                    }`}
                >
                    التجميع اليومي للأرباح ({dailyRows.length})
                </button>
                <button
                    type="button"
                    onClick={() => setActiveTab('details')}
                    className={`px-4 py-2 rounded-lg text-sm font-bold transition cursor-pointer ${
                        activeTab === 'details'
                            ? 'bg-[#0B1F3A] text-white'
                            : 'bg-white border border-[#D5DEE8] text-[#0B1F3A] hover:bg-slate-50'
                    }`}
                >
                    تفاصيل الأجهزة ({rows.length})
                </button>
            </div>

            {activeTab === 'daily' ? (
                <ReportDataTable
                    columns={dailyColumns}
                    rows={dailyRows}
                    exportFilename="serials-profit-daily"
                />
            ) : (
                <ReportDataTable
                    columns={detailColumns}
                    rows={rows}
                    exportFilename="serials-profit-details"
                />
            )}
        </ReportsLayout>
    );
}
