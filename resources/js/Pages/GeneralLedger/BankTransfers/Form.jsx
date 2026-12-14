import React, { useMemo, useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import {
    ArrowLeftRight,
    ArrowDownLeft,
    ArrowUpRight,
    Save,
    FileEdit,
    ArrowRight,
    AlertCircle,
} from 'lucide-react';

function formatBalance(val) {
    return Number(val || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

const TITLES = {
    transfer: 'تحويل بنكي',
    deposit: 'إيداع بنكي في البنك',
    withdrawal: 'سحب بنكي من البنك',
};

export default function BankTransferForm({
    mode = 'create',
    type = 'transfer',
    transfer = null,
    treasuries = [],
    bankAccounts = [],
    branches = [],
    fiscalYears = [],
    costCenters = [],
    defaultBranchId = null,
    defaultFiscalYearId = null,
    can = {},
}) {
    const isEdit = mode === 'edit' && !!transfer;
    const { errors: pageErrors } = usePage().props;

    const initialFromKind = transfer
        ? transfer.from_treasury_id
            ? 'treasury'
            : 'bank'
        : type === 'withdrawal'
        ? 'bank'
        : 'treasury';

    const initialToKind = transfer
        ? transfer.to_treasury_id
            ? 'treasury'
            : 'bank'
        : type === 'deposit'
        ? 'bank'
        : type === 'withdrawal'
        ? 'treasury'
        : 'bank';

    const [fromKind, setFromKind] = useState(initialFromKind);
    const [toKind, setToKind] = useState(initialToKind);

    const { data, setData, transform, post, put, processing, errors } = useForm({
        type: transfer?.type || type,
        date: transfer?.date ? String(transfer.date).slice(0, 10) : new Date().toISOString().slice(0, 10),
        fiscal_year_id: transfer?.fiscal_year_id || defaultFiscalYearId || '',
        branch_id: transfer?.branch_id || defaultBranchId || '',
        from_treasury_id: transfer?.from_treasury_id || '',
        from_bank_account_id: transfer?.from_bank_account_id || '',
        to_treasury_id: transfer?.to_treasury_id || '',
        to_bank_account_id: transfer?.to_bank_account_id || '',
        amount: transfer?.amount ? String(transfer.amount) : '',
        fees: '0',
        cost_center_id: transfer?.cost_center_id || '',
        reference: transfer?.reference || '',
        notes: transfer?.notes || '',
        save_as_draft: false,
    });

    const activeBranchId = Number(data.branch_id || 0);

    const branchTreasuries = useMemo(
        () => treasuries.filter((t) => !activeBranchId || Number(t.branch_id) === activeBranchId),
        [treasuries, activeBranchId]
    );

    const branchBanks = useMemo(
        () => bankAccounts.filter((b) => !activeBranchId || Number(b.branch_id) === activeBranchId),
        [bankAccounts, activeBranchId]
    );

    const effectiveFromKind =
        data.type === 'deposit' ? 'treasury' : data.type === 'withdrawal' ? 'bank' : fromKind;
    const effectiveToKind =
        data.type === 'deposit' ? 'bank' : data.type === 'withdrawal' ? 'treasury' : toKind;

    const handleBranchChange = (newBranchId) => {
        setData((prev) => ({
            ...prev,
            branch_id: newBranchId,
            from_treasury_id: '',
            from_bank_account_id: '',
            to_treasury_id: '',
            to_bank_account_id: '',
        }));
    };

    const handleFromKindChange = (kind) => {
        setFromKind(kind);
        setData((prev) => ({
            ...prev,
            from_treasury_id: '',
            from_bank_account_id: '',
        }));
    };

    const handleToKindChange = (kind) => {
        setToKind(kind);
        setData((prev) => ({
            ...prev,
            to_treasury_id: '',
            to_bank_account_id: '',
        }));
    };

    const handleSubmit = (saveAsDraft = false) => {
        if (isEdit && transfer) {
            put(`/general-ledger/bank-transfers/${transfer.id}`);
        } else {
            transform((current) => ({ ...current, save_as_draft: saveAsDraft }));
            post('/general-ledger/bank-transfers');
        }
    };

    const HeaderIcon =
        data.type === 'deposit' ? ArrowDownLeft : data.type === 'withdrawal' ? ArrowUpRight : ArrowLeftRight;

    const topError = errors?.error || pageErrors?.error;

    return (
        <AppLayout title={isEdit ? `تعديل مسودة ${transfer.transfer_number}` : `إنشاء ${TITLES[data.type] || 'تحويل بنكي'}`}>
            <Head title={isEdit ? `تعديل ${transfer.transfer_number}` : `إنشاء ${TITLES[data.type] || 'تحويل بنكي'}`} />

            <div className="space-y-6 text-sm max-w-4xl mx-auto">
                <PageHeader
                    title={isEdit ? `تعديل مسودة ${transfer.transfer_number}` : `إنشاء ${TITLES[data.type] || 'تحويل بنكي'}`}
                    subtitle="توثيق الحركة المالية بين الخزائن والحسابات البنكية النشطة لنفس الفرع"
                    icon={HeaderIcon}
                    actions={
                        <Link
                            href="/general-ledger/bank-transfers"
                            className="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold hover:bg-slate-50"
                        >
                            <ArrowRight size={16} />
                            العودة للقائمة
                        </Link>
                    }
                />

                {topError && (
                    <div className="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-red-800 font-semibold flex items-center gap-2">
                        <AlertCircle size={18} />
                        <span>{topError}</span>
                    </div>
                )}

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        handleSubmit(false);
                    }}
                    className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-6"
                >
                    {/* البيانات الأساسية */}
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">التاريخ *</label>
                            <input
                                type="date"
                                value={data.date}
                                onChange={(e) => setData('date', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                required
                            />
                            {errors.date && <p className="text-red-600 text-sm mt-1">{errors.date}</p>}
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">الفرع *</label>
                            <select
                                value={data.branch_id}
                                onChange={(e) => handleBranchChange(e.target.value)}
                                disabled={isEdit || !can.view_all_branches}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100"
                                required
                            >
                                <option value="">اختر الفرع</option>
                                {branches.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {b.name}
                                    </option>
                                ))}
                            </select>
                            {errors.branch_id && <p className="text-red-600 text-sm mt-1">{errors.branch_id}</p>}
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">السنة المالية *</label>
                            <select
                                value={data.fiscal_year_id}
                                onChange={(e) => setData('fiscal_year_id', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                required
                            >
                                <option value="">اختر السنة المالية</option>
                                {fiscalYears.map((fy) => (
                                    <option key={fy.id} value={fy.id}>
                                        {fy.name}
                                    </option>
                                ))}
                            </select>
                            {errors.fiscal_year_id && <p className="text-red-600 text-sm mt-1">{errors.fiscal_year_id}</p>}
                        </div>
                    </div>

                    {/* الأطراف: المصدر والمستلم */}
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        {/* الطرف المصدر */}
                        <div className="space-y-3">
                            <div className="flex items-center justify-between">
                                <h3 className="font-black text-slate-800">الطرف المصدر (الدائن) *</h3>
                                {data.type === 'transfer' && (
                                    <div className="flex rounded-lg border border-slate-300 overflow-hidden bg-white">
                                        <button
                                            type="button"
                                            onClick={() => handleFromKindChange('treasury')}
                                            className={`px-3 py-1 text-sm font-bold ${
                                                effectiveFromKind === 'treasury'
                                                    ? 'bg-[#1E6CB6] text-white'
                                                    : 'text-slate-600'
                                            }`}
                                        >
                                            خزينة
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => handleFromKindChange('bank')}
                                            className={`px-3 py-1 text-sm font-bold ${
                                                effectiveFromKind === 'bank'
                                                    ? 'bg-[#1E6CB6] text-white'
                                                    : 'text-slate-600'
                                            }`}
                                        >
                                            بنك
                                        </button>
                                    </div>
                                )}
                            </div>

                            {effectiveFromKind === 'treasury' ? (
                                <select
                                    value={data.from_treasury_id}
                                    onChange={(e) => {
                                        setData((prev) => ({
                                            ...prev,
                                            from_treasury_id: e.target.value,
                                            from_bank_account_id: '',
                                        }));
                                    }}
                                    className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white"
                                    required
                                >
                                    <option value="">اختر الخزينة المصدر...</option>
                                    {branchTreasuries.map((t) => (
                                        <option key={t.id} value={t.id}>
                                            {t.name} — الرصيد: {formatBalance(t.balance)} ر.س ({t.account_label})
                                        </option>
                                    ))}
                                </select>
                            ) : (
                                <select
                                    value={data.from_bank_account_id}
                                    onChange={(e) => {
                                        setData((prev) => ({
                                            ...prev,
                                            from_bank_account_id: e.target.value,
                                            from_treasury_id: '',
                                        }));
                                    }}
                                    className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white"
                                    required
                                >
                                    <option value="">اختر الحساب البنكي المصدر...</option>
                                    {branchBanks.map((b) => (
                                        <option key={b.id} value={b.id}>
                                            {b.bank_name} ({b.account_number}) — الرصيد: {formatBalance(b.balance)} ر.س
                                        </option>
                                    ))}
                                </select>
                            )}
                            {(errors.from_treasury_id || errors.from_bank_account_id) && (
                                <p className="text-red-600 text-sm">
                                    {errors.from_treasury_id || errors.from_bank_account_id}
                                </p>
                            )}
                        </div>

                        {/* الطرف المستلم */}
                        <div className="space-y-3">
                            <div className="flex items-center justify-between">
                                <h3 className="font-black text-slate-800">الطرف المستلم (المدين) *</h3>
                                {data.type === 'transfer' && (
                                    <div className="flex rounded-lg border border-slate-300 overflow-hidden bg-white">
                                        <button
                                            type="button"
                                            onClick={() => handleToKindChange('treasury')}
                                            className={`px-3 py-1 text-sm font-bold ${
                                                effectiveToKind === 'treasury'
                                                    ? 'bg-[#1E6CB6] text-white'
                                                    : 'text-slate-600'
                                            }`}
                                        >
                                            خزينة
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => handleToKindChange('bank')}
                                            className={`px-3 py-1 text-sm font-bold ${
                                                effectiveToKind === 'bank'
                                                    ? 'bg-[#1E6CB6] text-white'
                                                    : 'text-slate-600'
                                            }`}
                                        >
                                            بنك
                                        </button>
                                    </div>
                                )}
                            </div>

                            {effectiveToKind === 'treasury' ? (
                                <select
                                    value={data.to_treasury_id}
                                    onChange={(e) => {
                                        setData((prev) => ({
                                            ...prev,
                                            to_treasury_id: e.target.value,
                                            to_bank_account_id: '',
                                        }));
                                    }}
                                    className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white"
                                    required
                                >
                                    <option value="">اختر الخزينة المستلمة...</option>
                                    {branchTreasuries.map((t) => (
                                        <option key={t.id} value={t.id}>
                                            {t.name} ({t.account_label})
                                        </option>
                                    ))}
                                </select>
                            ) : (
                                <select
                                    value={data.to_bank_account_id}
                                    onChange={(e) => {
                                        setData((prev) => ({
                                            ...prev,
                                            to_bank_account_id: e.target.value,
                                            to_treasury_id: '',
                                        }));
                                    }}
                                    className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white"
                                    required
                                >
                                    <option value="">اختر الحساب البنكي المستلم...</option>
                                    {branchBanks.map((b) => (
                                        <option key={b.id} value={b.id}>
                                            {b.bank_name} ({b.account_number}) ({b.account_label})
                                        </option>
                                    ))}
                                </select>
                            )}
                            {(errors.to_treasury_id || errors.to_bank_account_id) && (
                                <p className="text-red-600 text-sm">
                                    {errors.to_treasury_id || errors.to_bank_account_id}
                                </p>
                            )}
                        </div>
                    </div>

                    {/* المبلغ والتفاصيل */}
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">المبلغ (ر.س) *</label>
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
                            {errors.amount && <p className="text-red-600 text-sm mt-1">{errors.amount}</p>}
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">مركز التكلفة (اختياري)</label>
                            <select
                                value={data.cost_center_id}
                                onChange={(e) => setData('cost_center_id', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">لا أحد</option>
                                {costCenters.map((cc) => (
                                    <option key={cc.id} value={cc.id}>
                                        {cc.code} - {cc.name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">المرجع (اختياري)</label>
                            <input
                                type="text"
                                value={data.reference}
                                onChange={(e) => setData('reference', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                placeholder="رقم إيصال بنكي أو مرجع..."
                            />
                        </div>
                    </div>

                    <div>
                        <label className="block font-bold text-slate-700 mb-1">ملاحظات / البيان</label>
                        <textarea
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                            rows={3}
                            className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            placeholder="بيان العملية..."
                        />
                    </div>

                    <div className="flex flex-wrap items-center justify-end gap-3 pt-2 border-t border-slate-200">
                        {!isEdit && (
                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => handleSubmit(true)}
                                className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold hover:bg-slate-50 disabled:opacity-50"
                            >
                                <FileEdit size={16} />
                                حفظ كمسودة
                            </button>
                        )}
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-[#1E6CB6] text-white font-bold hover:bg-[#175795] disabled:opacity-50"
                        >
                            <Save size={16} />
                            {isEdit ? 'حفظ تعديلات المسودة' : 'حفظ وترحيل القيد'}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
