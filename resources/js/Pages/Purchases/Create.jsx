import React, { useState, useRef } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import SearchableSelect from '@/Components/SearchableSelect';
import {
    ShoppingBag, Plus, Trash2, Calendar, Building2, Warehouse,
    UserCheck, Receipt, Truck, Percent, AlertCircle, ArrowRight,
    Save, CheckCircle2, Barcode, X, CreditCard, FileText,
    ChevronDown, Package, Tag, DollarSign, Info,
} from 'lucide-react';

/* ─── نافذة منبثقة عامة ─── */
function Modal({ open, title, onClose, children }) {
    if (!open) return null;
    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div className="absolute inset-0 bg-black/40 backdrop-blur-sm" onClick={onClose} />
            <div className="relative z-10 bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
                <div className="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                    <h3 className="text-sm font-bold text-slate-800">{title}</h3>
                    <button onClick={onClose} className="p-1.5 hover:bg-slate-100 rounded-lg transition">
                        <X className="w-4 h-4 text-slate-500" />
                    </button>
                </div>
                <div className="p-5">{children}</div>
            </div>
        </div>
    );
}

/* ─── حقل إدخال موحد ─── */
function Field({ label, required, error, children }) {
    return (
        <div>
            <label className="block text-xs font-bold text-slate-700 mb-1.5">
                {label} {required && <span className="text-rose-500">*</span>}
            </label>
            {children}
            {error && <p className="text-[11px] text-rose-600 mt-1">{error}</p>}
        </div>
    );
}

function Input({ className = '', ...props }) {
    return (
        <input
            {...props}
            className={`w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800
                focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition ${className}`}
        />
    );
}

function Select({ className = '', children, ...props }) {
    return (
        <select
            {...props}
            className={`w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800
                focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition ${className}`}
        >
            {children}
        </select>
    );
}

/* ─── نموذج إضافة مورد سريع ─── */
function QuickSupplierModal({ open, onClose, onSaved }) {
    const [form, setForm] = useState({ name: '', phone: '', tax_number: '', opening_balance: 0 });
    const [saving, setSaving] = useState(false);
    const [errors, setErrors] = useState({});

    React.useEffect(() => {
        if (open) setErrors({});
    }, [open]);

    const save = async () => {
        setSaving(true);
        setErrors({});
        try {
            const res = await window.axios.post('/contacts/suppliers', {
                ...form,
                type: 'supplier',
                opening_balance: Number(form.opening_balance) || 0,
            }, {
                headers: { Accept: 'application/json' },
            });
            setForm({ name: '', phone: '', tax_number: '', opening_balance: 0 });
            onSaved?.(res.data?.contact);
            onClose();
        } catch (err) {
            if (err.response?.status === 422 && err.response?.data?.errors) {
                const flat = {};
                Object.entries(err.response.data.errors).forEach(([k, v]) => {
                    flat[k] = Array.isArray(v) ? v[0] : v;
                });
                setErrors(flat);
            } else {
                setErrors({ general: err.response?.data?.message || 'تعذر حفظ المورد.' });
            }
        } finally {
            setSaving(false);
        }
    };

    return (
        <Modal open={open} title="إضافة مورد جديد سريع" onClose={onClose}>
            <div className="space-y-3">
                {errors.general && (
                    <div className="p-2.5 text-xs text-red-700 bg-red-50 border border-red-200 rounded-xl">{errors.general}</div>
                )}
                <Field label="اسم المورد" required error={errors.name}>
                    <Input value={form.name} onChange={e => setForm(p => ({ ...p, name: e.target.value }))} placeholder="اسم المورد..." />
                </Field>
                <Field label="رقم الجوال" error={errors.phone}>
                    <Input value={form.phone} onChange={e => setForm(p => ({ ...p, phone: e.target.value }))} placeholder="05xxxxxxxx" />
                </Field>
                <Field label="الرقم الضريبي" error={errors.tax_number}>
                    <Input value={form.tax_number} onChange={e => setForm(p => ({ ...p, tax_number: e.target.value }))} placeholder="300xxxxxxxxx" />
                </Field>
                <Field label="رصيد افتتاحي" error={errors.opening_balance}>
                    <Input type="number" min="0" step="any" value={form.opening_balance}
                        onChange={e => setForm(p => ({ ...p, opening_balance: e.target.value }))} />
                </Field>
                <div className="flex justify-end gap-2 pt-2">
                    <button type="button" onClick={onClose} className="px-4 py-2 text-xs text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">إلغاء</button>
                    <button type="button" onClick={save} disabled={saving}
                        className="px-4 py-2 text-xs font-bold text-white bg-[#1E6CB6] hover:bg-blue-700 rounded-xl transition disabled:opacity-50">
                        {saving ? 'جارٍ الحفظ...' : 'إضافة المورد'}
                    </button>
                </div>
            </div>
        </Modal>
    );
}

