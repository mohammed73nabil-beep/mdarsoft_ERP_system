import React from 'react';
import { Filter, RotateCcw } from 'lucide-react';

export default function ReportFilters({
    dateFrom,
    dateTo,
    onDateFromChange,
    onDateToChange,
    branchId,
    onBranchChange,
    branches = [],
    onApply,
    onReset,
    children,
    showDates = true,
    showBranch = true,
}) {
    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                onApply?.();
            }}
            className="bg-white border border-[#D5DEE8] rounded-xl p-4 flex flex-wrap gap-3 items-end print:hidden"
        >
            {showDates && (
                <>
                    <div>
                        <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">من تاريخ</label>
                        <input
                            type="date"
                            value={dateFrom || ''}
                            onChange={(e) => onDateFromChange?.(e.target.value)}
                            className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A] focus:outline-none focus:border-[#FF6A00]"
                        />
                    </div>
                    <div>
                        <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">إلى تاريخ</label>
                        <input
                            type="date"
                            value={dateTo || ''}
                            onChange={(e) => onDateToChange?.(e.target.value)}
                            className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A] focus:outline-none focus:border-[#FF6A00]"
                        />
                    </div>
                </>
            )}

            {showBranch && branches.length > 0 && (
                <div>
                    <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">الفرع</label>
                    <select
                        value={branchId || ''}
                        onChange={(e) => onBranchChange?.(e.target.value)}
                        className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A] bg-white focus:outline-none focus:border-[#FF6A00]"
                    >
                        <option value="">كل الفروع</option>
                        {branches.map((b) => (
                            <option key={b.id} value={b.id}>
                                {b.name}
                            </option>
                        ))}
                    </select>
                </div>
            )}

            {children}

            <div className="flex items-center gap-2 mr-auto">
                <button
                    type="submit"
                    className="inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-[#FF6A00] text-white text-xs font-semibold hover:bg-[#e55f00] transition cursor-pointer"
                >
                    <Filter className="w-3.5 h-3.5" />
                    <span>تطبيق</span>
                </button>
                {onReset && (
                    <button
                        type="button"
                        onClick={onReset}
                        className="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-[#D5DEE8] text-[#0B1F3A] text-xs font-semibold hover:bg-slate-50 transition cursor-pointer"
                    >
                        <RotateCcw className="w-3.5 h-3.5" />
                        <span>إعادة ضبط</span>
                    </button>
                )}
            </div>
        </form>
    );
}
