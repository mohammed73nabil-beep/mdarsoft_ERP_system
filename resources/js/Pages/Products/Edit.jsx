import React, { useState } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import {
    Package,
    ArrowRight,
    Plus,
    Trash2,
    Layers,
    Smartphone,
    Info,
    ChevronDown,
    ChevronUp,
    AlertTriangle,
    Lock,
    MapPin,
    Sparkles,
    FileText,
    FileUp,
    CheckCircle2,
    Save,
    Tag,
    DollarSign,
    Box
} from 'lucide-react';

export default function Edit({
    product,
    hasMovements,
    categories = [],
    brands = [],
    units = [],
    warranties = [],
    taxes = [],
    sellingPriceGroups = [],
    accounts = {},
    warehouses = [],
    barcodeTypes = []
}) {
    const cost = parseFloat(product.cost_price) || 0;
    const selling = parseFloat(product.selling_price) || 0;
    const initialMargin = cost > 0 ? (((selling - cost) / cost) * 100).toFixed(2) : '25.00';

    const [marginPercent, setMarginPercent] = useState(initialMargin);
    const [showRackLocations, setShowRackLocations] = useState(true);

    const { data, setData, processing, errors } = useForm({
        name: product.name || '',
        sku: product.sku || '',
        barcode: product.barcode || '',
        barcode_type: product.barcode_type || 'C128',
        egscode: product.egscode || '',
        item_no: product.item_no || '',
        supplier_product_code: product.supplier_product_code || '',
        category_id: product.category_id || '',
        sub_category_id: product.sub_category_id || '',
        brand_id: product.brand_id || '',
        unit_id: product.unit_id || '',
        purchase_unit_id: product.purchase_unit_id || '',
        warranty_id: product.warranty_id || '',
        type: product.type || 'single',
        tracking_type: product.tracking_type || 'none',
        cost_price: parseFloat(product.cost_price).toFixed(2),
        selling_price: parseFloat(product.selling_price).toFixed(2),
        min_selling_price: parseFloat(product.min_selling_price || 0).toFixed(2),
        reorder_level: parseFloat(product.reorder_level || 0).toFixed(2),
        tax_id: product.tax_id || '',
        tax_type: product.tax_type || 'exclusive',
        weight: product.weight || '',
        preparation_time_in_minutes: product.preparation_time_in_minutes || '',
        income_account_id: product.income_account_id || '',
        cogs_account_id: product.cogs_account_id || '',
        inventory_account_id: product.inventory_account_id || '',
        description: product.description || '',
        image: null,
        brochure: null,
        is_active: Boolean(product.is_active),
        variations: (product.variations || []).map((v) => ({
            id: v.id,
            name: v.name,
            sku: v.sku,
            barcode: v.barcode || '',
            cost_price: parseFloat(v.cost_price || 0).toFixed(2),
            selling_price: parseFloat(v.selling_price || 0).toFixed(2),
        })),
        price_group_prices: (sellingPriceGroups || []).map((spg) => {
            const found = (product.price_group_prices || []).find((p) => p.selling_price_group_id === spg.id);
            return {
                selling_price_group_id: spg.id,
                price: found ? parseFloat(found.price).toFixed(2) : '0.00',
            };
        }),
        rack_locations: (warehouses || []).map((w) => {
            const found = (product.rack_locations || []).find((r) => r.warehouse_id === w.id);
            return {
                warehouse_id: w.id,
                warehouse_name: w.name,
                rack_location: found ? found.rack_location : '',
            };
        }),
    });

    const mainCategories = categories.filter((c) => !c.parent_id);
    const subCategories = categories.filter(
        (c) => c.parent_id && String(c.parent_id) === String(data.category_id)
    );

    const selectedTax = taxes.find((t) => String(t.id) === String(data.tax_id));
    const taxRate = selectedTax ? parseFloat(selectedTax.rate) || 0 : 0;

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

    const handleCostChange = (val) => {
        setData('cost_price', val);
        const c = parseFloat(val) || 0;
        const m = parseFloat(marginPercent) || 0;
        const calculatedSelling = c + (c * (m / 100));
        setData((prev) => ({
            ...prev,
            cost_price: val,
            selling_price: calculatedSelling.toFixed(2),
        }));
    };

    const handleMarginChange = (val) => {
        setMarginPercent(val);
        const c = parseFloat(data.cost_price) || 0;
        const m = parseFloat(val) || 0;
        const calculatedSelling = c + (c * (m / 100));
        setData('selling_price', calculatedSelling.toFixed(2));
    };

    const handleSellingPriceChange = (val) => {
        setData('selling_price', val);
        const c = parseFloat(data.cost_price) || 0;
        const s = parseFloat(val) || 0;
        if (c > 0) {
            const calculatedMargin = ((s - c) / c) * 100;
            setMarginPercent(calculatedMargin.toFixed(2));
        }
    };

    const generateRandomSku = () => {
        const rand = Math.floor(100000 + Math.random() * 900000);
        setData('sku', `PRD-${rand}`);
    };

    const addVariationRow = () => {
        const nextIdx = data.variations.length + 1;
        setData('variations', [
            ...data.variations,
            {
                id: null,
                name: `تباين ${nextIdx}`,
                sku: `${data.sku || 'PRD'}-V${nextIdx}`,
                barcode: '',
                cost_price: data.cost_price,
                selling_price: data.selling_price,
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

    const handleSubmit = (e) => {
        e.preventDefault();
        router.post(`/products/${product.id}`, {
            _method: 'put',
            ...data,
        }, {
            preserveScroll: true,
        });
    };

    return (
        <AppLayout title={`تعديل المنتج: ${product.name}`}>
            <Head title={`تعديل: ${product.name}`} />

            {/* Header & Breadcrumb */}
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                        <Link href="/products" className="hover:text-[#1E6CB6] transition">دليل المنتجات</Link>
                        <span>/</span>
                        <span className="text-slate-800 font-bold">تعديل المنتج</span>
                    </div>
                    <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                        <Package className="text-[#1E6CB6]" size={22} />
                        <span>تعديل بطاقة المنتج: {product.name}</span>
                    </h2>
                </div>

                <div className="flex items-center gap-2.5">
                    <Link
                        href={`/products/${product.id}`}
                        className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition"
                    >
                        <span>عرض البطاقة</span>
                    </Link>
                    <Link
                        href="/products"
                        className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition"
                    >
                        <ArrowRight size={15} />
                        <span>العودة للقائمة</span>
                    </Link>
                </div>
            </div>

            <form onSubmit={handleSubmit} className="space-y-6">
                {/* 1. Basic Info Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-5">
                    <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h3 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <div className="w-2.5 h-2.5 rounded-full bg-[#1E6CB6]"></div>
                            <span>1. البيانات الأساسية والتعريفية للمنتج</span>
                        </h3>

                        {/* Active toggle */}
                        <label className="inline-flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                checked={data.is_active}
                                onChange={(e) => setData('is_active', e.target.checked)}
                                className="sr-only peer"
                            />
                            <div className="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-600"></div>
                            <span className="text-xs font-bold text-slate-700">
                                {data.is_active ? 'المنتج مفعّل' : 'المنتج معطل'}
                            </span>
                        </label>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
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

                        {/* Egscode */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">
                                كود الفاتورة الإلكترونية (egscode / ZATCA)
                            </label>
                            <input
                                type="text"
                                value={data.egscode}
                                onChange={(e) => setData('egscode', e.target.value)}
                                placeholder="مثال: EG-123456789-ITEM"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs font-mono font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        {/* Item No */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">رقم الصنف (Item No)</label>
                            <input
                                type="text"
                                value={data.item_no}
                                onChange={(e) => setData('item_no', e.target.value)}
                                placeholder="الرقم الداخلي للصنف"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs font-mono font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        {/* Supplier Product Code */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">كود المورد الأصلي</label>
                            <input
                                type="text"
                                value={data.supplier_product_code}
                                onChange={(e) => setData('supplier_product_code', e.target.value)}
                                placeholder="كود المنتج لدى المورد"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs font-mono font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        {/* Category */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">التصنيف الأساسي</label>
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
                                <option value="">اختر التصنيف...</option>
                                {mainCategories.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name}</option>
                                ))}
                            </select>
                        </div>

                        {/* Sub Category */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">التصنيف الفرعي</label>
                            <select
                                value={data.sub_category_id}
                                onChange={(e) => setData('sub_category_id', e.target.value)}
                                disabled={subCategories.length === 0}
                                className={`w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition ${
                                    subCategories.length === 0 ? 'opacity-50 cursor-not-allowed' : ''
                                }`}
                            >
                                <option value="">
                                    {subCategories.length === 0 ? 'لا توجد تصنيفات فرعية' : 'اختر التصنيف الفرعي...'}
                                </option>
                                {subCategories.map((sc) => (
                                    <option key={sc.id} value={sc.id}>{sc.name}</option>
                                ))}
                            </select>
                        </div>

                        {/* Brand */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">العلامة التجارية</label>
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

                        {/* Primary Unit */}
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
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">فترة الضمان</label>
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
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs font-mono font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        {/* Prep time */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">وقت التحضير (بالدقائق)</label>
                            <input
                                type="number"
                                min="0"
                                value={data.preparation_time_in_minutes}
                                onChange={(e) => setData('preparation_time_in_minutes', e.target.value)}
                                placeholder="15"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs font-mono font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        {/* Image upload */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">تحديث صورة المنتج</label>
                            <input
                                type="file"
                                accept="image/*"
                                onChange={(e) => setData('image', e.target.files[0])}
                                className="w-full text-xs text-slate-600 file:mr-0 file:ml-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer"
                            />
                            {product.image && (
                                <div className="mt-1 text-xs text-slate-500 flex items-center gap-1.5">
                                    <span>الصورة الحالية:</span>
                                    <a href={product.image} target="_blank" rel="noreferrer" className="text-[#1E6CB6] font-bold hover:underline">
                                        عرض الصورة
                                    </a>
                                </div>
                            )}
                        </div>

                        {/* Brochure upload */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">تحديث كتيب المنتج (PDF)</label>
                            <input
                                type="file"
                                accept=".pdf,.doc,.docx,.zip,.png,.jpg"
                                onChange={(e) => setData('brochure', e.target.files[0])}
                                className="w-full text-xs text-slate-600 file:mr-0 file:ml-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer"
                            />
                            {product.brochure && (
                                <div className="mt-1 text-xs text-slate-500 flex items-center gap-1.5">
                                    <span>الكتيب الحالي:</span>
                                    <a href={product.brochure} target="_blank" rel="noreferrer" className="text-teal-600 font-bold hover:underline">
                                        تحميل الكتيب
                                    </a>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Description */}
                    <div>
                        <label className="block text-xs font-bold text-slate-800 mb-1.5">الوصف والملاحظات الإضافية</label>
                        <textarea
                            rows={2}
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            placeholder="أدخل أي ملاحظات فنية أو تفاصيل إضافية عن الصنف..."
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        />
                    </div>
                </div>

                {/* 2. Type & Tracking Mode */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
                    <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h3 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <div className="w-2.5 h-2.5 rounded-full bg-cyan-600"></div>
                            <span>2. نوع المنتج ونظام التتبع المخزني</span>
                        </h3>
                        {hasMovements && (
                            <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold">
                                <Lock size={12} />
                                <span>مقفل لحماية قيود المخزون</span>
                            </span>
                        )}
                    </div>

                    {hasMovements && (
                        <div className="p-3 rounded-xl bg-amber-50/80 border border-amber-200 flex items-center gap-2.5 text-xs text-amber-900 font-medium">
                            <AlertTriangle size={16} className="text-amber-600 shrink-0" />
                            <span>
                                لا يمكن تعديل نوع التتبع (سيريال / كمية) لهذا المنتج نظراً لوجود قيود وحركات مخزنية وفواتير سابقة مسجلة عليه.
                            </span>
                        </div>
                    )}

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div className="p-4 rounded-xl border border-slate-200 bg-slate-50/50 flex items-center gap-3">
                            {product.tracking_type === 'serial' ? (
                                <>
                                    <div className="w-10 h-10 rounded-xl bg-cyan-100 flex items-center justify-center text-cyan-700 shrink-0">
                                        <Smartphone size={20} />
                                    </div>
                                    <div>
                                        <div className="font-bold text-slate-900 text-xs">متتبع بالأرقام التسلسلية (Serial / IMEI)</div>
                                        <div className="text-slate-600 text-xs">يتم تسجيل ومطابقة كل جهاز برقمه التسلسلي الفريد.</div>
                                    </div>
                                </>
                            ) : (
                                <>
                                    <div className="w-10 h-10 rounded-xl bg-blue-100 flex items-center justify-center text-[#1E6CB6] shrink-0">
                                        <Layers size={20} />
                                    </div>
                                    <div>
                                        <div className="font-bold text-slate-900 text-xs">متتبع بالكمية الإجمالية فقط (None)</div>
                                        <div className="text-slate-600 text-xs">تتبع الأرصدة والكميات والمتوسط المرجح آلياً.</div>
                                    </div>
                                </>
                            )}
                        </div>

                        <div className="p-4 rounded-xl border border-slate-200 bg-slate-50/50 flex items-center gap-3">
                            <div className="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center text-slate-700 shrink-0">
                                <Box size={20} />
                            </div>
                            <div>
                                <div className="font-bold text-slate-900 text-xs">نوع المنتج الحسابي</div>
                                <div className="text-slate-600 text-xs font-semibold">
                                    {product.type === 'single' && 'منتج فردي عادي (Single)'}
                                    {product.type === 'variable' && 'منتج متعدد المواصفات والتباينات (Variable)'}
                                    {product.type === 'service' && 'خدمة غير مخزنية (Service)'}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {/* 3. Pricing & Tax */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-5">
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <h3 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <div className="w-2.5 h-2.5 rounded-full bg-emerald-600"></div>
                            <span>3. التسعير، الهوامش ونظام الضريبة</span>
                        </h3>

                        {/* Exclusive / Inclusive Toggle */}
                        <div className="flex items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200">
                            <button
                                type="button"
                                onClick={() => setData('tax_type', 'exclusive')}
                                className={`px-3 py-1.5 rounded-lg text-xs font-bold transition ${
                                    data.tax_type === 'exclusive'
                                        ? 'bg-[#1E6CB6] text-white shadow-xs'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                باستثناء الضريبة (Exclusive)
                            </button>
                            <button
                                type="button"
                                onClick={() => setData('tax_type', 'inclusive')}
                                className={`px-3 py-1.5 rounded-lg text-xs font-bold transition ${
                                    data.tax_type === 'inclusive'
                                        ? 'bg-[#1E6CB6] text-white shadow-xs'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                شامل الضريبة (Inclusive)
                            </button>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        {/* Cost */}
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
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-3 pl-10 py-2 text-xs text-slate-900 font-mono font-bold focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                                <span className="absolute left-2.5 top-2 text-xs font-bold text-slate-400">ر.س</span>
                            </div>
                            <div className="text-[11px] text-slate-500 mt-1 flex justify-between font-medium">
                                <span>غير شامل: {costExclusive}</span>
                                <span>شامل: {costInclusive}</span>
                            </div>
                        </div>

                        {/* Margin % */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">الهامش الربحي (%)</label>
                            <div className="relative">
                                <input
                                    type="number"
                                    step="0.1"
                                    value={marginPercent}
                                    onChange={(e) => handleMarginChange(e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-3 pl-8 py-2 text-xs text-[#1E6CB6] font-mono font-bold focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                                <span className="absolute left-2.5 top-2 text-xs font-bold text-slate-400">%</span>
                            </div>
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
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-3 pl-10 py-2 text-xs text-emerald-700 font-mono font-bold focus:bg-white focus:outline-none focus:border-emerald-600 transition"
                                />
                                <span className="absolute left-2.5 top-2 text-xs font-bold text-slate-400">ر.س</span>
                            </div>
                            <div className="text-[11px] text-slate-500 mt-1 flex justify-between font-medium">
                                <span>غير شامل: {sellingExclusive}</span>
                                <span>شامل: {sellingInclusive}</span>
                            </div>
                        </div>

                        {/* Min selling price */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">أقل سعر بيع مسموح</label>
                            <div className="relative">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    value={data.min_selling_price}
                                    onChange={(e) => setData('min_selling_price', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-3 pl-10 py-2 text-xs text-slate-800 font-mono font-bold focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                                <span className="absolute left-2.5 top-2 text-xs font-bold text-slate-400">ر.س</span>
                            </div>
                        </div>

                        {/* Tax */}
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">ضريبة القيمة المضافة</label>
                            <select
                                value={data.tax_id}
                                onChange={(e) => setData('tax_id', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            >
                                <option value="">بدون ضريبة (0%)</option>
                                {taxes.map((t) => (
                                    <option key={t.id} value={t.id}>{t.name} ({Number(t.rate)}%)</option>
                                ))}
                            </select>
                        </div>
                    </div>

                    {/* Selling Price Groups */}
                    {sellingPriceGroups && sellingPriceGroups.length > 0 && (
                        <div className="pt-4 border-t border-slate-100">
                            <h4 className="text-xs font-bold text-slate-800 mb-3 flex items-center gap-1.5">
                                <Tag size={14} className="text-[#1E6CB6]" />
                                <span>أسعار مجموعات وقنوات البيع المخصصة (اختياري)</span>
                            </h4>
                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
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
                                                    className="w-full bg-white border border-slate-200 rounded-lg pr-3 pl-10 py-1.5 text-xs text-slate-900 font-mono font-semibold focus:outline-none focus:border-[#1E6CB6]"
                                                />
                                                <span className="absolute left-2.5 top-1.5 text-xs font-bold text-slate-400">ر.س</span>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </div>
                    )}
                </div>

                {/* 4. Rack Locations */}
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
                            className="text-slate-600 hover:text-slate-900 text-xs flex items-center gap-1 font-bold transition"
                        >
                            <span>{showRackLocations ? 'طي القسم' : 'عرض المستودعات'}</span>
                            {showRackLocations ? <ChevronUp size={15} /> : <ChevronDown size={15} />}
                        </button>
                    </div>

                    {showRackLocations && (
                        <div>
                            <p className="text-xs text-slate-600 mb-4 font-medium">
                                حدد مكان الرف والممر المخصص لهذا المنتج في كل مستودع لتسهيل وسرعة عمليات الجرد والصرف المخزني.
                            </p>

                            {data.rack_locations.length === 0 ? (
                                <div className="p-4 text-center text-slate-500 bg-slate-50 rounded-xl border border-slate-200 text-xs">
                                    لا توجد مستودعات متاحة لتحديد الرف.
                                </div>
                            ) : (
                                <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3.5">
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
                                                placeholder="مثال: رف A-12 أو ممر 3"
                                                className="w-full bg-white border border-slate-200 rounded-lg px-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-indigo-600 transition"
                                            />
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    )}
                </div>

                {/* 5. Variations (for variable product) */}
                {data.type === 'variable' && (
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h3 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                                <div className="w-2.5 h-2.5 rounded-full bg-amber-500"></div>
                                <span>5. تباينات ومواصفات المنتج</span>
                            </h3>

                            <button
                                type="button"
                                onClick={addVariationRow}
                                className="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold text-xs shadow-xs transition"
                            >
                                <Plus size={14} />
                                <span>إضافة تباين جديد</span>
                            </button>
                        </div>

                        <div className="overflow-x-auto border border-slate-200 rounded-xl">
                            <table className="w-full text-right text-xs">
                                <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="py-2.5 px-3">اسم التباين</th>
                                        <th className="py-2.5 px-3">رمز SKU</th>
                                        <th className="py-2.5 px-3">الباركود</th>
                                        <th className="py-2.5 px-3">سعر الشراء (ر.س)</th>
                                        <th className="py-2.5 px-3">سعر البيع (ر.س)</th>
                                        <th className="py-2.5 px-3 text-left w-12">حذف</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 bg-white">
                                    {data.variations.map((v, idx) => (
                                        <tr key={idx} className="hover:bg-slate-50/60">
                                            <td className="py-2 px-3">
                                                <input
                                                    type="text"
                                                    required
                                                    value={v.name}
                                                    onChange={(e) => handleVariationChange(idx, 'name', e.target.value)}
                                                    className="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                                                />
                                            </td>
                                            <td className="py-2 px-3">
                                                <input
                                                    type="text"
                                                    required
                                                    value={v.sku}
                                                    onChange={(e) => handleVariationChange(idx, 'sku', e.target.value)}
                                                    className="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs text-[#1E6CB6] font-mono font-bold focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                                                />
                                            </td>
                                            <td className="py-2 px-3">
                                                <input
                                                    type="text"
                                                    value={v.barcode}
                                                    onChange={(e) => handleVariationChange(idx, 'barcode', e.target.value)}
                                                    className="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs text-slate-800 font-mono focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                                                />
                                            </td>
                                            <td className="py-2 px-3">
                                                <input
                                                    type="number"
                                                    step="0.01"
                                                    value={v.cost_price}
                                                    onChange={(e) => handleVariationChange(idx, 'cost_price', e.target.value)}
                                                    className="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs text-slate-800 font-mono focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                                                />
                                            </td>
                                            <td className="py-2 px-3">
                                                <input
                                                    type="number"
                                                    step="0.01"
                                                    value={v.selling_price}
                                                    onChange={(e) => handleVariationChange(idx, 'selling_price', e.target.value)}
                                                    className="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs text-emerald-700 font-mono font-bold focus:bg-white focus:outline-none focus:border-emerald-600"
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
                    </div>
                )}

                {/* 6. Reorder Alert Level */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs">
                    <h3 className="text-sm font-bold text-slate-800 border-b border-slate-100 pb-3 mb-4 flex items-center gap-2">
                        <div className="w-2.5 h-2.5 rounded-full bg-purple-600"></div>
                        <span>6. حد تنبيه إعادة الطلب وانخفاض المخزون</span>
                    </h3>

                    <div className="w-full sm:w-80">
                        <label className="block text-xs font-bold text-slate-800 mb-1.5">
                            الحد الأدنى للمخزون (حد التنبيه)
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            value={data.reorder_level}
                            onChange={(e) => setData('reorder_level', e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-xs text-slate-900 font-mono font-bold focus:bg-white focus:outline-none focus:border-purple-600 transition"
                        />
                    </div>
                </div>

                {/* Form Buttons */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-5 shadow-2xs flex items-center justify-between">
                    <Link
                        href="/products"
                        className="px-5 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition"
                    >
                        إلغاء التعديل
                    </Link>

                    <button
                        type="submit"
                        disabled={processing}
                        className="flex items-center gap-2 px-8 py-2.5 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs shadow-xs transition disabled:opacity-50"
                    >
                        <Save size={16} />
                        <span>{processing ? 'جارِ حفظ التعديلات...' : 'حفظ التعديلات'}</span>
                    </button>
                </div>
            </form>
        </AppLayout>
    );
}
