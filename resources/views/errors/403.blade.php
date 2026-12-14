<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 - غير مصرح لك</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(15, 23, 42, 0.58);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
        }

        .alert-modal {
            width: 100%;
            max-width: 400px;
            background: #ffffff;
            border-radius: 18px;
            border: 2px solid #fecaca;
            box-shadow: 0 24px 48px -12px rgba(220, 38, 38, 0.28), 0 8px 20px rgba(15, 23, 42, 0.18);
            overflow: hidden;
            animation: popIn 0.22s cubic-bezier(0.16, 1, 0.3, 1);
            text-align: center;
        }

        @keyframes popIn {
            from {
                opacity: 0;
                transform: scale(0.92) translateY(8px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        .alert-strip {
            height: 6px;
            background: linear-gradient(90deg, #dc2626, #ef4444, #b91c1c);
        }

        .alert-body {
            padding: 26px 24px 22px;
        }

        .icon-wrap {
            width: 60px;
            height: 60px;
            margin: 0 auto 14px;
            border-radius: 50%;
            background: #fef2f2;
            border: 2px solid #fecaca;
            color: #dc2626;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 0 6px rgba(239, 68, 68, 0.12);
        }

        .badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 999px;
            background: #fee2e2;
            color: #b91c1c;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        h1 {
            font-size: 19px;
            font-weight: 800;
            color: #991b1b;
            margin-bottom: 8px;
        }

        p {
            font-size: 13px;
            line-height: 1.7;
            color: #475569;
            margin-bottom: 20px;
        }

        .actions {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .btn {
            flex: 1;
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: all 0.15s ease;
            font-family: inherit;
        }

        .btn-danger {
            background: #dc2626;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.25);
        }

        .btn-danger:hover {
            background: #b91c1c;
        }

        .btn-ghost {
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
        }

        .btn-ghost:hover {
            background: #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="alert-modal" role="alertdialog" aria-modal="true" aria-labelledby="err-title">
        <div class="alert-strip"></div>
        <div class="alert-body">
            <div class="icon-wrap" aria-hidden="true">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
            </div>
            <span class="badge">تنبيه أمني • 403</span>
            <h1 id="err-title">غير مصرح لك بالوصول</h1>
            <p>
                ليس لديك الصلاحية الكافية لتنفيذ هذا الإجراء أو عرض هذه الصفحة. يرجى مراجعة مدير النظام.
            </p>
            <div class="actions">
                <button type="button" class="btn btn-danger" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '/'; }">
                    رجوع
                </button>
                <a href="/" class="btn btn-ghost">الرئيسية</a>
            </div>
        </div>
    </div>
</body>
</html>
