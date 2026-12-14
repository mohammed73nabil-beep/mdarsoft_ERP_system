import React, { useMemo } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import { ArrowDownLeft, ArrowUpRight, Save, AlertCircle } from 'lucide-react';

export default function VoucherForm({
    mode = 'create',
    voucherType = 'receipt',
    voucher = null,
    branches = [],
    fiscalYears = [],
    paymentMethods = [],
    treasuries = [],
    bankAccounts = [],
    accounts = [],
    contacts = [],
    costCenters = [],
    defaultBranchId = null,
    canViewAllBranches = false,
}) {
    const { props } = usePage();
    const isReceipt = voucherType === 'receipt';
    const isEdit = mode === 'edit';

    const initialBranchId = voucher?.branch_id
        ? String(voucher.branch_id)
        : defaultBranchId
        ? String(defaultBranchId)
        : (branches[0]?.id ? String(branches[0].id) : '');

    const defaultMethod = paymentMethods.find((pm) => pm.type === 'cash') || paymentMethods[0];
    const initialMethodId = voucher?.payment_method_id
        ? String(voucher.payment_method_id)
        : (defaultMethod ? String(defaultMethod.id) : '');

    const branchTreasuriesInit = treasuries.filter((t) => String(t.branch_id) === initialBranchId);
    const defaultTreasury = branchTreasuriesInit.find((t) => t.is_default) || branchTreasuriesInit[0];

    const { data, setData, transform, post, put, processing, errors } = useForm({
        type: voucher?.type || voucherType,
        date: voucher?.date ? String(voucher.date).slice(0, 10) : new Date().toISOString().slice(0, 10),
        branch_id: initialBranchId,
        fiscal_year_id: voucher?.fiscal_year_id
            ? String(voucher.fiscal_year_id)
            : (fiscalYears[0]?.id ? String(fiscalYears[0].id) : ''),
        payment_method_id: initialMethodId,
        treasury_id: voucher?.treasury_id
            ? String(voucher.treasury_id)
            : (defaultMethod?.type === 'cash' && defaultTreasury ? String(defaultTreasury.id) : ''),
        bank_account_id: voucher?.bank_account_id ? String(voucher.bank_account_id) : '',
        contra_account_id: voucher?.contra_account_id ? String(voucher.contra_account_id) : '',
        contact_id: voucher?.contact_id ? String(voucher.contact_id) : '',
        cost_center_id: voucher?.cost_center_id ? String(voucher.cost_center_id) : '',
        amount: voucher?.amount ? String(Number(voucher.amount)) : '',
        description: voucher?.description || '',
        reference: voucher?.reference || '',
        save_as_draft: false,
    });

    const selectedMethod = useMemo(
        () => paymentMethods.find((pm) => String(pm.id) === String(data.payment_method_id)),
        [paymentMethods, data.payment_method_id]
    );

    const branchTreasuries = useMemo(
        () => treasuries.filter((t) => String(t.branch_id) === String(data.branch_id)),
        [treasuries, data.branch_id]
    );

    const branchBanks = useMemo(
        () => bankAccounts.filter((b) => String(b.branch_id) === String(data.branch_id)),
        [bankAccounts, data.branch_id]
    );

    const selectedBalance = useMemo(() => {
        if (!selectedMethod) return null;
        if (selectedMethod.type === 'cash') {
            return branchTreasuries.find((t) => String(t.id) === String(data.treasury_id))?.balance ?? null;
        }
        if (selectedMethod.type === 'bank') {
            return branchBanks.find((b) => String(b.id) === String(data.bank_account_id))?.balance ?? null;
        }
        return selectedMethod.balance ?? null;
    }, [selectedMethod, branchTreasuries, branchBanks, data.treasury_id, data.bank_account_id]);

    const handleSubmit = (saveAsDraft = false) => {
        if (isEdit && voucher) {
            put(`/general-ledger/vouchers/${voucher.id}`);
        } else {
            transform((current) => ({ ...current, save_as_draft: saveAsDraft }));
            post('/general-ledger/vouchers');
        }
    };

    const formError = errors.error || props?.errors?.error;

    return (
        <AppLayout title={isEdit ? 'تعديل مسودة سند' : isReceipt ? 'إنشاء سند استلام نقدي' : 'إنشاء سند صرف نقدي'}>
            <Head title={isEdit ? 'تعديل مسودة سند' : isReceipt ? 'إنشاء سند استلام نقدي' : 'إنشاء سند صرف نقدي'} />

            <div className="max-w-4xl mx-auto space-y-6">
                <PageHeader
                    title={
                        isEdit
                            ? `تعديل مسودة السند ${voucher?.voucher_number || ''}`
                            : isReceipt
                            ? 'إنشاء سند استلام نقدي'
                            : 'إنشاء سند صرف نقدي'
                    }
                    subtitle={
                        isReceipt
                            ? 'إثبات مقبوضات نقدية أو بنكية وربطها بالحساب المقابل وقيد اليومية'
                            : 'إثبات مدفوعات نقدية أو بنكية مع التحقق من الرصيد المتاح وقيد اليومية'
                    }
                    icon={isReceipt ? ArrowDownLeft : ArrowUpRight}
                    actions={
                        <Link
                            href="/general-ledger/vouchers"
                            className="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold"
                        >
                            العودة لقائمة السندات
                        </Link>
                    }
                />

                {formError && (
                    <div className="flex items-center gap-2 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-bold">
                        <AlertCircle size={18} />
                        <span>{formError}</span>
                    </div>
                )}

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        handleSubmit(false);
                    }}
                    className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-5"
                >
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">رقم السند</label>
                            <input
                                type="text"
                                disabled
                                value={isEdit ? voucher?.voucher_number : 'توليد تلقائي عند الحفظ'}
                                className="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm font-mono font-bold text-slate-600"
                            />
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">
                                تاريخ السند <span className="text-red-500">*</span>
                            </label>
                            <input
                                type="date"
                                required
                                value={data.date}
                                onChange={(e) => setData('date', e.target.value)}
                                className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-800"
                            />
                            {errors.date && <p className="text-sm text-red-600 mt-1">{errors.date}</p>}
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">
                                السنة المالية <span className="text-red-500">*</span>
                            </label>
                            <select
                                value={data.fiscal_year_id}
                                onChange={(e) => setData('fiscal_year_id', e.target.value)}
                                required
                                className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-800"
                            >
                                <option value="">اختر السنة المالية</option>
                                {fiscalYears.map((fy) => (
                                    <option key={fy.id} value={fy.id}>{fy.name}</option>
                                ))}
                            </select>
                            {errors.fiscal_year_id && <p className="text-sm text-red-600 mt-1">{errors.fiscal_year_id}</p>}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">
                                الفرع <span className="text-red-500">*</span>
                            </label>
                            <select
                                value={data.branch_id}
                                onChange={(e) => {
                                    const nextBranch = e.target.value;
                                    const nextT = treasuries.find((t) => String(t.branch_id) === nextBranch && t.is_default)
                                        || treasuries.find((t) => String(t.branch_id) === nextBranch);
                                    const nextB = bankAccounts.find((b) => String(b.branch_id) === nextBranch);
                                    setData((prev) => ({
                                        ...prev,
                                        branch_id: nextBranch,
                                        treasury_id: selectedMethod?.type === 'cash' && nextT ? String(nextT.id) : '',
                                        bank_account_id: selectedMethod?.type === 'bank' && nextB ? String(nextB.id) : '',
                                    }));
                                }}
                                disabled={!canViewAllBranches || isEdit}
                                required
                                className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-800 disabled:bg-slate-100"
                            >
                                <option value="">اختر الفرع</option>
                                {branches.map((b) => (
                                    <option key={b.id} value={b.id}>{b.name}</option>
                                ))}
                            </select>
                            {errors.branch_id && <p className="text-sm text-red-600 mt-1">{errors.branch_id}</p>}
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">
                                طريقة الدفع <span className="text-red-500">*</span>
                            </label>
                            <select
                                value={data.payment_method_id}
                                onChange={(e) => {
                                    const m = paymentMethods.find((pm) => String(pm.id) === e.target.value);
                                    setData((prev) => ({
                                        ...prev,
                                        payment_method_id: e.target.value,
                                        treasury_id: m?.type === 'cash' ? (branchTreasuries[0]?.id ? String(branchTreasuries[0].id) : '') : '',
                                        bank_account_id: m?.type === 'bank' ? (branchBanks[0]?.id ? String(branchBanks[0].id) : '') : '',
                                    }));
                                }}
                                required
                                className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-800"
                            >
                                <option value="">اختر طريقة الدفع</option>
                                {paymentMethods.map((pm) => (
                                    <option key={pm.id} value={pm.id}>{pm.name}</option>
                                ))}
                            </select>
                            {errors.payment_method_id && <p className="text-sm text-red-600 mt-1">{errors.payment_method_id}</p>}
                        </div>

                        {selectedMethod?.type === 'cash' && (
                            <div>
                                <label className="block text-sm font-bold text-slate-700 mb-1.5">
                                    الخزينة <span className="text-red-500">*</span>
                                </label>
                                <select
                                    value={data.treasury_id}
                                    onChange={(e) => setData('treasury_id', e.target.value)}
                                    required
                                    className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-800"
                                >
                                    <option value="">اختر الخزينة</option>
                                    {branchTreasuries.map((t) => (
                                        <option key={t.id} value={t.id}>{t.name}</option>
                                    ))}
                                </select>
                                {errors.treasury_id && <p className="text-sm text-red-600 mt-1">{errors.treasury_id}</p>}
                            </div>
                        )}

                        {selectedMethod?.type === 'bank' && (
                            <div>
                                <label className="block text-sm font-bold text-slate-700 mb-1.5">
                                    الحساب البنكي <span className="text-red-500">*</span>
                                </label>
                                <select
                                    value={data.bank_account_id}
                                    onChange={(e) => setData('bank_account_id', e.target.value)}
                                    required
                                    className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-800"
                                >
                                    <option value="">اختر الحساب البنكي</option>
                                    {branchBanks.map((b) => (
                                        <option key={b.id} value={b.id}>{b.bank_name} ({b.account_number})</option>
                                    ))}
                                </select>
                                {errors.bank_account_id && <p className="text-sm text-red-600 mt-1">{errors.bank_account_id}</p>}
                            </div>
                        )}

                        {selectedMethod?.type === 'network' && (
                            <div>
                                <label className="block text-sm font-bold text-slate-700 mb-1.5">حساب الشبكة</label>
                                <input
                                    type="text"
                                    disabled
                                    value={`مربوط تلقائياً (${selectedMethod.name})`}
                                    className="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-600"
                                />
                            </div>
                        )}
                    </div>

                    {selectedBalance !== null && (
                        <div className="p-3 rounded-xl bg-slate-50 border border-slate-200 text-sm font-bold text-slate-700">
                            الرصيد المتاح حالياً في الحساب المحدد:{' '}
                            <span className="text-[#1E6CB6] tabular-nums">
                                {Number(selectedBalance).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ر.س
                            </span>
                        </div>
                    )}

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">
                                المبلغ (ر.س) <span className="text-red-500">*</span>
                            </label>
                            <input
                                type="number"
                                step="0.0001"
                                min="0.0001"
                                required
                                value={data.amount}
                                onChange={(e) => setData('amount', e.target.value)}
                                placeholder="0.00"
                                className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm font-bold tabular-nums text-slate-900"
                            />
                            {errors.amount && <p className="text-sm text-red-600 mt-1">{errors.amount}</p>}
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">
                                الحساب المقابل <span className="text-red-500">*</span>
                            </label>
                            <select
                                value={data.contra_account_id}
                                onChange={(e) => setData('contra_account_id', e.target.value)}
                                required
                                className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-800"
                            >
                                <option value="">اختر الحساب المقابل</option>
                                {accounts.map((acc) => (
                                    <option key={acc.id} value={acc.id}>
                                        {acc.code} - {acc.name}
                                    </option>
                                ))}
                            </select>
                            {errors.contra_account_id && <p className="text-sm text-red-600 mt-1">{errors.contra_account_id}</p>}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">الجهة (عميل / مورد)</label>
                            <select
                                value={data.contact_id}
                                onChange={(e) => setData('contact_id', e.target.value)}
                                className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-800"
                            >
                                <option value="">بدون جهة محددة</option>
                                {contacts.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name}</option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-slate-700 mb-1.5">المرجع</label>
                            <input
                                type="text"
                                value={data.reference}
                                onChange={(e) => setData('reference', e.target.value)}
                                placeholder="رقم إيصال أو مرجع"
                                className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-800"
                            />
                        </div>

                        {costCenters.length > 0 && (
                            <div>
                                <label className="block text-sm font-bold text-slate-700 mb-1.5">مركز التكلفة</label>
                                <select
                                    value={data.cost_center_id}
                                    onChange={(e) => setData('cost_center_id', e.target.value)}
                                    className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-800"
                                >
                                    <option value="">بدون مركز تكلفة</option>
                                    {costCenters.map((cc) => (
                                        <option key={cc.id} value={cc.id}>{cc.code} - {cc.name}</option>
                                    ))}
                                </select>
                            </div>
                        )}
                    </div>

                    <div>
                        <label className="block text-sm font-bold text-slate-700 mb-1.5">البيان والملاحظات</label>
                        <textarea
                            rows={3}
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            placeholder="تفاصيل العملية..."
                            className="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-800"
                        />
                    </div>

                    <div className="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-slate-200">
                        <Link
                            href="/general-ledger/vouchers"
                            className="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-sm font-bold hover:bg-slate-50"
                        >
                            إلغاء
                        </Link>
                        {!isEdit && (
                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => handleSubmit(true)}
                                className="px-4 py-2 rounded-xl border border-[#1E6CB6] text-[#1E6CB6] hover:bg-blue-50 text-sm font-bold cursor-pointer"
                            >
                                حفظ كمسودة
                            </button>
                        )}
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-[#1E6CB6] hover:bg-[#15528A] text-white text-sm font-bold cursor-pointer disabled:opacity-50"
                        >
                            <Save size={16} />
                            <span>{processing ? 'جاري الحفظ...' : isEdit ? 'حفظ التعديلات' : 'حفظ وترحيل السند'}</span>
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
