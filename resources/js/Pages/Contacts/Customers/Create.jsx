import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import {
    Users,
    ArrowRight,
    Save,
    AlertCircle,
    User,
    Phone,
    Mail,
    MapPin,
    Receipt,
    Wallet,
} from 'lucide-react';

export default function Create({ groups = [], sellingPriceGroups = [], representatives = [] }) {
    const { data, setData, post, processing, errors } = useForm({
        type: 'customer',
        name: '',
        code: '',
        phone: '',
        phone_alt: '',
        email: '',
        address: '',
        tax_number: '',
        contact_group_id: '',
        selling_price_group_id: '',
        representative_id: '',
        credit_limit: '0.00',
        opening_balance: '0.00',
        opening_balance_type: 'debit',
        is_active: true,
        notes: '',
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/contacts/customers');
    };

    const inputClass = 'w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-900 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition';

    return (
        <AppLayout title="إضافة عميل جديد">
            <Head title="إضافة عميل جديد" />

            <PageHeader
                title="إضافة عميل جديد"
                icon={Users}
                breadcrumb="جهات الاتصال / العملاء / إضافة عميل"
                actions={
                    <Link
                        href="/contacts/customers"
                        className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-sm border border-slate-200 transition"
                    >
                        <ArrowRight size={16} />
                        <span>العودة للقائمة</span>
                    </Link>
                }
            />

            {Object.keys(errors).length > 0 && (
                <div className="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm">
                    <div className="flex items-center gap-2 font-bold mb-1">
                        <AlertCircle size={18} />
                        <span>يرجى مراجعة الأخطاء التالية:</span>
                    </div>
                    <ul className="list-disc list-inside space-y-1 mr-4">
                        {Object.values(errors).map((err, i) => (
                            <li key={i}>{err}</li>
                        ))}
                    </ul>
                </div>
            )}

            <form onSubmit={handleSubmit} className="space-y-6">
                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs">
                    <h3 className="text-base font-bold text-slate-900 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2">
                        <User className="text-[#1E6CB6]" size={18} />
                        <span>البيانات الأساسية للعميل</span>
                    </h3>

                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">
                                اسم العميل / الشركة <span className="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                required
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                placeholder="مثال: متجر الإلكترونيات المتقدمة"
                                className={inputClass}
                            />
                            {errors.name && <p className="text-red-600 text-xs mt-1">{errors.name}</p>}
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">
                                كود العميل (اختياري)
                            </label>
                            <input
                                type="text"
                                value={data.code}
                                onChange={(e) => setData('code', e.target.value)}
                                placeholder="اتركه فارغاً للتوليد التلقائي (CUS-0001)"
                                className={`${inputClass} font-mono`}
                            />
                            {errors.code && <p className="text-red-600 text-xs mt-1">{errors.code}</p>}
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">مجموعة العميل</label>
                            <select value={data.contact_group_id} onChange={(e) => setData('contact_group_id', e.target.value)} className={inputClass}>
                                <option value="">اختر المجموعة (افتراضي)</option>
                                {groups.map((g) => <option key={g.id} value={g.id}>{g.name}</option>)}
                            </select>
                            {errors.contact_group_id && <p className="text-red-600 text-xs mt-1">{errors.contact_group_id}</p>}
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">فئة سعر البيع</label>
                            <select value={data.selling_price_group_id} onChange={(e) => setData('selling_price_group_id', e.target.value)} className={inputClass}>
                                <option value="">سعر البيع الافتراضي</option>
                                {sellingPriceGroups.map((sp) => <option key={sp.id} value={sp.id}>{sp.name}</option>)}
                            </select>
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">المندوب المسؤول</label>
                            <select value={data.representative_id} onChange={(e) => setData('representative_id', e.target.value)} className={inputClass}>
                                <option value="">بدون مندوب محدد</option>
                                {representatives.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}
                            </select>
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">تصنيف جهة التعامل</label>
                            <select value={data.type} onChange={(e) => setData('type', e.target.value)} className={`${inputClass} font-bold`}>
                                <option value="customer">عميل فقط</option>
                                <option value="both">عميل ومورد في نفس الوقت</option>
                            </select>
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">رقم الهاتف</label>
                            <div className="relative">
                                <input type="text" value={data.phone} onChange={(e) => setData('phone', e.target.value)} placeholder="05XXXXXXXX" dir="ltr" className={`${inputClass} pl-10 text-right font-mono`} />
                                <Phone size={16} className="absolute left-3 top-3 text-slate-400" />
                            </div>
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">هاتف إضافي</label>
                            <div className="relative">
                                <input type="text" value={data.phone_alt} onChange={(e) => setData('phone_alt', e.target.value)} dir="ltr" className={`${inputClass} pl-10 text-right font-mono`} />
                                <Phone size={16} className="absolute left-3 top-3 text-slate-400" />
                            </div>
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">البريد الإلكتروني</label>
                            <div className="relative">
                                <input type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} placeholder="client@domain.com" dir="ltr" className={`${inputClass} pl-10 text-right`} />
                                <Mail size={16} className="absolute left-3 top-3 text-slate-400" />
                            </div>
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">الرقم الضريبي للعميل</label>
                            <div className="relative">
                                <input type="text" value={data.tax_number} onChange={(e) => setData('tax_number', e.target.value)} placeholder="3XXXXXXXXXXXXXX" dir="ltr" className={`${inputClass} pl-10 text-right font-mono`} />
                                <Receipt size={16} className="absolute left-3 top-3 text-slate-400" />
                            </div>
                        </div>
                    </div>

                    <div className="mt-4">
                        <label className="block text-sm font-bold text-slate-700 mb-1.5">العنوان الوطني / موقع التوصيل</label>
                        <div className="relative">
                            <input type="text" value={data.address} onChange={(e) => setData('address', e.target.value)} placeholder="المدينة، الحي، الرمز البريدي..." className={`${inputClass} pl-10`} />
                            <MapPin size={16} className="absolute left-3 top-3 text-slate-400" />
                        </div>
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs">
                    <h3 className="text-base font-bold text-slate-900 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2">
                        <Wallet className="text-amber-600" size={18} />
                        <span>الإعدادات المالية وسقف الائتمان</span>
                    </h3>

                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">سقف الائتمان المسموح (ر.س)</label>
                            <input type="number" step="0.01" min="0" value={data.credit_limit} onChange={(e) => setData('credit_limit', e.target.value)} className={`${inputClass} font-mono`} />
                            <span className="text-xs text-slate-500 mt-1 block">أقصى مديونية آجل يسمح بها للعميل (0 = بلا سقف).</span>
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">الرصيد الافتتاحي (ر.س)</label>
                            <input type="number" step="0.01" min="0" value={data.opening_balance} onChange={(e) => setData('opening_balance', e.target.value)} className={`${inputClass} font-mono`} />
                            <span className="text-xs text-slate-500 mt-1 block">يُقيد تلقائياً في دفتر الأستاذ المساعد للعميل.</span>
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">نوع الرصيد الافتتاحي</label>
                            <select value={data.opening_balance_type} onChange={(e) => setData('opening_balance_type', e.target.value)} className={`${inputClass} font-bold`}>
                                <option value="debit">مدين (مستحق على العميل لصالحنا - الافتراضي)</option>
                                <option value="credit">دائن (رصيد مقدم مدفوع من العميل)</option>
                            </select>
                        </div>
                    </div>

                    <div className="mt-4">
                        <label className="block text-sm font-bold text-slate-700 mb-1.5">ملاحظات</label>
                        <textarea rows={3} value={data.notes} onChange={(e) => setData('notes', e.target.value)} placeholder="أي شروط تعامل أو ملاحظات إضافية..." className={inputClass} />
                    </div>
                </div>

                <div className="flex items-center justify-end gap-3 pt-2">
                    <Link href="/contacts/customers" className="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm transition">
                        إلغاء
                    </Link>
                    <button
                        type="submit"
                        disabled={processing}
                        className="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-white font-bold text-sm shadow-sm transition disabled:opacity-50"
                        style={{ background: 'var(--color-action)' }}
                    >
                        <Save size={18} />
                        <span>{processing ? 'جاري الحفظ...' : 'حفظ العميل'}</span>
                    </button>
                </div>
            </form>
        </AppLayout>
    );
}
