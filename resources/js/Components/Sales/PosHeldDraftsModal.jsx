import React from 'react';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    X,
    Clock,
    RotateCcw,
    Trash2,
    ShoppingCart,
} from 'lucide-react';

export default function PosHeldDraftsModal({
    isOpen,
    onClose,
    heldDrafts = [],
    onRestore,
    onDelete,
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
                        <div className="w-9 h-9 rounded-xl bg-pink-500/20 border border-pink-400/30 flex items-center justify-center text-pink-400">
                            <Clock className="w-5 h-5" />
                        </div>
                        <div>
                            <h2 className="text-base font-bold text-white tracking-wide">
                                الفواتير المعلقة ( {heldDrafts.length} )
                            </h2>
                            <p className="text-xs text-slate-400">
                                استرجاع العمليات المعلقة لسلة الكاشير مع إعادة التحقق من الأرصدة والسيريالات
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
                    {heldDrafts.length === 0 ? (
                        <div className="text-center py-12 text-slate-400">
                            <Clock className="w-10 h-10 mx-auto mb-2 text-slate-300" strokeWidth={1.5} />
                            <p className="font-semibold text-sm text-slate-600">لا توجد فواتير معلقة حالياً</p>
                            <p className="text-xs text-slate-400 mt-1">يمكنك تعليق أي سلة عبر زر «تعليق» في أسفل الشاشة</p>
                        </div>
                    ) : (
                        heldDrafts.map((draft) => (
                            <div
                                key={draft.id}
                                className="bg-slate-50 border border-slate-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:border-pink-300 transition"
                            >
                                <div className="space-y-1">
                                    <div className="flex items-center gap-2">
                                        <span className="font-mono font-bold text-slate-900 text-sm">{draft.draft_number}</span>
                                        <span className="text-[10px] px-2 py-0.5 rounded-full bg-pink-100 text-pink-800 font-bold">معلقة</span>
                                    </div>
                                    <div className="text-xs text-slate-600 flex items-center gap-3">
                                        <span>العميل: {draft.contact?.name || 'عميل نقدي عام'}</span>
                                        <span>•</span>
                                        <span>البنود: {draft.lines?.length || 0}</span>
                                        <span>•</span>
                                        <span className="font-mono" dir="ltr">{formatDate(draft.date)}</span>
                                    </div>
                                </div>

                                <div className="flex items-center gap-2 self-end sm:self-auto">
                                    <button
                                        type="button"
                                        onClick={() => onRestore(draft)}
                                        className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition shadow-2xs"
                                        aria-label={`استعادة الفاتورة ${draft.draft_number}`}
                                    >
                                        <RotateCcw className="w-3.5 h-3.5" />
                                        <span>استعادة للسلة</span>
                                    </button>

                                    <button
                                        type="button"
                                        onClick={() => onDelete(draft)}
                                        className="p-1.5 bg-white hover:bg-rose-50 text-rose-600 rounded-lg border border-slate-200 hover:border-rose-300 transition"
                                        aria-label={`حذف الفاتورة المعلقة ${draft.draft_number}`}
                                        title="حذف"
                                    >
                                        <Trash2 className="w-4 h-4" />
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

