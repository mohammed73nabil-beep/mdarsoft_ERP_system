import React, { useState } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    ShoppingBag,
    Printer,
    DollarSign,
    CornerUpLeft,
    CheckCircle2,
    Clock,
    AlertCircle,
    UserCheck,
    Building2,
    Warehouse,
    Calendar,
    ArrowRight,
    Plus,
    Trash2,
    Barcode,
    FileText,
    CreditCard,
    X,
} from 'lucide-react';

export default function PurchaseShow({
    order,
    paymentMethods = [],
    treasuries = [],
    bankAccounts = [],
}) {
    const [showPaymentModal, setShowPaymentModal] = useState(false);
    const [showReceiveModal, setShowReceiveModal] = useState(false);
    const [serialInputs, setSerialInputs] = useState({});
    const [receiveError, setReceiveError] = useState('');
    const [receiving, setReceiving] = useState(false);

    const serialTrackedLines = (order.lines || []).filter(
        (line) => line.product?.tracking_type === 'serial'
    );

    const remainingDue = Math.max(0, Number(order.total_amount) - Number(order.paid_amount));

    // Form for recording payment
    const paymentForm = useForm({
        date: new Date().toISOString().split('T')[0],
        amount: remainingDue > 0 ? remainingDue : 0,
        payment_method_id: paymentMethods[0]?.id || '',
        treasury_id: treasuries[0]?.id || '',
        bank_account_id: bankAccounts[0]?.id || '',
        reference: '',
        notes: '',
    });

    const handlePaymentSubmit = (e) => {
        e.preventDefault();
        paymentForm.post(`/purchases/${order.id}/payments`, {
            onSuccess: () => {
                setShowPaymentModal(false);
                paymentForm.reset();
            },
        });
    };

    const handleDeletePayment = (paymentId) => {
        if (confirm('هل أنت متأكد من إلغاء وحذف هذه الدفعة؟')) {
            router.delete(`/purchases/payments/${paymentId}`);
        }
    };

    const handleReceiveOrder = () => {
        if (serialTrackedLines.length === 0) {
            if (confirm('هل أنت متأكد من استلام بضاعة أمر الشراء وتوريدها إلى المخزن؟')) {
                router.post(`/purchases/${order.id}/receive`, {}, {
                    onSuccess: () => setShowReceiveModal(false),
                });
            }
            return;
        }

        const initial = {};
        serialTrackedLines.forEach((line) => {
            const count = Math.max(1, parseInt(line.quantity, 10) || 1);
            initial[line.id] = Array.from({ length: count }, () => ({
                serial_number: '',
                imei1: '',
                imei2: '',
            }));
        });
        setSerialInputs(initial);
        setReceiveError('');
        setShowReceiveModal(true);
    };

    const updateSerialField = (lineId, idx, field, value) => {
        setSerialInputs((prev) => ({
            ...prev,
            [lineId]: (prev[lineId] || []).map((row, i) =>
                i === idx ? { ...row, [field]: value } : row
            ),
        }));
    };

    const handleSerialKeyDown = (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const inputs = Array.from(document.querySelectorAll('[data-serial-input="true"]'));
        const currentIndex = inputs.indexOf(e.currentTarget);
        if (currentIndex >= 0 && currentIndex < inputs.length - 1) {
            inputs[currentIndex + 1].focus();
        }
    };

    const handleSerialReceiveSubmit = (e) => {
        e.preventDefault();
        setReceiveError('');

        const seenSerials = new Set();
        const seenImei1 = new Set();
        const receiveData = {};

        for (const line of serialTrackedLines) {
            const rows = serialInputs[line.id] || [];
            const cleaned = [];
            for (let i = 0; i < rows.length; i++) {
                const sn = (rows[i].serial_number || '').trim();
                const imei1 = (rows[i].imei1 || '').trim();
                const imei2 = (rows[i].imei2 || '').trim();

                if (!sn) {
                    setReceiveError(`يرجى إدخال الرقم التسلسلي رقم ${i + 1} للصنف "${line.product?.name || line.id}".`);
                    return;
                }
                if (seenSerials.has(sn)) {
                    setReceiveError(`الرقم التسلسلي (${sn}) مكرر. يجب أن يكون كل رقم تسلسلي فريداً.`);
                    return;
                }
                seenSerials.add(sn);

                if (imei1) {
                    if (seenImei1.has(imei1)) {
                        setReceiveError(`رقم IMEI1 (${imei1}) مكرر.`);
                        return;
                    }
                    seenImei1.add(imei1);
                }

                cleaned.push({
                    serial_number: sn,
                    imei1: imei1 || null,
                    imei2: imei2 || null,
                });
            }
            receiveData[line.id] = { serials: cleaned };
        }

        router.post(`/purchases/${order.id}/receive`, { receive_data: receiveData }, {
            onStart: () => setReceiving(true),
            onFinish: () => setReceiving(false),
            onSuccess: () => setShowReceiveModal(false),
            onError: (errors) => {
                const firstErr = Object.values(errors || {})[0];
                setReceiveError(
                    Array.isArray(firstErr) ? firstErr[0] : (firstErr || 'تعذر استلام أمر الشراء، يرجى مراجعة البيانات.')
                );
            },
        });
    };

    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    const printInvoice = () => {
        window.print();
    };

    return (
        <AppLayout>
            <Head title={`فاتورة مشتريات #${order.order_number}`} />

            <div className="space-y-6 text-sm text-right">
                {/* Screen Header (Hidden on print) */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs print:hidden">
                    <div className="flex items-center gap-3.5">
                        <Link
                            href="/purchases/list"
                            className="p-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition"
                            title="العودة للقائمة"
                        >
                            <ArrowRight className="w-5 h-5" />
                        </Link>
                        <div>
                            <div className="flex items-center gap-2.5">
                                <h1 className="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                                    فاتورة مشتريات #{order.order_number}
                                </h1>
                                <span className={`inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold ${
                                    order.status === 'received'
                                        ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                        : 'bg-amber-50 text-amber-700 border border-amber-200'
                                }`}>
                                    {order.status === 'received' ? 'مستلم بالمخزن' : 'بانتظار الاستلام'}
                                </span>
                            </div>
                            <p className="text-xs sm:text-sm font-medium text-slate-500 mt-0.5">تاريخ الفاتورة: {order.date}</p>
                        </div>
                    </div>

                    <div className="flex items-center flex-wrap gap-2.5">
                        <button
                            type="button"
                            onClick={printInvoice}
                            className="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-bold rounded-xl transition cursor-pointer"
                        >
                            <Printer className="w-4 h-4 text-slate-600" />
                            طباعة الفاتورة
                        </button>

                        {order.status === 'confirmed' && (
                            <button
                                type="button"
                                onClick={handleReceiveOrder}
                                className="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer"
                            >
                                <CheckCircle2 className="w-4 h-4" />
                                استلام البضاعة
                            </button>
                        )}

                        {order.status === 'received' && (
                            <Link
                                href={`/purchases/returns/create?order_id=${order.id}`}
                                className="inline-flex items-center gap-2 px-4 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs sm:text-sm font-bold rounded-xl border border-rose-200 transition"
                            >
                                <CornerUpLeft className="w-4 h-4 text-rose-600" />
                                إنشاء مرتجع
                            </Link>
                        )}

                        {remainingDue > 0 && (
                            <button
                                type="button"
                                onClick={() => setShowPaymentModal(true)}
                                className="inline-flex items-center gap-2 px-5 py-2.5 bg-[#1E6CB6] hover:bg-[#185590] text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer"
                            >
                                <DollarSign className="w-4 h-4" />
                                تسجيل سداد
                            </button>
                        )}
                    </div>
                </div>

                {/* Printable Invoice Container - White theme */}
                <div className="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-xs space-y-6 print:border-none print:shadow-none print:p-0">
                    {/* Invoice Printable Header */}
                    <div className="flex flex-col sm:flex-row justify-between items-start border-b border-slate-200 pb-6 gap-4">
                        <div>
                            <div className="text-2xl sm:text-3xl font-black text-slate-900">فاتورة مشتريات</div>
                            <div className="text-xs sm:text-sm text-slate-500 font-mono font-bold mt-1">
                                رقم: {order.order_number}
                            </div>
                            <div className="text-xs text-slate-500 font-medium mt-0.5">
                                التاريخ: {order.date}
                            </div>
                        </div>

                        <div className="text-left sm:text-right text-xs space-y-1 text-slate-600">
                            <div className="font-bold text-slate-900 text-sm">
                                {order.branch?.name || 'الفرع الرئيسي'}
                            </div>
                            <div>المستودع: <span className="font-bold text-slate-800">{order.warehouse?.name || 'المستودع الرئيسي'}</span></div>
                            <div>المسؤول: <span className="font-bold text-slate-800">{order.user?.name || 'مدير النظام'}</span></div>
                        </div>
                    </div>

                    {/* Parties info cards */}
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div className="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                            <div className="text-xs font-bold text-emerald-700 flex items-center gap-1.5">
                                <UserCheck className="w-3.5 h-3.5" />
                                بيانات المورد
                            </div>
                            <div className="text-base font-black text-slate-900">
                                {order.contact?.name || 'مورد عام'}
                            </div>
                            <div className="text-xs text-slate-600 font-medium">
                                هاتف: {order.contact?.phone || '—'}
                            </div>
                            <div className="text-xs text-slate-600 font-medium">
                                الرقم الضريبي: {order.contact?.tax_number || '—'}
                            </div>
                        </div>

                        <div className="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                            <div className="text-xs font-bold text-indigo-700 flex items-center gap-1.5">
                                <CreditCard className="w-3.5 h-3.5" />
                                الحالة المالية للفاتورة
                            </div>
                            <div className="flex items-center justify-between text-xs">
                                <span className="text-slate-600 font-medium">إجمالي الفاتورة:</span>
                                <span className="font-bold text-slate-900 font-mono text-sm">{formatCurrency(order.total_amount)}</span>
                            </div>
                            <div className="flex items-center justify-between text-xs">
                                <span className="text-slate-600 font-medium">المسدد للمورد:</span>
                                <span className="font-bold text-emerald-700 font-mono text-sm">{formatCurrency(order.paid_amount)}</span>
                            </div>
                            <div className="flex items-center justify-between text-xs pt-1 border-t border-slate-200">
                                <span className="text-slate-700 font-bold">المتبقي المطلوب:</span>
                                <span className="font-black text-rose-700 font-mono text-sm">{formatCurrency(remainingDue)}</span>
                            </div>
                        </div>
                    </div>

                    {/* Items Table */}
                    <div className="border border-slate-200 rounded-xl overflow-hidden">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold select-none">
                                <tr>
                                    <th className="py-3 px-4 w-12 text-center">#</th>
                                    <th className="py-3 px-4">الصنف / المنتج</th>
                                    <th className="py-3 px-4 text-center">الكمية</th>
                                    <th className="py-3 px-4 text-center">المستلم</th>
                                    <th className="py-3 px-4">سعر الوحدة</th>
                                    <th className="py-3 px-4">الخصم</th>
                                    <th className="py-3 px-4">الضريبة</th>
                                    <th className="py-3 px-4 text-left">الإجمالي</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 text-slate-700 font-medium">
                                {order.lines?.map((line, index) => (
                                    <tr key={line.id} className="hover:bg-slate-50/70 transition">
                                        <td className="py-3 px-4 text-center font-mono font-bold text-slate-400">{index + 1}</td>
                                        <td className="py-3 px-4">
                                            <div className="font-bold text-slate-900">
                                                {line.product?.name || 'صنف'}
                                            </div>
                                            {line.product?.sku && (
                                                <div className="text-[11px] font-mono text-slate-400">
                                                    SKU: {line.product.sku}
                                                </div>
                                            )}
                                            {line.variation && (
                                                <div className="text-[11px] text-slate-500 font-medium">
                                                    السمة: {line.variation.name}
                                                </div>
                                            )}
                                            {line.serials && line.serials.length > 0 && (
                                                <div className="mt-1 flex flex-wrap gap-1">
                                                    {line.serials.map((s) => (
                                                        <span key={s.id} className="px-1.5 py-0.5 rounded bg-slate-100 text-teal-800 text-[10px] font-mono border border-slate-200">
                                                            {s.serial?.serial_number}
                                                        </span>
                                                    ))}
                                                </div>
                                            )}
                                        </td>
                                        <td className="py-3 px-4 text-center font-mono font-bold text-slate-900">{Number(line.quantity)}</td>
                                        <td className="py-3 px-4 text-center font-mono font-bold text-emerald-700">
                                            {order.status === 'received' ? Number(line.quantity) : 0}
                                        </td>
                                        <td className="py-3 px-4 font-mono text-slate-700">{formatCurrency(line.unit_cost)}</td>
                                        <td className="py-3 px-4 font-mono text-slate-400">{Number(line.discount_amount || 0) > 0 ? formatCurrency(line.discount_amount) : '—'}</td>
                                        <td className="py-3 px-4 font-mono text-amber-700">{formatCurrency(line.tax_amount)}</td>
                                        <td className="py-3 px-4 text-left font-mono font-black text-slate-900">{formatCurrency(line.total_amount)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {/* Summary Totals */}
                    <div className="flex flex-col sm:flex-row justify-between items-start gap-6 pt-4 border-t border-slate-200">
                        <div className="text-xs text-slate-500 space-y-1 max-w-sm">
                            <div className="font-bold text-slate-700 mb-1">ملاحظات الفاتورة:</div>
                            <p className="bg-slate-50 p-3 rounded-xl border border-slate-200 text-slate-700 leading-relaxed font-medium">
                                {order.notes || 'لا توجد ملاحظات مسجلة على هذه الفاتورة.'}
                            </p>
                        </div>

                        <div className="w-full sm:w-80 space-y-2 text-xs">
                            <div className="flex justify-between py-1 text-slate-600 font-medium">
                                <span>المجموع الفرعي (قبل الضريبة):</span>
                                <span className="font-mono font-bold text-slate-900">{formatCurrency(order.subtotal)}</span>
                            </div>
                            {Number(order.discount_amount || 0) > 0 && (
                                <div className="flex justify-between py-1 text-rose-700 font-medium">
                                    <span>الخصم العام:</span>
                                    <span className="font-mono font-bold">-{formatCurrency(order.discount_amount)}</span>
                                </div>
                            )}
                            <div className="flex justify-between py-1 text-amber-700 font-medium">
                                <span>ضريبة القيمة المضافة (15%):</span>
                                <span className="font-mono font-bold">{formatCurrency(order.tax_amount)}</span>
                            </div>
                            {Number(order.shipping_charges || order.shipping_amount || 0) > 0 && (
                                <div className="flex justify-between py-1 text-slate-600 font-medium">
                                    <span>مصاريف الشحن:</span>
                                    <span className="font-mono font-bold">+{formatCurrency(order.shipping_charges || order.shipping_amount)}</span>
                                </div>
                            )}
                            <div className="flex justify-between py-2.5 border-t-2 border-slate-200 text-sm font-black text-slate-900">
                                <span>الصافي النهائي:</span>
                                <span className="font-mono text-base text-[#1E6CB6]">{formatCurrency(order.total_amount)}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Payments Section */}
                <div className="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 space-y-4 print:hidden">
                    <div className="flex items-center justify-between border-b border-slate-100 pb-4">
                        <h2 className="text-base font-black text-slate-900 flex items-center gap-2">
                            <CreditCard className="w-5 h-5 text-emerald-600" />
                            سجل الدفعات وسندات السداد المسجلة
                        </h2>
                        {remainingDue > 0 && (
                            <button
                                type="button"
                                onClick={() => setShowPaymentModal(true)}
                                className="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-xs cursor-pointer"
                            >
                                <Plus className="w-4 h-4" />
                                إضافة دفعة
                            </button>
                        )}
                    </div>

                    {order.payments && order.payments.length > 0 ? (
                        <div className="border border-slate-200 rounded-xl overflow-hidden">
                            <table className="w-full text-right text-xs">
                                <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold">
                                    <tr>
                                        <th className="py-2.5 px-3">رقم السند</th>
                                        <th className="py-2.5 px-3">التاريخ</th>
                                        <th className="py-2.5 px-3">طريقة الدفع</th>
                                        <th className="py-2.5 px-3">الحساب / الخزينة</th>
                                        <th className="py-2.5 px-3">المبلغ</th>
                                        <th className="py-2.5 px-3 text-center">إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 text-slate-700 font-medium">
                                    {order.payments.map((p) => (
                                        <tr key={p.id} className="hover:bg-slate-50/70 transition">
                                            <td className="py-2.5 px-3 font-mono font-bold text-slate-900">{p.reference || `PP-${p.id}`}</td>
                                            <td className="py-2.5 px-3 font-mono text-slate-600">{p.date}</td>
                                            <td className="py-2.5 px-3">{p.payment_method?.name || 'نقداً'}</td>
                                            <td className="py-2.5 px-3 text-slate-600">{p.treasury?.name || p.bank_account?.bank_name || '—'}</td>
                                            <td className="py-2.5 px-3 font-mono font-black text-emerald-700">{formatCurrency(p.amount)}</td>
                                            <td className="py-2.5 px-3 text-center">
                                                <button
                                                    type="button"
                                                    onClick={() => handleDeletePayment(p.id)}
                                                    className="p-1 hover:bg-rose-50 text-slate-400 hover:text-rose-600 rounded transition cursor-pointer"
                                                    title="حذف السند"
                                                >
                                                    <Trash2 className="w-3.5 h-3.5" />
                                                </button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <div className="py-8 text-center text-slate-400 font-medium text-xs">
                            لم يتم تسجيل أي مدفوعات لهذه الفاتورة حتى الآن.
                        </div>
                    )}
                </div>

                {/* Add Payment Modal */}
                {showPaymentModal && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/40 backdrop-blur-xs">
                        <div className="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-md w-full p-6 space-y-4">
                            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                                <h3 className="text-base font-bold text-slate-900 flex items-center gap-2">
                                    <DollarSign className="w-5 h-5 text-emerald-600" />
                                    تسجيل سداد لفاتورة #{order.order_number}
                                </h3>
                                <button
                                    onClick={() => setShowPaymentModal(false)}
                                    className="p-1 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition cursor-pointer"
                                >
                                    <X className="w-5 h-5" />
                                </button>
                            </div>

                            <form onSubmit={handlePaymentSubmit} className="space-y-3.5 text-xs">
                                <div>
                                    <label className="block font-bold text-slate-700 mb-1">المبلغ المطلوب سداده *</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        max={remainingDue}
                                        value={paymentForm.data.amount}
                                        onChange={(e) => paymentForm.setData('amount', e.target.value)}
                                        className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                                        required
                                    />
                                    <span className="text-[11px] text-slate-400 mt-0.5 block">المتبقي غير المسدد: {formatCurrency(remainingDue)}</span>
                                </div>

                                <div>
                                    <label className="block font-bold text-slate-700 mb-1">تاريخ السداد *</label>
                                    <input
                                        type="date"
                                        value={paymentForm.data.date}
                                        onChange={(e) => paymentForm.setData('date', e.target.value)}
                                        className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                                        required
                                    />
                                </div>

                                <div>
                                    <label className="block font-bold text-slate-700 mb-1">طريقة الدفع *</label>
                                    <select
                                        value={paymentForm.data.payment_method_id}
                                        onChange={(e) => paymentForm.setData('payment_method_id', e.target.value)}
                                        className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                                        required
                                    >
                                        {paymentMethods.map((m) => (
                                            <option key={m.id} value={m.id}>{m.name}</option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className="block font-bold text-slate-700 mb-1">الخزينة</label>
                                    <select
                                        value={paymentForm.data.treasury_id}
                                        onChange={(e) => paymentForm.setData('treasury_id', e.target.value)}
                                        className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                                    >
                                        <option value="">لا أحد</option>
                                        {treasuries.map((t) => (
                                            <option key={t.id} value={t.id}>{t.name}</option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className="block font-bold text-slate-700 mb-1">ملاحظات السداد</label>
                                    <textarea
                                        rows={2}
                                        value={paymentForm.data.notes}
                                        onChange={(e) => paymentForm.setData('notes', e.target.value)}
                                        className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                                        placeholder="رقم الشيك أو الملاحظات..."
                                    />
                                </div>

                                <div className="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                                    <button
                                        type="button"
                                        onClick={() => setShowPaymentModal(false)}
                                        className="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition cursor-pointer"
                                    >
                                        إلغاء
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={paymentForm.processing}
                                        className="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl transition shadow-xs cursor-pointer"
                                    >
                                        {paymentForm.processing ? 'جارٍ الحفظ...' : 'حفظ السداد'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                )}

                {/* Modal: Receive Serials */}
                {showReceiveModal && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4 print:hidden" dir="rtl">
                        <div className="bg-white rounded-2xl border border-slate-200 w-full max-w-3xl max-h-[90vh] flex flex-col shadow-xl overflow-hidden">
                            <div className="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                                <h3 className="text-base font-bold text-slate-900 flex items-center gap-2">
                                    <Barcode className="w-5 h-5 text-emerald-600" />
                                    مسح وإدخال الأرقام التسلسلية للاستلام — {order.order_number}
                                </h3>
                                <button
                                    type="button"
                                    onClick={() => setShowReceiveModal(false)}
                                    className="text-slate-400 hover:text-slate-600 transition p-1 cursor-pointer"
                                >
                                    <X className="w-5 h-5" />
                                </button>
                            </div>

                            <form onSubmit={handleSerialReceiveSubmit} className="flex flex-col overflow-hidden">
                                <div className="p-5 space-y-5 overflow-y-auto text-sm">
                                    {receiveError && (
                                        <div className="p-3 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-sm font-medium flex items-center gap-2">
                                            <AlertCircle className="w-4 h-4 shrink-0" />
                                            <span>{receiveError}</span>
                                        </div>
                                    )}

                                    {serialTrackedLines.map((line) => (
                                        <div key={line.id} className="border border-slate-200 rounded-xl overflow-hidden bg-slate-50/40">
                                            <div className="px-4 py-3 bg-slate-100/80 border-b border-slate-200 flex items-center justify-between">
                                                <div className="font-bold text-slate-900 text-sm">
                                                    {line.product?.name || 'صنف'}
                                                    {line.product?.sku && (
                                                        <span className="mr-2 font-mono text-xs text-slate-500">({line.product.sku})</span>
                                                    )}
                                                </div>
                                                <span className="px-2.5 py-0.5 bg-emerald-100 text-emerald-800 rounded-lg text-xs font-bold">
                                                    الكمية المطلوبة: {parseInt(line.quantity, 10) || 0}
                                                </span>
                                            </div>

                                            <div className="p-3 space-y-2.5">
                                                {(serialInputs[line.id] || []).map((row, idx) => (
                                                    <div key={idx} className="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center bg-white p-2.5 rounded-xl border border-slate-200">
                                                        <div className="sm:col-span-1 text-center font-mono font-bold text-slate-500 text-sm">
                                                            #{idx + 1}
                                                        </div>
                                                        <div className="sm:col-span-5">
                                                            <input
                                                                type="text"
                                                                dir="ltr"
                                                                data-serial-input="true"
                                                                value={row.serial_number}
                                                                onChange={(e) => updateSerialField(line.id, idx, 'serial_number', e.target.value)}
                                                                onKeyDown={handleSerialKeyDown}
                                                                placeholder="الرقم التسلسلي (Serial) *"
                                                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                                                                required
                                                            />
                                                        </div>
                                                        <div className="sm:col-span-3">
                                                            <input
                                                                type="text"
                                                                dir="ltr"
                                                                value={row.imei1}
                                                                onChange={(e) => updateSerialField(line.id, idx, 'imei1', e.target.value)}
                                                                placeholder="IMEI 1 (اختياري)"
                                                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                                                            />
                                                        </div>
                                                        <div className="sm:col-span-3">
                                                            <input
                                                                type="text"
                                                                dir="ltr"
                                                                value={row.imei2}
                                                                onChange={(e) => updateSerialField(line.id, idx, 'imei2', e.target.value)}
                                                                placeholder="IMEI 2 (اختياري)"
                                                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                                                            />
                                                        </div>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    ))}
                                </div>

                                <div className="px-5 py-3.5 border-t border-slate-100 bg-slate-50/70 flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        onClick={() => setShowReceiveModal(false)}
                                        className="px-4 py-2 text-sm bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition cursor-pointer"
                                    >
                                        إلغاء
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={receiving}
                                        className="px-5 py-2 text-sm bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl transition shadow-xs disabled:opacity-50 cursor-pointer"
                                    >
                                        {receiving ? 'جارٍ الاستلام...' : 'تأكيد الاستلام والتوريد'}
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
