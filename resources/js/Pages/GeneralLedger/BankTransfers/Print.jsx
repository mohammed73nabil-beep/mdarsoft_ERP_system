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

const TYPE_LABELS = {
    transfer: 'مستند تحويل بنكي',
    deposit: 'سند إيداع بنكي',
    withdrawal: 'سند سحب بنكي',
};

const STATUS_LABELS = {
    draft: 'مسودة',
    posted: 'مرحّل',
    cancelled: 'ملغي',
};

export default function BankTransferPrint({ transfer, business = {} }) {
    const fromLabel = transfer.from_treasury
        ? `خزينة: ${transfer.from_treasury.name}`
        : transfer.from_bank_account
        ? `بنك: ${transfer.from_bank_account.bank_name} (${transfer.from_bank_account.account_number})`
        : '—';

    const toLabel = transfer.to_treasury
        ? `خزينة: ${transfer.to_treasury.name}`
        : transfer.to_bank_account
        ? `بنك: ${transfer.to_bank_account.bank_name} (${transfer.to_bank_account.account_number})`
        : '—';

    return (
        <div dir="rtl" className="min-h-screen bg-slate-100 py-8 px-4 print:bg-white print:p-0 text-sm">
            <Head title={`طباعة ${transfer.transfer_number}`} />

            <div className="max-w-3xl mx-auto mb-4 flex items-center justify-between print:hidden">
                <Link
                    href={`/general-ledger/bank-transfers/${transfer.id}`}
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
                    طباعة المستند
                </button>
            </div>

            <div className="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-300 p-8 print:border-0 print:rounded-none space-y-6">
                <div className="flex items-start justify-between border-b border-slate-200 pb-4">
                    <div>
                        <h1 className="text-xl font-black text-slate-900">{business?.name || 'الشركة'}</h1>
                        {business?.tax_number && (
                            <p className="text-slate-600 tabular-nums">الرقم الضريبي: {business.tax_number}</p>
                        )}
                        {business?.phone && <p className="text-slate-600 tabular-nums">هاتف: {business.phone}</p>}
                    </div>
                    <div className="text-left">
                        <h2 className="text-lg font-black text-[#1E6CB6]">
                            {TYPE_LABELS[transfer.type] || 'مستند تحويل بنكي'}
                        </h2>
                        <p className="font-bold text-slate-800 tabular-nums">رقم: {transfer.transfer_number}</p>
                        <p className="text-slate-600 tabular-nums">التاريخ: {String(transfer.date).slice(0, 10)}</p>
                        <p className="text-slate-600">الحالة: {STATUS_LABELS[transfer.status] || transfer.status}</p>
                    </div>
                </div>

                <div className="grid grid-cols-2 gap-4">
                    <div className="p-4 rounded-xl border border-slate-200">
                        <p className="text-slate-500 font-bold mb-1">من (الطرف المصدر)</p>
                        <p className="font-black text-slate-900">{fromLabel}</p>
                    </div>
                    <div className="p-4 rounded-xl border border-slate-200">
                        <p className="text-slate-500 font-bold mb-1">إلى (الطرف المستلم)</p>
                        <p className="font-black text-slate-900">{toLabel}</p>
                    </div>
                </div>

                <table className="w-full border border-slate-200 text-right border-collapse">
                    <tbody>
                        <tr className="border-b border-slate-200">
                            <th className="py-2.5 px-4 bg-slate-50 w-1/3 font-bold">المبلغ</th>
                            <td className="py-2.5 px-4 font-black text-lg tabular-nums">
                                {formatAmount(transfer.amount)}
                            </td>
                        </tr>
                        <tr className="border-b border-slate-200">
                            <th className="py-2.5 px-4 bg-slate-50 font-bold">الفرع</th>
                            <td className="py-2.5 px-4">{transfer.branch?.name || '—'}</td>
                        </tr>
                        <tr className="border-b border-slate-200">
                            <th className="py-2.5 px-4 bg-slate-50 font-bold">مركز التكلفة</th>
                            <td className="py-2.5 px-4">
                                {transfer.cost_center
                                    ? `${transfer.cost_center.code} - ${transfer.cost_center.name}`
                                    : 'لا أحد'}
                            </td>
                        </tr>
                        <tr className="border-b border-slate-200">
                            <th className="py-2.5 px-4 bg-slate-50 font-bold">المرجع</th>
                            <td className="py-2.5 px-4">{transfer.reference || '—'}</td>
                        </tr>
                        <tr>
                            <th className="py-2.5 px-4 bg-slate-50 font-bold">البيان / الملاحظات</th>
                            <td className="py-2.5 px-4">{transfer.notes || '—'}</td>
                        </tr>
                    </tbody>
                </table>

                <div className="grid grid-cols-3 gap-6 pt-10 text-center text-slate-700 font-bold">
                    <div className="border-t border-slate-300 pt-2">
                        المحاسب ({transfer.creator?.name || '—'})
                    </div>
                    <div className="border-t border-slate-300 pt-2">أمين الصندوق / البنك</div>
                    <div className="border-t border-slate-300 pt-2">الاعتماد</div>
                </div>
            </div>
        </div>
    );
}
