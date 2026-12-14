import React, { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import {
    Package,
    ArrowRight,
    Sparkles,
    Plus,
    Trash2,
    Layers,
    Smartphone,
    DollarSign,
    Info,
    ChevronDown,
    ChevronUp,
    AlertCircle,
    Check,
    MapPin,
    FileText,
    Tag,
    Barcode,
    Shield,
    Percent,
    FileUp
} from 'lucide-react';

export default function Create({
    categories = [],
    brands = [],
    units = [],
    warranties = [],
    taxes = [],
    sellingPriceGroups = [],
    accounts = {},
    autoSku = '',
    warehouses = [],
    barcodeTypes = []
}) {
    const [marginPercent, setMarginPercent] = useState('25.00');
    const [showAdvancedAccounts, setShowAdvancedAccounts] = useState(false);
    const [showRackLocations, setShowRackLocations] = useState(true);

    const defaultTax = taxes?.find((t) => Number(t.rate) === 15) || taxes?.[0];

    const { data, setData, post, processing, errors } = useForm({
        name: '',
        sku: autoSku || '',
        barcode: '',
        barcode_type: 'C128',
        egscode: '',
        item_no: '',
        supplier_product_code: '',
        category_id: '',
        sub_category_id: '',
        brand_id: '',
        unit_id: units?.[0]?.id || '',
        purchase_unit_id: '',
        warranty_id: '',
        type: 'single', // single | variable | service
        tracking_type: 'none', // none | serial
        cost_price: '0.00',
        selling_price: '0.00',
        min_selling_price: '0.00',
        reorder_level: '5.00',
        tax_id: defaultTax?.id || '',
        tax_type: 'exclusive', // exclusive | inclusive
        weight: '',
        preparation_time_in_minutes: '',
        income_account_id: accounts?.income?.id || '',
        cogs_account_id: accounts?.cogs?.id || '',
        inventory_account_id: accounts?.inventory?.id || '',
        description: '',
        image: null,
        brochure: null,
        is_active: true,
        action: 'save', // save | save_and_add_another | save_and_opening_stock
        variations: [],
        price_group_prices: (sellingPriceGroups || []).map((spg) => ({
            selling_price_group_id: spg.id,
            price: '0.00',
        })),
        rack_locations: (warehouses || []).map((w) => ({
            warehouse_id: w.id,
            warehouse_name: w.name,
            rack_location: '',
        })),
    });

    // Subcategories filtered by selected category
    const mainCategories = categories.filter((c) => !c.parent_id);
    const subCategories = categories.filter(
        (c) => c.parent_id && String(c.parent_id) === String(data.category_id)
    );

    // Selected tax rate
    const selectedTax = taxes.find((t) => String(t.id) === String(data.tax_id));
    const taxRate = selectedTax ? parseFloat(selectedTax.rate) || 0 : 0;

    // Computed prices with/without tax
    const costNum = parseFloat(data.cost_price) || 0;
    const sellingNum = parseFloat(data.selling_price) || 0;

    const costExclusive = data.tax_type === 'inclusive' && taxRate > 0
        ? (costNum / (1 + taxRate / 100)).toFixed(2)
        : costNum.toFixed(2);
    const costInclusive = data.tax_type === 'inclusive'
        ? costNum.toFixed(2)
        : (costNum * (1 + taxRate / 100)).toFixed(2);

    const sellingExclusive = data.tax_type === 'inclusive' && taxRate > 0
        ? (sellingNum / (1 + taxRate / 100)).toFixed(2)
        : sellingNum.toFixed(2);
    const sellingInclusive = data.tax_type === 'inclusive'
        ? sellingNum.toFixed(2)
        : (sellingNum * (1 + taxRate / 100)).toFixed(2);

    // Auto-calculate selling price when cost or margin changes
    const handleCostChange = (val) => {
        setData('cost_price', val);
        const cost = parseFloat(val) || 0;
        const margin = parseFloat(marginPercent) || 0;
        const calculatedSelling = cost + (cost * (margin / 100));
        setData((prev) => ({
            ...prev,
            cost_price: val,
            selling_price: calculatedSelling.toFixed(2),
        }));
    };

    const handleMarginChange = (val) => {
        setMarginPercent(val);
        const cost = parseFloat(data.cost_price) || 0;
        const margin = parseFloat(val) || 0;
        const calculatedSelling = cost + (cost * (margin / 100));
        setData('selling_price', calculatedSelling.toFixed(2));
    };

    const handleSellingPriceChange = (val) => {
        setData('selling_price', val);
        const cost = parseFloat(data.cost_price) || 0;
        const selling = parseFloat(val) || 0;
        if (cost > 0) {
            const calculatedMargin = ((selling - cost) / cost) * 100;
            setMarginPercent(calculatedMargin.toFixed(2));
        }
    };

    const generateRandomSku = () => {
        const rnd = 'PRD-' + Math.floor(100000 + Math.random() * 900000);
        setData('sku', rnd);
    };

    const addVariationRow = () => {
        const nextIdx = data.variations.length + 1;
        setData('variations', [
            ...data.variations,
            {
                name: `لون / مقاس ${nextIdx}`,
                sku: `${data.sku || 'PRD'}-V${nextIdx}`,
                barcode: '',
                cost_price: data.cost_price || '0.00',
                selling_price: data.selling_price || '0.00',
            },
        ]);
    };

    const removeVariationRow = (index) => {
        setData('variations', data.variations.filter((_, i) => i !== index));
    };

    const handleVariationChange = (index, field, value) => {
        const updated = [...data.variations];
        updated[index][field] = value;
        setData('variations', updated);
    };

    const handlePriceGroupChange = (spgId, value) => {
        const updated = data.price_group_prices.map((pg) => {
            if (pg.selling_price_group_id === spgId) {
                return { ...pg, price: value };
            }
            return pg;
        });
        setData('price_group_prices', updated);
    };

    const handleRackChange = (warehouseId, location) => {
        const updated = data.rack_locations.map((rl) => {
            if (rl.warehouse_id === warehouseId) {
                return { ...rl, rack_location: location };
            }
            return rl;
        });
        setData('rack_locations', updated);
    };

    const submitWithAction = (actionName) => {
        data.action = actionName;
        post('/products', {
            preserveScroll: true,
        });
    };

    return (
        <AppLayout title="إضافة منتج جديد">
            <Head title="إضافة منتج جديد" />

            {/* Breadcrumb & Title */}
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <div className="flex items-center gap-2 text-xs text-slate-500 mb-1">
                        <Link href="/products" className="hover:text-slate-800 transition">المنتجات</Link>
                        <span>/</span>
                        <span className="text-slate-800 font-bold">إضافة منتج جديد</span>
                    </div>
                    <h2 className="text-xl font-black text-slate-800 flex items-center gap-2">
                        <Package className="text-[#1E6CB6]" size={24} />
                        <span>بطاقة تعريف منتج جديد</span>
                    </h2>
                </div>

                <Link
                    href="/products"
                    className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition border border-slate-300 shadow-2xs"
                >
                    <ArrowRight size={15} />
                    <span>العودة للقائمة</span>
                </Link>
            </div>

            <form onSubmit={(e) => { e.preventDefault(); submitWithAction('save'); }} className="space-y-6">
                {/* 1. Basic Information Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-5">
                    <h3 className="text-sm font-bold text-slate-800 border-b border-slate-100 pb-3 flex items-center gap-2">
                        <div className="w-2.5 h-2.5 rounded-full bg-[#1E6CB6]"></div>
                        <span>1. البيانات الأساسية للمنتج</span>
                    </h3>

                    <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
                        {/* Name */}
                        <div className="md:col-span-2">
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">
                                اسم المنتج (التعيين) <span className="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                required
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                placeholder="مثال: آيفون 15 برو ماكس 256 جيجا أو شاحن أنكر 20 واط"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                            {errors.name && <div className="text-rose-600 text-xs mt-1 font-semibold">{errors.name}</div>}
                        </div>

                        {/* SKU */}
                        <div>
                            <div className="flex items-center justify-between mb-1.5">
                                <label className="text-xs font-bold text-slate-800">
                                    رمز SKU <span className="text-rose-500">*</span>
                                </label>
                                <button
                                    type="button"
                                    onClick={generateRandomSku}
                                    className="text-xs font-bold text-[#1E6CB6] hover:text-[#15528A] flex items-center gap-1 transition"
                                >
                                    <Sparkles size={13} />
                                    <span>توليد تلقائي</span>
                                </button>
                            </div>
                            <input
                                type="text"
                                required
                                value={data.sku}
                                onChange={(e) => setData('sku', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs text-[#1E6CB6] font-mono font-bold focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                            {errors.sku && <div className="text-rose-600 text-xs mt-1 font-semibold">{errors.sku}</div>}
                        </div>

                        {/* Barcode */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">الباركود الدولي</label>
                            <input
                                type="text"
                                value={data.barcode}
                                onChange={(e) => setData('barcode', e.target.value)}
                                placeholder="امسح الباركود أو أدخله يدوياً"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs font-mono font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        {/* Barcode Type */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">نوع الباركود</label>
                            <select
                                value={data.barcode_type}
                                onChange={(e) => setData('barcode_type', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            >
                                {barcodeTypes.length > 0 ? (
                                    barcodeTypes.map((bt) => (
                                        <option key={bt.id} value={bt.id}>{bt.name}</option>
                                    ))
                                ) : (
                                    <>
                                        <option value="C128">Code 128 (C128)</option>
                                        <option value="C39">Code 39 (C39)</option>
                                        <option value="EAN13">EAN-13</option>
                                        <option value="EAN8">EAN-8</option>
                                        <option value="UPCA">UPC-A</option>
                                        <option value="UPCE">UPC-E</option>
                                    </>
                                )}
                            </select>
                        </div>

                        {/* egscode (ZATCA / e-Invoice) */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">
                                كود السلعة الضريبي (egscode / ZATCA)
                            </label>
                            <input
                                type="text"
                                value={data.egscode}
                                onChange={(e) => setData('egscode', e.target.value)}
                                placeholder="مثال: EG-123456789-ITEM"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs font-mono text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        {/* Item No */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">رقم الصنف (item no)</label>
                            <input
                                type="text"
                                value={data.item_no}
                                onChange={(e) => setData('item_no', e.target.value)}
                                placeholder="رقم مرجعي إضافي للصنف"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs font-mono text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        {/* Supplier Product Code */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">كود المورد</label>
                            <input
                                type="text"
                                value={data.supplier_product_code}
                                onChange={(e) => setData('supplier_product_code', e.target.value)}
                                placeholder="رمز الصنف لدى المورد الأصلي"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs font-mono text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        {/* Category */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">الصنف (التصنيف)</label>
                            <select
                                value={data.category_id}
                                onChange={(e) => {
                                    setData((prev) => ({
                                        ...prev,
                                        category_id: e.target.value,
                                        sub_category_id: '',
                                    }));
                                }}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            >
                                <option value="">اختر الصنف...</option>
                                {mainCategories.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name}</option>
                                ))}
                            </select>
                        </div>

                        {/* Sub Category */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">الصنف الفرعي</label>
                            <select
                                value={data.sub_category_id}
                                onChange={(e) => setData('sub_category_id', e.target.value)}
                                disabled={subCategories.length === 0}
                                className={`w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition ${
                                    subCategories.length === 0 ? 'opacity-50 cursor-not-allowed' : ''
                                }`}
                            >
                                <option value="">
                                    {subCategories.length === 0 ? 'لا توجد تصنيفات فرعية' : 'اختر الصنف الفرعي...'}
                                </option>
                                {subCategories.map((sc) => (
                                    <option key={sc.id} value={sc.id}>{sc.name}</option>
                                ))}
                            </select>
                        </div>

                        {/* Brand */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">العلامة التجارية (الماركة)</label>
                            <select
                                value={data.brand_id}
                                onChange={(e) => setData('brand_id', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            >
                                <option value="">اختر العلامة...</option>
                                {brands.map((b) => (
                                    <option key={b.id} value={b.id}>{b.name}</option>
                                ))}
                            </select>
                        </div>

                        {/* Base Unit */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">
                                الوحدة الأساسية <span className="text-rose-500">*</span>
                            </label>
                            <select
                                required
                                value={data.unit_id}
                                onChange={(e) => setData('unit_id', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            >
                                {units.map((u) => (
                                    <option key={u.id} value={u.id}>{u.name} ({u.symbol || u.name})</option>
                                ))}
                            </select>
                        </div>

                        {/* Warranty */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">الضمان</label>
                            <select
                                value={data.warranty_id}
                                onChange={(e) => setData('warranty_id', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            >
                                <option value="">بدون ضمان</option>
                                {warranties.map((w) => (
                                    <option key={w.id} value={w.id}>{w.name} ({w.duration_months} شهر)</option>
                                ))}
                            </select>
                        </div>

                        {/* Weight */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">الوزن (كجم)</label>
                            <input
                                type="number"
                                step="0.0001"
                                min="0"
                                value={data.weight}
                                onChange={(e) => setData('weight', e.target.value)}
                                placeholder="0.00"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs font-mono text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        {/* Preparation Time */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">وقت التحضير (بالدقائق)</label>
                            <input
                                type="number"
                                min="0"
                                value={data.preparation_time_in_minutes}
                                onChange={(e) => setData('preparation_time_in_minutes', e.target.value)}
                                placeholder="مثال: 15"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs font-mono text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        {/* Image */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">صورة المنتج</label>
                            <input
                                type="file"
                                accept="image/*"
                                onChange={(e) => setData('image', e.target.files[0])}
                                className="w-full text-xs text-slate-600 file:mr-0 file:ml-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer"
                            />
                        </div>

                        {/* Brochure */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">كتيب المنتج (Brochure / PDF)</label>
                            <input
                                type="file"
                                accept=".pdf,.doc,.docx,.zip,.png,.jpg"
                                onChange={(e) => setData('brochure', e.target.files[0])}
                                className="w-full text-xs text-slate-600 file:mr-0 file:ml-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer"
                            />
                        </div>
                    </div>

                    {/* Description */}
                    <div>
                        <label className="block text-xs font-bold text-slate-800 mb-1.5">وصف المنتج ومواصفاته</label>
                        <textarea
                            rows={2}
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            placeholder="وصف تفصيلي أو ملاحظات إضافية عن المنتج..."
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        />
                    </div>
                </div>

                {/* 2. Type & Tracking Mode Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-5">
                    <h3 className="text-sm font-bold text-slate-800 border-b border-slate-100 pb-3 flex items-center gap-2">
                        <div className="w-2.5 h-2.5 rounded-full bg-cyan-600"></div>
                        <span>2. نوع المنتج ونظام تتبع المخزون</span>
                    </h3>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                        {/* Product Type */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-2">نوع المنتج</label>
                            <div className="grid grid-cols-3 gap-3">
                                {[
                                    { id: 'single', title: 'منتج فردي (Single)', desc: 'صنف عادي بدون ألوان/مقاسات' },
                                    { id: 'variable', title: 'متغير (Variable)', desc: 'له عدة تباينات أو مواصفات' },
                                    { id: 'service', title: 'خدمة (Service)', desc: 'غير ملموسة ولا تُخزن' },
                                ].map((t) => (
                                    <div
                                        key={t.id}
                                        onClick={() => {
                                            setData((prev) => ({
                                                ...prev,
                                                type: t.id,
                                                tracking_type: t.id === 'service' ? 'none' : prev.tracking_type,
                                            }));
                                        }}
                                        className={`p-3.5 rounded-xl border cursor-pointer transition flex flex-col justify-between ${
                                            data.type === t.id
                                                ? 'bg-blue-50/70 border-2 border-[#1E6CB6] text-[#1E6CB6] shadow-xs'
                                                : 'bg-slate-50 border-slate-200 text-slate-700 hover:border-slate-300'
                                        }`}
                                    >
                                        <span className="font-bold text-xs text-slate-800">{t.title}</span>
                                        <span className="text-[11px] text-slate-500 mt-1">{t.desc}</span>
                                    </div>
                                ))}
                            </div>
                        </div>

                        {/* Tracking Type */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-2">طريقة تتبع المخزون والأجهزة</label>
                            <div className="grid grid-cols-2 gap-3">
                                <div
                                    onClick={() => setData('tracking_type', 'none')}
                                    className={`p-3.5 rounded-xl border cursor-pointer transition ${
                                        data.tracking_type === 'none'
                                            ? 'bg-blue-50/70 border-2 border-[#1E6CB6] text-[#1E6CB6] shadow-xs'
                                            : 'bg-slate-50 border-slate-200 text-slate-700 hover:border-slate-300'
                                    }`}
                                >
                                    <div className="flex items-center gap-2 mb-1">
                                        <Layers size={16} className="text-[#1E6CB6]" />
                                        <span className="font-bold text-xs text-slate-800">بدون تتبع (كمية فقط)</span>
                                    </div>
                                    <p className="text-[11px] text-slate-500">
                                        المنتجات السائبة، الإكسسوارات، والقطع الصغيرة.
                                    </p>
                                </div>

                                <div
                                    onClick={() => {
                                        if (data.type !== 'service') {
                                            setData('tracking_type', 'serial');
                                        }
                                    }}
                                    className={`p-3.5 rounded-xl border cursor-pointer transition ${
                                        data.type === 'service'
                                            ? 'opacity-40 cursor-not-allowed bg-slate-100 border-slate-200'
                                            : data.tracking_type === 'serial'
                                            ? 'bg-cyan-50/70 border-2 border-cyan-600 text-cyan-800 shadow-xs'
                                            : 'bg-slate-50 border-slate-200 text-slate-700 hover:border-slate-300'
                                    }`}
                                >
                                    <div className="flex items-center gap-2 mb-1">
                                        <Smartphone size={16} className="text-cyan-600" />
                                        <span className="font-bold text-xs text-slate-800">تتبع بالسيريال / IMEI</span>
                                    </div>
                                    <p className="text-[11px] text-slate-500">
                                        الأجهزة الذكية والشاشات حيث لكل جهاز رقم IMEI مستقل.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {/* 3. Pricing, Margins, & Taxes Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-5">
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <h3 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <div className="w-2.5 h-2.5 rounded-full bg-emerald-600"></div>
                            <span>3. التسعير، الهامش، ونظام الضريبة</span>
                        </h3>

                        {/* Tax Type Switch (Inclusive vs Exclusive) */}
                        <div className="flex items-center gap-1.5 bg-slate-100 p-1 rounded-xl border border-slate-200">
                            <button
                                type="button"
                                onClick={() => setData('tax_type', 'exclusive')}
                                className={`px-3 py-1 rounded-lg text-xs font-bold transition ${
                                    data.tax_type === 'exclusive'
                                        ? 'bg-[#1E6CB6] text-white shadow-2xs'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                باستثناء الضريبة (Exclusive)
                            </button>
                            <button
                                type="button"
                                onClick={() => setData('tax_type', 'inclusive')}
                                className={`px-3 py-1 rounded-lg text-xs font-bold transition ${
                                    data.tax_type === 'inclusive'
                                        ? 'bg-[#1E6CB6] text-white shadow-2xs'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                شامل الضريبة (Inclusive)
                            </button>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        {/* Cost Price */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">
                                سعر الشراء (التكلفة) <span className="text-rose-500">*</span>
                            </label>
                            <div className="relative">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    required
                                    value={data.cost_price}
                                    onChange={(e) => handleCostChange(e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-3 pl-12 py-2 text-xs font-mono font-bold text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                                <span className="absolute left-3 top-2 text-xs font-bold text-slate-400">ر.س</span>
                            </div>
                            <div className="text-[11px] text-slate-500 mt-1 flex justify-between font-medium">
                                <span>غير شامل: {costExclusive}</span>
                                <span>شامل: {costInclusive}</span>
                            </div>
                        </div>

                        {/* Margin % */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">x الهامش (%)</label>
                            <div className="relative">
                                <input
                                    type="number"
                                    step="0.1"
                                    value={marginPercent}
                                    onChange={(e) => handleMarginChange(e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-3 pl-8 py-2 text-xs font-mono font-bold text-[#1E6CB6] focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                                <span className="absolute left-3 top-2 text-xs font-bold text-slate-400">%</span>
                            </div>
                            <div className="text-[11px] text-slate-500 mt-1">نسبة هامش الربح المحتسبة</div>
                        </div>

                        {/* Selling Price */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">
                                سعر البيع الافتراضي <span className="text-rose-500">*</span>
                            </label>
                            <div className="relative">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    required
                                    value={data.selling_price}
                                    onChange={(e) => handleSellingPriceChange(e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-3 pl-12 py-2 text-xs text-emerald-700 font-bold font-mono focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                                <span className="absolute left-3 top-2 text-xs font-bold text-slate-400">ر.س</span>
                            </div>
                            <div className="text-[11px] text-slate-500 mt-1 flex justify-between font-medium">
                                <span>غير شامل: {sellingExclusive}</span>
                                <span>شامل: {sellingInclusive}</span>
                            </div>
                        </div>

                        {/* Min Selling Price */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">أقل سعر بيع مسموح</label>
                            <div className="relative">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    value={data.min_selling_price}
                                    onChange={(e) => setData('min_selling_price', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-3 pl-12 py-2 text-xs text-slate-800 font-mono focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                                <span className="absolute left-3 top-2 text-xs font-bold text-slate-400">ر.س</span>
                            </div>
                        </div>

                        {/* Tax */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">الضريبة المطبقة</label>
                            <select
                                value={data.tax_id}
                                onChange={(e) => setData('tax_id', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            >
                                <option value="">بدون ضريبة</option>
                                {taxes.map((t) => (
                                    <option key={t.id} value={t.id}>{t.name} ({Number(t.rate)}%)</option>
                                ))}
                            </select>
                        </div>
                    </div>

                    {/* Selling Price Groups */}
                    {sellingPriceGroups && sellingPriceGroups.length > 0 && (
                        <div className="pt-4 border-t border-slate-100">
                            <h4 className="text-xs font-bold text-slate-700 mb-3">أسعار مجموعات البيع المخصصة (اختياري)</h4>
                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                {sellingPriceGroups.map((spg) => {
                                    const curr = data.price_group_prices.find((p) => p.selling_price_group_id === spg.id);
                                    return (
                                        <div key={spg.id} className="p-3 rounded-xl bg-slate-50 border border-slate-200">
                                            <label className="block text-xs font-bold text-slate-700 mb-1">{spg.name}</label>
                                            <div className="relative">
                                                <input
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    value={curr?.price || ''}
                                                    onChange={(e) => handlePriceGroupChange(spg.id, e.target.value)}
                                                    placeholder="السعر الخاص بالمجموعة"
                                                    className="w-full bg-white border border-slate-200 rounded-lg pr-3 pl-12 py-1.5 text-xs text-slate-800 font-mono focus:outline-none focus:border-[#1E6CB6]"
                                                />
                                                <span className="absolute left-3 top-1.5 text-xs font-bold text-slate-400">ر.س</span>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </div>
                    )}
                </div>

                {/* 4. Rack Locations (تفاصيل الرف لكل مخزن) */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
                    <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div className="flex items-center gap-2">
                            <div className="w-2.5 h-2.5 rounded-full bg-indigo-600"></div>
                            <h3 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                                <MapPin size={16} className="text-indigo-600" />
                                <span>4. تفاصيل الرف والموقع في المستودعات (Rack Details)</span>
                            </h3>
                        </div>
                        <button
                            type="button"
                            onClick={() => setShowRackLocations(!showRackLocations)}
                            className="text-slate-500 hover:text-slate-800 text-xs flex items-center gap-1 font-bold"
                        >
                            <span>{showRackLocations ? 'طي القسم' : 'عرض المخازن'}</span>
                            {showRackLocations ? <ChevronUp size={15} /> : <ChevronDown size={15} />}
                        </button>
                    </div>

                    {showRackLocations && (
                        <div>
                            <p className="text-xs text-slate-500 mb-4">
                                حدد مكان الرف والممر المخصص لهذا المنتج في المستودعات لتسهيل عمليات الجرد والصرف.
                            </p>

                            {data.rack_locations.length === 0 ? (
                                <div className="p-4 text-center text-slate-400 bg-slate-50 rounded-xl border border-slate-200 text-xs font-bold">
                                    لا توجد مستودعات متاحة لتحديد الرف.
                                </div>
                            ) : (
                                <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                                    {data.rack_locations.map((rl) => (
                                        <div key={rl.warehouse_id} className="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                                            <div className="text-xs font-bold text-slate-800 truncate flex items-center gap-1.5">
                                                <MapPin size={13} className="text-indigo-600 shrink-0" />
                                                <span>{rl.warehouse_name}</span>
                                            </div>
                                            <input
                                                type="text"
                                                value={rl.rack_location}
                                                onChange={(e) => handleRackChange(rl.warehouse_id, e.target.value)}
                                                placeholder="مثال: رَف A-12 أو ممر 3"
                                                className="w-full bg-white border border-slate-200 rounded-lg px-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-indigo-600"
                                            />
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    )}
                </div>

                {/* 5. Variations (Variable Products Only) */}
                {data.type === 'variable' && (
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div>
                                <h3 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                                    <div className="w-2.5 h-2.5 rounded-full bg-amber-500"></div>
                                    <span>5. تباينات ومواصفات المنتج (Variations)</span>
                                </h3>
                                <p className="text-xs text-slate-500 mt-0.5">حدد تباينات المنتج كالألوان والمقاسات وسعات التخزين</p>
                            </div>

                            <button
                                type="button"
                                onClick={addVariationRow}
                                className="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-2xs transition"
                            >
                                <Plus size={15} />
                                <span>إضافة تباين</span>
                            </button>
                        </div>

                        {data.variations.length === 0 ? (
                            <div className="p-8 text-center text-slate-400 bg-slate-50 rounded-xl border border-dashed border-slate-200 text-xs font-bold">
                                لم تقم بإضافة أي تباين بعد. انقر على زر "إضافة تباين" لتعريف الخيارات.
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-right text-xs">
                                    <thead className="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                                        <tr>
                                            <th className="py-2.5 px-3">اسم التباين</th>
                                            <th className="py-2.5 px-3">رمز SKU</th>
                                            <th className="py-2.5 px-3">الباركود</th>
                                            <th className="py-2.5 px-3">سعر الشراء</th>
                                            <th className="py-2.5 px-3">سعر البيع</th>
                                            <th className="py-2.5 px-3 text-left w-12">حذف</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {data.variations.map((v, idx) => (
                                            <tr key={idx} className="hover:bg-slate-50/70">
                                                <td className="py-2 px-3">
                                                    <input
                                                        type="text"
                                                        required
                                                        value={v.name}
                                                        onChange={(e) => handleVariationChange(idx, 'name', e.target.value)}
                                                        className="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs text-slate-800"
                                                    />
                                                </td>
                                                <td className="py-2 px-3">
                                                    <input
                                                        type="text"
                                                        required
                                                        value={v.sku}
                                                        onChange={(e) => handleVariationChange(idx, 'sku', e.target.value)}
                                                        className="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs text-[#1E6CB6] font-mono font-bold"
                                                    />
                                                </td>
                                                <td className="py-2 px-3">
                                                    <input
                                                        type="text"
                                                        value={v.barcode}
                                                        onChange={(e) => handleVariationChange(idx, 'barcode', e.target.value)}
                                                        className="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs text-slate-800 font-mono"
                                                    />
                                                </td>
                                                <td className="py-2 px-3">
                                                    <input
                                                        type="number"
                                                        step="0.01"
                                                        value={v.cost_price}
                                                        onChange={(e) => handleVariationChange(idx, 'cost_price', e.target.value)}
                                                        className="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs text-slate-800 font-mono"
                                                    />
                                                </td>
                                                <td className="py-2 px-3">
                                                    <input
                                                        type="number"
                                                        step="0.01"
                                                        value={v.selling_price}
                                                        onChange={(e) => handleVariationChange(idx, 'selling_price', e.target.value)}
                                                        className="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs text-emerald-700 font-bold font-mono"
                                                    />
                                                </td>
                                                <td className="py-2 px-3 text-left">
                                                    <button
                                                        type="button"
                                                        onClick={() => removeVariationRow(idx)}
                                                        className="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg transition"
                                                    >
                                                        <Trash2 size={15} />
                                                    </button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                        {errors.variations && <div className="text-rose-600 text-xs font-semibold">{errors.variations}</div>}
                    </div>
                )}

                {/* 6. Inventory & Reorder Level */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
                    <h3 className="text-sm font-bold text-slate-800 border-b border-slate-100 pb-3 flex items-center gap-2">
                        <div className="w-2.5 h-2.5 rounded-full bg-purple-600"></div>
                        <span>6. إدارة تنبيهات المخزون</span>
                    </h3>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">حد تنبيه انخفاض الكمية (Reorder Level)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                value={data.reorder_level}
                                onChange={(e) => setData('reorder_level', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs font-mono text-slate-800 focus:bg-white focus:outline-none focus:border-purple-600 transition"
                            />
                            <p className="text-[11px] text-slate-500 mt-1">
                                سيظهر تنبيه انخفاض المخزون في التقارير إذا وصل رصيد المنتج إلى هذا الحد أو أقل.
                            </p>
                        </div>
                    </div>
                </div>

                {/* 7. Advanced Accounting Routing (Collapsible) */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs">
                    <button
                        type="button"
                        onClick={() => setShowAdvancedAccounts(!showAdvancedAccounts)}
                        className="w-full flex items-center justify-between text-left text-slate-800 font-bold"
                    >
                        <div className="flex items-center gap-2">
                            <div className="w-2.5 h-2.5 rounded-full bg-slate-400"></div>
                            <span className="text-sm font-bold">7. حسابات التوجيه المحاسبي (متقدم)</span>
                            <span className="text-xs font-normal text-slate-500 mr-2">(4100 إيرادات، 5100 تكلفة، 1140 مخزون افتراضياً)</span>
                        </div>
                        {showAdvancedAccounts ? <ChevronUp size={18} /> : <ChevronDown size={18} />}
                    </button>

                    {showAdvancedAccounts && (
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-4 pt-4 mt-4 border-t border-slate-100">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1.5">حساب الإيراد (Sales Revenue)</label>
                                <input
                                    type="text"
                                    disabled
                                    value={accounts?.income ? `${accounts.income.code} - ${accounts.income.name}` : '4100 - إيرادات المبيعات'}
                                    className="w-full bg-slate-100 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-600 cursor-not-allowed font-medium"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1.5">حساب التكلفة (COGS)</label>
                                <input
                                    type="text"
                                    disabled
                                    value={accounts?.cogs ? `${accounts.cogs.code} - ${accounts.cogs.name}` : '5100 - تكلفة البضاعة المباعة'}
                                    className="w-full bg-slate-100 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-600 cursor-not-allowed font-medium"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1.5">حساب أصل المخزون (Inventory)</label>
                                <input
                                    type="text"
                                    disabled
                                    value={accounts?.inventory ? `${accounts.inventory.code} - ${accounts.inventory.name}` : '1140 - المخزون'}
                                    className="w-full bg-slate-100 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-600 cursor-not-allowed font-medium"
                                />
                            </div>
                        </div>
                    )}
                </div>

                {/* Form Action Buttons */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-5 shadow-2xs flex flex-col sm:flex-row items-center justify-between gap-3">
                    <Link
                        href="/products"
                        className="w-full sm:w-auto px-6 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs text-center transition border border-slate-300 shadow-2xs"
                    >
                        إلغاء
                    </Link>

                    <div className="flex items-center gap-2.5 w-full sm:w-auto flex-wrap justify-end">
                        <button
                            type="button"
                            disabled={processing}
                            onClick={() => submitWithAction('save_and_add_another')}
                            className="w-full sm:w-auto px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs transition border border-slate-200"
                        >
                            حفظ وإضافة آخر
                        </button>

                        <button
                            type="button"
                            disabled={processing}
                            onClick={() => submitWithAction('save_and_opening_stock')}
                            className="w-full sm:w-auto px-4 py-2 rounded-xl bg-[#1E6CB6] hover:bg-[#15528A] text-white font-bold text-xs shadow-2xs transition"
                        >
                            حفظ وأضف مخزون الافتتاح
                        </button>

                        <button
                            type="submit"
                            disabled={processing}
                            onClick={() => submitWithAction('save')}
                            className="w-full sm:w-auto px-6 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs shadow-sm hover:shadow transition"
                        >
                            {processing ? 'جارِ الحفظ...' : 'حفظ المنتج'}
                        </button>
                    </div>
                </div>
            </form>
        </AppLayout>
    );
}
