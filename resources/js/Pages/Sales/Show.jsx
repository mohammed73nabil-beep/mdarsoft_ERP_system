import React, { useState } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    ShoppingCart,
    Printer,
    CornerUpLeft,
    Plus,
    Calendar,
    Building2,
    Warehouse,
    UserCheck,
    CreditCard,
    DollarSign,
    CheckCircle2,
    Clock,
    FileText,
    Trash2,
    X,
    Hash,
    ArrowRight,
} from 'lucide-react';

export default function SaleShow({
    sale,
    paymentMethods = [],
    treasuries = [],
    bankAccounts = [],
}) {
    const [showPaymentModal, setShowPaymentModal] = useState(false);

    const { data: paymentData, setData: setPaymentData, post: postPayment, processing: paymentProcessing, reset: resetPayment, errors: paymentErrors } = useForm({
        date: new Date().toISOString().split('T')[0],
        amount: Math.max(0, Number(sale.total_amount || 0) - Number(sale.paid_amount || 0)),
        payment_method_id: paymentMethods[0]?.id ?? '',
        treasury_id: treasuries[0]?.id ?? '',
        bank_account_id: bankAccounts[0]?.id ?? '',
        reference: '',
        notes: '',
    });

    const handleRecordPayment = (e) => {
        e.preventDefault();
        postPayment(`/sales/${sale.id}/payments`, {
            onSuccess: () => {
                setShowPaymentModal(false);
                resetPayment();
            },
        });
    };

    const handleDeletePayment = (paymentId) => {
        if (confirm('هل أنت متأكد من حذف هذه الدفعة؟ سيتم تعديل رصيد الفاتورة والعميل تلقائياً.')) {
            router.delete(`/sales/payments/${paymentId}`);
        }
    };

    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    const remainingAmount = Math.max(0, Number(sale.total_amount || 0) - Number(sale.paid_amount || 0));

    return (
        <AppLayout title={`فاتورة مبيعات ${sale.order_number}`}>
            <Head title={`فاتورة مبيعات ${sale.order_number}`} />

            <div className="max-w-6xl mx-auto space-y-6">
                {/* Actions & Navigation (Hidden on Print) */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/sales/all" className="hover:text-[#1E6CB6] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">تفاصيل الفاتورة</span>
                        </div>
                        <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <FileText className="text-[#1E6CB6]" size={22} />
                            <span>فاتورة مبيعات: {sale.order_number}</span>
                        </h2>
                    </div>

                    <div className="flex items-center gap-2.5 flex-wrap">
                        <Link
                            href={`/sales/returns/create?sale_id=${sale.id}`}
                            className="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-amber-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                        >
                            <CornerUpLeft className="w-4 h-4 text-amber-600" />
                            <span>إنشاء مرتجع</span>
                        </Link>

                        {remainingAmount > 0 && (
                            <button
                                type="button"
                                onClick={() => setShowPaymentModal(true)}
                                className="inline-flex items-center gap-1.5 px-4 py-2 bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-bold rounded-xl shadow-xs transition"
                            >
                                <CreditCard className="w-4 h-4" />
                                <span>تسجيل دفعة / تحصيل</span>
                            </button>
                        )}

                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-1.5 px-4 py-2 bg-[#1E6CB6] hover:bg-[#15528A] text-white text-xs font-bold rounded-xl shadow-xs transition"
                        >
                            <Printer className="w-4 h-4" />
                            <span>طباعة الفاتورة</span>
                        </button>

                        <Link
                            href="/sales/all"
                            className="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                        >
                            <ArrowRight className="w-4 h-4" />
                            <span>العودة للمبيعات</span>
                        </Link>
                    </div>
                </div>

                {/* Printable Invoice Container */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 space-y-6 shadow-2xs print:border-none print:p-0 print:shadow-none">
                    {/* Header */}
                    <div className="flex flex-col sm:flex-row justify-between items-start border-b border-slate-100 pb-5 gap-4">
                        <div>
                            <span className="text-xs uppercase tracking-wider text-[#1E6CB6] font-bold block mb-1">
                                فاتورة ضريبية مبسطة
                            </span>
                            <h1 className="text-2xl font-black text-slate-900 flex items-center gap-2">
                                <FileText className="w-6 h-6 text-[#1E6CB6]" />
                                <span className="font-mono">{sale.order_number}</span>
                            </h1>
                            <p className="text-slate-500 text-xs mt-1">
                                تاريخ الإصدار: <span className="font-bold text-slate-800 font-mono">{sale.date}</span>
                            </p>
                        </div>

                        <div className="text-left sm:text-right">
                            <span className="text-xs text-slate-500 block font-semibold mb-1">حالة السداد</span>
                            <span className={`inline-block font-bold text-xs px-3 py-1 rounded-full border ${
                                sale.payment_status === 'paid'
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : sale.payment_status === 'partial'
                                    ? 'bg-amber-50 text-amber-700 border-amber-200'
                                    : 'bg-rose-50 text-rose-700 border-rose-200'
                            }`}>
                                {sale.payment_status === 'paid' ? 'مدفوعة بالكامل' : sale.payment_status === 'partial' ? 'مدفوعة جزئياً' : 'آجلة (غير مدفوعة)'}
                            </span>
                        </div>
                    </div>

                    {/* Metadata Grid */}
                    <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        <div>
                            <span className="text-slate-500 block font-medium">العميل</span>
                            <span className="font-bold text-slate-900 text-xs block mt-0.5">
                                {sale.contact?.name || 'عميل نقدي'}
                            </span>
                            {sale.contact?.phone && <span className="text-slate-500 font-mono text-[11px]">{sale.contact.phone}</span>}
                        </div>

                        <div>
                            <span className="text-slate-500 block font-medium">الفرع</span>
                            <span className="font-bold text-slate-900 text-xs block mt-0.5">
                                {sale.branch?.name}
                            </span>
                        </div>

                        <div>
                            <span className="text-slate-500 block font-medium">المستودع المصدر</span>
                            <span className="font-bold text-slate-900 text-xs block mt-0.5">
                                {sale.warehouse?.name}
                            </span>
                        </div>

                        <div>
                            <span className="text-slate-500 block font-medium">المسؤول / البائع</span>
                            <span className="font-bold text-slate-900 text-xs block mt-0.5">
                                {sale.user?.name || '-'}
                            </span>
                        </div>
                    </div>

                    {/* Line Items Table */}
                    <div className="overflow-x-auto border border-slate-200 rounded-xl">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                <tr>
                                    <th className="px-3 py-2.5 w-10 text-center">#</th>
                                    <th className="px-3 py-2.5">المنتج / الصنف</th>
                                    <th className="px-3 py-2.5">الكمية</th>
                                    <th className="px-3 py-2.5">سعر الوحدة</th>
                                    <th className="px-3 py-2.5">الخصم</th>
                                    <th className="px-3 py-2.5">الضريبة</th>
                                    <th className="px-3 py-2.5">الإجمالي</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 bg-white">
                                {sale.lines?.map((line, idx) => (
                                    <tr key={line.id} className="hover:bg-slate-50/60">
                                        <td className="px-3 py-3 text-xs text-slate-400 font-mono text-center">{idx + 1}</td>
                                        <td className="px-3 py-3">
                                            <span className="font-bold block text-slate-900">{line.product?.name}</span>
                                            {line.variation && (
                                                <span className="text-[11px] text-slate-500 block">
                                                    النوع: {line.variation.name}
                                                </span>
                                            )}

                                            {/* Serial Badges */}
                                            {line.serials && line.serials.length > 0 && (
                                                <div className="flex flex-wrap gap-1.5 mt-1.5">
                                                    {line.serials.map((s) => (
                                                        <span
                                                            key={s.id}
                                                            className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-mono bg-blue-50 text-[#1E6CB6] border border-blue-100 font-bold"
                                                        >
                                                            <Hash className="w-3 h-3 text-[#1E6CB6] print:hidden" />
                                                            SN: {s.serial?.serial_number}
                                                            {s.serial?.imei1 && ` | IMEI: ${s.serial.imei1}`}
                                                        </span>
                                                    ))}
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-3 py-3 font-mono font-bold text-slate-800">
                                            {line.quantity} {line.product?.unit?.name || 'قطعة'}
                                        </td>
                                        <td className="px-3 py-3 font-mono font-semibold text-slate-800">{formatCurrency(line.unit_price)}</td>
                                        <td className="px-3 py-3 text-amber-700 font-mono font-semibold">
                                            {line.discount_amount > 0 ? `-${formatCurrency(line.discount_amount)}` : '0'}
                                        </td>
                                        <td className="px-3 py-3 text-slate-600 font-mono">{formatCurrency(line.tax_amount)}</td>
                                        <td className="px-3 py-3 font-mono font-bold text-emerald-700">{formatCurrency(line.total_amount)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {/* Summary Totals */}
                    <div className="flex flex-col sm:flex-row justify-between items-start gap-4 border-t border-slate-100 pt-4">
                        <div className="text-xs text-slate-500 max-w-sm">
                            {sale.notes && (
                                <p className="mb-2">
                                    <span className="font-bold text-slate-800">ملاحظات: </span>
                                    {sale.notes}
                                </p>
                            )}
                            <p>فاتورة مبيعات رسمية خاضعة للضريبة ومحدثة في نظام المحاسبة.</p>
                        </div>

                        <div className="w-full sm:w-72 space-y-2 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200">
                            <div className="flex justify-between text-slate-600 font-medium">
                                <span>المجموع الفرعي:</span>
                                <span className="font-bold text-slate-900 font-mono">{formatCurrency(sale.subtotal)}</span>
                            </div>

                            {sale.discount_amount > 0 && (
                                <div className="flex justify-between text-amber-700 font-semibold">
                                    <span>إجمالي الخصم:</span>
                                    <span className="font-bold font-mono">-{formatCurrency(sale.discount_amount)}</span>
                                </div>
                            )}

                            {sale.tax_amount > 0 && (
                                <div className="flex justify-between text-slate-600 font-medium">
                                    <span>ضريبة القيمة المضافة:</span>
                                    <span className="font-bold text-slate-900 font-mono">+{formatCurrency(sale.tax_amount)}</span>
                                </div>
                            )}

                            {sale.shipping_amount > 0 && (
                                <div className="flex justify-between text-slate-600 font-medium">
                                    <span>رسوم الشحن والتوصيل:</span>
                                    <span className="font-bold text-slate-900 font-mono">+{formatCurrency(sale.shipping_amount)}</span>
                                </div>
                            )}

                            <div className="flex justify-between text-sm font-bold text-slate-900 border-t border-slate-200 pt-2">
                                <span className="text-emerald-700">الإجمالي النهائي:</span>
                                <span className="text-emerald-700 font-mono font-black text-base">{formatCurrency(sale.total_amount)}</span>
                            </div>

                            <div className="flex justify-between text-xs font-semibold text-emerald-700">
                                <span>المسدد:</span>
                                <span className="font-mono">{formatCurrency(sale.paid_amount)}</span>
                            </div>

                            <div className="flex justify-between text-xs font-bold text-rose-700">
                                <span>المتبقي المستحق:</span>
                                <span className="font-mono">{formatCurrency(remainingAmount)}</span>
                            </div>
                        </div>
                    </div>

                    {/* Payments History Table */}
                    <div className="pt-6 border-t border-slate-100 print:hidden space-y-3">
                        <div className="flex items-center justify-between">
                            <h3 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                                <CreditCard className="w-4 h-4 text-[#1E6CB6]" />
                                <span>سجل دفعات ومقبوضات الفاتورة</span>
                            </h3>

                            {remainingAmount > 0 && (
                                <button
                                    type="button"
                                    onClick={() => setShowPaymentModal(true)}
                                    className="text-xs text-[#1E6CB6] hover:text-[#15528A] font-bold"
                                >
                                    + تسجيل دفعة جديدة
                                </button>
                            )}
                        </div>

                        {sale.payments?.length === 0 ? (
                            <p className="text-xs text-slate-500 py-3 bg-slate-50 rounded-xl text-center font-medium border border-slate-200">
                                لم يتم تسجيل أي دفعات نقدية أو بنكية لهذه الفاتورة بعد.
                            </p>
                        ) : (
                            <div className="overflow-x-auto border border-slate-200 rounded-xl">
                                <table className="w-full text-right text-xs">
                                    <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                        <tr>
                                            <th className="px-3 py-2">التاريخ</th>
                                            <th className="px-3 py-2">المبلغ</th>
                                            <th className="px-3 py-2">طريقة الدفع</th>
                                            <th className="px-3 py-2">المرجع</th>
                                            <th className="px-3 py-2">المسجل</th>
                                            <th className="px-3 py-2 text-center">حذف</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 bg-white text-slate-700">
                                        {sale.payments.map((p) => (
                                            <tr key={p.id} className="hover:bg-slate-50/60">
                                                <td className="px-3 py-2 font-mono font-semibold">{p.date}</td>
                                                <td className="px-3 py-2 font-bold font-mono text-emerald-700">{formatCurrency(p.amount)}</td>
                                                <td className="px-3 py-2 font-semibold">{p.payment_method?.name}</td>
                                                <td className="px-3 py-2 font-mono text-slate-500">{p.reference || '-'}</td>
                                                <td className="px-3 py-2">{p.creator?.name || '-'}</td>
                                                <td className="px-3 py-2 text-center">
                                                    <button
                                                        onClick={() => handleDeletePayment(p.id)}
                                                        className="text-slate-400 hover:text-rose-600 transition"
                                                        title="حذف الدفعة"
                                                    >
                                                        <Trash2 className="w-3.5 h-3.5" />
                                                    </button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>
                </div>

                {/* Add Payment Modal */}
                {showPaymentModal && (
                    <div className="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
                        <div className="bg-white border border-slate-200 rounded-2xl p-6 w-full max-w-md shadow-xl space-y-4 animate-in fade-in zoom-in duration-150">
                            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                                <h3 className="text-sm font-bold text-slate-900 flex items-center gap-2">
                                    <CreditCard className="w-4 h-4 text-[#1E6CB6]" />
                                    <span>تسجيل دفعة جديدة</span>
                                </h3>
                                <button
                                    onClick={() => setShowPaymentModal(false)}
                                    className="text-slate-400 hover:text-slate-700 p-1 rounded-lg transition"
                                >
                                    <X className="w-4 h-4" />
                                </button>
                            </div>

                            <form onSubmit={handleRecordPayment} className="space-y-4">
                                <div>
                                    <label className="text-xs font-bold text-slate-800 mb-1.5 block">تاريخ الدفعة *</label>
                                    <input
                                        type="date"
                                        value={paymentData.date}
                                        onChange={(e) => setPaymentData('date', e.target.value)}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 font-mono font-bold focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                        required
                                    />
                                    {paymentErrors.date && <p className="text-rose-600 text-xs mt-1 font-semibold">{paymentErrors.date}</p>}
                                </div>

                                <div>
                                    <label className="text-xs font-bold text-slate-800 mb-1.5 block">
                                        المبلغ (المتبقي: {formatCurrency(remainingAmount)}) *
                                    </label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        max={remainingAmount}
                                        value={paymentData.amount}
                                        onChange={(e) => setPaymentData('amount', e.target.value)}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 font-mono font-bold focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                        required
                                    />
                                    {paymentErrors.amount && <p className="text-rose-600 text-xs mt-1 font-semibold">{paymentErrors.amount}</p>}
                                </div>

                                <div>
                                    <label className="text-xs font-bold text-slate-800 mb-1.5 block">طريقة الدفع *</label>
                                    <select
                                        value={paymentData.payment_method_id}
                                        onChange={(e) => setPaymentData('payment_method_id', e.target.value)}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition font-semibold"
                                        required
                                    >
                                        {paymentMethods.map((pm) => (
                                            <option key={pm.id} value={pm.id}>{pm.name}</option>
                                        ))}
                                    </select>
                                    {paymentErrors.payment_method_id && <p className="text-rose-600 text-xs mt-1 font-semibold">{paymentErrors.payment_method_id}</p>}
                                </div>

                                <div>
                                    <label className="text-xs font-bold text-slate-800 mb-1.5 block">رقم المرجع / الإيصال</label>
                                    <input
                                        type="text"
                                        value={paymentData.reference}
                                        onChange={(e) => setPaymentData('reference', e.target.value)}
                                        placeholder="رقم الحوالة، إيصال الشبكة..."
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                    />
                                </div>

                                <div className="flex gap-2.5 pt-3 border-t border-slate-100">
                                    <button
                                        type="button"
                                        onClick={() => setShowPaymentModal(false)}
                                        className="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 transition"
                                    >
                                        إلغاء
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={paymentProcessing}
                                        className="flex-1 py-2 bg-[#F97316] hover:bg-[#EA580C] disabled:opacity-50 text-white font-bold rounded-xl text-xs shadow-xs transition"
                                    >
                                        {paymentProcessing ? 'جارِ الحفظ...' : 'تأكيد وحفظ الدفعة'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
