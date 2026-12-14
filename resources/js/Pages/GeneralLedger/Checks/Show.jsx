import React from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import { FileCheck, ArrowRight, Printer, BookOpen, Activity } from 'lucide-react';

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

const ACTION_LABELS = {
    collect: 'تحصيل / صرف',
    deposit: 'حافظة بنك',
    endorse: 'تظهير',
    bounce: 'ارتداد',
    cancel: 'إلغاء الشيك',
    return: 'إعادة حركة',
};

export default function CheckShow({ check, can = {} }) {
    const { flash } = usePage().props;

    return (
        <AppLayout title={`شيك رقم ${check.check_number}`}>
            <Head title={`تفاصيل شيك ${check.check_number}`} />

            <div className="space-y-6 text-sm max-w-5xl mx-auto">
                <PageHeader
                    title={`${check.type === 'received' ? 'شيك وارد' : 'شيك صادر'} رقم ${check.check_number}`}
                    subtitle={`رقم المستند: ${check.document_number} | الفرع: ${check.branch?.name || '—'}`}
                    icon={FileCheck}
                    actions={
                        <div className="flex items-center gap-2">
                            <Link
                                href="/general-ledger/checks/report"
                                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold"
                            >
                                <ArrowRight size={16} />
                                تقارير الشيكات
                            </Link>
                            {can.execute && (
                                <Link
                                    href="/general-ledger/checks/transactions"
                                    className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#1E6CB6] text-white font-bold"
                                >
                                    <Activity size={16} />
                                    حركة الشيكات
                                </Link>
                            )}
                            {can.print && (
                                <Link
                                    href={`/general-ledger/checks/${check.id}/print`}
                                    className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-800 text-white font-bold"
                                >
                                    <Printer size={16} />
                                    طباعة
                                </Link>
                            )}
                        </div>
                    }
                />

                {flash?.success && (
                    <div className="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 font-semibold">
                        {flash.success}
                    </div>
                )}

                <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <p className="text-slate-500 font-bold">قيمة الشيك</p>
                        <p className="text-2xl font-black text-slate-900 tabular-nums mt-1">{formatAmount(check.amount)}</p>
                    </div>
                    <div>
                        <p className="text-slate-500 font-bold">الحالة</p>
                        <p className="font-black text-[#1E6CB6] mt-1">{STATUS_LABELS[check.status] || check.status}</p>
                    </div>
                    <div>
                        <p className="text-slate-500 font-bold">تاريخ التحرير</p>
                        <p className="font-bold tabular-nums mt-1">{String(check.date).slice(0, 10)}</p>
                    </div>
                    <div>
                        <p className="text-slate-500 font-bold">تاريخ الاستحقاق</p>
                        <p className="font-bold tabular-nums mt-1">{check.due_date ? String(check.due_date).slice(0, 10) : '—'}</p>
                    </div>
                    <div>
                        <p className="text-slate-500 font-bold">جهة التعامل</p>
                        <p className="font-bold mt-1">{check.contact?.name || '—'}</p>
                    </div>
                    <div>
                        <p className="text-slate-500 font-bold">الحساب المقابل</p>
                        <p className="font-bold mt-1">
                            {check.contra_account ? `${check.contra_account.code} - ${check.contra_account.name_ar || check.contra_account.name}` : '—'}
                        </p>
                    </div>
                    <div>
                        <p className="text-slate-500 font-bold">البنك</p>
                        <p className="font-bold mt-1">{check.bank_account?.bank_name || check.bank_name || '—'}</p>
                    </div>
                    <div>
                        <p className="text-slate-500 font-bold">مركز التكلفة</p>
                        <p className="font-bold mt-1">{check.cost_center ? `${check.cost_center.code} - ${check.cost_center.name}` : 'لا أحد'}</p>
                    </div>
                </div>

                {/* سجل حركات الشيك */}
                <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-3">
                    <h3 className="text-base font-black text-slate-900">سجل حركات الشيك</h3>
                    {(check.transactions || []).length === 0 ? (
                        <p className="text-slate-500">لا توجد حركات منفذة على هذا الشيك بعد.</p>
                    ) : (
                        <table className="w-full text-right border-collapse">
                            <thead className="bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <th className="py-2 px-3">التاريخ</th>
                                    <th className="py-2 px-3">الإجراء</th>
                                    <th className="py-2 px-3">من حالة</th>
                                    <th className="py-2 px-3">إلى حالة</th>
                                    <th className="py-2 px-3">الحساب / الجهة</th>
                                    <th className="py-2 px-3">ملاحظات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {check.transactions.map((tx) => (
                                    <tr key={tx.id} className={tx.is_reverted ? 'opacity-50 line-through' : ''}>
                                        <td className="py-2 px-3 tabular-nums">{String(tx.date).slice(0, 10)}</td>
                                        <td className="py-2 px-3 font-bold">{ACTION_LABELS[tx.action] || tx.action}</td>
                                        <td className="py-2 px-3">{STATUS_LABELS[tx.from_status] || tx.from_status}</td>
                                        <td className="py-2 px-3">{STATUS_LABELS[tx.to_status] || tx.to_status}</td>
                                        <td className="py-2 px-3">
                                            {tx.treasury?.name || tx.bank_account?.bank_name || tx.target_account?.name_ar || '—'}
                                        </td>
                                        <td className="py-2 px-3">{tx.notes || '—'}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>

                {/* القيود المحاسبية المرتبطة */}
                <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
                    <div className="flex items-center gap-2">
                        <BookOpen size={18} className="text-[#1E6CB6]" />
                        <h3 className="text-base font-black text-slate-900">القيود المحاسبية المرتبطة</h3>
                    </div>
                    {(check.journal_entries || []).map((entry) => (
                        <div key={entry.id} className="rounded-xl border border-slate-200 overflow-hidden">
                            <div className="bg-slate-50 px-4 py-2 flex justify-between border-b border-slate-200 font-bold">
                                <span>قيد رقم {entry.entry_number} — {entry.description}</span>
                                <span>{entry.status === 'reversed' ? 'معكوس' : 'مرحّل'}</span>
                            </div>
                            <table className="w-full text-right border-collapse">
                                <thead className="border-b border-slate-200">
                                    <tr>
                                        <th className="py-2 px-4">الحساب</th>
                                        <th className="py-2 px-4">مدين</th>
                                        <th className="py-2 px-4">دائن</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {(entry.lines || []).map((line) => (
                                        <tr key={line.id}>
                                            <td className="py-2 px-4 font-bold">{line.account?.code} — {line.account?.name_ar || line.account?.name}</td>
                                            <td className="py-2 px-4 tabular-nums text-emerald-700 font-bold">{formatAmount(line.debit)}</td>
                                            <td className="py-2 px-4 tabular-nums text-red-700 font-bold">{formatAmount(line.credit)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}
