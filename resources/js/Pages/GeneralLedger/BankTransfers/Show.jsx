import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import ModalShell from '@/Components/Sales/ModalShell';
import {
    ArrowLeftRight,
    ArrowRight,
    Edit3,
    CheckCircle2,
    RotateCcw,
    Trash2,
    Printer,
    AlertCircle,
    BookOpen,
} from 'lucide-react';

function formatAmount(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

const TYPE_LABELS = {
    transfer: 'تحويل بنكي',
    deposit: 'إيداع بنكي',
    withdrawal: 'سحب بنكي',
};

const STATUS_LABELS = {
    draft: 'مسودة',
    posted: 'مرحّل',
    cancelled: 'ملغي',
};

const STATUS_BADGES = {
    draft: 'bg-amber-50 text-amber-700 border-amber-200',
    posted: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    cancelled: 'bg-red-50 text-red-700 border-red-200',
};

function PartyCard({ title, roleBadge, treasury, bankAccount }) {
    const account = treasury?.account || bankAccount?.account;

    return (
        <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-2">
            <div className="flex items-center justify-between">
                <span className="text-sm font-bold text-slate-500">{title}</span>
                <span className="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-sm font-bold">
                    {roleBadge}
                </span>
            </div>
            {treasury ? (
                <p className="text-base font-black text-slate-900">خزينة: {treasury.name}</p>
            ) : bankAccount ? (
                <p className="text-base font-black text-slate-900">
                    بنك: {bankAccount.bank_name} ({bankAccount.account_number})
                </p>
            ) : (
                <p className="text-slate-400">—</p>
            )}
            {account && (
                <p className="text-sm text-slate-600">
                    الحساب المحاسبي: <span className="font-bold">{account.code}</span> —{' '}
                    {account.name_ar || account.name}
                </p>
            )}
        </div>
    );
}

export default function BankTransferShow({ transfer, can = {} }) {
    const { flash, errors } = usePage().props;
    const [showCancelModal, setShowCancelModal] = useState(false);
    const [cancelReason, setCancelReason] = useState('');

    const handlePost = () => {
        router.post(`/general-ledger/bank-transfers/${transfer.id}/post`, {}, { preserveScroll: true });
    };

    const handleDelete = () => {
        if (!window.confirm('هل أنت متأكد من حذف هذه المسودة؟')) return;
        router.delete(`/general-ledger/bank-transfers/${transfer.id}`);
    };

    const submitCancel = (e) => {
        e.preventDefault();
        router.post(
            `/general-ledger/bank-transfers/${transfer.id}/cancel`,
            { reason: cancelReason },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setShowCancelModal(false);
                    setCancelReason('');
                },
            }
        );
    };

    const journalEntries = transfer.journal_entries || [];

    return (
        <AppLayout title={`عملية ${transfer.transfer_number}`}>
            <Head title={`تفاصيل ${transfer.transfer_number}`} />

            <div className="space-y-6 text-sm max-w-5xl mx-auto">
                <PageHeader
                    title={`${TYPE_LABELS[transfer.type] || 'عملية بنكية'} — ${transfer.transfer_number}`}
                    subtitle={`تاريخ العملية: ${String(transfer.date).slice(0, 10)} | الفرع: ${transfer.branch?.name || '—'}`}
                    icon={ArrowLeftRight}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <Link
                                href="/general-ledger/bank-transfers"
                                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold hover:bg-slate-50"
                            >
                                <ArrowRight size={16} />
                                القائمة
                            </Link>
                            {transfer.status === 'draft' && can.edit && (
                                <Link
                                    href={`/general-ledger/bank-transfers/${transfer.id}/edit`}
                                    className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 text-white font-bold hover:bg-blue-700"
                                >
                                    <Edit3 size={16} />
                                    تعديل
                                </Link>
                            )}
                            {transfer.status === 'draft' && can.post && (
                                <button
                                    type="button"
                                    onClick={handlePost}
                                    className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700"
                                >
                                    <CheckCircle2 size={16} />
                                    ترحيل القيد
                                </button>
                            )}
                            {transfer.status === 'draft' && can.delete && (
                                <button
                                    type="button"
                                    onClick={handleDelete}
                                    className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-red-600 text-white font-bold hover:bg-red-700"
                                >
                                    <Trash2 size={16} />
                                    حذف
                                </button>
                            )}
                            {transfer.status === 'posted' && can.cancel && (
                                <button
                                    type="button"
                                    onClick={() => setShowCancelModal(true)}
                                    className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-amber-600 text-white font-bold hover:bg-amber-700"
                                >
                                    <RotateCcw size={16} />
                                    إلغاء وعكس القيد
                                </button>
                            )}
                            {can.print && (
                                <Link
                                    href={`/general-ledger/bank-transfers/${transfer.id}/print`}
                                    className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-800 text-white font-bold hover:bg-slate-900"
                                >
                                    <Printer size={16} />
                                    طباعة
                                </Link>
                            )}
                        </div>
                    }
                />

                {flash?.success && (
                    <div className="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 font-semibold flex items-center gap-2">
                        <CheckCircle2 size={18} />
                        <span>{flash.success}</span>
                    </div>
                )}

                {errors?.error && (
                    <div className="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-red-800 font-semibold flex items-center gap-2">
                        <AlertCircle size={18} />
                        <span>{errors.error}</span>
                    </div>
                )}

                {/* البطاقة الرئيسية */}
                <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <p className="text-slate-500 font-bold">المبلغ</p>
                        <p className="text-2xl font-black text-slate-900 tabular-nums mt-1">
                            {formatAmount(transfer.amount)}
                        </p>
                    </div>
                    <div>
                        <p className="text-slate-500 font-bold">الحالة</p>
                        <span
                            className={`inline-flex items-center px-3 py-1 rounded-lg border text-sm font-bold mt-1 ${
                                STATUS_BADGES[transfer.status] || ''
                            }`}
                        >
                            {STATUS_LABELS[transfer.status] || transfer.status}
                        </span>
                    </div>
                    <div>
                        <p className="text-slate-500 font-bold">السنة المالية</p>
                        <p className="font-bold text-slate-800 mt-1">{transfer.fiscal_year?.name || '—'}</p>
                    </div>
                    <div>
                        <p className="text-slate-500 font-bold">مركز التكلفة</p>
                        <p className="font-bold text-slate-800 mt-1">
                            {transfer.cost_center ? `${transfer.cost_center.code} - ${transfer.cost_center.name}` : 'لا أحد'}
                        </p>
                    </div>
                    <div>
                        <p className="text-slate-500 font-bold">المرجع</p>
                        <p className="font-semibold text-slate-800 mt-1">{transfer.reference || '—'}</p>
                    </div>
                    <div>
                        <p className="text-slate-500 font-bold">المُنشئ</p>
                        <p className="font-semibold text-slate-800 mt-1">{transfer.creator?.name || '—'}</p>
                    </div>
                    <div className="col-span-2">
                        <p className="text-slate-500 font-bold">ملاحظات</p>
                        <p className="text-slate-800 mt-1">{transfer.notes || '—'}</p>
                    </div>
                </div>

                {/* الطرفان */}
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <PartyCard
                        title="الطرف المصدر"
                        roleBadge="دائن (Credit)"
                        treasury={transfer.from_treasury}
                        bankAccount={transfer.from_bank_account}
                    />
                    <PartyCard
                        title="الطرف المستلم"
                        roleBadge="مدين (Debit)"
                        treasury={transfer.to_treasury}
                        bankAccount={transfer.to_bank_account}
                    />
                </div>

                {/* القيود المحاسبية المرتبطة */}
                <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
                    <div className="flex items-center gap-2">
                        <BookOpen size={18} className="text-[#1E6CB6]" />
                        <h3 className="text-base font-black text-slate-900">القيود المحاسبية المرتبطة</h3>
                    </div>

                    {journalEntries.length === 0 ? (
                        <p className="text-slate-500 font-semibold">
                            لا توجد قيود محاسبية مرحّلة بعد (المستند في وضع المسودة).
                        </p>
                    ) : (
                        <div className="space-y-4">
                            {journalEntries.map((entry) => (
                                <div key={entry.id} className="rounded-xl border border-slate-200 overflow-hidden">
                                    <div className="bg-slate-50 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 border-b border-slate-200">
                                        <div className="font-bold text-slate-800">
                                            قيد رقم <span className="tabular-nums text-[#1E6CB6]">{entry.entry_number}</span>{' '}
                                            — {entry.description}
                                        </div>
                                        <span className="text-sm font-bold text-slate-600">
                                            الحالة: {entry.status === 'reversed' ? 'معكوس' : 'مرحّل'} | التاريخ:{' '}
                                            <span className="tabular-nums">{String(entry.date).slice(0, 10)}</span>
                                        </span>
                                    </div>
                                    <table className="w-full text-right border-collapse">
                                        <thead className="bg-white border-b border-slate-200 text-slate-500">
                                            <tr>
                                                <th className="py-2 px-4 font-bold">الحساب</th>
                                                <th className="py-2 px-4 font-bold">البيان</th>
                                                <th className="py-2 px-4 font-bold">مدين</th>
                                                <th className="py-2 px-4 font-bold">دائن</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {(entry.lines || []).map((line) => (
                                                <tr key={line.id}>
                                                    <td className="py-2.5 px-4 font-bold text-slate-800">
                                                        {line.account?.code} — {line.account?.name_ar || line.account?.name}
                                                    </td>
                                                    <td className="py-2.5 px-4 text-slate-600">{line.description || '—'}</td>
                                                    <td className="py-2.5 px-4 tabular-nums font-bold text-emerald-700">
                                                        {formatAmount(line.debit)}
                                                    </td>
                                                    <td className="py-2.5 px-4 tabular-nums font-bold text-red-700">
                                                        {formatAmount(line.credit)}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>

            {showCancelModal && (
                <ModalShell
                    isOpen={showCancelModal}
                    onClose={() => setShowCancelModal(false)}
                    title={`إلغاء العملية ${transfer.transfer_number}`}
                >
                    <form onSubmit={submitCancel} className="space-y-4 text-sm">
                        <p className="text-slate-700">
                            سيتم إنشاء قيد عكسي متوازن وإعادة الأرصدة دون حذف القيد الأصلي.
                        </p>
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">سبب الإلغاء (اختياري)</label>
                            <textarea
                                value={cancelReason}
                                onChange={(e) => setCancelReason(e.target.value)}
                                rows={3}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                placeholder="أدخل سبب الإلغاء..."
                            />
                        </div>
                        <div className="flex items-center justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setShowCancelModal(false)}
                                className="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-700"
                            >
                                تراجع
                            </button>
                            <button
                                type="submit"
                                className="px-5 py-2 rounded-xl bg-red-600 text-white font-bold hover:bg-red-700"
                            >
                                تأكيد الإلغاء
                            </button>
                        </div>
                    </form>
                </ModalShell>
            )}
        </AppLayout>
    );
}
