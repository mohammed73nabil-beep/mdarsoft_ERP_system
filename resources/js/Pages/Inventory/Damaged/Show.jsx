import React from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import {
    AlertTriangle,
    ArrowRight,
    CheckCircle2,
    Clock,
    Warehouse as WarehouseIcon,
    Calendar,
    DollarSign,
    FileText,
    Barcode,
    Printer
} from 'lucide-react';

export default function Show({ damagedStock, activityLog = [] }) {
    const { auth, errors = {} } = usePage().props;
    const userPermissions = auth?.user?.permissions || [];
    const isAdmin = auth?.user?.roles?.includes('مدير النظام') || auth?.user?.roles?.includes('admin');
    const canPost = isAdmin || userPermissions.includes('inventory.damaged_create.view');

    const postForm = useForm({});

    const handlePost = (e) => {
        e.preventDefault();
        if (confirm('هل أنت متأكد من ترحيل إذن التالف؟ لا يمكن التراجع بعد الترحيل وسيتم خصم الكميات وإهلاك السيريالات.')) {
            postForm.post(`/inventory/damaged/${damagedStock.id}/post`);
        }
    };

    const handlePrint = () => {
        window.print();
    };

    const totalLinesQty = damagedStock.lines?.reduce((acc, l) => acc + (parseFloat(l.quantity) || 0), 0) || 0;

    return (
        <AppLayout title={`تفاصيل إذن التالف ${damagedStock.reference_number || damagedStock.id}`}>
            <Head title={`إذن تالف ${damagedStock.reference_number || damagedStock.id}`} />

            {/* Top Bar */}
            {(Object.keys(errors).length > 0 || Object.keys(postForm.errors).length > 0) && (
                <div className="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold print:hidden">
                    {Object.values({ ...errors, ...postForm.errors }).map((err, i) => (
                        <div key={i}>{err}</div>
                    ))}
                </div>
            )}
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 print:hidden">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-[#475467] mb-1">
                        <Link href="/inventory" className="hover:text-[#2167B2] transition">المخازن</Link>
                        <span>/</span>
                        <Link href="/inventory/damaged" className="hover:text-[#2167B2] transition">المخزون التالف</Link>
                        <span>/</span>
                        <span className="text-[#172033] font-bold">{damagedStock.reference_number || `#${damagedStock.id}`}</span>
                    </div>
                    <h2 className="text-xl font-extrabold text-[#172033] flex items-center gap-2.5">
                        <div className="w-9 h-9 rounded-xl bg-rose-50 border border-rose-200 flex items-center justify-center text-rose-600">
                            <AlertTriangle size={20} />
                        </div>
                        <span>تفاصيل إذن التالف {damagedStock.reference_number}</span>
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

                    {damagedStock.status === 'draft' && canPost && (
                        <button
                            type="button"
                            onClick={handlePost}
                            disabled={postForm.processing}
                            className="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white rounded-xl text-xs font-bold shadow-xs transition disabled:opacity-50"
                        >
                            <CheckCircle2 size={16} />
                            <span>ترحيل وإهلاك التالف</span>
                        </button>
                    )}

                    <Link
                        href="/inventory/damaged"
                        className="inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#FFFFFF] hover:bg-[#F1F5F9] text-[#172033] rounded-xl text-xs font-semibold border border-[#D5DEE8] shadow-xs transition"
                    >
                        <ArrowRight size={15} />
                        <span>رجوع للقائمة</span>
                    </Link>
                </div>
            </div>

            {/* Info Cards */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl p-4 shadow-xs">
                    <span className="text-xs text-[#475467] font-semibold block mb-1">حالة المستند</span>
                    {damagedStock.status === 'posted' ? (
                        <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <CheckCircle2 size={14} />
                            <span>مرحّل (مخصوم ومستهلك)</span>
                        </span>
                    ) : (
                        <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                            <Clock size={14} />
                            <span>مسودة (Draft)</span>
                        </span>
                    )}
                </div>

                <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl p-4 shadow-xs">
                    <span className="text-xs text-[#475467] font-semibold block mb-1">المستودع</span>
                    <div className="flex items-center gap-2 text-[#172033] font-bold text-sm">
                        <WarehouseIcon size={16} className="text-[#2167B2]" />
                        <span>{damagedStock.warehouse?.name || '-'}</span>
                    </div>
                </div>

                <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl p-4 shadow-xs">
                    <span className="text-xs text-[#475467] font-semibold block mb-1">تاريخ التسجيل</span>
                    <div className="flex items-center gap-2 text-[#172033] font-bold text-sm font-mono tabular-nums">
                        <Calendar size={16} className="text-amber-600" />
                        <span>{damagedStock.date}</span>
                    </div>
                </div>

                <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl p-4 shadow-xs">
                    <span className="text-xs text-[#475467] font-semibold block mb-1">نوع التلف / الاسترداد</span>
                    <div className="flex items-center gap-2">
                        <span className={`px-2 py-0.5 rounded text-xs font-bold ${damagedStock.damage_type === 'abnormal' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-700'}`}>
                            {damagedStock.damage_type === 'abnormal' ? 'تلف غير عادي' : 'تلف عادي'}
                        </span>
                        {Number(damagedStock.recovered_amount || 0) > 0 && (
                            <span className="text-xs text-emerald-700 font-bold font-mono">
                                (مسترد: {Number(damagedStock.recovered_amount).toFixed(2)} SAR)
                            </span>
                        )}
                    </div>
                </div>

                <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl p-4 shadow-xs">
                    <span className="text-xs text-[#475467] font-semibold block mb-1">إجمالي خسارة التالف</span>
                    <div className="flex items-center gap-1 text-rose-700 font-black text-lg font-mono tabular-nums">
                        <span>{Number(damagedStock.total_cost || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })}</span>
                        <span className="text-xs font-semibold text-[#475467] font-sans">SAR</span>
                    </div>
                </div>
            </div>

            {damagedStock.notes && (
                <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl p-4 mb-6 shadow-xs">
                    <div className="flex items-center gap-2 text-[#475467] text-xs font-bold mb-1">
                        <FileText size={14} />
                        <span>ملاحظات وسبب التلف:</span>
                    </div>
                    <p className="text-[#172033] text-sm">{damagedStock.notes}</p>
                </div>
            )}

            {/* Lines Table */}
            <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl overflow-hidden shadow-xs mb-6">
                <div className="p-4 border-b border-[#D5DEE8] flex items-center justify-between bg-[#FFFFFF]">
                    <h3 className="font-bold text-[#172033] text-sm">الأصناف التالفة المدرجة</h3>
                    <span className="text-xs font-mono tabular-nums text-[#475467] font-bold">
                        {damagedStock.lines?.length || 0} بنود
                    </span>
                </div>
                <div className="overflow-x-auto">
                    <table className="w-full text-right text-xs border-collapse">
                        <thead className="bg-inv-table-header-dark text-white text-xs font-bold sticky top-0 select-none">
                            <tr>
                                <th className="py-2.5 px-3 w-12 text-center border-l border-white/20">#</th>
                                <th className="py-2.5 px-3 border-l border-white/20">الصنف</th>
                                <th className="py-2.5 px-3 border-l border-white/20">تتبع السيريال</th>
                                <th className="py-2.5 px-3 text-center border-l border-white/20">الكمية</th>
                                <th className="py-2.5 px-3 text-left border-l border-white/20">تكلفة الوحدة</th>
                                <th className="py-2.5 px-3 text-left border-l border-white/20">إجمالي التكلفة</th>
                                <th className="py-2.5 px-3 border-l border-white/20">الأرقام التسلسلية التالفة</th>
                                <th className="py-2.5 px-3">سبب التلف</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#D5DEE8] text-[#172033]">
                            {damagedStock.lines?.map((line, idx) => (
                                <tr
                                    key={line.id || idx}
                                    className={idx % 2 === 0 ? 'bg-[#FFFFFF] hover:bg-[#EAF2FB] transition' : 'bg-[#F7F9FC] hover:bg-[#EAF2FB] transition'}
                                >
                                    <td className="p-3 text-[#64748B] font-mono tabular-nums text-xs text-center">{idx + 1}</td>
                                    <td className="p-3">
                                        <div className="font-bold text-[#172033]">{line.product?.name}</div>
                                        <div className="text-xs text-[#2167B2] font-mono tabular-nums">{line.product?.sku}</div>
                                    </td>
                                    <td className="p-3">
                                        {line.product?.tracking_type === 'serial' ? (
                                            <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                                <Barcode size={12} />
                                                سيريال
                                            </span>
                                        ) : (
                                            <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-[#F1F5F9] text-[#475467] border border-[#D5DEE8]">
                                                كمية
                                            </span>
                                        )}
                                    </td>
                                    <td className="p-3 font-mono tabular-nums font-bold text-center text-[#172033]">{line.quantity}</td>
                                    <td className="p-3 font-mono tabular-nums text-left text-xs text-[#475467]">
                                        {Number(line.unit_cost || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} SAR
                                    </td>
                                    <td className="p-3 font-mono tabular-nums font-bold text-left text-rose-700">
                                        {Number(line.total_cost || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} SAR
                                    </td>
                                    <td className="p-3">
                                        {line.serials && line.serials.length > 0 ? (
                                            <div className="flex flex-wrap gap-1 max-w-xs">
                                                {line.serials.map((s, sIdx) => (
                                                    <span key={sIdx} className="px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 text-xs font-mono tabular-nums">
                                                        {s.serial_number || s}
                                                    </span>
                                                ))}
                                            </div>
                                        ) : (
                                            <span className="text-[#64748B] text-xs">—</span>
                                        )}
                                    </td>
                                    <td className="p-3 text-xs text-[#475467]">{line.notes || '—'}</td>
                                </tr>
                            ))}
                        </tbody>
                        <tfoot className="bg-[#E5ECF4] font-bold text-xs text-[#172033] border-t-2 border-[#D5DEE8]">
                            <tr>
                                <td colSpan="3" className="p-3 text-left">الإجمالي الكلي:</td>
                                <td className="p-3 text-center font-mono tabular-nums text-sm text-[#172033]">{totalLinesQty}</td>
                                <td className="p-3"></td>
                                <td className="p-3 text-left font-mono tabular-nums text-sm text-rose-800">
                                    {Number(damagedStock.total_cost || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} SAR
                                </td>
                                <td colSpan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            {/* Activity Log Section */}
            {activityLog && activityLog.length > 0 && (
                <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl overflow-hidden shadow-xs mb-6">
                    <div className="p-4 border-b border-[#D5DEE8] bg-[#F8FAFC]">
                        <h3 className="font-bold text-[#172033] text-sm flex items-center gap-2">
                            <Clock size={16} className="text-[#2167B2]" />
                            <span>سجل أنشطة وحركات السند</span>
                        </h3>
                    </div>
                    <div className="p-4">
                        <table className="w-full text-right text-xs">
                            <thead>
                                <tr className="border-b border-[#D5DEE8] text-[#475467] font-bold">
                                    <th className="pb-2">الإجراء</th>
                                    <th className="pb-2">المستخدم المسؤول</th>
                                    <th className="pb-2">التاريخ والوقت</th>
                                    <th className="pb-2">الحالة الناتجة</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#D5DEE8]">
                                {activityLog.map((act, i) => (
                                    <tr key={i} className="py-2.5 font-semibold text-[#172033]">
                                        <td className="py-2.5">{act.action}</td>
                                        <td className="py-2.5">{act.user}</td>
                                        <td className="py-2.5 font-mono text-[#475467]">{act.date}</td>
                                        <td className="py-2.5">
                                            <span className="px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-800">
                                                {act.status}
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
