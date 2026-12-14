import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportDataTable from '@/Components/Reports/ReportDataTable';

export default function StockReport({ balances, filters, warehouses }) {
    const [warehouseId, setWarehouseId] = useState(filters?.warehouse_id || '');
    const [lowStockOnly, setLowStockOnly] = useState(Boolean(filters?.low_stock_only));
    const [search, setSearch] = useState(filters?.search || '');

    const applyFilters = () => {
        router.get(
            '/reports/stock',
            {
                warehouse_id: warehouseId || undefined,
                low_stock_only: lowStockOnly ? 1 : undefined,
                search: search || undefined,
            },
            { preserveState: true }
        );
    };

    const rows = (balances?.data || []).map((b) => {
        const reorder = Number(b.product?.reorder_level || 0);
        const qty = Number(b.quantity || 0);
        const isLow = reorder > 0 && qty <= reorder;
        return {
            id: b.id,
            warehouse_name: b.warehouse?.name || '—',
            sku: b.product?.sku || '—',
            product_name: b.product?.name || '—',
            quantity: qty,
            reorder_level: reorder,
            selling_price: b.product?.selling_price ?? 0,
            status_label: isLow ? 'نقص مخزون' : 'طبيعي',
            is_low: isLow,
        };
    });

    const columns = [
        { key: 'warehouse_name', label: 'المستودع' },
        { key: 'sku', label: 'SKU' },
        { key: 'product_name', label: 'المنتج' },
        { key: 'quantity', label: 'الرصيد الحالي' },
        { key: 'reorder_level', label: 'حد إعادة الطلب' },
        { key: 'selling_price', label: 'سعر البيع', type: 'currency' },
        {
            key: 'status_label',
            label: 'الحالة',
            render: (row) => (
                <span
                    className={`px-2 py-0.5 rounded font-bold ${
                        row.is_low ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'
                    }`}
                >
                    {row.status_label}
                </span>
            ),
        },
    ];

    const totalQty = rows.reduce((a, r) => a + Number(r.quantity || 0), 0);

    return (
        <ReportsLayout title="تقرير المخزون العام وحد إعادة الطلب" subtitle="عرض الأرصدة الحالية ومقارنتها بحد إعادة الطلب">
            <ReportFilters
                showDates={false}
                showBranch={false}
                onApply={applyFilters}
                onReset={() => router.get('/reports/stock')}
            >
                <div>
                    <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">المستودع</label>
                    <select
                        value={warehouseId}
                        onChange={(e) => setWarehouseId(e.target.value)}
                        className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A] bg-white"
                    >
                        <option value="">جميع المستودعات</option>
                        {(warehouses || []).map((w) => (
                            <option key={w.id} value={w.id}>{w.name}</option>
                        ))}
                    </select>
                </div>
                <div>
                    <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">بحث</label>
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="الاسم أو SKU..."
                        className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A]"
                    />
                </div>
                <label className="flex items-center gap-2 h-9 px-2 text-xs font-semibold text-[#0B1F3A] cursor-pointer">
                    <input
                        type="checkbox"
                        checked={lowStockOnly}
                        onChange={(e) => setLowStockOnly(e.target.checked)}
                    />
                    <span>الأصناف تحت حد الطلب فقط</span>
                </label>
            </ReportFilters>

            <ReportDataTable
                columns={columns}
                rows={rows}
                totals={{ quantity: totalQty }}
                exportFilename="stock-report"
            />
        </ReportsLayout>
    );
}
