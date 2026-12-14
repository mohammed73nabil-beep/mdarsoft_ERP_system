import React, { useMemo } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import { Settings, Save, CheckCircle2, AlertCircle } from 'lucide-react';

export default function AccountingSettingsIndex({ settings = [], accounts = [], can = {} }) {
    const { flash = {}, errors: pageErrors = {} } = usePage().props;

    const { data, setData, post, processing } = useForm({
        settings: settings.map((s) => ({
            key: s.key,
            account_id: s.account_id ? String(s.account_id) : '',
        })),
    });

    const grouped = useMemo(() => {
        const groups = {};
        settings.forEach((s, idx) => {
            if (!groups[s.group]) groups[s.group] = [];
            groups[s.group].push({ ...s, idx });
        });
        return groups;
    }, [settings]);

    const updateAccount = (idx, accountId) => {
        const next = data.settings.map((item, i) =>
            i === idx ? { ...item, account_id: accountId } : item
        );
        setData('settings', next);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/accounting/settings', { preserveScroll: true });
    };

    return (
        <AppLayout title="إعدادات التوجيه المحاسبي">
            <Head title="إعدادات التوجيه المحاسبي" />

            <PageHeader
                title="إعدادات التوجيه المحاسبي"
                subtitle="ربط الحسابات الافتراضية للعمليات التشغيلية (المبيعات، المشتريات، المخزون، النقدية)"
                icon={Settings}
            />

            <AccountingTabs active="settings" />

            {flash?.success && (
                <div className="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-2">
                    <CheckCircle2 size={18} className="text-emerald-600 shrink-0" />
                    <span>{flash.success}</span>
                </div>
            )}

            {(pageErrors?.error || Object.keys(pageErrors || {}).length > 0) && (
                <div className="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-semibold flex items-center gap-2">
                    <AlertCircle size={18} className="text-red-600 shrink-0" />
                    <span>{pageErrors.error || Object.values(pageErrors)[0]}</span>
                </div>
            )}

            <form onSubmit={handleSubmit} className="space-y-5">
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    {Object.entries(grouped).map(([groupName, items]) => (
                        <div key={groupName} className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
                            <h2 className="text-base font-black text-slate-800 border-b border-slate-100 pb-2">
                                {groupName}
                            </h2>
                            <div className="space-y-3">
                                {items.map((item) => (
                                    <div key={item.key}>
                                        <label className="block text-xs font-bold text-slate-700 mb-1">
                                            {item.label}
                                            {item.default_code && (
                                                <span className="text-slate-400 font-mono mr-1">({item.default_code})</span>
                                            )}
                                        </label>
                                        <select
                                            disabled={!can.edit}
                                            value={data.settings[item.idx]?.account_id || ''}
                                            onChange={(e) => updateAccount(item.idx, e.target.value)}
                                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none disabled:bg-slate-100"
                                        >
                                            <option value="">يرجى الاختيار</option>
                                            {accounts.map((acc) => (
                                                <option key={acc.id} value={String(acc.id)}>
                                                    {acc.code} - {acc.name_ar || acc.name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                ))}
                            </div>
                        </div>
                    ))}
                </div>

                {can.edit && (
                    <div className="flex justify-end">
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-white text-sm font-bold shadow-2xs disabled:opacity-50 cursor-pointer"
                            style={{ background: 'var(--color-action)' }}
                        >
                            <Save size={16} />
                            <span>{processing ? 'جاري الحفظ...' : 'حفظ الإعدادات'}</span>
                        </button>
                    </div>
                )}
            </form>
        </AppLayout>
    );
}
