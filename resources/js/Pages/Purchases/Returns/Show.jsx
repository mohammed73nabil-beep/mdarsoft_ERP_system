import React from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    CornerUpLeft,
    Printer,
    ArrowRight,
    ShoppingBag,
    UserCheck,
    Building2,
    Warehouse,
    Calendar,
    Barcode,
    FileText,
    Download,
    CheckCircle,
    DollarSign,
    Clock,
} from 'lucide-react';

export default function PurchaseReturnShow({ purchaseReturn }) {
    const printVoucher = () => {
        window.print();
    };

    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    return (
        <AppLayout>
            <Head title={`سند مرتجع مشتريات #${purchaseReturn.return_number}`} />

            <div className="space-y-6 text-sm text-right">
                {/* Header (Hidden on print) */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs print:hidden">
                    <div className="flex items-center gap-3.5">
                        <Link
                            href="/purchases/returns"
                            className="p-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition"
                            title="العودة للمرتجعات"
                        >
                            <ArrowRight className="w-5 h-5" />
                        </Link>
                        <div>
                            <div className="flex items-center gap-2.5">
                                <h1 className="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                                    سند مرتجع مشتريات #{purchaseReturn.return_number}
                                </h1>
                                <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                    تم الإرجاع للمورد
                                </span>
                                {purchaseReturn.refund_status === 'credited' ? (
                                    <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <CheckCircle className="w-3.5 h-3.5" />
                                        مخصوم من الحساب
                                    </span>
                                ) : purchaseReturn.refund_status === 'refunded' ? (
                                    <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-sky-50 text-sky-700 border border-sky-200">
                                        <DollarSign className="w-3.5 h-3.5" />
                                        مسترد نقداً
                                    </span>
                                ) : (
                                    <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <Clock className="w-3.5 h-3.5" />
                                        معلق
                                    </span>
                                )}
                            </div>
                            <p className="text-xs sm:text-sm font-medium text-slate-500 mt-0.5">التاريخ: {purchaseReturn.date}</p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2.5">
                        <button
                            type="button"
                            onClick={printVoucher}
                            className="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-bold rounded-xl transition cursor-pointer"
                        >
                            <Printer className="w-4 h-4 text-slate-600" />
                            طباعة السند
                        </button>
                    </div>
                </div>

                {/* Printable Return Voucher Container */}
                <div className="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-xs space-y-6 print:border-none print:shadow-none print:p-0">
                    {/* Header */}
                    <div className="flex flex-col sm:flex-row justify-between items-start border-b border-slate-200 pb-6 gap-4">
                        <div>
                            <div className="text-2xl sm:text-3xl font-black text-rose-700">سند مرتجع مشتريات</div>
                            <div className="text-xs sm:text-sm text-slate-500 font-mono font-bold mt-1">
                                رقم السند: {purchaseReturn.return_number}
                            </div>
                            <div className="text-xs text-slate-500 font-medium mt-0.5">
                                التاريخ: {purchaseReturn.date}
                            </div>
                        </div>

                        <div className="text-left sm:text-right text-xs space-y-1 text-slate-600">
                            <div className="font-bold text-slate-900 text-sm">
                                {purchaseReturn.branch?.name || 'الفرع الرئيسي'}
                            </div>
                            <div>المستودع: <span className="font-bold text-slate-800">{purchaseReturn.warehouse?.name || 'المستودع الرئيسي'}</span></div>
                            <div>المسؤول: <span className="font-bold text-slate-800">{purchaseReturn.user?.name || 'مدير النظام'}</span></div>
                        </div>
                    </div>

                    {/* Parties and Link Info */}
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div className="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                            <div className="text-xs font-bold text-emerald-700 flex items-center gap-1.5">
                                <UserCheck className="w-3.5 h-3.5" />
                                بيانات المورد
                            </div>
                            <div className="text-base font-black text-slate-900">
                                {purchaseReturn.contact?.name || 'مورد عام'}
                            </div>
                            <div className="text-xs text-slate-600 font-medium">
                                هاتف: {purchaseReturn.contact?.phone || '—'}
                            </div>
                            <div className="text-xs text-slate-600 font-medium">
                                العنوان: {purchaseReturn.contact?.address || '—'}
                            </div>
                        </div>

                        <div className="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                            <div className="text-xs font-bold text-indigo-700 flex items-center gap-1.5">
                                <ShoppingBag className="w-3.5 h-3.5" />
                                الفاتورة الأصلية
                            </div>
                            <div className="flex items-center justify-between text-xs">
                                <span className="text-slate-600 font-medium">رقم فاتورة الشراء:</span>
                                {purchaseReturn.original_purchase ? (
                                    <Link
                                        href={`/purchases/${purchaseReturn.original_purchase.id}`}
                                        className="font-bold text-sky-700 hover:underline font-mono"
                                    >
                                        {purchaseReturn.original_purchase.order_number}
                                    </Link>
                                ) : (
                                    <span className="font-bold text-slate-900 font-mono">—</span>
                                )}
                            </div>
                            <div className="flex items-center justify-between text-xs">
                                <span className="text-slate-600 font-medium">تاريخ الفاتورة الأصلية:</span>
                                <span className="font-mono text-slate-800 font-bold">{purchaseReturn.original_purchase?.date || '—'}</span>
                            </div>
                        </div>
                    </div>

                    {/* Return Items Table */}
                    <div className="border border-slate-200 rounded-xl overflow-hidden">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold select-none">
                                <tr>
                                    <th className="py-3 px-4 w-12 text-center">#</th>
                                    <th className="py-3 px-4">المنتج المرتجع</th>
                                    <th className="py-3 px-4 text-center">الكمية</th>
                                    <th className="py-3 px-4">سعر الوحدة</th>
                                    <th className="py-3 px-4">الضريبة</th>
                                    <th className="py-3 px-4 text-left">إجمالي المرتجع</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 text-slate-700 font-medium">
                                {purchaseReturn.lines?.map((line, index) => (
                                    <tr key={line.id} className="hover:bg-slate-50/70 transition">
                                        <td className="py-3 px-4 text-center font-mono font-bold text-slate-400">{index + 1}</td>
                                        <td className="py-3 px-4">
                                            <div className="font-bold text-slate-900">
                                                {line.product?.name}
                                            </div>
                                            {line.product?.sku && (
                                                <div className="text-[11px] font-mono text-slate-400">
                                                    SKU: {line.product.sku}
                                                </div>
                                            )}
                                        </td>
                                        <td className="py-3 px-4 text-center font-mono font-bold text-rose-700">{Number(line.quantity)}</td>
                                        <td className="py-3 px-4 font-mono text-slate-700">{formatCurrency(line.unit_cost)}</td>
                                        <td className="py-3 px-4 font-mono text-amber-700">{formatCurrency(line.tax_amount)}</td>
                                        <td className="py-3 px-4 text-left font-mono font-black text-rose-700">{formatCurrency(line.total_amount)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {/* Return Summary Totals */}
                    <div className="flex flex-col sm:flex-row justify-between items-start gap-6 pt-4 border-t border-slate-200">
                        <div className="text-xs text-slate-500 space-y-2 max-w-sm">
                            <div className="font-bold text-slate-700">سبب المرتجع وملاحظات:</div>
                            <p className="bg-slate-50 p-3 rounded-xl border border-slate-200 text-slate-700 leading-relaxed font-medium">
                                {purchaseReturn.notes || 'لا توجد ملاحظات مسجلة على هذا المرتجع.'}
                            </p>

                            {purchaseReturn.document && (
                                <div className="pt-2">
                                    <a
                                        href={`/storage/${purchaseReturn.document}`}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg border border-slate-200 transition"
                                    >
                                        <FileText className="w-3.5 h-3.5 text-slate-600" />
                                        <span>معاينة وثيقة المرتجع المرفقة</span>
                                    </a>
                                </div>
                            )}
                        </div>

                        <div className="w-full sm:w-80 space-y-2 text-xs">
                            <div className="flex justify-between py-1 text-amber-700 font-medium">
                                <span>الضريبة المستردة:</span>
                                <span className="font-mono font-bold">{formatCurrency(purchaseReturn.tax_amount)}</span>
                            </div>
                            <div className="flex justify-between py-2.5 border-t-2 border-slate-200 text-base font-black text-slate-900">
                                <span>إجمالي قيمة المرتجع:</span>
                                <span className="font-mono text-lg text-rose-700">{formatCurrency(purchaseReturn.total_amount)}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
