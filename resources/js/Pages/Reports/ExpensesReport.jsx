import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportMetricCards from '@/Components/Reports/ReportMetricCards';
import ReportChart from '@/Components/Reports/ReportChart';
import ReportDataTable from '@/Components/Reports/ReportDataTable';

export default function ExpensesReport({ summary, chart, rows, filters, branches }) {
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [branchId, setBranchId] = useState(filters?.branch_id || '');

    const applyFilters = () => {
        router.get(
            '/reports/expenses',
            { date_from: dateFrom || undefined, date_to: dateTo || undefined, branch_id: branchId || undefined },
            { preserveState: true }
        );
    };

    const cards = [
        { key: 'total_expenses', label: 'إجمالي المصاريف', value: summary?.total_expenses, tone: 'negative' },
        { key: 'count', label: 'عدد السندات', value: summary?.count ?? 0, isCurrency: false },
    ];

    const columns = [
        { key: 'expense_date', label: 'التاريخ' },
        { key: 'reference_no', label: 'المرجع' },
        { key: 'category', label: 'فئة المصروف' },
        { key: 'branch', label: 'الفرع' },
        { key: 'total_amount', label: 'المبلغ', type: 'currency' },
        { key: 'notes', label: 'ملاحظات' },
    ];

    return (
        <ReportsLayout title="تقرير المصاريف" subtitle="تحليل المصاريف حسب الفئة والفترة الزمنية">
            <ReportFilters
                dateFrom={dateFrom}
                dateTo={dateTo}
                onDateFromChange={setDateFrom}
                onDateToChange={setDateTo}
                branchId={branchId}
                onBranchChange={setBranchId}
                branches={branches}
                onApply={applyFilters}
                onReset={() => router.get('/reports/expenses')}
            />
            <ReportMetricCards cards={cards} />
            <ReportChart title="توزيع المصاريف حسب الفئة" items={chart || []} />
            <ReportDataTable columns={columns} rows={rows} exportFilename="expenses-report" />
        </ReportsLayout>
    );
}
