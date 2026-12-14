import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import ModalShell from '@/Components/Sales/ModalShell';
import {
    BookOpenCheck,
    Printer,
    Edit3,
    Trash2,
    CheckCircle2,
    RotateCcw,
    ArrowRight,
    AlertCircle,
} from 'lucide-react';

function formatAmount(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

const STATUS_BADGES = {
    posted: { label: 'مرحّل', bg: 'var(--color-badge-paid-bg)', text: 'var(--color-badge-paid-text)', border: 'var(--color-badge-paid-border)' },
    draft: { label: 'مسودة', bg: 'var(--color-badge-partial-bg)', text: 'var(--color-badge-partial-text)', border: 'var(--color-badge-partial-border)' },
    reversed: { label: 'معكوس', bg: 'var(--color-badge-draft-bg)', text: 'var(--color-badge-draft-text)', border: 'var(--color-badge-draft-border)' },
};

export default function JournalEntryShow({ entry, can = {} }) {
    const { flash = {}, errors: pageErrors = {} } = usePage().props;
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [reverseOpen, setReverseOpen] = useState(false);
    const [reverseReason, setReverseReason] = useState('');

    const isOpening = entry.entry_subtype === 'opening_balance' || entry.entry_subtype === 'account_opening_balance';
    const st = STATUS_BADGES[entry.status] || STATUS_BADGES.draft;

    const handlePost = () => {
        router.post(`/accounting/journals/${entry.id}/post`, {}, { preserveScroll: true });
    };

    const handleDelete = () => {
        router.delete(`/accounting/journals/${entry.id}`);
    };

    const handleReverse = () => {
        router.post(
            `/accounting/journals/${entry.id}/reverse`,
            { reason: reverseReason || undefined },
            {
                preserveScroll: true,
                onFinish: () => {
                    setReverseOpen(false);
                    setReverseReason('');
                },
            }
        );
    };

    return (
        <AppLayout title={`سند قيد ${entry.entry_number}`}>
            <Head title={`سند قيد ${entry.entry_number}`} />

            <PageHeader
                title={`${isOpening ? 'قيد افتتاحي' : 'سند قيد يومية'}: ${entry.entry_number}`}
                icon={BookOpenCheck}
                actions={
                    <div className="flex items-center gap-2 flex-wrap">
                        {can.print && (
                            <Link
                                href={`/accounting/journals/${entry.id}/print`}
                                className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-xs font-bold"
                            >
                                <Printer size={15} />
                                <span>طباعة القيد</span>
                            </Link>
                        )}
                        {entry.status === 'draft' && can.edit && (
                            <Link
                                href={`/accounting/journals/${entry.id}/edit`}
                                className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-50 border border-amber-200 hover:bg-amber-100 text-amber-800 text-xs font-bold"
                            >
                                <Edit3 size={15} />
                                <span>تعديل</span>
                            </Link>
                        )}
                        {entry.status === 'draft' && can.post && (
                            <button
                                type="button"
                                onClick={handlePost}
                                className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-white text-xs font-bold cursor-pointer"
                                style={{ background: 'var(--color-action)' }}
                            >
                                <CheckCircle2 size={15} />
                                <span>ترحيل القيد</span>
                            </button>
                        )}
                        {entry.status === 'draft' && can.delete && (
                            <button
                                type="button"
                                onClick={() => setDeleteOpen(true)}
                                className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-red-50 border border-red-200 hover:bg-red-100 text-red-700 text-xs font-bold cursor-pointer"
                            >
                                <Trash2 size={15} />
                                <span>حذف المسودة</span>
                            </button>
                        )}
                        {entry.status === 'posted' && !entry.reversed_entry_id && can.reverse && (
                            <button
                                type="button"
                                onClick={() => setReverseOpen(true)}
                                className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold cursor-pointer"
                            >
                                <RotateCcw size={15} />
                                <span>عكس القيد</span>
                            </button>
                        )}
                        <Link
                            href={isOpening ? '/accounting/opening-balances' : '/accounting/journals'}
                            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold"
                        >
                            <ArrowRight size={15} />
                            <span>العودة للقائمة</span>
                        </Link>
                    </div>
                }
            />

            <AccountingTabs active={isOpening ? 'opening' : 'journals'} />

            {flash?.success && (
                <div className="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-2">
                    <CheckCircle2 size={18} className="text-emerald-600 shrink-0" />
                    <span>{flash.success}</span>
                </div>
            )}

            {(pageErrors?.error || Object.keys(pageErrors || {}).length > 0) && (
                <div className="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-semibold flex items-center gap-2">
                    <AlertCircle size={18} className="text-red-600 shrink-0" />
                    <span>{pageErrors.error || Object.values(pageErrors)[0]}</span>
                </div>
            )}

            <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs space-y-6">
                {/* رأس السند */}
                <div className="grid grid-cols-2 md:grid-cols-4 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200 text-sm">
                    <div>
                        <span className="text-xs font-bold text-slate-500 block">الرقم المرجعي</span>
                        <span className="font-mono font-black text-slate-900">{entry.entry_number}</span>
                    </div>
                    <div>
                        <span className="text-xs font-bold text-slate-500 block">التاريخ</span>
                        <span className="font-mono font-bold text-slate-800">{entry.date}</span>
                    </div>
                    <div>
                        <span className="text-xs font-bold text-slate-500 block">الفرع / السنة المالية</span>
                        <span className="font-bold text-slate-800">
                            {entry.branch_name || '—'} / {entry.fiscal_year_name || '—'}
                        </span>
                    </div>
                    <div>
                        <span className="text-xs font-bold text-slate-500 block mb-1">الحالة والتوازن</span>
                        <div className="flex items-center gap-2 flex-wrap">
                            <span
                                className="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-bold border"
                                style={{ background: st.bg, color: st.text, borderColor: st.border }}
                            >
                                {st.label}
                            </span>
                            {entry.is_balanced && (
                                <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <CheckCircle2 size={12} />
                                    <span>القيد متوازن</span>
                                </span>
                            )}
                        </div>
                    </div>
                </div>

                {entry.reversed_entry_id && (
                    <div className="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm font-bold flex items-center justify-between">
                        <span>تم عكس هذا القيد بقيد العكس رقم: {entry.reversed_entry_number}</span>
                        <Link href={`/accounting/journals/${entry.reversed_entry_id}`} className="text-[#1E6CB6] hover:underline">
                            عرض قيد العكس
                        </Link>
                    </div>
                )}

                <div className="p-4 rounded-xl border border-slate-200 text-sm">
                    <span className="text-xs font-bold text-slate-500 block mb-1">البيان:</span>
                    <p className="font-semibold text-slate-800">{entry.description || '—'}</p>
                </div>

                {/* جدول السطور */}
                <div className="overflow-x-auto border border-slate-200 rounded-xl">
                    <table className="w-full text-right border-collapse text-sm">
                        <thead>
                            <tr
                                className="text-xs font-bold border-b border-slate-200"
                                style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}
                            >
                                <th className="px-3 py-3 w-12 text-center">#</th>
                                <th className="px-3 py-3">رمز الحساب</th>
                                <th className="px-3 py-3">اسم الحساب</th>
                                <th className="px-3 py-3">مركز التكلفة</th>
                                <th className="px-3 py-3">الوصف</th>
                                <th className="px-3 py-3">مدين</th>
                                <th className="px-3 py-3">دائن</th>
                            </tr>
                        </thead>
                        <tbody>
                            {(entry.lines || []).map((line, idx) => (
                                <tr key={line.id || idx} className="border-b border-slate-100">
                                    <td className="px-3 py-2.5 text-center font-mono text-slate-500">{idx + 1}</td>
                                    <td className="px-3 py-2.5 font-mono font-bold text-slate-800">{line.account_code}</td>
                                    <td className="px-3 py-2.5 font-bold text-slate-800">{line.account_name}</td>
                                    <td className="px-3 py-2.5 text-slate-600">{line.cost_center_name || '—'}</td>
                                    <td className="px-3 py-2.5 text-slate-600">{line.description || '—'}</td>
                                    <td className="px-3 py-2.5 font-mono font-bold text-slate-900 tabular-nums">
                                        {Number(line.debit) > 0 ? formatAmount(line.debit) : '—'}
                                    </td>
                                    <td className="px-3 py-2.5 font-mono font-bold text-slate-900 tabular-nums">
                                        {Number(line.credit) > 0 ? formatAmount(line.credit) : '—'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                        <tfoot>
                            <tr className="bg-slate-50 border-t-2 border-slate-200 font-black">
                                <td colSpan={5} className="px-4 py-3 text-left text-slate-700">الإجمالي:</td>
                                <td className="px-3 py-3 font-mono text-slate-900 tabular-nums">{formatAmount(entry.total_debit)}</td>
                                <td className="px-3 py-3 font-mono text-slate-900 tabular-nums">{formatAmount(entry.total_credit)}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {/* خانات التواقيع */}
                <div className="grid grid-cols-3 gap-6 pt-8 text-center text-sm font-bold text-slate-700">
                    <div className="border-t border-slate-300 pt-2">أعده ({entry.created_by_name})</div>
                    <div className="border-t border-slate-300 pt-2">راجعه</div>
                    <div className="border-t border-slate-300 pt-2">اعتمده</div>
                </div>
            </div>

            <ModalShell open={deleteOpen} onClose={() => setDeleteOpen(false)} title="تأكيد حذف المسودة" maxWidth="max-w-md">
                <div className="space-y-4">
                    <p className="text-sm text-slate-700">
                        هل أنت متأكد من حذف مسودة القيد رقم <span className="font-mono font-bold">{entry.entry_number}</span>؟
                    </p>
                    <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" onClick={() => setDeleteOpen(false)} className="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">
                            إلغاء
                        </button>
                        <button type="button" onClick={handleDelete} className="px-4 py-2 rounded-xl bg-red-600 text-white text-xs font-bold cursor-pointer">
                            تأكيد الحذف
                        </button>
                    </div>
                </div>
            </ModalShell>

            <ModalShell open={reverseOpen} onClose={() => setReverseOpen(false)} title="عكس القيد المحاسبي" maxWidth="max-w-md">
                <div className="space-y-4">
                    <p className="text-sm text-slate-700">
                        سيتم إنشاء قيد عكسي مرحّل يعكس أطراف القيد رقم <span className="font-mono font-bold">{entry.entry_number}</span>.
                    </p>
                    <textarea
                        rows={2}
                        value={reverseReason}
                        onChange={(e) => setReverseReason(e.target.value)}
                        placeholder="سبب العكس (اختياري)..."
                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-800"
                    />
                    <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" onClick={() => setReverseOpen(false)} className="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">
                            إلغاء
                        </button>
                        <button type="button" onClick={handleReverse} className="px-4 py-2 rounded-xl bg-orange-600 text-white text-xs font-bold cursor-pointer">
                            تنفيذ العكس المحاسبي
                        </button>
                    </div>
                </div>
            </ModalShell>
        </AppLayout>
    );
}
