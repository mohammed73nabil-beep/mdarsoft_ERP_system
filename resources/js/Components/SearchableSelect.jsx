import React, { useEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { Check, ChevronDown, Search, X } from 'lucide-react';

/**
 * SearchableSelect — قائمة اختيار مرنة مع زر وحقل بحث مدمج (تُعرض عبر Portal فوق أي جدول أو بطاقة).
 */
export default function SearchableSelect({
    value = '',
    onChange,
    options = [],
    placeholder = 'اختر...',
    searchPlaceholder = 'ابحث بالاسم، الكود، أو الهاتف...',
    emptyOptionLabel = null,
    emptyOptionValue = '',
    className = '',
    buttonClassName = '',
    disabled = false,
    renderOption = null,
    noResultsText = 'لا توجد نتائج مطابقة',
}) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [highlightIndex, setHighlightIndex] = useState(0);
    const [pos, setPos] = useState({ top: 0, left: 0, width: 260, openUp: false });

    const triggerRef = useRef(null);
    const portalRef = useRef(null);
    const inputRef = useRef(null);

    const selectedOption = useMemo(
        () => options.find((o) => String(o.value) === String(value)) || null,
        [options, value]
    );

    const filteredOptions = useMemo(() => {
        const q = query.trim().toLowerCase();
        const base = emptyOptionLabel !== null
            ? [{ value: emptyOptionValue, label: emptyOptionLabel, searchText: emptyOptionLabel, isEmptyOption: true }, ...options]
            : options;

        if (!q) return base;
        return base.filter((opt) => {
            const haystack = `${opt.label || ''} ${opt.subLabel || ''} ${opt.searchText || ''}`.toLowerCase();
            return haystack.includes(q);
        });
    }, [options, query, emptyOptionLabel, emptyOptionValue]);

    const updatePosition = () => {
        if (!triggerRef.current) return;
        const rect = triggerRef.current.getBoundingClientRect();
        const minWidth = Math.max(rect.width, 260);
        const width = Math.min(minWidth, window.innerWidth - 16);
        const left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8));
        const spaceBelow = window.innerHeight - rect.bottom;
        const openUp = spaceBelow < 260 && rect.top > 260;
        const top = openUp ? Math.max(8, rect.top - 6) : rect.bottom + 6;
        setPos({ top, left, width, openUp });
    };

    useEffect(() => {
        if (!open) return;
        updatePosition();
        setTimeout(() => inputRef.current?.focus(), 15);

        const handleReposition = () => updatePosition();
        const handleOutside = (e) => {
            const inTrigger = triggerRef.current && triggerRef.current.contains(e.target);
            const inPortal = portalRef.current && portalRef.current.contains(e.target);
            if (!inTrigger && !inPortal) {
                setOpen(false);
            }
        };

        window.addEventListener('resize', handleReposition);
        window.addEventListener('scroll', handleReposition, true);
        document.addEventListener('mousedown', handleOutside);
        return () => {
            window.removeEventListener('resize', handleReposition);
            window.removeEventListener('scroll', handleReposition, true);
            document.removeEventListener('mousedown', handleOutside);
        };
    }, [open]);

    useEffect(() => {
        setHighlightIndex(0);
    }, [query, open]);

    const handleSelect = (optValue) => {
        onChange?.(optValue);
        setOpen(false);
        setQuery('');
    };

    const handleKeyDown = (e) => {
        if (e.key === 'Escape') {
            e.preventDefault();
            setOpen(false);
        } else if (e.key === 'ArrowDown') {
            e.preventDefault();
            setHighlightIndex((i) => (filteredOptions.length ? (i + 1) % filteredOptions.length : 0));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setHighlightIndex((i) => (filteredOptions.length ? (i - 1 + filteredOptions.length) % filteredOptions.length : 0));
        } else if (e.key === 'Enter' && filteredOptions[highlightIndex]) {
            e.preventDefault();
            handleSelect(filteredOptions[highlightIndex].value);
        }
    };

    const displayLabel = selectedOption
        ? selectedOption.label
        : (emptyOptionLabel !== null && String(value) === String(emptyOptionValue)
            ? emptyOptionLabel
            : placeholder);

    return (
        <div className={`relative ${className}`}>
            <button
                ref={triggerRef}
                type="button"
                disabled={disabled}
                onClick={() => !disabled && setOpen((v) => !v)}
                className={`w-full flex items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-right transition cursor-pointer hover:bg-white focus:bg-white focus:outline-none focus:border-[var(--color-action)] disabled:opacity-60 disabled:cursor-not-allowed ${buttonClassName}`}
            >
                <span className={`truncate font-semibold ${selectedOption ? 'text-slate-800' : 'text-slate-500'}`}>
                    {displayLabel}
                </span>
                <span className="flex items-center gap-1 shrink-0 text-slate-400">
                    <Search className="w-3.5 h-3.5 text-[var(--color-action)]" />
                    <ChevronDown className={`w-3.5 h-3.5 transition-transform ${open ? 'rotate-180' : ''}`} />
                </span>
            </button>

            {open && typeof document !== 'undefined' && createPortal(
                <div
                    ref={portalRef}
                    style={{
                        top: `${pos.top}px`,
                        left: `${pos.left}px`,
                        width: `${pos.width}px`,
                        transform: pos.openUp ? 'translateY(-100%)' : 'none',
                    }}
                    className="fixed z-[9999] bg-white border border-slate-200 rounded-xl shadow-2xl overflow-hidden"
                >
                    <div className="p-2 border-b border-slate-100 bg-slate-50/80 flex items-center gap-1.5">
                        <Search className="w-3.5 h-3.5 text-[var(--color-action)] shrink-0" />
                        <input
                            ref={inputRef}
                            type="text"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            onKeyDown={handleKeyDown}
                            placeholder={searchPlaceholder}
                            className="w-full bg-transparent text-xs font-semibold text-slate-800 placeholder-slate-400 focus:outline-none"
                        />
                        {query && (
                            <button
                                type="button"
                                onClick={() => setQuery('')}
                                className="p-0.5 rounded text-slate-400 hover:text-slate-700 cursor-pointer"
                                title="مسح البحث"
                            >
                                <X className="w-3.5 h-3.5" />
                            </button>
                        )}
                    </div>

                    <div className="max-h-60 overflow-y-auto divide-y divide-slate-50 py-1">
                        {filteredOptions.length === 0 ? (
                            <div className="px-3 py-4 text-center text-xs text-slate-400 font-semibold">
                                {noResultsText}
                            </div>
                        ) : (
                            filteredOptions.map((opt, idx) => {
                                const isSelected = String(opt.value) === String(value);
                                const isHighlighted = idx === highlightIndex;
                                return (
                                    <button
                                        key={`${opt.value}-${idx}`}
                                        type="button"
                                        onClick={() => handleSelect(opt.value)}
                                        onMouseEnter={() => setHighlightIndex(idx)}
                                        className={`w-full text-right px-3 py-2 text-xs flex items-center justify-between gap-2 transition cursor-pointer ${
                                            isSelected
                                                ? 'bg-blue-50 text-[var(--color-action)] font-bold'
                                                : isHighlighted
                                                    ? 'bg-slate-50 text-slate-900'
                                                    : 'text-slate-700 hover:bg-slate-50'
                                        }`}
                                    >
                                        <div className="min-w-0 flex-1">
                                            {renderOption ? renderOption(opt) : (
                                                <>
                                                    <div className="font-semibold truncate">{opt.label}</div>
                                                    {opt.subLabel && (
                                                        <div className="text-[11px] text-slate-400 font-mono truncate">
                                                            {opt.subLabel}
                                                        </div>
                                                    )}
                                                </>
                                            )}
                                        </div>
                                        {isSelected && <Check className="w-3.5 h-3.5 text-[var(--color-action)] shrink-0" />}
                                    </button>
                                );
                            })
                        )}
                    </div>
                </div>,
                document.body
            )}
        </div>
    );
}
