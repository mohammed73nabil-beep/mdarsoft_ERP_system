import React from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import {
    ArrowLeftRight,
    ArrowRight,
    Send,
    CheckCircle2,
    Warehouse as WarehouseIcon,
    Calendar,
    Clock,
    Smartphone,
    FileText,
    ArrowLeft,
    Printer
} from 'lucide-react';

export default function Show({ transfer }) {
    const { auth, errors = {} } = usePage().props;
    const userPermissions = auth?.user?.permissions || [];
    const isAdmin = auth?.user?.roles?.includes('مدير النظام') || auth?.user?.roles?.includes('admin');
    const canManage = isAdmin || userPermissions.includes('inventory.transfers_list.view');

    const handleSend = () => {
        if (confirm('هل أنت متأكد من رغبتك في إرسال التحويل؟ سيتم خصم الكميات من المستودع المصدر.')) {
            router.post(`/inventory/transfers/${transfer.id}/send`);
        }
    };

    const handleReceive = () => {
        if (confirm('هل أنت متأكد من استلام التحويل في المستودع الوجهة؟ سيتم إيداع الكميات في المخزن.')) {
            router.post(`/inventory/transfers/${transfer.id}/receive`);
        }
    };

    const handlePrint = () => {
        window.print();
    };

    const totalQty = (transfer.lines || []).reduce((acc, l) => acc + (parseFloat(l.quantity) || 0), 0);
    const totalCost = (transfer.lines || []).reduce((acc, l) => {
        const q = parseFloat(l.quantity) || 0;
        const c = parseFloat(l.unit_cost) || 0;
        return acc + (q * c);
    }, 0);

    return (
        <AppLayout title={`تفاصيل التحويل المخزني ${transfer.transfer_number}`}>
            <Head title={`تحويل مخزون ${transfer.transfer_number}`} />

            {/* Top Bar */}
            {Object.keys(errors).length > 0 && (
                <div className="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold print:hidden">
                    {Object.values(errors).map((err, i) => (
                        <div key={i}>{err}</div>
                    ))}
                </div>
            )}
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 print:hidden">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-[#475467] mb-1">
                        <Link href="/inventory" className="hover:text-[#2167B2] transition">المخازن</Link>
                        <span>/</span>
                        <Link href="/inventory/transfers" className="hover:text-[#2167B2] transition">تحويلات المخزون</Link>
                        <span>/</span>
                        <span className="text-[#172033] font-bold">{transfer.transfer_number}</span>
                    </div>
                    <h2 className="text-xl font-extrabold text-[#172033] flex items-center gap-2.5">
                        <div className="w-9 h-9 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-[#2167B2]">
                            <ArrowLeftRight size={20} />
                        </div>
                        <span>تحويل مخزني: {transfer.transfer_number}</span>
                    </h2>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onClick={handlePrint}
                        className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#FFFFFF] hover:bg-[#F1F5F9] text-[#172033] font-bold text-xs border border-[#D5DEE8] shadow-xs transition"
                    >
                        <Printer size={15} className="text-[#2167B2]" />
                        <span>طباعة السند</span>
                    </button>

                    {transfer.status === 'draft' && canManage && (
                        <button
                            type="button"
                            onClick={handleSend}
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#2167B2] hover:bg-[#1A5290] text-white font-bold text-xs shadow-xs transition"
                        >
                            <Send size={15} />
                            <span>إرسال التحويل (خصم المصدر)</span>
                        </button>
                    )}

                    {transfer.status === 'sent' && canManage && (
                        <button
                            type="button"
                            onClick={handleReceive}
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs shadow-xs transition"
                        >
                            <CheckCircle2 size={15} />
                            <span>تأكيد استلام التحويل (إيداع الوجهة)</span>
                        </button>
                    )}

                    <Link
                        href="/inventory/transfers"
                        className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#FFFFFF] hover:bg-[#F1F5F9] text-[#172033] font-bold text-xs border border-[#D5DEE8] shadow-xs transition"
                    >
                        <ArrowRight size={15} />
                        <span>العودة للقائمة</span>
                    </Link>
                </div>
            </div>

            {/* Header Box Card */}
            <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl p-5 mb-6 shadow-xs">
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm mb-4">
                    <div className="p-3 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-xs font-semibold block mb-0.5">رقم التحويل:</span>
                        <span className="font-mono tabular-nums font-bold text-[#2167B2] text-sm">{transfer.transfer_number}</span>
                    </div>

                    <div className="p-3 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-xs font-semibold block mb-0.5">تاريخ التحويل:</span>
                        <span className="font-mono tabular-nums font-bold text-[#172033] text-sm">
                            {transfer.date ? String(transfer.date).substring(0, 10) : '—'}
                        </span>
                    </div>

                    <div className="p-3 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-xs font-semibold block mb-0.5">تكلفة الشحن والنقل:</span>
                        <span className="font-mono tabular-nums font-bold text-amber-700 text-sm">
                            {Number(transfer.shipping_cost || 0).toFixed(2)} SAR
                        </span>
                    </div>

                    <div className="p-3 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8]">
                        <span className="text-[#475467] text-xs font-semibold block mb-0.5">المنشئ / المستلم:</span>
                        <span className="font-bold text-[#172033] block truncate text-xs">
                            {transfer.creator?.name || '—'}
                            {transfer.receiver && <span className="text-xs text-[#475467] block font-normal">استلم: {transfer.receiver.name}</span>}
                        </span>
                    </div>

                    <div className="p-3 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8] flex flex-col justify-center">
                        <span className="text-[#475467] text-xs font-semibold block mb-0.5">الحالة:</span>
                        {transfer.status === 'received' ? (
                            <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 w-fit">
                                <CheckCircle2 size={12} />
                                <span>تم الاستلام بالوجهة</span>
                            </span>
                        ) : transfer.status === 'sent' ? (
                            <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-[#2167B2] border border-blue-200 w-fit">
                                <Send size={12} />
                                <span>قيد النقل (مُرسل)</span>
                            </span>
                        ) : (
                            <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 w-fit">
                                <Clock size={12} />
                                <span>مسودة</span>
                            </span>
                        )}
                    </div>
                </div>

                {/* Warehouse Transfer Pathway Box */}
                <div className="p-4 bg-[#F8FAFC] rounded-xl border border-[#D5DEE8] flex items-center justify-between flex-wrap gap-4">
                    <div className="flex items-center gap-3">
                        <div className="p-2 rounded-lg bg-blue-50 border border-blue-200 text-[#2167B2] font-bold">
                            <WarehouseIcon size={20} />
                        </div>
                        <div>
                            <span className="text-xs text-[#475467] block font-semibold">المستودع المصدر:</span>
                            <span className="font-bold text-[#172033] text-sm">{transfer.from_warehouse?.name}</span>
                            <span className="text-xs text-[#475467] block font-normal">({transfer.from_warehouse?.branch?.name || 'الفرع الرئيسي'})</span>
                        </div>
                    </div>

                    <div className="hidden sm:flex items-center text-[#2167B2] font-mono font-bold text-base gap-2">
                        <span>───────</span>
                        <ArrowLeft size={18} />
                        <span>───────</span>
                    </div>

                    <div className="flex items-center gap-3">
                        <div className="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold">
                            <WarehouseIcon size={20} />
                        </div>
                        <div>
                            <span className="text-xs text-[#475467] block font-semibold">المستودع الوجهة:</span>
                            <span className="font-bold text-[#172033] text-sm">{transfer.to_warehouse?.name}</span>
                            <span className="text-xs text-[#475467] block font-normal">({transfer.to_warehouse?.branch?.name || 'الفرع الرئيسي'})</span>
                        </div>
                    </div>
                </div>

                {transfer.notes && (
                    <div className="mt-4 p-3 bg-[#F8FAFC] rounded-lg border border-[#D5DEE8] text-xs">
                        <span className="text-[#475467] block font-bold mb-0.5">ملاحظات:</span>
                        <span className="text-[#172033]">{transfer.notes}</span>
                    </div>
                )}
            </div>

            {/* Line Items Table Card */}
            <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl overflow-hidden shadow-xs mb-6">
                <div className="p-4 border-b border-[#D5DEE8] flex items-center justify-between bg-[#FFFFFF]">
                    <h3 className="font-bold text-[#172033] text-sm flex items-center gap-2">
                        <FileText size={16} className="text-[#2167B2]" />
                        <span>الأصناف المحولة</span>
                    </h3>
                    <span className="text-xs font-mono tabular-nums text-[#475467] font-bold">
                        {transfer.lines?.length || 0} بنود
                    </span>
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full text-right border-collapse text-xs whitespace-nowrap">
                        <thead className="bg-inv-table-header-dark text-white font-bold sticky top-0 select-none">
                            <tr>
                                <th className="py-2.5 px-3 w-12 text-center border-l border-white/20">#</th>
                                <th className="py-2.5 px-3 border-l border-white/20">المنتج / الصنف</th>
                                <th className="py-2.5 px-3 border-l border-white/20">النوع</th>
                                <th className="py-2.5 px-3 text-center border-l border-white/20">الكمية</th>
                                <th className="py-2.5 px-3 text-left border-l border-white/20">تكلفة المصدر (ADR-25)</th>
                                <th className="py-2.5 px-3 text-left">إجمالي التكلفة</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#D5DEE8] text-[#172033]">
                            {transfer.lines?.map((line, idx) => {
                                const qty = parseFloat(line.quantity) || 0;
                                const cost = parseFloat(line.unit_cost) || 0;
                                const total = qty * cost;

                                return (
                                    <tr
                                        key={line.id}
                                        className={idx % 2 === 0 ? 'bg-[#FFFFFF] hover:bg-[#EAF2FB] transition' : 'bg-[#F7F9FC] hover:bg-[#EAF2FB] transition'}
                                    >
                                        <td className="p-3 text-center text-[#64748B] font-mono tabular-nums text-xs">{idx + 1}</td>
                                        <td className="p-3">
                                            <span className="font-bold text-[#172033] block">{line.product?.name}</span>
                                            <span className="text-xs font-mono tabular-nums text-[#2167B2]">SKU: {line.product?.sku}</span>
                                            {line.serial && (
                                                <div className="mt-1 flex items-center gap-1.5 text-xs font-mono text-purple-700 bg-purple-50 px-2 py-0.5 rounded border border-purple-200 w-fit">
                                                    <Smartphone size={12} />
                                                    <span>SN: {line.serial.serial_number}</span>
                                                    {line.serial.imei1 && <span>| IMEI1: {line.serial.imei1}</span>}
                                                </div>
                                            )}
                                        </td>
                                        <td className="p-3">
                                            {line.product?.tracking_type === 'serial' ? (
                                                <span className="text-xs px-2 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200 font-bold">
                                                    سيريال / IMEI
                                                </span>
                                            ) : (
                                                <span className="text-xs px-2 py-0.5 rounded bg-[#F1F5F9] text-[#475467] border border-[#D5DEE8] font-bold">
                                                    كمية
                                                </span>
                                            )}
                                        </td>
                                        <td className="p-3 font-mono tabular-nums font-bold text-center text-[#172033]">
                                            {qty.toFixed(2)}
                                        </td>
                                        <td className="p-3 font-mono tabular-nums text-left text-xs text-[#475467]">
                                            {cost.toFixed(2)} SAR
                                        </td>
                                        <td className="p-3 font-mono tabular-nums font-bold text-left text-emerald-700">
                                            {total.toFixed(2)} SAR
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                        <tfoot className="bg-[#E5ECF4] font-bold text-xs text-[#172033] border-t-2 border-[#D5DEE8]">
                            <tr>
                                <td colSpan="3" className="p-3 text-left">الإجمالي الكلي:</td>
                                <td className="p-3 text-center font-mono tabular-nums text-sm text-[#172033]">{totalQty.toFixed(2)}</td>
                                <td className="p-3"></td>
                                <td className="p-3 text-left font-mono tabular-nums text-sm text-emerald-800">{totalCost.toFixed(2)} SAR</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </AppLayout>
    );
}
