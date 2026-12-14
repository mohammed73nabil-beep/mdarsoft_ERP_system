import React from 'react';
import { formatSar } from './formatters';

export default function ReportChart({ title, items = [], valueKey = 'value', labelKey = 'label' }) {
    if (!items.length) return null;

    const maxVal = Math.max(...items.map((i) => Math.abs(Number(i[valueKey] || 0))), 1);

    return (
        <div className="bg-white border border-[#D5DEE8] rounded-xl p-4">
            {title && <h3 className="text-sm font-bold text-[#0B1F3A] mb-3">{title}</h3>}
            <div className="space-y-2.5">
                {items.map((item, idx) => {
                    const val = Number(item[valueKey] || 0);
                    const pct = Math.min(100, Math.round((Math.abs(val) / maxVal) * 100));
                    return (
                        <div key={idx} className="space-y-1">
                            <div className="flex items-center justify-between text-xs">
                                <span className="font-semibold text-[#0B1F3A]">{item[labelKey]}</span>
                                <span className="text-[#64748B] font-semibold">{formatSar(val)}</span>
                            </div>
                            <div className="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                <div
                                    className="h-full rounded-full transition-all"
                                    style={{
                                        width: `${pct}%`,
                                        backgroundColor: val < 0 ? '#e11d48' : idx % 2 === 0 ? '#0B1F3A' : '#FF6A00',
                                    }}
                                />
                            </div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
