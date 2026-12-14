import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportMetricCards from '@/Components/Reports/ReportMetricCards';
import ReportTabs from '@/Components/Reports/ReportTabs';
import ReportDataTable from '@/Components/Reports/ReportDataTable';

const TABS = [
    { key: 'output', label: 'ضريبة المخرجات (المبيعات)' },
    { key: 'input', label: 'ضريبة المدخلات (المشتريات)' },
    { key: 'expense', label: 'ضريبة المصاريف' },
];

export default function TaxesReport({ summary, tabs, filters, branches }) {
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [branchId, setBranchId] = useState(filters?.branch_id || '');
    const [activeTab, setActiveTab] = useState('output');

    const applyFilters = () => {
        router.get(
            '/reports/taxes',
            { date_from: dateFrom || undefined, date_to: dateTo || undefined, branch_id: branchId || undefined },
            { preserveState: true }
        );
    };

    const cards = [
        { key: 'output_tax', label: 'ضريبة المخرجات', value: summary?.output_tax },
        { key: 'input_tax', label: 'ضريبة المدخلات', value: summary?.input_tax },
        { key: 'expense_tax', label: 'ضريبة المصاريف', value: summary?.expense_tax },
        {
            key: 'net_tax',
            label: 'صافي الضريبة المستحقة',
            value: summary?.net_tax,
            tone: Number(summary?.net_tax || 0) >= 0 ? 'accent' : 'positive',
        },
    ];

    const columns = [
        { key: 'date', label: 'التاريخ' },
        { key: 'ref_no', label: 'المرجع' },
        { key: 'party_name', label: 'الجهة / البند' },
        { key: 'subtotal', label: 'المبلغ قبل الضريبة', type: 'currency' },
        { key: 'tax_amount', label: 'الضريبة', type: 'currency' },
        { key: 'total', label: 'الإجمالي', type: 'currency' },
    ];

    const activeRows = tabs?.[activeTab] || [];

    return (
        <ReportsLayout title="تقرير الضرائب" subtitle="ملخص وتفاصيل ضريبة القيمة المضافة للمدخلات والمخرجات والمصاريف">
            <ReportFilters
                dateFrom={dateFrom}
                dateTo={dateTo}
                onDateFromChange={setDateFrom}
                onDateToChange={setDateTo}
                branchId={branchId}
                onBranchChange={setBranchId}
                branches={branches}
                onApply={applyFilters}
                onReset={() => router.get('/reports/taxes')}
            />
            <ReportMetricCards cards={cards} />
            <ReportTabs tabs={TABS} activeTab={activeTab} onChange={setActiveTab} />
            <ReportDataTable columns={columns} rows={activeRows} exportFilename={`taxes-${activeTab}`} />
        </ReportsLayout>
    );
}
