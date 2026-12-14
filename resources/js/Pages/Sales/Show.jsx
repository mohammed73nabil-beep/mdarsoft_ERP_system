import React, { useState } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import ModalShell from '@/Components/Sales/ModalShell';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    ShoppingCart,
    Printer,
    CornerUpLeft,
    Building2,
    Warehouse,
    UserCheck,
    CreditCard,
    DollarSign,
    CheckCircle2,
    Clock,
    FileText,
    Trash2,
    Hash,
    ArrowRight,
    Copy,
    Download,
    Package,
    Activity,
    Layers,
    Share2,
    ExternalLink,
    Percent,
    Truck,
} from 'lucide-react';

export default function SaleShow({
    sale,
    timeline = [],
    paymentMethods = [],
    treasuries = [],
    bankAccounts = [],
}) {
    const [showPaymentModal, setShowPaymentModal] = useState(false);
    const [showSignedUrlModal, setShowSignedUrlModal] = useState(false);
    const [signedUrlData, setSignedUrlData] = useState({ url: '', expires_at: '' });
    const [signedUrlLoading, setSignedUrlLoading] = useState(false);
    const [copySuccess, setCopySuccess] = useState(false);

    const selectablePaymentMethods = (paymentMethods || []).filter((pm) => !['credit', 'check'].includes(pm.type));
    const defaultPaymentMethod = selectablePaymentMethods[0];

    const {
        data: paymentData,
        setData: setPaymentData,
        post: postPayment,
        processing: paymentProcessing,
        reset: resetPayment,
        errors: paymentErrors,
    } = useForm({
        date: new Date().toISOString().split('T')[0],
        amount: Math.max(0, Number(sale.total_amount || 0) - Number(sale.paid_amount || 0)),
        payment_method_id: defaultPaymentMethod?.id ?? '',
        treasury_id: defaultPaymentMethod?.type === 'cash' ? (treasuries[0]?.id ?? '') : '',
        bank_account_id: defaultPaymentMethod?.type === 'bank' ? (bankAccounts[0]?.id ?? '') : '',
        reference: '',
        notes: '',
    });

    const selectedPaymentMethod = selectablePaymentMethods.find((pm) => String(pm.id) === String(paymentData.payment_method_id));

    const handlePaymentMethodChange = (methodId) => {
        const method = selectablePaymentMethods.find((pm) => String(pm.id) === String(methodId));
        setPaymentData((prev) => ({
            ...prev,
            payment_method_id: methodId,
            treasury_id: method?.type === 'cash' ? (prev.treasury_id || treasuries[0]?.id || '') : '',
            bank_account_id: method?.type === 'bank' ? (prev.bank_account_id || bankAccounts[0]?.id || '') : '',
        }));
    };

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

    const handleGenerateSignedUrl = async () => {
        setSignedUrlLoading(true);
        try {
            const res = await fetch(`/sales/${sale.id}/signed-url`, {
                headers: {
                    'Accept': 'application/json',
                },
            });
            const data = await res.json();
            if (data.url) {
                setSignedUrlData(data);
                setShowSignedUrlModal(true);
            }
        } catch (err) {
            alert('تعذر إنشاء رابط الفاتورة الموقع.');
        } finally {
            setSignedUrlLoading(false);
        }
    };

    const handleCopyUrl = () => {
        if (signedUrlData.url) {
            navigator.clipboard.writeText(signedUrlData.url);
            setCopySuccess(true);
            setTimeout(() => setCopySuccess(false), 3000);
        }
    };

    const remainingAmount = Math.max(0, Number(sale.total_amount || 0) - Number(sale.paid_amount || 0));

    // Status badges helper
    const getStatusBadge = () => {
        if (sale.status === 'cancelled') {
            return <span className="inline-block px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">ملغاة</span>;
        }
        if (sale.status === 'draft') {
            return <span className="inline-block px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">مسودة</span>;
        }
        if (sale.status === 'quotation') {
            return <span className="inline-block px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">عرض سعر</span>;
        }
        return <span className="inline-block px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">فاتورة نهائية</span>;
    };

    const getPaymentStatusBadge = () => {
        if (sale.payment_status === 'paid') {
            return <span className="inline-block px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">مدفوعة بالكامل</span>;
        }
        if (sale.payment_status === 'partial') {
            return <span className="inline-block px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">مدفوعة جزئياً</span>;
        }
        return <span className="inline-block px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">آجلة (غير مدفوعة)</span>;
    };

    return (
        <AppLayout title={`فاتورة مبيعات ${sale.order_number}`}>
            <Head title={`فاتورة مبيعات ${sale.order_number}`} />

            <div className="max-w-6xl mx-auto space-y-6">
                {/* Actions & Navigation (Hidden on Print) */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/sales/all" className="hover:text-[var(--color-action)] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">تفاصيل الفاتورة</span>
                        </div>
                        <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <FileText className="text-[var(--color-action)]" size={22} />
                            <span>فاتورة مبيعات: {sale.order_number}</span>
                        </h2>
                    </div>

                    {/* Action Buttons Toolbar */}
                    <div className="flex items-center gap-2 flex-wrap">
                        {/* 1. Print Standard */}
                        <Link
                            href={`/sales/${sale.id}/print`}
                            className="inline-flex items-center gap-1.5 px-3 py-2 bg-[var(--color-action)] hover:opacity-90 text-white text-xs font-bold rounded-xl shadow-xs transition"
                            title="طباعة الفاتورة"
                        >
                            <Printer className="w-4 h-4" />
                            <span>طباعة</span>
                        </Link>

                        {/* 2. Print No Prices */}
                        <Link
                            href={`/sales/${sale.id}/print-no-prices`}
                            className="inline-flex items-center gap-1.5 px-3 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                            title="طباعة بدون أسعار"
                        >
                            <Printer className="w-4 h-4 text-slate-500" />
                            <span>بدون أسعار</span>
                        </Link>

                        {/* 3. Delivery Note */}
                        <Link
                            href={`/sales/${sale.id}/delivery-note`}
                            className="inline-flex items-center gap-1.5 px-3 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                            title="مذكرة التوصيل"
                        >
                            <Truck className="w-4 h-4 text-slate-500" />
                            <span>مذكرة توصيل</span>
                        </Link>

                        {/* 4. Signed URL */}
                        <button
                            type="button"
                            onClick={handleGenerateSignedUrl}
                            disabled={signedUrlLoading}
                            className="inline-flex items-center gap-1.5 px-3 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                            title="توليد ومشاركة رابط الفاتورة الموقع للعميل"
                        >
                            <Share2 className="w-4 h-4 text-[var(--color-action)]" />
                            <span>رابط الفاتورة</span>
                        </button>

                        {/* 5. Copy To New Sale */}
                        <Link
                            href={`/sales/create?copy_from=${sale.id}`}
                            className="inline-flex items-center gap-1.5 px-3 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                            title="إنشاء فاتورة جديدة من هذه الفاتورة (نسخ البنود بدون سيريالات أو دفعات)"
                        >
                            <Copy className="w-4 h-4 text-[var(--color-action)]" />
                            <span>إنشاء فاتورة جديدة من هذه الفاتورة</span>
                        </Link>

                        {/* 6. Return */}
                        <Link
                            href={`/sales/returns/create?sale_id=${sale.id}`}
                            className="inline-flex items-center gap-1.5 px-3 py-2 bg-white hover:bg-slate-50 text-amber-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                            title="إنشاء مرتجع مبيعات لهذه الفاتورة"
                        >
                            <CornerUpLeft className="w-4 h-4 text-amber-600" />
                            <span>مرتجع</span>
                        </Link>

                        {/* 7. Download Document */}
                        {sale.document_path && (
                            <a
                                href={`/sales/${sale.id}/download-document`}
                                className="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 transition"
                                title="تنزيل الوثيقة المرفقة"
                            >
                                <Download className="w-4 h-4 text-slate-600" />
                                <span>تنزيل الوثيقة</span>
                            </a>
                        )}

                        {/* Record Payment Button */}
                        {remainingAmount > 0 && (
                            <button
                                type="button"
                                onClick={() => setShowPaymentModal(true)}
                                className="inline-flex items-center gap-1.5 px-3 py-2 bg-[var(--color-action-orange)] hover:opacity-90 text-white text-xs font-bold rounded-xl shadow-xs transition"
                            >
                                <CreditCard className="w-4 h-4" />
                                <span>تسجيل دفعة</span>
                            </button>
                        )}

                        {/* Back */}
                        <Link
                            href="/sales/all"
                            className="inline-flex items-center gap-1.5 px-3 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                        >
                            <ArrowRight className="w-4 h-4" />
                            <span>العودة</span>
                        </Link>
                    </div>
                </div>

                {/* Main Invoice Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 space-y-6 shadow-2xs print:border-none print:p-0 print:shadow-none">
                    {/* Header: Title and The Two Statuses */}
                    <div className="flex flex-col sm:flex-row justify-between items-start border-b border-slate-100 pb-5 gap-4">
                        <div>
                            <span className="text-xs uppercase tracking-wider text-[var(--color-action)] font-bold block mb-1">
                                فاتورة ضريبية مبسطة
                            </span>
                            <h1 className="text-2xl font-black text-slate-900 flex items-center gap-2">
                                <FileText className="w-6 h-6 text-[var(--color-action)]" />
                                <span className="font-mono">{sale.order_number}</span>
                            </h1>
                            <p className="text-slate-500 text-xs mt-1">
                                تاريخ الإصدار: <span className="font-bold text-slate-800 font-mono" dir="ltr">{formatDate(sale.date)}</span>
                            </p>
                        </div>

                        {/* The Two Statuses (الحالتان: حالة الفاتورة وحالة السداد) */}
                        <div className="flex items-center gap-3">
                            <div className="text-right">
                                <span className="text-[11px] text-slate-500 block font-semibold mb-0.5">حالة الفاتورة</span>
                                {getStatusBadge()}
                            </div>
                            <div className="text-right">
                                <span className="text-[11px] text-slate-500 block font-semibold mb-0.5">حالة السداد</span>
                                {getPaymentStatusBadge()}
                            </div>
                        </div>
                    </div>

                    {/* Metadata Grid (الرأس الكامل: العميل، الفرع، المستودع، مركز التكلفة، مجموعة السعر، المندوب) */}
                    <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3.5 p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        <div>
                            <span className="text-slate-500 block font-medium">العميل</span>
                            <span className="font-bold text-slate-900 text-xs block mt-0.5">
                                {sale.contact?.name || 'عميل نقدي'}
                            </span>
                            {sale.contact?.phone && (
                                <span className="text-slate-500 font-mono text-[11px] block">{sale.contact.phone}</span>
                            )}
                            {sale.contact?.address && (
                                <span className="text-slate-500 text-[11px] block mt-0.5">{sale.contact.address}</span>
                            )}
                        </div>

                        <div>
                            <span className="text-slate-500 block font-medium">الفرع</span>
                            <span className="font-bold text-slate-900 text-xs block mt-0.5">
                                {sale.branch?.name || '-'}
                            </span>
                        </div>

                        <div>
                            <span className="text-slate-500 block font-medium">المستودع</span>
                            <span className="font-bold text-slate-900 text-xs block mt-0.5">
                                {sale.warehouse?.name || '-'}
                            </span>
                        </div>

                        <div>
                            <span className="text-slate-500 block font-medium">مركز التكلفة</span>
                            <span className="font-bold text-slate-900 text-xs block mt-0.5">
                                {sale.cost_center ? `${sale.cost_center.name} (${sale.cost_center.code})` : '-'}
                            </span>
                        </div>

                        <div>
                            <span className="text-slate-500 block font-medium">مجموعة السعر</span>
                            <span className="font-bold text-slate-900 text-xs block mt-0.5">
                                {sale.selling_price_group?.name || 'التجزئة الافتراضي'}
                            </span>
                        </div>

                        <div>
                            <span className="text-slate-500 block font-medium">المندوب / المسؤول</span>
                            <span className="font-bold text-slate-900 text-xs block mt-0.5">
                                {sale.representative?.name || sale.user?.name || '-'}
                            </span>
                        </div>
                    </div>

                    {/* 8-Column Line Items Table with Serials */}
                    <div className="overflow-x-auto border border-slate-200 rounded-xl">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                <tr>
                                    <th className="px-3 py-2.5 w-10 text-center">#</th>
                                    <th className="px-3 py-2.5">المنتج / الصنف</th>
                                    <th className="px-3 py-2.5 text-center">الكمية والوحدة</th>
                                    <th className="px-3 py-2.5 text-left">سعر الوحدة</th>
                                    <th className="px-3 py-2.5 text-left">الخصم</th>
                                    <th className="px-3 py-2.5 text-left">الضريبة</th>
                                    <th className="px-3 py-2.5 text-left">السعر شامل الضريبة</th>
                                    <th className="px-3 py-2.5 text-left font-bold">الإجمالي</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 bg-white">
                                {sale.lines?.map((line, idx) => {
                                    const unitPriceWithTax = Number(line.quantity) > 0
                                        ? Number(line.total_amount) / Number(line.quantity)
                                        : Number(line.unit_price);

                                    return (
                                        <tr key={line.id || idx} className="hover:bg-slate-50/60 transition">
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
                                                                className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-mono bg-blue-50 text-[var(--color-action)] border border-blue-100 font-bold"
                                                            >
                                                                <Hash className="w-3 h-3 text-[var(--color-action)] print:hidden" />
                                                                SN: {s.serial?.serial_number}
                                                                {s.serial?.imei1 && ` | IMEI: ${s.serial.imei1}`}
                                                            </span>
                                                        ))}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 font-mono font-bold text-slate-800 text-center">
                                                {line.quantity} {line.product?.unit?.name || 'قطعة'}
                                            </td>
                                            <td className="px-3 py-3 font-mono font-semibold text-slate-800 text-left" dir="ltr">
                                                {formatCurrency(line.unit_price)}
                                            </td>
                                            <td className="px-3 py-3 text-amber-700 font-mono font-semibold text-left" dir="ltr">
                                                {Number(line.discount_amount) > 0 ? `-${formatCurrency(line.discount_amount)}` : '0.00 ر.س'}
                                            </td>
                                            <td className="px-3 py-3 text-slate-600 font-mono text-left" dir="ltr">
                                                {formatCurrency(line.tax_amount)}
                                            </td>
                                            <td className="px-3 py-3 font-mono text-slate-700 text-left" dir="ltr">
                                                {formatCurrency(unitPriceWithTax)}
                                            </td>
                                            <td className="px-3 py-3 font-mono font-bold text-emerald-700 text-left" dir="ltr">
                                                {formatCurrency(line.total_amount)}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>

                    {/* Financial Summary & Notes (المجموع، الخصم، ضريبة العملية، شحن، الإجمالي، المدفوع، المتبقي) */}
                    <div className="flex flex-col sm:flex-row justify-between items-start gap-4 border-t border-slate-100 pt-4">
                        <div className="text-xs text-slate-600 max-w-sm space-y-2">
                            {sale.notes && (
                                <div className="p-3 bg-slate-50 rounded-xl border border-slate-200">
                                    <span className="font-bold text-slate-800 block mb-1">ملاحظة البيع:</span>
                                    <p className="whitespace-pre-wrap">{sale.notes}</p>
                                </div>
                            )}
                            {sale.staff_notes && (
                                <div className="p-2.5 bg-amber-50 rounded-xl border border-amber-200 text-amber-800 text-[11px]">
                                    <span className="font-bold block">ملاحظة الموظفين الداخلية:</span>
                                    {sale.staff_notes}
                                </div>
                            )}
                            {sale.payment_term_number && (
                                <p className="text-slate-500 text-[11px]">
                                    فترة السداد: {sale.payment_term_number} {sale.payment_term_type === 'months' ? 'أشهر' : 'يوم'}
                                </p>
                            )}
                            {sale.shipping_address && (
                                <p className="text-slate-600 text-[11px] mt-1">
                                    <span className="font-semibold text-slate-700">عنوان الشحن: </span>
                                    {sale.shipping_address}
                                </p>
                            )}
                        </div>

                        {/* Financial Totals Breakdown Box */}
                        <div className="w-full sm:w-80 space-y-2 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200">
                            {/* 1. المجموع قبل الضريبة */}
                            <div className="flex justify-between text-slate-600 font-medium">
                                <span>المجموع:</span>
                                <span className="font-bold text-slate-900 font-mono" dir="ltr">{formatCurrency(sale.subtotal || sale.total_amount)}</span>
                            </div>

                            {/* 2. الخصم */}
                            {Number(sale.discount_amount) > 0 && (
                                <div className="flex justify-between text-amber-700 font-semibold">
                                    <span>الخصم{sale.discount_type === 'percentage' && sale.discount_value ? ` (${sale.discount_value}%)` : ''}:</span>
                                    <span className="font-bold font-mono" dir="ltr">-{formatCurrency(sale.discount_amount)}</span>
                                </div>
                            )}

                            {/* 3. ضريبة العملية */}
                            <div className="flex justify-between text-slate-600 font-medium">
                                <span>ضريبة العملية:</span>
                                <span className="font-bold text-slate-900 font-mono" dir="ltr">+{formatCurrency(sale.tax_amount || 0)}</span>
                            </div>

                            {/* 4. الشحن */}
                            {Number(sale.shipping_amount) > 0 && (
                                <div className="flex justify-between text-slate-600 font-medium">
                                    <span>شحن:</span>
                                    <span className="font-bold text-slate-900 font-mono" dir="ltr">+{formatCurrency(sale.shipping_amount)}</span>
                                </div>
                            )}

                            {/* 5. الإجمالي */}
                            <div className="flex justify-between text-sm font-bold text-slate-900 border-t border-slate-200 pt-2">
                                <span className="text-emerald-700">الإجمالي:</span>
                                <span className="text-emerald-700 font-mono font-black text-base" dir="ltr">{formatCurrency(sale.total_amount)}</span>
                            </div>

                            {/* 6. المدفوع */}
                            <div className="flex justify-between text-xs font-semibold text-emerald-700">
                                <span>المدفوع:</span>
                                <span className="font-mono" dir="ltr">{formatCurrency(sale.paid_amount || 0)}</span>
                            </div>

                            {/* 7. المتبقي */}
                            <div className="flex justify-between text-xs font-bold text-rose-700">
                                <span>المتبقي:</span>
                                <span className="font-mono" dir="ltr">{formatCurrency(remainingAmount)}</span>
                            </div>
                        </div>
                    </div>

                    {/* Payments Table with "ملاحظة الدفع" column */}
                    <div className="pt-6 border-t border-slate-100 print:hidden space-y-3">
                        <div className="flex items-center justify-between">
                            <h3 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                                <CreditCard className="w-4 h-4 text-[var(--color-action)]" />
                                <span>جدول دفعات الفاتورة</span>
                            </h3>

                            {remainingAmount > 0 && (
                                <button
                                    type="button"
                                    onClick={() => setShowPaymentModal(true)}
                                    className="text-xs text-[var(--color-action)] hover:underline font-bold"
                                >
                                    + تسجيل دفعة جديدة
                                </button>
                            )}
                        </div>

                        {sale.payments?.length === 0 ? (
                            <p className="text-xs text-slate-500 py-3 bg-slate-50 rounded-xl text-center font-medium border border-slate-200">
                                لم يتم تسجيل أي دفعات لهذه الفاتورة بعد.
                            </p>
                        ) : (
                            <div className="overflow-x-auto border border-slate-200 rounded-xl">
                                <table className="w-full text-right text-xs">
                                    <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                        <tr>
                                            <th className="px-3 py-2">التاريخ</th>
                                            <th className="px-3 py-2">المبلغ</th>
                                            <th className="px-3 py-2">طريقة الدفع</th>
                                            <th className="px-3 py-2">الحساب / الخزينة</th>
                                            <th className="px-3 py-2">المرجع</th>
                                            <th className="px-3 py-2">ملاحظة الدفع</th>
                                            <th className="px-3 py-2">المسجل</th>
                                            <th className="px-3 py-2 text-center">حذف</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 bg-white text-slate-700">
                                        {sale.payments.map((p) => (
                                            <tr key={p.id} className="hover:bg-slate-50/60 transition">
                                                <td className="px-3 py-2 font-mono font-semibold">{p.date}</td>
                                                <td className="px-3 py-2 font-bold font-mono text-emerald-700" dir="ltr">{formatCurrency(p.amount)}</td>
                                                <td className="px-3 py-2 font-semibold">{p.payment_method?.name || '-'}</td>
                                                <td className="px-3 py-2 text-slate-600">{p.treasury?.name || p.bank_account?.bank_name || '-'}</td>
                                                <td className="px-3 py-2 font-mono text-slate-500">{p.reference || '-'}</td>
                                                <td className="px-3 py-2 text-slate-700">{p.notes || p.note || '-'}</td>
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

                    {/* Activity Log Table (سجل الأنشطة كجدول: تاريخ، إجراء، بواسطة، الحالة، ملاحظة) */}
                    <div className="pt-6 border-t border-slate-100 print:hidden space-y-3">
                        <h3 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <Activity className="w-4 h-4 text-[var(--color-action)]" />
                            <span>سجل الأنشطة والعمليات</span>
                        </h3>

                        {timeline.length === 0 ? (
                            <p className="text-xs text-slate-500 py-3 bg-slate-50 rounded-xl text-center font-medium border border-slate-200">
                                لا توجد أنشطة مسجلة.
                            </p>
                        ) : (
                            <div className="overflow-x-auto border border-slate-200 rounded-xl">
                                <table className="w-full text-right text-xs">
                                    <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                        <tr>
                                            <th className="px-3 py-2.5 w-36">التاريخ</th>
                                            <th className="px-3 py-2.5 w-32">الإجراء</th>
                                            <th className="px-3 py-2.5 w-32">بواسطة</th>
                                            <th className="px-3 py-2.5 w-28">الحالة</th>
                                            <th className="px-3 py-2.5">ملاحظة</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 bg-white text-slate-700">
                                        {timeline.map((act, idx) => (
                                            <tr key={idx} className="hover:bg-slate-50/60 transition">
                                                <td className="px-3 py-2 font-mono text-[11px] text-slate-500">
                                                    {act.date ? new Date(act.date).toLocaleString('ar-SA') : '-'}
                                                </td>
                                                <td className="px-3 py-2 font-bold text-slate-900">
                                                    {act.action || act.label}
                                                </td>
                                                <td className="px-3 py-2 text-slate-700">
                                                    {act.by || act.user || '-'}
                                                </td>
                                                <td className="px-3 py-2">
                                                    <span className="inline-block px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                                        {act.status || 'مكتمل'}
                                                    </span>
                                                </td>
                                                <td className="px-3 py-2 text-slate-600 text-[11px]">
                                                    {act.note || act.detail || '-'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>
                </div>

                {/* Record Payment Modal */}
                <ModalShell
                    open={showPaymentModal}
                    onClose={() => setShowPaymentModal(false)}
                    title="تسجيل دفعة مبيعات جديدة"
                >
                    <form onSubmit={handleRecordPayment} className="space-y-4">
                        <div>
                            <label className="text-xs font-bold text-slate-800 mb-1.5 block">تاريخ الدفعة *</label>
                            <input
                                type="date"
                                value={paymentData.date}
                                onChange={(e) => setPaymentData('date', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 font-mono font-bold focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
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
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 font-mono font-bold focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                required
                            />
                            {paymentErrors.amount && <p className="text-rose-600 text-xs mt-1 font-semibold">{paymentErrors.amount}</p>}
                        </div>

                        <div>
                            <label className="text-xs font-bold text-slate-800 mb-1.5 block">طريقة الدفع *</label>
                            <select
                                value={paymentData.payment_method_id}
                                onChange={(e) => handlePaymentMethodChange(e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition font-semibold"
                                required
                            >
                                {selectablePaymentMethods.map((pm) => (
                                    <option key={pm.id} value={pm.id}>{pm.name}</option>
                                ))}
                            </select>
                            {paymentErrors.payment_method_id && <p className="text-rose-600 text-xs mt-1 font-semibold">{paymentErrors.payment_method_id}</p>}
                        </div>

                        {selectedPaymentMethod?.type === 'cash' && (
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">الخزينة</label>
                                <select
                                    value={paymentData.treasury_id}
                                    onChange={(e) => setPaymentData('treasury_id', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition font-semibold"
                                >
                                    <option value="">الحساب الافتراضي للوسيلة</option>
                                    {treasuries.map((t) => (
                                        <option key={t.id} value={t.id}>{t.name}</option>
                                    ))}
                                </select>
                                {paymentErrors.treasury_id && <p className="text-rose-600 text-xs mt-1 font-semibold">{paymentErrors.treasury_id}</p>}
                            </div>
                        )}

                        {selectedPaymentMethod?.type === 'bank' && (
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">الحساب البنكي</label>
                                <select
                                    value={paymentData.bank_account_id}
                                    onChange={(e) => setPaymentData('bank_account_id', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition font-semibold"
                                >
                                    <option value="">الحساب الافتراضي للوسيلة</option>
                                    {bankAccounts.map((b) => (
                                        <option key={b.id} value={b.id}>{b.bank_name} ({b.account_number})</option>
                                    ))}
                                </select>
                                {paymentErrors.bank_account_id && <p className="text-rose-600 text-xs mt-1 font-semibold">{paymentErrors.bank_account_id}</p>}
                            </div>
                        )}

                        <div>
                            <label className="text-xs font-bold text-slate-800 mb-1.5 block">رقم المرجع / الإيصال</label>
                            <input
                                type="text"
                                value={paymentData.reference}
                                onChange={(e) => setPaymentData('reference', e.target.value)}
                                placeholder="رقم الحوالة، إيصال الشبكة..."
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                            />
                        </div>

                        <div>
                            <label className="text-xs font-bold text-slate-800 mb-1.5 block">ملاحظة الدفع</label>
                            <textarea
                                value={paymentData.notes}
                                onChange={(e) => setPaymentData('notes', e.target.value)}
                                placeholder="أي تفاصيل أو ملاحظات حول هذه الدفعة..."
                                rows="2"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                            ></textarea>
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
                                className="flex-1 py-2 bg-[var(--color-action-orange)] hover:opacity-90 disabled:opacity-50 text-white font-bold rounded-xl text-xs shadow-xs transition"
                            >
                                {paymentProcessing ? 'جارِ الحفظ...' : 'تأكيد وحفظ الدفعة'}
                            </button>
                        </div>
                    </form>
                </ModalShell>

                {/* Signed URL Modal */}
                <ModalShell
                    open={showSignedUrlModal}
                    onClose={() => setShowSignedUrlModal(false)}
                    title="رابط الفاتورة الموقع للعميل"
                >
                    <div className="space-y-4 text-xs">
                        <p className="text-slate-600">
                            هذا الرابط موقع ومحمي رقمياً، يتيح للعميل استعراض الفاتورة والتحقق منها مباشرة دون الحاجة لتسجيل دخول، وهو صالح لمدة 30 يوماً.
                        </p>

                        <div className="p-3 bg-slate-50 border border-slate-200 rounded-xl font-mono text-[11px] break-all text-slate-800 select-all">
                            {signedUrlData.url}
                        </div>

                        <div className="flex gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                onClick={handleCopyUrl}
                                className="flex-1 py-2 bg-[var(--color-action)] hover:opacity-90 text-white font-bold rounded-xl transition flex items-center justify-center gap-1.5"
                            >
                                <Copy className="w-4 h-4" />
                                <span>{copySuccess ? 'تم النسخ بنجاح!' : 'نسخ الرابط'}</span>
                            </button>
                            <a
                                href={signedUrlData.url}
                                target="_blank"
                                rel="noreferrer"
                                className="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-xl border border-slate-200 transition flex items-center gap-1.5"
                            >
                                <ExternalLink className="w-4 h-4" />
                                <span>فتح الرابط</span>
                            </a>
                        </div>
                    </div>
                </ModalShell>
            </div>
        </AppLayout>
    );
}
