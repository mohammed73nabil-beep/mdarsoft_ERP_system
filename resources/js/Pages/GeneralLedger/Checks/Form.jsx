import React from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import { ArrowDownLeft, ArrowUpRight, Save, ArrowRight, AlertCircle } from 'lucide-react';

export default function CheckForm({
    type = 'received',
    existingCount = 0,
    contacts = [],
    accounts = [],
    bankAccounts = [],
    costCenters = [],
    branches = [],
    fiscalYears = [],
    defaultBranchId = null,
    defaultFiscalYearId = null,
    can = {},
}) {
    const isReceived = type === 'received';
    const { errors: pageErrors } = usePage().props;

    const { data, setData, post, processing, errors } = useForm({
        type,
        check_number: '',
        bank_account_id: '',
        bank_name: '',
        date: new Date().toISOString().slice(0, 10),
        due_date: new Date().toISOString().slice(0, 10),
        amount: '',
        contact_id: '',
        contra_account_id: '',
        cost_center_id: '',
        branch_id: defaultBranchId || '',
        fiscal_year_id: defaultFiscalYearId || '',
        notes: '',
    });

    const branchBanks = bankAccounts.filter((b) => !data.branch_id || Number(b.branch_id) === Number(data.branch_id));

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/general-ledger/checks');
    };

    const topError = errors?.error || pageErrors?.error;

    return (
        <AppLayout title={isReceived ? 'إنشاء شيك وارد' : 'إنشاء شيك صادر'}>
            <Head title={isReceived ? 'إنشاء شيك وارد' : 'إنشاء شيك صادر'} />

            <div className="space-y-6 text-sm max-w-4xl mx-auto">
                <PageHeader
                    title={isReceived ? 'إنشاء شيك وارد' : 'إنشاء شيك صادر'}
                    subtitle={
                        isReceived
                            ? `عدد الشيكات الوارد الحالية: ${existingCount}`
                            : `عدد الشيكات الصادر الحالية: ${existingCount}`
                    }
                    icon={isReceived ? ArrowDownLeft : ArrowUpRight}
                    actions={
                        <Link
                            href="/general-ledger/checks/report"
                            className="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold hover:bg-slate-50"
                        >
                            <ArrowRight size={16} />
                            تقارير الشيكات
                        </Link>
                    }
                />

                {topError && (
                    <div className="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-red-800 font-semibold flex items-center gap-2">
                        <AlertCircle size={18} />
                        <span>{topError}</span>
                    </div>
                )}

                <form onSubmit={handleSubmit} className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-6">
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">
                                {isReceived ? 'اسم الحساب (العميل)' : 'اسم الحساب (المورد)'}
                            </label>
                            <select
                                value={data.contact_id}
                                onChange={(e) => setData('contact_id', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">اختر {isReceived ? 'العميل' : 'المورد'} (أو حدد حساباً أدناه)...</option>
                                {contacts.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name}</option>
                                ))}
                            </select>
                            {errors.contact_id && <p className="text-red-600 mt-1">{errors.contact_id}</p>}
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">الحساب المقابل (اختياري مع العميل/المورد)</label>
                            <select
                                value={data.contra_account_id}
                                onChange={(e) => setData('contra_account_id', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">افتراضي ({isReceived ? '1130 الذمم المدينة' : '2100 الذمم الدائنة'})</option>
                                {accounts.map((a) => (
                                    <option key={a.id} value={a.id}>{a.code} - {a.name_ar || a.name}</option>
                                ))}
                            </select>
                            {errors.contra_account_id && <p className="text-red-600 mt-1">{errors.contra_account_id}</p>}
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">رقم الشيك *</label>
                            <input
                                type="text"
                                value={data.check_number}
                                onChange={(e) => setData('check_number', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm tabular-nums"
                                placeholder="أدخل رقم الشيك"
                                required
                            />
                            {errors.check_number && <p className="text-red-600 mt-1">{errors.check_number}</p>}
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">مركز التكلفة</label>
                            <select
                                value={data.cost_center_id}
                                onChange={(e) => setData('cost_center_id', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">لا أحد</option>
                                {costCenters.map((cc) => (
                                    <option key={cc.id} value={cc.id}>{cc.code} - {cc.name}</option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">الحساب البنكي (المسحوب عليه)</label>
                            <select
                                value={data.bank_account_id}
                                onChange={(e) => setData('bank_account_id', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">اختر حساباً بنكياً مسجلاً (أو اكتب اسم البنك)...</option>
                                {branchBanks.map((b) => (
                                    <option key={b.id} value={b.id}>{b.bank_name} ({b.account_number})</option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">اسم البنك (نص حر للوارد)</label>
                            <input
                                type="text"
                                value={data.bank_name}
                                onChange={(e) => setData('bank_name', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                placeholder="اسم البنك المسحوب عليه..."
                            />
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">تاريخ التحرير *</label>
                            <input
                                type="date"
                                value={data.date}
                                onChange={(e) => setData('date', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                required
                            />
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">تاريخ الاستحقاق</label>
                            <input
                                type="date"
                                value={data.due_date}
                                onChange={(e) => setData('due_date', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            />
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">قيمة الشيك (ر.س) *</label>
                            <input
                                type="number"
                                step="0.0001"
                                min="0.0001"
                                value={data.amount}
                                onChange={(e) => setData('amount', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm tabular-nums font-bold"
                                placeholder="0.00"
                                required
                            />
                            {errors.amount && <p className="text-red-600 mt-1">{errors.amount}</p>}
                        </div>

                        <div className="grid grid-cols-2 gap-3">
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">الفرع *</label>
                                <select
                                    value={data.branch_id}
                                    onChange={(e) => setData('branch_id', e.target.value)}
                                    disabled={!can.view_all_branches}
                                    className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100"
                                    required
                                >
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">السنة المالية *</label>
                                <select
                                    value={data.fiscal_year_id}
                                    onChange={(e) => setData('fiscal_year_id', e.target.value)}
                                    className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                    required
                                >
                                    {fiscalYears.map((fy) => (
                                        <option key={fy.id} value={fy.id}>{fy.name}</option>
                                    ))}
                                </select>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label className="block font-bold text-slate-700 mb-1">ملاحظات</label>
                        <textarea
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                            rows={3}
                            className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            placeholder="ملاحظات..."
                        />
                    </div>

                    <div className="flex justify-end pt-2 border-t border-slate-200">
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-[#1E6CB6] text-white font-bold hover:bg-[#175795] disabled:opacity-50"
                        >
                            <Save size={16} />
                            حفظ
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
