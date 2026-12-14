import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportDataTable from '@/Components/Reports/ReportDataTable';

export default function CustomersNetSalesReport({ rows, filters, branches }) {
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [branchId, setBranchId] = useState(filters?.branch_id || '');

    const applyFilters = () => {
        router.get(
            '/reports/customers-net-sales',
            { date_from: dateFrom || undefined, date_to: dateTo || undefined, branch_id: branchId || undefined },
            { preserveState: true }
        );
    };

    const columns = [
        { key: 'customer_name', label: 'العميل' },
        { key: 'invoices_count', label: 'عدد الفواتير' },
        { key: 'gross_sales', label: 'إجمالي المبيعات', type: 'currency' },
        { key: 'total_returns', label: 'المرتجعات', type: 'currency' },
        { key: 'net_sales', label: 'صافي المبيعات', type: 'currency', highlightSign: true },
    ];

    return (
        <ReportsLayout title="صافي مبيعات العملاء" subtitle="إجمالي وصافي مبيعات كل عميل بعد خصم المرتجعات">
            <ReportFilters
                dateFrom={dateFrom}
                dateTo={dateTo}
                onDateFromChange={setDateFrom}
                onDateToChange={setDateTo}
                branchId={branchId}
                onBranchChange={setBranchId}
                branches={branches}
                onApply={applyFilters}
                onReset={() => router.get('/reports/customers-net-sales')}
            />
            <ReportDataTable columns={columns} rows={rows} exportFilename="customers-net-sales" />
        </ReportsLayout>
    );
}
