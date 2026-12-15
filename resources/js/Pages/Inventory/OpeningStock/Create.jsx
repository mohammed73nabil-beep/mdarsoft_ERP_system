import React, { useState, useEffect, useRef } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import {
    PackagePlus,
    ArrowRight,
    Plus,
    Trash2,
    Save,
    Send,
    Smartphone,
    Warehouse as WarehouseIcon,
    AlertCircle,
    Barcode,
    Search,
    FileSpreadsheet,
    HelpCircle,
    Calendar,
    FileText,
    ExternalLink,
    Hash,
    CheckCircle2,
    Copy
} from 'lucide-react';

export default function Create({ warehouses = [], products = [], initialProduct = null }) {
    const today = new Date().toISOString().split('T')[0];

    // Quick search input for barcode scanning or manual search
    const [searchQuery, setSearchQuery] = useState('');
    const [searchResults, setSearchResults] = useState([]);
    const [showResults, setShowResults] = useState(false);
    const searchInputRef = useRef(null);

    const { data, setData, post, processing, errors, transform } = useForm({
        warehouse_id: warehouses?.[0]?.id || '',
        date: today,
        reference_no: '',
        purchase_order: '',
        notes: '',
        auto_post: true,
        lines: [
            {
                product_id: '',
                variation_id: null,
                quantity: 1,
                cost_before_discount: '0.00',
                unit_cost: '0.00',
                tax_rate: 0,
                tax_amount: 0,
                net_cost: '0.00',
                total_line: '0.00',
                serials_text: '',
                serials: [],
                tracking_type: 'none',
            }
        ]
    });

    // Auto-populate line if initialProduct is provided (e.g. from Products Index action)
    useEffect(() => {
        if (initialProduct && data.lines.length === 1 && !data.lines[0].product_id) {
            populateLineFromProduct(0, initialProduct);
        }
    }, [initialProduct]);

    // Live search filtering
    useEffect(() => {
        if (!searchQuery.trim()) {
            setSearchResults([]);
            setShowResults(false);
            return;
        }

        const query = searchQuery.trim().toLowerCase();
        const matches = products.filter((p) => {
            return (
                p.name.toLowerCase().includes(query) ||
                (p.sku && p.sku.toLowerCase().includes(query)) ||
                (p.barcode && p.barcode.toLowerCase().includes(query))
            );
        }).slice(0, 10);

        setSearchResults(matches);
        setShowResults(true);
    }, [searchQuery, products]);

    // Add product to lines
    const addProductToLines = (product) => {
        // If first line is empty, replace it; otherwise append a new line
        const hasEmptyFirstLine = data.lines.length === 1 && !data.lines[0].product_id;
        const targetIndex = hasEmptyFirstLine ? 0 : data.lines.length;

        const defaultVariation = product.variations && product.variations.length > 0
            ? product.variations[0]
            : null;

        const baseCost = defaultVariation
            ? (defaultVariation.cost_price || product.cost_price || 0)
            : (product.cost_price || 0);

        const taxRate = product.tax?.rate ? Number(product.tax.rate) : 0;
        const costNum = Number(baseCost) || 0;
        const taxPerUnit = (costNum * taxRate) / 100;
        const netPerUnit = costNum + taxPerUnit;

        const newLine = {
            product_id: product.id,
            variation_id: defaultVariation ? defaultVariation.id : null,
            quantity: 1,
            cost_before_discount: costNum.toFixed(2),
            unit_cost: costNum.toFixed(2),
            tax_rate: taxRate,
            tax_amount: (taxPerUnit * 1).toFixed(2),
            net_cost: netPerUnit.toFixed(2),
            total_line: (netPerUnit * 1).toFixed(2),
            serials_text: '',
            serials: [],
            tracking_type: product.tracking_type || 'none',
        };

        if (hasEmptyFirstLine) {
            setData('lines', [newLine]);
        } else {
            setData('lines', [...data.lines, newLine]);
        }

        setSearchQuery('');
        setShowResults(false);
    };

    const populateLineFromProduct = (index, product) => {
        const defaultVariation = product.variations && product.variations.length > 0
            ? product.variations[0]
            : null;

        const baseCost = defaultVariation
            ? (defaultVariation.cost_price || product.cost_price || 0)
            : (product.cost_price || 0);

        const taxRate = product.tax?.rate ? Number(product.tax.rate) : 0;
        const costNum = Number(baseCost) || 0;
        const taxPerUnit = (costNum * taxRate) / 100;
        const netPerUnit = costNum + taxPerUnit;

        const newLines = [...data.lines];
        newLines[index] = {
            ...newLines[index],
            product_id: product.id,
            variation_id: defaultVariation ? defaultVariation.id : null,
            quantity: 1,
            cost_before_discount: costNum.toFixed(2),
            unit_cost: costNum.toFixed(2),
            tax_rate: taxRate,
            tax_amount: taxPerUnit.toFixed(2),
            net_cost: netPerUnit.toFixed(2),
            total_line: netPerUnit.toFixed(2),
            tracking_type: product.tracking_type || 'none',
        };
        setData('lines', newLines);
    };

    const addLine = () => {
        setData('lines', [
            ...data.lines,
            {
                product_id: '',
                variation_id: null,
                quantity: 1,
                cost_before_discount: '0.00',
                unit_cost: '0.00',
                tax_rate: 0,
                tax_amount: 0,
                net_cost: '0.00',
                total_line: '0.00',
                serials_text: '',
                serials: [],
                tracking_type: 'none',
            }
        ]);
    };

    const removeLine = (index) => {
        if (data.lines.length <= 1) return;
        const newLines = [...data.lines];
        newLines.splice(index, 1);
        setData('lines', newLines);
    };

    const duplicateLine = (index) => {
        const source = data.lines[index];
        if (!source) return;
        const cloned = {
            ...source,
            quantity: source.tracking_type === 'serial' ? 1 : source.quantity,
            serials_text: '',
            serials: [],
        };
        const newLines = [...data.lines];
        newLines.splice(index + 1, 0, cloned);
        setData('lines', newLines);
    };

    const handleProductSelectChange = (index, productId) => {
        const product = products.find((p) => p.id === parseInt(productId, 10));
        if (product) {
            populateLineFromProduct(index, product);
        } else {
            const newLines = [...data.lines];
            newLines[index] = {
                ...newLines[index],
                product_id: '',
                variation_id: null,
                tracking_type: 'none',
                cost_before_discount: '0.00',
                unit_cost: '0.00',
                tax_rate: 0,
                tax_amount: '0.00',
                net_cost: '0.00',
                total_line: '0.00',
            };
            setData('lines', newLines);
        }
    };

    const handleVariationChange = (index, variationId) => {
        const newLines = [...data.lines];
        const line = newLines[index];
        const product = products.find((p) => p.id === parseInt(line.product_id, 10));
        const variation = product?.variations?.find((v) => v.id === parseInt(variationId, 10));

        line.variation_id = variation ? variation.id : null;
        if (variation && Number(variation.cost_price) > 0) {
            const costNum = Number(variation.cost_price);
            line.cost_before_discount = costNum.toFixed(2);
            line.unit_cost = costNum.toFixed(2);
            const qty = parseFloat(line.quantity) || 1;
            const taxPerUnit = (costNum * (line.tax_rate || 0)) / 100;
            line.tax_amount = (taxPerUnit * qty).toFixed(2);
            line.net_cost = (costNum + taxPerUnit).toFixed(2);
            line.total_line = ((costNum + taxPerUnit) * qty).toFixed(2);
        }
        setData('lines', newLines);
    };

    const handleQuantityChange = (index, qtyVal) => {
        const newLines = [...data.lines];
        const line = newLines[index];
        const qty = Math.max(0.01, parseFloat(qtyVal) || 0);
        line.quantity = qtyVal;

        const cost = parseFloat(line.unit_cost) || 0;
        const taxRate = parseFloat(line.tax_rate) || 0;
        const taxPerUnit = (cost * taxRate) / 100;
        line.tax_amount = (taxPerUnit * qty).toFixed(2);
        line.net_cost = (cost + taxPerUnit).toFixed(2);
        line.total_line = ((cost + taxPerUnit) * qty).toFixed(2);

        setData('lines', newLines);
    };

    const handleCostChange = (index, costVal) => {
        const newLines = [...data.lines];
        const line = newLines[index];
        line.unit_cost = costVal;
        line.cost_before_discount = costVal;

        const cost = parseFloat(costVal) || 0;
        const qty = parseFloat(line.quantity) || 0;
        const taxRate = parseFloat(line.tax_rate) || 0;
        const taxPerUnit = (cost * taxRate) / 100;
        line.tax_amount = (taxPerUnit * qty).toFixed(2);
        line.net_cost = (cost + taxPerUnit).toFixed(2);
        line.total_line = ((cost + taxPerUnit) * qty).toFixed(2);

        setData('lines', newLines);
    };

    const handleSerialsTextChange = (index, text) => {
        const newLines = [...data.lines];
        const line = newLines[index];
        line.serials_text = text;

        const textLines = text.trim().split('\n');
        const parsed = [];
        textLines.forEach((l) => {
            const trimmed = l.trim();
            if (!trimmed) return;
            const parts = trimmed.split(/[\t,;]+/).map((p) => p.trim());
            parsed.push({
                serial_number: parts[0] || '',
                imei1: parts[1] || null,
                imei2: parts[2] || null,
                cost_price: parts[3] ? parseFloat(parts[3]) : parseFloat(line.unit_cost || 0),
            });
        });

        line.serials = parsed;
        if (parsed.length > 0) {
            line.quantity = parsed.length;
            const cost = parseFloat(line.unit_cost) || 0;
            const taxRate = parseFloat(line.tax_rate) || 0;
            const taxPerUnit = (cost * taxRate) / 100;
            line.tax_amount = (taxPerUnit * parsed.length).toFixed(2);
            line.net_cost = (cost + taxPerUnit).toFixed(2);
            line.total_line = ((cost + taxPerUnit) * parsed.length).toFixed(2);
        }
        setData('lines', newLines);
    };

    // Keyboard enter in barcode scanner input
    const handleSearchKeyDown = (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (searchResults.length > 0) {
                addProductToLines(searchResults[0]);
            }
        }
    };

    // Totals calculations
    const totalLinesCount = data.lines.filter((l) => l.product_id).length || data.lines.length;
    const totalQuantity = data.lines.reduce((acc, l) => acc + (parseFloat(l.quantity) || 0), 0);
    const totalCostBeforeTax = data.lines.reduce((acc, l) => {
        const q = parseFloat(l.quantity) || 0;
        const c = parseFloat(l.unit_cost) || 0;
        return acc + (q * c);
    }, 0);
    const totalTaxValuation = data.lines.reduce((acc, l) => {
        return acc + (parseFloat(l.tax_amount) || 0);
    }, 0);
    const totalCostValuation = totalCostBeforeTax + totalTaxValuation;

    const handleSubmit = (autoPost = true) => {
        transform((prevData) => ({
            ...prevData,
            auto_post: autoPost,
        }));
        post('/inventory/opening-stock');
    };

    return (
        <AppLayout title="أضف بضاعة أول المدة">
            <Head title="أضف بضاعة أول المدة - Ultra Soft ERP" />

            <div className="space-y-6">
                {/* Breadcrumbs & Header */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div>
                        <div className="flex items-center gap-2 text-sm text-slate-500 mb-1.5">
                            <Link href="/products" className="hover:text-blue-600 transition font-medium">المنتجات</Link>
                            <span>/</span>
                            <Link href="/inventory/opening-stock" className="hover:text-blue-600 transition font-medium">بضاعة أول المدة</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">أضف بضاعة أول المدة</span>
                        </div>
                        <h1 className="text-2xl font-black text-slate-900 flex items-center gap-2.5">
                            <div className="p-2 bg-blue-50 text-blue-600 rounded-xl">
                                <PackagePlus size={24} />
                            </div>
                            <span>أضف بضاعة أول المدة</span>
                        </h1>
                    </div>

                    <div className="flex items-center gap-2">
                        <Link
                            href="/inventory/opening-stock"
                            className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm transition border border-slate-200"
                        >
                            <ArrowRight size={16} />
                            <span>العودة للقائمة</span>
                        </Link>
                    </div>
                </div>

                {/* Validation Errors */}
                {Object.keys(errors).length > 0 && (
                    <div className="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-sm">
                        <div className="flex items-center gap-2 font-bold mb-2">
                            <AlertCircle size={18} className="text-rose-600" />
                            <span>يرجى مراجعة وتصحيح الأخطاء التالية قبل الحفظ:</span>
                        </div>
                        <ul className="list-disc list-inside space-y-1 mr-4 text-xs font-semibold">
                            {Object.values(errors).map((err, i) => (
                                <li key={i}>{err}</li>
                            ))}
                        </ul>
                    </div>
                )}

                <form onSubmit={(e) => { e.preventDefault(); handleSubmit(true); }}>
                    {/* 1. Header Information Box (بيانات السند الأساسية) */}
                    <div className="bg-white border border-slate-200/80 rounded-2xl p-6 mb-6 shadow-sm">
                        <h2 className="text-base font-bold text-slate-900 mb-5 pb-3 border-b border-slate-100 flex items-center justify-between">
                            <span className="flex items-center gap-2">
                                <WarehouseIcon className="text-blue-600" size={18} />
                                <span>بيانات السند الأساسية</span>
                            </span>
                            <span className="text-xs text-slate-500 font-normal">
                                يرجى تعيين المستودع والتاريخ والرقم المرجعي
                            </span>
                        </h2>

                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                            {/* Reference Number */}
                            <div>
                                <label className="flex items-center gap-1.5 text-sm font-bold text-slate-700 mb-2">
                                    <span>الرقم المرجعي:</span>
                                    <span className="text-slate-400 cursor-help" title="رقم مرجعي يدوي اختياري للسند أو يترك فارغاً للتوليد الآلي">
                                        <HelpCircle size={14} />
                                    </span>
                                </label>
                                <div className="relative">
                                    <input
                                        type="text"
                                        value={data.reference_no}
                                        onChange={(e) => setData('reference_no', e.target.value)}
                                        placeholder="توليد تلقائي (أو أدخل رقم مرجعي)..."
                                        className="w-full bg-slate-50/70 border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 font-mono"
                                    />
                                    <Hash size={16} className="absolute left-3 top-3 text-slate-400" />
                                </div>
                            </div>

                            {/* Purchase / Entry Date */}
                            <div>
                                <label className="flex items-center gap-1.5 text-sm font-bold text-slate-700 mb-2">
                                    <span>تاريخ الشراء / الإدخال:</span>
                                    <span className="text-rose-500">*</span>
                                    <span className="text-slate-400 cursor-help" title="تاريخ اعتماد بضاعة أول المدة">
                                        <Calendar size={14} />
                                    </span>
                                </label>
                                <input
                                    type="date"
                                    value={data.date}
                                    onChange={(e) => setData('date', e.target.value)}
                                    className="w-full bg-slate-50/70 border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 font-mono font-bold"
                                    required
                                />
                            </div>

                            {/* Warehouse / Branch */}
                            <div>
                                <label className="flex items-center gap-1.5 text-sm font-bold text-slate-700 mb-2">
                                    <span>الفرع / المستودع:</span>
                                    <span className="text-rose-500">*</span>
                                    <span className="text-slate-400 cursor-help" title="المستودع الذي سيتم إيداع بضاعة أول المدة فيه">
                                        <HelpCircle size={14} />
                                    </span>
                                </label>
                                <select
                                    value={data.warehouse_id}
                                    onChange={(e) => setData('warehouse_id', e.target.value)}
                                    className="w-full bg-slate-50/70 border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 font-bold"
                                    required
                                >
                                    <option value="">يرجى الاختيار...</option>
                                    {warehouses?.map((w) => (
                                        <option key={w.id} value={w.id}>
                                            {w.name} {w.branch?.name ? `(${w.branch.name})` : ''}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            {/* Purchase Order */}
                            <div>
                                <label className="flex items-center gap-1.5 text-sm font-bold text-slate-700 mb-2">
                                    <span>طلبية الشراء:</span>
                                    <span className="text-slate-400 cursor-help" title="رقم طلبية الشراء المرتبطة إن وجدت">
                                        <FileText size={14} />
                                    </span>
                                </label>
                                <input
                                    type="text"
                                    value={data.purchase_order}
                                    onChange={(e) => setData('purchase_order', e.target.value)}
                                    placeholder="طلبية الشراء (اختياري)..."
                                    className="w-full bg-slate-50/70 border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 font-mono"
                                />
                            </div>
                        </div>

                        {/* Optional Notes */}
                        <div className="mt-4 pt-4 border-t border-slate-100">
                            <label className="block text-xs font-bold text-slate-600 mb-1.5">ملاحظات السند:</label>
                            <input
                                type="text"
                                value={data.notes}
                                onChange={(e) => setData('notes', e.target.value)}
                                placeholder="ملاحظات تفصيلية حول السند أو سبب الإدخال..."
                                className="w-full bg-slate-50/70 border border-slate-300 rounded-xl px-3.5 py-2 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                            />
                        </div>
                    </div>

                    {/* 2. Quick Search & Barcode Scan Bar (شريط البحث والعمليات السريعة) */}
                    <div className="bg-white border border-slate-200/80 rounded-2xl p-4 mb-6 shadow-sm">
                        <div className="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
                            {/* Barcode Search Input */}
                            <div className="relative flex-1">
                                <div className="absolute right-3.5 top-3 text-slate-400">
                                    <Barcode size={20} />
                                </div>
                                <input
                                    ref={searchInputRef}
                                    type="text"
                                    value={searchQuery}
                                    onChange={(e) => setSearchQuery(e.target.value)}
                                    onKeyDown={handleSearchKeyDown}
                                    placeholder="أدخل اسم المنتج / SKU / مسح الباركوود..."
                                    className="w-full bg-slate-50 border border-slate-300 rounded-xl pr-11 pl-10 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 font-medium"
                                />
                                <div className="absolute left-3 top-3 text-slate-400">
                                    <Search size={18} />
                                </div>

                                {/* Instant Search Results Dropdown */}
                                {showResults && searchResults.length > 0 && (
                                    <div className="absolute z-30 right-0 left-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-xl overflow-hidden max-h-72 overflow-y-auto">
                                        <div className="p-2 bg-slate-50 border-b border-slate-100 text-xs text-slate-500 font-bold">
                                            نتائج البحث السريع (انقر لإضافة الصنف للسند أو اضغط Enter):
                                        </div>
                                        {searchResults.map((prod) => (
                                            <button
                                                key={prod.id}
                                                type="button"
                                                onClick={() => addProductToLines(prod)}
                                                className="w-full text-right p-3 hover:bg-blue-50/70 border-b border-slate-50 transition flex items-center justify-between group"
                                            >
                                                <div>
                                                    <span className="font-bold text-sm text-slate-800 group-hover:text-blue-700">
                                                        {prod.name}
                                                    </span>
                                                    <div className="flex items-center gap-2 mt-0.5 text-xs text-slate-400 font-mono">
                                                        <span>SKU: {prod.sku || '-'}</span>
                                                        <span>•</span>
                                                        <span>الباركود: {prod.barcode || '-'}</span>
                                                        {prod.tracking_type === 'serial' && (
                                                            <span className="px-1.5 py-0.2 rounded bg-purple-50 text-purple-600 font-sans font-bold">
                                                                سيريال/IMEI
                                                            </span>
                                                        )}
                                                    </div>
                                                </div>
                                                <div className="text-left font-mono font-bold text-sm text-slate-700">
                                                    {Number(prod.cost_price || 0).toFixed(2)} ر.س
                                                </div>
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>

                            {/* Quick Action Buttons */}
                            <div className="flex items-center gap-2.5 shrink-0">
                                <Link
                                    href="/products/import-opening-stock"
                                    className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 font-bold text-sm transition"
                                    title="استيراد منتجات المخزون الافتتاحي من ملف Excel/CSV"
                                >
                                    <FileSpreadsheet size={16} />
                                    <span>استيراد المنتجات</span>
                                </Link>

                                <Link
                                    href="/products/create"
                                    className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 font-bold text-sm transition"
                                    title="شاشة إضافة منتج جديد"
                                >
                                    <Plus size={16} />
                                    <span>+ منتج جديد</span>
                                </Link>

                                <button
                                    type="button"
                                    onClick={addLine}
                                    className="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-sm transition"
                                >
                                    <Plus size={16} />
                                    <span>إضافة سطر فارغ</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    {/* 3. Line Items Table (جدول الأصناف - بتصميم هيدر مميز) */}
                    <div className="bg-white border border-slate-200/80 rounded-2xl shadow-sm overflow-hidden mb-6">
                        <div className="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                            <div className="flex items-center gap-2">
                                <span className="font-bold text-slate-900 text-base">جدول أصناف البضاعة</span>
                                <span className="text-xs px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 font-mono font-bold">
                                    {data.lines.length} سطر
                                </span>
                            </div>
                            <span className="text-xs text-slate-500">
                                يتم احتساب الضرائب والإجماليات آلياً لكل صنف
                            </span>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full text-right border-collapse">
                                <thead>
                                    <tr className="bg-slate-800 text-white text-xs font-bold uppercase tracking-wider">
                                        <th className="py-3 px-3 w-10 text-center">#</th>
                                        <th className="py-3 px-4 min-w-[220px]">اسم المنتج (التعيين)</th>
                                        <th className="py-3 px-3 min-w-[110px]">كمية المشتريات</th>
                                        <th className="py-3 px-3 min-w-[120px]">تكلفة الوحدة (قبل الخصم)</th>
                                        <th className="py-3 px-3 min-w-[120px]">تكلفة الوحدة (قبل الضريبة)</th>
                                        <th className="py-3 px-3 min-w-[110px]">الاجمالي قبل الضريبة</th>
                                        <th className="py-3 px-3 min-w-[110px]">ضريبة الاصناف (%)</th>
                                        <th className="py-3 px-3 min-w-[120px]">تكلفة الوحدة (بعد الضريبة)</th>
                                        <th className="py-3 px-3 min-w-[120px]">اجمالي الصنف</th>
                                        <th className="py-3 px-3 w-20 text-center">إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 text-sm">
                                    {data.lines.map((line, idx) => {
                                        const product = products.find((p) => p.id === parseInt(line.product_id, 10));
                                        const hasVariations = product?.variations && product.variations.length > 0;
                                        const qty = parseFloat(line.quantity) || 0;
                                        const cost = parseFloat(line.unit_cost) || 0;
                                        const tax = parseFloat(line.tax_amount) || 0;
                                        const subtotalBeforeTax = qty * cost;
                                        const totalLine = subtotalBeforeTax + tax;

                                        return (
                                            <React.Fragment key={idx}>
                                                <tr className={`hover:bg-slate-50/80 transition ${idx % 2 === 0 ? 'bg-white' : 'bg-slate-50/30'}`}>
                                                    {/* Serial # */}
                                                    <td className="py-3 px-3 text-center font-mono font-bold text-slate-500">
                                                        {idx + 1}
                                                    </td>

                                                    {/* Product Selector & Variation */}
                                                    <td className="py-3 px-4">
                                                        <select
                                                            value={line.product_id}
                                                            onChange={(e) => handleProductSelectChange(idx, e.target.value)}
                                                            className="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-sm text-slate-800 font-bold focus:outline-none focus:border-blue-500"
                                                            required
                                                        >
                                                            <option value="">اختر المنتج...</option>
                                                            {products?.map((p) => (
                                                                <option key={p.id} value={p.id}>
                                                                    {p.name} [{p.sku || '-'}] {p.tracking_type === 'serial' ? '(سيريال)' : ''}
                                                                </option>
                                                            ))}
                                                        </select>

                                                        {/* Variation Selector if Product has variations */}
                                                        {hasVariations && (
                                                            <div className="mt-1.5 flex items-center gap-1.5">
                                                                <span className="text-[11px] font-bold text-slate-500">التباين:</span>
                                                                <select
                                                                    value={line.variation_id || ''}
                                                                    onChange={(e) => handleVariationChange(idx, e.target.value)}
                                                                    className="bg-slate-50 border border-slate-200 rounded px-2 py-0.5 text-xs text-slate-700 font-medium"
                                                                >
                                                                    {product.variations.map((v) => (
                                                                        <option key={v.id} value={v.id}>
                                                                            {v.name} (تكلفة: {Number(v.cost_price || 0).toFixed(2)})
                                                                        </option>
                                                                    ))}
                                                                </select>
                                                            </div>
                                                        )}
                                                    </td>

                                                    {/* Quantity */}
                                                    <td className="py-3 px-3">
                                                        <input
                                                            type="number"
                                                            step="0.01"
                                                            min="0.01"
                                                            value={line.quantity}
                                                            readOnly={line.tracking_type === 'serial'}
                                                            onChange={(e) => handleQuantityChange(idx, e.target.value)}
                                                            className={`w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-sm font-mono font-bold text-slate-900 focus:outline-none focus:border-blue-500 ${
                                                                line.tracking_type === 'serial' ? 'bg-slate-100 cursor-not-allowed text-blue-600' : ''
                                                            }`}
                                                            required
                                                        />
                                                    </td>

                                                    {/* Unit Cost Before Discount */}
                                                    <td className="py-3 px-3">
                                                        <input
                                                            type="number"
                                                            step="0.0001"
                                                            min="0"
                                                            value={line.cost_before_discount || line.unit_cost}
                                                            onChange={(e) => handleCostChange(idx, e.target.value)}
                                                            className="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-sm font-mono text-slate-800 focus:outline-none focus:border-blue-500"
                                                        />
                                                    </td>

                                                    {/* Unit Cost Before Tax */}
                                                    <td className="py-3 px-3">
                                                        <input
                                                            type="number"
                                                            step="0.0001"
                                                            min="0"
                                                            value={line.unit_cost}
                                                            onChange={(e) => handleCostChange(idx, e.target.value)}
                                                            className="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-sm font-mono font-bold text-slate-900 focus:outline-none focus:border-blue-500"
                                                            required
                                                        />
                                                    </td>

                                                    {/* Total Before Tax */}
                                                    <td className="py-3 px-3 font-mono font-bold text-slate-700">
                                                        {subtotalBeforeTax.toFixed(2)}
                                                    </td>

                                                    {/* Tax Amount */}
                                                    <td className="py-3 px-3 font-mono text-slate-600">
                                                        <div>{tax.toFixed(2)}</div>
                                                        {line.tax_rate > 0 && (
                                                            <div className="text-[10px] text-slate-400">({line.tax_rate}%)</div>
                                                        )}
                                                    </td>

                                                    {/* Net Unit Cost */}
                                                    <td className="py-3 px-3 font-mono text-slate-700">
                                                        {(cost + (cost * (line.tax_rate || 0)) / 100).toFixed(2)}
                                                    </td>

                                                    {/* Line Total */}
                                                    <td className="py-3 px-3 font-mono font-black text-emerald-700">
                                                        {totalLine.toFixed(2)} ر.س
                                                    </td>

                                                    {/* Actions: Duplicate & Delete Line */}
                                                    <td className="py-3 px-3 text-center">
                                                        <div className="inline-flex items-center gap-1">
                                                            <button
                                                                type="button"
                                                                onClick={() => duplicateLine(idx)}
                                                                className="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition cursor-pointer"
                                                                title="تكرار السطر بنفس المنتج والسعر مع تفريغ السيريال"
                                                            >
                                                                <Copy size={15} />
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => removeLine(idx)}
                                                                disabled={data.lines.length <= 1}
                                                                className="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer"
                                                                title="حذف هذا الصنف"
                                                            >
                                                                <Trash2 size={16} />
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>

                                                {/* Serial / IMEI Multi-line paste area if product is serial */}
                                                {line.tracking_type === 'serial' && (
                                                    <tr className="bg-blue-50/40">
                                                        <td colSpan={10} className="p-3">
                                                            <div className="bg-white border border-blue-200 rounded-xl p-3 shadow-xs">
                                                                <div className="flex items-center justify-between mb-2">
                                                                    <span className="text-xs font-bold text-blue-900 flex items-center gap-1.5">
                                                                        <Smartphone size={15} className="text-blue-600" />
                                                                        <span>إدخال الأرقام التسلسلية / IMEI (سطر لكل جهاز: سيريال، IMEI1، IMEI2، تكلفة):</span>
                                                                    </span>
                                                                    <span className="text-xs font-mono font-bold px-2 py-0.5 rounded bg-blue-100 text-blue-800">
                                                                        {line.serials?.length || 0} أجهزة مدخلة
                                                                    </span>
                                                                </div>
                                                                <textarea
                                                                    rows={3}
                                                                    value={line.serials_text}
                                                                    onChange={(e) => handleSerialsTextChange(idx, e.target.value)}
                                                                    placeholder={"SN10001, 860000000000001, 860000000000002, 1200\nSN10002, 860000000000003"}
                                                                    className="w-full bg-slate-50 border border-slate-300 rounded-lg p-2.5 text-xs font-mono text-slate-800 focus:outline-none focus:ring-1 focus:ring-blue-500"
                                                                />
                                                            </div>
                                                        </td>
                                                    </tr>
                                                )}
                                            </React.Fragment>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>

                        {/* 4. Bottom Summary Bar (ملخص أسفل الجدول) */}
                        <div className="p-5 bg-slate-50/80 border-t border-slate-200 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-5">
                            <div className="grid grid-cols-2 sm:grid-cols-4 gap-4">
                                <div className="bg-white p-3 rounded-xl border border-slate-200 shadow-xs">
                                    <div className="text-xs text-slate-500 font-bold mb-0.5">مجموع العناصر:</div>
                                    <div className="text-lg font-mono font-bold text-slate-800">{totalLinesCount}</div>
                                </div>
                                <div className="bg-white p-3 rounded-xl border border-slate-200 shadow-xs">
                                    <div className="text-xs text-slate-500 font-bold mb-0.5">إجمالي الكميات:</div>
                                    <div className="text-lg font-mono font-bold text-blue-600">{totalQuantity.toFixed(2)}</div>
                                </div>
                                <div className="bg-white p-3 rounded-xl border border-slate-200 shadow-xs">
                                    <div className="text-xs text-slate-500 font-bold mb-0.5">إجمالي الضريبة:</div>
                                    <div className="text-lg font-mono font-bold text-slate-700">{totalTaxValuation.toFixed(2)} ر.س</div>
                                </div>
                                <div className="bg-white p-3 rounded-xl border border-slate-200 shadow-xs">
                                    <div className="text-xs text-slate-500 font-bold mb-0.5">الاجمالي (شامل الضريبة):</div>
                                    <div className="text-xl font-mono font-black text-emerald-600">{totalCostValuation.toFixed(2)} ر.س</div>
                                </div>
                            </div>

                            {/* 5. Save & Action Buttons (أزرار الحفظ والإجراءات) */}
                            <div className="flex items-center gap-3 justify-end">
                                <button
                                    type="button"
                                    disabled={processing}
                                    onClick={() => handleSubmit(false)}
                                    className="px-5 py-2.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 font-bold text-sm border border-slate-300 shadow-xs transition flex items-center gap-2"
                                >
                                    <Save size={16} />
                                    <span>حفظ كمسودة</span>
                                </button>

                                <button
                                    type="button"
                                    disabled={processing}
                                    onClick={() => handleSubmit(true)}
                                    className="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-md shadow-blue-600/20 transition flex items-center gap-2"
                                >
                                    <Send size={16} />
                                    <span>حفظ وترحيل للمخزون</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
