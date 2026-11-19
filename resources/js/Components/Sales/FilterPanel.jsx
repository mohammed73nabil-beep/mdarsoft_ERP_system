import React from 'react';
import { Search, Filter, RotateCcw } from 'lucide-react';

/**
 * FilterPanel — لوحة الفلاتر المشتركة (ADR-45: Tokens فقط)
 * @param {function} onSubmit - دالة تطبيق الفلاتر
 * @param {function} onReset - دالة إعادة ضبط الفلاتر
 * @param {React.ReactNode} children - محتوى الفلاتر (inputs/selects)
 */
export default function FilterPanel({ onSubmit, onReset, children }) {
    return (
        <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs mb-6">
            <form
                onSubmit={e => { e.preventDefault(); onSubmit && onSubmit(e); }}
                className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-3"
            >
                {children}
                <div className="flex items-end gap-1.5">
                    <button
                        type="submit"
                        className="flex-1 text-white text-xs font-bold py-1.5 rounded-xl shadow-2xs transition flex items-center justify-center gap-1"
                        style={{
                            background: 'var(--color-action)',
                        }}
                        onMouseEnter={e => (e.currentTarget.style.background = 'var(--color-action-hover)')}
                        onMouseLeave={e => (e.currentTarget.style.background = 'var(--color-action)')}
                    >
                        <Filter className="w-3.5 h-3.5" />
                        <span>تصفية</span>
                    </button>
                    <button
                        type="button"
                        onClick={onReset}
                        className="bg-slate-100 hover:bg-slate-200 text-slate-700 p-2 rounded-xl border border-slate-200 transition"
                        title="إعادة ضبط الفلاتر"
                    >
                        <RotateCcw className="w-3.5 h-3.5" />
                    </button>
                </div>
            </form>
        </div>
    );
}

/**
 * FilterInput — حقل بحث نصي داخل FilterPanel (ADR-45: Tokens)
 */
export function FilterInput({ label, value, onChange, placeholder, colSpan = '' }) {
    return (
        <div className={colSpan}>
            {label && (
                <label className="text-[11px] font-bold text-slate-700 mb-1 block">{label}</label>
            )}
            <div className="relative">
                <Search className="w-3.5 h-3.5 text-slate-400 absolute right-3 top-2.5" />
                <input
                    type="text"
                    value={value}
                    onChange={onChange}
                    placeholder={placeholder}
                    className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-8 pl-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none transition"
                    style={{ '--tw-ring-color': 'var(--color-action)' }}
                    onFocus={e => (e.currentTarget.style.borderColor = 'var(--color-action)')}
                    onBlur={e => (e.currentTarget.style.borderColor = '')}
                />
            </div>
        </div>
    );
}

/**
 * FilterSelect — قائمة منسدلة داخل FilterPanel (ADR-45: Tokens)
 */
export function FilterSelect({ label, value, onChange, children }) {
    return (
        <div>
            {label && (
                <label className="text-[11px] font-bold text-slate-700 mb-1 block">{label}</label>
            )}
            <select
                value={value}
                onChange={onChange}
                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none transition"
                onFocus={e => (e.currentTarget.style.borderColor = 'var(--color-action)')}
                onBlur={e => (e.currentTarget.style.borderColor = '')}
            >
                {children}
            </select>
        </div>
    );
}

/**
 * FilterDate — حقل تاريخ داخل FilterPanel (ADR-45: Tokens)
 */
export function FilterDate({ label, value, onChange }) {
    return (
        <div>
            {label && (
                <label className="text-[11px] font-bold text-slate-700 mb-1 block">{label}</label>
            )}
            <input
                type="date"
                dir="ltr"
                value={value}
                onChange={onChange}
                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none transition font-mono"
                onFocus={e => (e.currentTarget.style.borderColor = 'var(--color-action)')}
                onBlur={e => (e.currentTarget.style.borderColor = '')}
            />
        </div>
    );
}

