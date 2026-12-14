import React, { useMemo } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import { Receipt, ArrowRight, Save, AlertCircle, Info } from 'lucide-react';

export default function ExpenseForm({
    expense = null,
    branches = [],
    categories = [],
    taxes = [],
    paymentMethods = [],
    treasuries = [],
    bankAccounts = [],
    fiscalYears = [],
    defaultBranchId = '',
    defaultFiscalYearId = '',
}) {
    const isEdit = Boolean(expense?.id);
    const { props } = usePage();
    const serverError = props?.errors?.error;

    const { data, setData, post, put, processing, errors } = useForm({
        branch_id: expense?.branch_id || defaultBranchId || '',
        fiscal_year_id: expense?.fiscal_year_id || defaultFiscalYearId || '',
        category_id: expense?.category_id || '',
        reference: expense?.reference || '',
        date: expense?.date ? String(expense.date).slice(0, 10) : new Date().toISOString().slice(0, 10),
        payment_method_id: expense?.payment_method_id || (paymentMethods[0]?.id || ''),
        treasury_id: expense?.treasury_id || '',
        bank_account_id: expense?.bank_account_id || '',
        tax_id: expense?.tax_id || '',
        total_amount: expense?.total_amount ? String(Number(expense.total_amount)) : '',
        notes: expense?.notes || '',
    });

    const selectedMethod = useMemo(
        () => paymentMethods.find((m) => String(m.id) === String(data.payment_method_id)),
        [paymentMethods, data.payment_method_id]
    );

    const branchTreasuries = useMemo(
        () => treasuries.filter((t) => String(t.branch_id) === String(data.branch_id)),
        [treasuries, data.branch_id]
    );

    const branchBankAccounts = useMemo(
        () => bankAccounts.filter((b) => String(b.branch_id) === String(data.branch_id)),
        [bankAccounts, data.branch_id]
    );

    const selectedCategory = useMemo(
        () => categories.find((c) => String(c.id) === String(data.category_id)),
        [categories, data.category_id]
    );

    const taxBreakdown = useMemo(() => {
        const total = Number(data.total_amount || 0);
        const tax = taxes.find((t) => String(t.id) === String(data.tax_id));
        if (!total || total <= 0) return { net: 0, tax: 0, total: 0 };
        if (!tax) return { net: total, tax: 0, total };

        if (tax.type === 'percentage') {
            const rate = Number(tax.rate || 0);
            const net = total / (1 + rate / 100);
            return { net, tax: total - net, total };
        }
        const fixed = Number(tax.rate || 0);
        return { net: Math.max(0, total - fixed), tax: fixed, total };
    }, [data.total_amount, data.tax_id, taxes]);

    const handleMethodChange = (methodId) => {
        const method = paymentMethods.find((m) => String(m.id) === String(methodId));
        setData((prev) => ({
            ...prev,
            payment_method_id: methodId,
            treasury_id: method?.type === 'cash' ? (branchTreasuries.find((t) => t.is_default)?.id || branchTreasuries[0]?.id || '') : '',
            bank_account_id: method?.type === 'bank' ? (branchBankAccounts[0]?.id || '') : '',
        }));
    };

    const handleBranchChange = (branchId) => {
        const nextTreasuries = treasuries.filter((t) => String(t.branch_id) === String(branchId));
        const nextBanks = bankAccounts.filter((b) => String(b.branch_id) === String(branchId));
        setData((prev) => ({
            ...prev,
            branch_id: branchId,
            treasury_id: selectedMethod?.type === 'cash' ? (nextTreasuries.find((t) => t.is_default)?.id || nextTreasuries[0]?.id || '') : '',
            bank_account_id: selectedMethod?.type === 'bank' ? (nextBanks[0]?.id || '') : '',
        }));
    };

    const submit = (e) => {
        e.preventDefault();
        if (isEdit) {
            put(`/expenses/${expense.id}`);
        } else {
            post('/expenses');
        }
    };

    return (
        <AppLayout>
            <Head title={isEdit ? 'تعديل المصروف' : 'إضافة المصاريف'} />

            <div className="p-4 sm:p-6 space-y-4 text-sm" dir="rtl">
                <PageHeader
                    title={isEdit ? `تعديل المصروف (${expense.expense_number})` : 'إضافة المصاريف'}
                    subtitle="تسجيل مصروف تشغيلي وربطه بالخزينة أو البنك وفئة المصروف"
                    icon={Receipt}
                    actions={
                        <Link
                            href="/expenses/list"
                            className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-bold text-xs"
                        >
                            <ArrowRight className="w-4 h-4" />
                            <span>العودة للقائمة</span>
                        </Link>
                    }
                />

                {serverError && (
                    <div className="flex items-center gap-2 p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs font-bold">
                        <AlertCircle className="w-4 h-4 shrink-0" />
                        <span>{serverError}</span>
                    </div>
                )}

                <form onSubmit={submit} className="bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 sm:p-6 space-y-6">
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                        {/* الفرع */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">
                                الفرع: <span className="text-red-600">*</span>
                            </label>
                            <select
                                value={data.branch_id}
                                onChange={(e) => handleBranchChange(e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                                required
                            >
                                <option value="">يرجى الاختيار</option>
                                {branches.map((b) => (
                                    <option key={b.id} value={b.id}>{b.name}</option>
                                ))}
                            </select>
                            {errors.branch_id && <p className="text-red-600 text-xs mt-1">{errors.branch_id}</p>}
                        </div>

                        {/* فئة المصروف */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">
                                فئة المصروف: <span className="text-red-600">*</span>
                            </label>
                            <select
                                value={data.category_id}
                                onChange={(e) => setData('category_id', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                                required
                            >
                                <option value="">يرجى الاختيار</option>
                                {categories.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name}</option>
                                ))}
                            </select>
                            {selectedCategory && (
                                <p className="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
                                    <Info className="w-3 h-3" />
                                    {selectedCategory.account
                                        ? `الحساب المحاسبي: ${selectedCategory.account.code} — ${selectedCategory.account.name_ar || selectedCategory.account.name}`
                                        : 'تنبيه: الفئة غير مربوطة بحساب محاسبي (سيحفظ المصروف دون ترحيل آلي)'}
                                </p>
                            )}
                            {errors.category_id && <p className="text-red-600 text-xs mt-1">{errors.category_id}</p>}
                        </div>

                        {/* السنة المالية */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">
                                السنة المالية: <span className="text-red-600">*</span>
                            </label>
                            <select
                                value={data.fiscal_year_id}
                                onChange={(e) => setData('fiscal_year_id', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                                required
                            >
                                <option value="">يرجى الاختيار</option>
                                {fiscalYears.map((fy) => (
                                    <option key={fy.id} value={fy.id}>{fy.name}</option>
                                ))}
                            </select>
                            {errors.fiscal_year_id && <p className="text-red-600 text-xs mt-1">{errors.fiscal_year_id}</p>}
                        </div>

                        {/* الرقم المرجعي */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">الرقم المرجعي:</label>
                            <input
                                type="text"
                                value={data.reference}
                                onChange={(e) => setData('reference', e.target.value)}
                                placeholder="اتركه فارغاً للإنشاء التلقائي"
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                            <p className="text-[11px] text-slate-400 mt-1">اتركه فارغًا للإنشاء التلقائي</p>
                            {errors.reference && <p className="text-red-600 text-xs mt-1">{errors.reference}</p>}
                        </div>

                        {/* تاريخ */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">
                                تاريخ: <span className="text-red-600">*</span>
                            </label>
                            <input
                                type="date"
                                value={data.date}
                                onChange={(e) => setData('date', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                                required
                            />
                            {errors.date && <p className="text-red-600 text-xs mt-1">{errors.date}</p>}
                        </div>

                        {/* الضريبة المطابقة */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">الضريبة المطابقة:</label>
                            <select
                                value={data.tax_id}
                                onChange={(e) => setData('tax_id', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                            >
                                <option value="">لا أحد</option>
                                {taxes.map((t) => (
                                    <option key={t.id} value={t.id}>
                                        {t.name} ({t.type === 'percentage' ? `${t.rate}%` : `${t.rate} ر.س`})
                                    </option>
                                ))}
                            </select>
                            {errors.tax_id && <p className="text-red-600 text-xs mt-1">{errors.tax_id}</p>}
                        </div>

                        {/* طريقة الدفع */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">
                                طريقة الدفع: <span className="text-red-600">*</span>
                            </label>
                            <select
                                value={data.payment_method_id}
                                onChange={(e) => handleMethodChange(e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                                required
                            >
                                <option value="">يرجى الاختيار</option>
                                {paymentMethods.map((m) => (
                                    <option key={m.id} value={m.id}>{m.name}</option>
                                ))}
                            </select>
                            {errors.payment_method_id && <p className="text-red-600 text-xs mt-1">{errors.payment_method_id}</p>}
                        </div>

                        {/* الخزينة أو الحساب البنكي */}
                        {selectedMethod?.type === 'cash' && (
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1">
                                    الخزينة: <span className="text-red-600">*</span>
                                </label>
                                <select
                                    value={data.treasury_id}
                                    onChange={(e) => setData('treasury_id', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                                    required
                                >
                                    <option value="">يرجى الاختيار</option>
                                    {branchTreasuries.map((t) => (
                                        <option key={t.id} value={t.id}>{t.name}</option>
                                    ))}
                                </select>
                                {errors.treasury_id && <p className="text-red-600 text-xs mt-1">{errors.treasury_id}</p>}
                            </div>
                        )}

                        {selectedMethod?.type === 'bank' && (
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1">
                                    الحساب البنكي: <span className="text-red-600">*</span>
                                </label>
                                <select
                                    value={data.bank_account_id}
                                    onChange={(e) => setData('bank_account_id', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                                    required
                                >
                                    <option value="">يرجى الاختيار</option>
                                    {branchBankAccounts.map((b) => (
                                        <option key={b.id} value={b.id}>{b.bank_name} — {b.account_number}</option>
                                    ))}
                                </select>
                                {errors.bank_account_id && <p className="text-red-600 text-xs mt-1">{errors.bank_account_id}</p>}
                            </div>
                        )}

                        {/* الإجمالي */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">
                                الإجمالي: <span className="text-red-600">*</span>
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0.01"
                                value={data.total_amount}
                                onChange={(e) => setData('total_amount', e.target.value)}
                                placeholder="الإجمالي"
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-mono"
                                required
                            />
                            {data.total_amount > 0 && (
                                <p className="text-[11px] text-slate-500 mt-1 font-mono">
                                    الصافي: {taxBreakdown.net.toFixed(2)} | الضريبة: {taxBreakdown.tax.toFixed(2)}
                                </p>
                            )}
                            {errors.total_amount && <p className="text-red-600 text-xs mt-1">{errors.total_amount}</p>}
                        </div>
                    </div>

                    {/* ملاحظة حول المصاريف */}
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">ملاحظة حول المصاريف:</label>
                        <textarea
                            rows={3}
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                            className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            placeholder="البيان والشرح التفصيلي للمصروف..."
                        />
                        {errors.notes && <p className="text-red-600 text-xs mt-1">{errors.notes}</p>}
                    </div>

                    <div className="flex items-center justify-center gap-3 pt-2">
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex items-center gap-2 px-8 py-2.5 rounded-xl text-white font-bold text-sm shadow-sm disabled:opacity-50 transition"
                            style={{ background: 'var(--color-action)' }}
                        >
                            <Save className="w-4 h-4" />
                            <span>{isEdit ? 'تحديث' : 'حفظ'}</span>
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
