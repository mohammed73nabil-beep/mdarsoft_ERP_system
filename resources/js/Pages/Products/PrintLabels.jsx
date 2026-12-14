import React, { useState, useEffect } from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import {
    Barcode,
    Printer,
    Search,
    Trash2,
    Plus,
    Calendar,
    Building2,
    Settings,
    Layers,
    Eye,
    RotateCcw,
    DollarSign,
    Tag,
    Sliders,
    CheckSquare,
    Square,
} from 'lucide-react';

// Lightweight, crisp SVG Code 128 B Barcode Generator
function SvgBarcode({ code, height = 36 }) {
    const rawCode = String(code || '000000').trim();

    // Code 128 B patterns
    const patterns = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112'
    ];

    // Build encoded sequence (Start B = 104)
    const startPattern = '211214'; // 104
    const stopPattern = '2331112';  // 106
    let patternSequence = startPattern;
    let checksum = 104;

    for (let i = 0; i < rawCode.length; i++) {
        const ascii = rawCode.charCodeAt(i);
        const codeIndex = ascii >= 32 ? ascii - 32 : 0;
        const pat = patterns[codeIndex] || patterns[0];
        patternSequence += pat;
        checksum += codeIndex * (i + 1);
    }

    const checkIndex = checksum % 103;
    patternSequence += (patterns[checkIndex] || patterns[0]) + stopPattern;

    // Convert pattern sequence into SVG rect bars
    const bars = [];
    let currentX = 10;
    const barWidth = 1.3;

    for (let i = 0; i < patternSequence.length; i++) {
        const widthVal = parseInt(patternSequence[i], 10) * barWidth;
        const isBar = i % 2 === 0;
        if (isBar) {
            bars.push(
                <rect
                    key={i}
                    x={currentX}
                    y={2}
                    width={widthVal}
                    height={height}
                    fill="#000"
                />
            );
        }
        currentX += widthVal;
    }

    return (
        <svg
            viewBox={`0 0 ${currentX + 10} ${height + 4}`}
            className="w-full h-auto max-h-12 mx-auto"
            preserveAspectRatio="xMidYMid meet"
        >
            {bars}
        </svg>
    );
}

