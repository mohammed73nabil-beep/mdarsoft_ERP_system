import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportMetricCards from '@/Components/Reports/ReportMetricCards';
import ReportDataTable from '@/Components/Reports/ReportDataTable';

export default function SalesSummaryReport({ summary, rows, filters, branches }) {
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [branchId, setBranchId] = useState(filters?.branch_id || '');

    const applyFilters = () => {
        router.get(
            '/reports/sales-summary',
            { date_from: dateFrom || undefined, date_to: dateTo || undefined, branch_id: branchId || undefined },
            { preserveState: true }
        );
    };

    const cards = [
        { key: 'invoices_count', label: 'عدد الفواتير', value: summary?.invoices_count ?? 0, isCurrency: false },
        { key: 'total_sales', label: 'إجمالي المبيعات', value: summary?.total_sales },
        { key: 'total_paid', label: 'إجمالي المدفوع', value: summary?.total_paid, tone: 'positive' },
        { key: 'total_due', label: 'المتبقي', value: summary?.total_due, tone: 'accent' },
    ];

    const columns = [
        { key: 'order_date', label: 'التاريخ' },
        { key: 'order_number', label: 'رقم الفاتورة' },
        { key: 'customer_name', label: 'العميل' },
        { key: 'branch_name', label: 'الفرع' },
        { key: 'subtotal', label: 'قبل الضريبة', type: 'currency' },
        { key: 'discount', label: 'الخصم', type: 'currency' },
        { key: 'tax', label: 'الضريبة', type: 'currency' },
        { key: 'total_amount', label: 'الإجمالي', type: 'currency' },
        { key: 'paid_amount', label: 'المدفوع', type: 'currency' },
        { key: 'payment_status', label: 'حالة الدفع' },
    ];

    return (
        <ReportsLayout title="ملخص تقرير المبيعات" subtitle="ملخص فواتير المبيعات والمدفوعات والمستحقات">
            <ReportFilters
                dateFrom={dateFrom}
                dateTo={dateTo}
                onDateFromChange={setDateFrom}
                onDateToChange={setDateTo}
                branchId={branchId}
                onBranchChange={setBranchId}
                branches={branches}
                onApply={applyFilters}
                onReset={() => router.get('/reports/sales-summary')}
            />
            <ReportMetricCards cards={cards} />
            <ReportDataTable columns={columns} rows={rows} exportFilename="sales-summary" />
        </ReportsLayout>
    );
}
