<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'الحساب') — {{ config('commerce.store.name') }}</title>
    <style>
        :root { --navy: #0F2A43; --turquoise: #14B8A6; --bg: #f4f6f8; --text: #1f2937; --muted: #6b7280; --border: #e5e7eb; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, -apple-system, "Segoe UI", Tahoma, sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; display: flex; flex-direction: column; align-items: center; padding: 40px 16px; }
        .brand { font-size: 26px; font-weight: 700; color: var(--navy); margin-bottom: 24px; text-decoration: none; }
        .brand span { color: var(--turquoise); }
        .box { background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 28px; width: 100%; max-width: 420px; }
        .box h1 { font-size: 20px; margin-bottom: 20px; text-align: center; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 14px; }
        .form-group input { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px; font: inherit; }
        .btn { width: 100%; padding: 11px; border-radius: 6px; background: var(--turquoise); color: #fff; border: none; cursor: pointer; font: inherit; font-size: 15px; font-weight: 600; }
        .link { display: block; text-align: center; margin-top: 16px; font-size: 14px; color: var(--turquoise); text-decoration: none; }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; background: #fee2e2; color: #b91c1c; font-size: 14px; }
        .alert ul { padding-right: 18px; }
        .hint { font-size: 13px; color: var(--muted); margin-top: 6px; }
    </style>
</head>
<body>
    <a class="brand" href="{{ url('/') }}">براعة <span>— {{ config('commerce.store.name') }}</span></a>
    <div class="box">
        @yield('content')
    </div>
</body>
</html>
