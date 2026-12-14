/**
 * أدوات التصدير والطباعة المشتركة لجداول ERP
 * تدعم ترميز UTF-8 مع BOM لدعم اللغة العربية في Microsoft Excel
 */

/**
 * تنظيف النص وتجهيزه لملفات CSV مع حماية كاملة من Formula Injection (ADR / OWASP)
 * أي قيمة تبدأ بـ =, +, -, @ تُسبق بفاصلة عليا لمنع تنفيذ الصيغ الخبيثة في Excel
 */
function escapeCsvValue(val) {
    if (val === null || val === undefined) return '""';
    let str = String(val);
    if (str.length > 0 && ['=', '+', '-', '@'].includes(str.charAt(0))) {
        str = "'" + str;
    }
    str = str.replace(/"/g, '""');
    return `"${str}"`;
}

/**
 * تصدير البيانات إلى ملف CSV متوافق مع Excel واللغة العربية
 * @param {string} filename اسم الملف (بدون الامتداد)
 * @param {Array<{key: string, label: string}>} columns الأعمدة
 * @param {Array<Object>} rows الصفوف
 */
export function exportToCsv(filename, columns, rows) {
    if (!rows || rows.length === 0) {
        alert('لا توجد بيانات متاحة للتصدير');
        return;
    }

    const headerLine = columns.map(c => escapeCsvValue(c.label)).join(',');
    const bodyLines = rows.map(row => {
        return columns.map(c => {
            const val = typeof c.accessor === 'function' ? c.accessor(row) : row[c.key];
            return escapeCsvValue(val);
        }).join(',');
    });

    const csvContent = '\uFEFF' + [headerLine, ...bodyLines].join('\r\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', `${filename}_${new Date().toISOString().slice(0, 10)}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
}

/**
 * تصدير البيانات إلى ملف Excel (.xls مع تنسيق HTML مدعوم أصلياً في Excel)
 * @param {string} filename اسم الملف
 * @param {Array<{key: string, label: string}>} columns الأعمدة
 * @param {Array<Object>} rows الصفوف
 */
export function exportToExcel(filename, columns, rows) {
    if (!rows || rows.length === 0) {
        alert('لا توجد بيانات متاحة للتصدير');
        return;
    }

    const tableHeaders = columns.map(c => `<th style="background:#1E6CB6;color:#ffffff;padding:8px;border:1px solid #ddd;font-weight:bold;">${c.label}</th>`).join('');
    const tableRows = rows.map((row, idx) => {
        const bg = idx % 2 === 0 ? '#ffffff' : '#f8fafc';
        const cells = columns.map(c => {
            let val = typeof c.accessor === 'function' ? c.accessor(row) : (row[c.key] ?? '');
            let str = String(val ?? '');
            if (str.length > 0 && ['=', '+', '-', '@'].includes(str.charAt(0))) {
                str = "'" + str;
            }
            return `<td style="padding:6px;border:1px solid #ddd;text-align:right;">${str}</td>`;
        }).join('');
        return `<tr style="background:${bg};">${cells}</tr>`;
    }).join('');

    const template = `
        <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <meta http-equiv="content-type" content="application/vnd.ms-excel; charset=UTF-8">
            <meta name="ProgId" content="Excel.Sheet">
            <!--[if gte mso 9]>
            <xml>
                <x:ExcelWorkbook>
                    <x:ExcelWorksheets>
                        <x:ExcelWorksheet>
                            <x:Name>${filename.slice(0, 31)}</x:Name>
                            <x:WorksheetOptions><x:DisplayRightToLeft/></x:WorksheetOptions>
                        </x:ExcelWorksheet>
                    </x:ExcelWorksheets>
                </x:ExcelWorkbook>
            </xml>
            <![endif]-->
        </head>
        <body dir="rtl">
            <table border="1" style="font-family:'Segoe UI', Tahoma, Arial, sans-serif;font-size:12px;border-collapse:collapse;">
                <thead><tr>${tableHeaders}</tr></thead>
                <tbody>${tableRows}</tbody>
            </table>
        </body>
        </html>
    `;

    const blob = new Blob(['\uFEFF' + template], { type: 'application/vnd.ms-excel;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', `${filename}_${new Date().toISOString().slice(0, 10)}.xls`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
}

/**
 * طباعة محتوى الجدول بشكل منسق بأسلوب شركة رسمي راقٍ مع ترويسة المنشأة
 */
export function printTable(title, columns, rows, summaryRow = null) {
    // دعم الترتيب المعكوس (rows, columns, title) لبعض الشاشات القديمة
    if (Array.isArray(title) && typeof rows === 'string') {
        const actualRows = title;
        const actualTitle = rows;
        const actualCols = Array.isArray(columns)
            ? columns.map((c) => (typeof c === 'string' ? { key: c, label: c } : c))
            : [];
        title = actualTitle;
        columns = actualCols;
        rows = actualRows;
    }

    if (!rows || rows.length === 0) {
        alert('لا توجد بيانات متاحة للطباعة');
        return;
    }

    const printableColumns = (columns || []).filter((c) => c.key !== 'actions' && c.visible !== false);
    const biz = typeof window !== 'undefined' ? (window.__ERP_BUSINESS__ || {}) : {};
    const companyName = biz.name || 'نظام ERP المحاسبي';
    const companyEn = biz.name_en || '';
    const logoSrc = biz.logo ? `/storage/${biz.logo}` : null;

    const metaParts = [];
    if (biz.branch_name) metaParts.push(`الفرع: <strong>${biz.branch_name}</strong>`);
    if (biz.tax_number) metaParts.push(`الرقم الضريبي: <strong>${biz.tax_number}</strong>`);
    if (biz.commercial_register) metaParts.push(`السجل التجاري: <strong>${biz.commercial_register}</strong>`);
    if (biz.phone) metaParts.push(`الهاتف: <strong>${biz.phone}</strong>`);

    const headersHtml = printableColumns
        .map((c) => `<th>${c.label}</th>`)
        .join('');

    const paymentStatusLabels = {
        paid: 'مدفوع',
        partial: 'مدفوع جزئياً',
        unpaid: 'غير مدفوع',
        due: 'غير مدفوع',
    };
    const nowrapKeys = new Set(['date', 'order_number', 'phone', 'payment_status', 'total_amount', 'paid_amount', 'due_amount', 'returns_due']);

    const rowsHtml = rows
        .map((r, i) => {
            const cells = printableColumns
                .map((c) => {
                    let val = typeof c.accessor === 'function' ? c.accessor(r) : (r[c.key] ?? '—');
                    if (c.key === 'payment_status') {
                        const rawStatus = String(val ?? '').toLowerCase();
                        val = paymentStatusLabels[rawStatus] || val;
                    }
                    const content = val === null || val === undefined || val === '' || val === '-' ? '—' : String(val);
                    const statusClass = c.key === 'payment_status'
                        ? ({ paid: 'status-paid', partial: 'status-partial', unpaid: 'status-unpaid', due: 'status-unpaid' }[String(typeof c.accessor === 'function' ? (r.payment_status ?? '') : (r[c.key] ?? '')).toLowerCase()] || '')
                        : '';
                    const direction = ['order_number', 'phone'].includes(c.key) ? ' dir="ltr"' : '';
                    const classes = [nowrapKeys.has(c.key) ? 'nowrap numeric' : '', statusClass].filter(Boolean).join(' ');
                    return `<td class="${classes}"${direction}>${content}</td>`;
                })
                .join('');
            return `<tr class="${i % 2 === 0 ? 'even' : 'odd'}">${cells}</tr>`;
        })
        .join('');

    const effectiveSummary = summaryRow || (printableColumns.some(c => c.summaryValue !== undefined) ? {} : null);
    const summaryCells = effectiveSummary
        ? printableColumns.map((c) => {
            const val = typeof c.summaryAccessor === 'function'
                ? c.summaryAccessor(effectiveSummary)
                : (c.summaryValue !== undefined ? c.summaryValue : (effectiveSummary[c.key] ?? '—'));
            return `<td class="${nowrapKeys.has(c.key) ? 'nowrap numeric' : ''}">${val === null || val === undefined || val === '' ? '—' : String(val)}</td>`;
        }).join('')
        : '';
    const summaryHtml = effectiveSummary ? `<tfoot><tr>${summaryCells}</tr></tfoot>` : '';

    const printWin = window.open('', '_blank', 'width=1050,height=750');
    if (!printWin) {
        window.print();
        return;
    }

    printWin.document.write(`
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="utf-8">
            <title>${title} - ${companyName}</title>
            <style>
                @page { size: auto; margin: 14mm; }
                * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                body {
                    font-family: 'Cairo', 'Segoe UI', Tahoma, Arial, sans-serif;
                    margin: 0;
                    padding: 20px;
                    direction: rtl;
                    color: #0f172a;
                    background: #fff;
                }
                .header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    border-bottom: 3px solid #0B1F3A;
                    padding-bottom: 14px;
                    margin-bottom: 18px;
                }
                .company-info h1 {
                    margin: 0;
                    font-size: 20px;
                    font-weight: 800;
                    color: #0B1F3A;
                }
                .company-en {
                    font-size: 11px;
                    color: #64748b;
                    font-weight: 600;
                    margin-top: 2px;
                }
                .company-meta {
                    margin-top: 6px;
                    font-size: 11px;
                    color: #334155;
                    display: flex;
                    flex-wrap: wrap;
                    gap: 12px;
                }
                .report-badge {
                    text-align: center;
                    background: #f1f5f9;
                    border: 1px solid #cbd5e1;
                    border-radius: 10px;
                    padding: 10px 18px;
                }
                .report-badge h2 {
                    margin: 0;
                    font-size: 15px;
                    font-weight: 800;
                    color: #0B1F3A;
                }
                .report-badge .sub {
                    margin-top: 4px;
                    font-size: 11px;
                    color: #475569;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 8px;
                    font-size: 11.5px;
                }
                thead th {
                    background: #e0ecff;
                    color: #1e3a8a;
                    font-weight: 700;
                    padding: 6px 5px;
                    border: 1px solid #bfdbfe;
                    border-bottom: 1px solid #bfdbfe;
                    text-align: right;
                    white-space: nowrap;
                    font-size: 10.75px;
                }
                tbody td {
                    padding: 6px 5px;
                    font-size: 10.75px;
                    border: 1px solid #cbd5e1;
                    text-align: right;
                    vertical-align: middle;
                }
                tbody tr.odd {
                    background: #f8fafc;
                }
                tbody tr.even {
                    background: #ffffff;
                }
                td.nowrap { white-space: nowrap; }
                td.numeric { font-variant-numeric: tabular-nums; }
                td[dir="ltr"] { direction: ltr; unicode-bidi: isolate; }
                td.status-paid, td.status-partial, td.status-unpaid {
                    display: table-cell;
                    font-weight: 700;
                    text-align: center;
                }
                td.status-paid { background: #dcfce7; color: #166534; }
                td.status-partial { background: #fef9c3; color: #854d0e; }
                td.status-unpaid { background: #fee2e2; color: #991b1b; }
                tfoot td {
                    background: #f8fafc;
                    color: #0f172a;
                    font-weight: 800;
                    border: 1px solid #cbd5e1;
                    padding: 7px 5px;
                    white-space: nowrap;
                }
                .footer {
                    margin-top: 18px;
                    padding-top: 10px;
                    border-top: 1px solid #cbd5e1;
                    display: flex;
                    justify-content: space-between;
                    font-size: 10.5px;
                    color: #64748b;
                }
                @media print {
                    body { padding: 0; }
                    thead { display: table-header-group; }
                    tfoot { display: table-footer-group; }
                    tr, td, th { break-inside: avoid; page-break-inside: avoid; }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="company-info">
                    <h1>${companyName}</h1>
                    ${companyEn ? `<div class="company-en">${companyEn}</div>` : ''}
                    ${metaParts.length ? `<div class="company-meta">${metaParts.join('')}</div>` : ''}
                    ${biz.address ? `<div class="company-meta">العنوان: ${biz.address}</div>` : ''}
                </div>
                <div class="report-badge">
                    <h2>${title}</h2>
                    <div class="sub">تاريخ الطباعة: ${new Date().toLocaleString('ar-SA')} &nbsp;|&nbsp; السجلات: ${rows.length}</div>
                </div>
                ${logoSrc ? `<img src="${logoSrc}" alt="${companyName}" style="max-height:60px;max-width:120px;object-fit:contain;" />` : ''}
            </div>

            <table>
                <thead><tr>${headersHtml}</tr></thead>
                <tbody>${rowsHtml}</tbody>
                ${summaryHtml}
            </table>

            <div class="footer">
                <span>${companyName} — مستخرج آلي من النظام المحاسبي</span>
                <span>عدد السجلات المطبوعة: ${rows.length}</span>
            </div>

            <script>
                window.onload = function() {
                    setTimeout(function() { window.print(); window.close(); }, 150);
                };
            </script>
        </body>
        </html>
    `);
    printWin.document.close();
}

