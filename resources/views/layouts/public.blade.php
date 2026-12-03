<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Опрос') — {{ config('app.name') }}</title>
    <style>
        :root {
            --bg: #f3f6fb;
            --surface: #ffffff;
            --border: #d9e1ec;
            --text: #111827;
            --muted: #6b7280;
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --danger: #dc2626;
            --danger-bg: #fef2f2;
            --success: #16a34a;
            --success-bg: #f0fdf4;
            --radius: 10px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.55;
            padding: 28px 16px;
        }
        .poll-shell {
            max-width: 760px;
            margin: 0 auto;
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
            margin-bottom: 18px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }
        .category-pill {
            display: inline-block;
            background: #e0ecff;
            color: #1e40af;
            font-size: 12px;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 999px;
            margin-bottom: 8px;
        }
        h1 { margin: 0 0 8px; font-size: 24px; }
        .description { color: #374151; margin: 0; white-space: pre-line; }
        .question-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 14px;
        }
        .question-title { font-weight: 600; font-size: 16px; margin-bottom: 10px; }
        .required-mark { color: var(--danger); margin-left: 3px; }
        .question-hint { color: var(--muted); font-size: 13px; margin-bottom: 10px; }
        .option-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 10px;
            border: 1px solid var(--border);
            border-radius: 8px;
            margin-bottom: 8px;
            cursor: pointer;
        }
        .option-item:hover { background: #f8fafc; }
        .scale-row {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .scale-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 42px;
            height: 40px;
            border: 1px solid var(--border);
            border-radius: 8px;
            cursor: pointer;
            padding: 0 10px;
            font-weight: 500;
        }
        .scale-pill input { margin-right: 5px; }
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 20px;
            border-radius: 8px;
            border: none;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            background: var(--primary);
            color: #fff;
        }
        .btn:hover:not(:disabled) { background: var(--primary-hover); }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .error-text { color: var(--danger); font-size: 13px; margin-top: 6px; }
        .alert-danger {
            background: var(--danger-bg);
            border: 1px solid #fecaca;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
        }
        .alert-success {
            background: var(--success-bg);
            border: 1px solid #bbf7d0;
            color: #166534;
            padding: 16px;
            border-radius: 8px;
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="poll-shell">
    @yield('content')
</div>
@stack('scripts')
</body>
</html>
