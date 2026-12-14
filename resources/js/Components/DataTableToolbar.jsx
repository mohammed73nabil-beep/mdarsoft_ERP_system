import React, { useState, useRef, useEffect } from 'react';
import {
    FileSpreadsheet,
    FileText,
    Printer,
    SlidersHorizontal,
    Check,
    ChevronDown,
    Download
} from 'lucide-react';
import { exportToCsv, exportToExcel, printTable } from '@/utils/exportUtils';

/**
 * شريط أدوات القوائم المشتركة (تصدير CSV, Excel, طباعة, رؤية الأعمدة, عدد الإدخالات)
 *
 * @param {Object} props
 * @param {string} props.title عنوان التقرير/الشاشة
 * @param {string} props.filename بادئة اسم ملف التصدير
 * @param {Array<Object>} props.columns قائمة الأعمدة [{ key, label, visible: bool, accessor?: fn }]
 * @param {Function} props.onToggleColumn دالة تبديل رؤية عمود: (key) => void
 * @param {Array<Object>} props.rows صفوف البيانات الحالية
 * @param {number} props.perPage عدد الإدخالات الحالي
 * @param {Function} props.onPerPageChange دالة تغيير عدد الإدخالات: (perPage) => void
 * @param {string} [props.serverExportUrl] رابط اختياري للتصدير من الخادم للبيانات الكاملة
 */
export default function DataTableToolbar({
    title = 'قائمة البيانات',
    filename = 'export',
    columns = [],
    onToggleColumn,
    rows = [],
    perPage = 15,
    onPerPageChange,
    serverExportUrl = null,
}) {
    const [columnsMenuOpen, setColumnsMenuOpen] = useState(false);
    const [exportMenuOpen, setExportMenuOpen] = useState(false);
    const menuRef = useRef(null);

    // إغلاق القوائم عند النقر خارجها
    useEffect(() => {
        function handleClickOutside(event) {
            if (menuRef.current && !menuRef.current.contains(event.target)) {
                setColumnsMenuOpen(false);
                setExportMenuOpen(false);
            }
        }
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    // الأعمدة الظاهرة فقط للتصدير
    const visibleColumns = columns.filter(c => c.visible !== false);

    const handleCsvExport = () => {
        if (serverExportUrl) {
            window.location.href = `${serverExportUrl}${serverExportUrl.includes('?') ? '&' : '?'}export=csv`;
        } else {
            exportToCsv(filename, visibleColumns, rows);
        }
        setExportMenuOpen(false);
    };

    const handleExcelExport = () => {
        if (serverExportUrl) {
            window.location.href = `${serverExportUrl}${serverExportUrl.includes('?') ? '&' : '?'}export=excel`;
        } else {
            exportToExcel(filename, visibleColumns, rows);
        }
        setExportMenuOpen(false);
    };

    const handlePrint = () => {
        printTable(title, visibleColumns.filter(c => c.key !== 'actions'), rows);
    };

    return (
        <div ref={menuRef} className="flex flex-wrap items-center justify-between gap-3 py-2.5 px-3 bg-slate-50/80 border-b border-slate-200/90 text-xs print:hidden">
            {/* جانب عدد الإدخالات Per Page Selector */}
            <div className="flex items-center gap-2">
                <span className="text-slate-600 font-semibold text-[11px]">عرض:</span>
                <select
                    value={perPage}
                    onChange={(e) => onPerPageChange && onPerPageChange(Number(e.target.value))}
                    className="bg-white border border-slate-200 rounded-lg px-2.5 py-1 text-xs text-slate-700 font-bold focus:ring-1 outline-none transition cursor-pointer shadow-2xs"
                    style={{ borderColor: 'var(--color-border)', color: 'var(--color-text-primary)' }}
                >
                    <option value={10}>10 مُدخلات</option>
                    <option value={15}>15 مُدخل</option>
                    <option value={25}>25 مُدخل</option>
                    <option value={50}>50 مُدخل</option>
                    <option value={100}>100 مُدخل</option>
                </select>
            </div>

            {/* جانب أزرار الإجراءات المشتركة */}
            <div className="flex items-center gap-1.5 flex-wrap">
                {/* زر تصدير CSV */}
                <button
                    type="button"
                    onClick={handleCsvExport}
                    className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 shadow-2xs font-bold transition text-xs"
                    title="تصدير إلى ملف CSV"
                >
                    <FileText className="w-3.5 h-3.5" style={{ color: 'var(--color-action)' }} />
                    <span>CSV</span>
                </button>

                {/* زر تصدير Excel */}
                <button
                    type="button"
                    onClick={handleExcelExport}
                    className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 shadow-2xs font-bold transition text-xs"
                    title="تصدير إلى جدول Excel"
                >
                    <FileSpreadsheet className="w-3.5 h-3.5" style={{ color: 'var(--color-success)' }} />
                    <span>Excel</span>
                </button>

                {/* زر الطباعة */}
                <button
                    type="button"
                    onClick={handlePrint}
                    className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 shadow-2xs font-bold transition text-xs"
                    title="طباعة الجدول"
                >
                    <Printer className="w-3.5 h-3.5" style={{ color: 'var(--color-text-secondary)' }} />
                    <span>طباعة</span>
                </button>

                {/* زر رؤية الأعمدة Dropdown */}
                {columns && columns.length > 0 && onToggleColumn && (
                    <div className="relative">
                        <button
                            type="button"
                            onClick={() => setColumnsMenuOpen(!columnsMenuOpen)}
                            className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border shadow-2xs font-bold transition text-xs"
                            style={columnsMenuOpen ? {
                                background: 'var(--color-action)',
                                color: '#FFFFFF',
                                borderColor: 'var(--color-action)',
                            } : {
                                background: '#FFFFFF',
                                color: 'var(--color-text-primary)',
                                borderColor: 'var(--color-border)',
                            }}
                            title="تحديد رؤية الأعمدة"
                        >
                            <SlidersHorizontal className="w-3.5 h-3.5" />
                            <span>رؤية الأعمدة</span>
                            <ChevronDown className="w-3 h-3 opacity-70" />
                        </button>

                        {columnsMenuOpen && (
                            <div className="absolute left-0 sm:right-auto sm:left-0 mt-1 w-56 bg-white border border-slate-200 rounded-xl shadow-xl z-50 py-1.5 text-right animate-fade-in">
                                <div className="px-3 py-1.5 border-b border-slate-100 text-[11px] font-bold text-slate-500">
                                    تحديد الأعمدة الظاهرة:
                                </div>
                                <div className="max-h-60 overflow-y-auto py-1">
                                    {columns.map((col) => {
                                        const isVisible = col.visible !== false;
                                        return (
                                            <button
                                                key={col.key}
                                                type="button"
                                                onClick={() => onToggleColumn(col.key)}
                                                className="w-full flex items-center justify-between px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-50 transition"
                                            >
                                                <span className="font-medium">{col.label}</span>
                                                <div
                                                    className="w-4 h-4 rounded flex items-center justify-center border transition"
                                                    style={isVisible ? {
                                                        background: 'var(--color-action)',
                                                        borderColor: 'var(--color-action)',
                                                        color: '#FFFFFF',
                                                    } : {
                                                        borderColor: 'var(--color-border)',
                                                        background: '#FFFFFF',
                                                    }}
                                                >
                                                    {isVisible && <Check className="w-3 h-3 stroke-[3]" />}
                                                </div>
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>
                        )}
                    </div>
                )}
            </div>
        </div>
    );
}

