import React, { useState, useEffect } from 'react';
import { Link } from '@inertiajs/react';
import { Truck, ClipboardList, FileText, BookOpen, ChevronLeft } from 'lucide-react';
import { formatCurrency } from '@/Components/Sales/formatCurrency';

export default function PendingOperationsSection({ pending = {}, recentAccounts = null, abilities = {} }) {
    const canShipments = Boolean(abilities?.view_shipments);
    const canPurchases = Boolean(abilities?.view_purchase_requests);
    const canSales = Boolean(abilities?.view_sales);
    const canAccounts = Boolean(abilities?.view_accounts && recentAccounts);

    const tabs = [
        canShipments && { key: 'shipments', label: 'شحنات معلقة', count: pending?.shipmentsCount || 0, icon: Truck },
        canPurchases && { key: 'purchases', label: 'مشتريات بانتظار الاستلام', count: pending?.purchaseQueueCount || 0, icon: ClipboardList },
        canSales && { key: 'sales', label: 'عروض أسعار ومسودات', count: pending?.salesQueueCount || 0, icon: FileText },
        canAccounts && { key: 'accounts', label: 'دليل الحسابات النشطة', count: recentAccounts.length, icon: BookOpen },
    ].filter(Boolean);

    const [activeTab, setActiveTab] = useState(tabs[0]?.key || '');

    useEffect(() => {
        if (tabs.length > 0 && !tabs.some((t) => t.key === activeTab)) {
            setActiveTab(tabs[0].key);
        }
    }, [tabs.length]);

    if (tabs.length === 0) return null;

    const shipments = pending?.shipments || [];
    const purchaseQueue = pending?.purchaseQueue || [];
    const salesQueue = pending?.salesQueue || [];

    return (
        <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs mb-6" dir="rtl">
            <div className="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
                <h3 className="text-base font-extrabold text-slate-900">قائمة العمليات المنتظرة والحسابات</h3>

                <div className="flex flex-wrap items-center gap-1.5 bg-slate-100 p-1 rounded-xl border border-slate-200">
                    {tabs.map((tab) => {
                        const Icon = tab.icon;
                        const active = activeTab === tab.key;
                        return (
                            <button
                                key={tab.key}
                                type="button"
                                onClick={() => setActiveTab(tab.key)}
                                className={`inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-sm font-bold transition cursor-pointer ${
                                    active ? 'bg-white text-[#0B1F3A] shadow-xs' : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                <Icon size={15} className={active ? 'text-[#FF6A00]' : 'text-slate-500'} />
                                <span>{tab.label}</span>
                                <span className="px-2 py-0.5 rounded-full text-sm bg-slate-200/80 text-slate-800 tabular-nums">
                                    {tab.count}
                                </span>
                            </button>
                        );
                    })}
                </div>
            </div>

            {activeTab === 'shipments' && (
                <div className="overflow-x-auto">
                    <table className="w-full text-right text-sm border-collapse">
                        <thead>
                            <tr className="bg-slate-50 border-y border-slate-200 text-slate-700 font-bold">
                                <th className="py-2.5 px-3">رقم الفاتورة</th>
                                <th className="py-2.5 px-3">العميل</th>
                                <th className="py-2.5 px-3">الجوال</th>
                                <th className="py-2.5 px-3">الفرع</th>
                                <th className="py-2.5 px-3">شركة الشحن</th>
                                <th className="py-2.5 px-3">الحالة</th>
                                <th className="py-2.5 px-3 text-left">إجراء</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {shipments.length === 0 ? (
                                <tr>
                                    <td colSpan={7} className="py-10 text-center font-bold text-slate-500">
                                        لا توجد شحنات معلقة بانتظار التجهيز.
                                    </td>
                                </tr>
                            ) : (
                                shipments.map((s) => (
                                    <tr key={s.id} className="hover:bg-slate-50/80">
                                        <td className="py-2.5 px-3 font-mono font-bold text-[#1E6CB6]">
                                            <Link href={`/sales/${s.sale_order_id}`} className="hover:underline">{s.order_number}</Link>
                                        </td>
                                        <td className="py-2.5 px-3 font-bold text-slate-800">{s.customer_name}</td>
                                        <td className="py-2.5 px-3 tabular-nums text-slate-600">{s.phone}</td>
                                        <td className="py-2.5 px-3 text-slate-600">{s.branch_name}</td>
                                        <td className="py-2.5 px-3 text-slate-700">{s.company_name}</td>
                                        <td className="py-2.5 px-3">
                                            <span className="px-2.5 py-0.5 rounded-full text-sm font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                                {s.status === 'packed' ? 'معبأة' : 'طلب'}
                                            </span>
                                        </td>
                                        <td className="py-2.5 px-3 text-left">
                                            <Link href="/sales/shipments" className="font-bold text-[#1E6CB6] hover:underline">
                                                متابعة الشحنة
                                            </Link>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            )}

            {activeTab === 'purchases' && (
                <div className="overflow-x-auto">
                    <table className="w-full text-right text-sm border-collapse">
                        <thead>
                            <tr className="bg-slate-50 border-y border-slate-200 text-slate-700 font-bold">
                                <th className="py-2.5 px-3">النوع</th>
                                <th className="py-2.5 px-3">المرجع</th>
                                <th className="py-2.5 px-3">المورد</th>
                                <th className="py-2.5 px-3">الفرع</th>
                                <th className="py-2.5 px-3">التاريخ</th>
                                <th className="py-2.5 px-3 text-left">إجراء</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {purchaseQueue.length === 0 ? (
                                <tr>
                                    <td colSpan={6} className="py-10 text-center font-bold text-slate-500">
                                        لا توجد طلبيات أو أوامر شراء بانتظار الاستلام.
                                    </td>
                                </tr>
                            ) : (
                                purchaseQueue.map((item) => (
                                    <tr key={`${item.kind}-${item.id}`} className="hover:bg-slate-50/80">
                                        <td className="py-2.5 px-3 font-bold text-slate-700">{item.kind_label}</td>
                                        <td className="py-2.5 px-3 font-mono font-bold text-[#1E6CB6]">
                                            <Link href={item.href} className="hover:underline">{item.ref}</Link>
                                        </td>
                                        <td className="py-2.5 px-3 font-bold text-slate-800">{item.supplier_name}</td>
                                        <td className="py-2.5 px-3 text-slate-600">{item.branch_name}</td>
                                        <td className="py-2.5 px-3 tabular-nums text-slate-600">{item.date}</td>
                                        <td className="py-2.5 px-3 text-left">
                                            <Link href={item.href} className="font-bold text-[#1E6CB6] hover:underline">
                                                استعراض / استلام
                                            </Link>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            )}

            {activeTab === 'sales' && (
                <div className="overflow-x-auto">
                    <table className="w-full text-right text-sm border-collapse">
                        <thead>
                            <tr className="bg-slate-50 border-y border-slate-200 text-slate-700 font-bold">
                                <th className="py-2.5 px-3">النوع</th>
                                <th className="py-2.5 px-3">المرجع</th>
                                <th className="py-2.5 px-3">العميل</th>
                                <th className="py-2.5 px-3">الفرع</th>
                                <th className="py-2.5 px-3">التاريخ</th>
                                <th className="py-2.5 px-3 text-left">الإجمالي</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {salesQueue.length === 0 ? (
                                <tr>
                                    <td colSpan={6} className="py-10 text-center font-bold text-slate-500">
                                        لا توجد عروض أسعار مرسلة أو مسودات معلقة.
                                    </td>
                                </tr>
                            ) : (
                                salesQueue.map((item) => (
                                    <tr key={`${item.kind}-${item.id}`} className="hover:bg-slate-50/80">
                                        <td className="py-2.5 px-3 font-bold text-slate-700">{item.kind_label}</td>
                                        <td className="py-2.5 px-3 font-mono font-bold text-[#1E6CB6]">
                                            <Link href={item.href} className="hover:underline">{item.ref}</Link>
                                        </td>
                                        <td className="py-2.5 px-3 font-bold text-slate-800">{item.customer_name}</td>
                                        <td className="py-2.5 px-3 text-slate-600">{item.branch_name}</td>
                                        <td className="py-2.5 px-3 tabular-nums text-slate-600">{item.date}</td>
                                        <td className="py-2.5 px-3 text-left font-bold tabular-nums">{formatCurrency(item.total_amount)}</td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            )}

            {activeTab === 'accounts' && canAccounts && (
                <div className="overflow-x-auto">
                    <table className="w-full text-right text-sm border-collapse">
                        <thead>
                            <tr className="bg-slate-50 border-y border-slate-200 text-slate-700 font-bold">
                                <th className="py-2.5 px-4">كود الحساب</th>
                                <th className="py-2.5 px-4">اسم الحساب</th>
                                <th className="py-2.5 px-4">النوع</th>
                                <th className="py-2.5 px-4">طبيعة الحساب</th>
                                <th className="py-2.5 px-4 text-left">الحالة</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {recentAccounts.map((acc) => (
                                <tr key={acc.id} className="hover:bg-slate-50/80 transition">
                                    <td className="py-2.5 px-4 font-mono font-bold text-[#1E6CB6]">{acc.code}</td>
                                    <td className="py-2.5 px-4 font-bold text-slate-800">{acc.name}</td>
                                    <td className="py-2.5 px-4">
                                        <span className="px-2.5 py-0.5 rounded-full text-sm font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                            {acc.type === 'asset' && 'أصول'}
                                            {acc.type === 'liability' && 'خصوم'}
                                            {acc.type === 'equity' && 'حقوق ملكية'}
                                            {acc.type === 'revenue' && 'إيرادات'}
                                            {acc.type === 'expense' && 'مصروفات'}
                                        </span>
                                    </td>
                                    <td className="py-2.5 px-4">
                                        <span className={`font-bold ${acc.nature === 'debit' ? 'text-emerald-700' : 'text-[#1E6CB6]'}`}>
                                            {acc.nature === 'debit' ? 'مدين' : 'دائن'}
                                        </span>
                                    </td>
                                    <td className="py-2.5 px-4 text-left">
                                        <span className="px-2.5 py-0.5 rounded-md text-sm text-emerald-700 bg-emerald-50 border border-emerald-200 font-bold">نشط</span>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    <div className="mt-3 flex justify-end">
                        <Link href="/accounts" className="text-sm font-bold text-[#1E6CB6] hover:underline inline-flex items-center gap-1">
                            <span>عرض دليل الحسابات كاملاً</span>
                            <ChevronLeft size={15} />
                        </Link>
                    </div>
                </div>
            )}
        </div>
    );
}
