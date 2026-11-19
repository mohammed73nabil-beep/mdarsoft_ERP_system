import React, { useState, useRef, useEffect } from 'react';
import { Link } from '@inertiajs/react';
import {
    ChevronDown,
    Eye,
    Edit,
    Printer,
    CheckCircle2,
    Trash2,
    FileText
} from 'lucide-react';

/**
 * InventoryRowActions — قائمة "خيار" المنسدلة لصفوف جداول موديول المخزون
 * تطبق معايير واجهات ERP الاحترافية:
 * - خلفية بيضاء نقية
 * - حدود ناعمة بلون التوكن #D5DEE8
 * - ظل خفيف واحترافي
 * - نصوص داكنة وواضحة بارتفاع 36-40px لكل عنصر
 * - hover مميز بلون #EAF2FB
 * - إغلاق تلقائي عند النقر بالخارج
 *
 * @param {Object} props
 * @param {string} [props.viewUrl] رابط شاشة العرض/الفحص
 * @param {Function} [props.onView] دالة عرض بديلة
 * @param {string} [props.editUrl] رابط شاشة التعديل
 * @param {Function} [props.onEdit] دالة تعديل بديلة
 * @param {string} [props.printUrl] رابط أمر الطباعة
 * @param {Function} [props.onPrint] دالة طباعة مخصصة
 * @param {Function} [props.onPost] دالة ترحيل المستند
 * @param {string} [props.postLabel='ترحيل'] تسمية زر الترحيل
 * @param {Function} [props.onDelete] دالة حذف السطر
 * @param {string} [props.deleteLabel='حذف'] تسمية زر الحذف
 * @param {Array<{label: string, icon?: React.ComponentType, onClick?: Function, href?: string, className?: string, style?: Object}>} [props.customActions] إجراءات إضافية مخصصة
 * @param {string} [props.align='right'] محاذاة القائمة ('right'|'left')
 */
