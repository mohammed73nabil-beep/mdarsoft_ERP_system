import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import ModalShell from '@/Components/Sales/ModalShell';
import { Receipt, ArrowRight, Printer, Edit3, Trash2, Send, CheckCircle2, AlertCircle } from 'lucide-react';

function formatMoney(val) {
    return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ر.س';
}

export default function ExpenseShow({ expense, can = {} }) {
    const { props } = usePage();
    const flashSuccess = props?.flash?.success;
    const flashError = props?.errors?.error || props?.flash?.error;
    const [confirmDelete, setConfirmDelete] = useState(false);

    const postedEntry = (expense.journal_entries || []).find((e) => e.status === 'posted');
    const isPosted = Boolean(postedEntry);

    return (
        <AppLayout>
            <Head title={`مصروف ${expense.expense_number}`} />

            <div className="p-4 sm:p-6 space-y-4 text-sm" dir="rtl">
                <PageHeader
                    title={`تفاصيل المصروف: ${expense.expense_number}`}
                    subtitle="عرض بيانات السند والقيود المحاسبية المرتبطة"
                    icon={Receipt}
                    actions={
                        <div className="flex items-center gap-2">
                            <Link
                                href="/expenses/list"
                                className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-bold text-xs"
                            >
                                <ArrowRight className="w-4 h-4" />
                                <span>العودة</span>
                            </Link>
                            {can.print && (
                                <Link
                                    href={`/expenses/${expense.id}/print`}
                                    className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-bold text-xs"
                                >
                                    <Printer className="w-4 h-4" />
                                    <span>طباعة</span>
                                </Link>
                            )}
                            {!isPosted && expense.category?.account_id && can.edit && (
                                <button
                                    type="button"
                                    onClick={() => router.post(`/expenses/${expense.id}/post`)}
                                    className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-600 text-white font-bold text-xs"
                                >
                                    <Send className="w-4 h-4" />
                                    <span>ترحيل محاسبي</span>
                                </button>
                            )}
                            {!isPosted && can.edit && (
                                <Link
                                    href={`/expenses/${expense.id}/edit`}
                                    className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-white font-bold text-xs"
                                    style={{ background: 'var(--color-action)' }}
                                >
                                    <Edit3 className="w-4 h-4" />
                                    <span>تعديل</span>
                                </Link>
                            )}
                            {can.delete && (
                                <button
                                    type="button"
                                    onClick={() => setConfirmDelete(true)}
                                    className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-red-600 text-white font-bold text-xs"
                                >
                                    <Trash2 className="w-4 h-4" />
                                    <span>{isPosted ? 'إلغاء وحذف' : 'حذف'}</span>
                                </button>
                            )}
                        </div>
                    }
                />

                {flashSuccess && (
                    <div className="flex items-center gap-2 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                        <CheckCircle2 className="w-4 h-4 shrink-0" />
                        <span>{flashSuccess}</span>
                    </div>
                )}

                {flashError && (
                    <div className="flex items-center gap-2 p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs font-bold">
                        <AlertCircle className="w-4 h-4 shrink-0" />
                        <span>{flashError}</span>
                    </div>
                )}

                <div className="bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <div><span className="text-slate-500 font-bold">رقم المصروف:</span> <span className="font-mono font-extrabold text-slate-900 mr-1">{expense.expense_number}</span></div>
                    <div><span className="text-slate-500 font-bold">التاريخ:</span> <span className="font-mono text-slate-800 mr-1">{String(expense.date).slice(0, 10)}</span></div>
                    <div><span className="text-slate-500 font-bold">الفرع:</span> <span className="font-bold text-slate-800 mr-1">{expense.branch?.name}</span></div>
                    <div><span className="text-slate-500 font-bold">فئة المصروف:</span> <span className="font-bold text-slate-800 mr-1">{expense.category?.name}</span></div>
                    <div><span className="text-slate-500 font-bold">طريقة الدفع:</span> <span className="font-bold text-slate-800 mr-1">{expense.payment_method?.name}</span></div>
                    <div>
                        <span className="text-slate-500 font-bold">الخزينة / البنك:</span>{' '}
                        <span className="font-bold text-slate-800 mr-1">
                            {expense.treasury?.name || (expense.bank_account ? `${expense.bank_account.bank_name} (${expense.bank_account.account_number})` : 'شبكة / آلي')}
                        </span>
                    </div>
                    <div><span className="text-slate-500 font-bold">الصافي:</span> <span className="font-mono font-bold text-slate-800 mr-1">{formatMoney(expense.amount)}</span></div>
                    <div><span className="text-slate-500 font-bold">الضريبة:</span> <span className="font-mono font-bold text-slate-800 mr-1">{formatMoney(expense.tax_amount)}</span></div>
                    <div><span className="text-slate-500 font-bold">الإجمالي:</span> <span className="font-mono font-extrabold text-blue-700 mr-1">{formatMoney(expense.total_amount)}</span></div>
                    {expense.reference && <div><span className="text-slate-500 font-bold">الرقم المرجعي:</span> <span className="mr-1">{expense.reference}</span></div>}
                    <div><span className="text-slate-500 font-bold">أضيفت بواسطة:</span> <span className="mr-1">{expense.creator?.name}</span></div>
                    <div className="md:col-span-3"><span className="text-slate-500 font-bold">ملاحظة:</span> <span className="mr-1 text-slate-700">{expense.notes || '—'}</span></div>
                </div>

                {/* القيود المحاسبية المرتبطة */}
                <div className="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                    <div className="px-4 py-3 border-b border-slate-200 font-extrabold text-slate-800 text-xs">
                        القيود المحاسبية المرتبطة
                    </div>
                    {(expense.journal_entries || []).length === 0 ? (
                        <div className="p-6 text-center text-xs text-slate-500">
                            لا يوجد قيد محاسبي مرحّل لهذا المصروف حتى الآن.
                        </div>
                    ) : (
                        <div className="divide-y divide-slate-200">
                            {expense.journal_entries.map((entry) => (
                                <div key={entry.id} className="p-4 space-y-2">
                                    <div className="flex items-center justify-between text-xs">
                                        <span className="font-mono font-bold text-slate-800">قيد رقم: {entry.entry_number}</span>
                                        <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700">
                                            {entry.status === 'posted' ? 'مرحّل' : entry.status === 'reversed' ? 'معكوس' : 'مسودة'}
                                        </span>
                                    </div>
                                    <table className="w-full text-right text-xs border-collapse">
                                        <thead>
                                            <tr className="bg-slate-50 text-slate-600">
                                                <th className="px-3 py-2">الحساب</th>
                                                <th className="px-3 py-2">مدين</th>
                                                <th className="px-3 py-2">دائن</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {(entry.lines || []).map((line) => (
                                                <tr key={line.id}>
                                                    <td className="px-3 py-2">{line.account?.code} — {line.account?.name_ar || line.account?.name}</td>
                                                    <td className="px-3 py-2 font-mono">{formatMoney(line.debit)}</td>
                                                    <td className="px-3 py-2 font-mono">{formatMoney(line.credit)}</td>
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

            <ModalShell
                open={confirmDelete}
                onClose={() => setConfirmDelete(false)}
                title={isPosted ? 'تأكيد إلغاء وحذف المصروف' : 'تأكيد حذف المصروف'}
            >
                <p className="text-sm text-slate-700 mb-4">
                    {isPosted
                        ? 'سيتم عكس القيد المحاسبي للمصروف ثم حذفه. هل أنت متأكد؟'
                        : 'هل أنت متأكد من حذف هذا المصروف؟'}
                </p>
                <div className="flex items-center justify-end gap-2">
                    <button type="button" onClick={() => setConfirmDelete(false)} className="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold">
                        إغلاق
                    </button>
                    <button
                        type="button"
                        onClick={() => router.delete(`/expenses/${expense.id}`)}
                        className="px-4 py-2 rounded-xl bg-red-600 text-white text-xs font-bold"
                    >
                        تأكيد الحذف
                    </button>
                </div>
            </ModalShell>
        </AppLayout>
    );
}
