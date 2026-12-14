import React from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { router } from '@inertiajs/react';

/**
 * Pagination — مكوّن التنقل بين الصفحات (ADR-45: Tokens)
 * @param {object} paginator - كائن التصفح من Laravel (links, total, from, to, per_page)
 * @param {string} label - تسمية الكيانات (مثال: "فاتورة")
 */
export default function Pagination({ paginator, label = 'سجل' }) {
    if (!paginator?.links || paginator.total <= paginator.per_page) return null;

    return (
        <div className="p-3.5 bg-slate-50/80 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3.5 print:hidden">
            <span className="text-xs text-slate-600 font-mono font-semibold">
                عرض {paginator.from} إلى {paginator.to} من أصل {paginator.total} {label}
            </span>
            <div className="flex gap-1">
                {paginator.links.map((link, idx) => (
                    <button
                        key={idx}
                        disabled={!link.url}
                        onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                        dangerouslySetInnerHTML={{ __html: link.label }}
                        className="px-3 py-1 text-xs rounded-lg border transition"
                        style={
                            link.active
                                ? {
                                    background: 'var(--color-action)',
                                    color: 'var(--color-header-text)',
                                    borderColor: 'var(--color-action)',
                                    fontWeight: 700,
                                }
                                : link.url
                                ? {
                                    background: 'var(--color-bg-card)',
                                    color: 'var(--color-text-primary)',
                                    borderColor: 'var(--color-border)',
                                }
                                : {
                                    background: 'var(--color-bg-main)',
                                    color: 'var(--color-text-muted)',
                                    borderColor: 'var(--color-border)',
                                    cursor: 'not-allowed',
                                }
                        }
                    />
                ))}
            </div>
        </div>
    );
}

