import React from 'react';
import { Head } from '@inertiajs/react';
import { FileText, Printer, CheckCircle2 } from 'lucide-react';
import { formatCurrency } from '@/Components/Sales/formatCurrency';

export default function PublicShow({ sale }) {
    return (
        <div className="min-h-screen bg-slate-50 text-slate-900 py-6 px-4 sm:px-6 lg:px-8">
            <Head title={`فاتورة مبيعات ${sale.order_number}`} />

            <div className="max-w-3xl mx-auto space-y-4">
                {/* شريط الإجراءات */}
                <div className="flex items-center justify-between bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs print:hidden">
                    <div className="flex items-center gap-2">
                        <CheckCircle2 className="w-5 h-5 text-emerald-600" />
                        <div>
                            <span className="text-xs font-bold text-slate-800 block">رابط فاتورة رسمي ومعتمد</span>
                            <span className="text-[11px] text-slate-500">تم التحقق من التوقيع الرقمي للفاتورة</span>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={() => window.print()}
                        className="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition"
                    >
                        <Printer className="w-4 h-4" />
                        <span>طباعة الفاتورة</span>
                    </button>
                </div>

                {/* ورقة الفاتورة */}
                <div className="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs print:border-none print:shadow-none print:p-0">
                    <div className="border-b border-slate-100 pb-5 mb-5 flex justify-between items-start">
                        <div>
                            <span className="text-xs font-bold text-blue-600 block mb-1">فاتورة ضريبية مبسطة</span>
                            <h1 className="text-2xl font-black text-slate-900 font-mono">{sale.order_number}</h1>
                            <p className="text-xs text-slate-500 mt-1">تاريخ الإصدار: <span className="font-mono">{sale.date}</span></p>
                        </div>

                        <div className="text-left text-xs text-slate-600">
                            <span className="font-bold text-slate-900 text-sm block">{sale.branch?.name}</span>
                        </div>
                    </div>

                    {/* بيانات العميل */}
                    <div className="bg-slate-50 border border-slate-100 rounded-xl p-4 mb-6 text-xs grid grid-cols-2 gap-3">
                        <div>
                            <span className="text-slate-500 block text-[11px]">اسم العميل:</span>
                            <strong className="text-slate-800">{sale.contact?.name || 'عميل نقدي'}</strong>
                        </div>
                        {sale.contact?.tax_number && (
                            <div>
                                <span className="text-slate-500 block text-[11px]">الرقم الضريبي:</span>
                                <span className="font-mono text-slate-800">{sale.contact.tax_number}</span>
                            </div>
                        )}
                    </div>

                    {/* جدول الأصناف */}
                    <div className="overflow-x-auto mb-6">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                                <tr>
                                    <th className="px-3 py-2 text-center w-8">#</th>
                                    <th className="px-3 py-2">الصنف</th>
                                    <th className="px-3 py-2 text-center">الكمية</th>
                                    <th className="px-3 py-2 text-left">سعر الوحدة</th>
                                    <th className="px-3 py-2 text-left">الضريبة</th>
                                    <th className="px-3 py-2 text-left">الإجمالي</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {sale.lines?.map((line, idx) => (
                                    <tr key={line.id || idx}>
                                        <td className="px-3 py-2 text-center text-slate-400 font-mono">{idx + 1}</td>
                                        <td className="px-3 py-2">
                                            <div className="font-bold text-slate-900">{line.product?.name}</div>
                                            {line.variation && <div className="text-[11px] text-slate-500">{line.variation.name}</div>}
                                            {line.serials && line.serials.length > 0 && (
                                                <div className="text-[10px] text-slate-500 font-mono mt-0.5">
                                                    السيريال: {line.serials.map(s => s.serial?.serial_number || s.serial?.imei1).filter(Boolean).join(', ')}
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-3 py-2 text-center font-mono font-bold">{line.quantity}</td>
                                        <td className="px-3 py-2 text-left font-mono" dir="ltr">{formatCurrency(line.unit_price)}</td>
                                        <td className="px-3 py-2 text-left font-mono" dir="ltr">{formatCurrency(line.tax_amount || 0)}</td>
                                        <td className="px-3 py-2 text-left font-mono font-bold" dir="ltr">{formatCurrency(line.total_amount)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {/* المجاميع وملاحظة البيع */}
                    <div className="flex flex-col sm:flex-row justify-between items-start gap-4">
                        <div className="text-xs text-slate-600 max-w-sm">
                            {sale.notes && (
                                <div className="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                                    <span className="font-bold text-slate-800 block mb-1">ملاحظة البيع:</span>
                                    <p className="text-slate-600 whitespace-pre-wrap">{sale.notes}</p>
                                </div>
                            )}
                        </div>

                        <div className="w-full sm:w-64 bg-slate-50 border border-slate-200 rounded-xl p-3.5 space-y-1.5 text-xs">
                            <div className="flex justify-between text-slate-600">
                                <span>الإجمالي قبل الضريبة:</span>
                                <span className="font-mono font-bold" dir="ltr">{formatCurrency(sale.subtotal || sale.total_amount)}</span>
                            </div>
                            <div className="flex justify-between text-slate-600">
                                <span>ضريبة القيمة المضافة:</span>
                                <span className="font-mono" dir="ltr">{formatCurrency(sale.tax_amount || 0)}</span>
                            </div>
                            <div className="border-t border-slate-200 pt-2 flex justify-between font-black text-sm text-slate-900">
                                <span>المجموع الإجمالي:</span>
                                <span className="font-mono text-blue-600" dir="ltr">{formatCurrency(sale.total_amount)}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}

