import React from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import { Settings2, Plus, Trash2, Save, CheckCircle2, AlertCircle } from 'lucide-react';

export default function StatementBuilder({ statementType = 'income_statement', items = [], accounts = [] }) {
    const { flash = {}, errors: pageErrors = {} } = usePage().props;

    const initialItems = items.length > 0
        ? items.map((it) => ({
            name: it.name,
            item_type: it.item_type,
            account_ids: (it.account_ids || []).map(String),
            formula_json: it.formula_json || [],
        }))
        : [
            { name: 'إيرادات النشاط', item_type: 'accounts', account_ids: [], formula_json: [] },
            { name: 'المصروفات', item_type: 'accounts', account_ids: [], formula_json: [] },
            { name: 'صافي الربح', item_type: 'formula', account_ids: [], formula_json: [{ ref_index: 0, operator: '+' }, { ref_index: 1, operator: '-' }] },
        ];

    const { data, setData, post, processing } = useForm({
        statement_type: statementType,
        items: initialItems,
    });

    const addItem = (type) => {
        setData('items', [
            ...data.items,
            { name: '', item_type: type, account_ids: [], formula_json: [] },
        ]);
    };

    const removeItem = (idx) => {
        setData('items', data.items.filter((_, i) => i !== idx));
    };

    const updateItem = (idx, field, value) => {
        setData('items', data.items.map((it, i) => (i === idx ? { ...it, [field]: value } : it)));
    };

    const toggleAccount = (idx, accId) => {
        const current = data.items[idx].account_ids || [];
        const next = current.includes(accId) ? current.filter((id) => id !== accId) : [...current, accId];
        updateItem(idx, 'account_ids', next);
    };

    const submit = (e) => {
        e.preventDefault();
        post('/accounting/reports/builder', { preserveScroll: true });
    };

    return (
        <AppLayout title="باني القوائم المالية">
            <Head title="باني القوائم المالية" />

            <PageHeader
                title="باني القوائم المالية"
                subtitle="تخصيص بنود قائمة الدخل والمركز المالي وربطها بحسابات الدليل"
                icon={Settings2}
                actions={
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            onClick={() => addItem('accounts')}
                            className="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 cursor-pointer"
                        >
                            <Plus size={14} />
                            <span>بند مرتبط بحسابات</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => addItem('formula')}
                            className="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 cursor-pointer"
                        >
                            <Plus size={14} />
                            <span>بند محسوب</span>
                        </button>
                    </div>
                }
            />

            <AccountingTabs active="reports" />

            {flash?.success && (
                <div className="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-2">
                    <CheckCircle2 size={18} />
                    <span>{flash.success}</span>
                </div>
            )}

            {(pageErrors?.error || Object.keys(pageErrors || {}).length > 0) && (
                <div className="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-semibold flex items-center gap-2">
                    <AlertCircle size={18} />
                    <span>{pageErrors.error || Object.values(pageErrors)[0]}</span>
                </div>
            )}

            <div className="mb-4 flex gap-2">
                <button
                    type="button"
                    onClick={() => router.get('/accounting/reports/builder', { statement_type: 'income_statement' })}
                    className={`px-4 py-2 rounded-xl text-sm font-bold border cursor-pointer ${statementType === 'income_statement' ? 'text-white' : 'bg-white text-slate-700 border-slate-200'}`}
                    style={statementType === 'income_statement' ? { background: 'var(--color-action)' } : undefined}
                >
                    قائمة الدخل
                </button>
                <button
                    type="button"
                    onClick={() => router.get('/accounting/reports/builder', { statement_type: 'balance_sheet' })}
                    className={`px-4 py-2 rounded-xl text-sm font-bold border cursor-pointer ${statementType === 'balance_sheet' ? 'text-white' : 'bg-white text-slate-700 border-slate-200'}`}
                    style={statementType === 'balance_sheet' ? { background: 'var(--color-action)' } : undefined}
                >
                    المركز المالي
                </button>
            </div>

            <form onSubmit={submit} className="space-y-4">
                {data.items.map((item, idx) => (
                    <div key={idx} className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs space-y-3">
                        <div className="flex items-center justify-between gap-3">
                            <div className="flex items-center gap-3 flex-1">
                                <span className="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 font-mono font-bold text-xs flex items-center justify-center">
                                    {idx + 1}
                                </span>
                                <input
                                    type="text"
                                    required
                                    value={item.name}
                                    onChange={(e) => updateItem(idx, 'name', e.target.value)}
                                    placeholder="اسم البند..."
                                    className="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-bold"
                                />
                                <span className="px-2.5 py-1 rounded-lg bg-slate-100 text-xs font-bold text-slate-600">
                                    {item.item_type === 'accounts' ? 'مرتبط بحسابات' : 'معادلة محسوبة'}
                                </span>
                            </div>
                            <button type="button" onClick={() => removeItem(idx)} className="p-2 rounded-lg text-red-600 hover:bg-red-50 cursor-pointer">
                                <Trash2 size={16} />
                            </button>
                        </div>

                        {item.item_type === 'accounts' ? (
                            <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 max-h-40 overflow-y-auto p-2 bg-slate-50 rounded-xl border border-slate-200">
                                {accounts.map((acc) => (
                                    <label key={acc.id} className="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            checked={(item.account_ids || []).includes(String(acc.id))}
                                            onChange={() => toggleAccount(idx, String(acc.id))}
                                            className="rounded border-slate-300"
                                        />
                                        <span className="truncate">{acc.code} - {acc.name_ar || acc.name}</span>
                                    </label>
                                ))}
                            </div>
                        ) : (
                            <div className="space-y-2 p-3 bg-slate-50 rounded-xl border border-slate-200">
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-bold text-slate-700">مكونات المعادلة الحسابية (تجمع/تطرح البنود السابقة):</span>
                                    <button
                                        type="button"
                                        disabled={idx === 0}
                                        onClick={() => {
                                            const currentFormula = Array.isArray(item.formula_json) ? item.formula_json : [];
                                            updateItem(idx, 'formula_json', [
                                                ...currentFormula,
                                                { ref_index: 0, operator: '+' },
                                            ]);
                                        }}
                                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-40 cursor-pointer"
                                    >
                                        <Plus size={12} />
                                        <span>إضافة حد للمعادلة</span>
                                    </button>
                                </div>

                                {idx === 0 ? (
                                    <div className="text-xs text-amber-700">أضف بنداً مرتبطاً بحسابات قبل بند المعادلة للإشارة إليه.</div>
                                ) : (item.formula_json || []).length === 0 ? (
                                    <div className="text-xs text-slate-500">لم تُضف حدود للمعادلة بعد. اضغط «إضافة حد للمعادلة».</div>
                                ) : (
                                    <div className="space-y-2">
                                        {(item.formula_json || []).map((term, tIdx) => (
                                            <div key={tIdx} className="flex items-center gap-2">
                                                <select
                                                    value={term.operator || '+'}
                                                    onChange={(e) => {
                                                        const next = [...(item.formula_json || [])];
                                                        next[tIdx] = { ...next[tIdx], operator: e.target.value };
                                                        updateItem(idx, 'formula_json', next);
                                                    }}
                                                    className="w-20 bg-white border border-slate-300 rounded-lg px-2 py-1.5 text-xs font-mono font-bold"
                                                >
                                                    <option value="+">+ جمع</option>
                                                    <option value="-">- طرح</option>
                                                </select>
                                                <select
                                                    value={term.ref_index ?? 0}
                                                    onChange={(e) => {
                                                        const next = [...(item.formula_json || [])];
                                                        next[tIdx] = { ...next[tIdx], ref_index: Number(e.target.value) };
                                                        updateItem(idx, 'formula_json', next);
                                                    }}
                                                    className="flex-1 bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs font-semibold"
                                                >
                                                    {data.items.slice(0, idx).map((prevItem, prevIdx) => (
                                                        <option key={prevIdx} value={prevIdx}>
                                                            #{prevIdx + 1} — {prevItem.name || 'بند بدون اسم'}
                                                        </option>
                                                    ))}
                                                </select>
                                                <button
                                                    type="button"
                                                    onClick={() => {
                                                        const next = (item.formula_json || []).filter((_, i) => i !== tIdx);
                                                        updateItem(idx, 'formula_json', next);
                                                    }}
                                                    className="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                                                >
                                                    <Trash2 size={14} />
                                                </button>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        )}
                    </div>
                ))}

                <div className="flex justify-end">
                    <button
                        type="submit"
                        disabled={processing}
                        className="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-white text-sm font-bold shadow-2xs cursor-pointer"
                        style={{ background: 'var(--color-action)' }}
                    >
                        <Save size={16} />
                        <span>{processing ? 'جاري الحفظ...' : 'حفظ البنود'}</span>
                    </button>
                </div>
            </form>
        </AppLayout>
    );
}
