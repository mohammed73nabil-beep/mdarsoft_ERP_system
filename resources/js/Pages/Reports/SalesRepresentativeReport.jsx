import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportMetricCards from '@/Components/Reports/ReportMetricCards';
import ReportTabs from '@/Components/Reports/ReportTabs';
import ReportDataTable from '@/Components/Reports/ReportDataTable';

const TABS = [
    { key: 'sales', label: 'المبيعات' },
    { key: 'expenses', label: 'المصاريف' },
    { key: 'collections', label: 'التحصيلات' },
    { key: 'commissions', label: 'العمولات' },
];

export default function SalesRepresentativeReport({ representatives, summary, tabs, filters, branches }) {
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [branchId, setBranchId] = useState(filters?.branch_id || '');
    const [repId, setRepId] = useState(filters?.representative_id || '');
    const [activeTab, setActiveTab] = useState('sales');

    const applyFilters = () => {
        router.get(
            '/reports/sales-representative',
            {
                date_from: dateFrom || undefined,
                date_to: dateTo || undefined,
                branch_id: branchId || undefined,
                representative_id: repId || undefined,
            },
            { preserveState: true }
        );
    };

    const cards = [
        { key: 'total_sales', label: 'إجمالي المبيعات', value: summary?.total_sales },
        { key: 'invoices_count', label: 'عدد الفواتير', value: summary?.invoices_count ?? 0, isCurrency: false },
        { key: 'total_expenses', label: 'المصاريف', value: summary?.total_expenses },
        { key: 'total_commission', label: 'العمولات', value: summary?.total_commission, tone: 'accent' },
    ];

    const columns = [
        { key: 'date', label: 'التاريخ' },
        { key: 'ref_no', label: 'المرجع' },
        { key: 'rep_name', label: 'المندوب' },
        { key: 'customer', label: 'العميل' },
        { key: 'total_amount', label: 'المبلغ', type: 'currency' },
    ];

    return (
        <ReportsLayout title="تقرير مندوب المبيعات الشامل" subtitle="متابعة مبيعات ومصاريف وتحصيلات وعمولات المندوبين">
            <ReportFilters
                dateFrom={dateFrom}
                dateTo={dateTo}
                onDateFromChange={setDateFrom}
                onDateToChange={setDateTo}
                branchId={branchId}
                onBranchChange={setBranchId}
                branches={branches}
                onApply={applyFilters}
                onReset={() => router.get('/reports/sales-representative')}
            >
                <div>
                    <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">المندوب</label>
                    <select
                        value={repId}
                        onChange={(e) => setRepId(e.target.value)}
                        className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A] bg-white"
                    >
                        <option value="">كل المندوبين</option>
                        {(representatives || []).map((r) => (
                            <option key={r.id} value={r.id}>
                                {r.name}
                            </option>
                        ))}
                    </select>
                </div>
            </ReportFilters>
            <ReportMetricCards cards={cards} />
            <ReportTabs tabs={TABS} activeTab={activeTab} onChange={setActiveTab} />
            <ReportDataTable columns={columns} rows={tabs?.[activeTab] || []} exportFilename={`sales-rep-${activeTab}`} />
        </ReportsLayout>
    );
}