export default function InventoryRowActions({
    viewUrl,
    onView,
    editUrl,
    onEdit,
    printUrl,
    onPrint,
    onPost,
    postLabel = 'ترحيل السند',
    onDelete,
    deleteLabel = 'حذف',
    customActions = [],
    align = 'right'
}) {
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

    const alignClass = align === 'left' ? 'left-0' : 'right-0';

    return (
        <div ref={menuRef} className="relative inline-block text-right">
            <button
                type="button"
                onClick={() => setOpen(!open)}
                aria-label="خيارات السطر"
                title="خيارات"
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl border shadow-2xs transition select-none cursor-pointer"
                style={open ? {
                    background: 'var(--color-inv-primary)',
                    color: '#FFFFFF',
                    borderColor: 'var(--color-inv-primary)',
                } : {
                    background: '#FFFFFF',
                    color: 'var(--color-inv-text-main)',
                    borderColor: 'var(--color-inv-table-border)',
                }}
            >
                <span>خيار</span>
                <ChevronDown className="w-3.5 h-3.5 opacity-80" />
            </button>

            {open && (
                <div
                    className={`absolute ${alignClass} mt-1 w-52 bg-white rounded-xl shadow-xl border z-50 py-1.5 text-right animate-fade-in`}
                    style={{
                        borderColor: 'var(--color-inv-table-border)',
                    }}
                >
                    {/* 1. فحص / عرض */}
                    {(viewUrl || onView) && (
                        viewUrl ? (
                            <Link
                                href={viewUrl}
                                onClick={() => setOpen(false)}
                                className="w-full flex items-center gap-2.5 px-3.5 h-9 text-xs font-semibold hover:bg-[#EAF2FB] transition text-right"
                                style={{ color: 'var(--color-inv-text-main)' }}
                            >
                                <Eye className="w-4 h-4" style={{ color: 'var(--color-inv-primary)' }} />
                                <span>فحص التفاصيل</span>
                            </Link>
                        ) : (
                            <button
                                type="button"
                                onClick={() => {
                                    setOpen(false);
                                    onView && onView();
                                }}
                                className="w-full flex items-center gap-2.5 px-3.5 h-9 text-xs font-semibold hover:bg-[#EAF2FB] transition text-right cursor-pointer"
                                style={{ color: 'var(--color-inv-text-main)' }}
                            >
                                <Eye className="w-4 h-4" style={{ color: 'var(--color-inv-primary)' }} />
                                <span>فحص التفاصيل</span>
                            </button>
                        )
                    )}

                    {/* 2. تعديل */}
                    {(editUrl || onEdit) && (
                        editUrl ? (
                            <Link
                                href={editUrl}
                                onClick={() => setOpen(false)}
                                className="w-full flex items-center gap-2.5 px-3.5 h-9 text-xs font-semibold hover:bg-[#EAF2FB] transition text-right"
                                style={{ color: 'var(--color-inv-text-main)' }}
                            >
                                <Edit className="w-4 h-4" style={{ color: '#D97706' }} />
                                <span>تعديل</span>
                            </Link>
                        ) : (
                            <button
                                type="button"
                                onClick={() => {
                                    setOpen(false);
                                    onEdit && onEdit();
                                }}
                                className="w-full flex items-center gap-2.5 px-3.5 h-9 text-xs font-semibold hover:bg-[#EAF2FB] transition text-right cursor-pointer"
                                style={{ color: 'var(--color-inv-text-main)' }}
                            >
                                <Edit className="w-4 h-4" style={{ color: '#D97706' }} />
                                <span>تعديل</span>
                            </button>
                        )
                    )}

                    {/* 3. طباعة */}
                    {(printUrl || onPrint) && (
                        printUrl ? (
                            <a
                                href={printUrl}
                                target="_blank"
                                rel="noreferrer"
                                onClick={() => setOpen(false)}
                                className="w-full flex items-center gap-2.5 px-3.5 h-9 text-xs font-semibold hover:bg-[#EAF2FB] transition text-right"
                                style={{ color: 'var(--color-inv-text-main)' }}
                            >
                                <Printer className="w-4 h-4" style={{ color: 'var(--color-inv-text-secondary)' }} />
                                <span>طباعة السند</span>
                            </a>
                        ) : (
                            <button
                                type="button"
                                onClick={() => {
                                    setOpen(false);
                                    onPrint && onPrint();
                                }}
                                className="w-full flex items-center gap-2.5 px-3.5 h-9 text-xs font-semibold hover:bg-[#EAF2FB] transition text-right cursor-pointer"
                                style={{ color: 'var(--color-inv-text-main)' }}
                            >
                                <Printer className="w-4 h-4" style={{ color: 'var(--color-inv-text-secondary)' }} />
                                <span>طباعة السند</span>
                            </button>
                        )
                    )}

                    {/* 4. ترحيل المستند */}
                    {onPost && (
                        <button
                            type="button"
                            onClick={() => {
                                setOpen(false);
                                onPost();
                            }}
                            className="w-full flex items-center gap-2.5 px-3.5 h-9 text-xs font-semibold hover:bg-[#EAF2FB] transition text-right cursor-pointer"
                            style={{ color: '#059669' }}
                        >
                            <CheckCircle2 className="w-4 h-4" />
                            <span>{postLabel}</span>
                        </button>
                    )}

                    {/* إجراءات مخصصة */}
                    {customActions.map((act, idx) => {
                        const Icon = act.icon || FileText;
                        if (act.href) {
                            return (
                                <Link
                                    key={idx}
                                    href={act.href}
                                    onClick={() => setOpen(false)}
                                    className={`w-full flex items-center gap-2.5 px-3.5 h-9 text-xs font-semibold hover:bg-[#EAF2FB] transition text-right ${act.className || ''}`}
                                    style={act.style || { color: 'var(--color-inv-text-main)' }}
                                >
                                    <Icon className="w-4 h-4" />
                                    <span>{act.label}</span>
                                </Link>
                            );
                        }
                        return (
                            <button
                                key={idx}
                                type="button"
                                onClick={() => {
                                    setOpen(false);
                                    act.onClick && act.onClick();
                                }}
                                className={`w-full flex items-center gap-2.5 px-3.5 h-9 text-xs font-semibold hover:bg-[#EAF2FB] transition text-right cursor-pointer ${act.className || ''}`}
                                style={act.style || { color: 'var(--color-inv-text-main)' }}
                            >
                                <Icon className="w-4 h-4" />
                                <span>{act.label}</span>
                            </button>
                        );
                    })}

                    {/* 5. حذف */}
                    {onDelete && (
                        <div className="border-t my-1 pt-1" style={{ borderColor: 'var(--color-inv-table-border)' }}>
                            <button
                                type="button"
                                onClick={() => {
                                    setOpen(false);
                                    onDelete();
                                }}
                                className="w-full flex items-center gap-2.5 px-3.5 h-9 text-xs font-semibold hover:bg-[#FEF2F2] transition text-right cursor-pointer text-[#DC2626]"
                            >
                                <Trash2 className="w-4 h-4" />
                                <span>{deleteLabel}</span>
                            </button>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
