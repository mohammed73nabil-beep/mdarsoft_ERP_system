import React from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import {
    Boxes,
    Download,
    UploadCloud,
    FileSpreadsheet,
    CheckCircle2,
    AlertCircle,
    ArrowRight,
    HelpCircle,
    Warehouse,
    Calendar,
    Info
} from 'lucide-react';

export default function ImportOpeningStock({ warehouses = [] }) {
    const { flash } = usePage().props;

    const form = useForm({
        warehouse_id: warehouses?.[0]?.id || '',
        date: new Date().toISOString().split('T')[0],
        opening_stock_file: null,
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        form.post('/products/import-opening-stock', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset('opening_stock_file'),
        });
    };

    const instructions = [
        { col: 1, name: 'product_sku', req: 'نعم', desc: 'رمز الصنف (SKU) للمنتج كما هو مسجل في قاعدة البيانات.', example: 'PRD-001' },
        { col: 2, name: 'variation_sku', req: 'لا', desc: 'إذا كان الصنف يحتوي على تباينات، اكتب SKU التباين، وإلا اتركه فارغاً.', example: 'PRD-001-BLK' },
        { col: 3, name: 'warehouse_name', req: 'نعم', desc: 'اسم المستودع كما هو مسجل بالنظام، أو يطابق المستودع المحدد بالسند.', example: 'المستودع الرئيسي' },
        { col: 4, name: 'quantity', req: 'نعم', desc: 'الكمية الافتتاحية المدخلة كرصيد أولي (قيمة رقمية أكبر من الصفر).', example: '150' },
        { col: 5, name: 'unit_cost', req: 'لا', desc: 'تكلفة الوحدة للرصيد الافتتاحي. إذا تُرك فارغاً تُعتمد تكلفة شراء المنتج.', example: '45.00' },
        { col: 6, name: 'notes', req: 'لا', desc: 'ملاحظات وتفاصيل إضافية خاصة بالسطر.', example: 'جرد مستودع الرياض 2026' },
    ];

    return (
        <AppLayout title="استيراد المخزون الافتتاحي">
            <Head title="استيراد المخزون الافتتاحي" />

            <div className="space-y-6">
                {/* Notifications / Flash */}
                {flash?.success && (
                    <div className="p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center gap-2.5 text-emerald-800 text-xs font-bold shadow-2xs">
                        <CheckCircle2 className="w-4 h-4 flex-shrink-0 text-emerald-600" />
                        <span>{flash.success}</span>
                    </div>
                )}
                {flash?.error && (
                    <div className="p-3.5 bg-rose-50 border border-rose-200 rounded-xl flex items-center gap-2.5 text-rose-800 text-xs font-bold shadow-2xs">
                        <AlertCircle className="w-4 h-4 flex-shrink-0 text-rose-600" />
                        <span>{flash.error}</span>
                    </div>
                )}

                {/* Header & Breadcrumbs */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/products" className="hover:text-[#1E6CB6] transition">دليل المنتجات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">استيراد المخزون الافتتاحي</span>
                        </div>
                        <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <Boxes className="text-[#1E6CB6]" size={22} />
                            <span>استيراد المخزون الافتتاحي (بضاعة أول المدة)</span>
                        </h2>
                        <p className="text-xs text-slate-500 mt-1">
                            إدخال الأرصدة الافتتاحية للمستودعات دفعة واحدة عبر ملف CSV مع إنشاء سند مخزون معتمد.
                        </p>
                    </div>

                    <div className="flex items-center gap-2.5">
                        <a
                            href="/products/import-opening-stock/template"
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#1E6CB6] font-bold text-xs border border-[#1E6CB6]/40 shadow-2xs transition"
                        >
                            <Download size={14} />
                            <span>تنزيل ملف القالب (CSV)</span>
                        </a>

                        <Link
                            href="/products"
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition"
                        >
                            <ArrowRight size={14} />
                            <span>العودة لقائمة المنتجات</span>
                        </Link>
                    </div>
                </div>

                {/* Upload Form Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs p-6">
                    <div className="flex items-center gap-3 pb-4 border-b border-slate-100 mb-6">
                        <div className="p-2.5 bg-blue-50 text-[#1E6CB6] rounded-xl border border-blue-100">
                            <FileSpreadsheet className="w-5 h-5" />
                        </div>
                        <div>
                            <h3 className="font-bold text-slate-900 text-sm">بيانات سند الإدخال والملف</h3>
                            <p className="text-xs text-slate-500">حدد المستودع المستهدف وتاريخ السند ثم ارفع ملف الأرصدة</p>
                        </div>
                    </div>

                    <form onSubmit={handleSubmit} className="space-y-6">
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1.5 flex items-center gap-1.5">
                                    <Warehouse className="w-3.5 h-3.5 text-[#1E6CB6]" />
                                    <span>المستودع الرئيسي لسند الإدخال <span className="text-rose-500">*</span></span>
                                </label>
                                <select
                                    value={form.data.warehouse_id}
                                    onChange={(e) => form.setData('warehouse_id', e.target.value)}
                                    className="w-full text-xs font-semibold bg-white border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 focus:ring-2 focus:ring-[#1E6CB6] focus:border-[#1E6CB6] transition"
                                >
                                    <option value="">-- اختر المستودع --</option>
                                    {warehouses.map((wh) => (
                                        <option key={wh.id} value={wh.id}>
                                            {wh.name}
                                        </option>
                                    ))}
                                </select>
                                {form.errors.warehouse_id && (
                                    <p className="mt-1 text-xs text-rose-600 font-semibold">{form.errors.warehouse_id}</p>
                                )}
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1.5 flex items-center gap-1.5">
                                    <Calendar className="w-3.5 h-3.5 text-[#1E6CB6]" />
                                    <span>تاريخ السند <span className="text-rose-500">*</span></span>
                                </label>
                                <input
                                    type="date"
                                    value={form.data.date}
                                    onChange={(e) => form.setData('date', e.target.value)}
                                    className="w-full text-xs font-semibold bg-white border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 focus:ring-2 focus:ring-[#1E6CB6] focus:border-[#1E6CB6] transition"
                                />
                                {form.errors.date && (
                                    <p className="mt-1 text-xs text-rose-600 font-semibold">{form.errors.date}</p>
                                )}
                            </div>
                        </div>

                        {/* File Upload Area */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">
                                ملف المخزون الافتتاحي (CSV) <span className="text-rose-500">*</span>
                            </label>
                            <div className="mt-1 flex justify-center px-6 pt-6 pb-6 border-2 border-slate-200 border-dashed rounded-2xl hover:border-[#1E6CB6] transition bg-slate-50/60">
                                <div className="space-y-2 text-center">
                                    <UploadCloud className="mx-auto h-10 w-10 text-slate-400" />
                                    <div className="flex text-xs text-slate-600 justify-center">
                                        <label className="relative cursor-pointer rounded-md font-bold text-[#1E6CB6] hover:text-[#165691] transition">
                                            <span>اختر ملف من جهازك</span>
                                            <input
                                                type="file"
                                                accept=".csv,text/csv"
                                                className="sr-only"
                                                onChange={(e) => form.setData('opening_stock_file', e.target.files[0])}
                                            />
                                        </label>
                                    </div>
                                    <p className="text-xs text-slate-500">
                                        {form.data.opening_stock_file ? (
                                            <span className="text-[#1E6CB6] font-bold">{form.data.opening_stock_file.name}</span>
                                        ) : (
                                            'الملف المقبول: ملف CSV مطابق لترتيب القالب'
                                        )}
                                    </p>
                                </div>
                            </div>
                            {form.errors.opening_stock_file && (
                                <p className="mt-1 text-xs text-rose-600 font-semibold">{form.errors.opening_stock_file}</p>
                            )}
                        </div>

                        <div className="flex justify-end pt-2 border-t border-slate-100">
                            <button
                                type="submit"
                                disabled={form.processing || !form.data.opening_stock_file}
                                className="inline-flex items-center gap-2 px-6 py-2.5 bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs rounded-xl shadow-xs transition disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <UploadCloud className="w-4 h-4" />
                                {form.processing ? 'جارٍ رفع وتثبيت المخزون...' : 'إرسال وتنفيذ رفع استيراد المخزون'}
                            </button>
                        </div>
                    </form>
                </div>

                {/* Instructions Table (6 Columns per Screen 10) */}
                <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                    <div className="p-4 sm:p-5 border-b border-slate-100 flex items-center gap-3">
                        <div className="p-2 bg-amber-50 text-amber-600 rounded-xl border border-amber-200/60">
                            <HelpCircle className="w-5 h-5" />
                        </div>
                        <div>
                            <h3 className="font-bold text-slate-900 text-sm">
                                جدول تعليمات أعمدة ملف المخزون الافتتاحي (الأعمدة من 1 إلى 6)
                            </h3>
                            <p className="text-xs text-slate-500">
                                تأكد من ترتيب أعمدة ملف CSV ومطابقتها التامة للجدول أدناه
                            </p>
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                <tr>
                                    <th className="py-3 px-4 w-16 text-center">#</th>
                                    <th className="py-3 px-4 w-48">اسم العمود في القالب</th>
                                    <th className="py-3 px-4 w-24 text-center">مطلوب؟</th>
                                    <th className="py-3 px-4">تعليمات وإرشادات الحقل</th>
                                    <th className="py-3 px-4 w-48">مثال صالح</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 bg-white">
                                {instructions.map((row) => (
                                    <tr key={row.col} className="hover:bg-slate-50/60 transition">
                                        <td className="py-3 px-4 text-center font-bold text-slate-400">
                                            {row.col}
                                        </td>
                                        <td className="py-3 px-4 font-bold text-slate-800 font-mono">
                                            {row.name}
                                        </td>
                                        <td className="py-3 px-4 text-center">
                                            {row.req === 'نعم' ? (
                                                <span className="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                    إلزامي
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-600">
                                                    اختياري
                                                </span>
                                            )}
                                        </td>
                                        <td className="py-3 px-4 text-slate-600 leading-relaxed font-semibold">
                                            {row.desc}
                                        </td>
                                        <td className="py-3 px-4">
                                            <code className="px-2 py-1 bg-slate-100 text-slate-700 rounded font-mono text-[11px] font-bold border border-slate-200">
                                                {row.example}
                                            </code>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <div className="p-3.5 bg-slate-50 border-t border-slate-100 text-xs text-slate-600 font-semibold flex items-center gap-2">
                        <Info className="w-4 h-4 text-[#1E6CB6] flex-shrink-0" />
                        <span>سيتم إنشاء سند مخزون افتتاحي وترحيله تلقائياً في المستودع المختار لجميع الأصناف المقروءة بنجاح من الملف.</span>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
