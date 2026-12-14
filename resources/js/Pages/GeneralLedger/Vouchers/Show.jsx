import React from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import { FileText, Printer, Edit3, CheckCircle2, RotateCcw, Trash2, AlertCircle } from 'lucide-react';

function formatAmount(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 4,
        }) + ' ر.س'
    );
}

const STATUS_LABELS = {
    draft: 'مسودة',
    posted: 'مرحّل',
    cancelled: 'ملغي',
};

export default function VoucherShow({ voucher, can = {} }) {
    const { props } = usePage();
    const flashSuccess = props?.flash?.success;
    const flashError = props?.errors?.error || props?.flash?.error;
    const isReceipt = voucher.type === 'receipt';

    return (
        <AppLayout title={`سند ${voucher.voucher_number}`}>
            <Head title={`سند ${voucher.voucher_number}`} />

            <div className="max-w-5xl mx-auto space-y-6">
                <PageHeader
                    title={`${isReceipt ? 'سند استلام نقدي' : 'سند صرف نقدي'} — ${voucher.voucher_number}`}
                    subtitle={`الحالة: ${STATUS_LABELS[voucher.status] || voucher.status} • التاريخ: ${String(voucher.date).slice(0, 10)}`}
                    icon={FileText}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <Link
                                href="/general-ledger/vouchers"
                                className="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-sm font-bold hover:bg-slate-50"
                            >
                                قائمة السندات
                            </Link>
                            {can.edit && voucher.status === 'draft' && (
                                <>
                                    <Link
                                        href={`/general-ledger/vouchers/${voucher.id}/edit`}
                                        className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold"
                                    >
                                        <Edit3 size={15} />
                                        <span>تعديل</span>
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={() => router.post(`/general-ledger/vouchers/${voucher.id}/post`)}
                                        className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-sm font-bold cursor-pointer"
                                    >
                                        <CheckCircle2 size={15} />
                                        <span>ترحيل السند</span>
                                    </button>
                                </>
                            )}
                            {can.delete && voucher.status === 'draft' && (
                                <button
                                    type="button"
                                    onClick={() => router.delete(`/general-ledger/vouchers/${voucher.id}`)}
                                    className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-red-600 text-white text-sm font-bold cursor-pointer"
                                >
                                    <Trash2 size={15} />
                                    <span>حذف المسودة</span>
                                </button>
                            )}
                            {can.delete && voucher.status === 'posted' && (
                                <button
                                    type="button"
                                    onClick={() => router.post(`/general-ledger/vouchers/${voucher.id}/cancel`)}
                                    className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-600 text-white text-sm font-bold cursor-pointer"
                                >
                                    <RotateCcw size={15} />
                                    <span>إلغاء بعكس القيد</span>
                                </button>
                            )}
                            {can.print && (
                                <Link
                                    href={`/general-ledger/vouchers/${voucher.id}/print`}
                                    className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#1E6CB6] text-white text-sm font-bold"
                                >
                                    <Printer size={15} />
                                    <span>طباعة</span>
                                </Link>
                            )}
                        </div>
                    }
                />

                {flashSuccess && (
                    <div className="flex items-center gap-2 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold">
                        <CheckCircle2 size={18} />
                        <span>{flashSuccess}</span>
                    </div>
                )}

                {flashError && (
                    <div className="flex items-center gap-2 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-bold">
                        <AlertCircle size={18} />
                        <span>{flashError}</span>
                    </div>
                )}

                <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 text-sm">
                    <div>
                        <span className="text-slate-500 font-bold block">المبلغ</span>
                        <span className="text-xl font-black text-slate-900 tabular-nums">{formatAmount(voucher.amount)}</span>
                    </div>
                    <div>
                        <span className="text-slate-500 font-bold block">الفرع / السنة المالية</span>
                        <span className="font-bold text-slate-800">
                            {voucher.branch?.name} — {voucher.fiscal_year?.name}
                        </span>
                    </div>
                    <div>
                        <span className="text-slate-500 font-bold block">طريقة الدفع والمصدر</span>
                        <span className="font-bold text-slate-800">
                            {voucher.payment_method?.name}
                            {voucher.treasury ? ` (${voucher.treasury.name})` : ''}
                            {voucher.bank_account ? ` (${voucher.bank_account.bank_name})` : ''}
                        </span>
                    </div>
                    <div>
                        <span className="text-slate-500 font-bold block">الحساب المقابل</span>
                        <span className="font-bold text-[#1E6CB6]">
                            {voucher.contra_account?.code} - {voucher.contra_account?.name_ar || voucher.contra_account?.name}
                        </span>
                    </div>
                    <div>
                        <span className="text-slate-500 font-bold block">الجهة</span>
                        <span className="font-bold text-slate-800">{voucher.contact?.name || '—'}</span>
                    </div>
                    <div>
                        <span className="text-slate-500 font-bold block">المرجع / أنشئ بواسطة</span>
                        <span className="font-bold text-slate-800">
                            {voucher.reference || '—'} / {voucher.creator?.name || '—'}
                        </span>
                    </div>
                    <div className="sm:col-span-2 lg:col-span-3">
                        <span className="text-slate-500 font-bold block">البيان</span>
                        <p className="font-semibold text-slate-800 mt-1">{voucher.description || '—'}</p>
                    </div>
                </div>

                {/* القيود المحاسبية المرتبطة */}
                <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
                    <h3 className="text-base font-extrabold text-slate-900">القيود المحاسبية المرتبطة</h3>
                    {(voucher.journal_entries || []).length === 0 ? (
                        <p className="text-sm text-slate-500 font-semibold">لا توجد قيود مرحّلة بعد (السند في وضع المسودة).</p>
                    ) : (
                        voucher.journal_entries.map((entry) => (
                            <div key={entry.id} className="border border-slate-200 rounded-xl overflow-hidden">
                                <div className="bg-slate-50 px-4 py-2.5 flex items-center justify-between text-sm font-bold">
                                    <span>قيد رقم: <span className="font-mono text-[#1E6CB6]">{entry.entry_number}</span></span>
                                    <span>الحالة: {entry.status}</span>
                                </div>
                                <table className="w-full text-right text-sm">
                                    <thead>
                                        <tr className="border-b border-slate-200 text-slate-600">
                                            <th className="py-2 px-4">الحساب</th>
                                            <th className="py-2 px-4">مدين</th>
                                            <th className="py-2 px-4">دائن</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {(entry.lines || []).map((line) => (
                                            <tr key={line.id}>
                                                <td className="py-2 px-4 font-semibold">
                                                    {line.account?.code} - {line.account?.name_ar || line.account?.name}
                                                </td>
                                                <td className="py-2 px-4 tabular-nums font-bold text-slate-800">{formatAmount(line.debit)}</td>
                                                <td className="py-2 px-4 tabular-nums font-bold text-slate-800">{formatAmount(line.credit)}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ))
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
