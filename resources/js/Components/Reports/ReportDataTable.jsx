import React, { useMemo, useState } from 'react';
import { ArrowDown, ArrowUp, Columns, Download, Search } from 'lucide-react';
import { exportRowsToCsv, formatSar } from './formatters';

export default function ReportDataTable({
    columns = [],
    rows = [],
    totals = null,
    exportFilename = 'report',
    emptyMessage = 'لا توجد بيانات مطابقة للفلاتر المحددة.',
    initialPageSize = 25,
}) {
    const [search, setSearch] = useState('');
    const [pageSize, setPageSize] = useState(initialPageSize);
    const [page, setPage] = useState(1);
    const [sortKey, setSortKey] = useState(null);
    const [sortDir, setSortDir] = useState('asc');
    const [hiddenCols, setHiddenCols] = useState(() => new Set());
    const [showColMenu, setShowColMenu] = useState(false);

    const visibleColumns = useMemo(
        () => columns.filter((c) => !hiddenCols.has(c.key)),
        [columns, hiddenCols]
    );

    const filteredRows = useMemo(() => {
        const q = search.trim().toLowerCase();
        if (!q) return rows;
        return rows.filter((row) =>
            visibleColumns.some((col) => {
                const val = row[col.key];
                return val !== null && val !== undefined && String(val).toLowerCase().includes(q);
            })
        );
    }, [rows, search, visibleColumns]);

    const sortedRows = useMemo(() => {
        if (!sortKey) return filteredRows;
        return [...filteredRows].sort((a, b) => {
            const av = a[sortKey] ?? '';
            const bv = b[sortKey] ?? '';
            const an = Number(av);
            const bn = Number(bv);
            let cmp = 0;
            if (!Number.isNaN(an) && !Number.isNaN(bn) && av !== '' && bv !== '') {
                cmp = an - bn;
            } else {
                cmp = String(av).localeCompare(String(bv), 'ar');
            }
            return sortDir === 'asc' ? cmp : -cmp;
        });
    }, [filteredRows, sortKey, sortDir]);

    const totalPages = Math.max(1, Math.ceil(sortedRows.length / pageSize));
    const safePage = Math.min(page, totalPages);
    const pagedRows = useMemo(() => {
        const start = (safePage - 1) * pageSize;
        return sortedRows.slice(start, start + pageSize);
    }, [sortedRows, safePage, pageSize]);

    const toggleSort = (key) => {
        if (sortKey === key) {
            setSortDir((d) => (d === 'asc' ? 'desc' : 'asc'));
        } else {
            setSortKey(key);
            setSortDir('asc');
        }
    };

    const toggleColumn = (key) => {
        setHiddenCols((prev) => {
            const next = new Set(prev);
            if (next.has(key)) next.delete(key);
            else if (columns.length - next.size > 1) next.add(key);
            return next;
        });
    };

    return (
        <div className={`bg-white border border-[#D5DEE8] rounded-xl overflow-hidden ${columns.length > 7 ? 'print-landscape' : ''}`}>
            {/* Toolbar */}
            <div className="p-3 border-b border-[#D5DEE8] flex flex-wrap items-center justify-between gap-2 print:hidden">
                <div className="flex items-center gap-2">
                    <select
                        value={pageSize}
                        onChange={(e) => {
                            setPageSize(Number(e.target.value));
                            setPage(1);
                        }}
                        className="h-8 px-2 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A] bg-white"
                    >
                        {[10, 25, 50, 100].map((n) => (
                            <option key={n} value={n}>
                                عرض {n}
                            </option>
                        ))}
                    </select>

                    <button
                        type="button"
                        onClick={() => exportRowsToCsv(exportFilename, visibleColumns, sortedRows)}
                        className="inline-flex items-center gap-1 h-8 px-2.5 border border-[#D5DEE8] rounded-lg text-xs font-semibold text-[#0B1F3A] hover:bg-slate-50 cursor-pointer"
                    >
                        <Download className="w-3.5 h-3.5 text-[#FF6A00]" />
                        <span>CSV</span>
                    </button>

                    <div className="relative">
                        <button
                            type="button"
                            onClick={() => setShowColMenu((s) => !s)}
                            className="inline-flex items-center gap-1 h-8 px-2.5 border border-[#D5DEE8] rounded-lg text-xs font-semibold text-[#0B1F3A] hover:bg-slate-50 cursor-pointer"
                        >
                            <Columns className="w-3.5 h-3.5" />
                            <span>الأعمدة</span>
                        </button>
                        {showColMenu && (
                            <div className="absolute right-0 mt-1 w-48 bg-white border border-[#D5DEE8] rounded-lg shadow-lg p-2 z-20 space-y-1">
                                {columns.map((c) => (
                                    <label key={c.key} className="flex items-center gap-2 text-xs text-[#0B1F3A] cursor-pointer">
                                        <input
                                            type="checkbox"
                                            checked={!hiddenCols.has(c.key)}
                                            onChange={() => toggleColumn(c.key)}
                                        />
                                        <span>{c.label}</span>
                                    </label>
                                ))}
                            </div>
                        )}
                    </div>
                </div>

                <div className="relative">
                    <Search className="w-3.5 h-3.5 text-[#64748B] absolute right-2.5 top-2.5" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => {
                            setSearch(e.target.value);
                            setPage(1);
                        }}
                        placeholder="بحث سريع..."
                        className="h-8 pr-8 pl-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A] focus:outline-none focus:border-[#FF6A00]"
                    />
                </div>
            </div>

            {/* Table */}
            <div className="overflow-x-auto">
                <table className="w-full text-xs text-right">
                    <thead className="bg-[#0B1F3A] text-white">
                        <tr>
                            {visibleColumns.map((col) => (
                                <th
                                    key={col.key}
                                    onClick={() => col.sortable !== false && toggleSort(col.key)}
                                    className={`px-3 py-2.5 font-semibold whitespace-nowrap ${
                                        col.sortable !== false ? 'cursor-pointer select-none hover:bg-[#142F54]' : ''
                                    }`}
                                >
                                    <div className="inline-flex items-center gap-1">
                                        <span>{col.label}</span>
                                        {sortKey === col.key &&
                                            (sortDir === 'asc' ? (
                                                <ArrowUp className="w-3 h-3 text-[#FF6A00]" />
                                            ) : (
                                                <ArrowDown className="w-3 h-3 text-[#FF6A00]" />
                                            ))}
                                    </div>
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-[#E2E8F0]">
                        {pagedRows.length === 0 ? (
                            <tr>
                                <td colSpan={visibleColumns.length} className="px-4 py-8 text-center text-[#64748B]">
                                    {emptyMessage}
                                </td>
                            </tr>
                        ) : (
                            pagedRows.map((row, rIdx) => (
                                <tr key={row.id ?? rIdx} className="hover:bg-slate-50">
                                    {visibleColumns.map((col) => {
                                        const raw = row[col.key];
                                        let content = raw ?? '—';
                                        let cls = 'px-3 py-2.5 whitespace-nowrap text-[#0B1F3A]';

                                        if (typeof col.render === 'function') {
                                            content = col.render(row);
                                        } else if (col.type === 'currency') {
                                            content = formatSar(raw);
                                            const n = Number(raw);
                                            if (!Number.isNaN(n)) {
                                                if (col.highlightSign) {
                                                    cls += n < 0 ? ' text-rose-700 font-semibold' : n > 0 ? ' text-emerald-700 font-semibold' : '';
                                                }
                                            }
                                        }

                                        return (
                                            <td key={col.key} className={cls}>
                                                {content}
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))
                        )}
                    </tbody>
                    {totals && pagedRows.length > 0 && (
                        <tfoot className="bg-slate-100 font-bold text-[#0B1F3A] border-t-2 border-[#0B1F3A]">
                            <tr>
                                {visibleColumns.map((col, idx) => (
                                    <td key={col.key} className="px-3 py-2.5 whitespace-nowrap">
                                        {idx === 0 && totals[col.key] === undefined
                                            ? 'الإجمالي'
                                            : col.type === 'currency' && totals[col.key] !== undefined
                                            ? formatSar(totals[col.key])
                                            : totals[col.key] ?? ''}
                                    </td>
                                ))}
                            </tr>
                        </tfoot>
                    )}
                </table>
            </div>

            {/* Pagination */}
            <div className="p-3 border-t border-[#D5DEE8] flex flex-wrap items-center justify-between gap-2 text-xs text-[#64748B] print:hidden">
                <span>
                    عرض {sortedRows.length === 0 ? 0 : (safePage - 1) * pageSize + 1} إلى{' '}
                    {Math.min(safePage * pageSize, sortedRows.length)} من {sortedRows.length} سجل
                </span>
                <div className="flex items-center gap-1">
                    <button
                        type="button"
                        disabled={safePage <= 1}
                        onClick={() => setPage((p) => Math.max(1, p - 1))}
                        className="px-2.5 py-1 border border-[#D5DEE8] rounded-md disabled:opacity-40 cursor-pointer"
                    >
                        السابق
                    </button>
                    <span className="px-2 font-semibold text-[#0B1F3A]">
                        {safePage} / {totalPages}
                    </span>
                    <button
                        type="button"
                        disabled={safePage >= totalPages}
                        onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
                        className="px-2.5 py-1 border border-[#D5DEE8] rounded-md disabled:opacity-40 cursor-pointer"
                    >
                        التالي
                    </button>
                </div>
            </div>
        </div>
    );
}
