import React from 'react';
import { Head, Link } from '@inertiajs/react';
import { Printer } from 'lucide-react';

function formatAmount(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

export default function VoucherPrint({ voucher, business }) {
    const isReceipt = voucher.type === 'receipt';
    const sourceLabel = voucher.treasury?.name
        || (voucher.bank_account ? `${voucher.bank_account.bank_name} (${voucher.bank_account.account_number})` : voucher.payment_method?.name)
        || '—';

    return (
        <div dir="rtl" className="min-h-screen bg-slate-100 p-6 font-['Cairo'] text-slate-900 print:bg-white print:p-0">
            <Head title={`طباعة سند ${voucher.voucher_number}`} />

            <div className="max-w-3xl mx-auto mb-4 flex items-center justify-between print:hidden">
                <Link
                    href={`/general-ledger/vouchers/${voucher.id}`}
                    className="px-4 py-2 rounded-xl bg-white border border-slate-300 text-sm font-bold text-slate-700"
                >
                    العودة للسند
                </Link>
                <button
                    type="button"
                    onClick={() => window.print()}
                    className="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-[#1E6CB6] text-white text-sm font-bold cursor-pointer"
                >
                    <Printer size={16} />
                    <span>طباعة السند</span>
                </button>
            </div>

            <div className="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-300 p-8 shadow-sm print:border-0 print:shadow-none space-y-6">
                {/* رأس المنشأة */}
                <div className="flex items-start justify-between border-b-2 border-slate-800 pb-4">
                    <div>
                        <h1 className="text-xl font-black">{business?.name || 'نظام ERP المحاسبي'}</h1>
                        {business?.tax_number && <p className="text-sm text-slate-600">الرقم الضريبي: {business.tax_number}</p>}
                        {business?.phone && <p className="text-sm text-slate-600">الهاتف: {business.phone}</p>}
                    </div>
                    <div className="text-left">
                        <h2 className="text-lg font-black text-[#1E6CB6]">
                            {isReceipt ? 'سند قبض نقدي' : 'سند صرف نقدي'}
                        </h2>
                        <p className="text-sm font-mono font-bold">رقم: {voucher.voucher_number}</p>
                        <p className="text-sm font-semibold">التاريخ: {String(voucher.date).slice(0, 10)}</p>
                    </div>
                </div>

                {/* تفاصيل السند */}
                <div className="grid grid-cols-2 gap-4 text-sm bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <div>
                        <span className="text-slate-500 font-bold">المبلغ: </span>
                        <span className="text-lg font-black tabular-nums">{formatAmount(voucher.amount)}</span>
                    </div>
                    <div>
                        <span className="text-slate-500 font-bold">الفرع: </span>
                        <span className="font-bold">{voucher.branch?.name || '—'}</span>
                    </div>
                    <div>
                        <span className="text-slate-500 font-bold">الخزينة / البنك: </span>
                        <span className="font-bold">{sourceLabel}</span>
                    </div>
                    <div>
                        <span className="text-slate-500 font-bold">الحساب المقابل: </span>
                        <span className="font-bold">
                            {voucher.contra_account?.code} - {voucher.contra_account?.name_ar || voucher.contra_account?.name}
                        </span>
                    </div>
                    {voucher.contact && (
                        <div>
                            <span className="text-slate-500 font-bold">الجهة: </span>
                            <span className="font-bold">{voucher.contact.name}</span>
                        </div>
                    )}
                    {voucher.reference && (
                        <div>
                            <span className="text-slate-500 font-bold">المرجع: </span>
                            <span className="font-bold">{voucher.reference}</span>
                        </div>
                    )}
                </div>

                <div className="text-sm border border-slate-200 rounded-xl p-4">
                    <span className="text-slate-500 font-bold block mb-1">البيان:</span>
                    <p className="font-semibold text-slate-800">{voucher.description || '—'}</p>
                </div>

                <div className="grid grid-cols-3 gap-6 pt-10 text-center text-sm font-bold text-slate-700">
                    <div className="border-t border-slate-400 pt-2">أعده ({voucher.creator?.name || '—'})</div>
                    <div className="border-t border-slate-400 pt-2">راجعه</div>
                    <div className="border-t border-slate-400 pt-2">اعتمده</div>
                </div>
            </div>
        </div>
    );
}
