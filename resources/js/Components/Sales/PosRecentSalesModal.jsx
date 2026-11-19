import React from 'react';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    X,
    Clock,
    Printer,
    Eye,
    CheckCircle2,
} from 'lucide-react';

export default function PosRecentSalesModal({
    isOpen,
    onClose,
    sales = [],
}) {
    if (!isOpen) return null;

    return (
        <div
            className="fixed inset-0 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center z-50 p-4 overflow-y-auto animate-fade-in"
            dir="rtl"
        >
            <div className="bg-white rounded-2xl w-full max-w-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[85vh]">
                {/* Header */}
                <div className="bg-[#0f172a] text-white px-6 py-4 flex items-center justify-between border-b border-slate-800">
                    <div className="flex items-center gap-3">
                        <div className="w-9 h-9 rounded-xl bg-blue-500/20 border border-blue-400/30 flex items-center justify-center text-blue-400">
                            <Clock className="w-5 h-5" />
                        </div>
                        <div>
                            <h2 className="text-base font-bold text-white tracking-wide">
                                العمليات الأخيرة في الجلسة ( {sales.length} )
                            </h2>
                            <p className="text-xs text-slate-400">
                                استعراض آخر فواتير البيع المكتملة وإعادة طباعة الإيصالات
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={onClose}
                        className="text-slate-400 hover:text-white p-1.5 rounded-lg hover:bg-slate-800 transition"
                        aria-label="إغلاق"
                    >
                        <X className="w-5 h-5" />
                    </button>
                </div>

                {/* Body */}
                <div className="p-6 overflow-y-auto space-y-3">
                    {sales.length === 0 ? (
                        <div className="text-center py-12 text-slate-400">
                            <CheckCircle2 className="w-10 h-10 mx-auto mb-2 text-slate-300" strokeWidth={1.5} />
                            <p className="font-semibold text-sm text-slate-600">لا توجد عمليات بيع مكتملة في هذه الجلسة بعد</p>
                        </div>
                    ) : (
                        sales.map((sale) => (
                            <div
                                key={sale.id}
                                className="bg-slate-50 border border-slate-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:border-blue-300 transition"
                            >
                                <div className="space-y-1">
                                    <div className="flex items-center gap-2">
                                        <span className="font-mono font-bold text-slate-900 text-sm">{sale.order_number}</span>
                                        <span className="text-[10px] px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">مكتملة</span>
                                    </div>
                                    <div className="text-xs text-slate-600 flex items-center gap-3">
                                        <span>العميل: {sale.contact?.name || 'عميل نقدي عام'}</span>
                                        <span>•</span>
                                        <span className="font-mono font-bold text-emerald-700" dir="ltr">{formatCurrency(sale.total_amount)}</span>
                                        <span>•</span>
                                        <span className="font-mono" dir="ltr">{formatDate(sale.date)}</span>
                                    </div>
                                </div>

                                <div className="flex items-center gap-2 self-end sm:self-auto">
                                    <button
                                        type="button"
                                        onClick={() => window.open(`/sales/${sale.id}`, '_blank')}
                                        className="inline-flex items-center gap-1 px-2.5 py-1.5 bg-white hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-bold border border-slate-200 transition"
                                        aria-label={`معاينة ${sale.order_number}`}
                                    >
                                        <Eye className="w-3.5 h-3.5 text-slate-500" />
                                        <span>عرض</span>
                                    </button>

                                    <button
                                        type="button"
                                        onClick={() => window.open(`/sales/${sale.id}/print`, '_blank')}
                                        className="inline-flex items-center gap-1 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition shadow-2xs"
                                        aria-label={`طباعة ${sale.order_number}`}
                                    >
                                        <Printer className="w-3.5 h-3.5" />
                                        <span>طباعة</span>
                                    </button>
                                </div>
                            </div>
                        ))
                    )}
                </div>

                {/* Footer */}
                <div className="bg-slate-50 border-t border-slate-200 px-6 py-3 flex justify-end">
                    <button
                        type="button"
                        onClick={onClose}
                        className="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 rounded-xl text-xs font-bold border border-slate-300 transition"
                    >
                        إغلاق
                    </button>
                </div>
            </div>
        </div>
    );
}

