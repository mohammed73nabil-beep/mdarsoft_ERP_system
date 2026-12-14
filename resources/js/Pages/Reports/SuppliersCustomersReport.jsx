import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportDataTable from '@/Components/Reports/ReportDataTable';

export default function SuppliersCustomersReport({ rows, filters, branches }) {
    const [branchId, setBranchId] = useState(filters?.branch_id || '');
    const [contactType, setContactType] = useState(filters?.contact_type || '');

    const applyFilters = () => {
        router.get(
            '/reports/suppliers-customers',
            { branch_id: branchId || undefined, contact_type: contactType || undefined },
            { preserveState: true }
        );
    };

    const columns = [
        { key: 'name', label: 'الاسم' },
        { key: 'type', label: 'النوع' },
        { key: 'phone', label: 'الهاتف' },
        { key: 'opening_balance', label: 'الرصيد الافتتاحي', type: 'currency' },
        { key: 'total_purchase', label: 'إجمالي المشتريات', type: 'currency' },
        { key: 'total_sale', label: 'إجمالي المبيعات', type: 'currency' },
        { key: 'sale_return', label: 'مرتجع المبيعات', type: 'currency' },
        { key: 'net_due', label: 'صافي المستحق', type: 'currency', highlightSign: true },
    ];

    return (
        <ReportsLayout title="تقرير العملاء والموردين الشامل" subtitle="ملخص أرصدة وحركات العملاء والموردين">
            <ReportFilters
                showDates={false}
                branchId={branchId}
                onBranchChange={setBranchId}
                branches={branches}
                onApply={applyFilters}
                onReset={() => router.get('/reports/suppliers-customers')}
            >
                <div>
                    <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">النوع</label>
                    <select
                        value={contactType}
                        onChange={(e) => setContactType(e.target.value)}
                        className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A] bg-white"
                    >
                        <option value="">الكل</option>
                        <option value="customer">عميل</option>
                        <option value="supplier">مورد</option>
                        <option value="both">عميل ومورد</option>
                    </select>
                </div>
            </ReportFilters>
            <ReportDataTable columns={columns} rows={rows} exportFilename="suppliers-customers" />
        </ReportsLayout>
    );
}
