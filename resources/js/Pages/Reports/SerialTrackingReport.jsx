import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportDataTable from '@/Components/Reports/ReportDataTable';

const STATUS_LABELS = {
    in_stock: 'في المخزون',
    sold: 'مباع',
    damaged: 'تالف',
    transferred: 'محول',
    returned: 'مرتجع',
    returned_to_supplier: 'مرتجع للمورد',
};

export default function SerialTrackingReport({ serials, filters, warehouses }) {
    const [status, setStatus] = useState(filters?.status || '');
    const [warehouseId, setWarehouseId] = useState(filters?.warehouse_id || '');
    const [search, setSearch] = useState(filters?.search || '');

    const applyFilters = () => {
        router.get(
            '/reports/serial-tracking',
            {
                status: status || undefined,
                warehouse_id: warehouseId || undefined,
                search: search || undefined,
            },
            { preserveState: true }
        );
    };

    const rows = (serials?.data || []).map((s) => ({
        id: s.id,
        serial_number: s.serial_number,
        imei_1: s.imei_1 || '—',
        product_name: s.product?.name || '—',
        sku: s.product?.sku || '—',
        warehouse_name: s.warehouse?.name || '—',
        status: STATUS_LABELS[s.status] || s.status,
    }));

    const columns = [
        { key: 'serial_number', label: 'السيريال' },
        { key: 'imei_1', label: 'IMEI 1' },
        { key: 'sku', label: 'SKU' },
        { key: 'product_name', label: 'المنتج' },
        { key: 'warehouse_name', label: 'المستودع' },
        { key: 'status', label: 'الحالة' },
    ];

    return (
        <ReportsLayout title="تقرير تتبع السريال و IMEI" subtitle="تتبع حالة وموقع الأجهزة حسب الرقم التسلسلي">
            <ReportFilters
                showDates={false}
                showBranch={false}
                onApply={applyFilters}
                onReset={() => router.get('/reports/serial-tracking')}
            >
                <div>
                    <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">المستودع</label>
                    <select
                        value={warehouseId}
                        onChange={(e) => setWarehouseId(e.target.value)}
                        className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A] bg-white"
                    >
                        <option value="">الكل</option>
                        {(warehouses || []).map((w) => (
                            <option key={w.id} value={w.id}>{w.name}</option>
                        ))}
                    </select>
                </div>
                <div>
                    <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">الحالة</label>
                    <select
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A] bg-white"
                    >
                        <option value="">الكل</option>
                        <option value="in_stock">في المخزون</option>
                        <option value="sold">مباع</option>
                        <option value="damaged">تالف</option>
                        <option value="transferred">محول</option>
                    </select>
                </div>
                <div>
                    <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">بحث بالسيريال أو IMEI</label>
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="ابحث..."
                        className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A]"
                    />
                </div>
            </ReportFilters>

            <ReportDataTable columns={columns} rows={rows} exportFilename="serial-tracking" />
        </ReportsLayout>
    );
}
