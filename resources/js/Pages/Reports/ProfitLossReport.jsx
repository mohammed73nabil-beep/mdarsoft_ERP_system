import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportMetricCards from '@/Components/Reports/ReportMetricCards';
import ReportTabs from '@/Components/Reports/ReportTabs';
import ReportDataTable from '@/Components/Reports/ReportDataTable';

const TABS = [
    { key: 'products', label: 'الربح من المنتجات' },
    { key: 'categories', label: 'الربح حسب الفئات' },
    { key: 'brands', label: 'الربح من العلامات التجارية' },
    { key: 'branches', label: 'الربح حسب الفروع' },
    { key: 'invoices', label: 'الربح عن طريق الفاتورة' },
    { key: 'dates', label: 'الربح حسب التاريخ' },
    { key: 'customers', label: 'الربح من قبل العملاء' },
    { key: 'days', label: 'الربح بعد يوم' },
];

export default function ProfitLossReport({ summary, tabs, filters, branches }) {
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [branchId, setBranchId] = useState(filters?.branch_id || '');
    const [activeTab, setActiveTab] = useState('products');

    const applyFilters = () => {
        router.get(
            '/reports/profit-loss',
            {
                date_from: dateFrom || undefined,
                date_to: dateTo || undefined,
                branch_id: branchId || undefined,
            },
            { preserveState: true }
        );
    };

    const resetFilters = () => {
        setDateFrom('');
        setDateTo('');
        setBranchId('');
        router.get('/reports/profit-loss');
    };

    const cards = [
        { key: 'total_sale', label: 'إجمالي المبيعات (غير شامل الضريبة)', value: summary?.total_sale },
        { key: 'total_purchase', label: 'إجمالي المشتريات (غير شامل الضريبة)', value: summary?.total_purchase },
        { key: 'total_expense', label: 'مجموع المصاريف', value: summary?.total_expense, tone: 'negative' },
        {
            key: 'gross_profit',
            label: 'إجمالي الربح',
            value: summary?.gross_profit,
            tone: Number(summary?.gross_profit || 0) >= 0 ? 'positive' : 'negative',
        },
        {
            key: 'net_profit',
            label: 'صافي الربح',
            value: summary?.net_profit,
            tone: Number(summary?.net_profit || 0) >= 0 ? 'positive' : 'negative',
        },
        { key: 'total_sale_return', label: 'إجمالي مرتجع المبيعات', value: summary?.total_sale_return },
        { key: 'total_damaged', label: 'إجمالي المخزون التالف', value: summary?.total_damaged },
        { key: 'cogs', label: 'تكلفة البضاعة المباعة (COGS)', value: summary?.cogs },
    ];

    const activeRows = tabs?.[activeTab] || [];
    const activeTabLabel = TABS.find((t) => t.key === activeTab)?.label || 'البند';

    const columns = [
        { key: 'label', label: activeTabLabel },
        { key: 'gross_profit', label: 'إجمالي الربح', type: 'currency', highlightSign: true },
    ];

    const totalProfit = activeRows.reduce((acc, r) => acc + Number(r.gross_profit || 0), 0);

    return (
        <ReportsLayout title="تقرير الربح / الخسارة" subtitle="تحليل الأرباح والخسائر عبر 8 أبعاد تشغيلية">
            <ReportFilters
                dateFrom={dateFrom}
                dateTo={dateTo}
                onDateFromChange={setDateFrom}
                onDateToChange={setDateTo}
                branchId={branchId}
                onBranchChange={setBranchId}
                branches={branches}
                onApply={applyFilters}
                onReset={resetFilters}
            />

            <ReportMetricCards cards={cards} />

            <ReportTabs tabs={TABS} activeTab={activeTab} onChange={setActiveTab} />

            <ReportDataTable
                columns={columns}
                rows={activeRows}
                totals={{ gross_profit: totalProfit }}
                exportFilename={`profit-loss-${activeTab}`}
            />
        </ReportsLayout>
    );
}
