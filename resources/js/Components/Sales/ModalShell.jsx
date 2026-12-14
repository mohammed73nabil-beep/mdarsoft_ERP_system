import React from 'react';

/**
 * ModalShell — هيكل المودال (ADR-45: Tokens)
 * شريط رأس أزرق مؤسسي عبر var(--color-header-bg) + نص أبيض عبر var(--color-header-text) + زر X
 * @param {boolean} open - هل المودال مفتوح؟
 * @param {function} onClose - دالة الإغلاق
 * @param {string} title - عنوان المودال
 * @param {React.ReactNode} children - محتوى المودال
 * @param {string} [maxWidth='max-w-lg'] - عرض المودال
 */
export default function ModalShell({ open, isOpen, onClose, title, children, maxWidth = 'max-w-lg' }) {
    const isVisible = Boolean(open ?? isOpen);
    if (!isVisible) return null;

    return (
        <div
            className="fixed inset-0 z-50 flex items-start justify-center p-4 overflow-y-auto"
            style={{ background: 'rgba(0,0,0,0.45)' }}
            onClick={e => { if (e.target === e.currentTarget) onClose?.(); }}
        >
            <div className={`my-auto bg-white rounded-2xl shadow-xl w-full ${maxWidth} animate-fade-in-up overflow-hidden max-h-[90vh] flex flex-col`}>
                {/* رأس المودال */}
                <div
                    className="flex items-center justify-between px-5 py-4"
                    style={{
                        background: 'var(--color-header-bg)',
                        color: 'var(--color-header-text)',
                    }}
                >
                    <h2 className="text-sm font-bold" style={{ color: 'var(--color-header-text)' }}>
                        {title}
                    </h2>
                    <button
                        onClick={onClose}
                        className="rounded-lg p-1 transition"
                        style={{ color: 'var(--color-header-text)', opacity: 0.8 }}
                        onMouseEnter={e => (e.currentTarget.style.opacity = '1')}
                        onMouseLeave={e => (e.currentTarget.style.opacity = '0.8')}
                        aria-label="إغلاق"
                    >
                        ✕
                    </button>
                </div>
                {/* محتوى المودال */}
                <div className="p-5 overflow-y-auto">{children}</div>
            </div>
        </div>
    );
}

