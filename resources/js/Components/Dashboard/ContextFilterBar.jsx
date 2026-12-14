import React from 'react';
import { RefreshCw, Calendar, Building2, Sparkles } from 'lucide-react';

const PERIOD_OPTIONS = [
    { key: 'today', label: 'اليوم' },
    { key: 'week', label: 'الأسبوع' },
    { key: 'month', label: 'الشهر الحالي' },
    { key: 'quarter', label: 'الربع الحالي' },
    { key: 'year', label: 'السنة المالية' },
    { key: 'custom', label: 'فترة مخصصة' },
];

export default function ContextFilterBar({
    user,
    company,
    meta,
    branches = [],
    filters = {},
    abilities = {},
    isRefreshing = false,
    onFilterChange,
    onRefresh,
}) {
    const selectedPeriod = filters?.period || 'month';
    const selectedBranchId = filters?.branch_id || '';

    return (
        <div
            className="rounded-2xl p-5 sm:p-6 mb-6 text-white shadow-md relative overflow-hidden"
            style={{
                background: 'linear-gradient(135deg, #0B1F3A 0%, #10243E 60%, #163357 100%)',
            }}
            dir="rtl"
        >
            <div className="flex flex-col xl:flex-row xl:items-center justify-between gap-4 relative z-10">
                <div className="space-y-1.5">
                    <div className="flex flex-wrap items-center gap-2">
                        <span
                            className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-sm font-bold"
                            style={{ background: 'rgba(255, 106, 0, 0.18)', color: '#FFB27D', border: '1px solid rgba(255, 106, 0, 0.35)' }}
                        >
                            <Sparkles size={14} />
                            <span>{company?.name || 'نظام ERP المحاسبي'}</span>
                        </span>
                        {meta?.fiscal_year?.name && (
                            <span className="px-3 py-1 rounded-full text-sm font-bold bg-white/10 text-slate-200 border border-white/15">
                                السنة المالية {meta.fiscal_year.name}
                            </span>
                        )}
                    </div>

                    <h2 className="text-xl sm:text-2xl font-black text-white tracking-tight">
                        مرحباً، {user?.name || 'مستخدم النظام'}
                    </h2>
                    <p className="text-sm text-slate-300 font-medium flex flex-wrap items-center gap-3">
                        <span>النطاق: <strong className="text-white tabular-nums">{filters?.date_from}</strong> إلى <strong className="text-white tabular-nums">{filters?.date_to}</strong></span>
                        {meta?.generated_at && (
                            <span className="text-slate-400 tabular-nums">• آخر تحديث: {meta.generated_at}</span>
                        )}
                    </p>
                </div>

                {/* أدوات التصفية الفورية */}
                <div className="flex flex-wrap items-center gap-2.5">
                    <div className="flex items-center gap-1.5 bg-white/10 border border-white/15 rounded-xl px-3 py-2">
                        <Calendar size={16} className="text-[#FF6A00] shrink-0" />
                        <select
                            aria-label="تصفية الفترة"
                            value={selectedPeriod}
                            onChange={(e) => onFilterChange({ period: e.target.value })}
                            className="bg-transparent text-white text-sm font-bold focus:outline-none cursor-pointer"
                        >
                            {PERIOD_OPTIONS.map((opt) => (
                                <option key={opt.key} value={opt.key} className="text-slate-900 bg-white">
                                    {opt.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    {selectedPeriod === 'custom' && (
                        <div className="flex flex-wrap items-center gap-2">
                            <input
                                type="date"
                                aria-label="من تاريخ"
                                value={filters?.date_from || ''}
                                onChange={(e) => onFilterChange({ period: 'custom', date_from: e.target.value, date_to: filters?.date_to })}
                                className="rounded-xl bg-white/10 border border-white/20 text-white text-sm font-bold px-3 py-1.5 tabular-nums"
                            />
                            <input
                                type="date"
                                aria-label="إلى تاريخ"
                                value={filters?.date_to || ''}
                                onChange={(e) => onFilterChange({ period: 'custom', date_from: filters?.date_from, date_to: e.target.value })}
                                className="rounded-xl bg-white/10 border border-white/20 text-white text-sm font-bold px-3 py-1.5 tabular-nums"
                            />
                        </div>
                    )}

                    {(abilities?.view_all_branches || branches.length > 1) && (
                        <div className="flex items-center gap-1.5 bg-white/10 border border-white/15 rounded-xl px-3 py-2">
                            <Building2 size={16} className="text-[#FF6A00] shrink-0" />
                            <select
                                aria-label="تصفية الفرع"
                                value={selectedBranchId}
                                onChange={(e) => onFilterChange({ branch_id: e.target.value })}
                                className="bg-transparent text-white text-sm font-bold focus:outline-none cursor-pointer"
                            >
                                {abilities?.view_all_branches && (
                                    <option value="" className="text-slate-900 bg-white">جميع الفروع</option>
                                )}
                                {branches.map((b) => (
                                    <option key={b.id} value={b.id} className="text-slate-900 bg-white">
                                        {b.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                    )}

                    <button
                        type="button"
                        onClick={onRefresh}
                        disabled={isRefreshing}
                        className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-sm font-bold text-white transition cursor-pointer disabled:opacity-60"
                        style={{ background: '#FF6A00' }}
                        title="تحديث البيانات الفورية"
                    >
                        <RefreshCw size={15} className={isRefreshing ? 'animate-spin' : ''} />
                        <span>تحديث</span>
                    </button>
                </div>
            </div>
        </div>
    );
}
