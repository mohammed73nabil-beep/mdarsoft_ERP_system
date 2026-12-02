import React, { useState, useEffect } from 'react';
import { Link } from '@inertiajs/react';
import { ReceiptText, ChevronLeft, AlertTriangle } from 'lucide-react';
import { formatCurrency } from '@/Components/Sales/formatCurrency';

export default function DuesTabsCard({ dues = {}, abilities = {} }) {
    const canSales = Boolean(abilities?.view_sales);
    const canPurchases = Boolean(abilities?.view_purchases);

    const [activeTab, setActiveTab] = useState(canSales ? 'sales' : 'purchases');

    useEffect(() => {
        if (activeTab === 'sales' && !canSales && canPurchases) setActiveTab('purchases');
        if (activeTab === 'purchases' && !canPurchases && canSales) setActiveTab('sales');
    }, [canSales, canPurchases]);

    if (!canSales && !canPurchases) return null;

    const salesRows = dues?.sales || [];
    const purchasesRows = dues?.purchases || [];

    return (
        <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs flex flex-col justify-between" dir="rtl">
            <div>
                <div className="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                    <div className="flex items-center gap-2">
                        <AlertTriangle size={18} className="text-[#FF6A00]" />
                        <h3 className="text-base font-extrabold text-slate-900">مستحقات الفواتير المفتوحة</h3>
                    </div>

                    <div className="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200">
                        {canSales && (
                            <button
                                type="button"
                                onClick={() => setActiveTab('sales')}
                                className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-bold transition cursor-pointer ${
                                    activeTab === 'sales' ? 'bg-white text-[#0B1F3A] shadow-xs' : 'text-slate-600'
                                }`}
                            >
                                <span>العملاء</span>
                                <span className="px-2 py-0.5 rounded-full text-sm bg-amber-100 text-amber-800 tabular-nums">
                                    {dues?.salesCount || 0}
                                </span>
                            </button>
                        )}
                        {canPurchases && (
                            <button
                                type="button"
                                onClick={() => setActiveTab('purchases')}
                                className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-bold transition cursor-pointer ${
                                    activeTab === 'purchases' ? 'bg-white text-[#0B1F3A] shadow-xs' : 'text-slate-600'
                                }`}
                            >
                                <span>الموردين</span>
                                <span className="px-2 py-0.5 rounded-full text-sm bg-rose-100 text-rose-800 tabular-nums">
                                    {dues?.purchasesCount || 0}
                                </span>
                            </button>
                        )}
                    </div>
                </div>

                {activeTab === 'sales' ? (
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-sm border-collapse">
                            <thead>
                                <tr className="bg-slate-50 border-y border-slate-200 text-slate-700 font-bold">
                                    <th className="py-2.5 px-3">العميل</th>
                                    <th className="py-2.5 px-3">الفاتورة</th>
                                    <th className="py-2.5 px-3">الفرع</th>
                                    <th className="py-2.5 px-3 text-left">المتبقي</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {salesRows.length === 0 ? (
                                    <tr>
                                        <td colSpan={4} className="py-10 text-center text-sm font-bold text-slate-500">
                                            لا توجد فواتير مبيعات مستحقة التحصيل حالياً.
                                        </td>
                                    </tr>
                                ) : (
                                    salesRows.map((r) => (
                                        <tr key={r.id} className="hover:bg-slate-50/80 transition">
                                            <td className="py-2.5 px-3 font-bold text-slate-800">
                                                {r.contact_id ? (
                                                    <Link href={`/contacts/${r.contact_id}/ledger`} className="hover:text-[#1E6CB6] hover:underline">
                                                        {r.contact_name}
                                                    </Link>
                                                ) : r.contact_name}
                                            </td>
                                            <td className="py-2.5 px-3 font-mono font-bold">
                                                <Link href={`/sales/${r.id}`} className="text-[#1E6CB6] hover:underline">
                                                    {r.order_number}
                                                </Link>
                                            </td>
                                            <td className="py-2.5 px-3 text-slate-600">{r.branch_name}</td>
                                            <td className="py-2.5 px-3 text-left font-black text-amber-700 tabular-nums">
                                                {formatCurrency(r.due_amount)}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-sm border-collapse">
                            <thead>
                                <tr className="bg-slate-50 border-y border-slate-200 text-slate-700 font-bold">
                                    <th className="py-2.5 px-3">المورد</th>
                                    <th className="py-2.5 px-3">المرجع</th>
                                    <th className="py-2.5 px-3">الفرع</th>
                                    <th className="py-2.5 px-3 text-left">المتبقي</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {purchasesRows.length === 0 ? (
                                    <tr>
                                        <td colSpan={4} className="py-10 text-center text-sm font-bold text-slate-500">
                                            لا توجد مستحقات غير مسددة للموردين حالياً.
                                        </td>
                                    </tr>
                                ) : (
                                    purchasesRows.map((r) => (
                                        <tr key={r.id} className="hover:bg-slate-50/80 transition">
                                            <td className="py-2.5 px-3 font-bold text-slate-800">
                                                {r.contact_id ? (
                                                    <Link href={`/contacts/${r.contact_id}/ledger`} className="hover:text-[#1E6CB6] hover:underline">
                                                        {r.contact_name}
                                                    </Link>
                                                ) : r.contact_name}
                                            </td>
                                            <td className="py-2.5 px-3 font-mono font-bold">
                                                <Link href={`/purchases/${r.id}`} className="text-[#1E6CB6] hover:underline">
                                                    {r.order_number}
                                                </Link>
                                            </td>
                                            <td className="py-2.5 px-3 text-slate-600">{r.branch_name}</td>
                                            <td className="py-2.5 px-3 text-left font-black text-rose-700 tabular-nums">
                                                {formatCurrency(r.due_amount)}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <div className="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-sm">
                <span className="text-slate-500 font-medium">تعرض الفواتير المفتوحة الأعلى مديونية</span>
                <Link
                    href={activeTab === 'sales' ? '/sales/all' : '/purchases/list'}
                    className="font-bold text-[#1E6CB6] hover:underline inline-flex items-center gap-1"
                >
                    <span>عرض القائمة كاملة</span>
                    <ChevronLeft size={15} />
                </Link>
            </div>
        </div>
    );
}
