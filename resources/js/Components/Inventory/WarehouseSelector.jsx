import React from 'react';
import { Warehouse as WarehouseIcon } from 'lucide-react';

/**
 * WarehouseSelector — قائمة منسدلة موحدة لاختيار المستودع/المخزن
 * تستخدم في شاشات الفلاتر ونماذج الإدخال لموديول المخزون
 *
 * @param {Object} props
 * @param {string|number} props.value المستودع المختار
 * @param {Function} props.onChange دالة تغيير القيمة
 * @param {Array<{id: number|string, name: string, branch?: {name: string}}>} props.warehouses قائمة المستودعات
 * @param {string} [props.label] تسمية الحقل
 * @param {string} [props.placeholder='كل المستودعات'] نص الخيار الافتراضي
 * @param {boolean} [props.required=false] هل الحقل إلزامي
 * @param {boolean} [props.disabled=false] تعطيل الحقل
 * @param {boolean} [props.showIcon=true] إظهار أيقونة المستودع
 * @param {string} [props.error] رسالة خطأ التحقق
 * @param {string} [props.className] فئات إضافية للحاوية
 */
export default function WarehouseSelector({
    value,
    onChange,
    warehouses = [],
    label,
    placeholder = 'كل المستودعات',
    required = false,
    disabled = false,
    showIcon = true,
    error,
    className = ''
}) {
    return (
        <div className={className}>
            {label && (
                <label className="text-[11px] font-bold mb-1 flex items-center gap-1.5 block" style={{ color: 'var(--color-inv-text-secondary)' }}>
                    {showIcon && <WarehouseIcon className="w-3.5 h-3.5" style={{ color: 'var(--color-inv-text-supporting)' }} />}
                    <span>{label}</span>
                    {required && <span className="text-[#DC2626]">*</span>}
                </label>
            )}
            <div className="relative">
                <select
                    value={value || ''}
                    onChange={(e) => onChange(e.target.value)}
                    disabled={disabled}
                    required={required}
                    className={`w-full bg-white border rounded-xl px-3 py-2 text-xs font-semibold focus:outline-none transition cursor-pointer shadow-2xs ${
                        error ? 'border-[#DC2626]' : ''
                    } ${disabled ? 'bg-slate-100 cursor-not-allowed text-slate-400' : ''}`}
                    style={{
                        borderColor: error ? '#DC2626' : 'var(--color-inv-table-border)',
                        color: disabled ? '#94A3B8' : 'var(--color-inv-text-main)',
                    }}
                    onFocus={(e) => {
                        if (!error) e.currentTarget.style.borderColor = 'var(--color-inv-primary)';
                    }}
                    onBlur={(e) => {
                        if (!error) e.currentTarget.style.borderColor = 'var(--color-inv-table-border)';
                    }}
                >
                    {placeholder && (
                        <option value="">{placeholder}</option>
                    )}
                    {warehouses.map((w) => (
                        <option key={w.id} value={w.id}>
                            {w.name} {w.branch?.name ? `(${w.branch.name})` : ''}
                        </option>
                    ))}
                </select>
            </div>
            {error && (
                <p className="text-[11px] font-bold text-[#DC2626] mt-1">{error}</p>
            )}
        </div>
    );
}
