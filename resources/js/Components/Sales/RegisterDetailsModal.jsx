import React from 'react';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    X,
    Printer,
    FileText,
    DollarSign,
    CheckCircle2,
    Layers,
    Tag,
    Clock,
} from 'lucide-react';

/**
 * Screen 1: تفاصيل الوردية (Register Details Modal)
 * مطابقة تامة للمرجع docs/screens/sales.md — الشاشة رقم 1
 * - شريط أزرق داكن في الترويسة
 * - جدول مقارنة طرق الدفع
 * - ملخص الإجماليات المالية الملون
 * - جدول تفاصيل المنتجات المباعة (# | SKU | المنتج | الكمية | الإجمالي)
 * - جدول تفاصيل المنتجات حسب العلامة التجارية (# | العلامات التجارية | الكمية | الإجمالي)
 * - زر طباعة وزر إغلاق X
 * - ملاحظة: عمود/إجمالي المصروف مخفي لعدم وجود جدول مصروفات فعلي في قاعدة البيانات
 */
export default function RegisterDetailsModal({
    isOpen,
    onClose,
    session,
    shiftSummary,
}) {
    if (!isOpen || !session) return null;

    const openedAt = session.opened_at ? formatDate(session.opened_at) : '-';
    const paymentBreakdown = shiftSummary?.payment_breakdown || [];
    const productsSold = shiftSummary?.products_sold || [];
    const brandsSold = shiftSummary?.brands_sold || [];

    const handlePrint = () => {
        window.print();
    };

    return (
        <div
            className="fixed inset-0 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center z-50 p-4 overflow-y-auto animate-fade-in"
            dir="rtl"
        >
            <div className="bg-white rounded-2xl w-full max-w-4xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh]">
                {/* 1. ترويسة النافذة: شريط أزرق داكن */}
                <div className="bg-[#0f172a] text-white px-6 py-4 flex items-center justify-between border-b border-slate-800">
                    <div className="flex items-center gap-3">
                        <div className="w-9 h-9 rounded-xl bg-blue-600/30 border border-blue-400/40 flex items-center justify-center text-blue-400">
                            <FileText className="w-5 h-5" />
                        </div>
                        <div>
                            <h2 className="text-base font-bold text-white tracking-wide">
                                تفاصيل الوردية ( {openedAt} - الآن )
                            </h2>
                            <p className="text-xs text-slate-400">
                                جلسة كاشير رقم: <span className="font-mono text-blue-300 font-bold">{session.session_number}</span> — الفرع: {session.branch?.name}
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={onClose}
                        className="text-slate-400 hover:text-white p-1.5 rounded-lg hover:bg-slate-800 transition"
                        aria-label="إغلاق"
                        title="إغلاق (Esc)"
                    >
                        <X className="w-5 h-5" />
                    </button>
                </div>

                {/* Body Content */}
                <div className="p-6 overflow-y-auto space-y-6 text-xs text-slate-800">
                    {/* القسم الأول: جدول مقارنة طرق الدفع */}
                    <div className="space-y-2">
                        <h3 className="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <DollarSign className="w-4 h-4 text-[#1E6CB6]" />
                            <span>جدول موديول المبيعات (طرق الدفع)</span>
                        </h3>
                        <div className="border border-slate-200 rounded-xl overflow-hidden shadow-2xs">
                            <table className="w-full text-right border-collapse">
                                <thead>
                                    <tr className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                        <th className="px-4 py-2.5">طريقة الدفع</th>
                                        <th className="px-4 py-2.5 text-left" dir="ltr">موديول المبيعات</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 bg-white">
                                    <tr className="hover:bg-slate-50/50">
                                        <td className="px-4 py-2 font-medium">النقدية في الدرج (الرصيد الافتتاحي)</td>
                                        <td className="px-4 py-2 text-left font-mono font-bold" dir="ltr">
                                            {formatCurrency(session.opening_balance || 0)}
                                        </td>
                                    </tr>
                                    {paymentBreakdown.length === 0 ? (
                                        <tr>
                                            <td colSpan="2" className="px-4 py-3 text-center text-slate-400 italic">
                                                لا توجد مدفوعات مسجلة في هذه الوردية بعد
                                            </td>
                                        </tr>
                                    ) : (
                                        paymentBreakdown.map((pm, i) => (
                                            <tr key={pm.id || i} className="hover:bg-slate-50/50">
                                                <td className="px-4 py-2 font-medium">{pm.name}</td>
                                                <td className="px-4 py-2 text-left font-mono font-bold text-emerald-700" dir="ltr">
                                                    {formatCurrency(pm.total || 0)}
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {/* القسم الثاني: ملخص الإجماليات المالية الملون */}
                    <div className="space-y-2">
                        <h3 className="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <CheckCircle2 className="w-4 h-4 text-emerald-600" />
                            <span>ملخص الإجماليات المالية</span>
                        </h3>
                        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                            <div className="bg-slate-50 border border-slate-200 p-3.5 rounded-xl shadow-2xs">
                                <span className="text-[11px] font-bold text-slate-500 block mb-1">إجمالي المبيعات</span>
                                <span className="text-base font-black text-slate-900 font-mono block" dir="ltr">
                                    {formatCurrency(shiftSummary?.total_sales || 0)}
                                </span>
                            </div>
                            <div className="bg-emerald-50 border border-emerald-200 p-3.5 rounded-xl shadow-2xs">
                                <span className="text-[11px] font-bold text-emerald-700 block mb-1">إجمالي تحصيلات العملاء</span>
                                <span className="text-base font-black text-emerald-800 font-mono block" dir="ltr">
                                    {formatCurrency(shiftSummary?.total_paid || 0)}
                                </span>
                            </div>
                            <div className="bg-blue-50 border border-blue-200 p-3.5 rounded-xl shadow-2xs">
                                <span className="text-[11px] font-bold text-blue-700 block mb-1">المجموع المسدد</span>
                                <span className="text-base font-black text-blue-800 font-mono block" dir="ltr">
                                    {formatCurrency(shiftSummary?.total_paid || 0)}
                                </span>
                            </div>
                            <div className="bg-amber-50 border border-amber-200 p-3.5 rounded-xl shadow-2xs">
                                <span className="text-[11px] font-bold text-amber-700 block mb-1">النقدية بالدرج المتوقعة</span>
                                <span className="text-base font-black text-amber-900 font-mono block" dir="ltr">
                                    {formatCurrency(Number(session.opening_balance || 0) + Number(shiftSummary?.total_paid || 0))}
                                </span>
                            </div>
                        </div>
                    </div>

                    {/* القسم الثالث: جدول تفاصيل المنتجات المباعة */}
                    <div className="space-y-2">
                        <h3 className="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <Layers className="w-4 h-4 text-purple-600" />
                            <span>جدول تفاصيل المنتجات المباعة</span>
                        </h3>
                        <div className="border border-slate-200 rounded-xl overflow-hidden shadow-2xs max-h-48 overflow-y-auto">
                            <table className="w-full text-right border-collapse">
                                <thead className="sticky top-0 bg-slate-50 border-b border-slate-200">
                                    <tr className="text-slate-700 font-bold">
                                        <th className="px-3.5 py-2 w-10 text-center">#</th>
                                        <th className="px-3.5 py-2">SKU</th>
                                        <th className="px-3.5 py-2">المنتج</th>
                                        <th className="px-3.5 py-2 text-center">الكمية</th>
                                        <th className="px-3.5 py-2 text-left" dir="ltr">الإجمالي</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 bg-white">
                                    {productsSold.length === 0 ? (
                                        <tr>
                                            <td colSpan="5" className="px-4 py-3 text-center text-slate-400 italic">
                                                لا توجد منتجات مباعة في هذه الوردية بعد
                                            </td>
                                        </tr>
                                    ) : (
                                        productsSold.map((prod, idx) => (
                                            <tr key={prod.id || idx} className="hover:bg-slate-50/50">
                                                <td className="px-3.5 py-1.5 text-center font-mono text-slate-400">{idx + 1}</td>
                                                <td className="px-3.5 py-1.5 font-mono text-slate-600">{prod.sku || '-'}</td>
                                                <td className="px-3.5 py-1.5 font-medium text-slate-900">{prod.name}</td>
                                                <td className="px-3.5 py-1.5 text-center font-mono font-bold text-slate-800">{prod.total_quantity}</td>
                                                <td className="px-3.5 py-1.5 text-left font-mono font-bold text-slate-900" dir="ltr">
                                                    {formatCurrency(prod.total_amount)}
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {/* القسم الرابع: جدول تفاصيل المنتجات المباعة (حسب العلامة التجارية) */}
                    <div className="space-y-2">
                        <h3 className="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <Tag className="w-4 h-4 text-indigo-600" />
                            <span>جدول تفاصيل المنتجات المباعة (حسب العلامة التجارية)</span>
                        </h3>
                        <div className="border border-slate-200 rounded-xl overflow-hidden shadow-2xs max-h-40 overflow-y-auto">
                            <table className="w-full text-right border-collapse">
                                <thead className="sticky top-0 bg-slate-50 border-b border-slate-200">
                                    <tr className="text-slate-700 font-bold">
                                        <th className="px-3.5 py-2 w-10 text-center">#</th>
                                        <th className="px-3.5 py-2">العلامات التجارية</th>
                                        <th className="px-3.5 py-2 text-center">الكمية</th>
                                        <th className="px-3.5 py-2 text-left" dir="ltr">الإجمالي</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 bg-white">
                                    {brandsSold.length === 0 ? (
                                        <tr>
                                            <td colSpan="4" className="px-4 py-3 text-center text-slate-400 italic">
                                                لا توجد مبيعات علامات تجارية مسجلة بعد
                                            </td>
                                        </tr>
                                    ) : (
                                        brandsSold.map((brand, idx) => (
                                            <tr key={idx} className="hover:bg-slate-50/50">
                                                <td className="px-3.5 py-1.5 text-center font-mono text-slate-400">{idx + 1}</td>
                                                <td className="px-3.5 py-1.5 font-medium text-slate-900">{brand.brand_name}</td>
                                                <td className="px-3.5 py-1.5 text-center font-mono font-bold text-slate-800">{brand.total_quantity}</td>
                                                <td className="px-3.5 py-1.5 text-left font-mono font-bold text-slate-900" dir="ltr">
                                                    {formatCurrency(brand.total_amount)}
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {/* Footer Controls: زر طباعة وإغلاق */}
                <div className="bg-slate-50 border-t border-slate-200 px-6 py-3.5 flex items-center justify-between">
                    <button
                        type="button"
                        onClick={handlePrint}
                        className="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold transition shadow-2xs"
                        aria-label="طباعة تقرير تفاصيل الوردية"
                        title="طباعة"
                    >
                        <Printer className="w-4 h-4" />
                        <span>طباعة التقرير</span>
                    </button>

                    <button
                        type="button"
                        onClick={onClose}
                        className="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 rounded-xl text-xs font-bold border border-slate-300 transition shadow-2xs"
                    >
                        إغلاق
                    </button>
                </div>
            </div>
        </div>
    );
}

