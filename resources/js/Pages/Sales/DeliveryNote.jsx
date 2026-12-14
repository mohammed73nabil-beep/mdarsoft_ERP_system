import React, { useEffect } from 'react';
import { Head, Link } from '@inertiajs/react';
import { Truck, Printer, ArrowRight, Package } from 'lucide-react';

export default function DeliveryNote({ sale }) {
    useEffect(() => {
        const timer = setTimeout(() => {
            window.print();
        }, 400);
        return () => clearTimeout(timer);
    }, []);

    const shipment = sale.shipments?.[0];

    return (
        <div className="min-h-screen bg-slate-100 text-slate-900 p-4 sm:p-8 print:p-0 print:bg-white">
            <Head title={`مذكرة توصيل — فاتورة ${sale.order_number}`} />

            {/* شريط الإجراءات العلوي - يختفي عند الطباعة */}
            <div className="max-w-4xl mx-auto mb-6 flex items-center justify-between print:hidden">
                <Link
                    href="/sales/all"
                    className="inline-flex items-center gap-1.5 px-4 py-2 bg-white text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs hover:bg-slate-50 transition"
                >
                    <ArrowRight className="w-4 h-4" />
                    <span>العودة إلى المبيعات</span>
                </Link>

                <button
                    type="button"
                    onClick={() => window.print()}
                    className="inline-flex items-center gap-1.5 px-4 py-2 text-white text-xs font-bold rounded-xl shadow-xs transition"
                    style={{ background: 'var(--color-action)' }}
                >
                    <Printer className="w-4 h-4" />
                    <span>طباعة مذكرة التوصيل</span>
                </button>
            </div>

            {/* ورقة مذكرة التوصيل */}
            <div className="max-w-4xl mx-auto bg-white border border-slate-200 rounded-2xl p-8 shadow-sm print:border-none print:shadow-none print:p-0">
                {/* الترويسة */}
                <div className="border-b border-slate-200 pb-5 mb-6 flex justify-between items-start">
                    <div>
                        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-lg text-xs font-bold mb-2 border" style={{ background: 'var(--color-action-light)', color: 'var(--color-action)', borderColor: 'var(--color-action-border)' }}>
                            <Truck className="w-4 h-4" />
                            <span>مذكرة توصيل واستلام بضاعة</span>
                        </div>
                        <h1 className="text-xl font-bold text-slate-900">
                            أمر تسليم مستودعي / مذكرة شحن
                        </h1>
                        <p className="text-xs text-slate-500 font-mono mt-1">
                            مرجع الفاتورة: <strong className="text-slate-900">{sale.order_number}</strong>
                        </p>
                        <p className="text-xs text-slate-500 mt-0.5">
                            تاريخ الصرف: <span className="font-mono" dir="ltr">{sale.date}</span>
                        </p>
                    </div>

                    <div className="text-left text-xs text-slate-600">
                        <p className="font-bold text-slate-900 text-sm">{sale.branch?.name || 'الفرع الرئيسي'}</p>
                        <p className="text-slate-500">المستودع المصدر: {sale.warehouse?.name || '-'}</p>
                        <p className="text-slate-500">مسؤول التسليم: {sale.user?.name || '-'}</p>
                    </div>
                </div>

                {/* بيانات المستلم والشحن */}
                <div className="bg-slate-50 border border-slate-200 rounded-xl p-4 mb-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span className="text-slate-500 block text-[11px]">اسم العميل / المستلم:</span>
                        <strong className="text-slate-900 text-sm">{sale.contact?.name || 'عميل نقدي'}</strong>
                        <div className="text-slate-600 font-mono mt-1" dir="ltr">هاتف: {sale.contact?.phone || '-'}</div>
                    </div>

                    <div>
                        <span className="text-slate-500 block text-[11px]">بيانات الشحن والنقل:</span>
                        <div className="text-slate-800 font-semibold">
                            شركة الشحن: {shipment?.shipping_company?.name || sale.shipping_company?.name || 'توصيل مباشر / استلام فرع'}
                        </div>
                        {shipment?.tracking_number && (
                            <div className="text-slate-600 font-mono text-[11px] mt-0.5">
                                رقم التتبع: {shipment.tracking_number}
                            </div>
                        )}
                    </div>

                    {(sale.shipping_address || sale.contact?.address) && (
                        <div className="sm:col-span-2 border-t border-slate-200/80 pt-2.5 mt-1">
                            <span className="text-slate-500 block text-[11px]">عنوان التوصيل / الشحن:</span>
                            <div className="text-slate-800 font-medium mt-0.5">
                                {sale.shipping_address || sale.contact?.address}
                            </div>
                        </div>
                    )}
                </div>

                {/* جدول الأصناف (خالٍ من الأسعار تماماً) */}
                <div className="overflow-x-auto mb-8">
                    <table className="w-full text-right text-xs">
                        <thead className="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                <th className="px-3 py-2.5 text-center w-10">#</th>
                                <th className="px-3 py-2.5">الصنف والمواصفات</th>
                                <th className="px-3 py-2.5">الوحدة</th>
                                <th className="px-3 py-2.5 text-center">الكمية المسلمة</th>
                                <th className="px-3 py-2.5 text-center">حالة الفحص</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {sale.lines?.map((line, idx) => (
                                <tr key={line.id || idx}>
                                    <td className="px-3 py-3 text-center text-slate-500 font-mono">{idx + 1}</td>
                                    <td className="px-3 py-3">
                                        <div className="font-bold text-slate-900 flex items-center gap-1.5">
                                            <Package className="w-3.5 h-3.5 text-slate-400" />
                                            <span>{line.product?.name}</span>
                                        </div>
                                        {line.variation && (
                                            <div className="text-[11px] text-slate-500 mr-5">{line.variation.name}</div>
                                        )}
                                        {line.serials && line.serials.length > 0 && (
                                            <div className="mt-1 mr-5 p-1.5 bg-slate-50 border border-slate-200 rounded text-[11px] font-mono text-slate-700">
                                                <span className="font-bold text-slate-900 ml-1">الأرقام التسلسلية / IMEI:</span>
                                                {line.serials.map(s => s.serial?.serial_number || s.serial?.imei1).filter(Boolean).join(' | ')}
                                            </div>
                                        )}
                                    </td>
                                    <td className="px-3 py-3 text-slate-600 font-medium">{line.product?.unit?.name || 'حبة'}</td>
                                    <td className="px-3 py-3 text-center font-mono font-bold text-slate-900 text-sm">
                                        {line.quantity}
                                    </td>
                                    <td className="px-3 py-3 text-center text-slate-400">
                                        [  ] مطابق وسليم
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {/* إقرار الاستلام والتوقيعات */}
                <div className="border border-slate-200 rounded-xl p-4 bg-slate-50/50 mb-6">
                    <p className="text-xs text-slate-600 leading-relaxed mb-6">
                        أقر أنا الموقع أدناه بأنني استلمت جميع الأصناف والأجهزة المذكورة أعلاه كاملة وبحالة جيدة ومطابقة للأرقام التسلسلية الموضحة.
                    </p>

                    <div className="grid grid-cols-2 gap-8 text-xs pt-4 border-t border-slate-200">
                        <div>
                            <span className="block text-slate-500 mb-1">توقيع مسؤول التسليم / المستودع:</span>
                            <div className="h-14 border-b border-dashed border-slate-300"></div>
                            <span className="text-[11px] text-slate-400 mt-1 block">الاسم: {sale.user?.name || '................................'}</span>
                        </div>

                        <div>
                            <span className="block text-slate-500 mb-1">توقيع المستلم / العميل:</span>
                            <div className="h-14 border-b border-dashed border-slate-300"></div>
                            <span className="text-[11px] text-slate-400 mt-1 block">الاسم: ................................</span>
                        </div>
                    </div>
                </div>

                <div className="text-center text-[11px] text-slate-400">
                    مذكرة توصيل بضاعة رسمية — نظام ERP المحاسبي
                </div>
            </div>
        </div>
    );
}

