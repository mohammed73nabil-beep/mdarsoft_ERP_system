import React, { useState, useEffect, useRef } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import {
    Plus,
    Search,
    Filter,
    QrCode,
    Smartphone,
    Layers,
    Package,
    Edit,
    Trash2,
    Eye,
    Copy,
    Power,
    CheckCircle,
    XCircle,
    AlertTriangle,
    FileSpreadsheet,
    Printer,
    ChevronDown,
    X,
    Calendar,
    Warehouse as WarehouseIcon,
    ArrowUpDown,
    RotateCcw,
    Columns3,
    DollarSign,
    History,
    Barcode,
    FileText,
    Boxes,
    Building2,
    CheckSquare,
    Square,
    ExternalLink,
    Tag,
} from 'lucide-react';

export default function Index({
    products,
    filters = {},
    categories = [],
    brands = [],
    units = [],
    warehouses = [],
    stockBalances = { data: [] },
    stockReportMetrics = {},
    userBranch = { id: null, name: 'الفرع الرئيسي' },
}) {
    const { auth, flash } = usePage().props;
    const userPermissions = auth?.user?.permissions || [];
    const isAdmin = auth?.user?.roles?.includes('مدير النظام') || auth?.user?.roles?.includes('admin');

    const canCreate = isAdmin || userPermissions.includes('products.create');
    const canEdit = isAdmin || userPermissions.includes('products.edit');
    const canDelete = isAdmin || userPermissions.includes('products.delete');
    const canView = isAdmin || userPermissions.includes('products.view');

    // Tab State: 'products' | 'stock_report'
    const [activeTab, setActiveTab] = useState('products');

    // Filter states
    const [search, setSearch] = useState(filters?.search || '');
    const [categoryId, setCategoryId] = useState(filters?.category_id || '');
    const [brandId, setBrandId] = useState(filters?.brand_id || '');
    const [trackingType, setTrackingType] = useState(filters?.tracking_type || '');
    const [warehouseId, setWarehouseId] = useState(filters?.warehouse_id || '');
    const [isActive, setIsActive] = useState(filters?.is_active ?? '');
    const [lowStock, setLowStock] = useState(Boolean(filters?.low_stock));
    const [perPage, setPerPage] = useState(filters?.per_page || 25);
    const [sortBy, setSortBy] = useState(filters?.sort_by || 'id');
    const [sortDirection, setSortDirection] = useState(filters?.sort_direction || 'desc');

    // Checkboxes selection state
    const [selectedIds, setSelectedIds] = useState([]);

    // Open action dropdown row ID
    const [activeActionDropdownId, setActiveActionDropdownId] = useState(null);
    const dropdownRef = useRef(null);

    // Modals
    const [showFilters, setShowFilters] = useState(false);
    const [showColumnVisibility, setShowColumnVisibility] = useState(false);
    const columnMenuRef = useRef(null);
    const [isQuickQueryOpen, setIsQuickQueryOpen] = useState(false);
    const [quickQueryInput, setQuickQueryInput] = useState('');
    const [quickQueryResult, setQuickQueryResult] = useState(null);
    const [isQuerying, setIsQuerying] = useState(false);
    const [deleteModalProduct, setDeleteModalProduct] = useState(null);
    const [unitPricesModalProduct, setUnitPricesModalProduct] = useState(null);
    const [stockHistoryModalProduct, setStockHistoryModalProduct] = useState(null);

    // Column visibility settings (Defaults all true)
    const [visibleColumns, setVisibleColumns] = useState({
        image: true,
        actions: true,
        name: true,
        branch: true,
        type: true,
        cost_price: true,
        selling_price: true,
        current_stock: true,
        category: true,
        brand: true,
        tax: true,
        sku: true,
        barcode: true,
        item_no: true,
        supplier_code: true,
        status: true,
    });

    const toggleColumn = (key) => {
        setVisibleColumns((prev) => ({ ...prev, [key]: !prev[key] }));
    };

    // Close dropdowns when clicking outside
    useEffect(() => {
        const handleClickOutside = (event) => {
            if (dropdownRef.current && !dropdownRef.current.contains(event.target)) {
                setActiveActionDropdownId(null);
            }
            if (columnMenuRef.current && !columnMenuRef.current.contains(event.target)) {
                setShowColumnVisibility(false);
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    // Format numbers
    const formatNumber = (num, decimals = 2) => {
        const n = Number(num || 0);
        return n.toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        });
    };

    const applyFilters = (overrides = {}) => {
        const queryParams = {
            search,
            category_id: categoryId,
            brand_id: brandId,
            tracking_type: trackingType,
            warehouse_id: warehouseId,
            is_active: isActive,
            low_stock: lowStock ? 1 : 0,
            per_page: perPage,
            sort_by: sortBy,
            sort_direction: sortDirection,
            ...overrides,
        };

        Object.keys(queryParams).forEach((k) => {
            if (queryParams[k] === '' || queryParams[k] === null || queryParams[k] === undefined) {
                delete queryParams[k];
            }
        });

        router.get('/products', queryParams, {
            preserveState: true,
            preserveScroll: true,
            only: ['products', 'filters', 'stockBalances', 'stockReportMetrics'],
        });
    };

    const handleSort = (field) => {
        const newDirection = sortBy === field && sortDirection === 'asc' ? 'desc' : 'asc';
        setSortBy(field);
        setSortDirection(newDirection);
        applyFilters({ sort_by: field, sort_direction: newDirection });
    };

    const handleResetFilters = () => {
        setSearch('');
        setCategoryId('');
        setBrandId('');
        setTrackingType('');
        setWarehouseId('');
        setIsActive('');
        setLowStock(false);
        setPerPage(25);
        setSortBy('id');
        setSortDirection('desc');
        router.get('/products', {}, {
            only: ['products', 'filters', 'stockBalances', 'stockReportMetrics'],
        });
    };

    // Checkbox handlers
    const productList = products.data || [];
    const allSelected = productList.length > 0 && selectedIds.length === productList.length;

    const handleSelectAll = () => {
        if (allSelected) {
            setSelectedIds([]);
        } else {
            setSelectedIds(productList.map((p) => p.id));
        }
    };

    const handleSelectRow = (id) => {
        setSelectedIds((prev) =>
            prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id]
        );
    };

    // Duplicate Product Handler
    const handleDuplicateProduct = (product) => {
        if (!confirm(`هل أنت متأكد من تكرار وإنشاء نسخة جديدة من المنتج "${product.name}"؟`)) {
            return;
        }
        router.post(`/products/${product.id}/duplicate`, {}, {
            preserveScroll: true,
            onSuccess: () => setActiveActionDropdownId(null),
        });
    };

    // Quick Query
    const handleQuickQuery = async (e) => {
        e?.preventDefault();
        if (!quickQueryInput.trim()) return;

        setIsQuerying(true);
        setQuickQueryResult(null);

        try {
            const res = await fetch(`/products/quick-query?query=${encodeURIComponent(quickQueryInput.trim())}`, {
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            setQuickQueryResult(data);
        } catch {
            setQuickQueryResult({ found: false, message: 'تعذر الاتصال بالخادم.' });
        } finally {
            setIsQuerying(false);
        }
    };

    // Toggle Active
    const handleToggleActive = (productId) => {
        router.post(`/products/${productId}/toggle-active`, {}, {
            preserveScroll: true,
        });
    };

    // Delete
    const handleDeleteProduct = () => {
        if (!deleteModalProduct) return;
        router.delete(`/products/${deleteModalProduct.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleteModalProduct(null),
        });
    };

    // CSV Export
    const exportCSV = () => {
        const rowsToExport = selectedIds.length > 0
            ? productList.filter((p) => selectedIds.includes(p.id))
            : productList;

        if (rowsToExport.length === 0) {
            alert('لا توجد منتجات للتصدير.');
            return;
        }

        const headers = [
            'SKU',
            'اسم المنتج',
            'الفرع',
            'نوع المنتج',
            'سعر الشراء',
            'سعر البيع',
            'المخزون الحالي',
            'الصنف',
            'العلامة التجارية',
            'الضريبة',
            'الباركود',
            'item no',
            'كود المورد',
            'الحالة',
        ];

        const csvRows = [headers.join(',')];

        rowsToExport.forEach((item) => {
            const typeLabel = item.type === 'variable' ? 'متغير' : item.type === 'service' ? 'خدمة' : 'فردي';
            const taxLabel = item.tax ? `${item.tax.name} (${Number(item.tax.rate)}%)` : 'غير خاضع';
            const branchLabel = userBranch?.name || 'الفرع الرئيسي';
            const statusLabel = item.is_active ? 'نشط' : 'معطل';

            const row = [
                `"${item.sku || ''}"`,
                `"${(item.name || '').replace(/"/g, '""')}"`,
                `"${branchLabel}"`,
                `"${typeLabel}"`,
                `"${formatNumber(item.cost_price)}"`,
                `"${formatNumber(item.selling_price)}"`,
                `"${formatNumber(item.current_stock)}"`,
                `"${item.category?.name || ''}"`,
                `"${item.brand?.name || ''}"`,
                `"${taxLabel}"`,
                `"${item.barcode || ''}"`,
                `"${item.item_no || ''}"`,
                `"${item.supplier_product_code || ''}"`,
                `"${statusLabel}"`,
            ];
            csvRows.push(row.join(','));
        });

        // Add UTF-8 BOM so Excel displays Arabic properly
        const csvContent = '\uFEFF' + csvRows.join('\r\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `products_${new Date().toISOString().slice(0, 10)}.csv`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };

    // Excel Export (Tab-delimited format compatible with Excel)
    const exportExcel = () => {
        const rowsToExport = selectedIds.length > 0
            ? productList.filter((p) => selectedIds.includes(p.id))
            : productList;

        if (rowsToExport.length === 0) {
            alert('لا توجد منتجات للتصدير.');
            return;
        }

        const headers = [
            'SKU',
            'اسم المنتج',
            'الفرع',
            'نوع المنتج',
            'سعر الشراء (ر.س)',
            'سعر البيع (ر.س)',
            'المخزون الحالي',
            'الوحدة',
            'الصنف',
            'العلامة التجارية',
            'الضريبة',
            'الباركود',
            'item no',
            'كود المورد',
            'الحالة',
        ];

        let content = '\uFEFF' + headers.join('\t') + '\n';

        rowsToExport.forEach((item) => {
            const typeLabel = item.type === 'variable' ? 'متغير' : item.type === 'service' ? 'خدمة' : 'فردي';
            const taxLabel = item.tax ? `${item.tax.name} (${Number(item.tax.rate)}%)` : 'غير خاضع';
            const branchLabel = userBranch?.name || 'الفرع الرئيسي';
            const statusLabel = item.is_active ? 'نشط' : 'معطل';

            const line = [
                item.sku || '',
                (item.name || '').replace(/[\t\n]/g, ' '),
                branchLabel,
                typeLabel,
                formatNumber(item.cost_price),
                formatNumber(item.selling_price),
                formatNumber(item.current_stock),
                item.unit?.name || '',
                item.category?.name || '',
                item.brand?.name || '',
                taxLabel,
                item.barcode || '',
                item.item_no || '',
                item.supplier_product_code || '',
                statusLabel,
            ].join('\t');

            content += line + '\n';
        });

        const blob = new Blob([content], { type: 'application/vnd.ms-excel;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `products_${new Date().toISOString().slice(0, 10)}.xls`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };

    // Print
    const handlePrint = () => {
        window.print();
    };

    return (
        <AppLayout title="إدارة المنتجات">
            <Head title="قائمة المنتجات ومتابعة المخزون" />

            {/* Flash Messages */}
            {flash?.success && (
                <div className="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold flex items-center justify-between shadow-2xs print:hidden">
                    <span>{flash.success}</span>
                </div>
            )}
            {flash?.error && (
                <div className="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-bold flex items-center justify-between shadow-2xs print:hidden">
                    <span>{flash.error}</span>
                </div>
            )}

            {/* Page Header (Ultra Soft ERP styling) */}
            <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6 print:hidden">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                        <span>الرئيسية</span>
                        <span>/</span>
                        <span>المنتجات</span>
                        <span>/</span>
                        <span className="text-[#1E6CB6] font-bold">إدارة منتجاتك</span>
                    </div>
                    <h1 className="text-2xl font-black text-slate-900 flex items-center gap-2.5">
                        <Package className="text-[#1E6CB6]" size={26} />
                        <span>جميع المنتجات والمخزون</span>
                    </h1>
                </div>

                <div className="flex items-center gap-2.5 flex-wrap">
                    <button
                        onClick={exportExcel}
                        className="flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 font-bold text-sm shadow-2xs transition"
                        title="تحميل ملف Excel"
                    >
                        <FileSpreadsheet size={16} className="text-emerald-600" />
                        <span>تحميل Excel</span>
                    </button>

                    <button
                        onClick={() => {
                            setQuickQueryInput('');
                            setQuickQueryResult(null);
                            setIsQuickQueryOpen(true);
                        }}
                        className="flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-cyan-50 hover:bg-cyan-100 text-cyan-800 border border-cyan-200 font-bold text-sm shadow-2xs transition"
                    >
                        <QrCode size={16} className="text-cyan-700" />
                        <span>شاشة استعلامات</span>
                    </button>

                    {canCreate && (
                        <Link
                            href="/products/create"
                            className="flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-sm shadow-sm hover:shadow transition"
                        >
                            <Plus size={18} />
                            <span>+ إضافة</span>
                        </Link>
                    )}
                </div>
            </div>

            {/* Tabs Navigation (جميع المنتجات / تقرير المخزون) */}
            <div className="flex items-center border-b border-slate-200 mb-6 gap-2 print:hidden">
                <button
                    onClick={() => setActiveTab('products')}
                    className={`flex items-center gap-2 px-5 py-3 text-sm font-bold border-b-2 transition ${
                        activeTab === 'products'
                            ? 'border-[#1E6CB6] text-[#1E6CB6] bg-white rounded-t-xl'
                            : 'border-transparent text-slate-600 hover:text-slate-900'
                    }`}
                >
                    <Boxes size={18} />
                    <span>جميع المنتجات</span>
                    <span className="px-2 py-0.5 rounded-full text-xs bg-blue-100 text-[#1E6CB6] font-mono">
                        {products.total || 0}
                    </span>
                </button>

                <button
                    onClick={() => setActiveTab('stock_report')}
                    className={`flex items-center gap-2 px-5 py-3 text-sm font-bold border-b-2 transition ${
                        activeTab === 'stock_report'
                            ? 'border-[#1E6CB6] text-[#1E6CB6] bg-white rounded-t-xl'
                            : 'border-transparent text-slate-600 hover:text-slate-900'
                    }`}
                >
                    <WarehouseIcon size={18} />
                    <span>تقرير المخزون</span>
                    <span className="px-2 py-0.5 rounded-full text-xs bg-emerald-100 text-emerald-800 font-mono">
                        {stockReportMetrics.total_items || 0}
                    </span>
                </button>
            </div>

            {/* ============================================================ */}
            {/* TAB 1: ALL PRODUCTS                                          */}
            {/* ============================================================ */}
            {activeTab === 'products' && (
                <div className="space-y-6">
                    {/* Collapsible Filter & Search Container */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4 print:hidden">
                        <div className="flex flex-col md:flex-row gap-3 items-center justify-between">
                            {/* Search Box */}
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    applyFilters();
                                }}
                                className="relative w-full md:w-96"
                            >
                                <Search className="absolute right-3.5 top-3 text-slate-400" size={18} />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="أدخل اسم المنتج / SKU / مسح الباركوود..."
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-10 pl-4 py-2.5 text-sm font-semibold text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                            </form>

                            {/* Action Buttons Toolbar: Filter, CSV, Excel, Print, Column Visibility */}
                            <div className="flex items-center gap-2 w-full md:w-auto flex-wrap justify-end">
                                <button
                                    type="button"
                                    onClick={() => setShowFilters(!showFilters)}
                                    className={`flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-bold border transition ${
                                        showFilters
                                            ? 'bg-[#1E6CB6] text-white border-[#1E6CB6] shadow-2xs'
                                            : 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200'
                                    }`}
                                >
                                    <Filter size={16} />
                                    <span>التصفية</span>
                                </button>

                                <div className="flex items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200 text-slate-700">
                                    <button
                                        type="button"
                                        onClick={exportCSV}
                                        title="تصدير إلى CSV"
                                        className="px-3 py-1.5 rounded-lg hover:bg-white text-slate-700 font-bold text-sm flex items-center gap-1 transition"
                                    >
                                        <FileText size={15} className="text-blue-600" />
                                        <span>تصدير إلى CSV</span>
                                    </button>
                                    <button
                                        type="button"
                                        onClick={exportExcel}
                                        title="تصدير إلى Excel"
                                        className="px-3 py-1.5 rounded-lg hover:bg-white text-slate-700 font-bold text-sm flex items-center gap-1 transition"
                                    >
                                        <FileSpreadsheet size={15} className="text-emerald-600" />
                                        <span>تصدير إلى Excel</span>
                                    </button>
                                    <button
                                        type="button"
                                        onClick={handlePrint}
                                        title="طباعة الجدول"
                                        className="px-3 py-1.5 rounded-lg hover:bg-white text-slate-700 font-bold text-sm flex items-center gap-1 transition"
                                    >
                                        <Printer size={15} className="text-slate-700" />
                                        <span>طباعة</span>
                                    </button>

                                    {/* Column Visibility Dropdown */}
                                    <div className="relative" ref={columnMenuRef}>
                                        <button
                                            type="button"
                                            onClick={() => setShowColumnVisibility(!showColumnVisibility)}
                                            className="px-3 py-1.5 rounded-lg hover:bg-white text-slate-700 font-bold text-sm flex items-center gap-1 transition"
                                        >
                                            <Columns3 size={15} className="text-indigo-600" />
                                            <span>رؤية العمود</span>
                                            <ChevronDown size={14} />
                                        </button>

                                        {showColumnVisibility && (
                                            <div className="absolute left-0 mt-2 w-64 bg-white border border-slate-200 rounded-2xl shadow-xl p-3 z-50 text-right space-y-1.5 max-h-80 overflow-y-auto">
                                                <div className="text-xs font-bold text-slate-500 pb-1.5 border-b border-slate-100">
                                                    إظهار / إخفاء أعمدة الجدول:
                                                </div>
                                                {[
                                                    { key: 'image', label: 'صورة المنتج' },
                                                    { key: 'actions', label: 'زر خيار' },
                                                    { key: 'name', label: 'المنتج' },
                                                    { key: 'branch', label: 'الفرع' },
                                                    { key: 'type', label: 'نوع المنتج' },
                                                    { key: 'cost_price', label: 'سعر شراء الوحدة' },
                                                    { key: 'selling_price', label: 'سعر البيع' },
                                                    { key: 'current_stock', label: 'المخزون الحالي' },
                                                    { key: 'category', label: 'الصنف' },
                                                    { key: 'brand', label: 'العلامة التجارية' },
                                                    { key: 'tax', label: 'الضريبة' },
                                                    { key: 'sku', label: 'SKU' },
                                                    { key: 'barcode', label: 'باركوود' },
                                                    { key: 'item_no', label: 'item no' },
                                                    { key: 'supplier_code', label: 'كود المورد' },
                                                    { key: 'status', label: 'الحالة' },
                                                ].map((col) => (
                                                    <label
                                                        key={col.key}
                                                        className="flex items-center gap-2 p-1.5 hover:bg-slate-50 rounded-lg cursor-pointer text-sm font-semibold text-slate-800"
                                                    >
                                                        <input
                                                            type="checkbox"
                                                            checked={visibleColumns[col.key]}
                                                            onChange={() => toggleColumn(col.key)}
                                                            className="w-4 h-4 rounded text-[#1E6CB6] border-slate-300 focus:ring-0"
                                                        />
                                                        <span>{col.label}</span>
                                                    </label>
                                                ))}
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {/* Collapsible Filter Inputs */}
                        {showFilters && (
                            <div className="pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                                <div>
                                    <label className="block text-sm font-bold text-slate-700 mb-1">الصنف</label>
                                    <select
                                        value={categoryId}
                                        onChange={(e) => setCategoryId(e.target.value)}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                    >
                                        <option value="">كل الأصناف</option>
                                        {categories.map((c) => (
                                            <option key={c.id} value={c.id}>{c.name}</option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className="block text-sm font-bold text-slate-700 mb-1">العلامة التجارية</label>
                                    <select
                                        value={brandId}
                                        onChange={(e) => setBrandId(e.target.value)}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                    >
                                        <option value="">كل العلامات</option>
                                        {brands.map((b) => (
                                            <option key={b.id} value={b.id}>{b.name}</option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className="block text-sm font-bold text-slate-700 mb-1">نوع التتبع</label>
                                    <select
                                        value={trackingType}
                                        onChange={(e) => setTrackingType(e.target.value)}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                    >
                                        <option value="">الكل</option>
                                        <option value="none">كمية فقط (none)</option>
                                        <option value="serial">سيريال / IMEI (serial)</option>
                                    </select>
                                </div>

                                <div>
                                    <label className="block text-sm font-bold text-slate-700 mb-1">المستودع</label>
                                    <select
                                        value={warehouseId}
                                        onChange={(e) => setWarehouseId(e.target.value)}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                    >
                                        <option value="">كل المستودعات</option>
                                        {warehouses.map((w) => (
                                            <option key={w.id} value={w.id}>{w.name}</option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className="block text-sm font-bold text-slate-700 mb-1">الحالة</label>
                                    <select
                                        value={isActive}
                                        onChange={(e) => setIsActive(e.target.value)}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                    >
                                        <option value="">الكل</option>
                                        <option value="1">نشط</option>
                                        <option value="0">غير نشط</option>
                                    </select>
                                </div>

                                <div className="flex flex-col justify-end gap-2">
                                    <label className="flex items-center gap-2 cursor-pointer pb-1">
                                        <input
                                            type="checkbox"
                                            checked={lowStock}
                                            onChange={(e) => setLowStock(e.target.checked)}
                                            className="w-4 h-4 rounded border-slate-300 text-[#1E6CB6] focus:ring-0"
                                        />
                                        <span className="text-sm font-bold text-amber-600">مخزون منخفض فقط</span>
                                    </label>
                                    <div className="flex gap-2">
                                        <button
                                            type="button"
                                            onClick={() => applyFilters()}
                                            className="flex-1 bg-[#1E6CB6] hover:bg-[#15528A] text-white font-bold py-2 rounded-xl text-sm transition shadow-2xs"
                                        >
                                            تطبيق
                                        </button>
                                        <button
                                            type="button"
                                            onClick={handleResetFilters}
                                            className="p-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition border border-slate-200"
                                            title="إعادة تعيين"
                                        >
                                            <RotateCcw size={18} />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Selection Counter Bar */}
                    {selectedIds.length > 0 && (
                        <div className="bg-blue-50 border border-blue-200 rounded-2xl p-3 px-5 flex items-center justify-between text-sm font-bold text-[#1E6CB6] shadow-2xs print:hidden">
                            <div className="flex items-center gap-2">
                                <CheckSquare size={18} />
                                <span>تم تحديد {selectedIds.length} منتج من أصل {productList.length} في الصفحة الحالية</span>
                            </div>
                            <div className="flex items-center gap-2">
                                <button
                                    onClick={exportCSV}
                                    className="px-3 py-1 rounded-lg bg-white border border-blue-200 text-[#1E6CB6] hover:bg-blue-100 text-xs font-bold transition"
                                >
                                    تصدير المحدد (CSV)
                                </button>
                                <button
                                    onClick={() => setSelectedIds([])}
                                    className="text-xs text-slate-500 hover:text-slate-800 underline"
                                >
                                    إلغاء التحديد
                                </button>
                            </div>
                        </div>
                    )}

                    {/* Products Table (Ultra Soft ERP Columns) */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                        <div className="overflow-x-auto">
                            <table className="w-full text-right text-sm text-slate-800">
                                <thead className="bg-slate-50 text-slate-700 font-black border-b border-slate-200 uppercase tracking-wide">
                                    <tr>
                                        {/* Selection Checkbox */}
                                        <th className="py-3.5 px-3 text-center w-10">
                                            <input
                                                type="checkbox"
                                                checked={allSelected}
                                                onChange={handleSelectAll}
                                                className="w-4 h-4 rounded border-slate-300 text-[#1E6CB6] focus:ring-0 cursor-pointer"
                                                title="تحديد الكل"
                                            />
                                        </th>

                                        {visibleColumns.image && (
                                            <th className="py-3.5 px-3 text-center w-14">صورة المنتج</th>
                                        )}

                                        {visibleColumns.actions && (
                                            <th className="py-3.5 px-3 text-center w-28">خيار</th>
                                        )}

                                        {visibleColumns.name && (
                                            <th
                                                onClick={() => handleSort('name')}
                                                className="py-3.5 px-4 cursor-pointer hover:text-slate-900 transition"
                                            >
                                                <div className="flex items-center gap-1.5">
                                                    <span>المنتج</span>
                                                    <ArrowUpDown size={14} />
                                                </div>
                                            </th>
                                        )}

                                        {visibleColumns.branch && (
                                            <th className="py-3.5 px-4">الفرع</th>
                                        )}

                                        {visibleColumns.type && (
                                            <th
                                                onClick={() => handleSort('type')}
                                                className="py-3.5 px-4 cursor-pointer hover:text-slate-900 transition"
                                            >
                                                <div className="flex items-center gap-1.5">
                                                    <span>نوع المنتج</span>
                                                    <ArrowUpDown size={14} />
                                                </div>
                                            </th>
                                        )}

                                        {visibleColumns.cost_price && (
                                            <th
                                                onClick={() => handleSort('cost_price')}
                                                className="py-3.5 px-4 cursor-pointer hover:text-slate-900 transition"
                                            >
                                                <div className="flex items-center gap-1.5">
                                                    <span>سعر شراء الوحدة</span>
                                                    <ArrowUpDown size={14} />
                                                </div>
                                            </th>
                                        )}

                                        {visibleColumns.selling_price && (
                                            <th
                                                onClick={() => handleSort('selling_price')}
                                                className="py-3.5 px-4 cursor-pointer hover:text-slate-900 transition"
                                            >
                                                <div className="flex items-center gap-1.5">
                                                    <span>سعر البيع</span>
                                                    <ArrowUpDown size={14} />
                                                </div>
                                            </th>
                                        )}

                                        {visibleColumns.current_stock && (
                                            <th
                                                onClick={() => handleSort('current_stock')}
                                                className="py-3.5 px-4 cursor-pointer hover:text-slate-900 transition"
                                            >
                                                <div className="flex items-center gap-1.5">
                                                    <span>المخزون الحالي</span>
                                                    <ArrowUpDown size={14} />
                                                </div>
                                            </th>
                                        )}

                                        {visibleColumns.category && (
                                            <th className="py-3.5 px-4">الصنف</th>
                                        )}

                                        {visibleColumns.brand && (
                                            <th className="py-3.5 px-4">العلامة التجارية</th>
                                        )}

                                        {visibleColumns.tax && (
                                            <th className="py-3.5 px-4">الضريبة</th>
                                        )}

                                        {visibleColumns.sku && (
                                            <th
                                                onClick={() => handleSort('sku')}
                                                className="py-3.5 px-4 cursor-pointer hover:text-slate-900 transition"
                                            >
                                                <div className="flex items-center gap-1.5">
                                                    <span>SKU</span>
                                                    <ArrowUpDown size={14} />
                                                </div>
                                            </th>
                                        )}

                                        {visibleColumns.barcode && (
                                            <th className="py-3.5 px-4">باركوود</th>
                                        )}

                                        {visibleColumns.item_no && (
                                            <th
                                                onClick={() => handleSort('item_no')}
                                                className="py-3.5 px-4 cursor-pointer hover:text-slate-900 transition"
                                            >
                                                <div className="flex items-center gap-1.5">
                                                    <span>item no</span>
                                                    <ArrowUpDown size={14} />
                                                </div>
                                            </th>
                                        )}

                                        {visibleColumns.supplier_code && (
                                            <th
                                                onClick={() => handleSort('supplier_product_code')}
                                                className="py-3.5 px-4 cursor-pointer hover:text-slate-900 transition"
                                            >
                                                <div className="flex items-center gap-1.5">
                                                    <span>كود المورد</span>
                                                    <ArrowUpDown size={14} />
                                                </div>
                                            </th>
                                        )}

                                        {visibleColumns.status && (
                                            <th className="py-3.5 px-4 text-center">الحالة</th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {productList.length > 0 ? (
                                        productList.map((item) => {
                                            const stockNum = Number(item.current_stock || 0);
                                            const isLow = stockNum <= Number(item.reorder_level || 0);
                                            const isSelected = selectedIds.includes(item.id);
                                            const isDropdownOpen = activeActionDropdownId === item.id;

                                            return (
                                                <tr
                                                    key={item.id}
                                                    className={`hover:bg-blue-50/30 transition ${
                                                        isSelected ? 'bg-blue-50/50' : ''
                                                    }`}
                                                >
                                                    {/* Row Checkbox */}
                                                    <td className="py-3 px-3 text-center">
                                                        <input
                                                            type="checkbox"
                                                            checked={isSelected}
                                                            onChange={() => handleSelectRow(item.id)}
                                                            className="w-4 h-4 rounded border-slate-300 text-[#1E6CB6] focus:ring-0 cursor-pointer"
                                                        />
                                                    </td>

                                                    {/* Image */}
                                                    {visibleColumns.image && (
                                                        <td className="py-3 px-3 text-center">
                                                            {item.image ? (
                                                                <img
                                                                    src={item.image}
                                                                    alt={item.name}
                                                                    className="w-10 h-10 rounded-xl object-cover mx-auto border border-slate-200"
                                                                />
                                                            ) : (
                                                                <div className="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 mx-auto">
                                                                    <Package size={18} />
                                                                </div>
                                                            )}
                                                        </td>
                                                    )}

                                                    {/* "خيار" Action Dropdown */}
                                                    {visibleColumns.actions && (
                                                        <td className="py-3 px-3 text-center relative">
                                                            <div className="inline-block text-right">
                                                                <button
                                                                    type="button"
                                                                    onClick={(e) => {
                                                                        e.stopPropagation();
                                                                        setActiveActionDropdownId(
                                                                            isDropdownOpen ? null : item.id
                                                                        );
                                                                    }}
                                                                    className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#1E6CB6] hover:bg-[#15528A] text-white text-xs font-bold shadow-2xs transition"
                                                                >
                                                                    <span>خيار</span>
                                                                    <ChevronDown size={14} />
                                                                </button>

                                                                {/* Dropdown Menu */}
                                                                {isDropdownOpen && (
                                                                    <div
                                                                        ref={dropdownRef}
                                                                        className="absolute right-0 mt-1.5 w-60 bg-white border border-slate-200 rounded-2xl shadow-2xl py-2 z-50 text-right divide-y divide-slate-100"
                                                                    >
                                                                        <div className="py-1">
                                                                            {/* عرض */}
                                                                            <Link
                                                                                href={`/products/${item.id}`}
                                                                                className="flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:text-[#1E6CB6] transition"
                                                                            >
                                                                                <Eye size={15} className="text-slate-500" />
                                                                                <span>عرض</span>
                                                                            </Link>

                                                                            {/* تعديل */}
                                                                            {canEdit && (
                                                                                <Link
                                                                                    href={`/products/${item.id}/edit`}
                                                                                    className="flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:text-emerald-700 transition"
                                                                                >
                                                                                    <Edit size={15} className="text-slate-500" />
                                                                                    <span>تعديل</span>
                                                                                </Link>
                                                                            )}

                                                                            {/* حذف */}
                                                                            {canDelete && (
                                                                                <button
                                                                                    type="button"
                                                                                    onClick={() => {
                                                                                        setActiveActionDropdownId(null);
                                                                                        setDeleteModalProduct(item);
                                                                                    }}
                                                                                    className="w-full flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50 transition"
                                                                                >
                                                                                    <Trash2 size={15} />
                                                                                    <span>حذف</span>
                                                                                </button>
                                                                            )}
                                                                        </div>

                                                                        <div className="py-1">
                                                                            {/* الملصقات */}
                                                                            <Link
                                                                                href={`/products/print-labels?product_id=${item.id}`}
                                                                                className="flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:text-indigo-600 transition"
                                                                            >
                                                                                <Barcode size={15} className="text-slate-500" />
                                                                                <span>الملصقات</span>
                                                                            </Link>

                                                                            {/* إضافة / تحرير المخزون الافتتاحي */}
                                                                            <Link
                                                                                href={`/products/add-opening-stock?product_id=${item.id}`}
                                                                                className="flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:text-amber-600 transition"
                                                                            >
                                                                                <Package size={15} className="text-slate-500" />
                                                                                <span>إضافة / تحرير المخزون الافتتاحي</span>
                                                                            </Link>

                                                                            {/* سجل مخزون المنتج */}
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => {
                                                                                    setActiveActionDropdownId(null);
                                                                                    setStockHistoryModalProduct(item);
                                                                                }}
                                                                                className="w-full flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:text-blue-600 transition"
                                                                            >
                                                                                <History size={15} className="text-slate-500" />
                                                                                <span>سجل مخزون المنتج</span>
                                                                            </button>

                                                                            {/* أسعار الوحدات */}
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => {
                                                                                    setActiveActionDropdownId(null);
                                                                                    setUnitPricesModalProduct(item);
                                                                                }}
                                                                                className="w-full flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:text-emerald-700 transition"
                                                                            >
                                                                                <DollarSign size={15} className="text-slate-500" />
                                                                                <span>أسعار الوحدات</span>
                                                                            </button>

                                                                            {/* مجموعة الأسعار */}
                                                                            <Link
                                                                                href="/products/selling-price-groups"
                                                                                className="flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:text-indigo-600 transition"
                                                                            >
                                                                                <Layers size={15} className="text-slate-500" />
                                                                                <span>مجموعة الأسعار</span>
                                                                            </Link>

                                                                            {/* منتج مكرر (يعمل فعلاً) */}
                                                                            {canCreate && (
                                                                                <button
                                                                                    type="button"
                                                                                    onClick={() => handleDuplicateProduct(item)}
                                                                                    className="w-full flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-amber-50 hover:text-amber-800 transition"
                                                                                >
                                                                                    <Copy size={15} className="text-amber-600" />
                                                                                    <span className="font-bold">منتج مكرر (نسخ)</span>
                                                                                </button>
                                                                            )}
                                                                        </div>
                                                                    </div>
                                                                )}
                                                            </div>
                                                        </td>
                                                    )}

                                                    {/* Name */}
                                                    {visibleColumns.name && (
                                                        <td className="py-3 px-4">
                                                            <div className="font-bold text-slate-900 text-sm">
                                                                <Link href={`/products/${item.id}`} className="hover:text-[#1E6CB6] hover:underline">
                                                                    {item.name}
                                                                </Link>
                                                            </div>
                                                            <div className="text-slate-500 text-xs mt-0.5 flex items-center gap-2">
                                                                {item.tracking_type === 'serial' && (
                                                                    <span className="inline-flex items-center gap-1 text-cyan-700 font-bold">
                                                                        <Smartphone size={12} />
                                                                        <span>سيريال / IMEI</span>
                                                                    </span>
                                                                )}
                                                                {item.type === 'variable' && (
                                                                    <span className="text-amber-600 font-semibold">
                                                                        ({item.variations?.length || 0} تباين)
                                                                    </span>
                                                                )}
                                                            </div>
                                                        </td>
                                                    )}

                                                    {/* Branch */}
                                                    {visibleColumns.branch && (
                                                        <td className="py-3 px-4 text-sm font-medium text-slate-700">
                                                            <div className="flex items-center gap-1.5">
                                                                <Building2 size={14} className="text-slate-400" />
                                                                <span>{userBranch?.name || 'الفرع الرئيسي'}</span>
                                                            </div>
                                                        </td>
                                                    )}

                                                    {/* Product Type (فردي، متغير، خدمة) - Independent Column */}
                                                    {visibleColumns.type && (
                                                        <td className="py-3 px-4">
                                                            {item.type === 'variable' ? (
                                                                <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                                    متغير
                                                                </span>
                                                            ) : item.type === 'service' ? (
                                                                <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                                                    خدمة
                                                                </span>
                                                            ) : (
                                                                <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                                                    فردي
                                                                </span>
                                                            )}
                                                        </td>
                                                    )}

                                                    {/* Cost Price */}
                                                    {visibleColumns.cost_price && (
                                                        <td className="py-3 px-4 font-mono text-sm font-bold text-slate-700">
                                                            {formatNumber(item.cost_price)} <span className="text-xs text-slate-400 font-normal">ر.س</span>
                                                        </td>
                                                    )}

                                                    {/* Selling Price */}
                                                    {visibleColumns.selling_price && (
                                                        <td className="py-3 px-4 font-mono text-sm font-black text-emerald-700">
                                                            {formatNumber(item.selling_price)} <span className="text-xs text-slate-400 font-normal">ر.س</span>
                                                        </td>
                                                    )}

                                                    {/* Current Stock */}
                                                    {visibleColumns.current_stock && (
                                                        <td className="py-3 px-4">
                                                            <div className="flex items-center gap-1.5">
                                                                <span
                                                                    className={`font-mono text-sm font-black ${
                                                                        isLow ? 'text-rose-600' : 'text-slate-900'
                                                                    }`}
                                                                >
                                                                    {item.tracking_type === 'serial'
                                                                        ? Math.round(stockNum)
                                                                        : formatNumber(stockNum)}
                                                                </span>
                                                                <span className="text-slate-500 text-xs font-medium">
                                                                    {item.unit?.name || 'قطعة'}
                                                                </span>
                                                                {isLow && (
                                                                    <span title="مخزون منخفض تحت حد الطلب">
                                                                        <AlertTriangle size={15} className="text-amber-500 inline" />
                                                                    </span>
                                                                )}
                                                            </div>
                                                        </td>
                                                    )}

                                                    {/* Category */}
                                                    {visibleColumns.category && (
                                                        <td className="py-3 px-4 text-sm font-medium text-slate-700">
                                                            {item.category?.name || '—'}
                                                        </td>
                                                    )}

                                                    {/* Brand */}
                                                    {visibleColumns.brand && (
                                                        <td className="py-3 px-4 text-sm font-medium text-slate-700">
                                                            {item.brand?.name || '—'}
                                                        </td>
                                                    )}

                                                    {/* Tax */}
                                                    {visibleColumns.tax && (
                                                        <td className="py-3 px-4 text-sm font-medium text-slate-600">
                                                            {item.tax ? (
                                                                <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-xs font-bold border border-slate-200">
                                                                    {item.tax.name} ({Number(item.tax.rate)}%)
                                                                </span>
                                                            ) : (
                                                                <span className="text-slate-400 text-xs">غير خاضع</span>
                                                            )}
                                                        </td>
                                                    )}

                                                    {/* SKU */}
                                                    {visibleColumns.sku && (
                                                        <td className="py-3 px-4 font-mono text-sm font-bold text-[#1E6CB6]">
                                                            {item.sku}
                                                        </td>
                                                    )}

                                                    {/* Barcode */}
                                                    {visibleColumns.barcode && (
                                                        <td className="py-3 px-4 font-mono text-sm text-slate-600">
                                                            {item.barcode || '—'}
                                                        </td>
                                                    )}

                                                    {/* item no */}
                                                    {visibleColumns.item_no && (
                                                        <td className="py-3 px-4 font-mono text-sm text-slate-700">
                                                            {item.item_no || '—'}
                                                        </td>
                                                    )}

                                                    {/* Supplier Product Code */}
                                                    {visibleColumns.supplier_code && (
                                                        <td className="py-3 px-4 font-mono text-sm text-slate-700">
                                                            {item.supplier_product_code || '—'}
                                                        </td>
                                                    )}

                                                    {/* Status Toggle */}
                                                    {visibleColumns.status && (
                                                        <td className="py-3 px-4 text-center">
                                                            <button
                                                                onClick={() => canEdit && handleToggleActive(item.id)}
                                                                disabled={!canEdit}
                                                                className={`px-3 py-1 rounded-full text-xs font-bold border transition ${
                                                                    item.is_active
                                                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'
                                                                        : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'
                                                                }`}
                                                            >
                                                                {item.is_active ? 'نشط' : 'معطل'}
                                                            </button>
                                                        </td>
                                                    )}
                                                </tr>
                                            );
                                        })
                                    ) : (
                                        <tr>
                                            <td colSpan={17} className="py-12 text-center text-slate-500 text-sm font-bold">
                                                <div className="flex flex-col items-center justify-center gap-2">
                                                    <Package size={40} className="text-slate-300" />
                                                    <span>لا توجد منتجات مسجلة تطابق معايير البحث الحالية.</span>
                                                </div>
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {/* Pagination */}
                        {products.links && products.links.length > 3 && (
                            <div className="p-4 bg-slate-50/70 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4 print:hidden">
                                <div className="text-sm font-medium text-slate-600">
                                    عرض {products.from || 0} إلى {products.to || 0} من أصل {products.total || 0} منتج
                                </div>

                                <div className="flex items-center gap-1">
                                    {products.links.map((link, idx) => (
                                        <Link
                                            key={idx}
                                            href={link.url || '#'}
                                            preserveScroll
                                            className={`px-3.5 py-1.5 rounded-lg text-sm font-bold transition ${
                                                link.active
                                                    ? 'bg-[#1E6CB6] text-white shadow-2xs'
                                                    : !link.url
                                                    ? 'text-slate-400 cursor-not-allowed bg-transparent'
                                                    : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'
                                            }`}
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                        />
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            )}

            {/* ============================================================ */}
            {/* TAB 2: STOCK REPORT (تقرير المخزون من stock_balances)       */}
            {/* ============================================================ */}
            {activeTab === 'stock_report' && (
                <div className="space-y-6">
                    {/* Stock KPI Cards */}
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-sm font-bold text-slate-600">إجمالي أصناف المخزون</span>
                                <div className="p-2.5 rounded-xl bg-blue-50 text-blue-600 border border-blue-100">
                                    <Boxes size={20} />
                                </div>
                            </div>
                            <div className="text-2xl font-black text-slate-900 font-mono">
                                {formatNumber(stockReportMetrics.total_items, 0)}
                            </div>
                            <div className="text-xs text-slate-500 mt-1 font-medium">سجلات أرصدة إيجابية</div>
                        </div>

                        <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-sm font-bold text-slate-600">إجمالي الكميات المتوفرة</span>
                                <div className="p-2.5 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100">
                                    <Package size={20} />
                                </div>
                            </div>
                            <div className="text-2xl font-black text-emerald-700 font-mono">
                                {formatNumber(stockReportMetrics.total_quantity, 2)}
                            </div>
                            <div className="text-xs text-slate-500 mt-1 font-medium">قطع ووحدات في كافة المخازن</div>
                        </div>

                        <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-sm font-bold text-slate-600">القيمة التقديرية للمخزون</span>
                                <div className="p-2.5 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100">
                                    <DollarSign size={20} />
                                </div>
                            </div>
                            <div className="text-2xl font-black text-indigo-700 font-mono">
                                {formatNumber(stockReportMetrics.total_value, 2)} <span className="text-sm font-normal text-slate-500">ر.س</span>
                            </div>
                            <div className="text-xs text-slate-500 mt-1 font-medium">بحسب متوسط التكلفة المرجح</div>
                        </div>

                        <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-sm font-bold text-slate-600">أصناف قاربت على النفاد</span>
                                <div className="p-2.5 rounded-xl bg-amber-50 text-amber-600 border border-amber-100">
                                    <AlertTriangle size={20} />
                                </div>
                            </div>
                            <div className="text-2xl font-black text-amber-600 font-mono">
                                {formatNumber(stockReportMetrics.low_stock_count, 0)}
                            </div>
                            <div className="text-xs text-slate-500 mt-1 font-medium">أقل من أو يساوي حد الطلب</div>
                        </div>
                    </div>

                    {/* Stock Balances Summary Table */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                        <div className="p-5 border-b border-slate-200 flex items-center justify-between flex-wrap gap-3">
                            <h3 className="text-base font-black text-slate-900 flex items-center gap-2">
                                <WarehouseIcon size={20} className="text-[#1E6CB6]" />
                                <span>ملخص أرصدة المخزون حسب المستودع والمنتج</span>
                            </h3>

                            <div className="flex items-center gap-2">
                                <button
                                    onClick={handlePrint}
                                    className="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-bold transition flex items-center gap-1.5"
                                >
                                    <Printer size={15} />
                                    <span>طباعة التقرير</span>
                                </button>
                            </div>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full text-right text-sm text-slate-800">
                                <thead className="bg-slate-50 text-slate-700 font-black border-b border-slate-200 uppercase tracking-wide">
                                    <tr>
                                        <th className="py-3.5 px-4">#</th>
                                        <th className="py-3.5 px-4">المنتج / الصنف</th>
                                        <th className="py-3.5 px-4">رمز SKU</th>
                                        <th className="py-3.5 px-4">المستودع</th>
                                        <th className="py-3.5 px-4">الفرع</th>
                                        <th className="py-3.5 px-4">الكمية الحالية</th>
                                        <th className="py-3.5 px-4">الوحدة</th>
                                        <th className="py-3.5 px-4">متوسط التكلفة</th>
                                        <th className="py-3.5 px-4">إجمالي القيمة</th>
                                        <th className="py-3.5 px-4">حد الطلب</th>
                                        <th className="py-3.5 px-4 text-center">حالة الرصيد</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {stockBalances.data && stockBalances.data.length > 0 ? (
                                        stockBalances.data.map((bal, idx) => {
                                            const qty = Number(bal.quantity || 0);
                                            const avgCost = Number(bal.avg_cost || 0);
                                            const totalVal = qty * avgCost;
                                            const reorderLevel = Number(bal.product?.reorder_level || 0);
                                            const isLow = qty <= reorderLevel;

                                            return (
                                                <tr key={bal.id || idx} className="hover:bg-slate-50/70 transition">
                                                    <td className="py-3 px-4 font-mono text-xs text-slate-400">
                                                        {idx + 1}
                                                    </td>
                                                    <td className="py-3 px-4 font-bold text-slate-900">
                                                        {bal.product?.name || '—'}
                                                        {bal.variation && (
                                                            <div className="text-xs text-slate-500 font-normal">
                                                                السمة: {bal.variation.name}
                                                            </div>
                                                        )}
                                                    </td>
                                                    <td className="py-3 px-4 font-mono font-bold text-[#1E6CB6]">
                                                        {bal.variation?.sku || bal.product?.sku || '—'}
                                                    </td>
                                                    <td className="py-3 px-4 font-medium text-slate-700">
                                                        {bal.warehouse?.name || '—'}
                                                    </td>
                                                    <td className="py-3 px-4 font-medium text-slate-600">
                                                        {bal.warehouse?.branch?.name || userBranch?.name || 'الفرع الرئيسي'}
                                                    </td>
                                                    <td className="py-3 px-4 font-mono font-black text-slate-900">
                                                        {formatNumber(qty, 2)}
                                                    </td>
                                                    <td className="py-3 px-4 text-xs font-semibold text-slate-500">
                                                        {bal.product?.unit?.name || 'قطعة'}
                                                    </td>
                                                    <td className="py-3 px-4 font-mono text-sm font-semibold text-slate-700">
                                                        {formatNumber(avgCost, 2)} <span className="text-xs text-slate-400">ر.س</span>
                                                    </td>
                                                    <td className="py-3 px-4 font-mono text-sm font-black text-emerald-700">
                                                        {formatNumber(totalVal, 2)} <span className="text-xs text-slate-400">ر.س</span>
                                                    </td>
                                                    <td className="py-3 px-4 font-mono text-sm text-slate-600">
                                                        {formatNumber(reorderLevel, 2)}
                                                    </td>
                                                    <td className="py-3 px-4 text-center">
                                                        {qty <= 0 ? (
                                                            <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                                نفد
                                                            </span>
                                                        ) : isLow ? (
                                                            <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                                منخفض
                                                            </span>
                                                        ) : (
                                                            <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                                متوفر
                                                            </span>
                                                        )}
                                                    </td>
                                                </tr>
                                            );
                                        })
                                    ) : (
                                        <tr>
                                            <td colSpan={11} className="py-12 text-center text-slate-500 text-sm font-bold">
                                                لا توجد أرصدة مخزنية مسجلة حالياً في المستودعات المحددة.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {/* Stock Pagination */}
                        {stockBalances.links && stockBalances.links.length > 3 && (
                            <div className="p-4 bg-slate-50/70 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4 print:hidden">
                                <div className="text-sm font-medium text-slate-600">
                                    عرض {stockBalances.from || 0} إلى {stockBalances.to || 0} من أصل {stockBalances.total || 0} سجل مخزني
                                </div>

                                <div className="flex items-center gap-1">
                                    {stockBalances.links.map((link, idx) => (
                                        <Link
                                            key={idx}
                                            href={link.url || '#'}
                                            preserveScroll
                                            className={`px-3.5 py-1.5 rounded-lg text-sm font-bold transition ${
                                                link.active
                                                    ? 'bg-[#1E6CB6] text-white shadow-2xs'
                                                    : !link.url
                                                    ? 'text-slate-400 cursor-not-allowed bg-transparent'
                                                    : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'
                                            }`}
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                        />
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            )}

            {/* ============================================================ */}
            {/* MODAL 1: UNIT PRICES (أسعار الوحدات)                          */}
            {/* ============================================================ */}
            {unitPricesModalProduct && (
                <div className="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white border border-slate-200 rounded-2xl w-full max-w-lg p-6 shadow-2xl relative">
                        <div className="flex items-center justify-between pb-3 border-b border-slate-200 mb-4">
                            <h3 className="text-base font-black text-slate-900 flex items-center gap-2">
                                <DollarSign className="text-emerald-600" size={20} />
                                <span>أسعار الوحدات للمنتج</span>
                            </h3>
                            <button
                                onClick={() => setUnitPricesModalProduct(null)}
                                className="text-slate-400 hover:text-slate-700 p-1 rounded-lg hover:bg-slate-100"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <div className="space-y-4 text-sm">
                            <div className="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                                <div className="font-bold text-slate-900 text-base">{unitPricesModalProduct.name}</div>
                                <div className="text-xs text-slate-500 font-mono">SKU: {unitPricesModalProduct.sku}</div>
                            </div>

                            <div className="grid grid-cols-2 gap-3">
                                <div className="p-4 rounded-xl bg-blue-50/50 border border-blue-200">
                                    <span className="text-xs font-bold text-blue-800 block mb-1">الوحدة الأساسية</span>
                                    <span className="font-bold text-slate-900">{unitPricesModalProduct.unit?.name || 'قطعة'}</span>
                                    <div className="mt-2 text-xs text-slate-500">سعر البيع:</div>
                                    <div className="font-mono font-black text-emerald-700 text-lg">
                                        {formatNumber(unitPricesModalProduct.selling_price)} ر.س
                                    </div>
                                </div>

                                <div className="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                    <span className="text-xs font-bold text-slate-600 block mb-1">سعر التكلفة (الشراء)</span>
                                    <span className="font-bold text-slate-900">{unitPricesModalProduct.unit?.name || 'قطعة'}</span>
                                    <div className="mt-2 text-xs text-slate-500">التكلفة الافتراضية:</div>
                                    <div className="font-mono font-black text-slate-800 text-lg">
                                        {formatNumber(unitPricesModalProduct.cost_price)} ر.س
                                    </div>
                                </div>
                            </div>

                            {unitPricesModalProduct.variations && unitPricesModalProduct.variations.length > 0 && (
                                <div className="pt-2">
                                    <h4 className="font-bold text-slate-800 text-sm mb-2">أسعار تباينات المنتج:</h4>
                                    <div className="space-y-1.5 max-h-48 overflow-y-auto">
                                        {unitPricesModalProduct.variations.map((v) => (
                                            <div key={v.id} className="p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between text-xs">
                                                <div>
                                                    <span className="font-bold text-slate-900">{v.name}</span>
                                                    <span className="font-mono text-slate-500 mr-2">({v.sku})</span>
                                                </div>
                                                <div className="font-mono font-bold text-emerald-700">
                                                    {formatNumber(v.selling_price)} ر.س
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}
                        </div>

                        <div className="mt-6 flex justify-end">
                            <button
                                onClick={() => setUnitPricesModalProduct(null)}
                                className="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm transition"
                            >
                                إغلاق
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* ============================================================ */}
            {/* MODAL 2: PRODUCT STOCK HISTORY (سجل مخزون المنتج)              */}
            {/* ============================================================ */}
            {stockHistoryModalProduct && (
                <div className="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white border border-slate-200 rounded-2xl w-full max-w-xl p-6 shadow-2xl relative">
                        <div className="flex items-center justify-between pb-3 border-b border-slate-200 mb-4">
                            <h3 className="text-base font-black text-slate-900 flex items-center gap-2">
                                <History className="text-[#1E6CB6]" size={20} />
                                <span>سجل وحركات مخزون المنتج</span>
                            </h3>
                            <button
                                onClick={() => setStockHistoryModalProduct(null)}
                                className="text-slate-400 hover:text-slate-700 p-1 rounded-lg hover:bg-slate-100"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <div className="space-y-4 text-sm">
                            <div className="p-4 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                                <div>
                                    <div className="font-bold text-slate-900 text-base">{stockHistoryModalProduct.name}</div>
                                    <div className="text-xs text-slate-500 font-mono mt-0.5">SKU: {stockHistoryModalProduct.sku}</div>
                                </div>
                                <div className="text-left">
                                    <span className="text-xs text-slate-500 block">إجمالي الرصيد الحالي:</span>
                                    <span className="text-lg font-black font-mono text-[#1E6CB6]">
                                        {formatNumber(stockHistoryModalProduct.current_stock)}{' '}
                                        <span className="text-xs font-normal text-slate-500">{stockHistoryModalProduct.unit?.name || 'قطعة'}</span>
                                    </span>
                                </div>
                            </div>

                            <p className="text-xs text-slate-600 leading-relaxed">
                                يمكنك الاطلاع على كافة التحويلات، أذونات الإضافة والصرف، وفواتير المشتريات والمبيعات المرتبطة بهذا الصنف من خلال تقرير حركات المخزون التفصيلي:
                            </p>

                            <div className="flex gap-2">
                                <Link
                                    href={`/reports/stock?search=${encodeURIComponent(stockHistoryModalProduct.sku)}`}
                                    className="flex-1 py-2.5 px-4 rounded-xl bg-[#1E6CB6] hover:bg-[#15528A] text-white font-bold text-sm text-center flex items-center justify-center gap-2 transition shadow-sm"
                                >
                                    <ExternalLink size={16} />
                                    <span>فتح تقرير الحركات المخزنية</span>
                                </Link>
                                <Link
                                    href={`/products/serials?search=${encodeURIComponent(stockHistoryModalProduct.sku)}`}
                                    className="py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm text-center flex items-center justify-center gap-1.5 transition"
                                >
                                    <Smartphone size={16} />
                                    <span>تتبع السيريالات</span>
                                </Link>
                            </div>
                        </div>

                        <div className="mt-6 flex justify-end">
                            <button
                                onClick={() => setStockHistoryModalProduct(null)}
                                className="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm transition"
                            >
                                إغلاق
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* ============================================================ */}
            {/* MODAL 3: QUICK QUERY                                         */}
            {/* ============================================================ */}
            {isQuickQueryOpen && (
                <div className="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white border border-slate-200 rounded-2xl w-full max-w-2xl p-6 shadow-2xl relative max-h-[90vh] overflow-y-auto">
                        <div className="flex items-center justify-between pb-3 border-b border-slate-200 mb-4">
                            <h3 className="text-base font-black text-slate-900 flex items-center gap-2">
                                <QrCode className="text-[#1E6CB6]" size={20} />
                                <span>شاشة الاستعلام السريع عن المنتجات والأجهزة</span>
                            </h3>
                            <button
                                onClick={() => setIsQuickQueryOpen(false)}
                                className="text-slate-400 hover:text-slate-700 p-1 rounded-lg hover:bg-slate-100"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <form onSubmit={handleQuickQuery} className="mb-6">
                            <div className="flex gap-2">
                                <input
                                    type="text"
                                    autoFocus
                                    value={quickQueryInput}
                                    onChange={(e) => setQuickQueryInput(e.target.value)}
                                    placeholder="امسح بالباركود أو اكتب SKU أو رقم السيريال أو IMEI..."
                                    className="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] font-mono transition"
                                />
                                <button
                                    type="submit"
                                    disabled={isQuerying}
                                    className="px-6 py-2.5 rounded-xl bg-[#1E6CB6] hover:bg-[#15528A] text-white font-bold text-sm shadow-sm transition disabled:opacity-50"
                                >
                                    {isQuerying ? 'جارِ البحث...' : 'استعلام'}
                                </button>
                            </div>
                        </form>

                        {/* Query Results */}
                        {quickQueryResult && (
                            <div className="space-y-4">
                                {quickQueryResult.found ? (
                                    <>
                                        <div className="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                            <div className="flex items-center justify-between mb-3">
                                                <h4 className="font-bold text-slate-900 text-base">
                                                    {quickQueryResult.product.name}
                                                </h4>
                                                <span className="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-[#1E6CB6] border border-blue-200">
                                                    {quickQueryResult.type === 'serial' ? 'جهاز بسيريال' : 'منتج بكمية'}
                                                </span>
                                            </div>

                                            <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
                                                <div>
                                                    <span className="text-slate-500 block text-xs">رمز SKU:</span>
                                                    <span className="font-mono font-bold text-slate-900">{quickQueryResult.product.sku}</span>
                                                </div>
                                                <div>
                                                    <span className="text-slate-500 block text-xs">الباركود:</span>
                                                    <span className="font-mono text-slate-700">{quickQueryResult.product.barcode || '—'}</span>
                                                </div>
                                                <div>
                                                    <span className="text-slate-500 block text-xs">سعر البيع:</span>
                                                    <span className="font-mono font-bold text-emerald-700">{formatNumber(quickQueryResult.product.selling_price)} ر.س</span>
                                                </div>
                                                <div>
                                                    <span className="text-slate-500 block text-xs">الصنف:</span>
                                                    <span className="text-slate-700">{quickQueryResult.product.category || '—'}</span>
                                                </div>
                                            </div>
                                        </div>

                                        {quickQueryResult.type === 'serial' && quickQueryResult.serial && (
                                            <div className="p-4 rounded-xl bg-cyan-50/50 border border-cyan-200">
                                                <h5 className="text-sm font-bold text-cyan-800 mb-3 flex items-center gap-1.5">
                                                    <Smartphone size={16} />
                                                    <span>بيانات الجهاز الفردي</span>
                                                </h5>

                                                <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm mb-4">
                                                    <div>
                                                        <span className="text-slate-500 block text-xs">رقم السيريال:</span>
                                                        <span className="font-mono font-bold text-slate-900">{quickQueryResult.serial.serial_number}</span>
                                                    </div>
                                                    <div>
                                                        <span className="text-slate-500 block text-xs">IMEI 1:</span>
                                                        <span className="font-mono text-slate-700">{quickQueryResult.serial.imei1 || '—'}</span>
                                                    </div>
                                                    <div>
                                                        <span className="text-slate-500 block text-xs">الحالة الحالية:</span>
                                                        <span className="font-bold text-amber-600">{quickQueryResult.serial.status}</span>
                                                    </div>
                                                    <div>
                                                        <span className="text-slate-500 block text-xs">المستودع الحالي:</span>
                                                        <span className="text-slate-700">{quickQueryResult.serial.warehouse?.name || '—'}</span>
                                                    </div>
                                                </div>

                                                {quickQueryResult.events && quickQueryResult.events.length > 0 && (
                                                    <div>
                                                        <h6 className="text-xs font-bold text-slate-700 mb-2">سجل حركات وتتبع الجهاز:</h6>
                                                        <div className="space-y-2 max-h-48 overflow-y-auto pr-1">
                                                            {quickQueryResult.events.map((ev) => (
                                                                <div key={ev.id} className="p-2.5 rounded-lg bg-white border border-slate-200 text-xs flex items-center justify-between">
                                                                    <div>
                                                                        <span className="font-bold text-slate-800">{ev.event_type}</span>
                                                                        <span className="text-slate-500 text-xs mr-2">({ev.from_status || 'البداية'} ← {ev.to_status})</span>
                                                                        {ev.notes && <div className="text-slate-500 text-xs mt-0.5">{ev.notes}</div>}
                                                                    </div>
                                                                    <div className="text-left text-xs text-slate-500 font-mono">
                                                                        <div>{ev.created_at}</div>
                                                                        <div className="text-slate-400">{ev.created_by}</div>
                                                                    </div>
                                                                </div>
                                                            ))}
                                                        </div>
                                                    </div>
                                                )}
                                            </div>
                                        )}

                                        {quickQueryResult.product.balances && (
                                            <div className="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                                <h5 className="text-xs font-bold text-slate-700 mb-3 flex items-center gap-1.5">
                                                    <WarehouseIcon size={15} className="text-[#1E6CB6]" />
                                                    <span>الأرصدة في المستودعات (إجمالي: {formatNumber(quickQueryResult.product.total_stock)})</span>
                                                </h5>
                                                <div className="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                                                    {quickQueryResult.product.balances.map((b, i) => (
                                                        <div key={i} className="p-2.5 rounded-lg bg-white border border-slate-200 flex items-center justify-between">
                                                            <span className="text-slate-700 font-bold">{b.warehouse_name}:</span>
                                                            <span className="font-mono font-black text-emerald-700">{formatNumber(b.quantity)}</span>
                                                        </div>
                                                    ))}
                                                </div>
                                            </div>
                                        )}
                                    </>
                                ) : (
                                    <div className="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm text-center font-bold">
                                        {quickQueryResult.message}
                                    </div>
                                )}
                            </div>
                        )}
                    </div>
                </div>
            )}

            {/* ============================================================ */}
            {/* MODAL 4: DELETE CONFIRMATION                                 */}
            {/* ============================================================ */}
            {deleteModalProduct && (
                <div className="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white border border-slate-200 rounded-2xl w-full max-w-md p-6 shadow-2xl relative text-center">
                        <div className="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-4 border border-rose-100">
                            <Trash2 size={24} />
                        </div>
                        <h3 className="text-base font-bold text-slate-900 mb-2">تأكيد حذف المنتج</h3>
                        <p className="text-sm text-slate-600 mb-6 leading-relaxed">
                            هل أنت متأكد من رغبتك في حذف المنتج <span className="font-bold text-slate-900 font-mono">"{deleteModalProduct.name}"</span>؟
                            <br />
                            <span className="text-amber-600 text-xs mt-1 block font-semibold">تنبيه: سيتم منع الحذف إذا كان للمنتج أي حركات مخزنية أو فواتير سابقة.</span>
                        </p>
                        <div className="flex gap-3">
                            <button
                                onClick={handleDeleteProduct}
                                className="flex-1 py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm transition shadow-sm"
                            >
                                نعم، احذف المنتج
                            </button>
                            <button
                                onClick={() => setDeleteModalProduct(null)}
                                className="flex-1 py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm transition border border-slate-200"
                            >
                                إلغاء
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
