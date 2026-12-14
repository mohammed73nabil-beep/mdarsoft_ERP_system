import React from 'react';

export default function ReportTabs({ tabs = [], activeTab, onChange }) {
    if (!tabs.length) return null;

    return (
        <div className="bg-white border border-[#D5DEE8] rounded-xl p-2 flex flex-wrap gap-1.5 print:hidden">
            {tabs.map((tab) => {
                const isActive = tab.key === activeTab;
                return (
                    <button
                        key={tab.key}
                        type="button"
                        onClick={() => onChange(tab.key)}
                        className={`px-3 py-2 rounded-lg text-xs font-semibold transition cursor-pointer ${
                            isActive
                                ? 'bg-[#0B1F3A] text-white'
                                : 'text-[#0B1F3A] hover:bg-slate-100'
                        }`}
                    >
                        {tab.label}
                    </button>
                );
            })}
        </div>
    );
}
