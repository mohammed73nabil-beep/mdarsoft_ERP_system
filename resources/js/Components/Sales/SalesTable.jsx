import React from 'react';
import DataTableToolbar from '@/Components/DataTableToolbar';

/**
 * SalesTable — جدول بيانات مبيعات مشترك (ADR-45: Tokens)
 * يغلّف DataTableToolbar + الجدول + Empty State
 *
 * @param {string} title - عنوان الجدول (للطباعة والتصدير)
 * @param {string} filename - اسم ملف التصدير
 * @param {Array} columns - تعريف الأعمدة [{key, label, visible, accessor}]
 * @param {function} onToggleColumn
 * @param {Array} rows - بيانات الصفحة الحالية
 * @param {number} perPage
 * @param {function} onPerPageChange
 * @param {string} [serverExportUrl]
 * @param {React.ReactNode} emptyIcon - أيقونة حالة الفراغ
 * @param {string} emptyText - نص حالة الفراغ
 * @param {React.ReactNode} children - محتوى tbody (الصفوف)
 * @param {function} isColVisible - دالة رؤية العمود
 */
export default function SalesTable({
    title,
    filename,
    columns,
    onToggleColumn,
    rows,
    perPage,
    onPerPageChange,
    serverExportUrl,
    emptyIcon: EmptyIcon,
    emptyText = 'لا توجد بيانات.',
    children,
    isColVisible,
}) {
    const visibleCount = columns.filter(c => c.visible !== false).length;

    return (
        <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden mb-6">
            <DataTableToolbar
                title={title}
                filename={filename}
                columns={columns}
                onToggleColumn={onToggleColumn}
                rows={rows}
                perPage={perPage}
                onPerPageChange={onPerPageChange}
                serverExportUrl={serverExportUrl}
            />
            <div className="overflow-x-auto">
                <table className="w-full text-right text-xs">
                    <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                        <tr>
                            {columns.map(col =>
                                isColVisible(col.key) ? (
                                    <th
                                        key={col.key}
                                        className={`px-4 py-3 ${col.align === 'center' ? 'text-center' : col.align === 'left' ? 'text-left' : ''}`}
                                    >
                                        {col.label}
                                    </th>
                                ) : null
                            )}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 bg-white">
                        {!rows || rows.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={visibleCount}
                                    className="px-4 py-12 text-center text-slate-500 font-medium"
                                >
                                    {EmptyIcon && (
                                        <EmptyIcon className="w-10 h-10 mx-auto text-slate-400 mb-2 opacity-50" />
                                    )}
                                    {emptyText}
                                </td>
                            </tr>
                        ) : (
                            children
                        )}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