export default function PrintLabels({
    initialProduct = null,
    catalog = [],
    sellingPriceGroups = [],
    businessName = 'مؤسسة المستقبل للتجارة',
}) {
    // Section 1: Selected Products for printing
    const [selectedRows, setSelectedRows] = useState([]);
    const [searchQuery, setSearchQuery] = useState('');
    const [searchResults, setSearchResults] = useState([]);
    const [isSearching, setIsSearching] = useState(false);

    // Section 2: Label content options & font sizes (matching Ultra Soft ERP spec)
    const [labelOptions, setLabelOptions] = useState({
        showProductName: true,
        productNameSize: 13,

        showVariation: true,
        variationSize: 10,

        showPrice: true,
        priceSize: 14,
        priceDisplayType: 'inclusive', // 'inclusive' (شامل الضريبة) | 'exclusive' (غير شامل)
        priceDisplaySize: 12,

        showBusinessName: true,
        businessNameSize: 12,

        showReceiptDate: false,
        receiptDateSize: 12,

        showBarcode: true,
        barcodeSize: 14,

        showItemNo: false,
        itemNoSize: 12,

        showSupplierCode: false,
        supplierCodeSize: 12,
    });

    // Section 3: Sticker / Sheet Layout configuration
    const [barcodeSetting, setBarcodeSetting] = useState('double_38x25');

    // Section 4: Preview State
    const [showPreview, setShowPreview] = useState(false);

    // Auto-add initialProduct if query param was passed
    useEffect(() => {
        if (initialProduct && selectedRows.length === 0) {
            addRowForProduct(initialProduct);
        }
    }, [initialProduct]);

    // Handle instant product search
    useEffect(() => {
        if (!searchQuery.trim()) {
            setSearchResults([]);
            setIsSearching(false);
            return;
        }

        const query = searchQuery.trim().toLowerCase();
        const matches = catalog.filter((p) => {
            return (
                p.name.toLowerCase().includes(query) ||
                (p.sku && p.sku.toLowerCase().includes(query)) ||
                (p.barcode && p.barcode.toLowerCase().includes(query))
            );
        }).slice(0, 10);

        setSearchResults(matches);
        setIsSearching(true);
    }, [searchQuery, catalog]);

    const addRowForProduct = (product) => {
        const today = new Date().toISOString().slice(0, 10);
        const defaultVariation = product.variations && product.variations.length > 0
            ? product.variations[0]
            : null;

        const newRow = {
            rowId: Date.now() + Math.random(),
            product: product,
            variationId: defaultVariation ? defaultVariation.id : null,
            quantity: 1,
            receiptDate: today,
            priceGroupId: '',
        };

        setSelectedRows((prev) => [...prev, newRow]);
        setSearchQuery('');
        setIsSearching(false);
    };

    const removeRow = (rowId) => {
        setSelectedRows((prev) => prev.filter((r) => r.rowId !== rowId));
    };

    const updateRow = (rowId, field, value) => {
        setSelectedRows((prev) =>
            prev.map((r) => (r.rowId === rowId ? { ...r, [field]: value } : r))
        );
    };

    // Calculate effective price for row
    const getRowPrice = (row) => {
        const product = row.product;
        const variation = product.variations?.find((v) => v.id === Number(row.variationId));

        let basePrice = variation ? Number(variation.selling_price) : Number(product.selling_price || 0);

        // Check if price group is selected
        if (row.priceGroupId && product.priceGroupPrices) {
            const pgp = product.priceGroupPrices.find((p) => {
                if (row.variationId) {
                    return p.selling_price_group_id === Number(row.priceGroupId) && p.variation_id === Number(row.variationId);
                }
                return p.selling_price_group_id === Number(row.priceGroupId);
            });
            if (pgp && Number(pgp.price) > 0) {
                basePrice = Number(pgp.price);
            }
        }

        // Apply tax calculation if inclusive is requested and product has tax
        if (labelOptions.priceDisplayType === 'inclusive' && product.tax?.rate) {
            const rate = Number(product.tax.rate);
            if (product.tax_type === 'exclusive') {
                basePrice = basePrice * (1 + rate / 100);
            }
        } else if (labelOptions.priceDisplayType === 'exclusive' && product.tax?.rate) {
            const rate = Number(product.tax.rate);
            if (product.tax_type === 'inclusive') {
                basePrice = basePrice / (1 + rate / 100);
            }
        }

        return basePrice;
    };

    // Generate full list of printable label items based on quantities
    const generatedLabels = [];
    selectedRows.forEach((row) => {
        const count = Math.max(1, parseInt(row.quantity || 1, 10));
        const effectivePrice = getRowPrice(row);
        const variation = row.product.variations?.find((v) => v.id === Number(row.variationId));
        const barcodeVal = variation?.sku || row.product.barcode || row.product.sku || '000000';

        for (let i = 0; i < count; i++) {
            generatedLabels.push({
                product: row.product,
                variation: variation,
                price: effectivePrice,
                barcode: barcodeVal,
                receiptDate: row.receiptDate,
            });
        }
    });

    const handlePrint = () => {
        window.print();
    };

    return (
        <AppLayout title="طباعة الملصقات والباركود">
            <Head title="طباعة الملصقات والباركود" />

            {/* Print-specific layout CSS */}
            <style>{`
                @media print {
                    body * {
                        visibility: hidden !important;
                    }
                    #printable-stickers-area, #printable-stickers-area * {
                        visibility: visible !important;
                    }
                    #printable-stickers-area {
                        position: absolute !important;
                        left: 0 !important;
                        top: 0 !important;
                        width: 100% !important;
                        margin: 0 !important;
                        padding: 0 !important;
                    }
                    .no-print {
                        display: none !important;
                    }
                    @page {
                        margin: 4mm;
                        size: auto;
                    }
                }
            `}</style>

            <div className="space-y-6">
                {/* Header (Breadcrumb & Titles) */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 no-print">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/products" className="hover:text-slate-800">الرئيسية</Link>
                            <span>/</span>
                            <Link href="/products" className="hover:text-slate-800">المنتجات</Link>
                            <span>/</span>
                            <span className="text-[#1E6CB6] font-bold">طباعة الملصقات</span>
                        </div>
                        <h1 className="text-2xl font-black text-slate-900 flex items-center gap-2.5">
                            <Barcode className="text-[#1E6CB6]" size={28} />
                            <span>طباعة الملصقات وتوليد الباركود</span>
                        </h1>
                        <p className="text-sm font-medium text-slate-500 mt-1">
                            توليد وطباعة استيكرات وملصقات الباركود والأسعار للطابعات الحرارية وصفحات A4
                        </p>
                    </div>

                    <div className="flex items-center gap-2.5 flex-wrap">
                        <Link
                            href="/products"
                            className="px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 font-bold text-sm shadow-2xs transition"
                        >
                            العودة لقائمة المنتجات
                        </Link>
                    </div>
                </div>

                {/* ============================================================ */}
                {/* SECTION 1: إضافة منتجات لتوليد الملصقات                      */}
                {/* ============================================================ */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs space-y-5 no-print">
                    <h2 className="text-base font-black text-slate-900 flex items-center gap-2 border-b border-slate-100 pb-3">
                        <Tag className="text-[#1E6CB6]" size={20} />
                        <span>1. إضافة منتجات لتوليد الملصقات</span>
                    </h2>

                    {/* Product Search & Autocomplete */}
                    <div className="relative w-full max-w-2xl">
                        <div className="relative">
                            <Search className="absolute right-3.5 top-3.5 text-slate-400" size={18} />
                            <input
                                type="text"
                                value={searchQuery}
                                onChange={(e) => setSearchQuery(e.target.value)}
                                placeholder="أدخل اسم المنتج أو رمز SKU أو مسح الباركوود لإضافته..."
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-10 pl-4 py-3 text-sm font-semibold text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        {/* Search Dropdown Results */}
                        {isSearching && (
                            <div className="absolute right-0 left-0 mt-1.5 bg-white border border-slate-200 rounded-2xl shadow-xl z-50 max-h-64 overflow-y-auto divide-y divide-slate-100">
                                {searchResults.length > 0 ? (
                                    searchResults.map((p) => (
                                        <button
                                            key={p.id}
                                            type="button"
                                            onClick={() => addRowForProduct(p)}
                                            className="w-full text-right p-3 hover:bg-blue-50/50 flex items-center justify-between transition"
                                        >
                                            <div>
                                                <div className="text-sm font-bold text-slate-900">{p.name}</div>
                                                <div className="text-xs text-slate-500 font-mono mt-0.5">
                                                    SKU: {p.sku} {p.barcode ? `| باركود: ${p.barcode}` : ''}
                                                </div>
                                            </div>
                                            <div className="text-left font-mono font-bold text-emerald-700 text-sm">
                                                {Number(p.selling_price).toFixed(2)} ر.س
                                            </div>
                                        </button>
                                    ))
                                ) : (
                                    <div className="p-4 text-center text-sm font-bold text-slate-500">
                                        لم يتم العثور على أي منتج مطابق للبحث.
                                    </div>
                                )}
                            </div>
                        )}
                    </div>

                    {/* Products Table */}
                    <div className="border border-slate-200 rounded-2xl overflow-hidden">
                        <table className="w-full text-right text-sm text-slate-800">
                            <thead className="bg-slate-50 text-slate-700 font-black border-b border-slate-200">
                                <tr>
                                    <th className="py-3 px-4">المنتجات</th>
                                    <th className="py-3 px-4 w-36">عدد الملصقات</th>
                                    <th className="py-3 px-4 w-44">تاريخ سند استلام</th>
                                    <th className="py-3 px-4 w-52">مجموعة أسعار البيع</th>
                                    <th className="py-3 px-3 text-center w-16">إجراء</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {selectedRows.length > 0 ? (
                                    selectedRows.map((row) => (
                                        <tr key={row.rowId} className="hover:bg-slate-50/50 transition">
                                            {/* Product name & optional variation */}
                                            <td className="py-3 px-4">
                                                <div className="font-bold text-slate-900">{row.product.name}</div>
                                                <div className="text-xs text-slate-500 font-mono">
                                                    SKU: {row.product.sku}
                                                </div>

                                                {/* If variable product, allow selecting which variation */}
                                                {row.product.variations && row.product.variations.length > 0 && (
                                                    <div className="mt-2 flex items-center gap-2">
                                                        <span className="text-xs font-bold text-slate-600">السمة:</span>
                                                        <select
                                                            value={row.variationId || ''}
                                                            onChange={(e) =>
                                                                updateRow(row.rowId, 'variationId', e.target.value)
                                                            }
                                                            className="bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1 text-xs font-bold text-slate-800"
                                                        >
                                                            {row.product.variations.map((v) => (
                                                                <option key={v.id} value={v.id}>
                                                                    {v.name} ({v.sku})
                                                                </option>
                                                            ))}
                                                        </select>
                                                    </div>
                                                )}
                                            </td>

                                            {/* Quantity input */}
                                            <td className="py-3 px-4">
                                                <input
                                                    type="number"
                                                    min="1"
                                                    max="500"
                                                    value={row.quantity}
                                                    onChange={(e) =>
                                                        updateRow(row.rowId, 'quantity', e.target.value)
                                                    }
                                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono font-bold text-slate-900 text-center focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                                                />
                                            </td>

                                            {/* Receipt Date */}
                                            <td className="py-3 px-4">
                                                <input
                                                    type="date"
                                                    value={row.receiptDate}
                                                    onChange={(e) =>
                                                        updateRow(row.rowId, 'receiptDate', e.target.value)
                                                    }
                                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-mono font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                                                />
                                            </td>

                                            {/* Price Group */}
                                            <td className="py-3 px-4">
                                                <select
                                                    value={row.priceGroupId}
                                                    onChange={(e) =>
                                                        updateRow(row.rowId, 'priceGroupId', e.target.value)
                                                    }
                                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                                                >
                                                    <option value="">السعر الافتراضي</option>
                                                    {sellingPriceGroups.map((pg) => (
                                                        <option key={pg.id} value={pg.id}>
                                                            {pg.name}
                                                        </option>
                                                    ))}
                                                </select>
                                            </td>

                                            {/* Remove row */}
                                            <td className="py-3 px-3 text-center">
                                                <button
                                                    type="button"
                                                    onClick={() => removeRow(row.rowId)}
                                                    className="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition"
                                                    title="حذف من القائمة"
                                                >
                                                    <Trash2 size={16} />
                                                </button>
                                            </td>
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan={5} className="py-8 text-center text-slate-400 font-bold text-sm">
                                            لم يتم إضافة أي منتج بعد. ابحث عن منتج أعلاه لإضافته إلى قائمة الملصقات.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>

                {/* ============================================================ */}
                {/* SECTION 2: معلومات لعرضها في الملصقات                       */}
                {/* ============================================================ */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs space-y-4 no-print">
                    <h2 className="text-base font-black text-slate-900 flex items-center gap-2 border-b border-slate-100 pb-3">
                        <Sliders className="text-[#1E6CB6]" size={20} />
                        <span>2. معلومات لعرضها في الملصقات</span>
                    </h2>

                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm font-semibold text-slate-800">
                        {/* 1. اسم المنتج */}
                        <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                            <label className="flex items-center gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={labelOptions.showProductName}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            showProductName: e.target.checked,
                                        }))
                                    }
                                    className="w-4 h-4 rounded text-[#1E6CB6] border-slate-300 focus:ring-0"
                                />
                                <span>اسم المنتج</span>
                            </label>
                            <div className="flex items-center gap-1.5">
                                <span className="text-xs text-slate-500">بحجم:</span>
                                <input
                                    type="number"
                                    min="8"
                                    max="24"
                                    value={labelOptions.productNameSize}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            productNameSize: e.target.value,
                                        }))
                                    }
                                    className="w-14 bg-white border border-slate-200 rounded-lg px-1.5 py-1 text-center font-mono text-xs font-bold"
                                />
                            </div>
                        </div>

                        {/* 2. تباين المنتج (موصى به) */}
                        <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                            <label className="flex items-center gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={labelOptions.showVariation}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            showVariation: e.target.checked,
                                        }))
                                    }
                                    className="w-4 h-4 rounded text-[#1E6CB6] border-slate-300 focus:ring-0"
                                />
                                <span>تباين المنتج (موصى به)</span>
                            </label>
                            <div className="flex items-center gap-1.5">
                                <span className="text-xs text-slate-500">بحجم:</span>
                                <input
                                    type="number"
                                    min="8"
                                    max="24"
                                    value={labelOptions.variationSize}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            variationSize: e.target.value,
                                        }))
                                    }
                                    className="w-14 bg-white border border-slate-200 rounded-lg px-1.5 py-1 text-center font-mono text-xs font-bold"
                                />
                            </div>
                        </div>

                        {/* 3. سعر المنتج */}
                        <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                            <label className="flex items-center gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={labelOptions.showPrice}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            showPrice: e.target.checked,
                                        }))
                                    }
                                    className="w-4 h-4 rounded text-[#1E6CB6] border-slate-300 focus:ring-0"
                                />
                                <span>سعر المنتج</span>
                            </label>
                            <div className="flex items-center gap-1.5">
                                <span className="text-xs text-slate-500">بحجم:</span>
                                <input
                                    type="number"
                                    min="8"
                                    max="24"
                                    value={labelOptions.priceSize}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            priceSize: e.target.value,
                                        }))
                                    }
                                    className="w-14 bg-white border border-slate-200 rounded-lg px-1.5 py-1 text-center font-mono text-xs font-bold"
                                />
                            </div>
                        </div>

                        {/* 4. عرض السعر (شامل / غير شامل) */}
                        <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                <span className="text-xs font-bold text-slate-700">عرض السعر:</span>
                                <select
                                    value={labelOptions.priceDisplayType}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            priceDisplayType: e.target.value,
                                        }))
                                    }
                                    className="bg-white border border-slate-200 rounded-lg px-2 py-1 text-xs font-bold text-slate-800"
                                >
                                    <option value="inclusive">شامل. الضريبة</option>
                                    <option value="exclusive">غير شامل الضريبة</option>
                                </select>
                            </div>
                            <div className="flex items-center gap-1.5">
                                <span className="text-xs text-slate-500">بحجم:</span>
                                <input
                                    type="number"
                                    min="8"
                                    max="24"
                                    value={labelOptions.priceDisplaySize}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            priceDisplaySize: e.target.value,
                                        }))
                                    }
                                    className="w-14 bg-white border border-slate-200 rounded-lg px-1.5 py-1 text-center font-mono text-xs font-bold"
                                />
                            </div>
                        </div>

                        {/* 5. اسم الشركة */}
                        <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                            <label className="flex items-center gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={labelOptions.showBusinessName}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            showBusinessName: e.target.checked,
                                        }))
                                    }
                                    className="w-4 h-4 rounded text-[#1E6CB6] border-slate-300 focus:ring-0"
                                />
                                <span>اسم الشركة</span>
                            </label>
                            <div className="flex items-center gap-1.5">
                                <span className="text-xs text-slate-500">بحجم:</span>
                                <input
                                    type="number"
                                    min="8"
                                    max="24"
                                    value={labelOptions.businessNameSize}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            businessNameSize: e.target.value,
                                        }))
                                    }
                                    className="w-14 bg-white border border-slate-200 rounded-lg px-1.5 py-1 text-center font-mono text-xs font-bold"
                                />
                            </div>
                        </div>

                        {/* 6. طباعة تاريخ سند استلام */}
                        <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                            <label className="flex items-center gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={labelOptions.showReceiptDate}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            showReceiptDate: e.target.checked,
                                        }))
                                    }
                                    className="w-4 h-4 rounded text-[#1E6CB6] border-slate-300 focus:ring-0"
                                />
                                <span>طباعة تاريخ سند استلام</span>
                            </label>
                            <div className="flex items-center gap-1.5">
                                <span className="text-xs text-slate-500">بحجم:</span>
                                <input
                                    type="number"
                                    min="8"
                                    max="24"
                                    value={labelOptions.receiptDateSize}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            receiptDateSize: e.target.value,
                                        }))
                                    }
                                    className="w-14 bg-white border border-slate-200 rounded-lg px-1.5 py-1 text-center font-mono text-xs font-bold"
                                />
                            </div>
                        </div>

                        {/* 7. باركوود */}
                        <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                            <label className="flex items-center gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={labelOptions.showBarcode}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            showBarcode: e.target.checked,
                                        }))
                                    }
                                    className="w-4 h-4 rounded text-[#1E6CB6] border-slate-300 focus:ring-0"
                                />
                                <span>باركوود (Barcode)</span>
                            </label>
                            <div className="flex items-center gap-1.5">
                                <span className="text-xs text-slate-500">بحجم:</span>
                                <input
                                    type="number"
                                    min="8"
                                    max="24"
                                    value={labelOptions.barcodeSize}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            barcodeSize: e.target.value,
                                        }))
                                    }
                                    className="w-14 bg-white border border-slate-200 rounded-lg px-1.5 py-1 text-center font-mono text-xs font-bold"
                                />
                            </div>
                        </div>

                        {/* 8. item no */}
                        <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                            <label className="flex items-center gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={labelOptions.showItemNo}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            showItemNo: e.target.checked,
                                        }))
                                    }
                                    className="w-4 h-4 rounded text-[#1E6CB6] border-slate-300 focus:ring-0"
                                />
                                <span>item no</span>
                            </label>
                            <div className="flex items-center gap-1.5">
                                <span className="text-xs text-slate-500">بحجم:</span>
                                <input
                                    type="number"
                                    min="8"
                                    max="24"
                                    value={labelOptions.itemNoSize}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            itemNoSize: e.target.value,
                                        }))
                                    }
                                    className="w-14 bg-white border border-slate-200 rounded-lg px-1.5 py-1 text-center font-mono text-xs font-bold"
                                />
                            </div>
                        </div>

                        {/* 9. كود المورد */}
                        <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                            <label className="flex items-center gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={labelOptions.showSupplierCode}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            showSupplierCode: e.target.checked,
                                        }))
                                    }
                                    className="w-4 h-4 rounded text-[#1E6CB6] border-slate-300 focus:ring-0"
                                />
                                <span>كود المورد</span>
                            </label>
                            <div className="flex items-center gap-1.5">
                                <span className="text-xs text-slate-500">بحجم:</span>
                                <input
                                    type="number"
                                    min="8"
                                    max="24"
                                    value={labelOptions.supplierCodeSize}
                                    onChange={(e) =>
                                        setLabelOptions((prev) => ({
                                            ...prev,
                                            supplierCodeSize: e.target.value,
                                        }))
                                    }
                                    className="w-14 bg-white border border-slate-200 rounded-lg px-1.5 py-1 text-center font-mono text-xs font-bold"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                {/* ============================================================ */}
                {/* SECTION 3: إعدادات الباركوود                                 */}
                {/* ============================================================ */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs space-y-4 no-print">
                    <h2 className="text-base font-black text-slate-900 flex items-center gap-2 border-b border-slate-100 pb-3">
                        <Settings className="text-[#1E6CB6]" size={20} />
                        <span>3. إعدادات وتصميم الباركوود:</span>
                    </h2>

                    <div className="flex flex-col sm:flex-row items-center gap-4 max-w-xl">
                        <select
                            value={barcodeSetting}
                            onChange={(e) => setBarcodeSetting(e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-bold text-slate-900 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        >
                            <option value="double_38x25">Double labels for one sticker , new design (38x25mm حراري مزدوج)</option>
                            <option value="single_50x25">Single label (Roll - 50x25mm طابعة حرارية رول)</option>
                            <option value="single_40x28">Single label (Roll - 40x28mm طابعة حرارية رول)</option>
                            <option value="small_jewelry">Jewelry / Small items (30x15mm ملصق صغير)</option>
                            <option value="sheet_a4_24">Sheet A4 - 24 labels (70x37mm)</option>
                            <option value="sheet_a4_30">Sheet A4 - 30 labels (70x25.4mm)</option>
                            <option value="sheet_a4_40">Sheet A4 - 40 labels (52.5x29.7mm)</option>
                        </select>

                        <button
                            type="button"
                            onClick={() => {
                                if (selectedRows.length === 0) {
                                    alert('يرجى إضافة منتج واحد على الأقل في الجدول لتوليد الملصقات.');
                                    return;
                                }
                                setShowPreview(true);
                            }}
                            className="w-full sm:w-auto px-8 py-2.5 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-sm shadow-sm hover:shadow transition flex items-center justify-center gap-2"
                        >
                            <Eye size={18} />
                            <span>عرض وتوليد الملصقات</span>
                        </button>
                    </div>
                </div>

                {/* ============================================================ */}
                {/* SECTION 4: LIVE PREVIEW & PRINT AREA                         */}
                {/* ============================================================ */}
                {showPreview && generatedLabels.length > 0 && (
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs space-y-6">
                        <div className="flex items-center justify-between border-b border-slate-200 pb-4 no-print flex-wrap gap-3">
                            <div>
                                <h3 className="text-lg font-black text-slate-900 flex items-center gap-2">
                                    <Printer className="text-[#1E6CB6]" size={22} />
                                    <span>معاينة الملصقات قبل الطباعة ({generatedLabels.length} ملصق)</span>
                                </h3>
                                <p className="text-xs text-slate-500 mt-0.5">
                                    يمكنك الآن النقر على "طباعة الملصقات" لإرسالها مباشرة لطابعة الباركود
                                </p>
                            </div>

                            <button
                                type="button"
                                onClick={handlePrint}
                                className="px-6 py-2.5 rounded-xl bg-[#1E6CB6] hover:bg-[#15528A] text-white font-bold text-sm shadow-md transition flex items-center gap-2"
                            >
                                <Printer size={18} />
                                <span>طباعة الملصقات الآن</span>
                            </button>
                        </div>

                        {/* Printable Area */}
                        <div
                            id="printable-stickers-area"
                            className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 p-2 bg-slate-50/50 rounded-2xl border border-dashed border-slate-200 print:bg-white print:border-none print:p-0 print:gap-1"
                        >
                            {generatedLabels.map((lbl, idx) => (
                                <div
                                    key={idx}
                                    className="bg-white border border-slate-400/80 rounded-lg p-2.5 text-center flex flex-col justify-between shadow-xs print:shadow-none print:border-black print:rounded-none"
                                    style={{ minHeight: '120px' }}
                                >
                                    {/* Business Name */}
                                    {labelOptions.showBusinessName && (
                                        <div
                                            className="font-bold text-slate-900 tracking-tight leading-tight mb-1"
                                            style={{ fontSize: `${labelOptions.businessNameSize}px` }}
                                        >
                                            {businessName}
                                        </div>
                                    )}

                                    {/* Product Name */}
                                    {labelOptions.showProductName && (
                                        <div
                                            className="font-black text-slate-900 leading-snug"
                                            style={{ fontSize: `${labelOptions.productNameSize}px` }}
                                        >
                                            {lbl.product.name}
                                        </div>
                                    )}

                                    {/* Variation */}
                                    {labelOptions.showVariation && lbl.variation && (
                                        <div
                                            className="text-slate-600 font-semibold"
                                            style={{ fontSize: `${labelOptions.variationSize}px` }}
                                        >
                                            {lbl.variation.name}
                                        </div>
                                    )}

                                    {/* Price */}
                                    {labelOptions.showPrice && (
                                        <div
                                            className="font-mono font-black text-slate-900 my-1"
                                            style={{ fontSize: `${labelOptions.priceSize}px` }}
                                        >
                                            <span>السعر: </span>
                                            <span>{Number(lbl.price).toFixed(2)} ر.س</span>
                                            <span
                                                className="text-[10px] font-normal text-slate-500 mr-1 block"
                                                style={{ fontSize: `${labelOptions.priceDisplaySize}px` }}
                                            >
                                                ({labelOptions.priceDisplayType === 'inclusive' ? 'شامل الضريبة' : 'غير شامل'})
                                            </span>
                                        </div>
                                    )}

                                    {/* Barcode SVG */}
                                    {labelOptions.showBarcode && (
                                        <div className="my-1">
                                            <SvgBarcode code={lbl.barcode} height={32} />
                                            <div
                                                className="font-mono font-bold tracking-widest text-slate-800"
                                                style={{ fontSize: `${labelOptions.barcodeSize}px` }}
                                            >
                                                {lbl.barcode}
                                            </div>
                                        </div>
                                    )}

                                    {/* Item No & Supplier Code */}
                                    <div className="flex items-center justify-center gap-2 text-slate-600 font-mono mt-0.5">
                                        {labelOptions.showItemNo && lbl.product.item_no && (
                                            <span style={{ fontSize: `${labelOptions.itemNoSize}px` }}>
                                                ITM: {lbl.product.item_no}
                                            </span>
                                        )}
                                        {labelOptions.showSupplierCode && lbl.product.supplier_product_code && (
                                            <span style={{ fontSize: `${labelOptions.supplierCodeSize}px` }}>
                                                SUP: {lbl.product.supplier_product_code}
                                            </span>
                                        )}
                                    </div>

                                    {/* Receipt Date */}
                                    {labelOptions.showReceiptDate && lbl.receiptDate && (
                                        <div
                                            className="text-slate-500 font-mono mt-0.5"
                                            style={{ fontSize: `${labelOptions.receiptDateSize}px` }}
                                        >
                                            تاريخ: {lbl.receiptDate}
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
