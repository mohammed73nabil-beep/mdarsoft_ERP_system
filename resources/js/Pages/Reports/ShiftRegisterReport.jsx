import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportDataTable from '@/Components/Reports/ReportDataTable';
import { Eye, X } from 'lucide-react';
import { formatSar } from '@/Components/Reports/formatters';

export default function ShiftRegisterReport({ rows, filters, branches }) {
    const [branchId, setBranchId] = useState(filters?.branch_id || '');
    const [selected, setSelected] = useState(null);

    const applyFilters = () => {
        router.get('/reports/shift-register', { branch_id: branchId || undefined }, { preserveState: true });
    };

    const openDetails = async (id) => {
        const res = await fetch(`/reports/shift-register/${id}`);
        if (res.ok) {
            setSelected(await res.json());
        }
    };

    const columns = [
        { key: 'session_number', label: 'رقم الوردية' },
        { key: 'user_name', label: 'الكاشير' },
        { key: 'branch_name', label: 'الفرع' },
        { key: 'opened_at', label: 'وقت الفتح' },
        { key: 'closed_at', label: 'وقت الإغلاق' },
        { key: 'status', label: 'الحالة' },
        { key: 'opening_cash', label: 'رصيد الفتح', type: 'currency' },
        { key: 'expected_cash', label: 'المتوقع', type: 'currency' },
        { key: 'closing_cash', label: 'الفعلي', type: 'currency' },
        { key: 'difference', label: 'الفرق', type: 'currency', highlightSign: true },
        {
            key: 'actions',
            label: 'التفاصيل',
            sortable: false,
            render: (row) => (
                <button
                    type="button"
                    onClick={() => openDetails(row.id)}
                    className="inline-flex items-center gap-1 px-2 py-1 rounded bg-[#0B1F3A] text-white text-xs hover:bg-[#142F54] cursor-pointer"
                >
                    <Eye className="w-3.5 h-3.5" />
                    <span>تفاصيل</span>
                </button>
            ),
        },
    ];

    return (
        <ReportsLayout title="تقرير المناوبة والورديات" subtitle="متابعة ورديات نقاط البيع وأرصدة الإغلاق">
            <ReportFilters
                showDates={false}
                branchId={branchId}
                onBranchChange={setBranchId}
                branches={branches}
                onApply={applyFilters}
                onReset={() => router.get('/reports/shift-register')}
            />
            <ReportDataTable columns={columns} rows={rows} exportFilename="shift-register" />

            {selected && (
                <div className="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" dir="rtl">
                    <div className="bg-white rounded-xl border border-[#D5DEE8] max-w-lg w-full p-5 space-y-4">
                        <div className="flex items-center justify-between border-b pb-3">
                            <h2 className="text-base font-bold text-[#0B1F3A]">
                                تفاصيل المناوبة: {selected.session_number}
                            </h2>
                            <button type="button" onClick={() => setSelected(null)} className="text-[#64748B] hover:text-[#0B1F3A] cursor-pointer">
                                <X className="w-5 h-5" />
                            </button>
                        </div>
                        <div className="grid grid-cols-2 gap-3 text-xs">
                            <div><span className="text-[#64748B]">الكاشير:</span> <strong>{selected.user_name}</strong></div>
                            <div><span className="text-[#64748B]">الفرع:</span> <strong>{selected.branch_name}</strong></div>
                            <div><span className="text-[#64748B]">المستودع:</span> <strong>{selected.warehouse_name}</strong></div>
                            <div><span className="text-[#64748B]">الخزينة:</span> <strong>{selected.treasury_name}</strong></div>
                            <div><span className="text-[#64748B]">رصيد الفتح:</span> <strong>{formatSar(selected.opening_balance)}</strong></div>
                            <div><span className="text-[#64748B]">المتوقع:</span> <strong>{formatSar(selected.expected_closing)}</strong></div>
                            <div><span className="text-[#64748B]">الفعلي:</span> <strong>{formatSar(selected.actual_closing)}</strong></div>
                            <div><span className="text-[#64748B]">الفرق:</span> <strong className={Number(selected.difference) < 0 ? 'text-rose-700' : 'text-emerald-700'}>{formatSar(selected.difference)}</strong></div>
                            <div><span className="text-[#64748B]">عدد الفواتير:</span> <strong>{selected.orders_count}</strong></div>
                            <div><span className="text-[#64748B]">إجمالي المبيعات:</span> <strong>{formatSar(selected.orders_total)}</strong></div>
                            <div><span className="text-[#64748B]">إجمالي المحصل:</span> <strong>{formatSar(selected.paid_total)}</strong></div>
                        </div>
                        {selected.notes && selected.notes !== '—' && (
                            <div className="text-xs bg-slate-50 p-3 rounded-lg border">
                                <span className="text-[#64748B]">ملاحظات:</span> {selected.notes}
                            </div>
                        )}
                    </div>
                </div>
            )}
        </ReportsLayout>
    );
}
