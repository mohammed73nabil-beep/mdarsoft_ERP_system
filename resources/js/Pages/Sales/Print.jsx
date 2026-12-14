import React, { useEffect } from 'react';
import { Head, Link } from '@inertiajs/react';
import { Printer, ArrowRight, FileText } from 'lucide-react';
import { QRCodeSVG } from 'qrcode.react';
import { formatCurrency } from '@/Components/Sales/formatCurrency';

export default function SalePrint({ sale, business = null, zatcaQr = null, type = 'standard', hidePrices = false }) {
    useEffect(() => {
        // فتح حوار الطباعة آلياً عند تحميل الصفحة
        const timer = setTimeout(() => {
            window.print();
        }, 400);
        return () => clearTimeout(timer);
    }, []);

    const isThermal = type === 'thermal';
    const hasTaxNumber = Boolean(business?.tax_number);
    const invoiceTitle = hasTaxNumber
        ? `فاتورة ضريبية ${hidePrices ? '(بدون أسعار)' : 'مبسطة'}`
        : `إيصال بيع ${hidePrices ? '(بدون أسعار)' : ''}`;

    return (
        <div className="min-h-screen bg-slate-100 text-slate-900 p-4 sm:p-8 print:p-0 print:bg-white">
            <Head title={`طباعة فاتورة مبيعات ${sale.order_number}${hidePrices ? ' (بدون أسعار)' : ''}`}>
                <style>{`
                    @media print {
                        @page {
                            size: ${isThermal ? '80mm auto' : 'A4 portrait'};
                            margin: ${isThermal ? '4mm' : '8mm'};
                        }
                    }
                `}</style>
            </Head>

            {/* شريط الإجراءات العلوي - يختفي عند الطباعة */}
            <div className="max-w-4xl mx-auto mb-6 flex items-center justify-between print:hidden">
                <Link
                    href="/sales/all"
                    className="inline-flex items-center gap-1.5 px-4 py-2 bg-white text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs hover:bg-slate-50 transition"
                >
                    <ArrowRight className="w-4 h-4" />
                    <span>العودة إلى المبيعات</span>
                </Link>

                <div className="flex items-center gap-2">
                    <button
                        type="button"
                        onClick={() => window.print()}
                        className="inline-flex items-center gap-1.5 px-4 py-2 text-white text-xs font-bold rounded-xl shadow-xs transition"
                        style={{ background: 'var(--color-action)' }}
                    >
                        <Printer className="w-4 h-4" />
                        <span>طباعة الآن</span>
                    </button>
                </div>
            </div>

            {/* ورقة الطباعة */}
            <div
                className={`mx-auto bg-white border border-slate-200 p-8 shadow-sm print:border-none print:shadow-none print:p-0 ${
                    isThermal ? 'max-w-xs text-xs' : 'max-w-4xl rounded-2xl'
                }`}
            >
                {/* الترويسة */}
                <div className="border-b border-slate-200 pb-5 mb-6 flex justify-between items-start">
                    <div>
                        <h1 className="text-xl font-bold flex items-center gap-2">
                            <FileText className="w-5 h-5" style={{ color: 'var(--color-action)' }} />
                            <span>{invoiceTitle}</span>
                        </h1>
                        <p className="text-xs text-slate-500 font-mono mt-1">
                            رقم الفاتورة: <strong className="text-slate-900">{sale.order_number}</strong>
                        </p>
                        <p className="text-xs text-slate-500 mt-0.5">
                            التاريخ: <span className="font-mono" dir="ltr">{sale.date}</span>
                        </p>
                        {hasTaxNumber && (
                            <p className="text-xs text-slate-500 mt-0.5">
                                الرقم الضريبي للمنشأة: <span className="font-mono font-bold text-slate-800">{business.tax_number}</span>
                            </p>
                        )}
                    </div>

                    <div className="flex items-center gap-4 text-left text-xs text-slate-600">
                        {hasTaxNumber && zatcaQr && !hidePrices && (
                            <div className="p-1 bg-white border border-slate-200 rounded-lg shadow-2xs">
                                <QRCodeSVG value={zatcaQr} size={84} level="M" />
                            </div>
                        )}
                        <div>
                            <p className="font-bold text-slate-900 text-sm">{business?.name || sale.branch?.name || 'المنشأة'}</p>
                            <p className="text-slate-500">الفرع: {sale.branch?.name || '-'}</p>
                            <p className="text-slate-500">المستودع: {sale.warehouse?.name || '-'}</p>
                            <p className="text-slate-500">البائع: {sale.user?.name || '-'}</p>
                        </div>
                    </div>
                </div>

                {/* بيانات العميل */}
                <div className="bg-slate-50 border border-slate-100 rounded-xl p-4 mb-6 grid grid-cols-2 gap-4 text-xs">
                    <div>
                        <span className="text-slate-500 block text-[11px]">العميل:</span>
                        <strong className="text-slate-900 text-sm">{sale.contact?.name || 'عميل نقدي'}</strong>
                    </div>
                    <div>
                        <span className="text-slate-500 block text-[11px]">رقم الاتصال:</span>
                        <span className="font-mono" dir="ltr">{sale.contact?.phone || '-'}</span>
                    </div>
                    {sale.contact?.tax_number && (
                        <div>
                            <span className="text-slate-500 block text-[11px]">الرقم الضريبي للعميل:</span>
                            <span className="font-mono">{sale.contact.tax_number}</span>
                        </div>
                    )}
                </div>

                {/* جدول البنود */}
                <div className="overflow-x-auto mb-6">
                    <table className="w-full text-right text-xs">
                        <thead className="bg-slate-100/80 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                <th className="px-3 py-2 text-center w-8">#</th>
                                <th className="px-3 py-2">الصنف</th>
                                <th className="px-3 py-2 text-center">الكمية</th>
                                {!hidePrices && (
                                    <>
                                        <th className="px-3 py-2 text-left">سعر الوحدة</th>
                                        <th className="px-3 py-2 text-left">الضريبة</th>
                                        <th className="px-3 py-2 text-left">الإجمالي</th>
                                    </>
                                )}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {sale.lines?.map((line, idx) => (
                                <tr key={line.id || idx}>
                                    <td className="px-3 py-2.5 text-center text-slate-500 font-mono">{idx + 1}</td>
                                    <td className="px-3 py-2.5">
                                        <div className="font-bold text-slate-900">{line.product?.name}</div>
                                        {line.variation && (
                                            <div className="text-[11px] text-slate-500">{line.variation.name}</div>
                                        )}
                                        {line.serials && line.serials.length > 0 && (
                                            <div className="text-[10px] text-slate-500 font-mono mt-0.5">
                                                السيريال: {line.serials.map(s => s.serial?.serial_number || s.serial?.imei1).filter(Boolean).join(', ')}
                                            </div>
                                        )}
                                    </td>
                                    <td className="px-3 py-2.5 text-center font-mono font-bold">
                                        {line.quantity} {line.product?.unit?.name || ''}
                                    </td>
                                    {!hidePrices && (
                                        <>
                                            <td className="px-3 py-2.5 text-left font-mono" dir="ltr">
                                                {formatCurrency(line.unit_price)}
                                            </td>
                                            <td className="px-3 py-2.5 text-left font-mono" dir="ltr">
                                                {formatCurrency(line.tax_amount || 0)}
                                            </td>
                                            <td className="px-3 py-2.5 text-left font-mono font-bold" dir="ltr">
                                                {formatCurrency(line.total_amount)}
                                            </td>
                                        </>
                                    )}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {/* الملخص المالي (إن لم تكن الأسعار مخفية) */}
                {!hidePrices && (
                    <div className="flex justify-end mb-6">
                        <div className="w-64 bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-1.5 text-xs">
                            <div className="flex justify-between text-slate-600">
                                <span>الإجمالي قبل الضريبة:</span>
                                <span className="font-mono font-bold" dir="ltr">{formatCurrency(sale.subtotal || sale.total_amount)}</span>
                            </div>
                            {Number(sale.discount_amount || 0) > 0 && (
                                <div className="flex justify-between text-slate-600">
                                    <span>الخصم:</span>
                                    <span className="font-mono" dir="ltr">-{formatCurrency(sale.discount_amount)}</span>
                                </div>
                            )}
                            <div className="flex justify-between text-slate-600">
                                <span>ضريبة القيمة المضافة:</span>
                                <span className="font-mono" dir="ltr">{formatCurrency(sale.tax_amount || 0)}</span>
                            </div>
                            <div className="border-t border-slate-200 pt-1.5 flex justify-between font-bold text-sm text-slate-900">
                                <span>المجموع الكلي:</span>
                                <span className="font-mono" dir="ltr">{formatCurrency(sale.total_amount)}</span>
                            </div>
                            <div className="flex justify-between text-[11px] text-slate-600 pt-1">
                                <span>المدفوع:</span>
                                <span className="font-mono" dir="ltr">{formatCurrency(sale.paid_amount || 0)}</span>
                            </div>
                            {Math.max(0, Number(sale.total_amount || 0) - Number(sale.paid_amount || 0)) > 0 && (
                                <div className="flex justify-between text-[11px] font-bold" style={{ color: 'var(--color-danger)' }}>
                                    <span>المتبقي الآجل:</span>
                                    <span className="font-mono" dir="ltr">
                                        {formatCurrency(Math.max(0, Number(sale.total_amount || 0) - Number(sale.paid_amount || 0)))}
                                    </span>
                                </div>
                            )}
                        </div>
                    </div>
                )}

                {/* الملاحظات والتذييل */}
                {sale.notes && (
                    <div className="text-xs text-slate-500 border-t border-slate-100 pt-3 mb-6">
                        <strong>ملاحظات:</strong> {sale.notes}
                    </div>
                )}

                <div className="text-center text-[11px] text-slate-400 border-t border-slate-100 pt-4">
                    شكراً لتعاملكم معنا — نظام ERP المحاسبي
                </div>
            </div>
        </div>
    );
}

