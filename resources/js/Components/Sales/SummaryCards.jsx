import React from 'react';

/**
 * SummaryCards — بطاقات ملخص الأرقام (ADR-45: Tokens فقط)
 * @param {Array<{icon: React.Component, label: string, value: string, colorVar: string, bgVar: string, borderVar: string}>} cards
 */
export default function SummaryCards({ cards }) {
    return (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            {cards.map((card, idx) => {
                const Icon = card.icon;
                return (
                    <div
                        key={idx}
                        className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex items-center gap-3.5"
                    >
                        <div
                            className="w-11 h-11 rounded-xl flex items-center justify-center shrink-0"
                            style={{
                                background: card.bgVar ? `var(${card.bgVar})` : 'var(--color-action-light)',
                                borderWidth: '1px',
                                borderStyle: 'solid',
                                borderColor: card.borderVar ? `var(${card.borderVar})` : 'var(--color-action-border)',
                                color: card.colorVar ? `var(${card.colorVar})` : 'var(--color-action)',
                            }}
                        >
                            {Icon && <Icon className="w-5 h-5" />}
                        </div>
                        <div>
                            <span className="text-slate-500 text-[11px] font-semibold block">
                                {card.label}
                            </span>
                            <span
                                className="text-base font-mono font-bold block mt-0.5"
                                style={{ color: card.valueColor ? `var(${card.valueColor})` : 'var(--color-text-heading)' }}
                            >
                                {card.value}
                            </span>
                        </div>
                    </div>
                );
            })}
        </div>
    );
}

