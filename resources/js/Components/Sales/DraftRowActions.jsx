import React, { useState, useRef, useEffect } from 'react';
import { Link } from '@inertiajs/react';
import {
    ChevronDown,
    Eye,
    Edit,
    Printer,
    FileDown,
    ShoppingCart,
    Trash2,
} from 'lucide-react';

/**
 * DraftRowActions — قائمة "خيار" المنسدلة لصف مسودات البيع (شاشة المرجع رقم 7)
 * خيارات المرجع الـ 6: فحص، تعديل، طباعة، تحميل PDF، التحويل إلى الفاتورة الأولية، حذف.
 */
export default function DraftRowActions({ draft, onDelete }) {
    const [open, setOpen] = useState(false);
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

    const handlePrint = () => {
        setOpen(false);
        window.open(`/sales/drafts/${draft.id}`, '_blank');
    };

    return (
        <div ref={menuRef} className="relative inline-block text-right">
            <button
                type="button"
                onClick={() => setOpen(!open)}
                aria-label={`خيارات المسودة ${draft.draft_number}`}
                title="خيار"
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
                        href={`/sales/drafts/${draft.id}`}
                        onClick={() => setOpen(false)}
                        aria-label={`فحص مسودة ${draft.draft_number}`}
                        title="فحص المسودة"
                        className="w-full flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 transition"
                        style={{ color: 'var(--color-text-primary)' }}
                    >
                        <Eye className="w-3.5 h-3.5" style={{ color: 'var(--color-action)' }} />
                        <span>فحص</span>
                    </Link>

                    {/* 2. تعديل */}
                    <Link
                        href={`/sales/drafts/${draft.id}/edit`}
                        onClick={() => setOpen(false)}
                        aria-label={`تعديل مسودة ${draft.draft_number}`}
                        title="تعديل المسودة"
                        className="w-full flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 transition"
                        style={{ color: 'var(--color-text-primary)' }}
                    >
                        <Edit className="w-3.5 h-3.5" style={{ color: 'var(--color-warning)' }} />
                        <span>تعديل</span>
                    </Link>

                    {/* 3. طباعة */}
                    <button
                        type="button"
                        onClick={handlePrint}
                        aria-label={`طباعة مسودة ${draft.draft_number}`}
                        title="طباعة المسودة"
                        className="w-full flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 transition text-right"
                        style={{ color: 'var(--color-text-primary)' }}
                    >
                        <Printer className="w-3.5 h-3.5" style={{ color: 'var(--color-text-secondary)' }} />
                        <span>طباعة</span>
                    </button>

                    {/* 4. تحميل PDF */}
                    <button
                        type="button"
                        onClick={handlePrint}
                        aria-label={`تحميل PDF للمسودة ${draft.draft_number}`}
                        title="تحميل PDF"
                        className="w-full flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 transition text-right"
                        style={{ color: 'var(--color-text-primary)' }}
                    >
                        <FileDown className="w-3.5 h-3.5" style={{ color: 'var(--color-text-secondary)' }} />
                        <span>تحميل PDF</span>
                    </button>

                    {/* 5. التحويل إلى الفاتورة الأولية */}
                    <Link
                        href={`/sales/create?draft_id=${draft.id}`}
                        onClick={() => setOpen(false)}
                        aria-label={`التحويل إلى الفاتورة الأولية للمسودة ${draft.draft_number}`}
                        title="التحويل إلى الفاتورة الأولية"
                        className="w-full flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 transition"
                        style={{ color: 'var(--color-success)' }}
                    >
                        <ShoppingCart className="w-3.5 h-3.5" style={{ color: 'var(--color-success)' }} />
                        <span>التحويل إلى الفاتورة الأولية</span>
                    </Link>

                    {/* 6. حذف */}
                    <button
                        type="button"
                        onClick={() => {
                            setOpen(false);
                            onDelete(draft);
                        }}
                        aria-label={`حذف مسودة ${draft.draft_number}`}
                        title="حذف المسودة"
                        className="w-full flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium hover:bg-rose-50 transition text-right text-rose-600 border-t border-slate-100 mt-1 pt-1.5"
                    >
                        <Trash2 className="w-3.5 h-3.5" />
                        <span>حذف</span>
                    </button>
                </div>
            )}
        </div>
    );
}

