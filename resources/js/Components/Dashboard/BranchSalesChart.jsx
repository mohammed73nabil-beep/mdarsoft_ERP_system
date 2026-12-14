import React from 'react';
import { Building2, CreditCard } from 'lucide-react';
import { formatCurrency } from '@/Components/Sales/formatCurrency';

export default function BranchSalesChart({ distributionType = 'branches', rows = [] }) {
    const isBranches = distributionType === 'branches';

    return (
        <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs flex flex-col justify-between" dir="rtl">
            <div>
                <div className="flex items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                    <h3 className="text-base font-extrabold text-slate-900 flex items-center gap-2">
                        {isBranches ? (
                            <Building2 size={18} className="text-[#FF6A00]" />
                        ) : (
                            <CreditCard size={18} className="text-[#1E6CB6]" />
                        )}
                        <span>{isBranches ? 'توزيع المبيعات حسب الفروع' : 'توزيع المقبوضات حسب طرق الدفع'}</span>
                    </h3>
                </div>

                {!rows || rows.length === 0 ? (
                    <div className="py-14 text-center space-y-2">
                        {isBranches ? (
                            <Building2 size={32} className="mx-auto text-slate-300" />
                        ) : (
                            <CreditCard size={32} className="mx-auto text-slate-300" />
                        )}
                        <p className="text-sm font-bold text-slate-500">لا توجد بيانات توزيع مسجلة في هذه الفترة.</p>
                    </div>
                ) : (
                    <div className="space-y-4">
                        {rows.map((item, idx) => (
                            <div key={item.label} className="space-y-1.5">
                                <div className="flex items-center justify-between text-sm font-bold">
                                    <span className="text-slate-800 truncate">{item.label}</span>
                                    <span className="text-slate-700 tabular-nums whitespace-nowrap">
                                        {formatCurrency(item.value)} ({item.percent}%)
                                    </span>
                                </div>
                                <div className="w-full h-3 rounded-full bg-slate-100 overflow-hidden">
                                    <div
                                        className="h-full rounded-full transition-all duration-500"
                                        style={{
                                            width: `${Math.max(4, Number(item.barWidth || 0))}%`,
                                            background: idx === 0 ? '#0B1F3A' : idx === 1 ? '#1E6CB6' : '#FF6A00',
                                        }}
                                    />
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            <p className="text-sm text-slate-500 font-medium mt-4 pt-3 border-t border-slate-100">
                {isBranches
                    ? 'مقارنة صافي المبيعات (بدون ضريبة) للفروع في الفترة المحددة.'
                    : 'إجمالي التحصيل المسجل لكل وسيلة دفع خلال الفترة المحددة.'}
            </p>
        </div>
    );
}
