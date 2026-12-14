import React from 'react';
import {
    Clock,
    CheckCircle2,
    Send,
    PackageCheck,
    AlertTriangle,
    X,
    Truck,
    HelpCircle
} from 'lucide-react';

/**
 * InventoryStatusBadge — شارة حالة معاملات ومستندات المخزون
 * تلتزم بـ Design Tokens الخاصة بالمخزون مع تباين عالي ووضوح كامل بدون بهتان
 *
 * @param {Object} props
 * @param {'draft'|'posted'|'sent'|'received'|'damaged'|'cancelled'|'partial'|'in_transit'|string} props.status كود الحالة
 * @param {string} [props.label] نص مخصص اختياري بديل للنص التلقائي
 * @param {'sm'|'md'} [props.size='sm'] حجم الشارة
 * @param {boolean} [props.showIcon=true] إظهار أيقونة بجانب النص
 */
export default function InventoryStatusBadge({
    status,
    label,
    size = 'sm',
    showIcon = true
}) {
    const sizeClasses = size === 'md'
        ? 'px-3 py-1 text-xs gap-1.5'
        : 'px-2.5 py-0.5 text-[11px] gap-1';

    const iconSize = size === 'md' ? 'w-3.5 h-3.5' : 'w-3 h-3';

    switch (status) {
        case 'draft':
            return (
                <span
                    className={`inline-flex items-center font-bold rounded-full border shadow-2xs ${sizeClasses}`}
                    style={{
                        background: 'var(--color-badge-inv-draft-bg)',
                        color: 'var(--color-badge-inv-draft-text)',
                        borderColor: 'var(--color-badge-inv-draft-border)',
                    }}
                >
                    {showIcon && <Clock className={iconSize} />}
                    <span>{label || 'مسودة'}</span>
                </span>
            );

        case 'posted':
            return (
                <span
                    className={`inline-flex items-center font-bold rounded-full border shadow-2xs ${sizeClasses}`}
                    style={{
                        background: 'var(--color-badge-inv-posted-bg)',
                        color: 'var(--color-badge-inv-posted-text)',
                        borderColor: 'var(--color-badge-inv-posted-border)',
                    }}
                >
                    {showIcon && <CheckCircle2 className={iconSize} />}
                    <span>{label || 'مرحّل'}</span>
                </span>
            );

        case 'sent':
            return (
                <span
                    className={`inline-flex items-center font-bold rounded-full border shadow-2xs ${sizeClasses}`}
                    style={{
                        background: 'var(--color-badge-inv-sent-bg)',
                        color: 'var(--color-badge-inv-sent-text)',
                        borderColor: 'var(--color-badge-inv-sent-border)',
                    }}
                >
                    {showIcon && <Send className={iconSize} />}
                    <span>{label || 'قيد النقل (مُرسل)'}</span>
                </span>
            );

        case 'received':
            return (
                <span
                    className={`inline-flex items-center font-bold rounded-full border shadow-2xs ${sizeClasses}`}
                    style={{
                        background: 'var(--color-badge-inv-received-bg)',
                        color: 'var(--color-badge-inv-received-text)',
                        borderColor: 'var(--color-badge-inv-received-border)',
                    }}
                >
                    {showIcon && <PackageCheck className={iconSize} />}
                    <span>{label || 'تم الاستلام'}</span>
                </span>
            );

        case 'in_transit':
            return (
                <span
                    className={`inline-flex items-center font-bold rounded-full border shadow-2xs ${sizeClasses}`}
                    style={{
                        background: 'var(--color-badge-inv-sent-bg)',
                        color: 'var(--color-badge-inv-sent-text)',
                        borderColor: 'var(--color-badge-inv-sent-border)',
                    }}
                >
                    {showIcon && <Truck className={iconSize} />}
                    <span>{label || 'في الطريق'}</span>
                </span>
            );

        case 'damaged':
            return (
                <span
                    className={`inline-flex items-center font-bold rounded-full border shadow-2xs ${sizeClasses}`}
                    style={{
                        background: 'var(--color-badge-inv-damaged-bg)',
                        color: 'var(--color-badge-inv-damaged-text)',
                        borderColor: 'var(--color-badge-inv-damaged-border)',
                    }}
                >
                    {showIcon && <AlertTriangle className={iconSize} />}
                    <span>{label || 'تالف'}</span>
                </span>
            );

        case 'cancelled':
            return (
                <span
                    className={`inline-flex items-center font-bold rounded-full border shadow-2xs ${sizeClasses}`}
                    style={{
                        background: 'var(--color-badge-inv-damaged-bg)',
                        color: 'var(--color-badge-inv-damaged-text)',
                        borderColor: 'var(--color-badge-inv-damaged-border)',
                    }}
                >
                    {showIcon && <X className={iconSize} />}
                    <span>{label || 'ملغى'}</span>
                </span>
            );

        case 'partial':
            return (
                <span
                    className={`inline-flex items-center font-bold rounded-full border shadow-2xs ${sizeClasses}`}
                    style={{
                        background: 'var(--color-badge-inv-partial-bg)',
                        color: 'var(--color-badge-inv-partial-text)',
                        borderColor: 'var(--color-badge-inv-partial-border)',
                    }}
                >
                    {showIcon && <Clock className={iconSize} />}
                    <span>{label || 'استلام جزئي'}</span>
                </span>
            );

        default:
            return (
                <span
                    className={`inline-flex items-center font-bold rounded-full border shadow-2xs ${sizeClasses}`}
                    style={{
                        background: 'var(--color-badge-inv-draft-bg)',
                        color: 'var(--color-badge-inv-draft-text)',
                        borderColor: 'var(--color-badge-inv-draft-border)',
                    }}
                >
                    {showIcon && <HelpCircle className={iconSize} />}
                    <span>{label || status || '—'}</span>
                </span>
            );
    }
}
