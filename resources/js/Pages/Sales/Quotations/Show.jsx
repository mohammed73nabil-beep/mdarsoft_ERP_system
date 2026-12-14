import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    FileText,
    Printer,
    ArrowRight,
    ShoppingCart,
    Edit,
    Trash2,
    XCircle,
    Send,
} from 'lucide-react';

export default function QuotationShow({ quotation }) {
    const [statusProcessing, setStatusProcessing] = useState(false);

    const handleConvertToSale = () => {
        if (confirm('هل أنت متأكد من تحويل هذا العرض إلى فاتورة بيع رسمية؟')) {
            router.post(`/sales/quotations/${quotation.id}/convert`);
        }
    };

    const handleDelete = () => {
        if (confirm('هل أنت متأكد من حذف عرض السعر نهائياً؟')) {
            router.delete(`/sales/quotations/${quotation.id}`);
        }
    };

    const handleStatusChange = (newStatus) => {
        setStatusProcessing(true);
        router.post(
            `/sales/quotations/${quotation.id}/status`,
            { status: newStatus },
            {
                onFinish: () => setStatusProcessing(false),
            }
        );
    };

    const statusBadge = (status) => {
        switch (status) {
            case 'accepted':
                return <span className="font-bold text-xs px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">مقبول ومحوّل</span>;
            case 'sent':
                return <span className="font-bold text-xs px-3 py-1 rounded-full bg-blue-50 text-[#1E6CB6] border border-blue-200">مرسل للعميل</span>;
            case 'rejected':
                return <span className="font-bold text-xs px-3 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200">مرفوض</span>;
            case 'expired':
                return <span className="font-bold text-xs px-3 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200">منتهي الصلاحية</span>;
            default:
                return <span className="font-bold text-xs px-3 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200">مسودة</span>;
        }
    };

    return (
        <AppLayout title={`عرض سعر ${quotation.quotation_number}`}>
            <Head title={`عرض سعر ${quotation.quotation_number}`} />

            <div className="max-w-4xl mx-auto space-y-5">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <Link
                        href="/sales/quotations"
                        className="inline-flex items-center gap-1.5 text-slate-600 hover:text-[#1E6CB6] text-sm font-semibold transition-colors"
                    >
                        <ArrowRight className="w-4 h-4" />
                        العودة لقائمة عروض الأسعار
                    </Link>

                    <div className="flex flex-wrap items-center gap-2">
                        {quotation.status !== 'accepted' && (
                            <>
                                <button
                                    type="button"
                                    onClick={handleConvertToSale}
                                    className="inline-flex items-center gap-2 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-xs transition-colors cursor-pointer"
                                >
                                    <ShoppingCart className="w-4 h-4" />
                                    تحويل إلى فاتورة بيع
                                </button>

                                <Link
                                    href={`/sales/quotations/${quotation.id}/edit`}
                                    className="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold rounded-xl border border-slate-200 shadow-2xs transition-colors"
                                >
                                    <Edit className="w-4 h-4 text-[#1E6CB6]" />
                                    تعديل
                                </Link>

                                <button
                                    type="button"
                                    onClick={handleDelete}
                                    className="inline-flex items-center gap-2 px-3 py-2 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-sm font-bold rounded-xl border border-rose-200 transition-colors cursor-pointer"
                                >
                                    <Trash2 className="w-4 h-4" />
                                    حذف
                                </button>

                                {/* Quick Status Changer */}
                                <div className="flex items-center gap-1.5 border-r border-slate-200 pr-2.5 mr-1">
                                    {quotation.status !== 'sent' && (
                                        <button
                                            type="button"
                                            disabled={statusProcessing}
                                            onClick={() => handleStatusChange('sent')}
                                            title="تعليم كمرسل"
                                            className="px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-[#1E6CB6] text-xs font-bold rounded-lg border border-blue-200 flex items-center gap-1 cursor-pointer transition"
                                        >
                                            <Send className="w-3.5 h-3.5" />
                                            إرسال
                                        </button>
                                    )}
                                    {quotation.status !== 'rejected' && (
                                        <button
                                            type="button"
                                            disabled={statusProcessing}
                                            onClick={() => handleStatusChange('rejected')}
                                            title="تعليم كمرفوض"
                                            className="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold rounded-lg border border-rose-200 flex items-center gap-1 cursor-pointer transition"
                                        >
                                            <XCircle className="w-3.5 h-3.5" />
                                            رفض
                                        </button>
                                    )}
                                </div>
                            </>
                        )}

                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-2 px-3.5 py-2 bg-[#1E6CB6] hover:bg-[#15528A] text-white text-sm font-bold rounded-xl shadow-xs transition-colors cursor-pointer"
                        >
                            <Printer className="w-4 h-4" />
                            طباعة
                        </button>
                    </div>
                </div>

                <div className="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 space-y-6 shadow-sm print:border-none print:shadow-none print:p-0">
                    <div className="flex flex-wrap justify-between items-start gap-4 border-b border-slate-200 pb-6 print:border-black">
                        <div>
                            <span className="text-xs uppercase tracking-wider text-[#1E6CB6] font-bold block mb-1">
                                عرض سعر مبدئي (Quotation)
                            </span>
                            <h1 className="text-2xl font-black text-slate-900 print:text-black flex items-center gap-2">
                                <FileText className="w-7 h-7 text-[#1E6CB6] print:text-black" />
                                <span>{quotation.quotation_number}</span>
                            </h1>
                            <p className="text-slate-500 print:text-gray-600 text-xs mt-1.5">
                                تاريخ العرض:{' '}
                                <span className="font-bold text-slate-800 print:text-black font-mono" dir="ltr">
                                    {formatDate(quotation.date)}
                                </span>
                                {quotation.expiry_date && (
                                    <span>
                                        {' '}| صالح حتى:{' '}
                                        <span className="font-bold text-slate-800 print:text-black font-mono" dir="ltr">
                                            {formatDate(quotation.expiry_date)}
                                        </span>
                                    </span>
                                )}
                            </p>
                        </div>

                        <div>
                            {statusBadge(quotation.status)}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-xl bg-slate-50 print:bg-gray-50 border border-slate-200 print:border-gray-200 text-xs">
                        <div>
                            <span className="text-slate-500 print:text-gray-500 block">العميل</span>
                            <span className="font-bold text-slate-900 print:text-black text-sm block mt-0.5">
                                {quotation.contact?.name || 'عميل محتمل'}
                            </span>
                        </div>
                        <div>
                            <span className="text-slate-500 print:text-gray-500 block">الفرع</span>
                            <span className="font-bold text-slate-900 print:text-black text-sm block mt-0.5">
                                {quotation.branch?.name || '-'}
                            </span>
                        </div>
                        <div>
                            <span className="text-slate-500 print:text-gray-500 block">المسؤول</span>
                            <span className="font-bold text-slate-900 print:text-black text-sm block mt-0.5">
                                {quotation.user?.name || '-'}
                            </span>
                        </div>
                    </div>

                    {/* Table */}
                    <div className="overflow-x-auto border border-slate-200 rounded-xl print:border-gray-300">
                        <table className="w-full text-right text-sm">
                            <thead className="bg-slate-50 print:bg-gray-100 text-slate-700 print:text-black text-xs font-bold border-b border-slate-200 print:border-black">
                                <tr>
                                    <th className="px-3 py-2.5 text-center w-12">#</th>
                                    <th className="px-3 py-2.5">المنتج / الصنف</th>
                                    <th className="px-3 py-2.5">الكمية</th>
                                    <th className="px-3 py-2.5">السعر</th>
                                    <th className="px-3 py-2.5">الخصم</th>
                                    <th className="px-3 py-2.5">الإجمالي</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 print:divide-gray-200 bg-white">
                                {quotation.lines?.map((line, idx) => (
                                    <tr key={line.id || idx} className="text-slate-700 print:text-black hover:bg-slate-50/70">
                                        <td className="px-3 py-3 text-center text-xs text-slate-500 font-mono">{idx + 1}</td>
                                        <td className="px-3 py-3 font-bold text-slate-900 print:text-black">{line.product?.name}</td>
                                        <td className="px-3 py-3 font-medium text-slate-700">{line.quantity} {line.product?.unit?.name || 'قطعة'}</td>
                                        <td className="px-3 py-3 font-mono text-slate-700">{formatCurrency(line.unit_price)}</td>
                                        <td className="px-3 py-3 font-mono text-slate-500">{formatCurrency(line.discount_amount)}</td>
                                        <td className="px-3 py-3 font-mono font-bold text-slate-900 print:text-black">{formatCurrency(line.total_amount)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex flex-wrap justify-between items-center gap-4 border-t border-slate-200 print:border-black pt-4">
                        <div className="text-xs text-slate-600">
                            {quotation.notes && <p className="font-medium">ملاحظات: {quotation.notes}</p>}
                        </div>
                        <div className="text-left sm:text-right">
                            <span className="text-xs text-slate-500 print:text-gray-600 block">المبلغ الإجمالي للعرض</span>
                            <span className="text-2xl font-black text-[#1E6CB6] print:text-black font-mono">
                                {formatCurrency(quotation.total_amount)}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
