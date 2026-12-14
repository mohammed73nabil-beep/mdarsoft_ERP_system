import React from 'react';
import { AlertCircle, AlertTriangle, Check } from 'lucide-react';

/**
 * StockQuantityCell — خلية عرض كميات المخزون في الجداول
 * تطبق متطلبات الواجهات المحاسبية:
 * - خط أرقام ثابت العرض (tabular-nums font-mono)
 * - وزن خط واضح (font-bold أو font-semibold 500-600)
 * - محاذاة يسار/يمين دقيقة
 * - مؤشرات بصرية واضحة للرصيد الحرج (حد الطلب) أو الرصيد السالب أو المنعدم بدون بهتان
 *
 * @param {Object} props
 * @param {number|string} props.quantity الكمية الحالية
 * @param {string} [props.unit] وحدة القياس (مثل: حبة، كرتون، كجم)
 * @param {number|string} [props.minStock] الحد الأدنى أو نقطة إعادة الطلب
 * @param {boolean} [props.showWarning=true] إظهار شارة/أيقونة تحذير عند انخفاض الرصيد
 * @param {string} [props.className] فئات إضافية
 */
export default function StockQuantityCell({
    quantity,
    unit = '',
    minStock = null,
    showWarning = true,
    className = ''
}) {
    const qty = Number(quantity || 0);
    const min = minStock !== null && minStock !== undefined ? Number(minStock) : null;

    const isNegative = qty < 0;
    const isZero = qty === 0;
    const isLow = min !== null && qty > 0 && qty <= min;

    // تحديد اللون والحالة
    let textColor = 'var(--color-inv-text-main)';
    let badgeBg = 'transparent';
    let warningIcon = null;

    if (isNegative) {
        textColor = '#DC2626';
        badgeBg = '#FEF2F2';
        warningIcon = <AlertCircle className="w-3.5 h-3.5 shrink-0 text-[#DC2626]" title="رصيد سالب!" />;
    } else if (isZero) {
        textColor = '#D97706';
        badgeBg = '#FFFBEB';
        warningIcon = <AlertTriangle className="w-3.5 h-3.5 shrink-0 text-[#D97706]" title="الرصيد منعدم (0)" />;
    } else if (isLow) {
        textColor = '#B45309';
        badgeBg = '#FEF3C7';
        warningIcon = <AlertTriangle className="w-3.5 h-3.5 shrink-0 text-[#D97706]" title={`أقل من حد الطلب (${min})`} />;
    }

    // تنسيق الرقم مع فاصلة الآلاف
    const formattedQty = qty.toLocaleString('en-US', {
        minimumFractionDigits: Number.isInteger(qty) ? 0 : 2,
        maximumFractionDigits: 3,
    });

    return (
        <div className={`inline-flex items-center gap-1.5 font-mono tabular-nums ${className}`}>
            {showWarning && warningIcon}
            <span
                className="font-bold text-xs"
                style={{ color: textColor }}
            >
                {formattedQty}
            </span>
            {unit && (
                <span
                    className="font-sans text-[11px] font-semibold"
                    style={{ color: 'var(--color-inv-text-secondary)' }}
                >
                    {unit}
                </span>
            )}
        </div>
    );
}
