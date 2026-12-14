import React from 'react';
import { Head, Link } from '@inertiajs/react';
import { Printer, ArrowRight } from 'lucide-react';

function formatAmount(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

const STATUS_LABELS = {
    pending: 'معلق',
    deposited: 'حافظة بنك',
    collected: 'محصّل / مصروف',
    endorsed: 'مظهّر',
    bounced: 'مرتجع',
    cancelled: 'ملغي',
};

export default function CheckPrint({ check, business = {} }) {
    return (
        <div dir="rtl" className="min-h-screen bg-slate-100 py-8 px-4 print:bg-white print:p-0 text-sm">
            <Head title={`طباعة شيك ${check.check_number}`} />

            <div className="max-w-3xl mx-auto mb-4 flex items-center justify-between print:hidden">
                <Link
                    href={`/general-ledger/checks/${check.id}`}
                    className="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold"
                >
                    <ArrowRight size={16} />
                    عودة للتفاصيل
                </Link>
                <button
                    type="button"
                    onClick={() => window.print()}
                    className="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-[#1E6CB6] text-white font-bold"
                >
                    <Printer size={16} />
                    طباعة الشيك
                </button>
            </div>

            <div className="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-300 p-8 print:border-0 print:rounded-none space-y-6">
                <div className="flex items-start justify-between border-b border-slate-200 pb-4">
                    <div>
                        <h1 className="text-xl font-black text-slate-900">{business?.name || 'الشركة'}</h1>
                        {business?.tax_number && <p className="text-slate-600 tabular-nums">الرقم الضريبي: {business.tax_number}</p>}
                    </div>
                    <div className="text-left">
                        <h2 className="text-lg font-black text-[#1E6CB6]">
                            {check.type === 'received' ? 'سند استلام شيك وارد' : 'سند إصدار شيك صادر'}
                        </h2>
                        <p className="font-bold tabular-nums">رقم المستند: {check.document_number}</p>
                        <p className="font-bold tabular-nums">رقم الشيك: {check.check_number}</p>
                        <p className="text-slate-600">الحالة: {STATUS_LABELS[check.status] || check.status}</p>
                    </div>
                </div>

                <table className="w-full border border-slate-200 text-right border-collapse">
                    <tbody>
                        <tr className="border-b border-slate-200">
                            <th className="py-2.5 px-4 bg-slate-50 w-1/3 font-bold">قيمة الشيك</th>
                            <td className="py-2.5 px-4 font-black text-lg tabular-nums">{formatAmount(check.amount)}</td>
                        </tr>
                        <tr className="border-b border-slate-200">
                            <th className="py-2.5 px-4 bg-slate-50 font-bold">الجهة / الحساب المقابل</th>
                            <td className="py-2.5 px-4">
                                {check.contact?.name || (check.contra_account ? `${check.contra_account.code} - ${check.contra_account.name_ar}` : '—')}
                            </td>
                        </tr>
                        <tr className="border-b border-slate-200">
                            <th className="py-2.5 px-4 bg-slate-50 font-bold">البنك المسحوب عليه</th>
                            <td className="py-2.5 px-4">{check.bank_account?.bank_name || check.bank_name || '—'}</td>
                        </tr>
                        <tr className="border-b border-slate-200">
                            <th className="py-2.5 px-4 bg-slate-50 font-bold">تاريخ التحرير / الاستحقاق</th>
                            <td className="py-2.5 px-4 tabular-nums">
                                {String(check.date).slice(0, 10)} / {check.due_date ? String(check.due_date).slice(0, 10) : '—'}
                            </td>
                        </tr>
                        <tr>
                            <th className="py-2.5 px-4 bg-slate-50 font-bold">ملاحظات</th>
                            <td className="py-2.5 px-4">{check.notes || '—'}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    );
}
