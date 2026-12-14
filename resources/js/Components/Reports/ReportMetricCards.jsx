import React from 'react';
import { formatSar } from './formatters';

export default function ReportMetricCards({ cards = [] }) {
    if (!cards.length) return null;

    return (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 print:hidden">
            {cards.map((card, idx) => {
                const value = card.isCurrency !== false ? formatSar(card.value) : card.value;
                const toneClass =
                    card.tone === 'positive'
                        ? 'text-emerald-700'
                        : card.tone === 'negative'
                        ? 'text-rose-700'
                        : card.tone === 'accent'
                        ? 'text-[#FF6A00]'
                        : 'text-[#0B1F3A]';

                return (
                    <div
                        key={card.key || idx}
                        className="bg-white border border-[#D5DEE8] rounded-xl p-4 flex flex-col justify-between"
                    >
                        <span className="text-xs font-semibold text-[#64748B]">{card.label}</span>
                        <span className={`text-lg font-bold mt-2 ${toneClass}`}>{value}</span>
                        {card.hint && <span className="text-[11px] text-[#64748B] mt-1">{card.hint}</span>}
                    </div>
                );
            })}
        </div>
    );
}
