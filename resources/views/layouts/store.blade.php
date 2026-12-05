<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'متجر براعة') — براعة</title>
    <link rel="stylesheet" href="{{ asset('css/commerce.css') }}">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="{{ route('store.home') }}">
            <span class="logo-mark">ب</span>
            <span class="logo-text">براعة <small>— متجر براعة</small></span>
        </a>

        <form class="header-search" action="{{ route('store.search') }}" method="GET" role="search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="ابحث عن منتج…" aria-label="بحث">
            <button type="submit" class="btn btn-primary">بحث</button>
        </form>

        <nav class="header-nav" aria-label="التنقل الرئيسي">
            <a href="{{ route('store.wishlist') }}" class="nav-link">♥ المفضلة
                @auth
                    @php $wishCount = \App\Models\Wishlist::where('user_id', auth()->id())->count(); @endphp
                    @if($wishCount > 0)
                        <span class="badge">{{ $wishCount }}</span>
                    @endif
                @endauth
            </a>
            <a href="{{ route('store.cart') }}" class="nav-link">🛒 السلة
                @php $cartCount = app(\App\Services\CartService::class)->count(); @endphp
                @if($cartCount > 0)
                    <span class="badge">{{ $cartCount }}</span>
                @endif
            </a>
            @auth
                <a href="{{ route('store.wishlist') }}" class="nav-link">حسابي</a>
                <form action="{{ \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : '#' }}" method="POST" class="inline-form">
                    @csrf
                    <button type="submit" class="nav-link link-btn">تسجيل الخروج</button>
                </form>
            @else
                @if(\Illuminate\Support\Facades\Route::has('login'))
                    <a href="{{ route('login') }}" class="nav-link">تسجيل الدخول</a>
                @else
                    <a href="{{ route('store.home') }}" class="nav-link">تسجيل الدخول</a>
                @endif
            @endauth
        </nav>
    </div>
</header>

<main class="container main-content">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-error">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @yield('content')
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <h3>براعة — متجر براعة</h3>
            <p>متجر سعودي يجمع أفضل المنتجات بجودة عالية وأسعار منافسة.</p>
        </div>
        <div>
            <h4>معلومات المتجر</h4>
            <ul>
                <li>المدينة: الرياض، المملكة العربية السعودية</li>
                <li>الرقم الضريبي: 300000000000003</li>
                <li>العملة: ريال سعودي (ر.س)</li>
                <li>الأسعار المعروضة شاملة ضريبة القيمة المضافة 15%</li>
            </ul>
        </div>
        <div>
            <h4>روابط سريعة</h4>
            <ul>
                <li><a href="{{ route('store.home') }}">الرئيسية</a></li>
                <li><a href="{{ route('store.cart') }}">سلة التسوق</a></li>
                <li><a href="{{ route('store.wishlist') }}">المفضلة</a></li>
                <li><a href="{{ route('store.search') }}">كل المنتجات</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">© {{ date('Y') }} براعة — جميع الحقوق محفوظة.</div>
</footer>
</body>
</html>
