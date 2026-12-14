import React, { useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import ModalShell from '@/Components/Sales/ModalShell';
import { Activity, Search, Settings, CheckCircle2, AlertCircle, X } from 'lucide-react';

function formatAmount(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

const STATUS_LABELS = {
    pending: 'معلق',
    deposited: 'حافظة بنك',
};

export default function ChecksTransactions({
    checks = { data: [] },
    counts = {},
    treasuries = [],
    bankAccounts = [],
    accounts = [],
    contacts = [],
    filters = {},
    can = {},
}) {
    const { flash, errors: pageErrors } = usePage().props;
    const [search, setSearch] = useState(filters.search || '');
    const [type, setType] = useState(filters.type || '');
    const [selectedCheck, setSelectedCheck] = useState(null);
    const [collectChannel, setCollectChannel] = useState('treasury');

    const { data, setData, post, processing, reset, errors } = useForm({
        action: '',
        date: new Date().toISOString().slice(0, 10),
        treasury_id: '',
        bank_account_id: '',
        target_account_id: '',
        contact_id: '',
        notes: '',
    });

    const applyFilter = (e) => {
        e.preventDefault();
        router.get('/general-ledger/checks/transactions', { search, type }, { preserveState: true, replace: true });
    };

    const openActionModal = (check) => {
        setSelectedCheck(check);
        setCollectChannel(check.type === 'issued' ? 'bank' : 'treasury');
        reset();
        setData({
            action: '',
            date: new Date().toISOString().slice(0, 10),
            treasury_id: '',
            bank_account_id: '',
            target_account_id: '',
            contact_id: '',
            notes: '',
        });
    };

    const submitAction = (e) => {
        e.preventDefault();
        if (!selectedCheck) return;
        post(`/general-ledger/checks/${selectedCheck.id}/actions`, {
            preserveScroll: true,
            onSuccess: () => setSelectedCheck(null),
        });
    };

    const branchTreasuries = selectedCheck
        ? treasuries.filter((t) => Number(t.branch_id) === Number(selectedCheck.branch_id))
        : treasuries;
    const branchBanks = selectedCheck
        ? bankAccounts.filter((b) => Number(b.branch_id) === Number(selectedCheck.branch_id))
        : bankAccounts;

    return (
        <AppLayout title="حركة الشيكات">
            <Head title="حركة الشيكات" />

            <div className="space-y-6 text-sm">
                <PageHeader
                    title="حركة الشيكات"
                    subtitle="إدارة حركات الشيكات النشطة وتسجيل القيود المحاسبية"
                    icon={Activity}
                    actions={
                        <div className="flex items-center gap-2">
                            <span className="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 font-bold border border-emerald-200">
                                شيكات واردة: {counts.received ?? 0}
                            </span>
                            <span className="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-700 font-bold border border-amber-200">
                                شيكات صادرة: {counts.issued ?? 0}
                            </span>
                            <Link
                                href="/general-ledger/checks/transactions-report"
                                className="px-4 py-2 rounded-xl bg-purple-600 text-white font-bold hover:bg-purple-700"
                            >
                                تقرير حركات الشيكات
                            </Link>
                        </div>
                    }
                />

                {flash?.success && (
                    <div className="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 font-semibold flex items-center gap-2">
                        <CheckCircle2 size={18} />
                        <span>{flash.success}</span>
                    </div>
                )}
                {(errors?.error || pageErrors?.error) && (
                    <div className="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-red-800 font-semibold flex items-center gap-2">
                        <AlertCircle size={18} />
                        <span>{errors?.error || pageErrors?.error}</span>
                    </div>
                )}

                <form onSubmit={applyFilter} className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-wrap items-end gap-3">
                    <div className="flex-1 min-w-[200px]">
                        <label className="block font-bold text-slate-700 mb-1">بحث برقم الشيك</label>
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            placeholder="رقم الشيك..."
                        />
                    </div>
                    <div className="w-48">
                        <label className="block font-bold text-slate-700 mb-1">نوع الشيك</label>
                        <select
                            value={type}
                            onChange={(e) => setType(e.target.value)}
                            className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                        >
                            <option value="">الكل</option>
                            <option value="received">وارد</option>
                            <option value="issued">صادر</option>
                        </select>
                    </div>
                    <button
                        type="submit"
                        className="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-[#1E6CB6] text-white font-bold"
                    >
                        <Search size={16} />
                        عرض
                    </button>
                </form>

                <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse">
                            <thead className="bg-slate-50 border-b border-slate-200 text-slate-600">
                                <tr>
                                    <th className="py-3 px-4 font-bold">#</th>
                                    <th className="py-3 px-4 font-bold">نوع الشيك</th>
                                    <th className="py-3 px-4 font-bold">تاريخ التحرير</th>
                                    <th className="py-3 px-4 font-bold">العميل / المورد</th>
                                    <th className="py-3 px-4 font-bold">رقم الشيك</th>
                                    <th className="py-3 px-4 font-bold">قيمة الشيك</th>
                                    <th className="py-3 px-4 font-bold">تاريخ الاستحقاق</th>
                                    <th className="py-3 px-4 font-bold">الحالة</th>
                                    <th className="py-3 px-4 font-bold">ملاحظات</th>
                                    <th className="py-3 px-4 font-bold">إجراء</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {checks.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={10} className="py-10 text-center text-slate-500 font-semibold">
                                            لا توجد شيكات نشطة قيد المعالجة حالياً.
                                        </td>
                                    </tr>
                                ) : (
                                    checks.data.map((row, idx) => (
                                        <tr key={row.id} className="hover:bg-slate-50/70">
                                            <td className="py-3 px-4 tabular-nums">{(checks.from || 1) + idx}</td>
                                            <td className="py-3 px-4 font-bold">
                                                <span className={row.type === 'received' ? 'text-emerald-700' : 'text-amber-700'}>
                                                    {row.type === 'received' ? 'وارد' : 'صادر'}
                                                </span>
                                            </td>
                                            <td className="py-3 px-4 tabular-nums">{String(row.date).slice(0, 10)}</td>
                                            <td className="py-3 px-4 font-semibold">
                                                {row.contact?.name || row.contra_account?.name_ar || '—'}
                                            </td>
                                            <td className="py-3 px-4 font-bold tabular-nums">
                                                <Link href={`/general-ledger/checks/${row.id}`} className="text-[#1E6CB6]">
                                                    {row.check_number}
                                                </Link>
                                            </td>
                                            <td className="py-3 px-4 font-black tabular-nums">{formatAmount(row.amount)}</td>
                                            <td className="py-3 px-4 tabular-nums">{row.due_date ? String(row.due_date).slice(0, 10) : '—'}</td>
                                            <td className="py-3 px-4 font-bold">{STATUS_LABELS[row.status] || row.status}</td>
                                            <td className="py-3 px-4">{row.notes || '—'}</td>
                                            <td className="py-3 px-4">
                                                {can.execute && (
                                                    <button
                                                        type="button"
                                                        onClick={() => openActionModal(row)}
                                                        className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#1E6CB6] text-white font-bold hover:bg-[#175795]"
                                                    >
                                                        <Settings size={14} />
                                                        إجراء
                                                    </button>
                                                )}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {selectedCheck && (
                <ModalShell
                    isOpen={!!selectedCheck}
                    onClose={() => setSelectedCheck(null)}
                    title={`تنفيذ إجراء على الشيك رقم ${selectedCheck.check_number}`}
                >
                    <form onSubmit={submitAction} className="space-y-4 text-sm">
                        <div className="p-3 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-2 gap-2">
                            <p><span className="font-bold">النوع:</span> {selectedCheck.type === 'received' ? 'وارد' : 'صادر'}</p>
                            <p><span className="font-bold">القيمة:</span> {formatAmount(selectedCheck.amount)}</p>
                            <p><span className="font-bold">الجهة:</span> {selectedCheck.contact?.name || selectedCheck.contra_account?.name_ar || '—'}</p>
                            <p><span className="font-bold">الاستحقاق:</span> {selectedCheck.due_date ? String(selectedCheck.due_date).slice(0, 10) : '—'}</p>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">الإجراء *</label>
                            <select
                                value={data.action}
                                onChange={(e) => setData('action', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                required
                            >
                                <option value="">اختر الإجراء</option>
                                {selectedCheck.type === 'received' && selectedCheck.status === 'pending' && (
                                    <option value="deposit">حافظة بنك (إيداع برسم التحصيل)</option>
                                )}
                                <option value="collect">
                                    {selectedCheck.type === 'received' ? 'تحصيل الشيك (نقدي / بنكي)' : 'صرف الشيك (بنكي / نقدي)'}
                                </option>
                                {selectedCheck.type === 'received' && selectedCheck.status === 'pending' && (
                                    <option value="endorse">تظهير الشيك</option>
                                )}
                                <option value="bounce">ارتداد / رفض الشيك</option>
                                {can.cancel && <option value="cancel">إلغاء الشيك</option>}
                            </select>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">تاريخ الحركة *</label>
                            <input
                                type="date"
                                value={data.date}
                                onChange={(e) => setData('date', e.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                required
                            />
                        </div>

                        {data.action === 'deposit' && (
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">الحساب البنكي (حافظة التحصيل) *</label>
                                <select
                                    value={data.bank_account_id}
                                    onChange={(e) => setData('bank_account_id', e.target.value)}
                                    className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                    required
                                >
                                    <option value="">اختر الحساب البنكي...</option>
                                    {branchBanks.map((b) => (
                                        <option key={b.id} value={b.id}>{b.bank_name} ({b.account_number})</option>
                                    ))}
                                </select>
                            </div>
                        )}

                        {data.action === 'collect' && (
                            <div className="space-y-3">
                                <div className="flex gap-2">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setCollectChannel('treasury');
                                            setData((prev) => ({ ...prev, bank_account_id: '' }));
                                        }}
                                        className={`px-3 py-1.5 rounded-lg font-bold border ${
                                            collectChannel === 'treasury' ? 'bg-[#1E6CB6] text-white border-[#1E6CB6]' : 'bg-white text-slate-700 border-slate-300'
                                        }`}
                                    >
                                        نقدي (خزينة)
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setCollectChannel('bank');
                                            setData((prev) => ({ ...prev, treasury_id: '' }));
                                        }}
                                        className={`px-3 py-1.5 rounded-lg font-bold border ${
                                            collectChannel === 'bank' ? 'bg-[#1E6CB6] text-white border-[#1E6CB6]' : 'bg-white text-slate-700 border-slate-300'
                                        }`}
                                    >
                                        بنكي (حساب بنكي)
                                    </button>
                                </div>

                                {collectChannel === 'treasury' ? (
                                    <select
                                        value={data.treasury_id}
                                        onChange={(e) => setData((prev) => ({ ...prev, treasury_id: e.target.value, bank_account_id: '' }))}
                                        className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                        required
                                    >
                                        <option value="">اختر الخزينة...</option>
                                        {branchTreasuries.map((t) => (
                                            <option key={t.id} value={t.id}>{t.name}</option>
                                        ))}
                                    </select>
                                ) : (
                                    <select
                                        value={data.bank_account_id}
                                        onChange={(e) => setData((prev) => ({ ...prev, bank_account_id: e.target.value, treasury_id: '' }))}
                                        className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                        required
                                    >
                                        <option value="">اختر الحساب البنكي...</option>
                                        {branchBanks.map((b) => (
                                            <option key={b.id} value={b.id}>{b.bank_name} ({b.account_number})</option>
                                        ))}
                                    </select>
                                )}
                            </div>
                        )}

                        {data.action === 'endorse' && (
                            <div className="space-y-3">
                                <div>
                                    <label className="block font-bold text-slate-700 mb-1">الحساب المستفيد للتظهير *</label>
                                    <select
                                        value={data.target_account_id}
                                        onChange={(e) => setData('target_account_id', e.target.value)}
                                        className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                        required
                                    >
                                        <option value="">اختر الحساب...</option>
                                        {accounts.map((a) => (
                                            <option key={a.id} value={a.id}>{a.code} - {a.name_ar || a.name}</option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <label className="block font-bold text-slate-700 mb-1">المورد / الجهة (اختياري)</label>
                                    <select
                                        value={data.contact_id}
                                        onChange={(e) => setData('contact_id', e.target.value)}
                                        className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                    >
                                        <option value="">لا أحد</option>
                                        {contacts.map((c) => (
                                            <option key={c.id} value={c.id}>{c.name}</option>
                                        ))}
                                    </select>
                                </div>
                            </div>
                        )}

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">ملاحظات</label>
                            <textarea
                                value={data.notes}
                                onChange={(e) => setData('notes', e.target.value)}
                                rows={2}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            />
                        </div>

                        <div className="flex justify-end gap-2 pt-2">
                            <button
                                type="button"
                                onClick={() => setSelectedCheck(null)}
                                className="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-700"
                            >
                                إلغاء
                            </button>
                            <button
                                type="submit"
                                disabled={processing}
                                className="px-5 py-2 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700 disabled:opacity-50"
                            >
                                حفظ الإجراء
                            </button>
                        </div>
                    </form>
                </ModalShell>
            )}
        </AppLayout>
    );
}
