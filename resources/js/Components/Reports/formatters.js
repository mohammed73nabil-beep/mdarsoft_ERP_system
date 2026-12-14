export function formatSar(value, showCurrency = true) {
    if (value === null || value === undefined || value === '') return '—';
    const num = Number(value);
    if (Number.isNaN(num)) return String(value);
    const formatted = new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(num);
    return showCurrency ? `${formatted} SAR` : formatted;
}

export function formatNumber(value, decimals = 2) {
    if (value === null || value === undefined || value === '') return '—';
    const num = Number(value);
    if (Number.isNaN(num)) return String(value);
    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(num);
}

export function sanitizeCsvCell(value) {
    const str = value === null || value === undefined ? '' : String(value);
    const neutralized = /^[=+\-@\t\r]/.test(str) ? `'${str}` : str;
    return `"${neutralized.replace(/"/g, '""')}"`;
}

export function exportRowsToCsv(filename, columns, rows) {
    const header = columns.map((c) => sanitizeCsvCell(c.label)).join(',');
    const body = rows.map((row) =>
        columns.map((c) => sanitizeCsvCell(typeof c.exportValue === 'function' ? c.exportValue(row) : row[c.key])).join(',')
    );
    const csv = '\uFEFF' + [header, ...body].join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename.endsWith('.csv') ? filename : `${filename}.csv`;
    a.click();
    URL.revokeObjectURL(url);
}
