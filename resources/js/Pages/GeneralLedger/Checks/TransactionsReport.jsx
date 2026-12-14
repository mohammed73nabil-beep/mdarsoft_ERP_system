import React, { useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import ModalShell from '@/Components/Sales/ModalShell';
import { FileText, Printer, Edit3, RotateCcw, CheckCircle2, AlertCircle } from 'lucide-react';

function formatAmount(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

const ACTION_LABELS = {
    collect: 'تحصيل / صرف',
    deposit: 'حافظة بنك',
    endorse: 'تظهير',
    bounce: 'ارتداد',
    cancel: 'إلغاء الشيك',
    return: 'إعادة حركة',
};

const ACTION_BADGES = {
    collect: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    deposit: 'bg-amber-50 text-amber-700 border-amber-200',
    endorse: 'bg-purple-50 text-purple-700 border-purple-200',
    bounce: 'bg-red-50 text-red-700 border-red-200',
    cancel: 'bg-rose-50 text-rose-700 border-rose-200',
    return: 'bg-slate-100 text-slate-700 border-slate-200',
};

export default function CheckTransactionsReport({
    transactions = { data: [] },
    summary = {},
    treasuries = [],
    bankAccounts = [],
    accounts = [],
    contacts = [],
    can = {},
}) {
    const { flash, errors: pageErrors } = usePage().props;
    const [editTarget, setEditTarget] = useState(null);
    const [collectChannel, setCollectChannel] = useState('treasury');

    const { data, setData, put, processing, errors } = useForm({
        action: '',
        date: new Date().toISOString().slice(0, 10),
        treasury_id: '',
        bank_account_id: '',
        target_account_id: '',
        contact_id: '',
        notes: '',
    });

    const handleRevert = (tx) => {
        if (!window.confirm(`هل تريد إعادة الحركة وعكس قيدها المحاسبي للشيك ${tx.check?.check_number}؟`)) return;
        router.post(`/general-ledger/checks/transactions/${tx.id}/revert`, {}, { preserveScroll: true });
    };

    const openEditModal = (tx) => {
        setEditTarget(tx);
        setCollectChannel(tx.bank_account_id ? 'bank' : 'treasury');
        setData({
            action: tx.action,
            date: String(tx.date).slice(0, 10),
            treasury_id: tx.treasury_id || '',
            bank_account_id: tx.bank_account_id || '',
            target_account_id: tx.target_account_id || '',
            contact_id: tx.contact_id || '',
            notes: tx.notes || '',
        });
    };

    const submitEdit = (e) => {
        e.preventDefault();
        if (!editTarget) return;
        put(`/general-ledger/checks/transactions/${editTarget.id}`, {
            preserveScroll: true,
            onSuccess: () => setEditTarget(null),
        });
    };

    return (
        <AppLayout title="تقرير حركات الشيكات">
            <Head title="تقرير حركات الشيكات" />

            <div className="space-y-6 text-sm">
                <PageHeader
                    title="تقرير حركات الشيكات"
                    subtitle="عرض كافة الشيكات التي تمت معالجتها مع نوع الإجراء المنفذ وإمكانية الإعادة أو التعديل العكسي"
                    icon={FileText}
                    actions={
                        can.print && (
                            <button
                                type="button"
                                onClick={() => window.print()}
                                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold print:hidden"
                            >
                                <Printer size={16} />
                                طباعة
                            </button>
                        )
                    }
                />

                {flash?.success && (
                    <div className="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 font-semibold flex items-center gap-2">
                        <CheckCircle2 size={18} />
                        <span>{flash.success}</span>
                    </div>
                )}
                {(errors?.error || pageErrors?.error) && (
                    <div className="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-red-800 font-semibold flex items-center gap-2">
                        <AlertCircle size={18} />
                        <span>{errors?.error || pageErrors?.error}</span>
                    </div>
                )}

                <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <p className="text-slate-500 font-bold">إجمالي الشيكات المعالجة</p>
                        <p className="text-2xl font-black tabular-nums mt-1">{summary.total_checks ?? 0}</p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <p className="text-slate-500 font-bold">واردة</p>
                        <p className="text-2xl font-black text-emerald-700 tabular-nums mt-1">{summary.received_count ?? 0}</p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <p className="text-slate-500 font-bold">صادرة</p>
                        <p className="text-2xl font-black text-amber-700 tabular-nums mt-1">{summary.issued_count ?? 0}</p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <p className="text-slate-500 font-bold">إجمالي القيمة</p>
                        <p className="text-xl font-black text-purple-700 tabular-nums mt-1">{formatAmount(summary.total_value)}</p>
                    </div>
                </div>

                <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse">
                            <thead className="bg-slate-50 border-b border-slate-200 text-slate-600">
                                <tr>
                                    <th className="py-3 px-4 font-bold">#</th>
                                    <th className="py-3 px-4 font-bold">نوع الشيك</th>
                                    <th className="py-3 px-4 font-bold">رقم الشيك</th>
                                    <th className="py-3 px-4 font-bold">العميل / المورد</th>
                                    <th className="py-3 px-4 font-bold">قيمة الشيك</th>
                                    <th className="py-3 px-4 font-bold">نوع الحركة</th>
                                    <th className="py-3 px-4 font-bold">الحساب المستخدم</th>
                                    <th className="py-3 px-4 font-bold">تاريخ الحركة</th>
                                    <th className="py-3 px-4 font-bold print:hidden">إجراءات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {transactions.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={9} className="py-10 text-center text-slate-500 font-semibold">
                                            لا توجد حركات مسجلة للشيكات.
                                        </td>
                                    </tr>
                                ) : (
                                    transactions.data.map((tx, idx) => {
                                        const canModify =
                                            can.edit_action &&
                                            !tx.is_reverted &&
                                            tx.action !== 'return' &&
                                            tx.check?.status === tx.to_status;

                                        return (
                                            <tr key={tx.id} className={tx.is_reverted ? 'opacity-50' : ''}>
                                                <td className="py-3 px-4 tabular-nums">{(transactions.from || 1) + idx}</td>
                                                <td className="py-3 px-4 font-bold">
                                                    {tx.check?.type === 'received' ? 'وارد' : 'صادر'}
                                                </td>
                                                <td className="py-3 px-4 font-bold tabular-nums">
                                                    <Link href={`/general-ledger/checks/${tx.check_id}`} className="text-[#1E6CB6]">
                                                        {tx.check?.check_number}
                                                    </Link>
                                                </td>
                                                <td className="py-3 px-4">{tx.check?.contact?.name || '—'}</td>
                                                <td className="py-3 px-4 font-black tabular-nums">{formatAmount(tx.check?.amount)}</td>
                                                <td className="py-3 px-4">
                                                    <span className={`inline-flex px-2.5 py-1 rounded-lg border font-bold ${ACTION_BADGES[tx.action] || ''}`}>
                                                        {ACTION_LABELS[tx.action] || tx.action}
                                                    </span>
                                                </td>
                                                <td className="py-3 px-4">
                                                    {tx.treasury?.name || tx.bank_account?.bank_name || tx.target_account?.name_ar || '—'}
                                                </td>
                                                <td className="py-3 px-4 tabular-nums">{String(tx.date).slice(0, 10)}</td>
                                                <td className="py-3 px-4 print:hidden">
                                                    {canModify ? (
                                                        <div className="flex items-center gap-1.5">
                                                            <button
                                                                type="button"
                                                                onClick={() => openEditModal(tx)}
                                                                className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-600 text-white font-bold text-sm"
                                                            >
                                                                <Edit3 size={13} />
                                                                تعديل
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => handleRevert(tx)}
                                                                className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-600 text-white font-bold text-sm"
                                                            >
                                                                <RotateCcw size={13} />
                                                                إعادة
                                                            </button>
                                                        </div>
                                                    ) : (
                                                        <span className="text-slate-400">—</span>
                                                    )}
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {editTarget && (
                <ModalShell
                    isOpen={!!editTarget}
                    onClose={() => setEditTarget(null)}
                    title={`تعديل إجراء الشيك رقم ${editTarget.check?.check_number}`}
                >
                    <form onSubmit={submitEdit} className="space-y-4 text-sm">
                        <p className="text-slate-600 font-semibold">
                            سيتم عكس قيد الإجراء السابق آلياً وتسجيل قيد الإجراء الجديد.
                        </p>
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">الإجراء الجديد *</label>
                            <select
                                value={data.action}
                                onChange={(e) => setData('action', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                required
                            >
                                {editTarget.check?.type === 'received' && editTarget.from_status === 'pending' && (
                                    <option value="deposit">حافظة بنك</option>
                                )}
                                <option value="collect">تحصيل / صرف</option>
                                {editTarget.check?.type === 'received' && editTarget.from_status === 'pending' && (
                                    <option value="endorse">تظهير</option>
                                )}
                                <option value="bounce">ارتداد</option>
                                <option value="cancel">إلغاء الشيك</option>
                            </select>
                        </div>
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">تاريخ الحركة *</label>
                            <input
                                type="date"
                                value={data.date}
                                onChange={(e) => setData('date', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                required
                            />
                        </div>

                        {data.action === 'deposit' && (
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">الحساب البنكي للحافظة *</label>
                                <select
                                    value={data.bank_account_id}
                                    onChange={(e) => setData((prev) => ({ ...prev, bank_account_id: e.target.value, treasury_id: '' }))}
                                    className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                    required
                                >
                                    <option value="">اختر الحساب البنكي...</option>
                                    {bankAccounts.map((b) => (
                                        <option key={b.id} value={b.id}>{b.bank_name} ({b.account_number})</option>
                                    ))}
                                </select>
                            </div>
                        )}

                        {data.action === 'endorse' && (
                            <div className="space-y-3">
                                <div>
                                    <label className="block font-bold text-slate-700 mb-1">المستفيد / جهة التعامل (المظهر إليه) *</label>
                                    <select
                                        value={data.contact_id}
                                        onChange={(e) => setData('contact_id', e.target.value)}
                                        className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                        required
                                    >
                                        <option value="">اختر جهة التعامل...</option>
                                        {contacts.map((c) => (
                                            <option key={c.id} value={c.id}>{c.name}</option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <label className="block font-bold text-slate-700 mb-1">الحساب المقابل *</label>
                                    <select
                                        value={data.target_account_id}
                                        onChange={(e) => setData('target_account_id', e.target.value)}
                                        className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                        required
                                    >
                                        <option value="">اختر الحساب المقابل...</option>
                                        {accounts.map((a) => (
                                            <option key={a.id} value={a.id}>{a.code} - {a.name_ar || a.name}</option>
                                        ))}
                                    </select>
                                </div>
                            </div>
                        )}

                        {data.action === 'collect' && (
                            <div className="space-y-2">
                                <div className="flex gap-2">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setCollectChannel('treasury');
                                            setData((prev) => ({ ...prev, bank_account_id: '' }));
                                        }}
                                        className={`px-3 py-1 rounded-lg border font-bold ${
                                            collectChannel === 'treasury' ? 'bg-[#1E6CB6] text-white' : 'bg-white'
                                        }`}
                                    >
                                        خزينة
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setCollectChannel('bank');
                                            setData((prev) => ({ ...prev, treasury_id: '' }));
                                        }}
                                        className={`px-3 py-1 rounded-lg border font-bold ${
                                            collectChannel === 'bank' ? 'bg-[#1E6CB6] text-white' : 'bg-white'
                                        }`}
                                    >
                                        بنك
                                    </button>
                                </div>
                                {collectChannel === 'treasury' ? (
                                    <select
                                        value={data.treasury_id}
                                        onChange={(e) => setData((prev) => ({ ...prev, treasury_id: e.target.value, bank_account_id: '' }))}
                                        className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                        required
                                    >
                                        <option value="">اختر الخزينة...</option>
                                        {treasuries.map((t) => (
                                            <option key={t.id} value={t.id}>{t.name}</option>
                                        ))}
                                    </select>
                                ) : (
                                    <select
                                        value={data.bank_account_id}
                                        onChange={(e) => setData((prev) => ({ ...prev, bank_account_id: e.target.value, treasury_id: '' }))}
                                        className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                        required
                                    >
                                        <option value="">اختر البنك...</option>
                                        {bankAccounts.map((b) => (
                                            <option key={b.id} value={b.id}>{b.bank_name} ({b.account_number})</option>
                                        ))}
                                    </select>
                                )}
                            </div>
                        )}

                        <div className="flex justify-end gap-2 pt-2">
                            <button
                                type="button"
                                onClick={() => setEditTarget(null)}
                                className="px-4 py-2 rounded-xl border border-slate-300 font-bold"
                            >
                                إلغاء
                            </button>
                            <button
                                type="submit"
                                disabled={processing}
                                className="px-5 py-2 rounded-xl bg-purple-600 text-white font-bold hover:bg-purple-700"
                            >
                                حفظ التعديل
                            </button>
                        </div>
                    </form>
                </ModalShell>
            )}
        </AppLayout>
    );
}
