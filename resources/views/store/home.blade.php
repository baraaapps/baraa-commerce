@extends('layouts.store')

@section('title', 'متجر براعة — تسوق أونلاين')

@section('content')
<section class="hero">
    <h1>تسوّق من متجر براعة</h1>
    <p>منتجات أصلية بجودة عالية، أسعار شاملة الضريبة، وشحن سريع لجميع مدن المملكة. الشحن مجاني للطلبات من 300 ر.س (صافي) فأكثر.</p>
    <a href="{{ route('store.search') }}" class="btn btn-primary">تصفح كل المنتجات</a>
    <a href="{{ route('store.cart') }}" class="btn btn-outline">سلة التسوق</a>
</section>

@if($categories->isNotEmpty())
<section class="section">
    <div class="section-head"><h2>تسوق حسب الفئة</h2></div>
    <div class="category-list">
        @foreach($categories as $category)
            <a class="category-chip" href="{{ route('store.category', $category->slug) }}">{{ $category->name }}</a>
        @endforeach
    </div>
</section>
@endif

@if($featured->isNotEmpty())
<section class="section">
    <div class="section-head">
        <h2>منتجات مميزة</h2>
        <a href="{{ route('store.search') }}">عرض الكل ←</a>
    </div>
    <div class="product-grid">
        @foreach($featured as $product)
            @include('store.partials.product-card', ['product' => $product])
        @endforeach
    </div>
</section>
@endif

@if($latest->isNotEmpty())
<section class="section">
    <div class="section-head">
        <h2>وصل حديثاً</h2>
        <a href="{{ route('store.search') }}">عرض الكل ←</a>
    </div>
    <div class="product-grid">
        @foreach($latest as $product)
            @include('store.partials.product-card', ['product' => $product])
        @endforeach
    </div>
</section>
@endif

@if($featured->isEmpty() && $latest->isEmpty())
    <div class="empty-state">لا توجد منتجات بعد — تابعنا قريباً.</div>
@endif
@endsection
