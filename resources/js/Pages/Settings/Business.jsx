import React, { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Building2, Save, Upload, Lock, Calendar, Mail, ShieldCheck } from 'lucide-react';

const SETTINGS_TABS = [
    { key: 'business', label: 'النشاط', active: true },
    { key: 'tax', label: 'الضريبة', active: true },
    { key: 'product', label: 'المنتج', active: true },
    { key: 'contact', label: 'جهة اتصال', active: true },
    { key: 'sale', label: 'البيع', active: true },
    { key: 'pos', label: 'نقطة بيع', active: true },
    { key: 'purchases', label: 'موديول المشتريات', active: true },
    { key: 'payment', label: 'دفع', active: true },
    { key: 'dashboard', label: 'الرئيسية', active: true },
    { key: 'system', label: 'النظام', active: true },
    { key: 'prefixes', label: 'الاختصارات', active: true },
    { key: 'email', label: 'إعدادات البريد الإلكتروني', active: true },
    { key: 'sms', label: 'إعدادات الرسائل القصيرة', active: true },
    { key: 'reward_points', label: 'نقاط المكافآت', active: true },
    { key: 'custom_labels', label: 'التسميات المخصصة', active: true },
    { key: 'modules', label: 'وحدات (مؤجل)', active: false },
];

const MONTHS = [
    { value: 1, label: 'يناير (1)' }, { value: 2, label: 'فبراير (2)' }, { value: 3, label: 'مارس (3)' },
    { value: 4, label: 'أبريل (4)' }, { value: 5, label: 'مايو (5)' }, { value: 6, label: 'يونيو (6)' },
    { value: 7, label: 'يوليو (7)' }, { value: 8, label: 'أغسطس (8)' }, { value: 9, label: 'سبتمبر (9)' },
    { value: 10, label: 'أكتوبر (10)' }, { value: 11, label: 'نوفمبر (11)' }, { value: 12, label: 'ديسمبر (12)' },
];

