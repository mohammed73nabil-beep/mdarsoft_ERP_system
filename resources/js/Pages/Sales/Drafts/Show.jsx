import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    FileCode,
    Printer,
    ArrowRight,
    Building2,
    Warehouse,
    Calendar,
    ShoppingCart,
    Edit,
    Trash2,
} from 'lucide-react';

export default function DraftShow({ draft }) {
    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    const handleDelete = () => {
        if (confirm(`هل أنت متأكد من حذف مسودة البيع رقم ${draft.draft_number}؟`)) {
            router.delete(`/sales/drafts/${draft.id}`);
        }
    };

    return (
        <AppLayout title={`مسودة بيع ${draft.draft_number}`}>
            <Head title={`مسودة بيع ${draft.draft_number}`} />

            <div className="p-6 max-w-4xl mx-auto space-y-6">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <Link
                        href="/sales/drafts"
                        className="inline-flex items-center gap-1.5 text-slate-400 hover:text-white text-sm transition-colors"
                    >
                        <ArrowRight className="w-4 h-4" />
                        العودة لقائمة المسودات
                    </Link>

                    <div className="flex flex-wrap items-center gap-2">
                        <Link
                            href={`/sales/create?draft_id=${draft.id}`}
                            className="inline-flex items-center gap-2 px-3.5 py-2 bg-purple-600 hover:bg-purple-500 text-white text-sm font-semibold rounded-lg shadow-lg shadow-purple-900/30 transition-colors"
                        >
                            <ShoppingCart className="w-4 h-4" />
                            تحويل إلى فاتورة بيع
                        </Link>

                        <Link
                            href={`/sales/drafts/${draft.id}/edit`}
                            className="inline-flex items-center gap-2 px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 text-sm font-semibold rounded-lg border border-slate-700 transition-colors"
                        >
                            <Edit className="w-4 h-4 text-amber-400" />
                            تعديل
                        </Link>

                        <button
                            type="button"
                            onClick={handleDelete}
                            className="inline-flex items-center gap-2 px-3 py-2 bg-rose-600/20 hover:bg-rose-600 text-rose-300 hover:text-white text-sm font-semibold rounded-lg border border-rose-500/30 transition-colors"
                        >
                            <Trash2 className="w-4 h-4" />
                            حذف
                        </button>

                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-2 px-3.5 py-2 bg-blue-600 hover:bg-blue-500 text-white text-sm font-semibold rounded-lg shadow-lg shadow-blue-900/30 transition-colors"
                        >
                            <Printer className="w-4 h-4" />
                            طباعة
                        </button>
                    </div>
                </div>

                <div className="bg-slate-900 border border-slate-800 rounded-2xl p-8 space-y-6 shadow-2xl print:bg-white print:text-black print:border-none print:p-0">
                    <div className="flex justify-between items-start border-b border-slate-800 pb-6 print:border-black">
                        <div>
                            <span className="text-xs uppercase tracking-wider text-purple-400 font-bold block mb-1">
                                مسودة بيع مبدئية غير مرحلة (Sale Draft)
                            </span>
                            <h1 className="text-2xl font-black text-white print:text-black flex items-center gap-2">
                                <FileCode className="w-7 h-7 text-purple-500 print:text-black" />
                                {draft.draft_number}
                            </h1>
                            <p className="text-slate-400 print:text-gray-600 text-xs mt-1">
                                تاريخ الإنشاء: <span className="font-semibold text-white print:text-black">{draft.date}</span>
                            </p>
                        </div>

                        <span className="font-bold text-xs px-3 py-1 rounded-full bg-purple-500/20 text-purple-400 border border-purple-500/30">
                            مسودة مؤقتة
                        </span>
                    </div>

                    <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-xl bg-slate-800/40 print:bg-gray-50 border border-slate-800/80 print:border-gray-200 text-xs">
                        <div>
                            <span className="text-slate-400 print:text-gray-500 block">العميل</span>
                            <span className="font-bold text-white print:text-black text-sm block mt-0.5">
                                {draft.contact?.name || 'عميل نقدي'}
                            </span>
                        </div>
                        <div>
                            <span className="text-slate-400 print:text-gray-500 block">الفرع</span>
                            <span className="font-bold text-white print:text-black text-sm block mt-0.5">
                                {draft.branch?.name}
                            </span>
                        </div>
                        <div>
                            <span className="text-slate-400 print:text-gray-500 block">المستودع</span>
                            <span className="font-bold text-white print:text-black text-sm block mt-0.5">
                                {draft.warehouse?.name}
                            </span>
                        </div>
                        <div>
                            <span className="text-slate-400 print:text-gray-500 block">المسؤول</span>
                            <span className="font-bold text-white print:text-black text-sm block mt-0.5">
                                {draft.user?.name || '-'}
                            </span>
                        </div>
                    </div>

                    {/* Table */}
                    <table className="w-full text-right text-sm">
                        <thead className="bg-slate-800/80 print:bg-gray-100 text-slate-400 print:text-black text-xs font-semibold uppercase border-b border-slate-700 print:border-black">
                            <tr>
                                <th className="px-3 py-2.5">#</th>
                                <th className="px-3 py-2.5">المنتج / الصنف</th>
                                <th className="px-3 py-2.5">الكمية</th>
                                <th className="px-3 py-2.5">السعر</th>
                                <th className="px-3 py-2.5">الإجمالي</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-800 print:divide-gray-200">
                            {draft.lines?.map((line, idx) => (
                                <tr key={line.id || idx} className="text-slate-200 print:text-black">
                                    <td className="px-3 py-3 text-xs text-slate-500 font-mono">{idx + 1}</td>
                                    <td className="px-3 py-3 font-bold text-white print:text-black">{line.product?.name}</td>
                                    <td className="px-3 py-3">{line.quantity} {line.product?.unit?.name || 'قطعة'}</td>
                                    <td className="px-3 py-3">{formatCurrency(line.unit_price)}</td>
                                    <td className="px-3 py-3 font-bold text-white print:text-black">{formatCurrency(line.total_amount)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>

                    <div className="flex justify-between items-start border-t border-slate-800 print:border-black pt-4">
                        <div className="text-xs text-slate-400 max-w-sm">
                            {draft.notes && <p className="leading-relaxed">ملاحظات: {draft.notes}</p>}
                        </div>

                        <div className="space-y-1.5 text-xs text-slate-300 w-64 bg-slate-800/30 p-3 rounded-lg border border-slate-800">
                            <div className="flex justify-between">
                                <span className="text-slate-400">المجموع الفرعي:</span>
                                <span>{formatCurrency(draft.subtotal)}</span>
                            </div>
                            {Number(draft.discount_amount) > 0 && (
                                <div className="flex justify-between text-rose-400">
                                    <span>الخصم:</span>
                                    <span>- {formatCurrency(draft.discount_amount)}</span>
                                </div>
                            )}
                            {Number(draft.tax_amount) > 0 && (
                                <div className="flex justify-between text-amber-400">
                                    <span>الضريبة:</span>
                                    <span>+ {formatCurrency(draft.tax_amount)}</span>
                                </div>
                            )}
                            <div className="flex justify-between items-center pt-2 border-t border-slate-700 text-sm font-bold text-white">
                                <span>الإجمالي النهائي:</span>
                                <span className="text-purple-400 text-base">{formatCurrency(draft.total_amount)}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

