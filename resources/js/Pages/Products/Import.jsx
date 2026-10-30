import React, { useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import {
    UploadCloud,
    Download,
    FileSpreadsheet,
    HelpCircle,
    CheckCircle2,
    AlertCircle,
    Info,
    ArrowRight,
    Barcode,
    Hash,
    Layers,
    Search
} from 'lucide-react';

export default function Import({ categories, brands, units, taxes, priceGroups }) {
    const { flash } = usePage().props;
    const [instructionsSearch, setInstructionsSearch] = useState('');

    // General Products Import Form
    const productForm = useForm({
        import_file: null,
    });

    // Serials Import Form
    const serialForm = useForm({
        serial_file: null,
    });

    const submitProductImport = (e) => {
        e.preventDefault();
        productForm.post('/products/import', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => productForm.reset('import_file'),
        });
    };

    const submitSerialImport = (e) => {
        e.preventDefault();
        serialForm.post('/products/import/serials', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => serialForm.reset('serial_file'),
        });
    };

    // Instruction Columns Definition (43 columns per gap document)
    const instructions = [
        { col: 1, name: 'اسم المنتج (name)', req: 'نعم', desc: 'اسم المنتج باللغة العربية أو الإنجليزية. إلزامي.', example: 'شاشة سامسونج 27 بوصة' },
        { col: 2, name: 'رمز الصنف (sku)', req: 'لا', desc: 'إذا ترك فارغاً سيتم توليد رمز تسلسلي تلقائياً. يجب أن يكون فريداً.', example: 'SAM-27-4K' },
        { col: 3, name: 'الباركود (barcode)', req: 'لا', desc: 'رقم الباركود الرئيسي للمنتج، يقبل أرقام وحروف.', example: '6281000001234' },
        { col: 4, name: 'نوع المنتج (type)', req: 'لا', desc: 'خيارات متاحة: single (فردي - افتراضي)، variable (متغير)، service (خدمة).', example: 'single' },
        { col: 5, name: 'نوع تتبع المخزون (tracking_type)', req: 'لا', desc: 'خيارات: none (بدون تتبع)، serial (سيريال نمبر)، batch (دفعات وتاريخ صلاحية).', example: 'serial' },
        { col: 6, name: 'الصنف (category_name)', req: 'لا', desc: 'اسم الصنف أو التصنيف الرئيسي كما هو مسجل في النظام.', example: 'إلكترونيات' },
        { col: 7, name: 'الصنف الفرعي (sub_category_name)', req: 'لا', desc: 'اسم الصنف الفرعي التابع للصنف الرئيسي.', example: 'شاشات' },
        { col: 8, name: 'العلامة التجارية (brand_name)', req: 'لا', desc: 'اسم العلامة التجارية أو الماركة.', example: 'Samsung' },
        { col: 9, name: 'تنبيه الكمية (reorder_level)', req: 'لا', desc: 'الحد الأدنى للمخزون للتنبيه بإعادة الطلب.', example: '5' },
        { col: 10, name: 'اسم الضريبة (tax_name)', req: 'لا', desc: 'اسم الضريبة المعرفة بالنظام (مثال: ضريبة القيمة المضافة 15%).', example: 'ضريبة القيمة المضافة 15%' },
        { col: 11, name: 'نوع الضريبة (tax_type)', req: 'لا', desc: 'خيارات: exclusive (غير شامل - افتراضي)، inclusive (شامل للضريبة).', example: 'exclusive' },
        { col: 12, name: 'اسم الوحدة (unit_name)', req: 'لا', desc: 'اسم وحدة القياس كما هي مسجلة (قطعة، حبة، كرتون، متر...).', example: 'قطعة' },
        { col: 13, name: 'سعر الشراء (cost_price)', req: 'نعم', desc: 'تكلفة شراء المنتج قبل الضريبة.', example: '850.00' },
        { col: 14, name: 'سعر البيع (selling_price)', req: 'نعم', desc: 'سعر بيع التجزئة الافتراضي.', example: '1150.00' },
        { col: 15, name: 'أدنى سعر بيع (min_selling_price)', req: 'لا', desc: 'أقل سعر بيع مسموح به في نقاط البيع والفواتير.', example: '1000.00' },
        { col: 16, name: 'هامش الربح % (profit_margin)', req: 'لا', desc: 'نسبة هامش الربح المئوية من التكلفة.', example: '35.29' },
        { col: 17, name: 'الوزن (weight)', req: 'لا', desc: 'وزن المنتج بالكيلوجرام.', example: '4.5' },
        { col: 18, name: 'كود الفاتورة الإلكترونية (egscode)', req: 'لا', desc: 'كود السلعة وفق منظومة الفاتورة الإلكترونية / GS1 / EGS.', example: 'EG-123456789-01' },
        { col: 19, name: 'رقم الصنف (item_no)', req: 'لا', desc: 'رقم تعريفي داخلي أو رقم الكتالوج للصنف.', example: 'ITM-9981' },
        { col: 20, name: 'كود المورد (supplier_product_code)', req: 'لا', desc: 'كود الصنف لدى المورد الأصلي.', example: 'SUP-SAM-887' },
        { col: 21, name: 'وقت التحضير (preparation_time_in_minutes)', req: 'لا', desc: 'وقت التجهيز بالدقائق للمطاعم والخدمات.', example: '15' },
        { col: 22, name: 'الوصف (description)', req: 'لا', desc: 'وصف ومواصفات المنتج.', example: 'شاشة بدقة 4K ومعدل تحديث 144Hz' },
        { col: 23, name: 'نوع الباركود (barcode_type)', req: 'لا', desc: 'نوع التشفير: C128 (افتراضي)، EAN-13، UPC-A، EAN-8، ITF-14.', example: 'C128' },
        { col: 24, name: 'سعر المجموعة 1 (price_group_1_price)', req: 'لا', desc: 'سعر خاص لمجموعة الأسعار الأولى المحددة في النظام.', example: '1100.00' },
        { col: 25, name: 'سعر المجموعة 2 (price_group_2_price)', req: 'لا', desc: 'سعر خاص لمجموعة الأسعار الثانية.', example: '1050.00' },
        { col: 26, name: 'سعر المجموعة 3 (price_group_3_price)', req: 'لا', desc: 'سعر خاص لمجموعة الأسعار الثالثة.', example: '1000.00' },
        { col: 27, name: 'اسم التباين 1 (variation_1_name)', req: 'لا', desc: 'للمنتجات المتغيرة فقط: قيمة التباين الأول (مثال: أسود، XL).', example: 'أسود' },
        { col: 28, name: 'SKU التباين 1 (variation_1_sku)', req: 'لا', desc: 'رمز الصنف الخاص بالتباين الأول.', example: 'SAM-27-BLK' },
        { col: 29, name: 'سعر شراء التباين 1 (variation_1_cost)', req: 'لا', desc: 'تكلفة شراء التباين الأول.', example: '850.00' },
        { col: 30, name: 'سعر بيع التباين 1 (variation_1_selling)', req: 'لا', desc: 'سعر بيع التباين الأول.', example: '1150.00' },
        { col: 31, name: 'باركود التباين 1 (variation_1_barcode)', req: 'لا', desc: 'باركود التباين الأول.', example: '6281000001235' },
        { col: 32, name: 'اسم التباين 2 (variation_2_name)', req: 'لا', desc: 'قيمة التباين الثاني (مثال: فضي، XXL).', example: 'فضي' },
        { col: 33, name: 'SKU التباين 2 (variation_2_sku)', req: 'لا', desc: 'رمز التباين الثاني.', example: 'SAM-27-SLV' },
        { col: 34, name: 'سعر شراء التباين 2 (variation_2_cost)', req: 'لا', desc: 'تكلفة شراء التباين الثاني.', example: '880.00' },
        { col: 35, name: 'سعر بيع التباين 2 (variation_2_selling)', req: 'لا', desc: 'سعر بيع التباين الثاني.', example: '1200.00' },
        { col: 36, name: 'باركود التباين 2 (variation_2_barcode)', req: 'لا', desc: 'باركود التباين الثاني.', example: '6281000001236' },
        { col: 37, name: 'أرقام السيريال (serials)', req: 'لا', desc: 'أرقام تسلسلية للمنتج مفصولة بفواصل عادية (، أو ,).', example: 'SN-001, SN-002, SN-003' },
        { col: 38, name: 'ملاحظات (notes)', req: 'لا', desc: 'ملاحظات إضافية حول المنتج.', example: 'ضمان سنتين الوكيل' },
        { col: 39, name: 'الباركود الثانوي (secondary_barcode)', req: 'لا', desc: 'باركود بديل إضافي للمنتج لتسهيل البحث.', example: '6289999990001' },
        { col: 40, name: 'حقل مخصص 1 (custom_field_1)', req: 'لا', desc: 'حقل بيانات مخصص 1 وفق متطلبات نشاطك.', example: 'مستورد' },
        { col: 41, name: 'حقل مخصص 2 (custom_field_2)', req: 'لا', desc: 'حقل بيانات مخصص 2.', example: 'دفعة 2026' },
        { col: 42, name: 'حقل مخصص 3 (custom_field_3)', req: 'لا', desc: 'حقل بيانات مخصص 3.', example: 'A+' },
        { col: 43, name: 'حقل مخصص 4 (custom_field_4)', req: 'لا', desc: 'حقل بيانات مخصص 4.', example: 'خاص بالفرع الرئيسي' },
    ];

    const filteredInstructions = instructions.filter(item =>
        item.name.toLowerCase().includes(instructionsSearch.toLowerCase()) ||
        item.desc.toLowerCase().includes(instructionsSearch.toLowerCase()) ||
        item.col.toString().includes(instructionsSearch)
    );

    return (
        <AppLayout title="استيراد المنتجات">
            <Head title="استيراد المنتجات" />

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
                            <span className="text-slate-800 font-bold">استيراد المنتجات</span>
                        </div>
                        <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <UploadCloud className="text-[#1E6CB6]" size={22} />
                            <span>استيراد المنتجات والأرقام التسلسلية</span>
                        </h2>
                        <p className="text-xs text-slate-500 mt-1">
                            استيراد المنتجات الجديدة وتحديث البيانات عبر ملفات CSV المنظمة بكل سهولة ودقة.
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

                {/* Top Info Notice Banners */}
                <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div className="p-4 bg-blue-50/70 border border-blue-200/80 rounded-2xl flex items-start gap-3 shadow-2xs">
                        <div className="p-2 bg-blue-100 rounded-xl text-[#1E6CB6] mt-0.5 border border-blue-200/60">
                            <Barcode className="w-4 h-4" />
                        </div>
                        <div>
                            <h4 className="font-bold text-slate-900 text-xs">دعم الباركود الثانوي</h4>
                            <p className="text-xs text-slate-600 mt-1 leading-relaxed">
                                يمكنك تضمين عمود <strong>الباركود الثانوي</strong> في ملف الاستيراد لحفظ أكواد بديلة لنفس الصنف.
                            </p>
                        </div>
                    </div>

                    <div className="p-4 bg-indigo-50/70 border border-indigo-200/80 rounded-2xl flex items-start gap-3 shadow-2xs">
                        <div className="p-2 bg-indigo-100 rounded-xl text-indigo-600 mt-0.5 border border-indigo-200/60">
                            <Hash className="w-4 h-4" />
                        </div>
                        <div>
                            <h4 className="font-bold text-slate-900 text-xs">استيراد السيريال نمبر</h4>
                            <p className="text-xs text-slate-600 mt-1 leading-relaxed">
                                أدرج عمود السيريال مفصولاً بفاصلة في ملف المنتجات، أو استخدم قسم استيراد السيريالات المستقل.
                            </p>
                        </div>
                    </div>

                    <div className="p-4 bg-emerald-50/70 border border-emerald-200/80 rounded-2xl flex items-start gap-3 shadow-2xs">
                        <div className="p-2 bg-emerald-100 rounded-xl text-emerald-600 mt-0.5 border border-emerald-200/60">
                            <Layers className="w-4 h-4" />
                        </div>
                        <div>
                            <h4 className="font-bold text-slate-900 text-xs">مجموعات الأسعار والتباينات</h4>
                            <p className="text-xs text-slate-600 mt-1 leading-relaxed">
                                يدعم القالب استيراد ما يصل إلى 3 مجموعات أسعار وتباينين لكل صنف تلقائياً بنقرة واحدة.
                            </p>
                        </div>
                    </div>
                </div>

                {/* Import Forms Grid */}
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {/* Section 1: General Products Import */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs p-6 flex flex-col justify-between">
                        <div>
                            <div className="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                                <div className="flex items-center gap-3">
                                    <div className="p-2.5 bg-blue-50 text-[#1E6CB6] rounded-xl border border-blue-100">
                                        <FileSpreadsheet className="w-5 h-5" />
                                    </div>
                                    <div>
                                        <h3 className="font-bold text-slate-900 text-sm">استيراد المنتجات العام</h3>
                                        <p className="text-xs text-slate-500">رفع ملف CSV لإنشاء وتحديث المنتجات</p>
                                    </div>
                                </div>
                                <a
                                    href="/products/import/template"
                                    className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-[#1E6CB6] bg-blue-50 hover:bg-blue-100 rounded-lg border border-blue-200/70 transition"
                                >
                                    <Download className="w-3.5 h-3.5" />
                                    <span>تحميل القالب</span>
                                </a>
                            </div>

                            <form onSubmit={submitProductImport} className="space-y-4">
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1.5">
                                        اختر ملف المنتجات للاستيراد (ملف CSV) <span className="text-rose-500">*</span>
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
                                                        onChange={(e) => productForm.setData('import_file', e.target.files[0])}
                                                    />
                                                </label>
                                            </div>
                                            <p className="text-xs text-slate-500">
                                                {productForm.data.import_file ? (
                                                    <span className="text-[#1E6CB6] font-bold">{productForm.data.import_file.name}</span>
                                                ) : (
                                                    'الملفات المدعومة: CSV بحجم لا يتجاوز 10 ميغابايت'
                                                )}
                                            </p>
                                        </div>
                                    </div>
                                    {productForm.errors.import_file && (
                                        <p className="mt-1 text-xs text-rose-600 font-semibold">{productForm.errors.import_file}</p>
                                    )}
                                </div>

                                <div className="pt-2">
                                    <button
                                        type="submit"
                                        disabled={productForm.processing || !productForm.data.import_file}
                                        className="w-full inline-flex justify-center items-center gap-2 px-5 py-2.5 bg-[#1E6CB6] hover:bg-[#165691] text-white font-bold text-xs rounded-xl transition shadow-2xs disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        <UploadCloud className="w-4 h-4" />
                                        <span>{productForm.processing ? 'جارٍ رفع ومعالجة المنتجات...' : 'إرسال وتنفيذ الاستيراد'}</span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <div className="mt-4 pt-4 border-t border-slate-100 text-xs text-slate-500 space-y-1">
                            <p>• إذا كان الـ SKU موجوداً بالفعل فسيتم تحديث بيانات الصنف تلقائياً.</p>
                            <p>• تأكد من حفظ الملف بصيغة UTF-8 CSV لضمان صحة النصوص العربية.</p>
                        </div>
                    </div>

                    {/* Section 2: Serials Import */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs p-6 flex flex-col justify-between">
                        <div>
                            <div className="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                                <div className="flex items-center gap-3">
                                    <div className="p-2.5 bg-orange-50 text-[#F97316] rounded-xl border border-orange-100">
                                        <Hash className="w-5 h-5" />
                                    </div>
                                    <div>
                                        <h3 className="font-bold text-slate-900 text-sm">استيراد الأرقام التسلسلية (Serials)</h3>
                                        <p className="text-xs text-slate-500">ربط السيريالات و IMEI بأصناف مسجلة مسبقاً</p>
                                    </div>
                                </div>
                                <a
                                    href="/products/import/serial-template"
                                    className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-[#F97316] bg-orange-50 hover:bg-orange-100 rounded-lg border border-orange-200/70 transition"
                                >
                                    <Download className="w-3.5 h-3.5" />
                                    <span>تحميل القالب</span>
                                </a>
                            </div>

                            <form onSubmit={submitSerialImport} className="space-y-4">
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1.5">
                                        اختر ملف الأرقام التسلسلية (CSV) <span className="text-rose-500">*</span>
                                    </label>
                                    <div className="mt-1 flex justify-center px-6 pt-6 pb-6 border-2 border-slate-200 border-dashed rounded-2xl hover:border-[#F97316] transition bg-slate-50/60">
                                        <div className="space-y-2 text-center">
                                            <UploadCloud className="mx-auto h-10 w-10 text-slate-400" />
                                            <div className="flex text-xs text-slate-600 justify-center">
                                                <label className="relative cursor-pointer rounded-md font-bold text-[#F97316] hover:text-[#EA580C] transition">
                                                    <span>اختر ملف من جهازك</span>
                                                    <input
                                                        type="file"
                                                        accept=".csv,text/csv"
                                                        className="sr-only"
                                                        onChange={(e) => serialForm.setData('serial_file', e.target.files[0])}
                                                    />
                                                </label>
                                            </div>
                                            <p className="text-xs text-slate-500">
                                                {serialForm.data.serial_file ? (
                                                    <span className="text-[#F97316] font-bold">{serialForm.data.serial_file.name}</span>
                                                ) : (
                                                    'ملف CSV بالأعمدة: SKU, Serial, IMEI1, IMEI2, Cost'
                                                )}
                                            </p>
                                        </div>
                                    </div>
                                    {serialForm.errors.serial_file && (
                                        <p className="mt-1 text-xs text-rose-600 font-semibold">{serialForm.errors.serial_file}</p>
                                    )}
                                </div>

                                <div className="pt-2">
                                    <button
                                        type="submit"
                                        disabled={serialForm.processing || !serialForm.data.serial_file}
                                        className="w-full inline-flex justify-center items-center gap-2 px-5 py-2.5 bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs rounded-xl transition shadow-xs disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        <UploadCloud className="w-4 h-4" />
                                        <span>{serialForm.processing ? 'جارٍ استيراد السيريالات...' : 'إرسال وتنفيذ استيراد السيريالات'}</span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <div className="mt-4 pt-4 border-t border-slate-100 text-xs text-slate-500 space-y-1">
                            <p>• يجب أن يكون SKU المنتج موجوداً مسبقاً في النظام قبل استيراد سيريالاته.</p>
                            <p>• يتم تسجيل حالة كل سيريال جديد تلقائياً كـ (في المخزون / in_stock).</p>
                        </div>
                    </div>
                </div>

                {/* Section 3: Detailed Instructions Table (43 Fields) */}
                <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                    <div className="p-4 sm:p-5 border-b border-slate-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                        <div className="flex items-center gap-3">
                            <div className="p-2 bg-amber-50 text-amber-600 rounded-xl border border-amber-200/60">
                                <HelpCircle className="w-5 h-5" />
                            </div>
                            <div>
                                <h3 className="font-bold text-slate-900 text-sm">
                                    دليل وتعليمات حقول ملف الاستيراد (43 حقلاً معتمداً)
                                </h3>
                                <p className="text-xs text-slate-500">
                                    يرجى مطابقة ترتيب وتسمية الأعمدة في ملف CSV وفقاً للجدول التالي لضمان الاستيراد الدقيق
                                </p>
                            </div>
                        </div>

                        {/* Search Input for Instructions */}
                        <div className="relative w-full sm:w-72">
                            <input
                                type="text"
                                placeholder="بحث في الحقول والتعليمات..."
                                value={instructionsSearch}
                                onChange={(e) => setInstructionsSearch(e.target.value)}
                                className="w-full text-xs pl-8 pr-9 py-2 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#1E6CB6] focus:border-[#1E6CB6] text-slate-800 transition"
                            />
                            <Search className="w-4 h-4 text-slate-400 absolute right-3 top-2.5" />
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                <tr>
                                    <th className="py-3 px-4 w-16 text-center">#</th>
                                    <th className="py-3 px-4 w-52">اسم العمود في القالب</th>
                                    <th className="py-3 px-4 w-24 text-center">مطلوب؟</th>
                                    <th className="py-3 px-4">تعليمات وإرشادات الحقل</th>
                                    <th className="py-3 px-4 w-56">مثال صالح</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 bg-white">
                                {filteredInstructions.map((row) => (
                                    <tr key={row.col} className="hover:bg-slate-50/60 transition">
                                        <td className="py-2.5 px-4 text-center font-bold text-slate-400">
                                            {row.col}
                                        </td>
                                        <td className="py-2.5 px-4 font-bold text-slate-800">
                                            {row.name}
                                        </td>
                                        <td className="py-2.5 px-4 text-center">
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
                                        <td className="py-2.5 px-4 text-slate-600 leading-relaxed font-semibold">
                                            {row.desc}
                                        </td>
                                        <td className="py-2.5 px-4">
                                            <code className="px-2 py-1 bg-slate-100 text-slate-700 rounded font-mono text-[11px] font-bold border border-slate-200">
                                                {row.example}
                                            </code>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <div className="p-4 bg-slate-50 border-t border-slate-100 flex flex-col sm:flex-row justify-between items-center text-xs text-slate-500 font-semibold gap-2">
                        <span>إجمالي الأعمدة المدعومة: 43 حقلاً (منها اسم المنتج، والتكلفة، وسعر البيع كحقول إلزامية أساسية).</span>
                        <span>نسق الملف المطلوب: UTF-8 Encoded Comma-Separated Values (*.csv)</span>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
