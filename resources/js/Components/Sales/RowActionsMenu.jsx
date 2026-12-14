import React, { useState, useRef, useEffect } from 'react';
import { Link } from '@inertiajs/react';
import {
    ChevronDown,
    Eye,
    Printer,
    FileText,
    Truck,
    CornerUpLeft,
    CreditCard,
    Link2,
    Check,
    Loader2,
} from 'lucide-react';
import axios from 'axios';

/**
 * RowActionsMenu — قائمة "خيار" المنسدلة لصف المبيعات (ADR-45: Tokens دلالية)
 * تطابق خيارات شاشة المرجع رقم 2 مع استبعاد التعديل (ADR-38) وإذن الصرف (ADR-43) والحذف (ADR-46).
 *
 * @param {Object} props
 * @param {Object} props.sale كائن الفاتورة
 * @param {Function} [props.onRecordPayment] دالة فتح نافذة السداد
 * @param {Function} [props.onOpenShipment] دالة فتح نافذة إنشاء الشحنة
 */
export default function RowActionsMenu({ sale, onRecordPayment, onOpenShipment }) {
    const [open, setOpen] = useState(false);
    const [copied, setCopied] = useState(false);
    const [loadingLink, setLoadingLink] = useState(false);
    const menuRef = useRef(null);

    useEffect(() => {
        function handleClickOutside(event) {
            if (menuRef.current && !menuRef.current.contains(event.target)) {
                setOpen(false);
            }
        }
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    // جلب الرابط المؤقت الموقع (30 يوماً) ونسخه للحافظة
    const handleCopySignedLink = async () => {
        setLoadingLink(true);
        try {
            const res = await axios.get(`/sales/${sale.id}/signed-url`);
            if (res.data?.url) {
                await navigator.clipboard.writeText(res.data.url);
                setCopied(true);
                setTimeout(() => setCopied(false), 2500);
            }
        } catch (err) {
            console.error('فشل جلب الرابط الموقع:', err);
            // بديل احتياطي إذا تعذر الاتصال
            const fallbackUrl = `${window.location.origin}/sales/${sale.id}`;
            await navigator.clipboard?.writeText(fallbackUrl);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } finally {
            setLoadingLink(false);
        }
    };

    return (
        <div ref={menuRef} className="relative inline-block text-right">
            <button
                type="button"
                onClick={() => setOpen(!open)}
                aria-label="خيارات الصف"
                title="خيارات الصف"
                className="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg border shadow-2xs transition"
                style={open ? {
                    background: 'var(--color-action)',
                    color: '#FFFFFF',
                    borderColor: 'var(--color-action)',
                } : {
                    background: '#FFFFFF',
                    color: 'var(--color-text-primary)',
                    borderColor: 'var(--color-border)',
                }}
            >
                <span>خيار</span>
                <ChevronDown className="w-3 h-3 opacity-70" />
            </button>

            {open && (
                <div
                    className="absolute right-0 mt-1 w-52 rounded-xl shadow-xl border z-50 py-1.5 text-right animate-fade-in"
                    style={{
                        background: 'var(--color-bg-card)',
                        borderColor: 'var(--color-border)',
                    }}
                >
                    {/* 1. فحص */}
                    <Link
                        href={`/sales/${sale.id}`}
                        onClick={() => setOpen(false)}
                        aria-label="فحص الفاتورة"
                        title="فحص الفاتورة"
                        className="w-full flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 transition"
                        style={{ color: 'var(--color-text-primary)' }}
                    >
                        <Eye className="w-3.5 h-3.5" style={{ color: 'var(--color-action)' }} />
                        <span>فحص</span>
                    </Link>

                    {/* 2. طباعة الفاتورة (معدلة من "طباعة من التزويد") */}
                    <a
                        href={`/sales/${sale.id}/print`}
                        target="_blank"
                        rel="noreferrer"
                        onClick={() => setOpen(false)}
                        aria-label="طباعة الفاتورة"
                        title="طباعة الفاتورة"
                        className="w-full flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 transition text-right"
                        style={{ color: 'var(--color-text-primary)' }}
                    >
                        <Printer className="w-3.5 h-3.5" style={{ color: 'var(--color-text-secondary)' }} />
                        <span>طباعة الفاتورة</span>
                    </a>

                    {/* 3. فاتورة بدون أسعار */}
                    <a
                        href={`/sales/${sale.id}/print-no-prices`}
                        target="_blank"
                        rel="noreferrer"
                        onClick={() => setOpen(false)}
                        aria-label="طباعة فاتورة بدون أسعار"
                        title="فاتورة بدون أسعار"
                        className="w-full flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 transition text-right"
                        style={{ color: 'var(--color-text-primary)' }}
                    >
                        <FileText className="w-3.5 h-3.5" style={{ color: 'var(--color-text-secondary)' }} />
                        <span>فاتورة بدون أسعار</span>
                    </a>

                    {/* 4. مذكرة توصيل */}
                    <a
                        href={`/sales/${sale.id}/delivery-note`}
                        target="_blank"
                        rel="noreferrer"
                        onClick={() => setOpen(false)}
                        aria-label="عرض مذكرة التوصيل"
                        title="مذكرة توصيل"
                        className="w-full flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 transition text-right"
                        style={{ color: 'var(--color-text-primary)' }}
                    >
                        <Truck className="w-3.5 h-3.5" style={{ color: 'var(--color-text-secondary)' }} />
                        <span>مذكرة توصيل</span>
                    </a>

                    {/* 5. شحن (إنشاء شحنة فعلية عبر المودال) */}
                    <button
                        type="button"
                        onClick={() => {
                            setOpen(false);
                            onOpenShipment ? onOpenShipment(sale) : null;
                        }}
                        aria-label="إنشاء شحنة"
                        title="شحن"
                        className="w-full flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 transition text-right"
                        style={{ color: 'var(--color-text-primary)' }}
                    >
                        <Truck className="w-3.5 h-3.5" style={{ color: 'var(--color-info)' }} />
                        <span>شحن</span>
                    </button>

                    {/* 6. عرض رابط الفاتورة (رابط موقع ومؤقت لـ 30 يوماً) */}
                    <button
                        type="button"
                        onClick={handleCopySignedLink}
                        disabled={loadingLink}
                        aria-label="نسخ رابط الفاتورة الموقع"
                        title="عرض رابط الفاتورة"
                        className="w-full flex items-center justify-between px-3 py-1.5 text-xs font-medium hover:bg-slate-50 transition text-right"
                        style={{ color: 'var(--color-text-primary)' }}
                    >
                        <span className="flex items-center gap-2.5">
                            <Link2 className="w-3.5 h-3.5" style={{ color: 'var(--color-action)' }} />
                            <span>عرض رابط الفاتورة</span>
                        </span>
                        {loadingLink ? (
                            <Loader2 className="w-3 h-3 animate-spin text-slate-400" />
                        ) : copied ? (
                            <span className="text-[10px] font-bold flex items-center gap-1" style={{ color: 'var(--color-success)' }}>
                                <Check className="w-3 h-3" /> تم النسخ
                            </span>
                        ) : null}
                    </button>

                    {/* 7. مرتجع المبيعات */}
                    <Link
                        href={`/sales/returns/create?sale_id=${sale.id}`}
                        onClick={() => setOpen(false)}
                        aria-label="إنشاء مرتجع مبيعات"
                        title="مرتجع المبيعات"
                        className="w-full flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 transition"
                        style={{ color: 'var(--color-warning)' }}
                    >
                        <CornerUpLeft className="w-3.5 h-3.5" style={{ color: 'var(--color-warning)' }} />
                        <span>مرتجع المبيعات</span>
                    </Link>

                    {/* 8. إشعار دفع جديد */}
                    <button
                        type="button"
                        onClick={() => {
                            setOpen(false);
                            onRecordPayment ? onRecordPayment(sale) : null;
                        }}
                        aria-label="تسجيل إشعار دفع جديد"
                        title="إشعار دفع جديد"
                        className="w-full flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 transition text-right"
                        style={{ color: 'var(--color-success)' }}
                    >
                        <CreditCard className="w-3.5 h-3.5" style={{ color: 'var(--color-success)' }} />
                        <span>إشعار دفع جديد</span>
                    </button>
                </div>
            )}
        </div>
    );
}
