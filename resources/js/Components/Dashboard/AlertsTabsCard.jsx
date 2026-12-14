import React, { useState, useEffect } from 'react';
import { Link } from '@inertiajs/react';
import { PackageX, CalendarClock, ChevronLeft } from 'lucide-react';

export default function AlertsTabsCard({ alerts = {}, abilities = {} }) {
    const canInventory = Boolean(abilities?.view_inventory);
    const canVisits = Boolean(abilities?.view_visits);

    const [activeTab, setActiveTab] = useState(canInventory ? 'stock' : 'visits');

    useEffect(() => {
        if (activeTab === 'stock' && !canInventory && canVisits) setActiveTab('visits');
        if (activeTab === 'visits' && !canVisits && canInventory) setActiveTab('stock');
    }, [canInventory, canVisits]);

    if (!canInventory && !canVisits) return null;

    const stockRows = alerts?.stockAlerts || [];
    const visitRows = alerts?.visits || [];

    return (
        <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs flex flex-col justify-between" dir="rtl">
            <div>
                <div className="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                    <div className="flex items-center gap-2">
                        {activeTab === 'stock' ? (
                            <PackageX size={18} className="text-[#FF6A00]" />
                        ) : (
                            <CalendarClock size={18} className="text-[#1E6CB6]" />
                        )}
                        <h3 className="text-base font-extrabold text-slate-900">تنبيهات المخزون والمتابعات</h3>
                    </div>

                    <div className="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200">
                        {canInventory && (
                            <button
                                type="button"
                                onClick={() => setActiveTab('stock')}
                                className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-bold transition cursor-pointer ${
                                    activeTab === 'stock' ? 'bg-white text-[#0B1F3A] shadow-xs' : 'text-slate-600'
                                }`}
                            >
                                <span>نقص المخزون</span>
                                <span className="px-2 py-0.5 rounded-full text-sm bg-orange-100 text-orange-800 tabular-nums">
                                    {alerts?.stockAlertsCount || 0}
                                </span>
                            </button>
                        )}
                        {canVisits && (
                            <button
                                type="button"
                                onClick={() => setActiveTab('visits')}
                                className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-bold transition cursor-pointer ${
                                    activeTab === 'visits' ? 'bg-white text-[#0B1F3A] shadow-xs' : 'text-slate-600'
                                }`}
                            >
                                <span>زيارات مستحقة</span>
                                <span className="px-2 py-0.5 rounded-full text-sm bg-blue-100 text-blue-800 tabular-nums">
                                    {alerts?.visitsCount || 0}
                                </span>
                            </button>
                        )}
                    </div>
                </div>

                {activeTab === 'stock' ? (
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-sm border-collapse">
                            <thead>
                                <tr className="bg-slate-50 border-y border-slate-200 text-slate-700 font-bold">
                                    <th className="py-2.5 px-3">المنتج (SKU)</th>
                                    <th className="py-2.5 px-3">المستودع</th>
                                    <th className="py-2.5 px-3 text-left">المتوفر / الحد</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {stockRows.length === 0 ? (
                                    <tr>
                                        <td colSpan={3} className="py-10 text-center text-sm font-bold text-slate-500">
                                            جميع الأصناف فوق حد إعادة الطلب.
                                        </td>
                                    </tr>
                                ) : (
                                    stockRows.map((item, idx) => (
                                        <tr key={`${item.product_id}-${idx}`} className="hover:bg-slate-50/80 transition">
                                            <td className="py-2.5 px-3 font-bold text-slate-800">
                                                <Link href={`/products/${item.product_id}`} className="hover:text-[#1E6CB6] hover:underline">
                                                    {item.product_name}
                                                </Link>
                                                {item.sku && <span className="mr-1.5 font-mono text-slate-500">({item.sku})</span>}
                                            </td>
                                            <td className="py-2.5 px-3 text-slate-600">{item.warehouse_name}</td>
                                            <td className="py-2.5 px-3 text-left font-black tabular-nums">
                                                <span className="text-rose-700">{item.quantity}</span>
                                                <span className="text-slate-400"> / {item.reorder_level}</span>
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
                                    <th className="py-2.5 px-3">العميل</th>
                                    <th className="py-2.5 px-3">المندوب</th>
                                    <th className="py-2.5 px-3">الموعد</th>
                                    <th className="py-2.5 px-3 text-left">الحالة</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {visitRows.length === 0 ? (
                                    <tr>
                                        <td colSpan={4} className="py-10 text-center text-sm font-bold text-slate-500">
                                            لا توجد زيارات متأخرة أو قادمة خلال 3 أيام.
                                        </td>
                                    </tr>
                                ) : (
                                    visitRows.map((v) => (
                                        <tr key={v.id} className="hover:bg-slate-50/80 transition">
                                            <td className="py-2.5 px-3 font-bold text-slate-800">
                                                <Link href={`/contacts/customers/${v.id}`} className="hover:text-[#1E6CB6] hover:underline">
                                                    {v.name}
                                                </Link>
                                            </td>
                                            <td className="py-2.5 px-3 text-slate-600">{v.representative_name}</td>
                                            <td className="py-2.5 px-3 font-bold tabular-nums text-slate-700">{v.next_visit_date}</td>
                                            <td className="py-2.5 px-3 text-left">
                                                <span
                                                    className={`px-2.5 py-0.5 rounded-full text-sm font-bold ${
                                                        v.is_overdue
                                                            ? 'bg-red-50 text-red-700 border border-red-200'
                                                            : 'bg-amber-50 text-amber-800 border border-amber-200'
                                                    }`}
                                                >
                                                    {v.is_overdue ? 'متأخرة' : v.days_diff === 0 ? 'اليوم' : `بعد ${v.days_diff} يوم`}
                                                </span>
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
                <span className="text-slate-500 font-medium">
                    {activeTab === 'stock' ? 'تُستثنى الخدمات والمنتجات الموقوفة' : 'تشمل الزيارات المتأخرة و3 أيام قادمة'}
                </span>
                <Link
                    href={activeTab === 'stock' ? '/inventory/reports/summary' : '/contacts/reports/upcoming-visits'}
                    className="font-bold text-[#1E6CB6] hover:underline inline-flex items-center gap-1"
                >
                    <span>عرض التقرير الكامل</span>
                    <ChevronLeft size={15} />
                </Link>
            </div>
        </div>
    );
}