/* ─── نموذج إضافة منتج سريع ─── */
function QuickProductModal({ open, onClose, onSaved, units = [] }) {
    const defaultUnitId = units[0]?.id || '';
    const [form, setForm] = useState({
        name: '',
        sku: '',
        unit_id: defaultUnitId,
        cost_price: 0,
        selling_price: 0,
        type: 'single',
        tracking_type: 'none',
    });
    const [saving, setSaving] = useState(false);
    const [errors, setErrors] = useState({});

    React.useEffect(() => {
        if (open) {
            setErrors({});
            setForm((p) => ({ ...p, unit_id: p.unit_id || units[0]?.id || '' }));
        }
    }, [open, units]);

    const save = async () => {
        setSaving(true);
        setErrors({});
        try {
            const payload = {
                ...form,
                sku: form.sku?.trim() || `PRD-${Date.now().toString().slice(-6)}`,
                unit_id: form.unit_id || units[0]?.id,
                cost_price: Number(form.cost_price) || 0,
                selling_price: Number(form.selling_price) || 0,
            };
            const res = await window.axios.post('/products', payload, {
                headers: { Accept: 'application/json' },
            });
            setForm({
                name: '',
                sku: '',
                unit_id: units[0]?.id || '',
                cost_price: 0,
                selling_price: 0,
                type: 'single',
                tracking_type: 'none',
            });
            onSaved?.(res.data?.product);
            onClose();
        } catch (err) {
            if (err.response?.status === 422 && err.response?.data?.errors) {
                const flat = {};
                Object.entries(err.response.data.errors).forEach(([k, v]) => {
                    flat[k] = Array.isArray(v) ? v[0] : v;
                });
                setErrors(flat);
            } else {
                setErrors({ general: err.response?.data?.message || 'تعذر حفظ المنتج.' });
            }
        } finally {
            setSaving(false);
        }
    };

    return (
        <Modal open={open} title="إضافة منتج جديد سريع" onClose={onClose}>
            <div className="space-y-3">
                {errors.general && (
                    <div className="p-2.5 text-xs text-red-700 bg-red-50 border border-red-200 rounded-xl">{errors.general}</div>
                )}
                <Field label="اسم المنتج" required error={errors.name}>
                    <Input value={form.name} onChange={e => setForm(p => ({ ...p, name: e.target.value }))} placeholder="اسم المنتج..." />
                </Field>
                <div className="grid grid-cols-2 gap-3">
                    <Field label="كود SKU (تلقائي إن فُرغ)" error={errors.sku}>
                        <Input value={form.sku} onChange={e => setForm(p => ({ ...p, sku: e.target.value }))} placeholder="SKU-001" />
                    </Field>
                    <Field label="الوحدة" required error={errors.unit_id}>
                        <Select value={form.unit_id} onChange={e => setForm(p => ({ ...p, unit_id: e.target.value }))}>
                            {units.map(u => <option key={u.id} value={u.id}>{u.name}{u.symbol ? ` (${u.symbol})` : ''}</option>)}
                        </Select>
                    </Field>
                </div>
                <div className="grid grid-cols-2 gap-3">
                    <Field label="سعر الشراء الافتراضي" required error={errors.cost_price}>
                        <Input type="number" min="0" step="any" value={form.cost_price}
                            onChange={e => setForm(p => ({ ...p, cost_price: e.target.value }))} />
                    </Field>
                    <Field label="سعر البيع الافتراضي" required error={errors.selling_price}>
                        <Input type="number" min="0" step="any" value={form.selling_price}
                            onChange={e => setForm(p => ({ ...p, selling_price: e.target.value }))} />
                    </Field>
                </div>
                <Field label="نوع التتبع" error={errors.tracking_type}>
                    <Select value={form.tracking_type} onChange={e => setForm(p => ({ ...p, tracking_type: e.target.value }))}>
                        <option value="none">بدون تتبع</option>
                        <option value="serial">سيريال</option>
                    </Select>
                </Field>
                <div className="flex justify-end gap-2 pt-2">
                    <button type="button" onClick={onClose} className="px-4 py-2 text-xs text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">إلغاء</button>
                    <button type="button" onClick={save} disabled={saving}
                        className="px-4 py-2 text-xs font-bold text-white bg-[#1E6CB6] hover:bg-blue-700 rounded-xl transition disabled:opacity-50">
                        {saving ? 'جارٍ الحفظ...' : 'إضافة المنتج'}
                    </button>
                </div>
            </div>
        </Modal>
    );
}

