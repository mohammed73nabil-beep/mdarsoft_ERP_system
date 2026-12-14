import React, { useEffect } from 'react';
import { Head } from '@inertiajs/react';

function formatMoney(val) {
    return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ر.س';
}

export default function ExpensePrint({ expense, business }) {
    useEffect(() => {
        const timer = setTimeout(() => window.print(), 300);
        return () => clearTimeout(timer);
    }, []);

    return (
        <div className="min-h-screen bg-white p-8 text-slate-900 text-sm" dir="rtl">
            <Head title={`طباعة مصروف ${expense.expense_number}`} />

            <div className="max-w-2xl mx-auto border border-slate-300 rounded-xl p-6 space-y-6">
                <div className="flex items-start justify-between border-b border-slate-200 pb-4">
                    <div>
                        <h1 className="text-lg font-extrabold">{business?.name || 'نظام ERP المحاسبي'}</h1>
                        {business?.tax_number && <p className="text-xs text-slate-500">الرقم الضريبي: {business.tax_number}</p>}
                    </div>
                    <div className="text-left">
                        <div className="text-base font-extrabold text-blue-700">سند مصروف</div>
                        <div className="font-mono text-xs font-bold">{expense.expense_number}</div>
                    </div>
                </div>

                <div className="grid grid-cols-2 gap-3 text-xs">
                    <div><strong>التاريخ:</strong> {String(expense.date).slice(0, 10)}</div>
                    <div><strong>الفرع:</strong> {expense.branch?.name}</div>
                    <div><strong>فئة المصروف:</strong> {expense.category?.name}</div>
                    <div><strong>طريقة الدفع:</strong> {expense.payment_method?.name}</div>
                    <div><strong>الرقم المرجعي:</strong> {expense.reference || '—'}</div>
                    <div><strong>أضيفت بواسطة:</strong> {expense.creator?.name}</div>
                </div>

                <table className="w-full text-right border border-slate-200 text-xs">
                    <thead>
                        <tr className="bg-slate-100">
                            <th className="p-2 border border-slate-200">البيان</th>
                            <th className="p-2 border border-slate-200">الصافي</th>
                            <th className="p-2 border border-slate-200">الضريبة</th>
                            <th className="p-2 border border-slate-200">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td className="p-2 border border-slate-200">{expense.notes || expense.category?.name}</td>
                            <td className="p-2 border border-slate-200 font-mono">{formatMoney(expense.amount)}</td>
                            <td className="p-2 border border-slate-200 font-mono">{formatMoney(expense.tax_amount)}</td>
                            <td className="p-2 border border-slate-200 font-mono font-bold">{formatMoney(expense.total_amount)}</td>
                        </tr>
                    </tbody>
                </table>

                <div className="flex justify-between pt-8 text-xs text-slate-600 print:flex">
                    <div>المستلم: ___________________</div>
                    <div>المحاسب: ___________________</div>
                    <div>الاعتماد: ___________________</div>
                </div>
            </div>
        </div>
    );
}
