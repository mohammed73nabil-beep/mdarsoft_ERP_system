import React, { useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import {
    Smartphone,
    Search,
    Filter,
    Plus,
    History,
    RefreshCw,
    X,
    CheckCircle,
    AlertCircle,
    ArrowRight,
    Warehouse,
    Package,
    RotateCcw
} from 'lucide-react';

export default function Serials({ serials, filters, products, warehouses, statuses }) {
    const { auth, flash } = usePage().props;
    const userPermissions = auth?.user?.permissions || [];
    const isAdmin = auth?.user?.roles?.includes('مدير النظام') || auth?.user?.roles?.includes('admin');
    const canAcceptReturn = isAdmin || userPermissions.includes('serials.accept_return');

    const [search, setSearch] = useState(filters?.search || '');
    const [productId, setProductId] = useState(filters?.product_id || '');
    const [warehouseId, setWarehouseId] = useState(filters?.warehouse_id || '');
    const [status, setStatus] = useState(filters?.status || '');

    // Modals
    const [isBatchModalOpen, setIsBatchModalOpen] = useState(false);
    const [selectedSerialForEvents, setSelectedSerialForEvents] = useState(null);
    const [transitionSerial, setTransitionSerial] = useState(null);

    // Batch Entry Form
    const batchForm = useForm({
        product_id: products?.[0]?.id || '',
        warehouse_id: warehouses?.[0]?.id || '',
        serials_text: '',
        serials: [],
    });

    // Status transition form
    const transitionForm = useForm({
        to_status: '',
        warehouse_id: '',
        notes: '',
    });

    const applyFilters = () => {
        router.get('/products/serials', {
            search,
            product_id: productId,
            warehouse_id: warehouseId,
            status,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleBatchSubmit = (e) => {
        e.preventDefault();
        const lines = batchForm.data.serials_text.split('\n').filter((l) => l.trim().length > 0);
        const parsed = lines.map((line) => {
            const parts = line.split(/[,;\t]/).map((p) => p.trim());
            return {
                serial_number: parts[0] || '',
                imei1: parts[1] || null,
                imei2: parts[2] || null,
                cost_price: parts[3] ? parseFloat(parts[3]) : null,
            };
        });

        router.post('/products/serials/batch', {
            product_id: batchForm.data.product_id,
            warehouse_id: batchForm.data.warehouse_id,
            serials: parsed,
        }, {
            onSuccess: () => {
                setIsBatchModalOpen(false);
                batchForm.reset();
            },
        });
    };

    const handleTransitionSubmit = (e) => {
        e.preventDefault();
        if (!transitionSerial) return;

        router.post(`/products/serials/${transitionSerial.id}/transition`, {
            to_status: transitionForm.data.to_status,
            warehouse_id: transitionForm.data.warehouse_id,
            notes: transitionForm.data.notes,
        }, {
            onSuccess: () => {
                setTransitionSerial(null);
                transitionForm.reset();
            },
        });
    };

    return (
        <AppLayout title="تتبع الأرقام التسلسلية (Serials / IMEI)">
            <Head title="أجهزة وسيريالات المنتجات" />

            {/* Flash Messages */}
            {flash?.success && (
                <div className="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold shadow-2xs flex items-center justify-between">
                    <span>{flash.success}</span>
                </div>
            )}
            {flash?.error && (
                <div className="mb-4 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold shadow-2xs flex items-center justify-between">
                    <span>{flash.error}</span>
                </div>
            )}

            {/* Header */}
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                        <Link href="/products" className="hover:text-[#1E6CB6] transition">دليل المنتجات</Link>
                        <span>/</span>
                        <span className="text-slate-800 font-bold">الأرقام التسلسلية وIMEI</span>
                    </div>
                    <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                        <Smartphone className="text-[#1E6CB6]" size={22} />
                        <span>تتبع الأرقام التسلسلية وأجهزة IMEI</span>
                    </h2>
                </div>

                <div className="flex items-center gap-2.5">
                    <button
                        onClick={() => setIsBatchModalOpen(true)}
                        className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs shadow-xs transition"
                    >
                        <Plus size={15} />
                        <span>إدخال دفعة أجهزة جديدة</span>
                    </button>
                    <Link
                        href="/products"
                        className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition"
                    >
                        <ArrowRight size={14} />
                        <span>دليل المنتجات</span>
                    </Link>
                </div>
            </div>

            {/* Filters Bar */}
            <div className="bg-white border border-slate-200/90 rounded-2xl p-4 mb-6 shadow-2xs space-y-4">
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <div className="relative">
                        <Search className="absolute right-3.5 top-2.5 text-slate-400" size={15} />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                            placeholder="ابحث برقم السيريال أو IMEI..."
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-9 pl-3.5 py-1.5 text-xs text-slate-800 placeholder-slate-400 font-mono focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        />
                    </div>

                    <div>
                        <select
                            value={productId}
                            onChange={(e) => setProductId(e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        >
                            <option value="">كل المنتجات المتتبعة</option>
                            {products.map((p) => (
                                <option key={p.id} value={p.id}>{p.name} ({p.sku})</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <select
                            value={warehouseId}
                            onChange={(e) => setWarehouseId(e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        >
                            <option value="">كل المستودعات</option>
                            {warehouses.map((w) => (
                                <option key={w.id} value={w.id}>{w.name}</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <select
                            value={status}
                            onChange={(e) => setStatus(e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        >
                            <option value="">كل الحالات</option>
                            {statuses.map((s) => (
                                <option key={s.id} value={s.id}>{s.name}</option>
                            ))}
                        </select>
                    </div>

                    <div className="flex gap-2">
                        <button
                            type="button"
                            onClick={applyFilters}
                            className="flex-1 bg-[#1E6CB6] hover:bg-[#15528A] text-white font-bold py-1.5 rounded-xl text-xs shadow-2xs transition"
                        >
                            تصفية
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                setSearch('');
                                setProductId('');
                                setWarehouseId('');
                                setStatus('');
                                router.get('/products/serials');
                            }}
                            className="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition"
                            title="إعادة ضبط"
                        >
                            <RotateCcw size={16} />
                        </button>
                    </div>
                </div>
            </div>

            {/* Serials Table */}
            <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden mb-6">
                <div className="overflow-x-auto">
                    <table className="w-full text-right text-xs">
                        <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                <th className="py-3 px-4">رقم السيريال (Serial)</th>
                                <th className="py-3 px-4">IMEI 1</th>
                                <th className="py-3 px-4">IMEI 2</th>
                                <th className="py-3 px-4">اسم المنتج</th>
                                <th className="py-3 px-4">المستودع الحالي</th>
                                <th className="py-3 px-4">التكلفة</th>
                                <th className="py-3 px-4 text-center">الحالة</th>
                                <th className="py-3 px-4 text-left">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 bg-white">
                            {serials.data && serials.data.length > 0 ? (
                                serials.data.map((item) => (
                                    <tr key={item.id} className="hover:bg-slate-50/60 transition">
                                        <td className="py-3 px-4 font-mono font-bold text-[#1E6CB6] text-xs">
                                            {item.serial_number}
                                        </td>
                                        <td className="py-3 px-4 font-mono text-slate-700 text-xs">
                                            {item.imei1 || '—'}
                                        </td>
                                        <td className="py-3 px-4 font-mono text-slate-500 text-xs">
                                            {item.imei2 || '—'}
                                        </td>
                                        <td className="py-3 px-4">
                                            <div className="font-bold text-slate-900 text-xs">{item.product?.name}</div>
                                            <div className="font-mono text-slate-500 text-[11px]">{item.product?.sku}</div>
                                        </td>
                                        <td className="py-3 px-4 text-slate-700 font-medium text-xs">
                                            {item.warehouse?.name || '—'}
                                        </td>
                                        <td className="py-3 px-4 font-mono font-bold text-slate-900 text-xs">
                                            {Number(item.cost_price).toFixed(2)} ر.س
                                        </td>
                                        <td className="py-3 px-4 text-center">
                                            <span className={`px-2.5 py-0.5 rounded-full text-xs font-bold border ${
                                                item.status === 'in_stock'
                                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                    : item.status === 'sold'
                                                    ? 'bg-blue-50 text-blue-700 border-blue-200'
                                                    : item.status === 'damaged'
                                                    ? 'bg-rose-50 text-rose-700 border-rose-200'
                                                    : item.status === 'returned'
                                                    ? 'bg-amber-50 text-amber-700 border-amber-200'
                                                    : item.status === 'transferred'
                                                    ? 'bg-purple-50 text-purple-700 border-purple-200'
                                                    : 'bg-slate-100 text-slate-700 border-slate-200'
                                            }`}>
                                                {item.status}
                                            </span>
                                        </td>
                                        <td className="py-3 px-4 text-left">
                                            <div className="flex items-center justify-end gap-1.5">
                                                <button
                                                    onClick={() => setSelectedSerialForEvents(item)}
                                                    className="p-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-[#1E6CB6] border border-slate-200 transition"
                                                    title="عرض سجل الحركات (Timeline)"
                                                >
                                                    <History size={14} />
                                                </button>

                                                <button
                                                    onClick={() => {
                                                        setTransitionSerial(item);
                                                        transitionForm.setData({
                                                            to_status: '',
                                                            warehouse_id: item.warehouse_id,
                                                            notes: '',
                                                        });
                                                    }}
                                                    className="p-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 transition"
                                                    title="تغيير حالة السيريال"
                                                >
                                                    <RefreshCw size={14} />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            ) : (
                                <tr>
                                    <td colSpan={8} className="py-12 text-center text-slate-500 text-xs font-medium">
                                        لا توجد أجهزة مطابقة لخيارات البحث الحالية.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                {/* Pagination */}
                {serials.links && serials.links.length > 3 && (
                    <div className="p-3.5 bg-slate-50/80 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3.5">
                        <div className="text-xs text-slate-600 font-mono font-semibold">
                            عرض {serials.from || 0} إلى {serials.to || 0} من أصل {serials.total || 0} جهاز
                        </div>
                        <div className="flex items-center gap-1">
                            {serials.links.map((link, idx) => (
                                <Link
                                    key={idx}
                                    href={link.url || '#'}
                                    preserveScroll
                                    className={`px-3 py-1 rounded-lg text-xs font-bold transition ${
                                        link.active
                                            ? 'bg-[#1E6CB6] text-white shadow-xs'
                                            : !link.url
                                            ? 'text-slate-400 cursor-not-allowed'
                                            : 'text-slate-700 hover:bg-slate-200 hover:text-slate-900'
                                    }`}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            ))}
                        </div>
                    </div>
                )}
            </div>

            {/* Modal: Batch Entry */}
            {isBatchModalOpen && (
                <div className="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white border border-slate-200 rounded-2xl w-full max-w-2xl p-6 shadow-xl relative animate-in fade-in zoom-in duration-150">
                        <div className="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                            <h3 className="text-sm font-bold text-slate-900 flex items-center gap-2">
                                <Plus className="text-[#1E6CB6]" size={16} />
                                <span>إدخال دفعة أجهزة وسيريالات مجمعة</span>
                            </h3>
                            <button
                                onClick={() => setIsBatchModalOpen(false)}
                                className="text-slate-400 hover:text-slate-700 p-1 rounded-lg transition"
                            >
                                <X size={16} />
                            </button>
                        </div>

                        <form onSubmit={handleBatchSubmit} className="space-y-4">
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-xs font-bold text-slate-800 mb-1.5">المنتج المتتبع</label>
                                    <select
                                        required
                                        value={batchForm.data.product_id}
                                        onChange={(e) => batchForm.setData('product_id', e.target.value)}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                    >
                                        {products.map((p) => (
                                            <option key={p.id} value={p.id}>{p.name} ({p.sku})</option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className="block text-xs font-bold text-slate-800 mb-1.5">المستودع المستلم</label>
                                    <select
                                        required
                                        value={batchForm.data.warehouse_id}
                                        onChange={(e) => batchForm.setData('warehouse_id', e.target.value)}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                    >
                                        {warehouses.map((w) => (
                                            <option key={w.id} value={w.id}>{w.name}</option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div>
                                <div className="flex items-center justify-between mb-1.5">
                                    <label className="text-xs font-bold text-slate-800">
                                        بيانات الأجهزة (سطر لكل جهاز)
                                    </label>
                                    <span className="text-[11px] text-slate-500 font-semibold">التنسيق: Serial, IMEI1, IMEI2, Cost</span>
                                </div>
                                <textarea
                                    rows={5}
                                    required
                                    value={batchForm.data.serials_text}
                                    onChange={(e) => batchForm.setData('serials_text', e.target.value)}
                                    placeholder="SN10001, 356789012345671, 356789012345672, 1200&#10;SN10002, 356789012345673, 356789012345674, 1200"
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs text-slate-800 font-mono placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                                <p className="text-[11px] text-slate-500 mt-1 font-medium">
                                    يمكنك لصق عدة أسطر مباشرة من Excel أو ماسح الباركود. يتم التحقق من عدم تكرار أي رقم ورفض الدفعة إذا وُجد تكرار لمنع الأخطاء.
                                </p>
                            </div>

                            <div className="flex justify-end gap-2.5 pt-3 border-t border-slate-100">
                                <button
                                    type="button"
                                    onClick={() => setIsBatchModalOpen(false)}
                                    className="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold border border-slate-200 transition"
                                >
                                    إلغاء
                                </button>
                                <button
                                    type="submit"
                                    disabled={batchForm.processing}
                                    className="px-6 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-bold shadow-xs transition disabled:opacity-50"
                                >
                                    {batchForm.processing ? 'جارِ الإدخال...' : 'حفظ الدفعة وتحديث المخزون'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Modal: Events History Timeline */}
            {selectedSerialForEvents && (
                <div className="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white border border-slate-200 rounded-2xl w-full max-w-lg p-6 shadow-xl relative max-h-[85vh] overflow-y-auto animate-in fade-in zoom-in duration-150">
                        <div className="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                            <h3 className="text-sm font-bold text-slate-900 flex items-center gap-2">
                                <History className="text-[#1E6CB6]" size={16} />
                                <span>سجل حركات الجهاز: {selectedSerialForEvents.serial_number}</span>
                            </h3>
                            <button
                                onClick={() => setSelectedSerialForEvents(null)}
                                className="text-slate-400 hover:text-slate-700 p-1 rounded-lg transition"
                            >
                                <X size={16} />
                            </button>
                        </div>

                        <div className="space-y-3">
                            {selectedSerialForEvents.events && selectedSerialForEvents.events.length > 0 ? (
                                selectedSerialForEvents.events.map((ev) => (
                                    <div key={ev.id} className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                                        <div className="flex items-center justify-between font-bold text-slate-900">
                                            <span>{ev.event_type}</span>
                                            <span className="text-[11px] font-normal text-slate-500">{ev.created_at}</span>
                                        </div>
                                        <div className="text-slate-700 font-semibold">
                                            من: <span className="font-mono text-amber-700">{ev.from_status || 'البداية'}</span> إلى:{' '}
                                            <span className="font-mono text-emerald-700">{ev.to_status}</span>
                                        </div>
                                        {ev.notes && <div className="text-slate-600 mt-1">{ev.notes}</div>}
                                        <div className="text-slate-500 text-[11px] mt-1">المستخدم: {ev.creator?.name || 'النظام'}</div>
                                    </div>
                                ))
                            ) : (
                                <div className="p-6 text-center text-slate-500 text-xs">لا توجد حركات مسجلة.</div>
                            )}
                        </div>
                    </div>
                </div>
            )}

            {/* Modal: Status Transition */}
            {transitionSerial && (
                <div className="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white border border-slate-200 rounded-2xl w-full max-w-md p-6 shadow-xl relative animate-in fade-in zoom-in duration-150">
                        <div className="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                            <h3 className="text-sm font-bold text-slate-900 flex items-center gap-2">
                                <RefreshCw className="text-[#1E6CB6]" size={16} />
                                <span>تحديث حالة الجهاز: {transitionSerial.serial_number}</span>
                            </h3>
                            <button
                                onClick={() => setTransitionSerial(null)}
                                className="text-slate-400 hover:text-slate-700 p-1 rounded-lg transition"
                            >
                                <X size={16} />
                            </button>
                        </div>

                        <form onSubmit={handleTransitionSubmit} className="space-y-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1.5">الحالة الحالية</label>
                                <div className="p-2.5 rounded-xl bg-slate-50 border border-slate-200 font-bold text-amber-700 font-mono text-xs">
                                    {transitionSerial.status}
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-800 mb-1.5">الانتقال إلى الحالة الجديدة</label>
                                <select
                                    required
                                    value={transitionForm.data.to_status}
                                    onChange={(e) => transitionForm.setData('to_status', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                >
                                    <option value="">اختر الحالة المسموحة...</option>
                                    {transitionSerial.status === 'in_stock' && (
                                        <>
                                            <option value="sold">تم البيع (sold)</option>
                                            <option value="damaged">تالف (damaged)</option>
                                            <option value="transferred">تحويل مخزني (transferred)</option>
                                            <option value="returned_to_supplier">مرتجع لمورد (returned_to_supplier)</option>
                                        </>
                                    )}
                                    {transitionSerial.status === 'sold' && (
                                        <option value="returned">مرتجع من عميل (returned)</option>
                                    )}
                                    {transitionSerial.status === 'returned' && (
                                        <>
                                            {canAcceptReturn && <option value="in_stock">قبول بالمخزن (in_stock)</option>}
                                            <option value="returned_to_supplier">مرتجع للمورد (returned_to_supplier)</option>
                                        </>
                                    )}
                                    {transitionSerial.status === 'damaged' && (
                                        <option value="in_stock">إعادة تأهيل للمخزن (in_stock)</option>
                                    )}
                                    {transitionSerial.status === 'transferred' && (
                                        <option value="in_stock">استلام في المخزن الوجهة (in_stock)</option>
                                    )}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-800 mb-1.5">ملاحظات وسبب الانتقال</label>
                                <textarea
                                    rows={2}
                                    value={transitionForm.data.notes}
                                    onChange={(e) => transitionForm.setData('notes', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                            </div>

                            <div className="flex justify-end gap-2.5 pt-3 border-t border-slate-100">
                                <button
                                    type="button"
                                    onClick={() => setTransitionSerial(null)}
                                    className="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold border border-slate-200 transition"
                                >
                                    إلغاء
                                </button>
                                <button
                                    type="submit"
                                    disabled={transitionForm.processing}
                                    className="px-6 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-bold shadow-xs transition disabled:opacity-50"
                                >
                                    {transitionForm.processing ? 'جارِ التحويل...' : 'تأكيد الانتقال'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