/* ═══════════════════════════════════════════════════════════
   الصفحة الرئيسية
═══════════════════════════════════════════════════════════ */
export default function PurchaseCreate({
    branches = [],
    warehouses = [],
    suppliers = [],
    taxes = [],
    paymentMethods = [],
    treasuries = [],
    bankAccounts = [],
    costCenters = [],
    products = [],
    units = [],
    openFiscalYear = null,
    defaultBranchId = null,
    fromRequest = null,
}) {
    const today = new Date().toISOString().split('T')[0];
    const documentRef = useRef(null);

    // تجهيز السطور الأولية إن كان هناك تحويل من طلبية
    const initialLines = () => {
        if (fromRequest && fromRequest.lines && fromRequest.lines.length > 0) {
            return fromRequest.lines
                .filter(l => (parseFloat(l.remaining_quantity ?? l.quantity)) > 0)
                .map(l => {
                    const remQty = parseFloat(l.remaining_quantity ?? l.quantity);
                    const cost = parseFloat(l.unit_cost);
                    const discPct = parseFloat(l.discount_percent || 0);
                    const subtotal = remQty * cost;
                    const discAmt = (subtotal * discPct) / 100;
                    const taxAmt = parseFloat(l.tax_amount || 0);
                    return {
                        purchase_request_line_id: l.id,
                        product_id: l.product_id,
                        variation_id: l.variation_id || null,
                        quantity: remQty,
                        unit_cost: cost,
                        discount_percent: discPct,
                        discount_amount: discAmt,
                        tax_id: l.tax_id || '',
                        tax_amount: taxAmt,
                        total_amount: Math.max(0, subtotal - discAmt) + taxAmt,
                        profit_margin: 0,
                        selling_price_inc_tax: 0,
                        serial_ids: [],
                        availableSerials: [],
                        expiry_date: '',
                        notes: '',
                    };
                });
        }
        return [newLine(taxes)];
    };

    // ── نوافذ سريعة ──
    const [showSupplierModal, setShowSupplierModal] = useState(false);
    const [showProductModal, setShowProductModal]   = useState(false);
    const [showPaymentSection, setShowPaymentSection] = useState(false);
    const [documentName, setDocumentName] = useState('');

    const { data, setData, post, processing, errors, transform } = useForm({
        purchase_request_id:  fromRequest?.id ?? '',
        contact_id:           fromRequest?.supplier_id ?? '',
        branch_id:            fromRequest?.branch_id || defaultBranchId || (branches[0]?.id ?? ''),
        warehouse_id:         fromRequest?.warehouse_id || (warehouses[0]?.id ?? ''),
        date:                 today,
        notes:                fromRequest?.notes || '',
        // شحن
        shipping_charges:     fromRequest?.shipping_charges ? parseFloat(fromRequest.shipping_charges) : 0,
        shipping_details:     fromRequest?.shipping_details || '',
        shipping_address:     fromRequest?.shipping_address || '',
        // خصم الفاتورة
        discount_type:        'fixed',
        discount_rate:        0,
        // شروط الدفع
        payment_term_number:  fromRequest?.payment_term_number || '',
        payment_term_type:    fromRequest?.payment_term_type || 'days',
        // أخرى
        cost_center_id:       fromRequest?.cost_center_id || '',
        document:             '',
        document_file:        null,
        auto_receive:         false,
        // دفعة فورية
        initial_payment: {
            amount:            '',
            date:              today,
            payment_method_id: paymentMethods[0]?.id ?? '',
            treasury_id:       '',
            bank_account_id:   '',
            reference:         '',
            notes:             '',
        },
        lines: initialLines().length > 0 ? initialLines() : [newLine(taxes)],
    });

    function newLine(taxList) {
        return {
            product_id: '', variation_id: '', quantity: 1,
            unit_cost: 0, discount_amount: 0, discount_percent: 0,
            tax_id: taxList[0]?.id ?? '', tax_amount: 0, total_amount: 0,
            profit_margin: 0, selling_price_inc_tax: 0,
            serial_ids: [], tracking_type: 'none', expiry_date: '', notes: '',
        };
    }

    const filteredWarehouses = warehouses.filter(
        w => !data.branch_id || Number(w.branch_id) === Number(data.branch_id)
    );

    const filteredTreasuries = treasuries.filter(
        t => !data.branch_id || Number(t.branch_id) === Number(data.branch_id)
    );
    const filteredBankAccounts = bankAccounts.filter(
        b => !data.branch_id || Number(b.branch_id) === Number(data.branch_id)
    );

    /* ── حساب سطر ── */
    const calcLine = (line) => {
        const qty     = Number(line.quantity || 0);
        const cost    = Number(line.unit_cost || 0);
        const discAmt = Number(line.discount_amount || 0);
        const discPct = Number(line.discount_percent || 0);
        const grossAmt = cost * qty;

        // أيّهما أكبر: المبلغ المباشر أو المبلغ المحسوب من النسبة
        const effectiveDisc = discAmt > 0 ? discAmt : (discPct > 0 ? grossAmt * discPct / 100 : 0);

        const subtotal = Math.max(0, grossAmt - effectiveDisc);
        const selectedTax = taxes.find(t => t.id === Number(line.tax_id));
        const taxRate = selectedTax ? Number(selectedTax.rate) / 100 : 0;
        const taxAmt  = Math.round(subtotal * taxRate * 100) / 100;
        return { subtotal, taxAmt, total: Math.round((subtotal + taxAmt) * 100) / 100 };
    };

    const handleProductChange = (index, productId) => {
        const prod = products.find(p => p.id === Number(productId));
        const updatedLines = [...data.lines];
        if (prod) {
            const cost = Number(prod.cost_price || 0);
            updatedLines[index] = {
                ...updatedLines[index],
                product_id:    prod.id,
                variation_id:  prod.variations?.[0]?.id || '',
                unit_cost:     cost,
                tracking_type: prod.tracking_type || 'none',
                serial_ids:    [],
            };
            const c = calcLine({ ...updatedLines[index], unit_cost: cost });
            updatedLines[index].tax_amount   = c.taxAmt;
            updatedLines[index].total_amount = c.total;
        } else {
            updatedLines[index] = { ...updatedLines[index], product_id: '', variation_id: '', unit_cost: 0, tax_amount: 0, total_amount: 0, tracking_type: 'none', serial_ids: [] };
        }
        setData('lines', updatedLines);
    };

    const handleLineChange = (index, field, value) => {
        const updatedLines = [...data.lines];
        updatedLines[index] = { ...updatedLines[index], [field]: value };

        // إعادة حساب عند تغيير الكمية / السعر / الخصم / الضريبة
        if (['quantity', 'unit_cost', 'discount_amount', 'discount_percent', 'tax_id'].includes(field)) {
            // إذا غيّر الخصم المبلغ، صفّر النسبة والعكس
            if (field === 'discount_amount' && Number(value) > 0) updatedLines[index].discount_percent = 0;
            if (field === 'discount_percent' && Number(value) > 0) updatedLines[index].discount_amount = 0;

            const c = calcLine(updatedLines[index]);
            updatedLines[index].tax_amount   = c.taxAmt;
            updatedLines[index].total_amount = c.total;
        }
        setData('lines', updatedLines);
    };

    const addLine = () => setData('lines', [...data.lines, newLine(taxes)]);
    const removeLine = idx => {
        if (data.lines.length <= 1) return;
        setData('lines', data.lines.filter((_, i) => i !== idx));
    };

    /* ── إجماليات الفاتورة ── */
    const linesSubtotal   = data.lines.reduce((s, l) => s + (Number(l.unit_cost || 0) * Number(l.quantity || 0)), 0);
    const linesDiscounts  = data.lines.reduce((s, l) => {
        const a = Number(l.discount_amount || 0);
        const p = Number(l.discount_percent || 0);
        return s + (a > 0 ? a : linesSubtotal > 0 ? (Number(l.unit_cost || 0) * Number(l.quantity || 0)) * p / 100 : 0);
    }, 0);
    const linesTax        = data.lines.reduce((s, l) => s + Number(l.tax_amount || 0), 0);
    const linesNetSubtotal = Math.max(0, linesSubtotal - linesDiscounts);

    // خصم الفاتورة
    const invDiscAmt = data.discount_type === 'percentage'
        ? linesNetSubtotal * Number(data.discount_rate || 0) / 100
        : Number(data.discount_rate || 0);

    const shipping = Number(data.shipping_charges || 0);
    const netTotal = Math.max(0, linesNetSubtotal - invDiscAmt + linesTax + shipping);

    const fmt = val => Number(val || 0).toLocaleString('ar-SA', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ر.س';

    const handleSubmit = (e) => {
        e.preventDefault();
        transform((currentData) => {
            const payload = { ...currentData };
            if (!showPaymentSection || !Number(payload.initial_payment?.amount)) {
                delete payload.initial_payment;
            }
            if (!payload.document_file) {
                delete payload.document_file;
            }
            return payload;
        });

        post('/purchases', { forceFormData: true });
    };

    /* ─────────────── JSX ─────────────── */
    return (
        <AppLayout>
            <Head title="إضافة فاتورة مشتريات جديدة" />

            {/* Modals */}
            <QuickSupplierModal open={showSupplierModal} onClose={() => setShowSupplierModal(false)}
                onSaved={() => router.reload({ only: ['suppliers'] })} />
            <QuickProductModal  open={showProductModal}  onClose={() => setShowProductModal(false)}
                units={units}
                onSaved={() => router.reload({ only: ['products'] })} />

            <form onSubmit={handleSubmit} className="space-y-5">

                {/* ── Header ── */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <Link href="/purchases/list"
                            className="p-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl transition shadow-sm"
                            title="العودة للقائمة">
                            <ArrowRight className="w-5 h-5" />
                        </Link>
                        <div>
                            <h1 className="text-xl font-bold text-slate-800">إضافة فاتورة مشتريات جديدة</h1>
                            <p className="text-xs text-slate-500">تسجيل أمر شراء، إثبات المديونية، وتوريد المخزون</p>
                        </div>
                    </div>
                    <div className="flex items-center gap-2">
                        <Link href="/purchases/list"
                            className="px-4 py-2 bg-white text-slate-600 border border-slate-200 text-xs font-semibold rounded-xl hover:bg-slate-50 transition">
                            إلغاء
                        </Link>
                        <button type="submit" disabled={processing}
                            className="inline-flex items-center gap-2 px-5 py-2 bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-bold rounded-xl shadow-sm disabled:opacity-50 transition">
                            <Save className="w-4 h-4" />
                            {processing ? 'جارٍ الحفظ...' : 'حفظ الفاتورة'}
                        </button>
                    </div>
                </div>

                {/* ── تحذير السنة المالية ── */}
                {!openFiscalYear && (
                    <div className="p-4 bg-rose-50 border border-rose-200 rounded-2xl flex items-center gap-3 text-rose-700 text-xs font-medium">
                        <AlertCircle className="w-5 h-5 flex-shrink-0" />
                        <span>تحذير: لا توجد سنة مالية مفتوحة. لن تتمكن من حفظ الفاتورة حتى تفتح سنة مالية.</span>
                    </div>
                )}

                {/* ── تنبيه التحويل من طلبية شراء ── */}
                {fromRequest && (
                    <div className="p-4 bg-blue-50 border border-blue-200 rounded-2xl flex items-center justify-between text-blue-800 text-xs font-medium">
                        <div className="flex items-center gap-3">
                            <Package className="w-5 h-5 text-blue-600 flex-shrink-0" />
                            <span>
                                يتم إنشاء هذه الفاتورة محولةً من طلبية الشراء رقم: <strong>{fromRequest.request_number}</strong>.
                                يمكنك تعديل الكميات لتحويل جزئي أو استلام كامل.
                            </span>
                        </div>
                        <span className="px-2.5 py-1 bg-blue-100 text-blue-700 rounded-lg font-bold text-[11px]">
                            تحويل إلى فاتورة
                        </span>
                    </div>
                )}

                {/* ══ بيانات الرأس ══ */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4">
                    <h2 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <Receipt className="w-4 h-4 text-[#1E6CB6]" /> بيانات الفاتورة الأساسية
                    </h2>

                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        {/* المورد */}
                        <Field label="المورد" required error={errors.contact_id}>
                            <div className="flex gap-1">
                                <SearchableSelect
                                    value={data.contact_id}
                                    onChange={(val) => setData('contact_id', val)}
                                    placeholder="اختر المورد..."
                                    searchPlaceholder="ابحث عن المورد بالاسم أو الجوال..."
                                    className="flex-1"
                                    buttonClassName={errors.contact_id ? 'border-rose-400' : ''}
                                    options={suppliers.map((s) => ({
                                        value: s.id,
                                        label: s.name,
                                        subLabel: s.phone || '',
                                        searchText: `${s.name} ${s.phone || ''}`,
                                    }))}
                                />
                                <button type="button" onClick={() => setShowSupplierModal(true)}
                                    className="px-2 py-1 bg-blue-50 hover:bg-blue-100 text-[#1E6CB6] border border-blue-200 rounded-xl transition flex-shrink-0" title="إضافة مورد سريع">
                                    <Plus className="w-4 h-4" />
                                </button>
                            </div>
                        </Field>

                        {/* الفرع */}
                        <Field label="الفرع" required error={errors.branch_id}>
                            <Select value={data.branch_id} onChange={e => setData('branch_id', e.target.value)}
                                className={errors.branch_id ? 'border-rose-400' : ''}>
                                <option value="">اختر الفرع...</option>
                                {branches.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
                            </Select>
                        </Field>

                        {/* المستودع */}
                        <Field label="المستودع المستلم" required error={errors.warehouse_id}>
                            <Select value={data.warehouse_id} onChange={e => setData('warehouse_id', e.target.value)}
                                className={errors.warehouse_id ? 'border-rose-400' : ''}>
                                <option value="">اختر المستودع...</option>
                                {filteredWarehouses.map(w => <option key={w.id} value={w.id}>{w.name}</option>)}
                            </Select>
                        </Field>

                        {/* التاريخ */}
                        <Field label="تاريخ الفاتورة" required error={errors.date}>
                            <Input type="date" value={data.date} onChange={e => setData('date', e.target.value)}
                                className={errors.date ? 'border-rose-400' : ''} />
                        </Field>
                    </div>

                    {/* صف ثاني: شروط الدفع، مركز التكلفة، الاستلام الفوري */}
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-2 border-t border-slate-100">
                        <Field label="مدة الدفع (رقم)" error={errors.payment_term_number}>
                            <Input type="number" min="0" value={data.payment_term_number}
                                onChange={e => setData('payment_term_number', e.target.value)} placeholder="30" />
                        </Field>

                        <Field label="وحدة مدة الدفع" error={errors.payment_term_type}>
                            <Select value={data.payment_term_type} onChange={e => setData('payment_term_type', e.target.value)}>
                                <option value="days">يوم</option>
                                <option value="months">شهر</option>
                            </Select>
                        </Field>

                        {costCenters.length > 0 && (
                            <Field label="مركز التكلفة (اختياري)" error={errors.cost_center_id}>
                                <Select value={data.cost_center_id} onChange={e => setData('cost_center_id', e.target.value)}>
                                    <option value="">— بدون —</option>
                                    {costCenters.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                                </Select>
                            </Field>
                        )}

                        <div className="flex items-end pb-0.5">
                            <label className="flex items-center gap-2 cursor-pointer text-xs text-slate-700 select-none">
                                <input type="checkbox" checked={data.auto_receive}
                                    onChange={e => setData('auto_receive', e.target.checked)}
                                    className="w-4 h-4 rounded border-slate-300 text-[#1E6CB6]" />
                                <span className="font-semibold text-slate-800">استلام فوري للمخزن</span>
                            </label>
                        </div>
                    </div>
                </div>

                {/* ══ أسطر المشتريات ══ */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <ShoppingBag className="w-4 h-4 text-[#1E6CB6]" /> بنود المشتريات
                        </h2>
                        <div className="flex gap-2">
                            <button type="button" onClick={() => setShowProductModal(true)}
                                className="inline-flex items-center gap-1 px-3 py-1.5 bg-violet-50 hover:bg-violet-100 text-violet-700 text-xs font-semibold rounded-xl border border-violet-200 transition">
                                <Package className="w-3.5 h-3.5" /> منتج جديد
                            </button>
                            <button type="button" onClick={addLine}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-[#1E6CB6] text-xs font-bold rounded-xl border border-blue-200 transition">
                                <Plus className="w-3.5 h-3.5" /> إضافة سطر
                            </button>
                        </div>
                    </div>

                    {errors.lines && <p className="text-xs text-rose-600">{errors.lines}</p>}

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs min-w-[900px]">
                            <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold">
                                <tr>
                                    <th className="py-2.5 px-3 w-5/12">المنتج</th>
                                    <th className="py-2.5 px-2 w-1/12">الكمية</th>
                                    <th className="py-2.5 px-2 w-1/12">سعر الوحدة</th>
                                    <th className="py-2.5 px-2 w-1/12">خصم ر.س</th>
                                    <th className="py-2.5 px-2 w-1/12">خصم %</th>
                                    <th className="py-2.5 px-2 w-1/12">الضريبة</th>
                                    <th className="py-2.5 px-2 w-1/12">هامش %</th>
                                    <th className="py-2.5 px-2 w-1/12">الإجمالي</th>
                                    <th className="py-2.5 px-2 text-center w-10"></th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {data.lines.map((line, idx) => (
                                    <tr key={idx} className="hover:bg-slate-50/70 transition">
                                        {/* المنتج */}
                                        <td className="py-2 px-3">
                                            <SearchableSelect
                                                value={line.product_id}
                                                onChange={(val) => handleProductChange(idx, val)}
                                                placeholder="اختر المنتج..."
                                                searchPlaceholder="ابحث بالاسم أو SKU أو الباركود..."
                                                buttonClassName="rounded-lg px-2 py-1.5"
                                                options={products.map((p) => ({
                                                    value: p.id,
                                                    label: `${p.name}${p.tracking_type === 'serial' ? ' ● SN' : ''}`,
                                                    subLabel: [p.sku ? `SKU: ${p.sku}` : '', p.barcode ? `باركود: ${p.barcode}` : ''].filter(Boolean).join(' | '),
                                                    searchText: `${p.name} ${p.sku || ''} ${p.barcode || ''}`,
                                                }))}
                                            />
                                            {line.tracking_type === 'serial' && (
                                                <div className="mt-0.5 text-[10px] text-[#1E6CB6] font-semibold flex items-center gap-1">
                                                    <Barcode className="w-3 h-3" /> أرقام تسلسلية عند الاستلام
                                                </div>
                                            )}
                                            {errors[`lines.${idx}.product_id`] && (
                                                <p className="text-[10px] text-rose-500 mt-0.5">{errors[`lines.${idx}.product_id`]}</p>
                                            )}
                                        </td>
                                        {/* الكمية */}
                                        <td className="py-2 px-2">
                                            <input type="number" min="0.001" step="any" value={line.quantity}
                                                onChange={e => handleLineChange(idx, 'quantity', e.target.value)}
                                                className="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-center focus:bg-white focus:outline-none focus:border-[#1E6CB6]" />
                                        </td>
                                        {/* سعر الوحدة */}
                                        <td className="py-2 px-2">
                                            <input type="number" min="0" step="any" value={line.unit_cost}
                                                onChange={e => handleLineChange(idx, 'unit_cost', e.target.value)}
                                                className="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-center focus:bg-white focus:outline-none focus:border-[#1E6CB6]" />
                                        </td>
                                        {/* خصم مبلغ */}
                                        <td className="py-2 px-2">
                                            <input type="number" min="0" step="any" value={line.discount_amount}
                                                onChange={e => handleLineChange(idx, 'discount_amount', e.target.value)}
                                                className="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-center focus:bg-white focus:outline-none focus:border-[#1E6CB6]" />
                                        </td>
                                        {/* خصم نسبة */}
                                        <td className="py-2 px-2">
                                            <input type="number" min="0" max="100" step="any" value={line.discount_percent}
                                                onChange={e => handleLineChange(idx, 'discount_percent', e.target.value)}
                                                className="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-center focus:bg-white focus:outline-none focus:border-[#1E6CB6]" />
                                        </td>
                                        {/* الضريبة */}
                                        <td className="py-2 px-2">
                                            <div className="text-slate-600 font-mono text-center text-[11px]">
                                                {fmt(line.tax_amount)}
                                            </div>
                                        </td>
                                        {/* هامش الربح */}
                                        <td className="py-2 px-2">
                                            <input type="number" min="0" step="any" value={line.profit_margin}
                                                onChange={e => handleLineChange(idx, 'profit_margin', e.target.value)}
                                                className="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-center focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                                                placeholder="%" />
                                        </td>
                                        {/* الإجمالي */}
                                        <td className="py-2 px-2 font-bold text-emerald-700 font-mono text-center text-[11px]">
                                            {fmt(line.total_amount)}
                                        </td>
                                        {/* حذف */}
                                        <td className="py-2 px-2 text-center">
                                            <button type="button" onClick={() => removeLine(idx)}
                                                disabled={data.lines.length <= 1}
                                                className="p-1 text-slate-400 hover:text-rose-600 disabled:opacity-30 transition">
                                                <Trash2 className="w-3.5 h-3.5" />
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>

                {/* ══ أسفل: يسار (ملاحظات، شحن، خصم، وثيقة) + يمين (ملخص مالي) ══ */}
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">

                    {/* ── يسار ── */}
                    <div className="lg:col-span-2 space-y-4">

                        {/* خصم الفاتورة */}
                        <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-3">
                            <h3 className="text-xs font-bold text-slate-800 flex items-center gap-2">
                                <Percent className="w-4 h-4 text-violet-500" /> خصم على مستوى الفاتورة
                            </h3>
                            <div className="grid grid-cols-2 gap-3">
                                <Field label="نوع الخصم">
                                    <Select value={data.discount_type} onChange={e => setData('discount_type', e.target.value)}>
                                        <option value="fixed">مبلغ ثابت (ر.س)</option>
                                        <option value="percentage">نسبة مئوية (%)</option>
                                    </Select>
                                </Field>
                                <Field label={data.discount_type === 'percentage' ? 'نسبة الخصم %' : 'مبلغ الخصم ر.س'} error={errors.discount_rate}>
                                    <Input type="number" min="0" step="any" value={data.discount_rate}
                                        onChange={e => setData('discount_rate', e.target.value)} placeholder="0.00" />
                                </Field>
                            </div>
                        </div>

                        {/* شحن */}
                        <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-3">
                            <h3 className="text-xs font-bold text-slate-800 flex items-center gap-2">
                                <Truck className="w-4 h-4 text-orange-500" /> الشحن والتوصيل
                            </h3>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <Field label="مصاريف الشحن (ر.س)" error={errors.shipping_charges}>
                                    <Input type="number" min="0" step="any" value={data.shipping_charges}
                                        onChange={e => setData('shipping_charges', e.target.value)} placeholder="0.00" />
                                </Field>
                                <Field label="تفاصيل الشحن" error={errors.shipping_details}>
                                    <Input value={data.shipping_details} onChange={e => setData('shipping_details', e.target.value)} placeholder="اسم شركة الشحن..." />
                                </Field>
                            </div>
                            <Field label="عنوان الشحن" error={errors.shipping_address}>
                                <Input value={data.shipping_address} onChange={e => setData('shipping_address', e.target.value)} placeholder="عنوان التسليم..." />
                            </Field>
                        </div>

                        {/* ملاحظات + وثيقة */}
                        <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-3">
                            <h3 className="text-xs font-bold text-slate-800">ملاحظات ومرفقات</h3>
                            <Field label="ملاحظات الفاتورة" error={errors.notes}>
                                <textarea rows={3} value={data.notes} onChange={e => setData('notes', e.target.value)}
                                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition resize-none"
                                    placeholder="شروط التوريد، تعليمات خاصة..." />
                            </Field>
                            {/* رفع وثيقة */}
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1.5">
                                    وثيقة مرفقة (PDF / صورة)
                                </label>
                                <div className="flex items-center gap-2">
                                    <label className="flex items-center gap-2 px-3 py-2 bg-slate-50 border border-slate-200 border-dashed rounded-xl cursor-pointer hover:bg-slate-100 transition text-xs text-slate-600 flex-1">
                                        <FileText className="w-4 h-4 text-slate-400" />
                                        {documentName || 'اختر ملفاً...'}
                                        <input type="file" ref={documentRef} accept=".pdf,.jpg,.jpeg,.png,.webp"
                                            className="hidden"
                                            onChange={e => {
                                                const file = e.target.files?.[0] || null;
                                                setDocumentName(file?.name || '');
                                                setData('document_file', file);
                                            }} />
                                    </label>
                                    {documentName && (
                                        <button type="button" onClick={() => {
                                            setDocumentName('');
                                            setData('document_file', null);
                                            if (documentRef.current) documentRef.current.value = '';
                                        }}
                                            className="p-1.5 text-slate-400 hover:text-rose-500 transition">
                                            <X className="w-4 h-4" />
                                        </button>
                                    )}
                                </div>
                            </div>
                        </div>

                        {/* دفعة فورية */}
                        <div className="bg-white border border-slate-200/90 rounded-2xl shadow-sm overflow-hidden">
                            <button type="button"
                                onClick={() => setShowPaymentSection(p => !p)}
                                className="w-full flex items-center justify-between p-5 text-xs font-bold text-slate-800 hover:bg-slate-50 transition">
                                <span className="flex items-center gap-2">
                                    <CreditCard className="w-4 h-4 text-emerald-600" />
                                    إضافة دفعة فورية عند الحفظ (اختياري)
                                </span>
                                <ChevronDown className={`w-4 h-4 text-slate-400 transition-transform ${showPaymentSection ? 'rotate-180' : ''}`} />
                            </button>

                            {showPaymentSection && (
                                <div className="p-5 pt-0 space-y-3">
                                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <Field label="مبلغ الدفعة (ر.س)" error={errors['initial_payment.amount']}>
                                            <Input type="number" min="0.01" step="any"
                                                value={data.initial_payment.amount}
                                                onChange={e => setData('initial_payment', { ...data.initial_payment, amount: e.target.value })}
                                                placeholder="0.00" />
                                        </Field>
                                        <Field label="تاريخ الدفعة" error={errors['initial_payment.date']}>
                                            <Input type="date"
                                                value={data.initial_payment.date}
                                                onChange={e => setData('initial_payment', { ...data.initial_payment, date: e.target.value })} />
                                        </Field>
                                    </div>
                                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <Field label="طريقة الدفع" error={errors['initial_payment.payment_method_id']}>
                                            <Select value={data.initial_payment.payment_method_id}
                                                onChange={e => setData('initial_payment', { ...data.initial_payment, payment_method_id: e.target.value })}>
                                                <option value="">اختر...</option>
                                                {paymentMethods.map(m => <option key={m.id} value={m.id}>{m.name}</option>)}
                                            </Select>
                                        </Field>
                                        <Field label="الخزينة" error={errors['initial_payment.treasury_id']}>
                                            <Select value={data.initial_payment.treasury_id}
                                                onChange={e => setData('initial_payment', { ...data.initial_payment, treasury_id: e.target.value })}>
                                                <option value="">— بدون —</option>
                                                {filteredTreasuries.map(t => <option key={t.id} value={t.id}>{t.name}</option>)}
                                            </Select>
                                        </Field>
                                    </div>
                                    <Field label="الحساب البنكي" error={errors['initial_payment.bank_account_id']}>
                                        <Select value={data.initial_payment.bank_account_id}
                                            onChange={e => setData('initial_payment', { ...data.initial_payment, bank_account_id: e.target.value })}>
                                            <option value="">— بدون —</option>
                                            {filteredBankAccounts.map(b => <option key={b.id} value={b.id}>{b.bank_name} — {b.account_number}</option>)}
                                        </Select>
                                    </Field>
                                    <Field label="مرجع / رقم شيك" error={errors['initial_payment.reference']}>
                                        <Input value={data.initial_payment.reference}
                                            onChange={e => setData('initial_payment', { ...data.initial_payment, reference: e.target.value })}
                                            placeholder="CHK-001..." />
                                    </Field>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* ── يمين: الملخص المالي ── */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-3 h-fit sticky top-4">
                        <h3 className="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">الملخص المالي</h3>

                        <div className="space-y-2 text-xs">
                            <div className="flex justify-between text-slate-600">
                                <span>إجمالي الأسطر (قبل الخصم):</span>
                                <span className="font-mono font-bold text-slate-800">{fmt(linesSubtotal)}</span>
                            </div>
                            <div className="flex justify-between text-rose-600">
                                <span>خصم الأسطر:</span>
                                <span className="font-mono font-bold">−{fmt(linesDiscounts)}</span>
                            </div>
                            {Number(data.discount_rate) > 0 && (
                                <div className="flex justify-between text-rose-600">
                                    <span>خصم الفاتورة ({data.discount_type === 'percentage' ? data.discount_rate + '%' : 'ثابت'}):</span>
                                    <span className="font-mono font-bold">−{fmt(invDiscAmt)}</span>
                                </div>
                            )}
                            <div className="flex justify-between text-amber-600">
                                <span>الضريبة (أسطر):</span>
                                <span className="font-mono font-bold">+{fmt(linesTax)}</span>
                            </div>
                            {Number(data.shipping_charges) > 0 && (
                                <div className="flex justify-between text-slate-600">
                                    <span>مصاريف الشحن:</span>
                                    <span className="font-mono font-bold">+{fmt(shipping)}</span>
                                </div>
                            )}
                            <div className="pt-2 border-t border-slate-100 flex justify-between text-sm font-bold text-slate-800">
                                <span>الصافي النهائي:</span>
                                <span className="font-mono text-emerald-700 text-base font-black">{fmt(netTotal)}</span>
                            </div>
                            {showPaymentSection && Number(data.initial_payment?.amount) > 0 && (
                                <div className="flex justify-between text-blue-600 text-[11px]">
                                    <span>الدفعة الفورية:</span>
                                    <span className="font-mono font-bold">−{fmt(data.initial_payment.amount)}</span>
                                </div>
                            )}
                            {showPaymentSection && Number(data.initial_payment?.amount) > 0 && (
                                <div className="flex justify-between text-slate-700 text-[11px] font-bold">
                                    <span>المتبقي:</span>
                                    <span className="font-mono">{fmt(Math.max(0, netTotal - Number(data.initial_payment.amount)))}</span>
                                </div>
                            )}
                        </div>

                        <button type="submit" disabled={processing}
                            className="w-full py-2.5 bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-bold rounded-xl shadow-sm disabled:opacity-50 transition mt-3">
                            {processing ? 'جارٍ الحفظ...' : 'اعتماد وحفظ أمر الشراء'}
                        </button>
                    </div>
                </div>
            </form>
        </AppLayout>
    );
}
