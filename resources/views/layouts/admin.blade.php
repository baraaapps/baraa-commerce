<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'لوحة التحكم') — {{ \App\Models\Setting::get('store.name', config('commerce.store.name')) }}</title>
    <style>
        :root { --navy: #0F2A43; --navy-light: #16395c; --turquoise: #14B8A6; --bg: #f4f6f8; --text: #1f2937; --muted: #6b7280; --border: #e5e7eb; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, -apple-system, "Segoe UI", Tahoma, sans-serif; background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background: var(--navy); color: #fff; display: flex; flex-direction: column; flex-shrink: 0; }
        .sidebar .brand { padding: 20px; font-size: 20px; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,.12); }
        .sidebar .brand span { color: var(--turquoise); }
        .sidebar nav { padding: 12px 0; flex: 1; }
        .sidebar nav a { display: block; padding: 11px 20px; color: #cbd5e1; text-decoration: none; font-size: 15px; }
        .sidebar nav a:hover { background: var(--navy-light); color: #fff; }
        .sidebar nav a.active { background: var(--turquoise); color: #fff; }
        .sidebar .side-footer { padding: 16px 20px; font-size: 13px; color: #94a3b8; border-top: 1px solid rgba(255,255,255,.12); }
        .main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        .topbar { background: #fff; border-bottom: 1px solid var(--border); padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        .topbar .store-name { font-weight: 700; font-size: 17px; }
        .topbar .meta { color: var(--muted); font-size: 14px; display: flex; gap: 16px; align-items: center; }
        .topbar .meta button { background: none; border: 1px solid var(--border); border-radius: 6px; padding: 6px 12px; cursor: pointer; font: inherit; }
        .content { padding: 24px; }
        .content h1 { font-size: 22px; margin-bottom: 20px; }
        .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .card { background: #fff; border: 1px solid var(--border); border-radius: 10px; padding: 18px; }
        .card .label { color: var(--muted); font-size: 13px; margin-bottom: 6px; }
        .card .value { font-size: 24px; font-weight: 700; }
        .panel { background: #fff; border: 1px solid var(--border); border-radius: 10px; padding: 18px; margin-bottom: 24px; }
        .panel h2 { font-size: 17px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px 8px; text-align: right; border-bottom: 1px solid var(--border); }
        th { color: var(--muted); font-weight: 600; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 20px; font-size: 12px; background: #e0f2fe; color: #0369a1; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-red { background: #fee2e2; color: #b91c1c; }
        .badge-amber { background: #fef3c7; color: #b45309; }
        .btn { display: inline-block; padding: 7px 14px; border-radius: 6px; background: var(--turquoise); color: #fff; text-decoration: none; border: none; cursor: pointer; font: inherit; font-size: 14px; }
        .btn-danger { background: #dc2626; }
        .btn-ghost { background: #fff; color: var(--text); border: 1px solid var(--border); }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; background: #dcfce7; color: #15803d; }
        .alert-error { background: #fee2e2; color: #b91c1c; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 14px; }
        .form-group input, .form-group select { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px; font: inherit; }
        .empty { color: var(--muted); padding: 12px 0; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="brand">براعة <span>— لوحة التحكم</span></div>
        <nav>
            @if (auth()->user()?->isVendor())
                <a href="{{ route('vendor.dashboard') }}" class="{{ request()->routeIs('vendor.dashboard') ? 'active' : '' }}">لوحة تحكم البائع</a>
                <a href="{{ route('vendor.products') }}" class="{{ request()->routeIs('vendor.products') ? 'active' : '' }}">منتجاتي</a>
                <a href="{{ route('vendor.orders') }}" class="{{ request()->routeIs('vendor.orders') ? 'active' : '' }}">طلباتي</a>
                <a href="{{ route('vendor.payouts') }}" class="{{ request()->routeIs('vendor.payouts') ? 'active' : '' }}">مدفوعاتي</a>
            @else
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">لوحة التحكم</a>
                <a href="{{ Route::has('admin.products.index') ? route('admin.products.index') : '#' }}" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">المنتجات</a>
                <a href="{{ Route::has('admin.orders.index') ? route('admin.orders.index') : '#' }}" class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">الطلبات</a>
                <a href="{{ route('admin.customers') }}" class="{{ request()->routeIs('admin.customers') ? 'active' : '' }}">العملاء</a>
                <a href="{{ route('admin.vendors') }}" class="{{ request()->routeIs('admin.vendors*') ? 'active' : '' }}">البائعون</a>
                <a href="{{ Route::has('admin.coupons') ? route('admin.coupons') : '#' }}" class="{{ request()->routeIs('admin.coupons*') ? 'active' : '' }}">الكوبونات</a>
                <a href="{{ route('admin.settings') }}" class="{{ request()->routeIs('admin.settings*') ? 'active' : '' }}">الإعدادات</a>
            @endif
        </nav>
        <div class="side-footer">
            {{ auth()->user()->name ?? '' }} — {{ auth()->user()->email ?? '' }}
        </div>
    </aside>
    <div class="main">
        <header class="topbar">
            <div class="store-name">{{ \App\Models\Setting::get('store.name', config('commerce.store.name')) }}</div>
            <div class="meta">
                <span>{{ now()->format('Y-m-d') }}</span>
                <a href="{{ url('/') }}" style="color: var(--turquoise); text-decoration: none;">عرض المتجر</a>
                <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                    @csrf
                    <button type="submit">تسجيل الخروج</button>
                </form>
            </div>
        </header>
        <main class="content">
            @if (session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-error">
                    <ul style="padding-right: 18px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
