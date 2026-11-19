import React from 'react';
import { CheckCircle2, ArrowUpRight, X, Clock } from 'lucide-react';

/**
 * StatusBadge — شارة حالة الفاتورة (ADR-45: Tokens فقط)
 * @param {'completed'|'shipped'|'confirmed'|'cancelled'|string} status
 */
export function StatusBadge({ status }) {
    switch (status) {
        case 'completed':
            return (
                <span
                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                    style={{
                        background: 'var(--color-badge-completed-bg)',
                        color: 'var(--color-badge-completed-text)',
                        borderColor: 'var(--color-badge-completed-border)',
                    }}
                >
                    <CheckCircle2 className="w-3 h-3" /> مكتملة
                </span>
            );
        case 'shipped':
            return (
                <span
                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                    style={{
                        background: 'var(--color-badge-shipped-bg)',
                        color: 'var(--color-badge-shipped-text)',
                        borderColor: 'var(--color-badge-shipped-border)',
                    }}
                >
                    <ArrowUpRight className="w-3 h-3" /> تم الشحن
                </span>
            );
        case 'confirmed':
            return (
                <span
                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                    style={{
                        background: 'var(--color-badge-confirmed-bg)',
                        color: 'var(--color-badge-confirmed-text)',
                        borderColor: 'var(--color-badge-confirmed-border)',
                    }}
                >
                    <CheckCircle2 className="w-3 h-3" /> مؤكدة
                </span>
            );
        case 'cancelled':
            return (
                <span
                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                    style={{
                        background: 'var(--color-badge-cancelled-bg)',
                        color: 'var(--color-badge-cancelled-text)',
                        borderColor: 'var(--color-badge-cancelled-border)',
                    }}
                >
                    <X className="w-3 h-3" /> ملغاة
                </span>
            );
        default:
            return (
                <span
                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                    style={{
                        background: 'var(--color-badge-draft-bg)',
                        color: 'var(--color-badge-draft-text)',
                        borderColor: 'var(--color-badge-draft-border)',
                    }}
                >
                    {status || '-'}
                </span>
            );
    }
}

/**
 * PaymentBadge — شارة حالة الدفع (ADR-45: Tokens فقط)
 * @param {'paid'|'partial'|'unpaid'|string} status
 */
export function PaymentBadge({ status }) {
    switch (status) {
        case 'paid':
            return (
                <span
                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                    style={{
                        background: 'var(--color-badge-paid-bg)',
                        color: 'var(--color-badge-paid-text)',
                        borderColor: 'var(--color-badge-paid-border)',
                    }}
                >
                    مدفوع بالكامل
                </span>
            );
        case 'partial':
            return (
                <span
                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                    style={{
                        background: 'var(--color-badge-partial-bg)',
                        color: 'var(--color-badge-partial-text)',
                        borderColor: 'var(--color-badge-partial-border)',
                    }}
                >
                    مدفوع جزئياً
                </span>
            );
        case 'unpaid':
            return (
                <span
                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                    style={{
                        background: 'var(--color-badge-unpaid-bg)',
                        color: 'var(--color-badge-unpaid-text)',
                        borderColor: 'var(--color-badge-unpaid-border)',
                    }}
                >
                    غير مدفوع (آجل)
                </span>
            );
        default:
            return (
                <span
                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                    style={{
                        background: 'var(--color-badge-draft-bg)',
                        color: 'var(--color-badge-draft-text)',
                        borderColor: 'var(--color-badge-draft-border)',
                    }}
                >
                    {status || '-'}
                </span>
            );
    }
}

/**
 * ShipmentBadge — شارة حالة الشحن (ADR-42 / ADR-45: Tokens فقط)
 * @param {'pending'|'packed'|'shipped'|'delivered'|'returned'|string} status
 */
export function ShipmentBadge({ status }) {
    switch (status) {
        case 'pending':
            return (
                <span
                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                    style={{
                        background: 'var(--color-badge-partial-bg)',
                        color: 'var(--color-badge-partial-text)',
                        borderColor: 'var(--color-badge-partial-border)',
                    }}
                >
                    قيد المعالجة
                </span>
            );
        case 'packed':
            return (
                <span
                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                    style={{
                        background: 'var(--color-badge-sent-bg)',
                        color: 'var(--color-badge-sent-text)',
                        borderColor: 'var(--color-badge-sent-border)',
                    }}
                >
                    تم التجهيز
                </span>
            );
        case 'shipped':
            return (
                <span
                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                    style={{
                        background: 'var(--color-badge-sent-bg)',
                        color: 'var(--color-badge-sent-text)',
                        borderColor: 'var(--color-badge-sent-border)',
                    }}
                >
                    تم الشحن
                </span>
            );
        case 'delivered':
            return (
                <span
                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                    style={{
                        background: 'var(--color-badge-paid-bg)',
                        color: 'var(--color-badge-paid-text)',
                        borderColor: 'var(--color-badge-paid-border)',
                    }}
                >
                    تم التوصيل
                </span>
            );
        case 'returned':
            return (
                <span
                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                    style={{
                        background: 'var(--color-badge-unpaid-bg)',
                        color: 'var(--color-badge-unpaid-text)',
                        borderColor: 'var(--color-badge-unpaid-border)',
                    }}
                >
                    مرتجع
                </span>
            );
        default:
            return (
                <span
                    className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium border"
                    style={{
                        background: 'var(--color-badge-draft-bg)',
                        color: 'var(--color-badge-draft-text)',
                        borderColor: 'var(--color-badge-draft-border)',
                    }}
                >
                    {status || 'بدون شحن'}
                </span>
            );
    }
}
