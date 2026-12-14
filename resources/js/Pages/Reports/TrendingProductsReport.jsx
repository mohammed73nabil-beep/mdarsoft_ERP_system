import React from 'react';
import { Head } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';

export default function TrendingProductsReport({ items = [] }) {
    return (
        <AppLayout>
            <Head title="تقرير المنتجات الشائعة والأكثر حركة" />
            <div className="mb-5">
                <h1 className="text-xl font-bold text-[#172033]">المنتجات الشائعة والأكثر حركة</h1>
            </div>
            <div className="bg-white border border-[#D5DEE8] rounded-xl overflow-hidden">
                <table className="w-full text-right text-xs border-collapse">
                    <thead className="bg-inv-table-header-dark text-white font-bold">
                        <tr>
                            <th className="p-3 w-12 text-center">#</th>
                            <th className="p-3">SKU</th>
                            <th className="p-3">اسم المنتج</th>
                            <th className="p-3 text-center">الكمية المباعة</th>
                            <th className="p-3 text-center">عدد الحركات</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-[#D5DEE8]">
                        {items.length === 0 ? (
                            <tr><td colSpan={5} className="p-8 text-center text-[#64748B]">لا توجد بيانات.</td></tr>
                        ) : items.map((it, idx) => (
                            <tr key={it.product_id} className="even:bg-[#F7F9FC]">
                                <td className="p-3 text-center font-mono">{idx + 1}</td>
                                <td className="p-3 font-mono text-[#2167B2]">{it.sku}</td>
                                <td className="p-3 font-bold">{it.name}</td>
                                <td className="p-3 text-center font-mono font-bold text-emerald-700">{it.sold_qty}</td>
                                <td className="p-3 text-center font-mono">{it.movements_count}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </AppLayout>
    );
}
