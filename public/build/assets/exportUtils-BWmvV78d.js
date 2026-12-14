function k(r){if(r==null)return'""';let e=String(r);return e.length>0&&["=","+","-","@"].includes(e.charAt(0))&&(e="'"+e),e=e.replace(/"/g,'""'),`"${e}"`}function C(r,e,n){if(!n||n.length===0){alert("لا توجد بيانات متاحة للتصدير");return}const g=e.map(a=>k(a.label)).join(","),d=n.map(a=>e.map(u=>{const h=typeof u.accessor=="function"?u.accessor(a):a[u.key];return k(h)}).join(",")),o="\uFEFF"+[g,...d].join(`\r
`),l=new Blob([o],{type:"text/csv;charset=utf-8;"}),c=URL.createObjectURL(l),s=document.createElement("a");s.setAttribute("href",c),s.setAttribute("download",`${r}_${new Date().toISOString().slice(0,10)}.csv`),document.body.appendChild(s),s.click(),document.body.removeChild(s),URL.revokeObjectURL(c)}function L(r,e,n){if(!n||n.length===0){alert("لا توجد بيانات متاحة للتصدير");return}const g=e.map(a=>`<th style="background:#1E6CB6;color:#ffffff;padding:8px;border:1px solid #ddd;font-weight:bold;">${a.label}</th>`).join(""),d=n.map((a,u)=>{const h=u%2===0?"#ffffff":"#f8fafc",y=e.map(x=>{let b=typeof x.accessor=="function"?x.accessor(a):a[x.key]??"",m=String(b??"");return m.length>0&&["=","+","-","@"].includes(m.charAt(0))&&(m="'"+m),`<td style="padding:6px;border:1px solid #ddd;text-align:right;">${m}</td>`}).join("");return`<tr style="background:${h};">${y}</tr>`}).join(""),o=`
        <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <meta http-equiv="content-type" content="application/vnd.ms-excel; charset=UTF-8">
            <meta name="ProgId" content="Excel.Sheet">
            <!--[if gte mso 9]>
            <xml>
                <x:ExcelWorkbook>
                    <x:ExcelWorksheets>
                        <x:ExcelWorksheet>
                            <x:Name>${r.slice(0,31)}</x:Name>
                            <x:WorksheetOptions><x:DisplayRightToLeft/></x:WorksheetOptions>
                        </x:ExcelWorksheet>
                    </x:ExcelWorksheets>
                </x:ExcelWorkbook>
            </xml>
            <![endif]-->
        </head>
        <body dir="rtl">
            <table border="1" style="font-family:'Segoe UI', Tahoma, Arial, sans-serif;font-size:12px;border-collapse:collapse;">
                <thead><tr>${g}</tr></thead>
                <tbody>${d}</tbody>
            </table>
        </body>
        </html>
    `,l=new Blob(["\uFEFF"+o],{type:"application/vnd.ms-excel;charset=utf-8"}),c=URL.createObjectURL(l),s=document.createElement("a");s.setAttribute("href",c),s.setAttribute("download",`${r}_${new Date().toISOString().slice(0,10)}.xls`),document.body.appendChild(s),s.click(),document.body.removeChild(s),URL.revokeObjectURL(c)}function R(r,e,n,g=null){if(Array.isArray(r)&&typeof n=="string"){const t=r,p=n,w=Array.isArray(e)?e.map(i=>typeof i=="string"?{key:i,label:i}:i):[];r=p,e=w,n=t}if(!n||n.length===0){alert("لا توجد بيانات متاحة للطباعة");return}const d=(e||[]).filter(t=>t.key!=="actions"&&t.visible!==!1),o=typeof window<"u"?window.__ERP_BUSINESS__||{}:{},l=o.name||"نظام ERP المحاسبي",c=o.name_en||"",s=o.logo?`/storage/${o.logo}`:null,a=[];o.branch_name&&a.push(`الفرع: <strong>${o.branch_name}</strong>`),o.tax_number&&a.push(`الرقم الضريبي: <strong>${o.tax_number}</strong>`),o.commercial_register&&a.push(`السجل التجاري: <strong>${o.commercial_register}</strong>`),o.phone&&a.push(`الهاتف: <strong>${o.phone}</strong>`);const u=d.map(t=>`<th>${t.label}</th>`).join(""),h={paid:"مدفوع",partial:"مدفوع جزئياً",unpaid:"غير مدفوع",due:"غير مدفوع"},y=new Set(["date","order_number","phone","payment_status","total_amount","paid_amount","due_amount","returns_due"]),x=n.map((t,p)=>{const w=d.map(i=>{let f=typeof i.accessor=="function"?i.accessor(t):t[i.key]??"—";if(i.key==="payment_status"){const E=String(f??"").toLowerCase();f=h[E]||f}const _=f==null||f===""||f==="-"?"—":String(f),S=i.key==="payment_status"&&{paid:"status-paid",partial:"status-partial",unpaid:"status-unpaid",due:"status-unpaid"}[String(typeof i.accessor=="function"?t.payment_status??"":t[i.key]??"").toLowerCase()]||"",j=["order_number","phone"].includes(i.key)?' dir="ltr"':"";return`<td class="${[y.has(i.key)?"nowrap numeric":"",S].filter(Boolean).join(" ")}"${j}>${_}</td>`}).join("");return`<tr class="${p%2===0?"even":"odd"}">${w}</tr>`}).join(""),b=g||(d.some(t=>t.summaryValue!==void 0)?{}:null),m=b?d.map(t=>{const p=typeof t.summaryAccessor=="function"?t.summaryAccessor(b):t.summaryValue!==void 0?t.summaryValue:b[t.key]??"—";return`<td class="${y.has(t.key)?"nowrap numeric":""}">${p==null||p===""?"—":String(p)}</td>`}).join(""):"",v=b?`<tfoot><tr>${m}</tr></tfoot>`:"",$=window.open("","_blank","width=1050,height=750");if(!$){window.print();return}$.document.write(`
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="utf-8">
            <title>${r} - ${l}</title>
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
                    <h1>${l}</h1>
                    ${c?`<div class="company-en">${c}</div>`:""}
                    ${a.length?`<div class="company-meta">${a.join("")}</div>`:""}
                    ${o.address?`<div class="company-meta">العنوان: ${o.address}</div>`:""}
                </div>
                <div class="report-badge">
                    <h2>${r}</h2>
                    <div class="sub">تاريخ الطباعة: ${new Date().toLocaleString("ar-SA")} &nbsp;|&nbsp; السجلات: ${n.length}</div>
                </div>
                ${s?`<img src="${s}" alt="${l}" style="max-height:60px;max-width:120px;object-fit:contain;" />`:""}
            </div>

            <table>
                <thead><tr>${u}</tr></thead>
                <tbody>${x}</tbody>
                ${v}
            </table>

            <div class="footer">
                <span>${l} — مستخرج آلي من النظام المحاسبي</span>
                <span>عدد السجلات المطبوعة: ${n.length}</span>
            </div>

            <script>
                window.onload = function() {
                    setTimeout(function() { window.print(); window.close(); }, 150);
                };
            <\/script>
        </body>
        </html>
    `),$.document.close()}export{L as a,C as e,R as p};
