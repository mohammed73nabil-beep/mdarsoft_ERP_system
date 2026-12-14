import React from 'react';
import { Head, Link } from '@inertiajs/react';
import { Printer, CheckCircle2 } from 'lucide-react';

function formatAmount(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

export default function JournalEntryPrint({ entry, business }) {
    const isOpening = entry.entry_subtype === 'opening_balance' || entry.entry_subtype === 'account_opening_balance';

    return (
        <div dir="rtl" className="min-h-screen bg-slate-100 p-6 font-['Cairo'] text-slate-900 print:bg-white print:p-0">
            <Head title={`طباعة قيد ${entry.entry_number}`} />

            <div className="max-w-4xl mx-auto mb-4 flex items-center justify-between print:hidden">
                <Link
                    href={`/accounting/journals/${entry.id}`}
                    className="px-4 py-2 rounded-xl bg-white border border-slate-300 text-sm font-bold text-slate-700"
                >
                    العودة للقيد
                </Link>
                <button
                    type="button"
                    onClick={() => window.print()}
                    className="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-[#1E6CB6] text-white text-sm font-bold cursor-pointer"
                >
                    <Printer size={16} />
                    <span>طباعة القيد</span>
                </button>
            </div>

            <div className="max-w-4xl mx-auto bg-white rounded-2xl border border-slate-300 p-8 shadow-sm print:border-0 print:shadow-none space-y-6">
                {/* رأس المنشأة */}
                <div className="flex items-start justify-between border-b-2 border-slate-800 pb-4">
                    <div>
                        <h1 className="text-xl font-black">{business?.name || 'نظام ERP المحاسبي'}</h1>
                        {business?.tax_number && <p className="text-sm text-slate-600">الرقم الضريبي: {business.tax_number}</p>}
                        {business?.phone && <p className="text-sm text-slate-600">الهاتف: {business.phone}</p>}
                    </div>
                    <div className="text-left">
                        <h2 className="text-lg font-black text-[#1E6CB6]">
                            {isOpening ? 'قيد افتتاحي' : 'قيد يومية'}
                        </h2>
                        <p className="text-sm font-mono font-bold">رقم: {entry.entry_number}</p>
                        <p className="text-sm font-semibold">التاريخ: {entry.date}</p>
                    </div>
                </div>

                {/* معلومات القيد */}
                <div className="grid grid-cols-3 gap-4 text-sm bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <div>
                        <span className="text-slate-500 font-bold">الفرع: </span>
                        <span className="font-bold">{entry.branch_name || '—'}</span>
                    </div>
                    <div>
                        <span className="text-slate-500 font-bold">السنة المالية: </span>
                        <span className="font-bold">{entry.fiscal_year_name || '—'}</span>
                    </div>
                    <div className="flex items-center gap-1.5">
                        <span className="text-slate-500 font-bold">التوازن: </span>
                        {entry.is_balanced ? (
                            <span className="inline-flex items-center gap-1 font-bold text-emerald-700">
                                <CheckCircle2 size={14} />
                                <span>القيد متوازن</span>
                            </span>
                        ) : (
                            <span className="font-bold text-red-700">غير متوازن</span>
                        )}
                    </div>
                </div>

                {entry.description && (
                    <div className="text-sm border border-slate-200 rounded-xl p-4">
                        <span className="text-slate-500 font-bold block mb-1">البيان:</span>
                        <p className="font-semibold text-slate-800">{entry.description}</p>
                    </div>
                )}

                {/* جدول السطور */}
                <table className="w-full text-right border-collapse border border-slate-300 text-sm">
                    <thead>
                        <tr className="bg-slate-100 border-b border-slate-300 text-xs font-bold">
                            <th className="p-2.5 border border-slate-300 w-10 text-center">#</th>
                            <th className="p-2.5 border border-slate-300">رمز الحساب</th>
                            <th className="p-2.5 border border-slate-300">اسم الحساب</th>
                            <th className="p-2.5 border border-slate-300">مركز التكلفة</th>
                            <th className="p-2.5 border border-slate-300">الوصف</th>
                            <th className="p-2.5 border border-slate-300">مدين</th>
                            <th className="p-2.5 border border-slate-300">دائن</th>
                        </tr>
                    </thead>
                    <tbody>
                        {(entry.lines || []).map((line, idx) => (
                            <tr key={line.id || idx} className="border-b border-slate-200">
                                <td className="p-2.5 border border-slate-300 text-center font-mono">{idx + 1}</td>
                                <td className="p-2.5 border border-slate-300 font-mono font-bold">{line.account_code}</td>
                                <td className="p-2.5 border border-slate-300 font-bold">{line.account_name}</td>
                                <td className="p-2.5 border border-slate-300">{line.cost_center_name || '—'}</td>
                                <td className="p-2.5 border border-slate-300">{line.description || '—'}</td>
                                <td className="p-2.5 border border-slate-300 font-mono font-bold tabular-nums">
                                    {Number(line.debit) > 0 ? formatAmount(line.debit) : '—'}
                                </td>
                                <td className="p-2.5 border border-slate-300 font-mono font-bold tabular-nums">
                                    {Number(line.credit) > 0 ? formatAmount(line.credit) : '—'}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                    <tfoot>
                        <tr className="bg-slate-50 font-black">
                            <td colSpan={5} className="p-2.5 border border-slate-300 text-left">الإجماليات:</td>
                            <td className="p-2.5 border border-slate-300 font-mono tabular-nums">{formatAmount(entry.total_debit)}</td>
                            <td className="p-2.5 border border-slate-300 font-mono tabular-nums">{formatAmount(entry.total_credit)}</td>
                        </tr>
                    </tfoot>
                </table>

                {/* خانات التوقيع الثلاثية */}
                <div className="grid grid-cols-3 gap-6 pt-12 text-center text-sm font-bold text-slate-700">
                    <div className="border-t border-slate-400 pt-2">أعده ({entry.created_by_name})</div>
                    <div className="border-t border-slate-400 pt-2">راجعه</div>
                    <div className="border-t border-slate-400 pt-2">اعتمده</div>
                </div>
            </div>
        </div>
    );
}
