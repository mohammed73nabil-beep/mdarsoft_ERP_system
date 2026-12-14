import React, { useState, useEffect } from 'react';
import { router, useForm } from '@inertiajs/react';
import { CheckCircle2, XCircle, AlertTriangle, Send, Save, RotateCcw } from 'lucide-react';

export default function OnboardingTab({
    settings = {},
    branches = [],
    branchConfigs = {},
    portalCounts = { developer: 0, simulation: 0 },
    can = {},
}) {
    const [activeBranchId, setActiveBranchId] = useState(branches[0]?.id || null);

    // Card 1: Compliance Toggles
    const complianceForm = useForm({
        disable_discount: Boolean(settings.disable_discount),
        disable_order_tax: Boolean(settings.disable_order_tax),
        default_zero_discount: Boolean(settings.default_zero_discount),
    });

    // Card 2: Auto Sync
    const autoSyncForm = useForm({
        auto_sync_schedule: settings.auto_sync_schedule || 'none',
    });

    // Card 4: Per-Branch 21 Onboarding Fields
    const activeBranch = branches.find((b) => b.id === activeBranchId) || branches[0];
    const activeConfig = activeBranch ? (branchConfigs[activeBranch.id] || {}) : {};

    const buildBranchData = (branch, cfg) => ({
        portal_mode: cfg.portal_mode || 'developer',
        otp: cfg.otp || '',
        email: cfg.email || '',
        common_name: cfg.common_name || branch?.name || '',
        country_code: cfg.country_code || 'SA',
        organizational_unit: cfg.organizational_unit || '',
        organization_name: cfg.organization_name || '',
        egs_serial: cfg.egs_serial || '',
        vat_number: cfg.vat_number || '',
        vat_name: cfg.vat_name || '',
        invoice_type: cfg.invoice_type || 'Together (B2B & B2C Invoice)',
        registered_address: cfg.registered_address || '',
        business_category: cfg.business_category || '',
        crn: cfg.crn || '',
        street_name: cfg.street_name || '',
        building_number: cfg.building_number || '',
        plot_identification: cfg.plot_identification || '',
        subdivision: cfg.subdivision || '',
        city_name: cfg.city_name || '',
        postal_zone: cfg.postal_zone || '',
        country_name: cfg.country_name || 'المملكة العربية السعودية',
    });

    const branchForm = useForm(buildBranchData(activeBranch, activeConfig));

    useEffect(() => {
        if (activeBranch) {
            const cfg = branchConfigs[activeBranch.id] || {};
            branchForm.clearErrors();
            branchForm.setData(buildBranchData(activeBranch, cfg));
        }
    }, [activeBranchId]);

    const submitCompliance = (e) => {
        e.preventDefault();
        complianceForm.post('/tax-zakat/settings/compliance', { preserveScroll: true });
    };

    const submitAutoSync = (e) => {
        e.preventDefault();
        autoSyncForm.post('/tax-zakat/settings/auto-sync', { preserveScroll: true });
    };

    const submitCancelSimulation = () => {
        router.post('/tax-zakat/simulation/cancel', {}, { preserveScroll: true });
    };

    const submitOnboarding = (e) => {
        e.preventDefault();
        if (!activeBranch) return;
        branchForm.post(`/tax-zakat/onboarding/${activeBranch.id}`, { preserveScroll: true });
    };

    return (
        <div className="space-y-5 text-xs">
            {/* البطاقة 1: خيارات وضوابط الفوترة والامتثال */}
            <form onSubmit={submitCompliance} className="bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 space-y-4">
                <div className="space-y-3">
                    <label className="flex items-center gap-3 cursor-pointer">
                        <input
                            type="checkbox"
                            checked={complianceForm.data.disable_discount}
                            onChange={(e) => complianceForm.setData('disable_discount', e.target.checked)}
                            className="sr-only"
                        />
                        {complianceForm.data.disable_discount ? (
                            <CheckCircle2 className="w-5 h-5 text-emerald-600 shrink-0" />
                        ) : (
                            <XCircle className="w-5 h-5 text-red-500 shrink-0" />
                        )}
                        <span className="font-bold text-slate-800">تعطيل الخصم</span>
                    </label>

                    <label className="flex items-center gap-3 cursor-pointer">
                        <input
                            type="checkbox"
                            checked={complianceForm.data.disable_order_tax}
                            onChange={(e) => complianceForm.setData('disable_order_tax', e.target.checked)}
                            className="sr-only"
                        />
                        {complianceForm.data.disable_order_tax ? (
                            <CheckCircle2 className="w-5 h-5 text-emerald-600 shrink-0" />
                        ) : (
                            <XCircle className="w-5 h-5 text-red-500 shrink-0" />
                        )}
                        <span className="font-bold text-slate-800">تعطيل ضريبة الطلب</span>
                    </label>

                    <label className="flex items-center gap-3 cursor-pointer">
                        <input
                            type="checkbox"
                            checked={complianceForm.data.default_zero_discount}
                            onChange={(e) => complianceForm.setData('default_zero_discount', e.target.checked)}
                            className="sr-only"
                        />
                        {complianceForm.data.default_zero_discount ? (
                            <CheckCircle2 className="w-5 h-5 text-emerald-600 shrink-0" />
                        ) : (
                            <XCircle className="w-5 h-5 text-red-500 shrink-0" />
                        )}
                        <span className="font-bold text-slate-800">تعيين خصم افتراضي للمبيعات %0 (الحالي: 0.00%)</span>
                    </label>
                </div>

                <div className="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 font-bold">
                    بعد المزامنة مع ZATCA لا يمكن تعديل أو حذف عمليات البيع أو المرتجعات.
                </div>

                {can.settings && (
                    <button
                        type="submit"
                        disabled={complianceForm.processing}
                        className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold transition"
                    >
                        <Save className="w-4 h-4" />
                        <span>تطبيق الإعداد</span>
                    </button>
                )}
            </form>

            {/* البطاقة 2: مزامنة تلقائية */}
            <form onSubmit={submitAutoSync} className="bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 space-y-3">
                <h3 className="font-extrabold text-slate-800 text-sm">مزامنة تلقائية</h3>
                <select
                    value={autoSyncForm.data.auto_sync_schedule}
                    onChange={(e) => autoSyncForm.setData('auto_sync_schedule', e.target.value)}
                    className="w-full rounded-xl border border-slate-200 px-3 py-2 bg-white text-sm"
                >
                    <option value="none">يرجى الاختيار</option>
                    <option value="instant">فوري عند إصدار الفاتورة</option>
                    <option value="hourly">كل ساعة</option>
                    <option value="daily">يومياً</option>
                </select>
                {can.settings && (
                    <button
                        type="submit"
                        disabled={autoSyncForm.processing}
                        className="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold transition"
                    >
                        <Save className="w-4 h-4" />
                        <span>حفظ</span>
                    </button>
                )}
            </form>

            {/* البطاقة 3: بوابة المطور وبيئة المحاكاة */}
            <div className="bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 space-y-3">
                <h3 className="font-extrabold text-blue-700 text-sm">بوابة المطور وبيئة المحاكاة</h3>
                <div className="space-y-1 text-slate-700 font-bold">
                    <div>الفواتير تمت مزامنتها مع بوابة المطور: <span className="font-mono">{portalCounts.developer || 0}</span></div>
                    <div>الفواتير تمت مزامنتها مع بيئة المحاكاة: <span className="font-mono">{portalCounts.simulation || 0}</span></div>
                </div>
                {(can.onboarding || can.settings) && (
                    <button
                        type="button"
                        onClick={submitCancelSimulation}
                        className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-pink-600 hover:bg-pink-700 text-white font-bold transition"
                    >
                        <RotateCcw className="w-4 h-4" />
                        <span>إلغاء مزامنة الفاتورة</span>
                    </button>
                )}
            </div>

            {/* البطاقة 4: التسجيل المبدئي لكل فرع */}
            <div className="bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 space-y-4">
                <div>
                    <h3 className="text-lg font-extrabold text-slate-900">التسجيل المبدئي</h3>
                    <p className="text-slate-600 mt-1">
                        التسجيل المبدئي للاتصال مع هيئة الزكاة والضريبة والجمارك. يرجى تعبئة بيانات كل فرع بعناية للربط مع هيئة الزكاة والضريبة والجمارك.
                    </p>
                    <p className="font-bold text-slate-800 mt-0.5">
                        ملاحظة: عند الاستخدام في الوضع الفعلي، اختر وضع البوابة كـ Core.
                    </p>
                </div>

                {/* تبويبات الفروع */}
                <div className="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
                    {branches.map((b) => (
                        <button
                            key={b.id}
                            type="button"
                            onClick={() => setActiveBranchId(b.id)}
                            className={`px-3 py-1.5 rounded-xl font-bold transition ${
                                activeBranch?.id === b.id
                                    ? 'text-white shadow-2xs'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                            }`}
                            style={activeBranch?.id === b.id ? { background: 'var(--color-action)' } : undefined}
                        >
                            {b.name}
                        </button>
                    ))}
                </div>

                {activeBranch && (
                    <form onSubmit={submitOnboarding} className="space-y-4">
                        <h4 className="text-base font-extrabold text-slate-900">{activeBranch.name}</h4>

                        {activeConfig.is_onboarded ? (
                            <div className="flex items-center gap-2 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold">
                                <CheckCircle2 className="w-4 h-4 shrink-0" />
                                <span>تم التسجيل المبدئي بنجاح</span>
                            </div>
                        ) : (
                            <div className="flex items-center gap-2 p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 font-bold">
                                <AlertTriangle className="w-4 h-4 shrink-0" />
                                <span>التسجيل المبدئي غير مكتمل</span>
                            </div>
                        )}

                        {activeConfig.last_error && (
                            <div className="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 font-semibold">
                                {activeConfig.last_error}
                            </div>
                        )}

                        {/* الحقول الـ 21 بالترتيب المرجعي */}
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">وضع البوابة</label>
                                <select
                                    value={branchForm.data.portal_mode}
                                    onChange={(e) => branchForm.setData('portal_mode', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 bg-white"
                                >
                                    <option value="developer">Developer Portal (بوابة المطور)</option>
                                    <option value="simulation">Simulation (بيئة المحاكاة)</option>
                                    <option value="core">Core Mode (Live)</option>
                                </select>
                                {branchForm.errors.portal_mode && <p className="text-red-600 mt-1">{branchForm.errors.portal_mode}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">رمز التحقق لمرة واحدة (OTP)</label>
                                <input
                                    type="text"
                                    value={branchForm.data.otp}
                                    onChange={(e) => branchForm.setData('otp', e.target.value)}
                                    placeholder="رمز التحقق لمرة واحدة (OTP)"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2"
                                />
                                {branchForm.errors.otp && <p className="text-red-600 mt-1">{branchForm.errors.otp}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">البريد الإلكتروني</label>
                                <input
                                    type="email"
                                    value={branchForm.data.email}
                                    onChange={(e) => branchForm.setData('email', e.target.value)}
                                    placeholder="البريد الإلكتروني"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2"
                                />
                                {branchForm.errors.email && <p className="text-red-600 mt-1">{branchForm.errors.email}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">الاسم الشائع</label>
                                <input
                                    type="text"
                                    value={branchForm.data.common_name}
                                    onChange={(e) => branchForm.setData('common_name', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2"
                                />
                                {branchForm.errors.common_name && <p className="text-red-600 mt-1">{branchForm.errors.common_name}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">رمز الدولة</label>
                                <input
                                    type="text"
                                    value={branchForm.data.country_code}
                                    onChange={(e) => branchForm.setData('country_code', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 font-mono"
                                />
                                {branchForm.errors.country_code && <p className="text-red-600 mt-1">{branchForm.errors.country_code}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">اسم الوحدة التنظيمية</label>
                                <input
                                    type="text"
                                    value={branchForm.data.organizational_unit}
                                    onChange={(e) => branchForm.setData('organizational_unit', e.target.value)}
                                    placeholder="اسم الوحدة التنظيمية"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2"
                                />
                                {branchForm.errors.organizational_unit && <p className="text-red-600 mt-1">{branchForm.errors.organizational_unit}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">اسم المؤسسة</label>
                                <input
                                    type="text"
                                    value={branchForm.data.organization_name}
                                    onChange={(e) => branchForm.setData('organization_name', e.target.value)}
                                    placeholder="اسم المؤسسة"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2"
                                />
                                {branchForm.errors.organization_name && <p className="text-red-600 mt-1">{branchForm.errors.organization_name}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">الرقم التسلسلي لنظام إصدار الفواتير الإلكترونية (EGS)</label>
                                <input
                                    type="text"
                                    value={branchForm.data.egs_serial}
                                    onChange={(e) => branchForm.setData('egs_serial', e.target.value)}
                                    placeholder="SDSAJ2-FGDSJ3-SDFG-1"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 font-mono"
                                />
                                {branchForm.errors.egs_serial && <p className="text-red-600 mt-1">{branchForm.errors.egs_serial}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">رقم ضريبة القيمة المضافة</label>
                                <input
                                    type="text"
                                    value={branchForm.data.vat_number}
                                    onChange={(e) => branchForm.setData('vat_number', e.target.value)}
                                    placeholder="15 رقماً يبدأ وينتهي بـ 3"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 font-mono"
                                />
                                {branchForm.errors.vat_number && <p className="text-red-600 mt-1">{branchForm.errors.vat_number}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">اسم ضريبة القيمة المضافة</label>
                                <input
                                    type="text"
                                    value={branchForm.data.vat_name}
                                    onChange={(e) => branchForm.setData('vat_name', e.target.value)}
                                    placeholder="اسم ضريبة القيمة المضافة"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2"
                                />
                                {branchForm.errors.vat_name && <p className="text-red-600 mt-1">{branchForm.errors.vat_name}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">نوع الفاتورة</label>
                                <select
                                    value={branchForm.data.invoice_type}
                                    onChange={(e) => branchForm.setData('invoice_type', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 bg-white"
                                >
                                    <option value="Together (B2B & B2C Invoice)">Together (B2B &amp; B2C Invoice)</option>
                                    <option value="Standard (B2B Invoice)">Standard (B2B Invoice)</option>
                                    <option value="Simplified (B2C Invoice)">Simplified (B2C Invoice)</option>
                                </select>
                                {branchForm.errors.invoice_type && <p className="text-red-600 mt-1">{branchForm.errors.invoice_type}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">العنوان المسجل</label>
                                <input
                                    type="text"
                                    value={branchForm.data.registered_address}
                                    onChange={(e) => branchForm.setData('registered_address', e.target.value)}
                                    placeholder="العنوان المسجل"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2"
                                />
                                {branchForm.errors.registered_address && <p className="text-red-600 mt-1">{branchForm.errors.registered_address}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">فئة النشاط التجاري</label>
                                <input
                                    type="text"
                                    value={branchForm.data.business_category}
                                    onChange={(e) => branchForm.setData('business_category', e.target.value)}
                                    placeholder="فئة النشاط التجاري"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2"
                                />
                                {branchForm.errors.business_category && <p className="text-red-600 mt-1">{branchForm.errors.business_category}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">رقم السجل التجاري</label>
                                <input
                                    type="text"
                                    value={branchForm.data.crn}
                                    onChange={(e) => branchForm.setData('crn', e.target.value)}
                                    placeholder="10 أرقام"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 font-mono"
                                />
                                {branchForm.errors.crn && <p className="text-red-600 mt-1">{branchForm.errors.crn}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">اسم الشارع</label>
                                <input
                                    type="text"
                                    value={branchForm.data.street_name}
                                    onChange={(e) => branchForm.setData('street_name', e.target.value)}
                                    placeholder="اسم الشارع"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2"
                                />
                                {branchForm.errors.street_name && <p className="text-red-600 mt-1">{branchForm.errors.street_name}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">رقم المبنى</label>
                                <input
                                    type="text"
                                    value={branchForm.data.building_number}
                                    onChange={(e) => branchForm.setData('building_number', e.target.value)}
                                    placeholder="4 أرقام"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 font-mono"
                                />
                                {branchForm.errors.building_number && <p className="text-red-600 mt-1">{branchForm.errors.building_number}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">رقم قطعة الأرض</label>
                                <input
                                    type="text"
                                    value={branchForm.data.plot_identification}
                                    onChange={(e) => branchForm.setData('plot_identification', e.target.value)}
                                    placeholder="4 أرقام"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 font-mono"
                                />
                                {branchForm.errors.plot_identification && <p className="text-red-600 mt-1">{branchForm.errors.plot_identification}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">اسم الحي/التقسيم الفرعي</label>
                                <input
                                    type="text"
                                    value={branchForm.data.subdivision}
                                    onChange={(e) => branchForm.setData('subdivision', e.target.value)}
                                    placeholder="اسم الحي/التقسيم الفرعي"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2"
                                />
                                {branchForm.errors.subdivision && <p className="text-red-600 mt-1">{branchForm.errors.subdivision}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">اسم المدينة</label>
                                <input
                                    type="text"
                                    value={branchForm.data.city_name}
                                    onChange={(e) => branchForm.setData('city_name', e.target.value)}
                                    placeholder="اسم المدينة"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2"
                                />
                                {branchForm.errors.city_name && <p className="text-red-600 mt-1">{branchForm.errors.city_name}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">الرمز البريدي</label>
                                <input
                                    type="text"
                                    value={branchForm.data.postal_zone}
                                    onChange={(e) => branchForm.setData('postal_zone', e.target.value)}
                                    placeholder="5 أرقام"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 font-mono"
                                />
                                {branchForm.errors.postal_zone && <p className="text-red-600 mt-1">{branchForm.errors.postal_zone}</p>}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">اسم الدولة</label>
                                <input
                                    type="text"
                                    value={branchForm.data.country_name}
                                    onChange={(e) => branchForm.setData('country_name', e.target.value)}
                                    placeholder="اسم الدولة"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2"
                                />
                                {branchForm.errors.country_name && <p className="text-red-600 mt-1">{branchForm.errors.country_name}</p>}
                            </div>
                        </div>

                        {can.onboarding && (
                            <div className="flex justify-center pt-2">
                                <button
                                    type="submit"
                                    disabled={branchForm.processing}
                                    className="inline-flex items-center gap-2 px-8 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition"
                                >
                                    <Send className="w-4 h-4" />
                                    <span>إرسال</span>
                                </button>
                            </div>
                        )}
                    </form>
                )}
            </div>
        </div>
    );
}
