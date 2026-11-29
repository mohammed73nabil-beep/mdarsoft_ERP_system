import React from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import {
    FileInput,
    ArrowRight,
    Send,
    Warehouse as WarehouseIcon,
    Calendar,
    Printer,
    Smartphone,
    FileText,
    Truck,
    CreditCard,
    Hash,
    Download
} from 'lucide-react';
import { InventoryStatusBadge } from '@/Components/Inventory';

export default function ReceivingShow({ voucher, canViewCost = true }) {
    const { auth, errors = {} } = usePage().props;
    const userPermissions = auth?.user?.permissions || [];
    const isAdmin = auth?.user?.roles?.includes('مدير النظام') || auth?.user?.roles?.includes('admin');
    const canPost = isAdmin || userPermissions.includes('inventory.receiving_voucher.view');

    const handlePost = () => {
        if (confirm('هل أنت متأكد من رغبتك في ترحيل أذن الإضافة؟ سيتم إيداع الكميات في المخزون.')) {
            router.post(`/inventory/vouchers/receiving/${voucher.id}/post`);
        }
    };

    const handlePrint = () => {
        window.print();
    };

    const totalQty = (voucher.lines || []).reduce((acc, l) => acc + (parseFloat(l.adjusted_quantity) || 0), 0);
    const totalCost = (voucher.lines || []).reduce((acc, l) => {
        const q = parseFloat(l.adjusted_quantity) || 0;
        const c = parseFloat(l.unit_cost) || 0;
        return acc + (q * c);
    }, 0);

    return (
        <AppLayout title={`تفاصيل أذن الإضافة ${voucher.adjustment_number}`}>
            <Head title={`أذن إضافة ${voucher.adjustment_number}`} />

            {/* Breadcrumb & Action Header */}
            {Object.keys(errors).length > 0 && (
                <div className="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold print:hidden">
                    {Object.values(errors).map((err, i) => (
                        <div key={i}>{err}</div>
                    ))}
                </div>
            )}
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4 print:hidden">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-[#475467] mb-1">
                        <Link href="/inventory" className="hover:text-[#2167B2] transition">المخازن</Link>
                        <span>/</span>
                        <Link href="/inventory/vouchers/receiving" className="hover:text-[#2167B2] transition">أذونات الإضافة</Link>
                        <span>/</span>
                        <span className="text-[#172033] font-bold">{voucher.adjustment_number}</span>
                    </div>
                    <h2 className="text-xl font-bold text-[#172033] flex items-center gap-2">
                        <FileInput size={20} className="text-[#2167B2]" />
                        <span>أذن إضافة مخزني: {voucher.adjustment_number}</span>
                    </h2>
                </div>

                <div className="flex items-center gap-2 flex-wrap">
                    <button
                        onClick={handlePrint}
                        type="button"
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-[#D5DEE8] hover:bg-[#F8FAFC] text-[#172033] font-bold text-xs shadow-2xs transition cursor-pointer"
                    >
                        <Printer size={14} className="text-slate-600" />
                        <span>طباعة الإذن</span>
                    </button>

                    {voucher.status === 'draft' && canPost && (
                        <button
                            onClick={handlePost}
                            type="button"
                            className="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg bg-[#2167B2] hover:bg-[#1A5290] text-white font-bold text-xs shadow transition cursor-pointer"
                        >
                            <Send size={14} />
                            <span>ترحيل الإذن للمخزون</span>
                        </button>
                    )}

                    <Link
                        href="/inventory/vouchers/receiving"
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#344054] font-bold text-xs border border-[#D5DEE8] transition"
                    >
                        <ArrowRight size={14} />
                        <span>العودة للقائمة</span>
                    </Link>
                </div>
            </div>

            {/* Print Header */}
            <div className="hidden print:block mb-6 text-center border-b pb-4">
                <h1 className="text-2xl font-bold text-[#172033]">سند إذن إضافة مخزني (Receiving Voucher)</h1>
                <p className="text-sm font-mono text-[#475467] mt-1">{voucher.adjustment_number}</p>
            </div>

            {/* Header Info Card */}
            <div className="bg-white border border-[#D5DEE8] rounded-xl p-4 mb-4 shadow-xs">
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div className="p-3 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-[11px] font-bold block mb-1 flex items-center gap-1">
                            <Hash size={13} />
                            <span>رقم الإذن:</span>
                        </span>
                        <span className="font-mono font-extrabold text-[#2167B2] text-sm">{voucher.adjustment_number}</span>
                    </div>

                    <div className="p-3 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-[11px] font-bold block mb-1 flex items-center gap-1">
                            <WarehouseIcon size={13} />
                            <span>المستودع / الفرع:</span>
                        </span>
                        <span className="font-bold text-[#172033] text-sm block">
                            {voucher.warehouse?.name || '—'}
                            {voucher.branch?.name && <span className="text-[11px] font-medium text-[#475467] block">({voucher.branch.name})</span>}
                        </span>
                    </div>

                    <div className="p-3 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-[11px] font-bold block mb-1 flex items-center gap-1">
                            <Calendar size={13} />
                            <span>تاريخ الإضافة:</span>
                        </span>
                        <span className="font-mono font-bold text-[#172033] text-sm tabular-nums">
                            {voucher.date ? String(voucher.date).substring(0, 10) : '—'}
                        </span>
                    </div>

                    <div className="p-3 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-[11px] font-bold block mb-1">حالة السند:</span>
                        <div className="mt-0.5">
                            <InventoryStatusBadge status={voucher.status} size="md" />
                        </div>
                    </div>
                </div>

                <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs mt-3">
                    <div className="p-2.5 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-[11px] font-bold block mb-0.5">الجهة (المورد):</span>
                        <span className="font-bold text-[#172033]">{voucher.contact?.name || '—'}</span>
                    </div>
                    <div className="p-2.5 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-[11px] font-bold block mb-0.5">رقم الاتصال:</span>
                        <span className="font-mono text-[#475467]">{voucher.contact?.phone || '—'}</span>
                    </div>
                    <div className="p-2.5 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-[11px] font-bold block mb-0.5">مركز التكلفة:</span>
                        <span className="font-bold text-[#172033]">{voucher.cost_center?.name || '—'}</span>
                    </div>
                    <div className="p-2.5 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-[11px] font-bold block mb-0.5">المرفق:</span>
                        {voucher.attachment_path ? (
                            <a
                                href={`/inventory/vouchers/${voucher.id}/attachment`}
                                target="_blank"
                                rel="noreferrer"
                                className="text-[#2167B2] hover:underline font-bold flex items-center gap-1"
                            >
                                <Download size={12} />
                                <span>تنزيل المرفق الآمن</span>
                            </a>
                        ) : (
                            <span className="text-[#64748B]">—</span>
                        )}
                    </div>
                </div>

                {/* Reference Commercial & Shipping Block */}
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs mt-3 pt-3 border-t border-[#D5DEE8]">
                    <div className="p-2.5 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-[11px] font-bold block mb-0.5 flex items-center gap-1">
                            <CreditCard size={12} />
                            <span>طريقة الدفع:</span>
                        </span>
                        <span className="font-semibold text-[#172033]">{voucher.payment_method || '—'}</span>
                    </div>

                    <div className="p-2.5 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-[11px] font-bold block mb-0.5">حالة الدفع:</span>
                        <span className="inline-block px-2 py-0.5 rounded-full bg-[#2563EB] text-white text-[10px] font-bold">
                            {voucher.payment_status || 'إذن إضافة'}
                        </span>
                    </div>

                    <div className="p-2.5 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-[11px] font-bold block mb-0.5 flex items-center gap-1">
                            <Truck size={12} />
                            <span>حالة الشحن:</span>
                        </span>
                        <span className="font-semibold text-[#172033]">{voucher.shipping_status || '—'}</span>
                    </div>

                    <div className="p-2.5 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-[11px] font-bold block mb-0.5">شركة الشحن:</span>
                        <span className="font-semibold text-[#172033]">{voucher.shipping_company || '—'}</span>
                    </div>
                </div>

                {voucher.notes && (
                    <div className="mt-3 p-3 bg-amber-50/60 rounded-lg border border-amber-200/80 text-xs">
                        <span className="text-amber-800 font-bold block text-[11px] mb-1 flex items-center gap-1">
                            <FileText size={13} />
                            <span>ملاحظات وبيان الإضافة:</span>
                        </span>
                        <span className="text-[#344054] font-medium leading-relaxed">{voucher.notes}</span>
                    </div>
                )}
            </div>

            {/* Line Items Table */}
            <div className="bg-white border border-[#D5DEE8] rounded-xl overflow-hidden shadow-xs mb-4">
                <div className="p-3 border-b border-[#D5DEE8] bg-[#F8FAFC] flex items-center justify-between">
                    <h3 className="font-bold text-[#172033] text-xs flex items-center gap-2">
                        <FileText size={15} className="text-[#2167B2]" />
                        <span>البنود المضافة للمستودع</span>
                    </h3>
                    <span className="text-xs font-mono font-bold text-[#475467] bg-white border border-[#D5DEE8] px-2.5 py-0.5 rounded">
                        {voucher.lines?.length || 0} بنود
                    </span>
                </div>

                <div className="inv-table-scroll overflow-x-auto">
                    <table className="w-full text-right border-collapse text-xs whitespace-nowrap">
                        <thead>
                            <tr className="bg-inv-table-header-dark text-white font-bold">
                                <th className="py-2.5 px-3 w-12 text-center border-l border-white/20">#</th>
                                <th className="py-2.5 px-3 border-l border-white/20">رقم الصنف</th>
                                <th className="py-2.5 px-3 border-l border-white/20">المنتج / الصنف</th>
                                <th className="py-2.5 px-3 border-l border-white/20">كود المورد</th>
                                <th className="py-2.5 px-3 border-l border-white/20">الوحدة</th>
                                <th className="py-2.5 px-3 text-center border-l border-white/20">نوع التتبع</th>
                                <th className="py-2.5 px-3 text-center border-l border-white/20">الكمية</th>
                                {canViewCost && <th className="py-2.5 px-3 text-left border-l border-white/20">تكلفة الوحدة</th>}
                                {canViewCost && <th className="py-2.5 px-3 text-left">إجمالي التكلفة</th>}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#D5DEE8] text-[#172033] font-semibold">
                            {voucher.lines?.map((line, idx) => {
                                const qty = parseFloat(line.adjusted_quantity) || 0;
                                const cost = parseFloat(line.unit_cost) || 0;
                                const total = qty * cost;

                                return (
                                    <tr key={line.id || idx} className="even:bg-[#F8FAFC] hover:bg-[#EAF2FB] transition">
                                        <td className="py-2.5 px-3 font-mono text-center text-[#475467] border-l border-[#D5DEE8]">{idx + 1}</td>
                                        <td className="py-2.5 px-3 font-mono text-[#344054] border-l border-[#D5DEE8]">{line.item_no || line.product?.sku || '—'}</td>
                                        <td className="py-2.5 px-3 border-l border-[#D5DEE8]">
                                            <span className="font-bold text-[#172033] block">{line.product?.name}</span>
                                            {line.serial && (
                                                <div className="mt-1 flex items-center gap-1.5 text-[11px] font-mono text-[#059669] bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200 w-fit">
                                                    <Smartphone size={12} />
                                                    <span>SN: {line.serial.serial_number}</span>
                                                </div>
                                            )}
                                        </td>
                                        <td className="py-2.5 px-3 font-mono text-[#475467] border-l border-[#D5DEE8]">{line.supplier_code || '—'}</td>
                                        <td className="py-2.5 px-3 text-[#475467] border-l border-[#D5DEE8]">{line.product?.unit?.symbol || line.product?.unit?.name || 'حبة'}</td>
                                        <td className="py-2.5 px-3 text-center border-l border-[#D5DEE8]">
                                            {line.product?.tracking_type === 'serial' ? (
                                                <span className="text-[10px] px-2 py-0.5 rounded-full bg-blue-50 text-[#2167B2] border border-blue-200 font-bold">
                                                    سيريال
                                                </span>
                                            ) : (
                                                <span className="text-[10px] px-2 py-0.5 rounded-full bg-slate-100 text-[#475467] border border-slate-200 font-bold">
                                                    كمية
                                                </span>
                                            )}
                                        </td>
                                        <td className="py-2.5 px-3 font-mono font-bold text-center tabular-nums border-l border-[#D5DEE8]">
                                            {qty.toFixed(2)}
                                        </td>
                                        {canViewCost && (
                                            <td className="py-2.5 px-3 font-mono font-semibold text-left tabular-nums text-[#344054] border-l border-[#D5DEE8]">
                                                {cost.toFixed(2)} SAR
                                            </td>
                                        )}
                                        {canViewCost && (
                                            <td className="py-2.5 px-3 font-mono font-extrabold text-left tabular-nums text-[#172033]">
                                                {total.toFixed(2)} SAR
                                            </td>
                                        )}
                                    </tr>
                                );
                            })}
                        </tbody>
                        <tfoot>
                            <tr className="bg-[#EBF2FA] border-t-2 border-[#D5DEE8] text-xs font-bold text-[#172033]">
                                <td colSpan="6" className="py-3 px-3 text-center font-bold border-l border-[#D5DEE8]">الإجمالي:</td>
                                <td className="py-3 px-3 font-mono font-extrabold text-center tabular-nums border-l border-[#D5DEE8]">{totalQty.toFixed(2)}</td>
                                {canViewCost && <td className="py-3 px-3 text-left border-l border-[#D5DEE8]">—</td>}
                                {canViewCost && (
                                    <td className="py-3 px-3 font-mono font-extrabold text-left tabular-nums text-[#2167B2]">
                                        {totalCost.toFixed(2)} SAR
                                    </td>
                                )}
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </AppLayout>
    );
}