const GROUP_SCHEMAS = {
    tax: [
        { key: 'tax_label_1', label: 'اسم الضريبة 1', type: 'text', default: 'ضريبة القيمة المضافة' },
        { key: 'tax_number_1', label: 'الرقم الضريبي 1', type: 'text', default: '' },
        { key: 'tax_label_2', label: 'اسم الضريبة 2', type: 'text', default: '' },
        { key: 'tax_number_2', label: 'الرقم الضريبي 2', type: 'text', default: '' },
        { key: 'enable_inline_tax', label: 'تفعيل الضريبة المضمنة في المبيعات والمشتريات', type: 'checkbox', default: false },
    ],
    product: [
        { key: 'sku_prefix', label: 'بادئة كود الصنف (SKU Prefix)', type: 'text', default: 'PRD-' },
        { key: 'enable_brand', label: 'تفعيل العلامات التجارية (Brands)', type: 'checkbox', default: true },
        { key: 'enable_category', label: 'تفعيل التصنيفات', type: 'checkbox', default: true },
        { key: 'enable_sub_category', label: 'تفعيل التصنيفات الفرعية', type: 'checkbox', default: true },
        { key: 'enable_price_tax', label: 'تفعيل الضريبة في سعر المنتج', type: 'checkbox', default: true },
        { key: 'enable_warranty', label: 'تفعيل الضمان', type: 'checkbox', default: true },
    ],
    contact: [
        { key: 'default_credit_limit', label: 'حد الائتمان الافتراضي للعملاء', type: 'number', default: 0 },
    ],
    sale: [
        { key: 'default_sale_discount', label: 'نسبة الخصم الافتراضية (%)', type: 'number', default: 0 },
        { key: 'sales_cmsn_agnt', label: 'وكيل عمولة المبيعات', type: 'select', options: [{ v: '', l: 'معطل' }, { v: 'logged_in_user', l: 'المستخدم المسجل' }, { v: 'user', l: 'اختيار من المستخدمين' }], default: '' },
        { key: 'item_addition_method', label: 'طريقة إضافة الصنف للفاتورة', type: 'select', options: [{ v: '1', l: 'زيادة الكمية إذا كان الصنف موجوداً' }, { v: '0', l: 'إضافة سطر جديد' }], default: '1' },
        { key: 'allow_overselling', label: 'السماح بالبيع مع عدم توفر مخزون', type: 'checkbox', default: false },
    ],
    pos: [
        { key: 'disable_pay_checkout', label: 'تعطيل الدفع السريع', type: 'checkbox', default: false },
        { key: 'disable_draft', label: 'تعطيل المسودة', type: 'checkbox', default: false },
        { key: 'disable_express_checkout', label: 'تعطيل الدفع الفوري', type: 'checkbox', default: false },
        { key: 'hide_product_suggestion', label: 'إخفاء مقترحات المنتجات', type: 'checkbox', default: false },
        { key: 'enable_weighing_scale', label: 'تفعيل الميزان الإلكتروني', type: 'checkbox', default: false },
    ],
    purchases: [
        { key: 'enable_editing_product_from_purchase', label: 'تفعيل تعديل سعر المنتج من شاشة المشتريات', type: 'checkbox', default: true },
        { key: 'enable_purchase_status', label: 'تفعيل حالة أمر الشراء', type: 'checkbox', default: true },
        { key: 'enable_lot_number', label: 'تفعيل رقم التشغيلة (Lot Number)', type: 'checkbox', default: false },
    ],
    payment: [
        { key: 'cash_denominations', label: 'فئات النقدية (مفصولة بفاصلة)', type: 'text', default: '500,100,50,10,5,1' },
        { key: 'enable_cash_denomination_on_pos', label: 'تفعيل فئات النقدية في نقطة البيع', type: 'checkbox', default: false },
    ],
    dashboard: [
        { key: 'stock_expiry_alert_days', label: 'تنبيه انتهاء صلاحية المخزون (قبل كم يوم)', type: 'number', default: 30 },
    ],
    system: [
        { key: 'theme_color', label: 'لون المظهر', type: 'select', options: [{ v: 'blue', l: 'أزرق' }, { v: 'indigo', l: 'نيلي' }, { v: 'green', l: 'أخضر' }, { v: 'dark', l: 'داكن' }], default: 'indigo' },
        { key: 'default_datatable_page_entries', label: 'عدد الصفوف الافتراضي في الجداول', type: 'select', options: [{ v: '25', l: '25' }, { v: '50', l: '50' }, { v: '100', l: '100' }], default: '25' },
        { key: 'enable_tooltip', label: 'إظهار تلميحات المساعدة', type: 'checkbox', default: true },
    ],
    prefixes: [
        { key: 'sell_prefix', label: 'بادئة فاتورة البيع', type: 'text', default: 'INV' },
        { key: 'sell_return_prefix', label: 'بادئة مرتجع المبيعات', type: 'text', default: 'SRT' },
        { key: 'purchase_prefix', label: 'بادئة فاتورة المشتريات', type: 'text', default: 'PUR' },
        { key: 'purchase_return_prefix', label: 'بادئة مرتجع المشتريات', type: 'text', default: 'PRT' },
        { key: 'expense_prefix', label: 'بادئة المصروفات', type: 'text', default: 'EXP' },
        { key: 'stock_adjustment_prefix', label: 'بادئة تسوية المخزون', type: 'text', default: 'ADJ' },
    ],
    email: [
        { key: 'mail_driver', label: 'مزود البريد (Driver)', type: 'select', options: [{ v: 'smtp', l: 'SMTP' }, { v: 'sendmail', l: 'Sendmail' }], default: 'smtp' },
        { key: 'mail_host', label: 'خادم البريد (Host)', type: 'text', default: '' },
        { key: 'mail_port', label: 'المنفذ (Port)', type: 'number', default: 587 },
        { key: 'mail_username', label: 'اسم المستخدم', type: 'text', default: '' },
        { key: 'mail_password', label: 'كلمة المرور (تُحفظ مشفرة — اتركها فارغة للإبقاء على الحالية)', type: 'password', default: '' },
        { key: 'mail_encryption', label: 'التشفير', type: 'select', options: [{ v: 'tls', l: 'TLS' }, { v: 'ssl', l: 'SSL' }, { v: '', l: 'بدون' }], default: 'tls' },
        { key: 'mail_from_email', label: 'بريد المرسل', type: 'email', default: '' },
        { key: 'mail_from_name', label: 'اسم المرسل', type: 'text', default: '' },
    ],
    sms: [
        { key: 'sms_service', label: 'مزود الرسائل القصيرة', type: 'select', options: [{ v: 'other', l: 'مزود مخصص (Webhook)' }, { v: 'twilio', l: 'Twilio' }, { v: 'nexmo', l: 'Nexmo / Vonage' }], default: 'other' },
        { key: 'sms_url', label: 'رابط بوابة الإرسال (API URL)', type: 'text', default: '' },
        { key: 'sms_send_to_param_name', label: 'اسم معامل رقم الجوال', type: 'text', default: 'to' },
        { key: 'sms_msg_param_name', label: 'اسم معامل نص الرسالة', type: 'text', default: 'message' },
        { key: 'sms_api_secret', label: 'مفتاح API السري (يُحفظ مشفراً)', type: 'password', default: '' },
    ],
    reward_points: [
        { key: 'enable_rp', label: 'تفعيل نظام نقاط المكافآت', type: 'checkbox', default: false },
        { key: 'rp_name', label: 'اسم النقاط المعروض', type: 'text', default: 'نقاط الولاء' },
        { key: 'amount_for_unit_rp', label: 'مبلغ الشراء مقابل نقطة واحدة', type: 'number', default: 10 },
        { key: 'redeem_amount_per_unit_rp', label: 'قيمة النقطة عند الاستبدال (SAR)', type: 'number', default: 1 },
        { key: 'min_order_total_for_rp', label: 'الحد الأدنى للطلب لكسب النقاط', type: 'number', default: 0 },
    ],
    custom_labels: [
        { key: 'custom_field_1_product', label: 'حقل مخصص للمنتج 1', type: 'text', default: '' },
        { key: 'custom_field_2_product', label: 'حقل مخصص للمنتج 2', type: 'text', default: '' },
        { key: 'custom_field_1_contact', label: 'حقل مخصص لجهة الاتصال 1', type: 'text', default: '' },
        { key: 'custom_field_2_contact', label: 'حقل مخصص لجهة الاتصال 2', type: 'text', default: '' },
        { key: 'custom_field_1_sell', label: 'حقل مخصص للمبيعات 1', type: 'text', default: '' },
        { key: 'custom_field_2_sell', label: 'حقل مخصص للمبيعات 2', type: 'text', default: '' },
    ],
};

