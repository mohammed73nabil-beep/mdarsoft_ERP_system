import React from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import {
    Package,
    ArrowRight,
    Edit,
    Layers,
    Smartphone,
    Warehouse as WarehouseIcon,
    DollarSign,
    Shield,
    Tag,
    MapPin,
    AlertCircle,
    CheckCircle2,
    XCircle,
    FileText,
    Download
} from 'lucide-react';

export default function Show({ product }) {
    const totalStock = product.tracking_type === 'serial'
        ? (product.serials ? product.serials.filter((s) => s.status === 'in_stock').length : 0)
        : (product.stock_balances || []).reduce((acc, b) => acc + Number(b.quantity || 0), 0);

    return (
        <AppLayout title={`تفاصيل المنتج: ${product.name}`}>
            <Head title={product.name} />

            {/* Header & Breadcrumb */}
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                        <Link href="/products" className="hover:text-[#1E6CB6] transition">دليل المنتجات</Link>
                        <span>/</span>
                        <span className="text-slate-800 font-bold">بطاقة المنتج</span>
                    </div>
                    <div className="flex items-center gap-3">
                        <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <Package className="text-[#1E6CB6]" size={22} />
                            <span>{product.name}</span>
                        </h2>
                        {product.is_active ? (
                            <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <CheckCircle2 size={12} />
                                <span>مفعّل</span>
                            </span>
                        ) : (
                            <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                <XCircle size={12} />
                                <span>معطل</span>
                            </span>
                        )}
                    </div>
                </div>

                <div className="flex items-center gap-2.5">
                    <Link
                        href={`/products/${product.id}/edit`}
                        className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs shadow-xs transition"
                    >
                        <Edit size={14} />
                        <span>تعديل المنتج</span>
                    </Link>
                    <Link
                        href="/products"
                        className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition"
                    >
                        <ArrowRight size={14} />
                        <span>العودة للقائمة</span>
                    </Link>
                </div>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {/* Main 2 Cols */}
                <div className="lg:col-span-2 space-y-6">
                    {/* Basic Specifications Card */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs">
                        <h3 className="text-sm font-bold text-slate-800 border-b border-slate-100 pb-3 mb-4 flex items-center justify-between">
                            <div className="flex items-center gap-2">
                                <Tag className="text-[#1E6CB6]" size={16} />
                                <span>المواصفات والبيانات الأساسية</span>
                            </div>
                            <span className="text-xs font-mono font-bold text-[#1E6CB6] bg-blue-50 px-2.5 py-0.5 rounded-lg border border-blue-100">
                                {product.sku}
                            </span>
                        </h3>

                        <div className="grid grid-cols-2 sm:grid-cols-3 gap-3.5 text-xs">
                            <div className="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                                <span className="text-slate-500 block text-[11px] font-semibold mb-1">الباركود الدولي:</span>
                                <span className="font-mono font-bold text-slate-900 text-sm">{product.barcode || '—'}</span>
                            </div>

                            <div className="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                                <span className="text-slate-500 block text-[11px] font-semibold mb-1">نوع الباركود:</span>
                                <span className="font-bold text-slate-900">{product.barcode_type || 'Code 128'}</span>
                            </div>

                            <div className="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                                <span className="text-slate-500 block text-[11px] font-semibold mb-1">التصنيف الأساسي:</span>
                                <span className="font-bold text-slate-900">{product.category?.name || '—'}</span>
                            </div>

                            <div className="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                                <span className="text-slate-500 block text-[11px] font-semibold mb-1">العلامة التجارية:</span>
                                <span className="font-bold text-slate-900">{product.brand?.name || '—'}</span>
                            </div>

                            <div className="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                                <span className="text-slate-500 block text-[11px] font-semibold mb-1">الوحدة الأساسية:</span>
                                <span className="font-bold text-slate-900">
                                    {product.unit?.name} ({product.unit?.symbol || product.unit?.name})
                                </span>
                            </div>

                            <div className="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                                <span className="text-slate-500 block text-[11px] font-semibold mb-1">فترة الضمان:</span>
                                <span className="font-bold text-slate-900">
                                    {product.warranty ? `${product.warranty.name} (${product.warranty.duration_months} شهر)` : 'بدون ضمان'}
                                </span>
                            </div>

                            {product.egscode && (
                                <div className="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                                    <span className="text-slate-500 block text-[11px] font-semibold mb-1">كود ZATCA (egscode):</span>
                                    <span className="font-mono font-bold text-slate-900">{product.egscode}</span>
                                </div>
                            )}

                            {product.item_no && (
                                <div className="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                                    <span className="text-slate-500 block text-[11px] font-semibold mb-1">رقم الصنف (Item No):</span>
                                    <span className="font-mono font-bold text-slate-900">{product.item_no}</span>
                                </div>
                            )}

                            {product.supplier_product_code && (
                                <div className="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                                    <span className="text-slate-500 block text-[11px] font-semibold mb-1">كود المورد:</span>
                                    <span className="font-mono font-bold text-slate-900">{product.supplier_product_code}</span>
                                </div>
                            )}
                        </div>

                        {product.description && (
                            <div className="mt-4 p-3.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                <span className="text-slate-700 block text-xs font-bold mb-1">الوصف والملاحظات:</span>
                                <p className="text-slate-600 text-xs leading-relaxed font-medium">{product.description}</p>
                            </div>
                        )}
                    </div>

                    {/* Warehouse Balances Card */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                            <div className="flex items-center gap-2">
                                <WarehouseIcon className="text-emerald-600" size={17} />
                                <h3 className="text-sm font-bold text-slate-800">أرصدة المخزون حسب المستودعات</h3>
                            </div>
                            <span className="font-mono font-bold text-emerald-700 text-xs bg-emerald-50 px-3 py-1 rounded-lg border border-emerald-100">
                                إجمالي الرصيد: {Number(totalStock).toFixed(2)} {product.unit?.symbol || product.unit?.name}
                            </span>
                        </div>

                        {product.stock_balances && product.stock_balances.length > 0 ? (
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                {product.stock_balances.map((b) => (
                                    <div key={b.id} className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                                        <div>
                                            <div className="font-bold text-slate-900 text-xs">{b.warehouse?.name}</div>
                                            <div className="text-slate-500 text-[11px] mt-0.5">
                                                متوسط التكلفة: <span className="font-mono font-semibold text-slate-700">{Number(b.avg_cost).toFixed(2)} ر.س</span>
                                            </div>
                                        </div>
                                        <div className="font-mono font-black text-base text-emerald-700 bg-white px-3 py-1 rounded-lg border border-slate-200">
                                            {Number(b.quantity).toFixed(2)}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <div className="p-5 text-center text-slate-500 bg-slate-50 rounded-xl border border-slate-200 text-xs font-medium">
                                لا توجد حركات أو أرصدة افتتاحية مسجلة في أي مستودع حتى الآن.
                            </div>
                        )}
                    </div>

                    {/* Rack Locations Card if present */}
                    {product.rack_locations && product.rack_locations.length > 0 && (
                        <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs">
                            <div className="flex items-center gap-2 border-b border-slate-100 pb-3 mb-4">
                                <MapPin size={16} className="text-indigo-600" />
                                <h3 className="text-sm font-bold text-slate-800">أماكن التخزين والرفوف (Rack Locations)</h3>
                            </div>
                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                {product.rack_locations.map((rl) => (
                                    <div key={rl.warehouse_id} className="p-3 rounded-xl bg-slate-50 border border-slate-200">
                                        <span className="text-slate-500 block text-[11px] font-semibold">{rl.warehouse?.name || 'مستودع'}:</span>
                                        <span className="text-xs font-bold text-slate-900 mt-1 block">
                                            {rl.rack_location || 'غير محدد'}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {/* Variations if variable */}
                    {product.type === 'variable' && product.variations && product.variations.length > 0 && (
                        <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs">
                            <h3 className="text-sm font-bold text-slate-800 border-b border-slate-100 pb-3 mb-4">
                                قائمة التباينات والمواصفات ({product.variations.length})
                            </h3>
                            <div className="overflow-x-auto border border-slate-200 rounded-xl">
                                <table className="w-full text-right text-xs">
                                    <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                        <tr>
                                            <th className="py-2.5 px-3">الاسم</th>
                                            <th className="py-2.5 px-3">رمز SKU</th>
                                            <th className="py-2.5 px-3">الباركود</th>
                                            <th className="py-2.5 px-3">سعر الشراء</th>
                                            <th className="py-2.5 px-3">سعر البيع</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 bg-white">
                                        {product.variations.map((v) => (
                                            <tr key={v.id} className="hover:bg-slate-50/60">
                                                <td className="py-2.5 px-3 font-bold text-slate-900">{v.name}</td>
                                                <td className="py-2.5 px-3 font-mono font-bold text-[#1E6CB6]">{v.sku}</td>
                                                <td className="py-2.5 px-3 font-mono text-slate-700">{v.barcode || '—'}</td>
                                                <td className="py-2.5 px-3 font-mono text-slate-700">{Number(v.cost_price).toFixed(2)} ر.س</td>
                                                <td className="py-2.5 px-3 font-mono font-bold text-emerald-700">{Number(v.selling_price).toFixed(2)} ر.س</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}
                </div>

                {/* Right Sidebar */}
                <div className="space-y-6">
                    {/* Image Card */}
                    {product.image && (
                        <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs text-center">
                            <img
                                src={product.image}
                                alt={product.name}
                                className="w-full max-h-60 object-contain rounded-xl mx-auto border border-slate-100 bg-slate-50"
                            />
                        </div>
                    )}

                    {/* Financial & Pricing Card */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
                        <h4 className="text-sm font-bold text-slate-800 border-b border-slate-100 pb-3 flex items-center gap-2">
                            <DollarSign className="text-emerald-600" size={16} />
                            <span>البيانات المالية والتسعير</span>
                        </h4>

                        <div className="space-y-2.5 text-xs">
                            <div className="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                <span className="text-slate-600 font-semibold">سعر الشراء (التكلفة):</span>
                                <span className="font-mono font-bold text-slate-900">{Number(product.cost_price).toFixed(2)} ر.س</span>
                            </div>
                            <div className="flex items-center justify-between p-2.5 rounded-xl bg-emerald-50/60 border border-emerald-200/80">
                                <span className="text-emerald-900 font-bold">سعر البيع الافتراضي:</span>
                                <span className="font-mono font-black text-emerald-700 text-sm">{Number(product.selling_price).toFixed(2)} ر.س</span>
                            </div>
                            <div className="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                <span className="text-slate-600 font-semibold">أقل سعر بيع مسموح:</span>
                                <span className="font-mono text-slate-800">{Number(product.min_selling_price || 0).toFixed(2)} ر.س</span>
                            </div>
                            <div className="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                <span className="text-slate-600 font-semibold">الضريبة المطبقة:</span>
                                <span className="font-bold text-[#1E6CB6]">{product.tax?.name || 'بدون ضريبة'}</span>
                            </div>
                            <div className="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                <span className="text-slate-600 font-semibold">حد تنبيه المخزون:</span>
                                <span className="font-mono font-bold text-slate-800">{Number(product.reorder_level || 0).toFixed(2)}</span>
                            </div>
                        </div>
                    </div>

                    {/* Tracking & Type Card */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-3.5">
                        <h4 className="text-sm font-bold text-slate-800 border-b border-slate-100 pb-3 flex items-center gap-2">
                            <Layers className="text-[#1E6CB6]" size={16} />
                            <span>نظام التتبع والنوع</span>
                        </h4>

                        <div className="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
                            <span className="text-slate-500 block text-[11px] font-semibold">نوع التتبع المخزني:</span>
                            <div className="flex items-center gap-1.5 font-bold text-slate-900 text-xs">
                                {product.tracking_type === 'serial' ? (
                                    <>
                                        <Smartphone size={14} className="text-cyan-600" />
                                        <span>أرقام تسلسلية (Serial / IMEI)</span>
                                    </>
                                ) : (
                                    <>
                                        <Layers size={14} className="text-[#1E6CB6]" />
                                        <span>تتبع كميات عادي</span>
                                    </>
                                )}
                            </div>
                        </div>

                        <div className="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
                            <span className="text-slate-500 block text-[11px] font-semibold">تصنيف المنتج:</span>
                            <div className="font-bold text-slate-900 text-xs">
                                {product.type === 'single' && 'منتج فردي (Single)'}
                                {product.type === 'variable' && 'منتج تباينات (Variable)'}
                                {product.type === 'service' && 'خدمة غير مخزنية (Service)'}
                            </div>
                        </div>

                        {product.brochure && (
                            <a
                                href={product.brochure}
                                target="_blank"
                                rel="noreferrer"
                                className="w-full flex items-center justify-center gap-2 p-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-xs transition"
                            >
                                <Download size={14} />
                                <span>تحميل كتيب المنتج (Brochure)</span>
                            </a>
                        )}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
