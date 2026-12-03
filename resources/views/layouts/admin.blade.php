<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Админ-панель') — {{ config('app.name') }}</title>
    <style>
        :root {
            --bg: #f4f6f9;
            --surface: #ffffff;
            --border: #dce1e8;
            --text: #1f2937;
            --muted: #6b7280;
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --danger: #dc2626;
            --danger-bg: #fef2f2;
            --success: #16a34a;
            --success-bg: #f0fdf4;
            --warning: #d97706;
            --warning-bg: #fffbeb;
            --info: #0284c7;
            --info-bg: #f0f9ff;
            --radius: 8px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
        }
        a { color: var(--primary); text-decoration: none; }
        a:hover { text-decoration: underline; }
        .topbar {
            background: #111827;
            color: #fff;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 58px;
            gap: 16px;
        }
        .topbar-brand {
            font-weight: 700;
            font-size: 18px;
            color: #fff;
            text-decoration: none;
            white-space: nowrap;
        }
        .topbar-nav {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .topbar-nav a {
            color: #d1d5db;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 14px;
            text-decoration: none;
        }
        .topbar-nav a:hover, .topbar-nav a.active {
            background: rgba(255, 255, 255, 0.14);
            color: #fff;
        }
        .topbar-user {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            color: #d1d5db;
            white-space: nowrap;
        }
        .container {
            max-width: 1200px;
            margin: 24px auto;
            padding: 0 20px;
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }
        .page-header h1 {
            margin: 0;
            font-size: 22px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 6px;
            border: 1px solid transparent;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            background: #e5e7eb;
            color: var(--text);
            line-height: 1.3;
        }
        .btn:hover { text-decoration: none; filter: brightness(0.95); }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover { background: var(--primary-hover); }
        .btn-danger { background: var(--danger); color: #fff; }
        .btn-warning { background: var(--warning); color: #fff; }
        .btn-success { background: var(--success); color: #fff; }
        .btn-outline { background: #fff; border-color: var(--border); color: var(--text); }
        .btn-sm { padding: 5px 10px; font-size: 13px; }
        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 16px;
            border: 1px solid transparent;
            font-size: 14px;
        }
        .alert-success { background: var(--success-bg); border-color: #bbf7d0; color: #166534; }
        .alert-danger { background: var(--danger-bg); border-color: #fecaca; color: #991b1b; }
        .alert-warning { background: var(--warning-bg); border-color: #fde68a; color: #92400e; }
        .alert-info { background: var(--info-bg); border-color: #bae6fd; color: #075985; }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-size: 14px; font-weight: 500; margin-bottom: 5px; }
        .form-control {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
            background: #fff;
        }
        .form-control:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15); }
        .is-invalid { border-color: var(--danger); }
        .error-text { color: var(--danger); font-size: 13px; margin-top: 4px; }
        .help-text { color: var(--muted); font-size: 13px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px 12px; border-bottom: 1px solid var(--border); text-align: left; vertical-align: top; }
        th { font-weight: 600; color: var(--muted); background: #f9fafb; font-size: 13px; }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            background: #e5e7eb;
            color: #374151;
        }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
        .badge-info { background: #e0f2fe; color: #075985; }
        .actions { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
        .filters { display: flex; gap: 10px; flex-wrap: wrap; align-items: end; margin-bottom: 16px; }
        .filters .form-group { margin-bottom: 0; min-width: 160px; }
        .pagination { display: flex; gap: 6px; list-style: none; padding: 0; margin: 16px 0 0; flex-wrap: wrap; }
        .pagination li a, .pagination li span {
            display: inline-block;
            padding: 6px 12px;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: #fff;
            font-size: 13px;
        }
        .pagination li.active span { background: var(--primary); color: #fff; border-color: var(--primary); }
        .pagination li.disabled span { color: var(--muted); background: #f9fafb; }
        .code-pill {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            background: #f3f4f6;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 13px;
        }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        @media (max-width: 768px) { .grid-2 { grid-template-columns: 1fr; } }
    </style>
    @stack('styles')
</head>
<body>
@auth
    <header class="topbar">
        <a href="{{ route('admin.polls.index') }}" class="topbar-brand">Admin Polls</a>
        <nav class="topbar-nav">
            <a href="{{ route('admin.polls.index') }}" class="{{ request()->routeIs('admin.polls.*') ? 'active' : '' }}">Опросы</a>
            <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">Категории</a>
            <a href="{{ route('admin.audit.index') }}" class="{{ request()->routeIs('admin.audit.*') ? 'active' : '' }}">Журнал действий</a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.tokens.index') }}" class="{{ request()->routeIs('admin.tokens.*') ? 'active' : '' }}">API-токены</a>
            @endif
        </nav>
        <div class="topbar-user">
            <span>{{ auth()->user()->name }} ({{ auth()->user()->isAdmin() ? 'Администратор' : 'Аналитик' }})</span>
            <form method="POST" action="{{ route('admin.logout') }}" style="margin: 0;">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline">Выйти</button>
            </form>
        </div>
    </header>
@endauth

<main class="container">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if(session('generated_link'))
        <div class="alert alert-info">
            Короткая ссылка создана: <strong><a href="{{ session('generated_link') }}" target="_blank" rel="noopener">{{ session('generated_link') }}</a></strong>
            <span class="code-pill">{{ session('generated_link') }}</span>
        </div>
    @endif
    @if(session('generated_token'))
        <div class="alert alert-warning">
            Новый API-токен (сохраните сейчас — он больше не будет показан):
            <div style="margin-top: 6px;"><code class="code-pill">{{ session('generated_token') }}</code></div>
        </div>
    @endif

    @yield('content')
</main>
@stack('scripts')
</body>
</html>
