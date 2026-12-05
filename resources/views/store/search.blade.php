@extends('layouts.store')

@section('title', 'بحث — متجر براعة')

@section('content')
<div class="section-head">
    <h2>
        @if(request('q'))
            نتائج البحث عن «{{ request('q') }}»
        @else
            كل المنتجات
        @endif
    </h2>
    <span>{{ $products->total() }} منتج</span>
</div>

<form class="filters" action="{{ route('store.search') }}" method="GET">
    <div class="form-group">
        <label for="f-q">كلمة البحث</label>
        <input type="search" id="f-q" name="q" value="{{ request('q') }}" class="form-control" placeholder="ابحث…">
    </div>
    <div class="form-group">
        <label for="f-cat">الفئة</label>
        <select id="f-cat" name="category" class="form-control">
            <option value="">كل الفئات</option>
            @foreach($categories as $category)
                <option value="{{ $category->slug }}" {{ request('category') === $category->slug ? 'selected' : '' }}>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group">
        <label for="f-min">السعر من (ر.س، بدون ضريبة)</label>
        <input type="number" id="f-min" name="min_price" value="{{ request('min_price') }}" min="0" step="0.01" class="form-control">
    </div>
    <div class="form-group">
        <label for="f-max">السعر إلى (ر.س، بدون ضريبة)</label>
        <input type="number" id="f-max" name="max_price" value="{{ request('max_price') }}" min="0" step="0.01" class="form-control">
    </div>
    <button type="submit" class="btn btn-primary">تطبيق الفلاتر</button>
</form>

@if($products->isNotEmpty())
    <div class="product-grid">
        @foreach($products as $product)
            @include('store.partials.product-card', ['product' => $product])
        @endforeach
    </div>
    {{ $products->links() }}
@else
    <div class="empty-state">لا توجد نتائج مطابقة — جرّب كلمة بحث أخرى أو أزل بعض الفلاتر.</div>
@endif
@endsection
