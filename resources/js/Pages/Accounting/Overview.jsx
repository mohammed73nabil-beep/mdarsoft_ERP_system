import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import {
    Landmark,
    Scale,
    Wallet,
    TrendingUp,
    TrendingDown,
    PieChart,
    Plus,
    FolderTree,
    BookOpenCheck,
    Eye,
    FileCheck2,
    FileClock,
    RotateCcw,
} from 'lucide-react';

function formatAmount(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

const STATUS_MAP = {
    posted: { label: 'مرحّل', bg: 'var(--color-badge-paid-bg)', text: 'var(--color-badge-paid-text)', border: 'var(--color-badge-paid-border)' },
    draft: { label: 'مسودة', bg: 'var(--color-badge-partial-bg)', text: 'var(--color-badge-partial-text)', border: 'var(--color-badge-partial-border)' },
    reversed: { label: 'معكوس', bg: 'var(--color-badge-draft-bg)', text: 'var(--color-badge-draft-text)', border: 'var(--color-badge-draft-border)' },
};

export default function AccountingOverview({
    metrics = {},
    categoryBreakdown = [],
    recentEntries = [],
    branches = [],
    filters = {},
    can = {},
}) {
    const maxAbsCategory = Math.max(
        1,
        ...categoryBreakdown.map((c) => Math.abs(Number(c.amount || 0)))
    );

    const handleBranchChange = (branchId) => {
        router.get(
            '/accounting',
            { branch_id: branchId || undefined },
            { preserveState: true, preserveScroll: true }
        );
    };

    const kpis = [
        { label: 'إجمالي الأصول', value: metrics.assets, icon: Landmark, accent: 'text-blue-700', bg: 'bg-blue-50 border-blue-200' },
        { label: 'إجمالي الالتزامات', value: metrics.liabilities, icon: Scale, accent: 'text-orange-700', bg: 'bg-orange-50 border-orange-200' },
        { label: 'حقوق الملكية', value: metrics.equity, icon: Wallet, accent: 'text-violet-700', bg: 'bg-violet-50 border-violet-200' },
        { label: 'إجمالي الإيرادات', value: metrics.revenue, icon: TrendingUp, accent: 'text-emerald-700', bg: 'bg-emerald-50 border-emerald-200' },
        { label: 'إجمالي المصروفات', value: metrics.expense, icon: TrendingDown, accent: 'text-red-700', bg: 'bg-red-50 border-red-200' },
        { label: 'صافي النتيجة', value: metrics.net_profit, icon: PieChart, accent: Number(metrics.net_profit || 0) >= 0 ? 'text-emerald-700' : 'text-red-700', bg: 'bg-slate-50 border-slate-200' },
    ];

    return (
        <AppLayout title="نظرة عامة على المحاسبة">
            <Head title="نظرة عامة على المحاسبة" />

            <PageHeader
                title="نظرة عامة على المحاسبة"
                subtitle="ملخص المركز المالي وحركة الحسابات والقيود اليومية من واقع دفتر الأستاذ العام"
                icon={PieChart}
                actions={
                    <div className="flex items-center gap-2 flex-wrap">
                        {can.view_all_branches && branches.length > 0 && (
                            <select
                                value={filters?.branch_id || ''}
                                onChange={(e) => handleBranchChange(e.target.value)}
                                className="px-3 py-2 rounded-xl border border-slate-300 bg-white text-sm font-bold text-slate-700"
                            >
                                <option value="">كل الفروع</option>
                                {branches.map((b) => (
                                    <option key={b.id} value={String(b.id)}>
                                        {b.name}
                                    </option>
                                ))}
                            </select>
                        )}
                        {can.create_journal && (
                            <Link
                                href="/accounting/journals/create"
                                className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-white text-sm font-bold shadow-2xs transition"
                                style={{ background: 'var(--color-action)' }}
                            >
                                <Plus size={16} />
                                <span>إضافة قيد يومية</span>
                            </Link>
                        )}
                    </div>
                }
            />

            <AccountingTabs active="overview" />

            {/* المؤشرات المالية الرئيسية */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-5">
                {kpis.map((item) => {
                    const Icon = item.icon;
                    return (
                        <div key={item.label} className={`rounded-2xl border p-4 bg-white border-slate-200/90 shadow-2xs flex items-center justify-between`}>
                            <div>
                                <p className="text-sm font-bold text-slate-500 mb-1">{item.label}</p>
                                <p className={`text-xl font-black font-mono tabular-nums ${item.accent}`}>
                                    {formatAmount(item.value)}
                                </p>
                            </div>
                            <div className={`w-11 h-11 rounded-xl border flex items-center justify-center ${item.bg} ${item.accent}`}>
                                <Icon size={20} />
                            </div>
                        </div>
                    );
                })}
            </div>

            {/* إحصائيات الحسابات والقيود */}
            <div className="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
                <div className="bg-white rounded-2xl border border-slate-200/90 p-3.5 flex items-center gap-3">
                    <FolderTree size={18} className="text-blue-600 shrink-0" />
                    <div>
                        <p className="text-xs font-bold text-slate-500">الحسابات النشطة</p>
                        <p className="text-base font-black text-slate-800 font-mono">
                            {metrics.active_accounts ?? 0} / {metrics.total_accounts ?? 0}
                        </p>
                    </div>
                </div>
                <div className="bg-white rounded-2xl border border-slate-200/90 p-3.5 flex items-center gap-3">
                    <FileCheck2 size={18} className="text-emerald-600 shrink-0" />
                    <div>
                        <p className="text-xs font-bold text-slate-500">القيود المرحّلة</p>
                        <p className="text-base font-black text-emerald-700 font-mono">{metrics.posted_entries ?? 0}</p>
                    </div>
                </div>
                <div className="bg-white rounded-2xl border border-slate-200/90 p-3.5 flex items-center gap-3">
                    <FileClock size={18} className="text-amber-600 shrink-0" />
                    <div>
                        <p className="text-xs font-bold text-slate-500">المسودات</p>
                        <p className="text-base font-black text-amber-700 font-mono">{metrics.draft_entries ?? 0}</p>
                    </div>
                </div>
                <div className="bg-white rounded-2xl border border-slate-200/90 p-3.5 flex items-center gap-3">
                    <RotateCcw size={18} className="text-slate-600 shrink-0" />
                    <div>
                        <p className="text-xs font-bold text-slate-500">القيود المعكوسة</p>
                        <p className="text-base font-black text-slate-700 font-mono">{metrics.reversed_entries ?? 0}</p>
                    </div>
                </div>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
                {/* توزيع الفئات المحاسبية الخمس */}
                <div className="lg:col-span-5 bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs">
                    <div className="flex items-center justify-between mb-4">
                        <h2 className="text-base font-black text-slate-800">توزيع الحسابات حسب النوع</h2>
                        {can.view_accounts && (
                            <Link href="/accounts" className="text-sm font-bold text-[#1E6CB6] hover:underline">
                                عرض الدليل
                            </Link>
                        )}
                    </div>
                    {(() => {
                        const totalAbs = categoryBreakdown.reduce((s, c) => s + Math.abs(Number(c.amount || 0)), 0);
                        let offset = 0;
                        return totalAbs > 0 ? (
                            <div className="flex items-center justify-center mb-5">
                                <svg viewBox="0 0 120 120" className="w-36 h-36 -rotate-90">
                                    {categoryBreakdown.map((cat) => {
                                        const val = Math.abs(Number(cat.amount || 0));
                                        const pct = (val / totalAbs) * 100;
                                        const dash = `${pct} ${100 - pct}`;
                                        const el = (
                                            <circle
                                                key={cat.type}
                                                cx="60"
                                                cy="60"
                                                r="42"
                                                fill="transparent"
                                                stroke={cat.color}
                                                strokeWidth="18"
                                                strokeDasharray={dash}
                                                strokeDashoffset={-offset}
                                                pathLength="100"
                                            />
                                        );
                                        offset += pct;
                                        return el;
                                    })}
                                </svg>
                            </div>
                        ) : null;
                    })()}
                    <div className="space-y-4">
                        {categoryBreakdown.map((cat) => {
                            const pct = Math.min(100, Math.round((Math.abs(Number(cat.amount || 0)) / maxAbsCategory) * 100));
                            return (
                                <div key={cat.type}>
                                    <div className="flex items-center justify-between text-sm mb-1.5">
                                        <span className="font-bold text-slate-700">
                                            {cat.label} <span className="text-xs text-slate-400">({cat.count} حساب)</span>
                                        </span>
                                        <span className="font-mono font-bold text-slate-800 tabular-nums">
                                            {formatAmount(cat.amount)}
                                        </span>
                                    </div>
                                    <div className="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                        <div
                                            className="h-full rounded-full transition-all"
                                            style={{ width: `${pct}%`, background: cat.color }}
                                        />
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>

                {/* أحدث القيود اليومية */}
                <div className="lg:col-span-7 bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs">
                    <div className="flex items-center justify-between mb-4">
                        <h2 className="text-base font-black text-slate-800 flex items-center gap-2">
                            <BookOpenCheck size={18} className="text-[#1E6CB6]" />
                            <span>أحدث قيود اليومية</span>
                        </h2>
                        <Link href="/accounting/journals" className="text-sm font-bold text-[#1E6CB6] hover:underline">
                            عرض كل القيود
                        </Link>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-sm border-collapse">
                            <thead>
                                <tr className="border-b border-slate-200 text-slate-500 text-xs font-bold">
                                    <th className="py-2 px-2">المرجع</th>
                                    <th className="py-2 px-2">التاريخ</th>
                                    <th className="py-2 px-2">البيان</th>
                                    <th className="py-2 px-2">القيمة</th>
                                    <th className="py-2 px-2">الحالة</th>
                                    <th className="py-2 px-2">فحص</th>
                                </tr>
                            </thead>
                            <tbody>
                                {recentEntries.length > 0 ? (
                                    recentEntries.map((entry) => {
                                        const st = STATUS_MAP[entry.status] || STATUS_MAP.draft;
                                        return (
                                            <tr key={entry.id} className="border-b border-slate-100 hover:bg-slate-50/80">
                                                <td className="py-2.5 px-2 font-mono font-bold text-[#1E6CB6] whitespace-nowrap">
                                                    <Link href={`/accounting/journals/${entry.id}`} className="hover:underline">
                                                        {entry.entry_number}
                                                    </Link>
                                                </td>
                                                <td className="py-2.5 px-2 font-mono text-slate-600 whitespace-nowrap">
                                                    {entry.date}
                                                </td>
                                                <td className="py-2.5 px-2 text-slate-700 max-w-[200px] truncate">
                                                    {entry.description || '—'}
                                                </td>
                                                <td className="py-2.5 px-2 font-mono font-bold text-slate-800 whitespace-nowrap tabular-nums">
                                                    {formatAmount(entry.total_debit)}
                                                </td>
                                                <td className="py-2.5 px-2 whitespace-nowrap">
                                                    <span
                                                        className="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold border"
                                                        style={{ background: st.bg, color: st.text, borderColor: st.border }}
                                                    >
                                                        {st.label}
                                                    </span>
                                                </td>
                                                <td className="py-2.5 px-2 whitespace-nowrap">
                                                    <Link
                                                        href={`/accounting/journals/${entry.id}`}
                                                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold"
                                                    >
                                                        <Eye size={13} />
                                                        <span>فحص</span>
                                                    </Link>
                                                </td>
                                            </tr>
                                        );
                                    })
                                ) : (
                                    <tr>
                                        <td colSpan={6} className="py-8 text-center text-slate-500">
                                            لا توجد قيود يومية مسجلة حتى الآن.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
