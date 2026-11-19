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
 * طباعة محتوى الجدول بشكل منسق مع رأس الصفحة
 */
export function printTable(title, columns, rows) {
    if (!rows || rows.length === 0) {
        alert('لا توجد بيانات متاحة للطباعة');
        return;
    }

    const headersHtml = columns.map(c => `<th style="border:1px solid #cbd5e1;padding:8px 10px;background:#f8fafc;font-size:12px;font-weight:bold;text-align:right;">${c.label}</th>`).join('');
    const rowsHtml = rows.map((r, i) => {
        const cells = columns.map(c => {
            const val = typeof c.accessor === 'function' ? c.accessor(r) : (r[c.key] ?? '-');
            return `<td style="border:1px solid #e2e8f0;padding:6px 10px;font-size:11px;text-align:right;">${String(val)}</td>`;
        }).join('');
        return `<tr style="background:${i % 2 === 0 ? '#fff' : '#f8fafc'};">${cells}</tr>`;
    }).join('');

    const printWin = window.open('', '_blank', 'width=900,height=700');
    if (!printWin) {
        window.print();
        return;
    }

    printWin.document.write(`
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="utf-8">
            <title>${title}</title>
            <style>
                body { font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif; margin: 20px; direction: rtl; }
                h2 { margin: 0 0 4px 0; color: #1e293b; font-size: 18px; }
                p.meta { color: #64748b; font-size: 12px; margin: 0 0 16px 0; }
                table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                @media print {
                    button { display: none !important; }
                    body { margin: 0; }
                }
            </style>
        </head>
        <body>
            <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #1E6CB6;padding-bottom:10px;margin-bottom:15px;">
                <div>
                    <h2>${title}</h2>
                    <p class="meta">تاريخ الطباعة: ${new Date().toLocaleString('ar-SA')} | عدد السجلات: ${rows.length}</p>
                </div>
                <div style="text-align:left;">
                    <strong style="color:#1E6CB6;font-size:14px;">نظام ERP المحاسبي</strong>
                </div>
            </div>
            <table>
                <thead><tr>${headersHtml}</tr></thead>
                <tbody>${rowsHtml}</tbody>
            </table>
            <script>
                window.onload = function() { window.print(); window.close(); }
            </script>
        </body>
        </html>
    `);
    printWin.document.close();
}

