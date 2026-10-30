import React from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import {
    DollarSign,
    Download,
    UploadCloud,
    FileSpreadsheet,
    CheckCircle2,
    AlertCircle,
    ArrowRight,
    HelpCircle,
    Layers,
    Info
} from 'lucide-react';

export default function UpdatePrice({ priceGroups = [] }) {
    const { flash } = usePage().props;

    const form = useForm({
        price_file: null,
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        form.post('/products/update-price', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset('price_file'),
        });
    };

    return (
        <AppLayout title="تحديث أسعار المنتجات">
            <Head title="تحديث أسعار المنتجات" />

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
                            <span className="text-slate-800 font-bold">تحديث أسعار المنتجات</span>
                        </div>
                        <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <DollarSign className="text-[#1E6CB6]" size={22} />
                            <span>تحديث أسعار المنتجات الجماعي</span>
                        </h2>
                        <p className="text-xs text-slate-500 mt-1">
                            تصدير الأسعار الحالية لملف إكسل، وتعديلها، ثم إعادة استيرادها دفعة واحدة بسرعة فائقة.
                        </p>
                    </div>

                    <div className="flex items-center gap-2.5">
                        <Link
                            href="/products"
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition"
                        >
                            <ArrowRight size={14} />
                            <span>العودة لقائمة المنتجات</span>
                        </Link>
                    </div>
                </div>

                {/* Action Cards Grid */}
                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {/* Card 1: Export Current Prices & Download Template */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs p-6 flex flex-col justify-between">
                        <div>
                            <div className="flex items-center gap-3 pb-4 border-b border-slate-100">
                                <div className="p-2.5 bg-blue-50 text-[#1E6CB6] rounded-xl border border-blue-100">
                                    <Download className="w-5 h-5" />
                                </div>
                                <div>
                                    <h3 className="font-bold text-slate-900 text-sm">تصدير وتنزيل الأسعار الحالية</h3>
                                    <p className="text-xs text-slate-500">تحميل ملف بأسعار المنتجات المسجلة في النظام</p>
                                </div>
                            </div>

                            <p className="mt-4 text-xs text-slate-600 leading-relaxed font-semibold">
                                نوصي بتصدير ملف الأسعار الحالية، حيث يحتوي على جميع المنتجات برموزها (SKU) وأسعار شرائها وبيعها، بالإضافة لأسعار المجموعات المتاحة لتسهيل عملية التعديل.
                            </p>

                            <div className="mt-6 space-y-3">
                                <a
                                    href="/products/update-price/export"
                                    className="w-full inline-flex justify-center items-center gap-2 px-5 py-2.5 bg-[#1E6CB6] hover:bg-[#165691] text-white font-bold text-xs rounded-xl transition shadow-2xs"
                                >
                                    <FileSpreadsheet className="w-4 h-4" />
                                    <span>تصدير أسعار المنتجات الحالية (CSV)</span>
                                </a>

                                <a
                                    href="/products/update-price/template"
                                    className="w-full inline-flex justify-center items-center gap-2 px-5 py-2 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 rounded-xl border border-slate-200 shadow-2xs transition"
                                >
                                    <Download className="w-4 h-4 text-slate-500" />
                                    <span>تنزيل قالب فارغ لتحديث الأسعار</span>
                                </a>
                            </div>
                        </div>

                        {priceGroups?.length > 0 && (
                            <div className="mt-6 pt-4 border-t border-slate-100">
                                <span className="text-xs font-bold text-slate-700 flex items-center gap-1.5 mb-2">
                                    <Layers className="w-3.5 h-3.5 text-[#1E6CB6]" />
                                    <span>مجموعات الأسعار النشطة في النظام:</span>
                                </span>
                                <div className="flex flex-wrap gap-1.5">
                                    {priceGroups.map((pg) => (
                                        <span key={pg.id} className="px-2.5 py-1 bg-blue-50 text-[#1E6CB6] text-xs rounded-lg font-bold border border-blue-100">
                                            {pg.name}
                                        </span>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Card 2: Upload Updated Prices */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs p-6 flex flex-col justify-between">
                        <div>
                            <div className="flex items-center gap-3 pb-4 border-b border-slate-100">
                                <div className="p-2.5 bg-orange-50 text-[#F97316] rounded-xl border border-orange-100">
                                    <UploadCloud className="w-5 h-5" />
                                </div>
                                <div>
                                    <h3 className="font-bold text-slate-900 text-sm">رفع وتطبيق الأسعار الجديدة</h3>
                                    <p className="text-xs text-slate-500">استيراد ملف CSV بالأسعار المحدثة</p>
                                </div>
                            </div>

                            <form onSubmit={handleSubmit} className="mt-4 space-y-4">
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1.5">
                                        اختر ملف الأسعار المعدل (CSV) <span className="text-rose-500">*</span>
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
                                                        onChange={(e) => form.setData('price_file', e.target.files[0])}
                                                    />
                                                </label>
                                            </div>
                                            <p className="text-xs text-slate-500">
                                                {form.data.price_file ? (
                                                    <span className="text-[#1E6CB6] font-bold">{form.data.price_file.name}</span>
                                                ) : (
                                                    'الملف المقبول: CSV بحد أقصى 10 ميغابايت'
                                                )}
                                            </p>
                                        </div>
                                    </div>
                                    {form.errors.price_file && (
                                        <p className="mt-1 text-xs text-rose-600 font-semibold">{form.errors.price_file}</p>
                                    )}
                                </div>

                                <div className="pt-2">
                                    <button
                                        type="submit"
                                        disabled={form.processing || !form.data.price_file}
                                        className="w-full inline-flex justify-center items-center gap-2 px-5 py-2.5 bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs rounded-xl transition shadow-xs disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        <UploadCloud className="w-4 h-4" />
                                        <span>{form.processing ? 'جارٍ تحديث الأسعار...' : 'إرسال وتنفيذ التحديث'}</span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <div className="mt-4 pt-4 border-t border-slate-100 text-xs text-slate-500 font-semibold flex items-center gap-1.5">
                            <Info className="w-3.5 h-3.5 text-[#1E6CB6]" />
                            <span>سيتم تطبيق الأسعار الجديدة فورياً على جميع الأصناف المطابقة في النظام.</span>
                        </div>
                    </div>
                </div>

                {/* Section 3: Instructions Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs p-6">
                    <div className="flex items-center gap-3 pb-4 border-b border-slate-100">
                        <div className="p-2 bg-amber-50 text-amber-600 rounded-xl border border-amber-200/60">
                            <HelpCircle className="w-5 h-5" />
                        </div>
                        <div>
                            <h3 className="font-bold text-slate-900 text-sm">تعليمات وإرشادات هامة لتحديث الأسعار</h3>
                            <p className="text-xs text-slate-500">يرجى قراءة التوجيهات الأربعة بعناية قبل رفع الملف</p>
                        </div>
                    </div>

                    <div className="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div className="p-4 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start gap-3">
                            <span className="flex-shrink-0 w-6 h-6 rounded-full bg-blue-100 text-[#1E6CB6] flex items-center justify-center font-bold text-xs">
                                1
                            </span>
                            <div>
                                <h4 className="text-xs font-bold text-slate-800">تطابق رمز الصنف (SKU)</h4>
                                <p className="text-xs text-slate-500 mt-1 leading-relaxed">
                                    تأكد أن عمود SKU موجود ومطابق تماماً للأصناف المسجلة بالنظام؛ فهو المعرف الأساسي لتحديد الصنف المطلوب تعديله.
                                </p>
                            </div>
                        </div>

                        <div className="p-4 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start gap-3">
                            <span className="flex-shrink-0 w-6 h-6 rounded-full bg-blue-100 text-[#1E6CB6] flex items-center justify-center font-bold text-xs">
                                2
                            </span>
                            <div>
                                <h4 className="text-xs font-bold text-slate-800">أسعار المجموعات اختيارية</h4>
                                <p className="text-xs text-slate-500 mt-1 leading-relaxed">
                                    أعمدة مجموعات الأسعار اختيارية؛ يمكنك تعبئة أسعار المجموعات المرغوبة فقط وترك الأعمدة الأخرى فارغة دون أي تأثير.
                                </p>
                            </div>
                        </div>

                        <div className="p-4 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start gap-3">
                            <span className="flex-shrink-0 w-6 h-6 rounded-full bg-blue-100 text-[#1E6CB6] flex items-center justify-center font-bold text-xs">
                                3
                            </span>
                            <div>
                                <h4 className="text-xs font-bold text-slate-800">القيم الفارغة تظل دون تغيير</h4>
                                <p className="text-xs text-slate-500 mt-1 leading-relaxed">
                                    اترك أي حقل سعري فارغاً إذا كنت لا ترغب بتعديل سعره الحالي؛ لن يقوم النظام بمسحه أو تصفيره بل سيحتفظ بالسعر السابق.
                                </p>
                            </div>
                        </div>

                        <div className="p-4 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start gap-3">
                            <span className="flex-shrink-0 w-6 h-6 rounded-full bg-blue-100 text-[#1E6CB6] flex items-center justify-center font-bold text-xs">
                                4
                            </span>
                            <div>
                                <h4 className="text-xs font-bold text-slate-800">تحديث الموجود فقط (عدم إنشاء أصناف)</h4>
                                <p className="text-xs text-slate-500 mt-1 leading-relaxed">
                                    سيتم تحديث الأسعار للمنتجات والتباينات الموجودة مسبقاً فقط، وسيتم تجاهل أي صف يحتوي على SKU غير موجود في النظام.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
