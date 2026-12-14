import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportDataTable from '@/Components/Reports/ReportDataTable';

export default function NetSalesReturnsReport({ rows, filters, branches }) {
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [branchId, setBranchId] = useState(filters?.branch_id || '');

    const applyFilters = () => {
        router.get(
            '/reports/net-sales-returns',
            { date_from: dateFrom || undefined, date_to: dateTo || undefined, branch_id: branchId || undefined },
            { preserveState: true }
        );
    };

    const columns = [
        { key: 'product_name', label: 'المنتج' },
        { key: 'sku', label: 'الكود' },
        { key: 'sold_qty', label: 'الكمية المباعة' },
        { key: 'sold_total', label: 'إجمالي المبيعات', type: 'currency' },
        { key: 'return_qty', label: 'كمية المرتجع' },
        { key: 'return_total', label: 'إجمالي المرتجع', type: 'currency' },
        { key: 'net_qty', label: 'صافي الكمية' },
        { key: 'net_total', label: 'صافي المبيعات', type: 'currency', highlightSign: true },
    ];

    return (
        <ReportsLayout title="صافي المبيعات والمرتجعات للمنتجات" subtitle="مقارنة المبيعات والمرتجعات لكل منتج">
            <ReportFilters
                dateFrom={dateFrom}
                dateTo={dateTo}
                onDateFromChange={setDateFrom}
                onDateToChange={setDateTo}
                branchId={branchId}
                onBranchChange={setBranchId}
                branches={branches}
                onApply={applyFilters}
                onReset={() => router.get('/reports/net-sales-returns')}
            />
            <ReportDataTable columns={columns} rows={rows} exportFilename="net-sales-returns" />
        </ReportsLayout>
    );
}
