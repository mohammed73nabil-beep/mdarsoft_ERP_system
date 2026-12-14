import React from 'react';

/**
 * InventoryTotalsFooter — صف تذييل الإجماليات لجداول المخزون
 * يطابق شاشات ERP المحاسبية المعتمدة (Ultra Soft ERP):
 * - خلفية واضحة ومميزة بصرياً بلون #E5ECF4
 * - حدود علوية واضحة بلون #D5DEE8
 * - نصوص داكنة بوزن خط 700 (Bold) بدون بهتان
 * - أرقام ومبالغ بتنسيق font-mono و tabular-nums
 *
 * يمكن استخدامه كعنصر <tfoot> داخل <table> أو كشريط إجماليات مخصص
 *
 * @param {Object} props
 * @param {Array<{label?: string, value?: string|number, colSpan?: number, align?: 'right'|'left'|'center', isMonetary?: boolean}>} props.totals قائمة خلايا الإجماليات
 * @param {number} [props.colSpanBefore=1] عدد الأعمدة السابقة لكلمة "المجموع"
 * @param {string} [props.title='المجموع:'] نص عنوان الإجمالي
 * @param {React.ReactNode} [props.children] محتوى مخصص بالكامل (اختياري)
 */
export default function InventoryTotalsFooter({
    totals = [],
    colSpanBefore = 1,
    title = 'المجموع:',
    children
}) {
    if (children) {
        return (
            <tfoot
                className="border-t-2 font-bold text-xs"
                style={{
                    background: 'var(--color-inv-table-header-bg)',
                    borderColor: 'var(--color-inv-table-border)',
                    color: 'var(--color-inv-text-main)',
                }}
            >
                {children}
            </tfoot>
        );
    }

    return (
        <tfoot
            className="border-t-2 font-bold text-xs"
            style={{
                background: 'var(--color-inv-table-header-bg)',
                borderColor: 'var(--color-inv-table-border)',
                color: 'var(--color-inv-text-main)',
            }}
        >
            <tr>
                {colSpanBefore > 0 && (
                    <td
                        colSpan={colSpanBefore}
                        className="px-4 py-3.5 text-right font-extrabold text-xs"
                        style={{ color: 'var(--color-inv-text-main)' }}
                    >
                        {title}
                    </td>
                )}
                {totals.map((t, idx) => {
                    const alignClass = t.align === 'center'
                        ? 'text-center'
                        : t.align === 'left'
                        ? 'text-left'
                        : 'text-right';

                    return (
                        <td
                            key={idx}
                            colSpan={t.colSpan || 1}
                            className={`px-4 py-3.5 font-mono tabular-nums font-extrabold ${alignClass}`}
                            style={{ color: 'var(--color-inv-text-main)' }}
                        >
                            {t.label && <span className="font-sans text-[11px] font-semibold text-slate-600 ml-1">{t.label}:</span>}
                            <span>{t.value ?? '—'}</span>
                            {t.isMonetary && <span className="font-sans text-[10px] font-bold mr-1"> ر.س</span>}
                        </td>
                    );
                })}
            </tr>
        </tfoot>
    );
}
