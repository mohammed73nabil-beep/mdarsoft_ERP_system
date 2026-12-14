import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportDataTable from '@/Components/Reports/ReportDataTable';

export default function CustomerProfitabilityReport({ rows, filters, branches }) {
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [branchId, setBranchId] = useState(filters?.branch_id || '');

    const applyFilters = () => {
        router.get(
            '/reports/customer-profitability',
            { date_from: dateFrom || undefined, date_to: dateTo || undefined, branch_id: branchId || undefined },
            { preserveState: true }
        );
    };

    const columns = [
        { key: 'customer_name', label: 'العميل' },
        { key: 'invoices_count', label: 'عدد الفواتير' },
        { key: 'total_sales', label: 'إجمالي المبيعات', type: 'currency' },
        { key: 'total_cost', label: 'التكلفة', type: 'currency' },
        { key: 'gross_profit', label: 'إجمالي الربح', type: 'currency', highlightSign: true },
        { key: 'margin_pct', label: 'هامش الربح (%)' },
    ];

    const totals = {
        total_sales: rows.reduce((a, r) => a + Number(r.total_sales || 0), 0),
        total_cost: rows.reduce((a, r) => a + Number(r.total_cost || 0), 0),
        gross_profit: rows.reduce((a, r) => a + Number(r.gross_profit || 0), 0),
    };

    return (
        <ReportsLayout title="الربحية بالعملاء" subtitle="تحليل المبيعات والتكلفة وهامش الربح لكل عميل">
            <ReportFilters
                dateFrom={dateFrom}
                dateTo={dateTo}
                onDateFromChange={setDateFrom}
                onDateToChange={setDateTo}
                branchId={branchId}
                onBranchChange={setBranchId}
                branches={branches}
                onApply={applyFilters}
                onReset={() => router.get('/reports/customer-profitability')}
            />
            <ReportDataTable
                columns={columns}
                rows={rows}
                totals={totals}
                exportFilename="customer-profitability"
            />
        </ReportsLayout>
    );
}