function GroupTabForm({ groupKey, initialValues = {} }) {
    const schema = GROUP_SCHEMAS[groupKey] || [];
    const buildInit = () => {
        const obj = {};
        schema.forEach((f) => {
            obj[f.key] = initialValues[f.key] !== undefined ? initialValues[f.key] : f.default;
        });
        return obj;
    };

    const { data, setData, put, processing } = useForm(buildInit());

    const handleSubmit = (e) => {
        e.preventDefault();
        put(`/settings/business/group/${groupKey}`, { preserveScroll: true });
    };

    const handleTestEmail = () => {
        router.post('/settings/business/test-email', {
            mail_host: data.mail_host,
            mail_port: data.mail_port,
            mail_from_email: data.mail_from_email,
        }, { preserveScroll: true });
    };

    const inputStyle = { width: '100%', padding: '10px 12px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '14px', boxSizing: 'border-box', background: '#fff' };

    return (
        <form onSubmit={handleSubmit}>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '18px', marginBottom: '22px' }}>
                {schema.map((field) => {
                    if (field.type === 'checkbox') {
                        return (
                            <div key={field.key} style={{ gridColumn: 'span 2' }}>
                                <label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '14px', fontWeight: 600, color: '#1e293b', cursor: 'pointer', padding: '10px 12px', background: '#f8fafc', borderRadius: '8px' }}>
                                    <input type="checkbox" checked={Boolean(data[field.key])} onChange={e => setData(field.key, e.target.checked)} />
                                    <span>{field.label}</span>
                                </label>
                            </div>
                        );
                    }
                    if (field.type === 'select') {
                        return (
                            <div key={field.key}>
                                <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, color: '#334155', marginBottom: '6px' }}>{field.label}</label>
                                <select value={data[field.key] ?? ''} onChange={e => setData(field.key, e.target.value)} style={inputStyle}>
                                    {field.options.map(opt => <option key={opt.v} value={opt.v}>{opt.l}</option>)}
                                </select>
                            </div>
                        );
                    }
                    return (
                        <div key={field.key}>
                            <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, color: '#334155', marginBottom: '6px' }}>{field.label}</label>
                            <input
                                type={field.type}
                                value={data[field.key] ?? ''}
                                onChange={e => setData(field.key, field.type === 'number' ? Number(e.target.value) : e.target.value)}
                                placeholder={field.type === 'password' && ((groupKey === 'email' && initialValues.has_mail_password) || (groupKey === 'sms' && initialValues.has_sms_secret)) ? '•••••••• (محفوظ مشفراً)' : ''}
                                style={inputStyle}
                            />
                        </div>
                    );
                })}
            </div>

            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px' }}>
                {groupKey === 'email' && (
                    <button type="button" onClick={handleTestEmail} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '10px 18px', borderRadius: '10px', border: '1px solid #cbd5e1', background: '#f8fafc', color: '#334155', fontSize: '13px', fontWeight: 700, cursor: 'pointer' }}>
                        <Mail size={15} /> اختبار الإعدادات
                    </button>
                )}
                <button type="submit" disabled={processing} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', padding: '11px 24px', borderRadius: '10px', border: 'none', background: '#4f46e5', color: '#fff', fontSize: '14px', fontWeight: 700, cursor: 'pointer' }}>
                    <Save size={16} />
                    <span>{processing ? 'جاري الحفظ...' : 'تحديث الإعدادات'}</span>
                </button>
            </div>
        </form>
    );
}

