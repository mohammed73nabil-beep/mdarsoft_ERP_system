import React, { useState, useEffect, useRef } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import axios from 'axios';
import AppLayout from '../../../Layouts/AppLayout';
import {
    FileOutput,
    ArrowRight,
    Plus,
    Trash2,
    Save,
    Send,
    Smartphone,
    Warehouse as WarehouseIcon,
    AlertCircle,
    Check,
    Calendar,
    FileText,
    UserPlus,
    Upload,
    Truck,
    CreditCard,
    X
} from 'lucide-react';

export default function DeliveryCreate({ warehouses, products, contacts: initialContacts = [], costCenters = [], units = [] }) {
    const today = new Date().toISOString().split('T')[0];
    const [contactsList, setContactsList] = useState(initialContacts || []);

    // Quick Contact Modal State
    const [showQuickContact, setShowQuickContact] = useState(false);
    const [contactForm, setContactForm] = useState({ name: '', phone: '', email: '', tax_number: '' });
    const [contactLoading, setContactLoading] = useState(false);
    const [contactError, setContactError] = useState('');

    const csvFileRef = useRef(null);

    const { data, setData, post, processing, errors, transform } = useForm({
        type: 'delivery_voucher',
        warehouse_id: warehouses?.[0]?.id || '',
        contact_id: '',
        cost_center_id: '',
        external_reference: '',
        attachment: null,
        date: today,
        notes: '',
        shipping_status: '',
        shipping_company: '',
        payment_method: '',
        payment_status: 'إذن صرف',
        total_before_tax: 0,
        tax_amount: 0,
        discount_amount: 0,
        final_total: 0,
        paid_amount: 0,
        due_amount: 0,
        return_due_amount: 0,
        auto_post: true,
        lines: [
            {
                product_id: '',
                variation_id: null,
                adjusted_quantity: 1,
                unit_cost: '0.00',
                item_no: '',
                supplier_code: '',
                custom_field_4: '',
                serial_id: null,
                serial_ids: [],
                tracking_type: 'none',
                notes: '',
            }
        ]
    });

    const [warehouseSerials, setWarehouseSerials] = useState({});

    // Fetch in_stock serials when warehouse changes
    useEffect(() => {
        if (!data.warehouse_id) return;
        fetch(`/products/serials?warehouse_id=${data.warehouse_id}&status=in_stock`, {
            headers: { 'Accept': 'application/json' }
        })
        .then((res) => res.json())
        .then((json) => {
            const list = json.data || json || [];
            const grouped = {};
            list.forEach((s) => {
                if (!grouped[s.product_id]) grouped[s.product_id] = [];
                grouped[s.product_id].push(s);
            });
            setWarehouseSerials(grouped);
        })
        .catch(() => {});
    }, [data.warehouse_id]);

    const addLine = () => {
        setData('lines', [
            ...data.lines,
            {
                product_id: '',
                variation_id: null,
                adjusted_quantity: 1,
                unit_cost: '0.00',
                item_no: '',
                supplier_code: '',
                custom_field_4: '',
                serial_id: null,
                serial_ids: [],
                tracking_type: 'none',
                notes: '',
            }
        ]);
    };

    const removeLine = (index) => {
        if (data.lines.length <= 1) return;
        const newLines = [...data.lines];
        newLines.splice(index, 1);
        setData('lines', newLines);
    };

    const handleProductChange = (index, productId) => {
        const product = products.find((p) => p.id === parseInt(productId));
        const newLines = [...data.lines];
        if (product) {
            newLines[index].product_id = product.id;
            newLines[index].unit_cost = product.cost_price || '0.00';
            newLines[index].tracking_type = product.tracking_type;
            newLines[index].item_no = product.sku || '';
            newLines[index].serial_ids = [];
            newLines[index].serial_id = null;
            if (product.tracking_type === 'serial') {
                newLines[index].adjusted_quantity = 0;
            }
        } else {
            newLines[index].product_id = '';
            newLines[index].tracking_type = 'none';
        }
        setData('lines', newLines);
    };

    const handleSerialToggle = (index, serialId) => {
        const newLines = [...data.lines];
        const currentIds = [...(newLines[index].serial_ids || [])];
        const existsIdx = currentIds.indexOf(serialId);

        if (existsIdx > -1) {
            currentIds.splice(existsIdx, 1);
        } else {
            currentIds.push(serialId);
        }

        newLines[index].serial_ids = currentIds;
        newLines[index].adjusted_quantity = currentIds.length;
        if (currentIds.length > 0) {
            newLines[index].serial_id = currentIds[0];
        } else {
            newLines[index].serial_id = null;
        }

        setData('lines', newLines);
    };

    const handleLineChange = (index, field, value) => {
        const newLines = [...data.lines];
        newLines[index][field] = value;
        setData('lines', newLines);
    };

    // Quick Customer Creation
    const handleSaveQuickContact = async (e) => {
        e.preventDefault();
        setContactLoading(true);
        setContactError('');

        try {
            const resp = await axios.post('/contacts/customers', {
                name: contactForm.name,
                phone: contactForm.phone,
                email: contactForm.email || null,
                tax_number: contactForm.tax_number || null,
                type: 'customer',
            }, {
                headers: { 'Accept': 'application/json' }
            });

            const newContact = resp.data?.contact;
            if (newContact) {
                setContactsList(prev => [...prev, newContact]);
                setData('contact_id', newContact.id);
                setShowQuickContact(false);
                setContactForm({ name: '', phone: '', email: '', tax_number: '' });
            }
        } catch (err) {
            const msg = err.response?.data?.message || Object.values(err.response?.data?.errors || {})?.[0]?.[0] || 'تعذر إضافة العميل.';
            setContactError(msg);
        } finally {
            setContactLoading(false);
        }
    };

    // CSV Lines Import
    const handleCsvUpload = (e) => {
        const file = e.target.files?.[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = (event) => {
            const text = event.target.result;
            const lines = text.split(/\r?\n/).filter(l => l.trim().length > 0);
            if (lines.length <= 1) return;

            const parsedLines = [];
            // Skip header line
            for (let i = 1; i < lines.length; i++) {
                const cols = lines[i].split(',').map(c => c.trim().replace(/^"|"$/g, ''));
                if (!cols[0]) continue;

                // Match product by SKU or Barcode or ID
                const identifier = cols[0];
                const matched = products.find(p => p.sku === identifier || p.barcode === identifier || String(p.id) === identifier);
                if (matched) {
                    parsedLines.push({
                        product_id: matched.id,
                        variation_id: null,
                        adjusted_quantity: parseFloat(cols[1]) || 1,
                        unit_cost: cols[2] ? parseFloat(cols[2]) : (matched.cost_price || '0.00'),
                        item_no: cols[3] || matched.sku || '',
                        supplier_code: cols[4] || '',
                        custom_field_4: cols[5] || '',
                        serial_id: null,
                        serial_ids: [],
                        tracking_type: matched.tracking_type || 'none',
                        notes: cols[6] || '',
                    });
                }
            }

            if (parsedLines.length > 0) {
                setData('lines', parsedLines);
            }
        };
        reader.readAsText(file);
    };

    const totalQty = data.lines.reduce((acc, l) => acc + (parseFloat(l.adjusted_quantity) || 0), 0);
    const totalCost = data.lines.reduce((acc, l) => {
        const q = parseFloat(l.adjusted_quantity) || 0;
        const c = parseFloat(l.unit_cost) || 0;
        return acc + (q * c);
    }, 0);

    const handleSubmit = (autoPost = true) => {
        transform((prevData) => ({
            ...prevData,
            auto_post: autoPost,
            total_before_tax: prevData.total_before_tax || totalCost,
            final_total: prevData.final_total || totalCost,
        }));
        post('/inventory/vouchers/delivery');
    };

    return (
        <AppLayout title="إذن صرف جديد">
            <Head title="إذن صرف جديد" />

            {/* Header & Breadcrumb */}
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-[#475467] mb-1">
                        <Link href="/inventory" className="hover:text-[#2167B2] transition">المخازن</Link>
                        <span>/</span>
                        <Link href="/inventory/vouchers/delivery" className="hover:text-[#2167B2] transition">أذونات الصرف</Link>
                        <span>/</span>
                        <span className="text-[#172033] font-bold">إذن جديد</span>
                    </div>
                    <h2 className="text-xl font-bold text-[#172033] flex items-center gap-2">
                        <FileOutput size={20} className="text-[#2167B2]" />
                        <span>إذن صرف جديد</span>
                    </h2>
                </div>

                <Link
                    href="/inventory/vouchers/delivery"
                    className="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#344054] font-bold text-xs border border-[#D5DEE8] transition"
                >
                    <ArrowRight size={14} />
                    <span>العودة للقائمة</span>
                </Link>
            </div>

            {/* Validation Errors Box */}
            {Object.keys(errors).length > 0 && (
                <div className="mb-4 p-3.5 rounded-xl bg-[#FEF2F2] border border-[#FCA5A5] text-[#DC2626] text-xs">
                    <div className="flex items-center gap-2 font-bold mb-1">
                        <AlertCircle size={15} />
                        <span>يرجى تصحيح الأخطاء التالية قبل المتابعة:</span>
                    </div>
                    <ul className="list-disc list-inside space-y-1 mr-4 font-medium">
                        {Object.values(errors).map((err, i) => (
                            <li key={i}>{err}</li>
                        ))}
                    </ul>
                </div>
            )}

            <form onSubmit={(e) => { e.preventDefault(); handleSubmit(true); }}>
                {/* 1. Header Information Card */}
                <div className="bg-white border border-[#D5DEE8] rounded-xl p-4 mb-4 shadow-xs">
                    <h3 className="text-xs font-bold text-[#172033] mb-3 pb-2 border-b border-[#D5DEE8] flex items-center gap-2">
                        <WarehouseIcon className="text-[#2167B2]" size={15} />
                        <span>البيانات الأساسية لإذن الصرف</span>
                    </h3>

                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        {/* Warehouse Field */}
                        <div>
                            <label className="block text-[11px] font-bold text-[#344054] mb-1">
                                المستودع المصدر <span className="text-rose-500">*</span>
                            </label>
                            <select
                                value={data.warehouse_id}
                                onChange={(e) => setData('warehouse_id', e.target.value)}
                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs font-bold text-[#172033] focus:outline-none focus:border-[#2167B2] transition cursor-pointer"
                                required
                            >
                                <option value="">اختر المستودع المصدر...</option>
                                {warehouses?.map((w) => (
                                    <option key={w.id} value={w.id}>{w.name}</option>
                                ))}
                            </select>
                        </div>

                        {/* Date Field */}
                        <div>
                            <label className="block text-[11px] font-bold text-[#344054] mb-1 flex items-center gap-1.5">
                                <Calendar size={13} className="text-[#475467]" />
                                <span>تاريخ الإذن <span className="text-rose-500">*</span></span>
                            </label>
                            <input
                                type="date"
                                value={data.date}
                                onChange={(e) => setData('date', e.target.value)}
                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs font-mono font-bold text-[#172033] focus:outline-none focus:border-[#2167B2] transition"
                                required
                            />
                        </div>

                        {/* Customer Field with Quick Add button */}
                        <div>
                            <div className="flex items-center justify-between mb-1">
                                <label className="text-[11px] font-bold text-[#344054]">
                                    العميل / المستلم (اختياري):
                                </label>
                                <button
                                    type="button"
                                    onClick={() => setShowQuickContact(true)}
                                    className="text-[10px] font-bold text-[#2167B2] hover:underline flex items-center gap-1 cursor-pointer"
                                >
                                    <UserPlus size={12} />
                                    <span>+ إضافة عميل سريع</span>
                                </button>
                            </div>
                            <select
                                value={data.contact_id}
                                onChange={(e) => setData('contact_id', e.target.value)}
                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] focus:outline-none focus:border-[#2167B2] transition cursor-pointer"
                            >
                                <option value="">اختر العميل (اختياري)...</option>
                                {contactsList?.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name} {c.phone ? `(${c.phone})` : ''}</option>
                                ))}
                            </select>
                        </div>

                        {/* Cost Center Field */}
                        <div>
                            <label className="block text-[11px] font-bold text-[#344054] mb-1">مركز التكلفة (اختياري):</label>
                            <select
                                value={data.cost_center_id}
                                onChange={(e) => setData('cost_center_id', e.target.value)}
                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] focus:outline-none focus:border-[#2167B2] transition cursor-pointer"
                            >
                                <option value="">اختر مركز التكلفة (اختياري)...</option>
                                {costCenters?.map((cc) => (
                                    <option key={cc.id} value={cc.id}>{cc.name}</option>
                                ))}
                            </select>
                        </div>

                        {/* External Reference */}
                        <div>
                            <label className="block text-[11px] font-bold text-[#344054] mb-1">المرجع الخارجي:</label>
                            <input
                                type="text"
                                value={data.external_reference}
                                onChange={(e) => setData('external_reference', e.target.value)}
                                placeholder="رقم طلب داخلي، إذن ورقي..."
                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] focus:outline-none focus:border-[#2167B2] transition"
                            />
                        </div>

                        {/* Attachment */}
                        <div>
                            <label className="block text-[11px] font-bold text-[#344054] mb-1">مرفق السند:</label>
                            <input
                                type="file"
                                onChange={(e) => setData('attachment', e.target.files[0] || null)}
                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-2 py-1 text-xs text-[#172033] focus:outline-none transition"
                            />
                        </div>
                    </div>
                </div>

                {/* 2. Commercial, Shipping & Payment Card */}
                <div className="bg-white border border-[#D5DEE8] rounded-xl p-4 mb-4 shadow-xs">
                    <h3 className="text-xs font-bold text-[#172033] mb-3 pb-2 border-b border-[#D5DEE8] flex items-center gap-2">
                        <Truck className="text-[#2167B2]" size={15} />
                        <span>بيانات الشحن والدفع (حسب النظام المرجعي)</span>
                    </h3>

                    <div className="grid grid-cols-1 sm:grid-cols-4 gap-3.5">
                        {/* Payment Method */}
                        <div>
                            <label className="block text-[11px] font-bold text-[#344054] mb-1 flex items-center gap-1.5">
                                <CreditCard size={13} className="text-[#475467]" />
                                <span>طريقة الدفع:</span>
                            </label>
                            <select
                                value={data.payment_method}
                                onChange={(e) => setData('payment_method', e.target.value)}
                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] focus:outline-none focus:border-[#2167B2] cursor-pointer"
                            >
                                <option value="">— غير محدد —</option>
                                <option value="نقدي">نقدي (Cash)</option>
                                <option value="تحويل بنكي">تحويل بنكي (Bank Transfer)</option>
                                <option value="شيك">شيك (Cheque)</option>
                                <option value="آجل">آجل (Credit)</option>
                            </select>
                        </div>

                        {/* Payment Status */}
                        <div>
                            <label className="block text-[11px] font-bold text-[#344054] mb-1">حالة الدفع:</label>
                            <input
                                type="text"
                                value={data.payment_status}
                                onChange={(e) => setData('payment_status', e.target.value)}
                                placeholder="إذن صرف"
                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] focus:outline-none focus:border-[#2167B2]"
                            />
                        </div>

                        {/* Shipping Status */}
                        <div>
                            <label className="block text-[11px] font-bold text-[#344054] mb-1">حالة الشحن:</label>
                            <select
                                value={data.shipping_status}
                                onChange={(e) => setData('shipping_status', e.target.value)}
                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] focus:outline-none focus:border-[#2167B2] cursor-pointer"
                            >
                                <option value="">— غير محدد —</option>
                                <option value="معلق">معلق (Pending)</option>
                                <option value="تم التجهيز">تم التجهيز (Packed)</option>
                                <option value="قيد الشحن">قيد الشحن (Shipped)</option>
                                <option value="تم التوصيل">تم التوصيل (Delivered)</option>
                            </select>
                        </div>

                        {/* Shipping Company */}
                        <div>
                            <label className="block text-[11px] font-bold text-[#344054] mb-1">شركة الشحن:</label>
                            <input
                                type="text"
                                value={data.shipping_company}
                                onChange={(e) => setData('shipping_company', e.target.value)}
                                placeholder="مثال: أرامكس، سمسا، نقل داخلي..."
                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] focus:outline-none focus:border-[#2167B2]"
                            />
                        </div>

                        {/* Notes */}
                        <div className="sm:col-span-4">
                            <label className="block text-[11px] font-bold text-[#344054] mb-1 flex items-center gap-1.5">
                                <FileText size={13} className="text-[#475467]" />
                                <span>ملاحظات وبيان الصرف:</span>
                            </label>
                            <input
                                type="text"
                                value={data.notes}
                                onChange={(e) => setData('notes', e.target.value)}
                                placeholder="سبب الصرف، القسم المستلم، إتلاف، عينة..."
                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] focus:outline-none focus:border-[#2167B2]"
                            />
                        </div>
                    </div>
                </div>

                {/* 3. Line Items Card */}
                <div className="bg-white border border-[#D5DEE8] rounded-xl p-4 mb-4 shadow-xs">
                    <div className="flex items-center justify-between pb-3 mb-3 border-b border-[#D5DEE8] flex-wrap gap-2">
                        <h3 className="text-xs font-bold text-[#172033] flex items-center gap-2">
                            <span>البنود المصروفة</span>
                            <span className="text-[11px] px-2 py-0.5 rounded-full bg-blue-50 text-[#2167B2] border border-blue-200 font-mono font-bold">
                                {data.lines.length} أسطر
                            </span>
                        </h3>

                        <div className="flex items-center gap-2">
                            <input
                                ref={csvFileRef}
                                type="file"
                                accept=".csv"
                                onChange={handleCsvUpload}
                                className="hidden"
                            />
                            <button
                                type="button"
                                onClick={() => csvFileRef.current?.click()}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-[#F8FAFC] text-[#344054] font-bold text-xs border border-[#D5DEE8] shadow-2xs transition cursor-pointer"
                            >
                                <Upload size={13} className="text-[#2167B2]" />
                                <span>استيراد بنود من CSV</span>
                            </button>

                            <button
                                type="button"
                                onClick={addLine}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#2167B2] hover:bg-[#1A5290] text-white font-bold text-xs shadow-2xs transition cursor-pointer"
                            >
                                <Plus size={14} />
                                <span>إضافة سطر</span>
                            </button>
                        </div>
                    </div>

                    <div className="space-y-3">
                        {data.lines.map((line, idx) => {
                            const availableSerials = (warehouseSerials[line.product_id] || []);

                            return (
                                <div key={idx} className="p-3 rounded-lg bg-[#F8FAFC] border border-[#D5DEE8] space-y-2.5">
                                    <div className="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                                        {/* Product Selector */}
                                        <div className="sm:col-span-4">
                                            <label className="block text-[11px] font-bold text-[#344054] mb-1">
                                                المنتج / الصنف:
                                            </label>
                                            <select
                                                value={line.product_id}
                                                onChange={(e) => handleProductChange(idx, e.target.value)}
                                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-2.5 py-1.5 text-xs text-[#172033] font-bold focus:outline-none focus:border-[#2167B2] cursor-pointer"
                                                required
                                            >
                                                <option value="">اختر المنتج...</option>
                                                {products?.map((p) => (
                                                    <option key={p.id} value={p.id}>
                                                        {p.name} [{p.sku}] {p.tracking_type === 'serial' ? '(سيريال)' : ''}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>

                                        {/* Item No (رقم الصنف) */}
                                        <div className="sm:col-span-2">
                                            <label className="block text-[11px] font-bold text-[#344054] mb-1">رقم الصنف:</label>
                                            <input
                                                type="text"
                                                value={line.item_no}
                                                onChange={(e) => handleLineChange(idx, 'item_no', e.target.value)}
                                                placeholder="رقم الصنف"
                                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-2 py-1.5 text-xs text-[#172033] font-mono focus:outline-none focus:border-[#2167B2]"
                                            />
                                        </div>

                                        {/* Supplier Code (كود المورد) */}
                                        <div className="sm:col-span-1">
                                            <label className="block text-[11px] font-bold text-[#344054] mb-1">كود المورد:</label>
                                            <input
                                                type="text"
                                                value={line.supplier_code}
                                                onChange={(e) => handleLineChange(idx, 'supplier_code', e.target.value)}
                                                placeholder="كود"
                                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-2 py-1.5 text-xs text-[#172033] font-mono focus:outline-none focus:border-[#2167B2]"
                                            />
                                        </div>


                                        {/* Quantity */}
                                        <div className="sm:col-span-1">
                                            <label className="block text-[11px] font-bold text-[#344054] mb-1">الكمية:</label>
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0.01"
                                                value={line.adjusted_quantity}
                                                readOnly={line.tracking_type === 'serial'}
                                                onChange={(e) => handleLineChange(idx, 'adjusted_quantity', e.target.value)}
                                                className={`w-full border rounded-lg px-2 py-1.5 text-xs font-mono font-bold text-[#172033] focus:outline-none tabular-nums ${
                                                    line.tracking_type === 'serial'
                                                        ? 'bg-slate-100 border-[#D5DEE8] text-[#2167B2] cursor-not-allowed'
                                                        : 'bg-white border-[#D5DEE8] focus:border-[#2167B2]'
                                                }`}
                                                required
                                            />
                                        </div>

                                        {/* Unit Cost */}
                                        <div className="sm:col-span-1">
                                            <label className="block text-[11px] font-bold text-[#344054] mb-1">التكلفة:</label>
                                            <input
                                                type="number"
                                                step="0.0001"
                                                min="0"
                                                value={line.unit_cost}
                                                onChange={(e) => handleLineChange(idx, 'unit_cost', e.target.value)}
                                                className="w-full bg-white border border-[#D5DEE8] rounded-lg px-2 py-1.5 text-xs font-mono font-semibold text-[#172033] focus:outline-none focus:border-[#2167B2] tabular-nums"
                                            />
                                        </div>

                                        {/* Line Total */}
                                        <div className="sm:col-span-1">
                                            <label className="block text-[11px] font-bold text-[#344054] mb-1">الإجمالي:</label>
                                            <div className="px-2 py-1.5 bg-white border border-[#D5DEE8] rounded-lg text-xs font-mono font-bold text-[#172033] tabular-nums text-center">
                                                {((parseFloat(line.adjusted_quantity) || 0) * (parseFloat(line.unit_cost) || 0)).toFixed(2)}
                                            </div>
                                        </div>

                                        {/* Delete Button */}
                                        <div className="sm:col-span-1 flex justify-end">
                                            <button
                                                type="button"
                                                onClick={() => removeLine(idx)}
                                                disabled={data.lines.length <= 1}
                                                className="p-1.5 rounded-lg text-[#94A3B8] hover:text-[#DC2626] hover:bg-rose-50 transition disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer"
                                                title="حذف السطر"
                                            >
                                                <Trash2 size={16} />
                                            </button>
                                        </div>
                                    </div>

                                    {/* Serial Selection Panel from In-Stock */}
                                    {line.tracking_type === 'serial' && (
                                        <div className="p-2.5 bg-blue-50/50 border border-blue-200/80 rounded-lg">
                                            <div className="flex items-center justify-between mb-1.5">
                                                <span className="text-xs font-bold text-[#2167B2] flex items-center gap-1.5">
                                                    <Smartphone size={13} />
                                                    <span>اختر الأجهزة المراد صرفها من المخزن:</span>
                                                </span>
                                                <span className="text-xs font-mono text-[#2167B2] font-bold">
                                                    {line.serial_ids?.length || 0} أجهزة محددة
                                                </span>
                                            </div>

                                            {availableSerials.length === 0 ? (
                                                <div className="text-xs text-[#475467] py-1 font-medium">
                                                    لا توجد أجهزة متوفرة (in_stock) في هذا المستودع لهذا المنتج حالياً.
                                                </div>
                                            ) : (
                                                <div className="grid grid-cols-2 sm:grid-cols-4 gap-2 max-h-36 overflow-y-auto p-1">
                                                    {availableSerials.map((s) => {
                                                        const isSelected = (line.serial_ids || []).includes(s.id);
                                                        return (
                                                            <button
                                                                type="button"
                                                                key={s.id}
                                                                onClick={() => handleSerialToggle(idx, s.id)}
                                                                className={`p-1.5 rounded text-right border text-xs font-mono transition flex items-center justify-between cursor-pointer ${
                                                                    isSelected
                                                                        ? 'bg-[#2167B2] text-white border-[#2167B2] font-bold shadow-2xs'
                                                                        : 'bg-white border-[#D5DEE8] text-[#172033] hover:border-[#2167B2]'
                                                                }`}
                                                            >
                                                                <span className="truncate">{s.serial_number}</span>
                                                                {isSelected && <Check size={14} className="text-white shrink-0 mr-1" />}
                                                            </button>
                                                        );
                                                    })}
                                                </div>
                                            )}
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>

                    {/* Summary & Form Actions */}
                    <div className="mt-4 pt-3.5 border-t border-[#D5DEE8] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div className="flex items-center gap-4 text-xs">
                            <span className="text-[#475467] font-bold">
                                عدد البنود: <strong className="text-[#172033] font-mono">{data.lines.length}</strong>
                            </span>
                            <span className="text-[#475467] font-bold">
                                إجمالي الكميات: <strong className="text-[#172033] font-mono">{totalQty.toFixed(2)}</strong>
                            </span>
                            <span className="text-[#475467] font-bold">
                                إجمالي التكلفة: <strong className="text-[#2167B2] font-mono font-extrabold">{totalCost.toFixed(2)} SAR</strong>
                            </span>
                        </div>

                        <div className="flex items-center gap-2">
                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => handleSubmit(false)}
                                className="px-3.5 py-1.5 rounded-lg bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#344054] font-bold text-xs border border-[#D5DEE8] transition flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                            >
                                <Save size={14} />
                                <span>حفظ كمسودة</span>
                            </button>

                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => handleSubmit(true)}
                                className="px-4 py-1.5 rounded-lg bg-[#2167B2] hover:bg-[#1A5290] text-white font-bold text-xs shadow transition flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                            >
                                <Send size={14} />
                                <span>حفظ وترحيل الإذن</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            {/* Quick Customer Modal */}
            {showQuickContact && (
                <div className="fixed inset-0 bg-black/40 backdrop-blur-2xs flex items-center justify-center z-50 p-4">
                    <div className="bg-white rounded-xl shadow-xl border border-[#D5DEE8] max-w-md w-full p-5">
                        <div className="flex items-center justify-between pb-3 mb-3 border-b border-[#D5DEE8]">
                            <h3 className="text-sm font-bold text-[#172033] flex items-center gap-2">
                                <UserPlus size={16} className="text-[#2167B2]" />
                                <span>إضافة عميل سريع</span>
                            </h3>
                            <button
                                type="button"
                                onClick={() => setShowQuickContact(false)}
                                className="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer"
                            >
                                <X size={16} />
                            </button>
                        </div>

                        {contactError && (
                            <div className="mb-3 p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold">
                                {contactError}
                            </div>
                        )}

                        <form onSubmit={handleSaveQuickContact} className="space-y-3 text-xs">
                            <div>
                                <label className="block text-[11px] font-bold text-[#344054] mb-1">
                                    اسم العميل <span className="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={contactForm.name}
                                    onChange={(e) => setContactForm({ ...contactForm, name: e.target.value })}
                                    className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] focus:outline-none focus:border-[#2167B2]"
                                    placeholder="الاسم الكامل أو اسم الشركة"
                                />
                            </div>

                            <div>
                                <label className="block text-[11px] font-bold text-[#344054] mb-1">
                                    رقم الهاتف / الجوال:
                                </label>
                                <input
                                    type="text"
                                    value={contactForm.phone}
                                    onChange={(e) => setContactForm({ ...contactForm, phone: e.target.value })}
                                    className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] font-mono focus:outline-none focus:border-[#2167B2]"
                                    placeholder="05XXXXXXXX"
                                />
                            </div>

                            <div>
                                <label className="block text-[11px] font-bold text-[#344054] mb-1">البريد الإلكتروني:</label>
                                <input
                                    type="email"
                                    value={contactForm.email}
                                    onChange={(e) => setContactForm({ ...contactForm, email: e.target.value })}
                                    className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] focus:outline-none focus:border-[#2167B2]"
                                    placeholder="email@example.com"
                                />
                            </div>

                            <div>
                                <label className="block text-[11px] font-bold text-[#344054] mb-1">الرقم الضريبي:</label>
                                <input
                                    type="text"
                                    value={contactForm.tax_number}
                                    onChange={(e) => setContactForm({ ...contactForm, tax_number: e.target.value })}
                                    className="w-full bg-white border border-[#D5DEE8] rounded-lg px-3 py-1.5 text-xs text-[#172033] font-mono focus:outline-none focus:border-[#2167B2]"
                                    placeholder="3XXXXXXXXXXXXXX"
                                />
                            </div>

                            <div className="flex items-center justify-end gap-2 pt-3 border-t border-[#D5DEE8]">
                                <button
                                    type="button"
                                    onClick={() => setShowQuickContact(false)}
                                    className="px-3.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[#344054] font-bold transition cursor-pointer"
                                >
                                    إلغاء
                                </button>
                                <button
                                    type="submit"
                                    disabled={contactLoading}
                                    className="px-4 py-1.5 rounded-lg bg-[#2167B2] hover:bg-[#1A5290] text-white font-bold transition cursor-pointer disabled:opacity-50"
                                >
                                    {contactLoading ? 'جارٍ الحفظ...' : 'حفظ واختيار العميل'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
