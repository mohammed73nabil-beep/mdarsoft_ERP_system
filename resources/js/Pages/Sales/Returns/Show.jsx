import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    CornerUpLeft,
    Printer,
    ArrowRight,
    Building2,
    Calendar,
    FileText,
    Hash,
    CheckCircle2,
    Edit2,
    Trash2,
    CreditCard,
    ListOrdered,
    Plus,
    X,
    AlertTriangle,
} from 'lucide-react';

export default function SaleReturnShow({ saleReturn, activities = [], paymentMethods = [] }) {
    const subtotal = Number(saleReturn.subtotal || saleReturn.total_amount || 0);
    const discount = Number(saleReturn.discount_amount || 0);
    const tax = Number(saleReturn.tax_amount || 0);
    const total = Number(saleReturn.total_amount || 0);
    const paid = Number(saleReturn.paid_amount || 0);
    const due = Math.max(0, total - paid);

    // Modals
    const [editModalOpen, setEditModalOpen] = useState(false);
    const [editForm, setEditForm] = useState({
        date: saleReturn.date || '',
        refund_method: saleReturn.refund_method || 'cash',
        status: saleReturn.status || 'confirmed',
        notes: saleReturn.notes || '',
    });

    const [deleteModalOpen, setDeleteModalOpen] = useState(false);

    const [paymentModalOpen, setPaymentModalOpen] = useState(false);
    const [paymentForm, setPaymentForm] = useState({
        amount: due > 0 ? due : total,
        payment_method_id: paymentMethods[0]?.id || '',
        date: new Date().toISOString().slice(0, 10),
        reference: '',
        notes: '',
    });

    const [viewPaymentsModalOpen, setViewPaymentsModalOpen] = useState(false);

    const handleEditSubmit = (e) => {
        e.preventDefault();
        router.put(`/sales/returns/${saleReturn.id}`, editForm, {
            onSuccess: () => setEditModalOpen(false),
        });
    };

    const handleDeleteSubmit = () => {
        router.delete(`/sales/returns/${saleReturn.id}`, {
            onSuccess: () => router.visit('/sales/returns'),
        });
    };

    const handlePaymentSubmit = (e) => {
        e.preventDefault();
        router.post(`/sales/returns/${saleReturn.id}/payments`, paymentForm, {
            onSuccess: () => {
                setPaymentModalOpen(false);
                router.reload();
            },
        });
    };

    const handleDeletePayment = (paymentId) => {
        if (!confirm('هل أنت متأكد من حذف هذا القسط؟')) return;
        router.delete(`/sales/returns/payments/${paymentId}`, {
            onSuccess: () => router.reload(),
        });
    };

    return (
        <AppLayout title={`مرتجع مبيعات ${saleReturn.return_number}`}>
            <Head title={`مرتجع مبيعات ${saleReturn.return_number}`} />

            <div className="p-6 max-w-4xl mx-auto space-y-6">
                {/* Actions & Navigation (Hidden on Print) */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <Link
                        href="/sales/returns"
                        className="inline-flex items-center gap-1.5 text-slate-600 hover:text-slate-900 text-sm font-semibold transition-colors"
                    >
                        <ArrowRight className="w-4 h-4" />
                        العودة لقائمة المرتجعات
                    </Link>

                    <div className="flex flex-wrap items-center gap-2">
                        {/* أزرار العمليات السريعة المنبثقة */}
                        <button
                            type="button"
                            onClick={() => setEditModalOpen(true)}
                            className="inline-flex items-center gap-1 px-3 py-2 bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 text-xs font-bold rounded-xl transition"
                        >
                            <Edit2 className="w-3.5 h-3.5" />
                            <span>تعديل المرتجع</span>
                        </button>

                        <button
                            type="button"
                            onClick={() => setPaymentModalOpen(true)}
                            className="inline-flex items-center gap-1 px-3 py-2 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 text-xs font-bold rounded-xl transition"
                        >
                            <Plus className="w-3.5 h-3.5" />
                            <span>إضافة قسط</span>
                        </button>

                        <button
                            type="button"
                            onClick={() => setViewPaymentsModalOpen(true)}
                            className="inline-flex items-center gap-1 px-3 py-2 bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200 text-xs font-bold rounded-xl transition"
                        >
                            <ListOrdered className="w-3.5 h-3.5" />
                            <span>عرض المدفوعات</span>
                        </button>

                        <button
                            type="button"
                            onClick={() => setDeleteModalOpen(true)}
                            className="inline-flex items-center gap-1 px-3 py-2 bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 text-xs font-bold rounded-xl transition"
                        >
                            <Trash2 className="w-3.5 h-3.5" />
                            <span>حذف</span>
                        </button>

                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-1.5 px-4 py-2 bg-[#1E6CB6] hover:bg-[#165896] text-white text-xs font-bold rounded-xl shadow-xs transition"
                        >
                            <Printer className="w-4 h-4" />
                            <span>طباعة إشعار الدائن</span>
                        </button>
                    </div>
                </div>

                {/* Printable Container */}
                <div className="bg-white border border-slate-200 rounded-2xl p-8 space-y-6 shadow-xs print:border-none print:p-0">
                    <div className="flex justify-between items-start border-b border-slate-200 pb-6">
                        <div>
                            <span className="text-xs uppercase tracking-wider text-rose-600 font-bold block mb-1">
                                إشعار دائن (مرتجع مبيعات)
                            </span>
                            <h1 className="text-2xl font-black text-slate-900 flex items-center gap-2">
                                <CornerUpLeft className="w-7 h-7 text-rose-600" />
                                {saleReturn.return_number}
                            </h1>
                            <p className="text-slate-500 text-xs mt-1">
                                تاريخ المرتجع: <span className="font-semibold text-slate-900 font-mono" dir="ltr">{formatDate(saleReturn.date)}</span>
                            </p>
                        </div>

                        <div className="text-left">
                            <span className="text-xs text-slate-500 block">الفاتورة الأصلية</span>
                            <Link
                                href={`/sales/${saleReturn.original_sale?.id}`}
                                className="font-bold text-sm text-[#1E6CB6] hover:underline block mt-0.5"
                            >
                                {saleReturn.original_sale?.order_number || '-'}
                            </Link>
                        </div>
                    </div>

                    <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-100 text-xs">
                        <div>
                            <span className="text-slate-500 block">العميل</span>
                            <span className="font-bold text-slate-900 text-sm block mt-0.5">
                                {saleReturn.contact?.name || 'عميل نقدي'}
                            </span>
                        </div>

                        <div>
                            <span className="text-slate-500 block">الفرع</span>
                            <span className="font-bold text-slate-900 text-sm block mt-0.5">
                                {saleReturn.branch?.name || '-'}
                            </span>
                        </div>

                        <div>
                            <span className="text-slate-500 block">المستودع المستلم</span>
                            <span className="font-bold text-slate-900 text-sm block mt-0.5">
                                {saleReturn.warehouse?.name || '-'}
                            </span>
                        </div>

                        <div>
                            <span className="text-slate-500 block">طريقة الرد</span>
                            <span className="font-bold text-slate-900 text-sm block mt-0.5">
                                {saleReturn.refund_method === 'cash' ? 'نقداً' : saleReturn.refund_method === 'credit' ? 'رصيد حساب' : 'استبدال'}
                            </span>
                        </div>
                    </div>

                    {/* Lines Table */}
                    <div className="overflow-x-auto border border-slate-100 rounded-xl">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                <tr>
                                    <th className="px-3 py-2.5">#</th>
                                    <th className="px-3 py-2.5">اسم المنتج [التعيين]</th>
                                    <th className="px-3 py-2.5">سعر الوحدة</th>
                                    <th className="px-3 py-2.5">الكمية المرتجعة</th>
                                    <th className="px-3 py-2.5">الإجمالي الفرعي للمرتجع</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {saleReturn.lines?.map((line, idx) => (
                                    <tr key={line.id} className="text-slate-800">
                                        <td className="px-3 py-3 text-xs text-slate-500 font-mono">{idx + 1}</td>
                                        <td className="px-3 py-3">
                                            <span className="font-bold block text-slate-900">{line.product?.name}</span>
                                            {line.serials && line.serials.length > 0 && (
                                                <div className="flex flex-wrap gap-1.5 mt-1.5">
                                                    {line.serials.map((s) => (
                                                        <span
                                                            key={s.id}
                                                            className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-mono bg-amber-50 text-amber-800 border border-amber-200"
                                                        >
                                                            <Hash className="w-3 h-3 text-amber-600" />
                                                            SN: {s.serial?.serial_number}
                                                            {s.serial?.imei1 && ` | IMEI: ${s.serial.imei1}`}
                                                        </span>
                                                    ))}
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-3 py-3 font-mono">{formatCurrency(line.unit_price)}</td>
                                        <td className="px-3 py-3 font-bold">
                                            {parseFloat(line.quantity)} {line.product?.unit?.name || 'قطعة'}
                                        </td>
                                        <td className="px-3 py-3 font-bold font-mono text-slate-900">{formatCurrency(line.total_amount)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {/* الملاحظات المالية المباشرة (الملخص المالي المرجعي) */}
                    <div className="bg-slate-50 border border-slate-200 rounded-xl p-4 flex flex-col sm:flex-row justify-between gap-4">
                        <div className="text-xs text-slate-500 space-y-1">
                            <p className="font-semibold text-slate-700">ملاحظات المرتجع:</p>
                            <p>{saleReturn.notes || 'تم استرجاع البضاعة لمخزون المستودع وتحديث الحسابات المرتبطة.'}</p>
                        </div>

                        <div className="w-full sm:w-72 space-y-1.5 text-xs font-semibold">
                            <div className="flex justify-between text-slate-600">
                                <span>الإجمالي:</span>
                                <span className="font-mono text-slate-900">{formatCurrency(subtotal)}</span>
                            </div>
                            <div className="flex justify-between text-slate-600">
                                <span>خصم المرجع:</span>
                                <span className="font-mono text-rose-600">(-) {formatCurrency(discount)}</span>
                            </div>
                            <div className="flex justify-between text-slate-600">
                                <span>إجمالي ضريبة المرتجع:</span>
                                <span className="font-mono text-slate-900">(+) {formatCurrency(tax)}</span>
                            </div>
                            <div className="flex justify-between text-sm font-bold border-t border-slate-200 pt-2 text-slate-900">
                                <span>المبلغ المرجّع للعميل:</span>
                                <span className="font-mono text-rose-700">{formatCurrency(total)}</span>
                            </div>
                        </div>
                    </div>

                    {/* جدول أنشطة المرتجع (Activity Log) */}
                    <div className="space-y-2 pt-2">
                        <h3 className="text-xs font-bold text-slate-800">جدول أنشطة المرتجع</h3>
                        <div className="overflow-x-auto border border-slate-100 rounded-xl">
                            <table className="w-full text-right text-xs">
                                <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="px-3 py-2">تاريخ</th>
                                        <th className="px-3 py-2">خيار</th>
                                        <th className="px-3 py-2">بواسطة</th>
                                        <th className="px-3 py-2">ملاحظة</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {activities.length === 0 ? (
                                        <tr>
                                            <td colSpan={4} className="px-3 py-4 text-center text-slate-400">لا توجد سجلات نشاط</td>
                                        </tr>
                                    ) : (
                                        activities.map((act, i) => (
                                            <tr key={i} className="hover:bg-slate-50/50">
                                                <td className="px-3 py-2 font-mono text-slate-600" dir="ltr">{act.date}</td>
                                                <td className="px-3 py-2 font-bold text-slate-800">{act.action}</td>
                                                <td className="px-3 py-2 text-slate-600">{act.user}</td>
                                                <td className="px-3 py-2 text-slate-500">{act.notes}</td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {/* Modals on Show Page */}
            {/* 1. Modal: تعديل المرتجع */}
            {editModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-xs">
                    <div className="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6 space-y-4">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h3 className="font-bold text-base text-slate-900 flex items-center gap-2">
                                <Edit2 className="w-5 h-5 text-blue-600" />
                                <span>تعديل المرتجع</span>
                            </h3>
                            <button onClick={() => setEditModalOpen(false)} className="text-slate-400 hover:text-slate-600">
                                <X className="w-5 h-5" />
                            </button>
                        </div>
                        <form onSubmit={handleEditSubmit} className="space-y-4 text-xs">
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">تاريخ المرتجع *</label>
                                <input
                                    type="date"
                                    required
                                    value={editForm.date}
                                    onChange={(e) => setEditForm({ ...editForm, date: e.target.value })}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-[#1E6CB6] outline-none"
                                />
                            </div>
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">طريقة استرداد المبلغ *</label>
                                <select
                                    value={editForm.refund_method}
                                    onChange={(e) => setEditForm({ ...editForm, refund_method: e.target.value })}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-[#1E6CB6] outline-none"
                                >
                                    <option value="cash">نقدي (Cash)</option>
                                    <option value="credit">رصيد بالآجل في حساب العميل (Credit)</option>
                                    <option value="replacement">استبدال بضاعة (Replacement)</option>
                                </select>
                            </div>
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">حالة المرتجع *</label>
                                <select
                                    value={editForm.status}
                                    onChange={(e) => setEditForm({ ...editForm, status: e.target.value })}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-[#1E6CB6] outline-none"
                                >
                                    <option value="confirmed">مؤكد ومستلم (Confirmed)</option>
                                    <option value="draft">مسودة (Draft)</option>
                                    <option value="cancelled">ملغي (Cancelled)</option>
                                </select>
                            </div>
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">ملاحظات</label>
                                <textarea
                                    rows="3"
                                    value={editForm.notes}
                                    onChange={(e) => setEditForm({ ...editForm, notes: e.target.value })}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-[#1E6CB6] outline-none"
                                />
                            </div>
                            <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
                                <button type="button" onClick={() => setEditModalOpen(false)} className="px-4 py-2 bg-slate-100 text-slate-600 rounded-xl font-bold">إلغاء</button>
                                <button type="submit" className="px-5 py-2 bg-[#1E6CB6] text-white rounded-xl font-bold">حفظ</button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* 2. Modal: حذف المرتجع */}
            {deleteModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-xs">
                    <div className="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6 space-y-4">
                        <div className="flex items-center gap-3 text-rose-600">
                            <AlertTriangle className="w-8 h-8 shrink-0" />
                            <div>
                                <h3 className="font-bold text-base text-slate-900">تأكيد حذف المرتجع</h3>
                                <p className="text-xs text-slate-500">هل أنت متأكد من رغبتك في حذف هذا المرتجع وكافة سجلاته نهائياً؟</p>
                            </div>
                        </div>
                        <div className="flex justify-end gap-2 pt-3">
                            <button type="button" onClick={() => setDeleteModalOpen(false)} className="px-4 py-2 bg-slate-100 text-slate-600 rounded-xl font-bold text-xs">تراجع</button>
                            <button type="button" onClick={handleDeleteSubmit} className="px-5 py-2 bg-rose-600 text-white rounded-xl font-bold text-xs">تأكيد الحذف</button>
                        </div>
                    </div>
                </div>
            )}

            {/* 3. Modal: إضافة قسط للمرتجع */}
            {paymentModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-xs">
                    <div className="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6 space-y-4">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h3 className="font-bold text-sm text-slate-900 flex items-center gap-2">
                                <CreditCard className="w-5 h-5 text-emerald-600" />
                                <span>إضافة قسط استرداد</span>
                            </h3>
                            <button onClick={() => setPaymentModalOpen(false)} className="text-slate-400 hover:text-slate-600">
                                <X className="w-5 h-5" />
                            </button>
                        </div>
                        <form onSubmit={handlePaymentSubmit} className="space-y-3 text-xs">
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">المبلغ المراد سداده *</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    required
                                    value={paymentForm.amount}
                                    onChange={(e) => setPaymentForm({ ...paymentForm, amount: e.target.value })}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-mono font-bold text-emerald-700 focus:ring-2 focus:ring-emerald-500 outline-none"
                                />
                            </div>
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">طريقة الدفع *</label>
                                <select
                                    required
                                    value={paymentForm.payment_method_id}
                                    onChange={(e) => setPaymentForm({ ...paymentForm, payment_method_id: e.target.value })}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500 outline-none"
                                >
                                    {paymentMethods.map((pm) => (
                                        <option key={pm.id} value={pm.id}>{pm.name}</option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">تاريخ السداد *</label>
                                <input
                                    type="date"
                                    required
                                    value={paymentForm.date}
                                    onChange={(e) => setPaymentForm({ ...paymentForm, date: e.target.value })}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500 outline-none"
                                />
                            </div>
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">الرقم المرجعي</label>
                                <input
                                    type="text"
                                    value={paymentForm.reference}
                                    onChange={(e) => setPaymentForm({ ...paymentForm, reference: e.target.value })}
                                    placeholder="اختياري..."
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500 outline-none"
                                />
                            </div>
                            <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
                                <button type="button" onClick={() => setPaymentModalOpen(false)} className="px-4 py-2 bg-slate-100 text-slate-600 rounded-xl font-bold">إلغاء</button>
                                <button type="submit" className="px-5 py-2 bg-emerald-600 text-white rounded-xl font-bold">حفظ القسط</button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* 4. Modal: عرض مدفوعات المرتجع كجدول أقساط منفصل */}
            {viewPaymentsModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-xs">
                    <div className="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-2xl p-6 space-y-4">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h3 className="font-bold text-base text-slate-900 flex items-center gap-2">
                                <ListOrdered className="w-5 h-5 text-amber-600" />
                                <span>سجل أقساط ومدفوعات المرتجع</span>
                            </h3>
                            <button onClick={() => setViewPaymentsModalOpen(false)} className="text-slate-400 hover:text-slate-600">
                                <X className="w-5 h-5" />
                            </button>
                        </div>
                        <div className="grid grid-cols-3 gap-3 bg-slate-50 rounded-xl p-3 text-center text-xs">
                            <div>
                                <span className="text-slate-500 block">إجمالي المرتجع</span>
                                <span className="font-bold font-mono text-slate-900 text-sm">{formatCurrency(total)}</span>
                            </div>
                            <div>
                                <span className="text-emerald-600 block">المسدد فعلياً</span>
                                <span className="font-bold font-mono text-emerald-700 text-sm">{formatCurrency(paid)}</span>
                            </div>
                            <div>
                                <span className="text-rose-600 block">المتبقي المطلوب</span>
                                <span className="font-bold font-mono text-rose-700 text-sm">{formatCurrency(due)}</span>
                            </div>
                        </div>
                        <div className="overflow-x-auto rounded-xl border border-slate-200 max-h-64">
                            <table className="w-full text-right text-xs">
                                <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="px-3 py-2"># المرجع</th>
                                        <th className="px-3 py-2">التاريخ</th>
                                        <th className="px-3 py-2">المبلغ</th>
                                        <th className="px-3 py-2">طريقة الدفع</th>
                                        <th className="px-3 py-2">المستخدم</th>
                                        <th className="px-3 py-2 text-center">إجراء</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {(!saleReturn.payments || saleReturn.payments.length === 0) ? (
                                        <tr>
                                            <td colSpan={6} className="px-4 py-8 text-center text-slate-400">لا توجد أقساط مسددة لهذا المرتجع بعد.</td>
                                        </tr>
                                    ) : (
                                        saleReturn.payments.map((pmt) => (
                                            <tr key={pmt.id} className="hover:bg-slate-50/70">
                                                <td className="px-3 py-2 font-mono font-bold text-[#1E6CB6]">{pmt.reference || `#PAY-${pmt.id}`}</td>
                                                <td className="px-3 py-2 font-mono text-slate-600">{pmt.date}</td>
                                                <td className="px-3 py-2 font-mono font-bold text-emerald-700">{formatCurrency(pmt.amount)}</td>
                                                <td className="px-3 py-2 text-slate-700">{pmt.payment_method?.name || 'نقدي'}</td>
                                                <td className="px-3 py-2 text-slate-600">{pmt.user?.name || '—'}</td>
                                                <td className="px-3 py-2 text-center">
                                                    <button onClick={() => handleDeletePayment(pmt.id)} className="p-1 text-rose-600 hover:bg-rose-50 rounded">
                                                        <Trash2 className="w-3.5 h-3.5" />
                                                    </button>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <div className="flex justify-between items-center pt-3 border-t border-slate-100">
                            <button
                                type="button"
                                onClick={() => {
                                    setViewPaymentsModalOpen(false);
                                    setPaymentModalOpen(true);
                                }}
                                className="px-4 py-2 bg-emerald-600 text-white rounded-xl text-xs font-bold flex items-center gap-1.5"
                            >
                                <Plus className="w-4 h-4" />
                                <span>إضافة قسط جديد</span>
                            </button>
                            <button type="button" onClick={() => setViewPaymentsModalOpen(false)} className="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-bold">إغلاق</button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
