import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportDataTable from '@/Components/Reports/ReportDataTable';

export default function CustomerGroupsReport({ rows, filters, branches }) {
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [branchId, setBranchId] = useState(filters?.branch_id || '');

    const applyFilters = () => {
        router.get(
            '/reports/customer-groups',
            { date_from: dateFrom || undefined, date_to: dateTo || undefined, branch_id: branchId || undefined },
            { preserveState: true }
        );
    };

    const columns = [
        { key: 'group_name', label: 'مجموعة العملاء' },
        { key: 'customers_count', label: 'عدد العملاء' },
        { key: 'invoices_count', label: 'عدد الفواتير' },
        { key: 'total_sales', label: 'إجمالي المبيعات', type: 'currency' },
    ];

    const totalSales = rows.reduce((a, r) => a + Number(r.total_sales || 0), 0);

    return (
        <ReportsLayout title="تقرير مجموعات العملاء" subtitle="تحليل المبيعات حسب مجموعات العملاء">
            <ReportFilters
                dateFrom={dateFrom}
                dateTo={dateTo}
                onDateFromChange={setDateFrom}
                onDateToChange={setDateTo}
                branchId={branchId}
                onBranchChange={setBranchId}
                branches={branches}
                onApply={applyFilters}
                onReset={() => router.get('/reports/customer-groups')}
            />
            <ReportDataTable columns={columns} rows={rows} totals={{ total_sales: totalSales }} exportFilename="customer-groups" />
        </ReportsLayout>
    );
}
