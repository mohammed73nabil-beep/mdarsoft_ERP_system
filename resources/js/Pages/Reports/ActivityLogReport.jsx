import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportDataTable from '@/Components/Reports/ReportDataTable';

export default function ActivityLogReport({ available, rows, filters }) {
    const [search, setSearch] = useState(filters?.search || '');

    const applyFilters = () => {
        router.get('/reports/activity-log', { search: search || undefined }, { preserveState: true });
    };

    const columns = [
        { key: 'created_at', label: 'التاريخ والوقت' },
        { key: 'user_name', label: 'المستخدم' },
        { key: 'action', label: 'العملية' },
        { key: 'subject', label: 'السجل' },
        { key: 'ip_address', label: 'IP' },
    ];

    return (
        <ReportsLayout title="سجل النشاطات" subtitle="تتبع حركات المستخدمين والعمليات على النظام (للقراءة فقط)">
            {!available ? (
                <div className="bg-amber-50 border border-amber-200 rounded-xl p-4 text-xs text-amber-800">
                    جدول سجل النشاطات (`activity_logs`) غير مفعّل حالياً في قاعدة البيانات.
                </div>
            ) : (
                <>
                    <ReportFilters
                        showDates={false}
                        showBranch={false}
                        onApply={applyFilters}
                        onReset={() => router.get('/reports/activity-log')}
                    >
                        <div>
                            <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">بحث بالعملية أو نوع السجل</label>
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="ابحث..."
                                className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A]"
                            />
                        </div>
                    </ReportFilters>
                    <ReportDataTable columns={columns} rows={rows} exportFilename="activity-log" />
                </>
            )}
        </ReportsLayout>
    );
}