export default function SettingsBusiness({ business, logoUrl, activeFiscalYear, generalSettings, tabSettings = {} }) {
    const [activeTab, setActiveTab] = useState('business');

    const { data, setData, post, processing, errors } = useForm({
        name: business?.name || '',
        name_en: business?.name_en || '',
        tax_number: business?.tax_number || '',
        commercial_register: business?.commercial_register || '',
        phone: business?.phone || '',
        email: business?.email || '',
        address: business?.address || '',
        decimal_places: business?.decimal_places ?? 2,
        logo: null,
        start_date: generalSettings?.start_date || '',
        default_profit_percent: generalSettings?.default_profit_percent ?? 0,
        currency_symbol_placement: generalSettings?.currency_symbol_placement || 'after',
        time_zone: generalSettings?.time_zone || 'Asia/Riyadh',
        fy_start_month: generalSettings?.fy_start_month ?? 1,
        transaction_edit_days: generalSettings?.transaction_edit_days ?? 30,
        date_format: generalSettings?.date_format || 'd/m/Y',
        time_format: generalSettings?.time_format || '24',
        quantity_precision: generalSettings?.quantity_precision ?? 2,
        enable_cost_center_contacts: Boolean(generalSettings?.enable_cost_center_contacts),
        search_product_start_with: Boolean(generalSettings?.search_product_start_with),
        statement_note: generalSettings?.statement_note || '',
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/settings/business', { forceFormData: true });
    };

    const inputStyle = { width: '100%', padding: '10px 12px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '14px', boxSizing: 'border-box', background: '#fff' };
    const labelStyle = { display: 'block', fontSize: '13px', fontWeight: 700, color: '#334155', marginBottom: '6px' };

    return (
        <AppLayout>
            <Head title="إعدادات الشركة والمنشأة" />
            <div style={{ padding: '24px', maxWidth: '1240px', margin: '0 auto' }}>
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '14px', marginBottom: '24px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
                        <div style={{ width: '48px', height: '48px', borderRadius: '14px', background: 'linear-gradient(135deg, #4f46e5, #6366f1)', display: 'flex', alignItems: 'center', justifyContent: 'center', boxShadow: '0 6px 16px rgba(79, 70, 229, 0.25)' }}>
                            <Building2 size={24} color="#fff" />
                        </div>
                        <div>
                            <h1 style={{ margin: 0, fontSize: '22px', fontWeight: 800, color: '#0f172a' }}>إعدادات الشركة والمنشأة</h1>
                            <p style={{ margin: '4px 0 0', fontSize: '14px', color: '#64748b' }}>إدارة جميع تبويبات إعدادات النشاط والتشغيل والنظام</p>
                        </div>
                    </div>
                    <Link
                        href="/settings/backups"
                        style={{
                            display: 'inline-flex', alignItems: 'center', gap: '8px',
                            padding: '10px 16px', borderRadius: '10px',
                            background: '#eef2ff', color: '#4338ca', border: '1px solid #c7d2fe',
                            fontSize: '14px', fontWeight: 700, textDecoration: 'none',
                        }}
                    >
                        <ShieldCheck size={18} />
                        <span>النسخ الاحتياطي وصحة النظام</span>
                    </Link>
                </div>

                <div style={{ display: 'grid', gridTemplateColumns: '240px 1fr', gap: '20px', alignItems: 'start' }}>
                    <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '14px', padding: '10px' }}>
                        {SETTINGS_TABS.map((tab) => (
                            <button
                                key={tab.key}
                                type="button"
                                disabled={!tab.active}
                                onClick={() => tab.active && setActiveTab(tab.key)}
                                style={{
                                    width: '100%', display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                                    padding: '10px 12px', marginBottom: '4px', borderRadius: '8px', border: 'none', textAlign: 'right',
                                    fontSize: '13px', fontWeight: activeTab === tab.key ? 700 : 500,
                                    background: activeTab === tab.key ? '#eef2ff' : 'transparent',
                                    color: !tab.active ? '#94a3b8' : (activeTab === tab.key ? '#4338ca' : '#334155'),
                                    cursor: tab.active ? 'pointer' : 'not-allowed',
                                }}
                            >
                                <span>{tab.label}</span>
                            </button>
                        ))}
                    </div>

                    <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '18px', padding: '28px', boxShadow: '0 4px 20px rgba(0,0,0,0.03)' }}>
                        {activeTab === 'business' ? (
                            <form onSubmit={handleSubmit}>
                                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '18px', marginBottom: '22px' }}>
                                    <div>
                                        <label style={labelStyle}>اسم النشاط <span style={{ color: '#ef4444' }}>*</span></label>
                                        <input type="text" required value={data.name} onChange={e => setData('name', e.target.value)} style={inputStyle} />
                                        {errors.name && <p style={{ color: '#ef4444', fontSize: '12px', margin: '4px 0 0' }}>{errors.name}</p>}
                                    </div>
                                    <div>
                                        <label style={labelStyle}>تاريخ البدء</label>
                                        <input type="date" value={data.start_date} onChange={e => setData('start_date', e.target.value)} style={inputStyle} />
                                    </div>
                                    <div>
                                        <label style={labelStyle}>نسبة الربح الافتراضي (%)</label>
                                        <input type="number" step="0.01" min="0" max="1000" value={data.default_profit_percent} onChange={e => setData('default_profit_percent', e.target.value)} style={inputStyle} />
                                    </div>
                                    <div>
                                        <label style={labelStyle}>العملة <Lock size={12} style={{ display: 'inline' }} /></label>
                                        <input type="text" disabled value="الريال السعودي (SAR)" style={{ ...inputStyle, background: '#f8fafc', color: '#64748b' }} />
                                    </div>
                                    <div>
                                        <label style={labelStyle}>موضع رمز العملة</label>
                                        <select value={data.currency_symbol_placement} onChange={e => setData('currency_symbol_placement', e.target.value)} style={inputStyle}>
                                            <option value="before">قبل المبلغ (SAR 100)</option>
                                            <option value="after">بعد المبلغ (100 SAR)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label style={labelStyle}>المنطقة الزمنية</label>
                                        <select value={data.time_zone} onChange={e => setData('time_zone', e.target.value)} style={inputStyle}>
                                            <option value="Asia/Riyadh">Asia/Riyadh (الرياض)</option>
                                            <option value="Asia/Dubai">Asia/Dubai (دبي)</option>
                                            <option value="Africa/Cairo">Africa/Cairo (القاهرة)</option>
                                            <option value="UTC">UTC</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label style={labelStyle}>شهر بداية السنة المالية</label>
                                        <select value={data.fy_start_month} onChange={e => setData('fy_start_month', Number(e.target.value))} style={inputStyle}>
                                            {MONTHS.map(m => <option key={m.value} value={m.value}>{m.label}</option>)}
                                        </select>
                                    </div>
                                    <div>
                                        <label style={labelStyle}>طريقة المحاسبة <Lock size={12} style={{ display: 'inline' }} /></label>
                                        <input type="text" disabled value="FIFO (معتمد)" style={{ ...inputStyle, background: '#f8fafc', color: '#64748b' }} />
                                    </div>
                                    <div>
                                        <label style={labelStyle}>عدد أيام السماح بتعديل المعاملات</label>
                                        <input type="number" min="0" max="3650" value={data.transaction_edit_days} onChange={e => setData('transaction_edit_days', e.target.value)} style={inputStyle} />
                                    </div>
                                    <div>
                                        <label style={labelStyle}>صيغة التاريخ</label>
                                        <select value={data.date_format} onChange={e => setData('date_format', e.target.value)} style={inputStyle}>
                                            <option value="d/m/Y">dd/mm/yyyy</option>
                                            <option value="m/d/Y">mm/dd/yyyy</option>
                                            <option value="Y-m-d">yyyy-mm-dd</option>
                                            <option value="d-m-Y">dd-mm-yyyy</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label style={labelStyle}>تنسيق الوقت</label>
                                        <select value={data.time_format} onChange={e => setData('time_format', e.target.value)} style={inputStyle}>
                                            <option value="24">24 ساعة</option>
                                            <option value="12">12 ساعة (ص / م)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label style={labelStyle}>دقة المنازل العشرية للعملة</label>
                                        <select value={data.decimal_places} onChange={e => setData('decimal_places', Number(e.target.value))} style={inputStyle}>
                                            <option value={0}>0</option><option value={2}>2 (0.00)</option><option value={3}>3 (0.000)</option><option value={4}>4 (0.0000)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label style={labelStyle}>دقة المنازل العشرية للكميات</label>
                                        <select value={data.quantity_precision} onChange={e => setData('quantity_precision', Number(e.target.value))} style={inputStyle}>
                                            <option value={0}>0</option><option value={2}>2 (0.00)</option><option value={3}>3 (0.000)</option><option value={4}>4 (0.0000)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label style={labelStyle}>تحميل شعار المنشأة</label>
                                        <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                                            {logoUrl && <img src={logoUrl} alt="شعار المنشأة" style={{ width: '44px', height: '44px', objectFit: 'contain', borderRadius: '8px', border: '1px solid #e2e8f0' }} />}
                                            <label style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '8px 14px', borderRadius: '8px', border: '1px solid #cbd5e1', background: '#f8fafc', fontSize: '13px', fontWeight: 600, cursor: 'pointer' }}>
                                                <Upload size={14} />
                                                <span>{data.logo ? data.logo.name : 'اختر ملف الشعار'}</span>
                                                <input type="file" accept="image/png,image/jpeg,image/webp" style={{ display: 'none' }} onChange={e => setData('logo', e.target.files[0] || null)} />
                                            </label>
                                        </div>
                                    </div>
                                    <div>
                                        <label style={labelStyle}><Calendar size={13} style={{ display: 'inline', marginLeft: '4px' }} /> بداية الفترة المالية</label>
                                        <input type="text" disabled value={activeFiscalYear?.start_date || 'غير محدد'} style={{ ...inputStyle, background: '#f8fafc', color: '#64748b' }} />
                                    </div>
                                    <div>
                                        <label style={labelStyle}><Calendar size={13} style={{ display: 'inline', marginLeft: '4px' }} /> نهاية الفترة المالية</label>
                                        <input type="text" disabled value={activeFiscalYear?.end_date || 'غير محدد'} style={{ ...inputStyle, background: '#f8fafc', color: '#64748b' }} />
                                    </div>
                                </div>
                                <div style={{ display: 'flex', flexDirection: 'column', gap: '12px', marginBottom: '20px', padding: '14px', background: '#f8fafc', borderRadius: '10px' }}>
                                    <label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '14px', fontWeight: 600, cursor: 'pointer' }}>
                                        <input type="checkbox" checked={data.enable_cost_center_contacts} onChange={e => setData('enable_cost_center_contacts', e.target.checked)} />
                                        <span>ربط العمليات المالية لجهات الاتصال بمراكز التكلفة</span>
                                    </label>
                                    <label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '14px', fontWeight: 600, cursor: 'pointer' }}>
                                        <input type="checkbox" checked={data.search_product_start_with} onChange={e => setData('search_product_start_with', e.target.checked)} />
                                        <span>البحث ببداية اسم المنتج</span>
                                    </label>
                                </div>
                                <div style={{ marginBottom: '24px' }}>
                                    <label style={labelStyle}>ملاحظة كشف الحساب</label>
                                    <textarea rows={3} value={data.statement_note} onChange={e => setData('statement_note', e.target.value)} style={inputStyle} />
                                </div>
                                <div style={{ display: 'flex', justifyContent: 'flex-end' }}>
                                    <button type="submit" disabled={processing} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', padding: '11px 24px', borderRadius: '10px', border: 'none', background: '#4f46e5', color: '#fff', fontSize: '14px', fontWeight: 700, cursor: 'pointer' }}>
                                        <Save size={16} /> <span>{processing ? 'جاري الحفظ...' : 'تحديث الإعدادات'}</span>
                                    </button>
                                </div>
                            </form>
                        ) : (
                            <GroupTabForm key={activeTab} groupKey={activeTab} initialValues={tabSettings[activeTab] || {}} />
                        )}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
