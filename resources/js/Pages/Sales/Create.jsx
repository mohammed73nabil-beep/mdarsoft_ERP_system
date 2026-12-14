import React, { useState, useEffect, useMemo } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import ModalShell from '@/Components/Sales/ModalShell';
import SearchableSelect from '@/Components/SearchableSelect';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import {
    ShoppingCart,
    Plus,
    Trash2,
    Save,
    ArrowRight,
    Building2,
    Warehouse,
    UserCheck,
    Calendar,
    Tag,
    Hash,
    DollarSign,
    CheckCircle2,
    AlertCircle,
    Percent,
    Search,
    Paperclip,
    CreditCard,
    FileText,
    Copy,
    Truck,
} from 'lucide-react';

export default function SaleCreate({
    customers = [],
    customerGroups = [],
    branches = [],
    warehouses = [],
    products = [],
    taxes = [],
    paymentMethods = [],
    treasuries = [],
    bankAccounts = [],
    representatives = [],
    discounts = [],
    sellingPriceGroups = [],
    costCenters = [],
    defaultBranchId = null,
    copyFrom = null,
    canCreateContact = false,
}) {
    // Local customer list state to support dynamically added customers
    const [customerList, setCustomerList] = useState(customers);
    const [showQuickCustomerModal, setShowQuickCustomerModal] = useState(false);
    const [quickCustomer, setQuickCustomer] = useState({
        name: '',
        phone: '',
        customer_group_id: '',
    });
    const [quickCustomerLoading, setQuickCustomerLoading] = useState(false);
    const [quickCustomerError, setQuickCustomerError] = useState('');

    // Product search query
    const [searchQuery, setSearchQuery] = useState('');
    const [searchResults, setSearchResults] = useState([]);
    const [showSearchResults, setShowSearchResults] = useState(false);

    // Initial lines setup
    const initialLines = useMemo(() => {
        if (copyFrom?.lines && copyFrom.lines.length > 0) {
            return copyFrom.lines.map((l) => {
                const qty = Number(l.quantity || 1);
                const price = Number(l.unit_price || 0);
                let disc = Number(l.discount_value || 0);
                if (l.discount_type === 'percentage') {
                    disc = (price * qty * disc) / 100;
                }
                const sub = Math.max(0, price * qty - disc);
                const tax = taxes.find((t) => t.id === Number(l.tax_id));
                const rate = tax ? Number(tax.rate) : 0;
                const taxAmount = (sub * rate) / 100;
                return {
                    product_id: l.product_id,
                    variation_id: l.variation_id || '',
                    unit_id: l.unit_id || '',
                    quantity: qty,
                    unit_price: price,
                    original_price: l.original_price ?? price,
                    price_changed: !!l.price_changed,
                    discount_type: l.discount_type || 'fixed',
                    discount_value: l.discount_value || 0,
                    discount_amount: disc,
                    tax_id: l.tax_id || '',
                    tax_amount: taxAmount,
                    total_amount: sub + taxAmount,
                    serial_ids: [], // Serials explicitly NOT copied
                    notes: l.notes || '',
                };
            });
        }
        return [
            {
                product_id: '',
                variation_id: '',
                unit_id: '',
                quantity: 1,
                unit_price: 0,
                original_price: 0,
                price_changed: false,
                discount_type: 'fixed',
                discount_value: 0,
                discount_amount: 0,
                tax_id: '',
                tax_amount: 0,
                total_amount: 0,
                serial_ids: [],
                notes: '',
            },
        ];
    }, [copyFrom, taxes]);

    const { data, setData, post, processing, errors } = useForm({
        branch_id: copyFrom?.branch_id || defaultBranchId || (branches[0]?.id ?? ''),
        warehouse_id: copyFrom?.warehouse_id || (warehouses[0]?.id ?? ''),
        contact_id: copyFrom?.contact_id || '',
        date: new Date().toISOString().split('T')[0],
        representative_id: copyFrom?.representative_id || '',
        cost_center_id: copyFrom?.cost_center_id || '',
        selling_price_group_id: copyFrom?.selling_price_group_id || '',
        payment_term_number: copyFrom?.payment_term_number || '',
        payment_term_type: copyFrom?.payment_term_type || 'days',
        shipping_address: copyFrom?.shipping_address || '',
        save_as: 'invoice', // 'invoice' | 'draft' | 'quotation'
        discount_id: '',
        discount_type: 'fixed',
        discount_value: 0,
        shipping_amount: 0,
        notes: copyFrom?.notes || '',
        staff_notes: '',
        document: null,
        lines: initialLines,
        payments: [], // Payments array for multi-method payments
    });

    const [withPayment, setWithPayment] = useState(false);

    // Filter warehouses by branch
    const filteredWarehouses = useMemo(() => {
        return warehouses.filter(
            (w) => !data.branch_id || String(w.branch_id) === String(data.branch_id)
        );
    }, [warehouses, data.branch_id]);

    // Handle price group change -> recalculates all line prices
    const handlePriceGroupChange = (newGroupId) => {
        setData((prev) => {
            const updatedLines = prev.lines.map((line) => {
                if (!line.product_id) return line;
                const prod = products.find((p) => p.id === Number(line.product_id));
                if (!prod) return line;

                let newPrice = Number(prod.selling_price || 0);
                const prices = prod.price_group_prices || prod.priceGroupPrices || [];
                if (newGroupId && prices.length > 0) {
                    const found = prices.find(
                        (p) => String(p.selling_price_group_id) === String(newGroupId) &&
                               (!line.variation_id || String(p.variation_id) === String(line.variation_id))
                    );
                    if (found && Number(found.price) > 0) {
                        newPrice = Number(found.price);
                    }
                }

                const qty = Number(line.quantity || 1);
                let disc = Number(line.discount_value || 0);
                if (line.discount_type === 'percentage') {
                    disc = (newPrice * qty * disc) / 100;
                }
                const sub = Math.max(0, newPrice * qty - disc);
                const tax = taxes.find((t) => t.id === Number(line.tax_id));
                const rate = tax ? Number(tax.rate) : 0;
                const taxAmount = (sub * rate) / 100;

                return {
                    ...line,
                    unit_price: newPrice,
                    discount_amount: disc,
                    tax_amount: taxAmount,
                    total_amount: sub + taxAmount,
                };
            });

            return {
                ...prev,
                selling_price_group_id: newGroupId,
                lines: updatedLines,
            };
        });
    };

    // Add empty line
    const addLine = () => {
        setData('lines', [
            ...data.lines,
            {
                product_id: '',
                variation_id: '',
                unit_id: '',
                quantity: 1,
                unit_price: 0,
                original_price: 0,
                price_changed: false,
                discount_type: 'fixed',
                discount_value: 0,
                discount_amount: 0,
                tax_id: '',
                tax_amount: 0,
                total_amount: 0,
                serial_ids: [],
                notes: '',
            },
        ]);
    };

    // Remove line
    const removeLine = (index) => {
        if (data.lines.length <= 1) {
            setData('lines', [
                {
                    product_id: '',
                    variation_id: '',
                    unit_id: '',
                    quantity: 1,
                    unit_price: 0,
                    original_price: 0,
                    price_changed: false,
                    discount_type: 'fixed',
                    discount_value: 0,
                    discount_amount: 0,
                    tax_id: '',
                    tax_amount: 0,
                    total_amount: 0,
                    serial_ids: [],
                    notes: '',
                },
            ]);
            return;
        }
        setData('lines', data.lines.filter((_, idx) => idx !== index));
    };

    // Handle product selection on a line
    const handleProductChange = (index, productId) => {
        const product = products.find((p) => p.id === Number(productId));
        const updatedLines = [...data.lines];

        if (product) {
            // Resolve price helper for product + variation + price group
            const resolvePrice = (product, variationId, groupId) => {
                let price = Number(product.selling_price || 0);
                if (variationId && product.variations?.length > 0) {
                    const v = product.variations.find((item) => String(item.id) === String(variationId));
                    if (v && Number(v.selling_price) > 0) {
                        price = Number(v.selling_price);
                    }
                }
                if (groupId) {
                    const prices = product.price_group_prices || product.priceGroupPrices || [];
                    const found = prices.find(
                        (p) => String(p.selling_price_group_id) === String(groupId) &&
                               (!variationId || String(p.variation_id) === String(variationId))
                    );
                    if (found && Number(found.price) > 0) {
                        price = Number(found.price);
                    }
                }
                return price;
            };

            const defaultVariationId = product.variations?.length > 0 ? product.variations[0].id : '';
            const price = resolvePrice(product, defaultVariationId, data.selling_price_group_id);

            const tax = taxes.find((t) => t.id === product.tax_id);
            const rate = tax ? Number(tax.rate) : 0;
            const qty = 1;
            const subtotal = price * qty;
            const taxAmount = (subtotal * rate) / 100;
            const total = subtotal + taxAmount;

            updatedLines[index] = {
                ...updatedLines[index],
                product_id: product.id,
                variation_id: defaultVariationId,
                unit_id: product.unit_id || '',
                unit_price: price,
                original_price: price,
                price_changed: false,
                tax_id: product.tax_id || '',
                tax_amount: taxAmount,
                total_amount: total,
                serial_ids: [],
            };
        } else {
            updatedLines[index] = {
                ...updatedLines[index],
                product_id: '',
                variation_id: '',
                unit_id: '',
                unit_price: 0,
                original_price: 0,
                price_changed: false,
                tax_id: '',
                tax_amount: 0,
                total_amount: 0,
                serial_ids: [],
            };
        }

        setData('lines', updatedLines);
    };

    // Handle variation selection on a line
    const handleVariationChange = (index, variationId) => {
        const updatedLines = [...data.lines];
        const line = updatedLines[index];
        const product = products.find((p) => p.id === Number(line.product_id));
        if (!product) return;

        let newPrice = Number(product.selling_price || 0);
        if (variationId && product.variations?.length > 0) {
            const v = product.variations.find((item) => String(item.id) === String(variationId));
            if (v && Number(v.selling_price) > 0) {
                newPrice = Number(v.selling_price);
            }
        }
        if (data.selling_price_group_id) {
            const prices = product.price_group_prices || product.priceGroupPrices || [];
            const found = prices.find(
                (p) => String(p.selling_price_group_id) === String(data.selling_price_group_id) &&
                       (!variationId || String(p.variation_id) === String(variationId))
            );
            if (found && Number(found.price) > 0) {
                newPrice = Number(found.price);
            }
        }

        const qty = Number(line.quantity || 1);
        let disc = Number(line.discount_value || 0);
        if (line.discount_type === 'percentage') {
            disc = (newPrice * qty * disc) / 100;
        }
        const subtotal = Math.max(0, newPrice * qty - disc);
        const tax = taxes.find((t) => t.id === Number(line.tax_id));
        const rate = tax ? Number(tax.rate) : 0;
        const taxAmount = (subtotal * rate) / 100;

        updatedLines[index] = {
            ...line,
            variation_id: variationId,
            unit_price: newPrice,
            original_price: newPrice,
            discount_amount: disc,
            tax_amount: taxAmount,
            total_amount: subtotal + taxAmount,
        };

        setData('lines', updatedLines);
    };

    // Handle field change in line
    const handleLineChange = (index, field, value) => {
        const updatedLines = [...data.lines];
        updatedLines[index][field] = value;

        const line = updatedLines[index];
        const qty = Number(line.quantity || 0);
        const price = Number(line.unit_price || 0);
        let discount = Number(line.discount_value || 0);

        if (line.discount_type === 'percentage') {
            discount = (price * qty * discount) / 100;
        }

        const subtotal = Math.max(0, price * qty - discount);
        const tax = taxes.find((t) => t.id === Number(line.tax_id));
        const rate = tax ? Number(tax.rate) : 0;
        const taxAmount = (subtotal * rate) / 100;
        const total = subtotal + taxAmount;

        updatedLines[index].discount_amount = discount;
        updatedLines[index].tax_amount = taxAmount;
        updatedLines[index].total_amount = total;

        setData('lines', updatedLines);
    };

    // Toggle serial selection
    const handleSerialToggle = (lineIndex, serialId) => {
        const updatedLines = [...data.lines];
        const line = updatedLines[lineIndex];
        const exists = line.serial_ids?.includes(serialId);

        let newSerials = [];
        if (exists) {
            newSerials = line.serial_ids.filter((id) => id !== serialId);
        } else {
            newSerials = [...(line.serial_ids || []), serialId];
        }

        updatedLines[lineIndex].serial_ids = newSerials;
        updatedLines[lineIndex].quantity = newSerials.length > 0 ? newSerials.length : 1;

        const qty = updatedLines[lineIndex].quantity;
        const price = Number(line.unit_price || 0);
        let discount = Number(line.discount_value || 0);
        if (line.discount_type === 'percentage') {
            discount = (price * qty * discount) / 100;
        }

        const subtotal = Math.max(0, price * qty - discount);
        const tax = taxes.find((t) => t.id === Number(line.tax_id));
        const rate = tax ? Number(tax.rate) : 0;
        const taxAmount = (subtotal * rate) / 100;
        const total = subtotal + taxAmount;

        updatedLines[lineIndex].tax_amount = taxAmount;
        updatedLines[lineIndex].total_amount = total;

        setData('lines', updatedLines);
    };

    // Live search auto-complete
    useEffect(() => {
        if (!searchQuery.trim()) {
            setSearchResults([]);
            setShowSearchResults(false);
            return;
        }
        const q = searchQuery.toLowerCase();
        const matches = products.filter(
            (p) =>
                p.name?.toLowerCase().includes(q) ||
                p.sku?.toLowerCase().includes(q) ||
                p.barcode?.toLowerCase().includes(q)
        ).slice(0, 8);
        setSearchResults(matches);
        setShowSearchResults(true);
    }, [searchQuery, products]);

    const addProductFromSearch = (product) => {
        const lastLine = data.lines[data.lines.length - 1];
        if (lastLine && !lastLine.product_id) {
            handleProductChange(data.lines.length - 1, product.id);
        } else {
            let price = Number(product.selling_price || 0);
            if (data.selling_price_group_id) {
                const prices = product.price_group_prices || product.priceGroupPrices || [];
                const found = prices.find(
                    (p) => String(p.selling_price_group_id) === String(data.selling_price_group_id)
                );
                if (found && Number(found.price) > 0) {
                    price = Number(found.price);
                }
            }

            const defaultVariationId = product.variations?.length > 0 ? product.variations[0].id : '';
            if (defaultVariationId) {
                const v = product.variations.find((item) => String(item.id) === String(defaultVariationId));
                if (v && Number(v.selling_price) > 0) {
                    price = Number(v.selling_price);
                }
            }

            const tax = taxes.find((t) => t.id === product.tax_id);
            const rate = tax ? Number(tax.rate) : 0;
            const qty = 1;
            const subtotal = price * qty;
            const taxAmount = (subtotal * rate) / 100;

            setData('lines', [
                ...data.lines,
                {
                    product_id: product.id,
                    variation_id: defaultVariationId,
                    unit_id: product.unit_id || '',
                    quantity: qty,
                    unit_price: price,
                    original_price: price,
                    price_changed: false,
                    discount_type: 'fixed',
                    discount_value: 0,
                    discount_amount: 0,
                    tax_id: product.tax_id || '',
                    tax_amount: taxAmount,
                    total_amount: subtotal + taxAmount,
                    serial_ids: [],
                    notes: '',
                },
            ]);
        }
        setSearchQuery('');
        setShowSearchResults(false);
    };

    // Financial Totals
    const linesCount = data.lines.filter((l) => l.product_id).length;
    const totalQuantity = data.lines.reduce((acc, l) => acc + (l.product_id ? Number(l.quantity || 0) : 0), 0);
    const linesSubtotal = data.lines.reduce((acc, l) => acc + Number(l.total_amount || 0), 0);
    const linesTaxTotal = data.lines.reduce((acc, l) => acc + Number(l.tax_amount || 0), 0);

    let headerDiscount = Number(data.discount_value || 0);
    if (data.discount_id) {
        const foundDisc = discounts.find((d) => d.id === Number(data.discount_id));
        if (foundDisc) {
            if (foundDisc.type === 'percentage') {
                headerDiscount = (linesSubtotal * Number(foundDisc.value)) / 100;
            } else {
                headerDiscount = Number(foundDisc.value);
            }
        }
    }

    const shipping = Number(data.shipping_amount || 0);
    const grandTotal = Math.max(0, linesSubtotal - headerDiscount + shipping);

    // Multi-payment management
    const selectablePaymentMethods = (paymentMethods || []).filter((m) => !['credit', 'check'].includes(m.type));
    const branchTreasuries = (treasuries || []).filter((t) => !data.branch_id || String(t.branch_id) === String(data.branch_id));
    const branchBankAccounts = (bankAccounts || []).filter((b) => !data.branch_id || String(b.branch_id) === String(data.branch_id));

    const addPaymentRow = () => {
        const currentPaid = (data.payments || []).reduce((acc, p) => acc + Number(p.amount || 0), 0);
        const remaining = Math.max(0, grandTotal - currentPaid);
        const defaultMethod = selectablePaymentMethods[0];
        setData('payments', [
            ...(data.payments || []),
            {
                amount: remaining,
                payment_method_id: defaultMethod?.id || '',
                treasury_id: defaultMethod?.type === 'cash' ? (branchTreasuries[0]?.id || '') : '',
                bank_account_id: defaultMethod?.type === 'bank' ? (branchBankAccounts[0]?.id || '') : '',
                reference: '',
                notes: '',
            },
        ]);
    };

    const removePaymentRow = (index) => {
        setData('payments', data.payments.filter((_, idx) => idx !== index));
    };

    const updatePaymentRow = (index, field, value) => {
        const updated = [...(data.payments || [])];
        updated[index] = { ...updated[index], [field]: value };

        if (field === 'payment_method_id') {
            const method = selectablePaymentMethods.find((m) => String(m.id) === String(value));
            if (method?.type === 'cash') {
                updated[index].treasury_id = updated[index].treasury_id || branchTreasuries[0]?.id || '';
                updated[index].bank_account_id = '';
            } else if (method?.type === 'bank') {
                updated[index].treasury_id = '';
                updated[index].bank_account_id = updated[index].bank_account_id || branchBankAccounts[0]?.id || '';
            } else {
                updated[index].treasury_id = '';
                updated[index].bank_account_id = '';
            }
        }

        setData('payments', updated);
    };

    const totalPaidAmount = (data.payments || []).reduce((acc, p) => acc + Number(p.amount || 0), 0);
    const remainingBalance = Math.max(0, grandTotal - totalPaidAmount);

    // Quick customer creation
    const handleQuickCustomerSubmit = async (e) => {
        e.preventDefault();
        setQuickCustomerLoading(true);
        setQuickCustomerError('');

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch('/contacts/customers', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || '',
                },
                body: JSON.stringify({
                    name: quickCustomer.name,
                    phone: quickCustomer.phone,
                    contact_group_id: quickCustomer.customer_group_id || quickCustomer.contact_group_id || null,
                    type: 'customer',
                }),
            });

            const result = await res.json();
            if (res.ok && result.contact) {
                setCustomerList((prev) => [result.contact, ...prev]);
                setData('contact_id', result.contact.id);
                setShowQuickCustomerModal(false);
                setQuickCustomer({ name: '', phone: '', customer_group_id: '' });
            } else {
                setQuickCustomerError(result.message || 'تعذر إضافة العميل.');
            }
        } catch (err) {
            setQuickCustomerError('حدث خطأ أثناء حفظ العميل الجديد.');
        } finally {
            setQuickCustomerLoading(false);
        }
    };

    // Form submit
    const handleSubmit = (e) => {
        e.preventDefault();

        // Build FormData to support file upload
        post('/sales', {
            forceFormData: true,
        });
    };

    // Any price change in copyFrom?
    const hasPriceChangedInCopy = copyFrom?.lines?.some((l) => l.price_changed);

    return (
        <AppLayout title="إضافة فاتورة بيع جديدة">
            <Head title="إضافة فاتورة بيع جديدة" />

            <div className="space-y-6">
                {/* Header & Breadcrumbs */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/sales/all" className="hover:text-[var(--color-action)] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">فاتورة جديدة</span>
                        </div>
                        <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <ShoppingCart className="w-6 h-6 text-[var(--color-action)]" />
                            <span>إنشاء فاتورة مبيعات جديدة</span>
                        </h1>
                    </div>

                    <Link
                        href="/sales/all"
                        className="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                    >
                        <ArrowRight className="w-4 h-4" />
                        <span>العودة لقائمة المبيعات</span>
                    </Link>
                </div>

                {/* Copy From Notification Banner */}
                {copyFrom && (
                    <div className="p-4 rounded-2xl bg-blue-50 border border-blue-200 text-blue-900 text-xs space-y-1 shadow-2xs">
                        <div className="flex items-center gap-2 font-bold text-sm">
                            <Copy className="w-4 h-4 text-[var(--color-action)]" />
                            <span>تم استيراد بنود من الفاتورة السابقة بنجاح</span>
                        </div>
                        <p className="text-blue-700">
                            تم تفريغ أرقام السيريالات والدفعات لتوليد مستند جديد مستقل، وأُعيد ضبط الأسعار وفق الأسعار المعتمدة الحالية في النظام.
                        </p>
                        {hasPriceChangedInCopy && (
                            <div className="flex items-center gap-1.5 text-amber-800 font-bold pt-1">
                                <AlertCircle className="w-4 h-4 text-amber-600" />
                                <span>تنبيه: تغيرت أسعار بعض المنتجات عن الفاتورة الأصلية، وجرى تطبيق السعر الحالي المعتمد.</span>
                            </div>
                        )}
                    </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-6">
                    {/* Basic Info Card */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
                        <h2 className="text-sm font-bold text-slate-800 flex items-center gap-2 border-b border-slate-100 pb-3">
                            <div className="w-2.5 h-2.5 rounded-full bg-[var(--color-action)]"></div>
                            <span>بيانات الفاتورة، الفرع والعميل</span>
                        </h2>

                        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                            {/* Branch */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">الفرع *</label>
                                <select
                                    value={data.branch_id}
                                    onChange={(e) => {
                                        const newBranchId = e.target.value;
                                        setData((prev) => ({
                                            ...prev,
                                            branch_id: newBranchId,
                                            payments: (prev.payments || []).map((pmt) => ({
                                                ...pmt,
                                                treasury_id: '',
                                                bank_account_id: '',
                                            })),
                                        }));
                                    }}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition font-semibold"
                                >
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                                {errors.branch_id && <p className="text-rose-600 text-xs mt-1 font-semibold">{errors.branch_id}</p>}
                            </div>

                            {/* Warehouse */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">المستودع المصدر *</label>
                                <select
                                    value={data.warehouse_id}
                                    onChange={(e) => setData('warehouse_id', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition font-semibold"
                                >
                                    {filteredWarehouses.map((w) => (
                                        <option key={w.id} value={w.id}>{w.name}</option>
                                    ))}
                                </select>
                                {errors.warehouse_id && <p className="text-rose-600 text-xs mt-1 font-semibold">{errors.warehouse_id}</p>}
                            </div>

                            {/* Customer with (+) Button */}
                            <div>
                                <div className="flex items-center justify-between mb-1.5">
                                    <label className="text-xs font-bold text-slate-800">العميل</label>
                                    {canCreateContact && (
                                        <button
                                            type="button"
                                            onClick={() => setShowQuickCustomerModal(true)}
                                            className="inline-flex items-center gap-1 text-[11px] text-[var(--color-action)] hover:underline font-bold"
                                            title="إضافة عميل سريع"
                                        >
                                            <Plus className="w-3.5 h-3.5" />
                                            <span>عميل جديد</span>
                                        </button>
                                    )}
                                </div>
                                <SearchableSelect
                                    value={data.contact_id}
                                    onChange={(val) => setData('contact_id', val)}
                                    emptyOptionLabel="عميل نقدي (بدون حساب آجل)"
                                    emptyOptionValue=""
                                    placeholder="اختر العميل..."
                                    searchPlaceholder="ابحث عن العميل بالاسم أو الجوال..."
                                    options={customerList.map((c) => ({
                                        value: c.id,
                                        label: c.name,
                                        subLabel: c.phone || '',
                                        searchText: `${c.name} ${c.phone || ''} ${c.tax_number || ''}`,
                                    }))}
                                />
                                {errors.contact_id && <p className="text-rose-600 text-xs mt-1 font-semibold">{errors.contact_id}</p>}
                            </div>

                            {/* Invoice Date */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">تاريخ الفاتورة *</label>
                                <input
                                    type="date"
                                    value={data.date}
                                    onChange={(e) => setData('date', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition font-mono font-semibold"
                                />
                                {errors.date && <p className="text-rose-600 text-xs mt-1 font-semibold">{errors.date}</p>}
                            </div>

                            {/* Selling Price Group */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">مجموعة سعر البيع</label>
                                <select
                                    value={data.selling_price_group_id}
                                    onChange={(e) => handlePriceGroupChange(e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition font-semibold"
                                >
                                    <option value="">السعر الافتراضي للتجزئة</option>
                                    {sellingPriceGroups.map((g) => (
                                        <option key={g.id} value={g.id}>{g.name}</option>
                                    ))}
                                </select>
                            </div>

                            {/* Payment Term */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">فترة السداد والائتمان</label>
                                <div className="flex gap-2">
                                    <input
                                        type="number"
                                        min="0"
                                        value={data.payment_term_number}
                                        onChange={(e) => setData('payment_term_number', e.target.value)}
                                        placeholder="المدة"
                                        className="w-1/2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 font-mono font-bold focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                    />
                                    <select
                                        value={data.payment_term_type}
                                        onChange={(e) => setData('payment_term_type', e.target.value)}
                                        className="w-1/2 bg-slate-50 border border-slate-200 rounded-xl px-2 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                    >
                                        <option value="days">يوم</option>
                                        <option value="months">أشهر</option>
                                    </select>
                                </div>
                            </div>

                            {/* Representative */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">المندوب / البائع</label>
                                <select
                                    value={data.representative_id}
                                    onChange={(e) => setData('representative_id', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                >
                                    <option value="">بدون مندوب محدد</option>
                                    {representatives.map((r) => (
                                        <option key={r.id} value={r.id}>{r.name}</option>
                                    ))}
                                </select>
                            </div>

                            {/* Status: save_as */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">حالة الحفظ *</label>
                                <select
                                    value={data.save_as}
                                    onChange={(e) => setData('save_as', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition font-bold"
                                >
                                    <option value="invoice">فاتورة مبيعات نهائية (معتمدة)</option>
                                    <option value="draft">حفظ كمسودة مبيعات</option>
                                    <option value="quotation">حفظ كعرض سعر للعميل</option>
                                </select>
                            </div>

                            {/* Cost Center */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">مركز التكلفة</label>
                                <select
                                    value={data.cost_center_id}
                                    onChange={(e) => setData('cost_center_id', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                >
                                    <option value="">بدون مركز تكلفة</option>
                                    {costCenters.map((cc) => (
                                        <option key={cc.id} value={cc.id}>{cc.name} ({cc.code})</option>
                                    ))}
                                </select>
                            </div>

                            {/* Shipping Address */}
                            <div className="md:col-span-3">
                                <label className="text-xs font-bold text-slate-800 mb-1.5 flex items-center gap-1.5">
                                    <Truck className="w-3.5 h-3.5 text-slate-500" />
                                    <span>عنوان الشحن والتوصيل</span>
                                </label>
                                <input
                                    type="text"
                                    value={data.shipping_address}
                                    onChange={(e) => setData('shipping_address', e.target.value)}
                                    placeholder="أدخل عنوان الشحن والتوصيل للعميل إن وجد..."
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                />
                            </div>

                            {/* Document Upload */}
                            <div className="md:col-span-3">
                                <label className="text-xs font-bold text-slate-800 mb-1.5 flex items-center gap-1.5">
                                    <Paperclip className="w-3.5 h-3.5 text-slate-500" />
                                    <span>إرفاق وثيقة / مستند (PDF أو صورة)</span>
                                </label>
                                <input
                                    type="file"
                                    accept=".pdf,.png,.jpg,.jpeg,.webp"
                                    onChange={(e) => setData('document', e.target.files[0])}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs text-slate-700 file:mr-2 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-200 file:text-slate-800 hover:file:bg-slate-300"
                                />
                                {errors.document && <p className="text-rose-600 text-xs mt-1 font-semibold">{errors.document}</p>}
                            </div>
                        </div>

                        {/* Notes Row */}
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">ملاحظة البيع (تظهر للعميل في الفاتورة)</label>
                                <textarea
                                    value={data.notes}
                                    onChange={(e) => setData('notes', e.target.value)}
                                    placeholder="أي شروط، تعليمات تسليم أو ملاحظات للعميل..."
                                    rows="2"
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                />
                            </div>

                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">ملاحظة الموظفين (داخلية فقط، لا تظهر للعميل)</label>
                                <textarea
                                    value={data.staff_notes}
                                    onChange={(e) => setData('staff_notes', e.target.value)}
                                    placeholder="ملاحظات سرية، تفاصيل تفاوض، أو توجيهات داخلية للموظفين..."
                                    rows="2"
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                />
                            </div>
                        </div>
                    </div>

                    {/* Line Items Card */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
                        <div className="flex flex-col sm:flex-row sm:items-center justify-between border-b border-slate-100 pb-3 gap-3">
                            <h2 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                                <div className="w-2.5 h-2.5 rounded-full bg-emerald-600"></div>
                                <span>بنود الفاتورة والمنتجات</span>
                            </h2>

                            {/* Auto Search Bar */}
                            <div className="relative w-full sm:w-80">
                                <div className="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 focus-within:bg-white focus-within:border-[var(--color-action)] transition">
                                    <Search className="w-4 h-4 text-slate-400" />
                                    <input
                                        type="text"
                                        value={searchQuery}
                                        onChange={(e) => setSearchQuery(e.target.value)}
                                        placeholder="بحث بالاسم، الباركود أو SKU لإضافة صنف..."
                                        className="w-full bg-transparent text-xs text-slate-800 focus:outline-none"
                                    />
                                </div>

                                {showSearchResults && searchResults.length > 0 && (
                                    <div className="absolute top-full left-0 right-0 z-30 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-56 overflow-y-auto divide-y divide-slate-100">
                                        {searchResults.map((p) => (
                                            <button
                                                key={p.id}
                                                type="button"
                                                onClick={() => addProductFromSearch(p)}
                                                className="w-full text-right p-2.5 hover:bg-slate-50 text-xs flex justify-between items-center transition"
                                            >
                                                <div>
                                                    <span className="font-bold text-slate-900 block">{p.name}</span>
                                                    <span className="text-[11px] text-slate-500 font-mono">
                                                        {p.sku ? `SKU: ${p.sku}` : ''} {p.barcode ? `| باركود: ${p.barcode}` : ''}
                                                    </span>
                                                </div>
                                                <span className="font-mono font-bold text-[var(--color-action)]" dir="ltr">
                                                    {formatCurrency(p.selling_price)}
                                                </span>
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>

                            <button
                                type="button"
                                onClick={addLine}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-[var(--color-action)] hover:opacity-90 text-white text-xs font-bold rounded-xl shadow-2xs transition self-end sm:self-auto"
                            >
                                <Plus className="w-3.5 h-3.5" />
                                <span>إضافة سطر</span>
                            </button>
                        </div>

                        {errors.lines && <p className="text-rose-600 text-xs font-semibold">{errors.lines}</p>}

                        {/* Table */}
                        <div className="overflow-x-auto border border-slate-200 rounded-xl">
                            <table className="w-full text-right text-xs">
                                <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="px-2.5 py-2.5 w-10 text-center">#</th>
                                        <th className="px-3 py-2.5 min-w-[200px]">المنتج / الصنف</th>
                                        <th className="px-2.5 py-2.5 w-24 text-center">الكمية</th>
                                        <th className="px-2.5 py-2.5 w-28 text-left">سعر الوحدة</th>
                                        <th className="px-2.5 py-2.5 w-24 text-left">الخصم</th>
                                        <th className="px-2.5 py-2.5 w-24 text-left">الضريبة</th>
                                        <th className="px-2.5 py-2.5 w-28 text-left">شامل الضريبة</th>
                                        <th className="px-2.5 py-2.5 w-28 text-left font-bold">المجموع</th>
                                        <th className="px-2 py-2.5 w-10 text-center">حذف</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 bg-white">
                                    {data.lines.map((line, idx) => {
                                        const selectedProduct = products.find((p) => p.id === Number(line.product_id));
                                        const availableSerials = selectedProduct?.serials?.filter(
                                            (s) => String(s.warehouse_id) === String(data.warehouse_id)
                                        ) || [];

                                        const unitPriceWithTax = Number(line.quantity) > 0
                                            ? Number(line.total_amount) / Number(line.quantity)
                                            : Number(line.unit_price);

                                        return (
                                            <React.Fragment key={idx}>
                                                <tr className="hover:bg-slate-50/60 transition">
                                                    <td className="px-2.5 py-2 text-center text-slate-400 font-mono">{idx + 1}</td>
                                                    <td className="px-3 py-2">
                                                        <SearchableSelect
                                                            value={line.product_id}
                                                            onChange={(val) => handleProductChange(idx, val)}
                                                            placeholder="اختر المنتج..."
                                                            searchPlaceholder="ابحث بالاسم أو SKU أو الباركود..."
                                                            buttonClassName="rounded-lg px-2 py-1.5"
                                                            options={products.map((p) => ({
                                                                value: p.id,
                                                                label: p.name,
                                                                subLabel: [p.sku ? `SKU: ${p.sku}` : '', p.barcode ? `باركود: ${p.barcode}` : ''].filter(Boolean).join(' | '),
                                                                searchText: `${p.name} ${p.sku || ''} ${p.barcode || ''}`,
                                                            }))}
                                                        />
                                                        {selectedProduct?.variations?.length > 0 && (
                                                            <select
                                                                value={line.variation_id || ''}
                                                                onChange={(e) => handleVariationChange(idx, e.target.value)}
                                                                required
                                                                className="mt-1 w-full bg-indigo-50/70 border border-indigo-200 rounded-lg px-2 py-1 text-[11px] text-indigo-900 font-semibold focus:bg-white focus:outline-none focus:border-[var(--color-action)]"
                                                            >
                                                                <option value="">اختر المتغير...</option>
                                                                {selectedProduct.variations.map((v) => (
                                                                    <option key={v.id} value={v.id}>
                                                                        {v.name} {v.sku ? `(${v.sku})` : ''}
                                                                    </option>
                                                                ))}
                                                            </select>
                                                        )}
                                                        {line.price_changed && (
                                                            <span className="text-[10px] text-amber-700 font-bold block mt-0.5">
                                                                السعر تغير عن الفاتورة المصدر
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-2.5 py-2">
                                                        <input
                                                            type="number"
                                                            step="any"
                                                            min="1"
                                                            readOnly={selectedProduct?.tracking_type === 'serial'}
                                                            value={line.quantity}
                                                            onChange={(e) => handleLineChange(idx, 'quantity', e.target.value)}
                                                            className={`w-full bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 text-xs text-center font-mono font-bold focus:bg-white focus:outline-none focus:border-[var(--color-action)] ${
                                                                selectedProduct?.tracking_type === 'serial' ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : ''
                                                            }`}
                                                        />
                                                    </td>
                                                    <td className="px-2.5 py-2">
                                                        <input
                                                            type="number"
                                                            step="0.01"
                                                            min="0"
                                                            value={line.unit_price}
                                                            onChange={(e) => handleLineChange(idx, 'unit_price', e.target.value)}
                                                            className="w-full bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 text-xs text-left font-mono font-bold focus:bg-white focus:outline-none focus:border-[var(--color-action)]"
                                                        />
                                                    </td>
                                                    <td className="px-2.5 py-2">
                                                        <input
                                                            type="number"
                                                            step="0.01"
                                                            min="0"
                                                            value={line.discount_value}
                                                            onChange={(e) => handleLineChange(idx, 'discount_value', e.target.value)}
                                                            placeholder="0"
                                                            className="w-full bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 text-xs text-left font-mono font-semibold focus:bg-white focus:outline-none focus:border-[var(--color-action)]"
                                                        />
                                                    </td>
                                                    <td className="px-2.5 py-2 text-left font-mono text-slate-600" dir="ltr">
                                                        {formatCurrency(line.tax_amount)}
                                                    </td>
                                                    <td className="px-2.5 py-2 text-left font-mono text-slate-700" dir="ltr">
                                                        {formatCurrency(unitPriceWithTax)}
                                                    </td>
                                                    <td className="px-2.5 py-2 text-left font-mono font-bold text-emerald-700" dir="ltr">
                                                        {formatCurrency(line.total_amount)}
                                                    </td>
                                                    <td className="px-2 py-2 text-center">
                                                        <button
                                                            type="button"
                                                            onClick={() => removeLine(idx)}
                                                            className="p-1 text-slate-400 hover:text-rose-600 transition"
                                                            title="حذف السطر"
                                                        >
                                                            <Trash2 className="w-3.5 h-3.5" />
                                                        </button>
                                                    </td>
                                                </tr>

                                                {/* Serial Selection Drawer if Serial Tracked */}
                                                {selectedProduct?.tracking_type === 'serial' && (
                                                    <tr>
                                                        <td colSpan="9" className="px-4 py-2.5 bg-blue-50/50 border-b border-blue-100">
                                                            <div className="space-y-1.5">
                                                                <div className="flex items-center justify-between text-xs">
                                                                    <span className="font-bold text-[var(--color-action)] flex items-center gap-1">
                                                                        <Hash className="w-3.5 h-3.5" />
                                                                        <span>اختر الأجهزة بالسيريال (المتوفر بالمستودع: {availableSerials.length})</span>
                                                                    </span>
                                                                    <span className="font-bold text-slate-700 font-mono">
                                                                        تم اختيار: {line.serial_ids?.length || 0} جهاز
                                                                    </span>
                                                                </div>

                                                                {availableSerials.length === 0 ? (
                                                                    <p className="text-rose-600 text-[11px] font-semibold">
                                                                        لا توجد أجهزة متوفرة (in_stock) في هذا المستودع.
                                                                    </p>
                                                                ) : (
                                                                    <div className="flex flex-wrap gap-1.5 max-h-28 overflow-y-auto pt-1">
                                                                        {availableSerials.map((s) => {
                                                                            const isSelected = line.serial_ids?.includes(s.id);
                                                                            return (
                                                                                <button
                                                                                    key={s.id}
                                                                                    type="button"
                                                                                    onClick={() => handleSerialToggle(idx, s.id)}
                                                                                    className={`px-2 py-1 rounded-lg text-xs font-mono border transition ${
                                                                                        isSelected
                                                                                            ? 'bg-blue-600 border-blue-600 text-white font-bold'
                                                                                            : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-100'
                                                                                    }`}
                                                                                >
                                                                                    {s.serial_number} {s.imei1 ? `(${s.imei1})` : ''}
                                                                                </button>
                                                                            );
                                                                        })}
                                                                    </div>
                                                                )}
                                                            </div>
                                                        </td>
                                                    </tr>
                                                )}
                                            </React.Fragment>
                                        );
                                    })}
                                </tbody>
                                {/* Totals Summary Row */}
                                <tfoot className="bg-slate-50 font-bold text-slate-800 border-t border-slate-200">
                                    <tr>
                                        <td colSpan="2" className="px-3 py-2.5">
                                            <span>عدد الأصناف: </span>
                                            <span className="font-mono text-[var(--color-action)]">{linesCount}</span>
                                            <span className="mx-2 text-slate-300">|</span>
                                            <span>مجموع الكميات: </span>
                                            <span className="font-mono text-[var(--color-action)]">{totalQuantity}</span>
                                        </td>
                                        <td colSpan="5" className="px-3 py-2.5 text-left text-slate-600">
                                            المجموع قبل الخصم العام:
                                        </td>
                                        <td className="px-3 py-2.5 text-left font-mono text-emerald-700" dir="ltr">
                                            {formatCurrency(linesSubtotal)}
                                        </td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    {/* Bottom Section: Discounts, Shipping, Multi-payment, and Summary */}
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                        {/* Discounts, Shipping & Multi-Payment */}
                        <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
                            <h2 className="text-sm font-bold text-slate-800 flex items-center gap-2 border-b border-slate-100 pb-3">
                                <Percent className="w-4 h-4 text-[var(--color-action)]" />
                                <span>الخصم، الشحن والدفع الفوري</span>
                            </h2>

                            {/* Discounts & Shipping Row */}
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="text-xs font-bold text-slate-800 mb-1.5 block">خصم مخصص من النظام</label>
                                    <select
                                        value={data.discount_id}
                                        onChange={(e) => setData('discount_id', e.target.value)}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                    >
                                        <option value="">بدون خصم تلقائي</option>
                                        {discounts.map((d) => (
                                            <option key={d.id} value={d.id}>
                                                {d.name} ({d.value} {d.type === 'percentage' ? '%' : 'ر.س'})
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className="text-xs font-bold text-slate-800 mb-1.5 block">رسوم الشحن والتوصيل</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={data.shipping_amount}
                                        onChange={(e) => setData('shipping_amount', e.target.value)}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 font-mono font-bold focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                    />
                                </div>
                            </div>

                            {/* Multi-Payment Section */}
                            <div className="pt-3 border-t border-slate-100 space-y-3">
                                <div className="flex items-center justify-between">
                                    <div className="flex items-center gap-2">
                                        <CreditCard className="w-4 h-4 text-[var(--color-action)]" />
                                        <span className="text-xs font-bold text-slate-800">الدفع الفوري بأكثر من وسيلة</span>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={addPaymentRow}
                                        className="text-xs text-[var(--color-action)] hover:underline font-bold"
                                    >
                                        + إضافة وسيلة دفع
                                    </button>
                                </div>

                                {(data.payments || []).length === 0 ? (
                                    <div className="p-3 bg-slate-50 rounded-xl border border-slate-200 text-center text-xs text-slate-500">
                                        لم يتم إضافة أي دفعات. ستكون الفاتورة آجلة بالكامل ما لم يُسجل سداد.
                                    </div>
                                ) : (
                                    <div className="space-y-2.5">
                                        {data.payments.map((pmt, pIdx) => {
                                            const selectedMethod = selectablePaymentMethods.find((m) => String(m.id) === String(pmt.payment_method_id));
                                            return (
                                            <div key={pIdx} className="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-2 text-xs">
                                                <div className="flex items-center justify-between">
                                                    <span className="font-bold text-slate-700">دفعة #{pIdx + 1}</span>
                                                    <button
                                                        type="button"
                                                        onClick={() => removePaymentRow(pIdx)}
                                                        className="text-rose-500 hover:text-rose-700"
                                                    >
                                                        <Trash2 className="w-3.5 h-3.5" />
                                                    </button>
                                                </div>

                                                <div className="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                                    <div>
                                                        <label className="text-[11px] font-bold text-slate-700 mb-1 block">المبلغ</label>
                                                        <input
                                                            type="number"
                                                            step="0.01"
                                                            min="0"
                                                            value={pmt.amount}
                                                            onChange={(e) => updatePaymentRow(pIdx, 'amount', e.target.value)}
                                                            className="w-full bg-white border border-slate-200 rounded-lg px-2 py-1.5 font-mono font-bold text-xs text-slate-800"
                                                        />
                                                    </div>

                                                    <div>
                                                        <label className="text-[11px] font-bold text-slate-700 mb-1 block">طريقة الدفع</label>
                                                        <select
                                                            value={pmt.payment_method_id}
                                                            onChange={(e) => updatePaymentRow(pIdx, 'payment_method_id', e.target.value)}
                                                            className="w-full bg-white border border-slate-200 rounded-lg px-2 py-1.5 font-semibold text-xs text-slate-800"
                                                        >
                                                            {selectablePaymentMethods.map((m) => (
                                                                <option key={m.id} value={m.id}>{m.name}</option>
                                                            ))}
                                                        </select>
                                                    </div>

                                                    {selectedMethod?.type === 'cash' && (
                                                        <div>
                                                            <label className="text-[11px] font-bold text-slate-700 mb-1 block">الخزينة</label>
                                                            <select
                                                                value={pmt.treasury_id || ''}
                                                                onChange={(e) => updatePaymentRow(pIdx, 'treasury_id', e.target.value)}
                                                                className="w-full bg-white border border-slate-200 rounded-lg px-2 py-1.5 font-semibold text-xs text-slate-800"
                                                            >
                                                                <option value="">الحساب الافتراضي للوسيلة</option>
                                                                {branchTreasuries.map((t) => (
                                                                    <option key={t.id} value={t.id}>{t.name}</option>
                                                                ))}
                                                            </select>
                                                        </div>
                                                    )}

                                                    {selectedMethod?.type === 'bank' && (
                                                        <div>
                                                            <label className="text-[11px] font-bold text-slate-700 mb-1 block">الحساب البنكي</label>
                                                            <select
                                                                value={pmt.bank_account_id || ''}
                                                                onChange={(e) => updatePaymentRow(pIdx, 'bank_account_id', e.target.value)}
                                                                className="w-full bg-white border border-slate-200 rounded-lg px-2 py-1.5 font-semibold text-xs text-slate-800"
                                                            >
                                                                <option value="">الحساب الافتراضي للوسيلة</option>
                                                                {branchBankAccounts.map((b) => (
                                                                    <option key={b.id} value={b.id}>{b.bank_name} ({b.account_number})</option>
                                                                ))}
                                                            </select>
                                                        </div>
                                                    )}

                                                    <div>
                                                        <label className="text-[11px] font-bold text-slate-700 mb-1 block">المرجع</label>
                                                        <input
                                                            type="text"
                                                            value={pmt.reference}
                                                            onChange={(e) => updatePaymentRow(pIdx, 'reference', e.target.value)}
                                                            placeholder="رقم الإيصال..."
                                                            className="w-full bg-white border border-slate-200 rounded-lg px-2 py-1.5 text-xs text-slate-800"
                                                        />
                                                    </div>
                                                </div>

                                                <div>
                                                    <label className="text-[11px] font-bold text-slate-700 mb-1 block">ملاحظة الدفع</label>
                                                    <input
                                                        type="text"
                                                        value={pmt.notes}
                                                        onChange={(e) => updatePaymentRow(pIdx, 'notes', e.target.value)}
                                                        placeholder="أي بيان حول الدفعة..."
                                                        className="w-full bg-white border border-slate-200 rounded-lg px-2 py-1 text-xs text-slate-800"
                                                    />
                                                </div>
                                            </div>
                                            );
                                        })}

                                        <div className="flex justify-between items-center text-xs p-2 bg-emerald-50 rounded-lg border border-emerald-200 text-emerald-800 font-bold">
                                            <span>مجموع المدفوع: {formatCurrency(totalPaidAmount)}</span>
                                            <span>المتبقي: {formatCurrency(remainingBalance)}</span>
                                        </div>
                                    </div>
                                )}
                            </div>
                        </div>

                        {/* Summary & Submit */}
                        <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs flex flex-col justify-between space-y-4">
                            <h2 className="text-sm font-bold text-slate-800 border-b border-slate-100 pb-3">
                                ملخص الفاتورة النهائي
                            </h2>

                            <div className="space-y-2.5 text-xs">
                                <div className="flex justify-between text-slate-600 font-medium">
                                    <span>المجموع الفرعي للبنود:</span>
                                    <span className="font-bold text-slate-900 font-mono" dir="ltr">{formatCurrency(linesSubtotal)}</span>
                                </div>

                                {headerDiscount > 0 && (
                                    <div className="flex justify-between text-amber-700 font-semibold">
                                        <span>إجمالي الخصم المطبق:</span>
                                        <span className="font-bold font-mono" dir="ltr">-{formatCurrency(headerDiscount)}</span>
                                    </div>
                                )}

                                {linesTaxTotal > 0 && (
                                    <div className="flex justify-between text-slate-600 font-medium">
                                        <span>ضريبة القيمة المضافة:</span>
                                        <span className="font-bold text-slate-900 font-mono" dir="ltr">+{formatCurrency(linesTaxTotal)}</span>
                                    </div>
                                )}

                                {shipping > 0 && (
                                    <div className="flex justify-between text-slate-600 font-medium">
                                        <span>رسوم الشحن والتوصيل:</span>
                                        <span className="font-bold text-slate-900 font-mono" dir="ltr">+{formatCurrency(shipping)}</span>
                                    </div>
                                )}

                                <div className="flex justify-between text-base font-bold text-slate-900 border-t border-slate-100 pt-3">
                                    <span className="text-emerald-700">الإجمالي النهائي المستحق:</span>
                                    <span className="text-emerald-700 font-mono font-black text-lg" dir="ltr">{formatCurrency(grandTotal)}</span>
                                </div>

                                {totalPaidAmount > 0 && (
                                    <div className="flex justify-between text-xs font-semibold text-emerald-700">
                                        <span>المدفوع فوري:</span>
                                        <span className="font-mono" dir="ltr">{formatCurrency(totalPaidAmount)}</span>
                                    </div>
                                )}

                                <div className="flex justify-between text-xs font-bold text-rose-700">
                                    <span>المتبقي الآجل:</span>
                                    <span className="font-mono" dir="ltr">{formatCurrency(remainingBalance)}</span>
                                </div>
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="w-full py-3 bg-[var(--color-action)] hover:opacity-90 disabled:opacity-50 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <Save className="w-4 h-4" />
                                <span>
                                    {processing
                                        ? 'جارِ الحفظ...'
                                        : data.save_as === 'draft'
                                        ? 'حفظ كمسودة مبيعات'
                                        : data.save_as === 'quotation'
                                        ? 'حفظ كعرض سعر للعميل'
                                        : 'حفظ واعتماد فاتورة المبيعات'}
                                </span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            {/* Quick Customer Modal */}
            <ModalShell
                open={showQuickCustomerModal}
                onClose={() => setShowQuickCustomerModal(false)}
                title="إضافة عميل سريع"
            >
                <form onSubmit={handleQuickCustomerSubmit} className="space-y-4 text-xs">
                    {quickCustomerError && (
                        <p className="p-2 bg-rose-50 text-rose-600 rounded-lg font-semibold">{quickCustomerError}</p>
                    )}

                    <div>
                        <label className="text-xs font-bold text-slate-800 mb-1 block">اسم العميل *</label>
                        <input
                            type="text"
                            required
                            value={quickCustomer.name}
                            onChange={(e) => setQuickCustomer({ ...quickCustomer, name: e.target.value })}
                            placeholder="الاسم الكامل للعميل أو المؤسسة..."
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-900 focus:bg-white focus:outline-none focus:border-[var(--color-action)]"
                        />
                    </div>

                    <div>
                        <label className="text-xs font-bold text-slate-800 mb-1 block">رقم الهاتف / الجوال</label>
                        <input
                            type="text"
                            value={quickCustomer.phone}
                            onChange={(e) => setQuickCustomer({ ...quickCustomer, phone: e.target.value })}
                            placeholder="05xxxxxxxx"
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-900 font-mono focus:bg-white focus:outline-none focus:border-[var(--color-action)]"
                        />
                    </div>

                    <div>
                        <label className="text-xs font-bold text-slate-800 mb-1 block">مجموعة جهات التعامل</label>
                        <select
                            value={quickCustomer.customer_group_id}
                            onChange={(e) => setQuickCustomer({ ...quickCustomer, customer_group_id: e.target.value })}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-900 focus:bg-white focus:outline-none focus:border-[var(--color-action)]"
                        >
                            <option value="">افتراضي (بدون مجموعة)</option>
                            {customerGroups.map((g) => (
                                <option key={g.id} value={g.id}>{g.name}</option>
                            ))}
                        </select>
                    </div>

                    <div className="flex gap-2 pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            onClick={() => setShowQuickCustomerModal(false)}
                            className="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200"
                        >
                            إلغاء
                        </button>
                        <button
                            type="submit"
                            disabled={quickCustomerLoading}
                            className="flex-1 py-2 bg-[var(--color-action)] hover:opacity-90 disabled:opacity-50 text-white font-bold rounded-xl text-xs"
                        >
                            {quickCustomerLoading ? 'جارِ الحفظ...' : 'حفظ واختيار العميل'}
                        </button>
                    </div>
                </form>
            </ModalShell>
        </AppLayout>
    );
}
