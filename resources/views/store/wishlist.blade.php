@extends('layouts.store')

@section('title', 'المفضلة — متجر براعة')

@section('content')
<div class="section-head">
    <h2>قائمة المفضلة</h2>
    <span>{{ $items->count() }} منتج</span>
</div>

@if($items->isNotEmpty())
    <div class="product-grid">
        @foreach($items as $item)
            @if($item->product)
                <article class="product-card">
                    <a href="{{ route('store.product', $item->product->slug) }}" class="product-thumb">
                        <span>{{ mb_substr($item->product->name, 0, 1) }}</span>
                    </a>
                    <div class="product-body">
                        <h3 class="product-name">
                            <a href="{{ route('store.product', $item->product->slug) }}">{{ $item->product->name }}</a>
                        </h3>
                        <div class="product-price">
                            @include('store.partials.price', ['net' => $item->product->effectivePrice()])
                        </div>
                        <div class="product-actions">
                            <a href="{{ route('store.product', $item->product->slug) }}" class="btn btn-outline btn-sm">التفاصيل</a>
                            <form action="{{ route('wishlist.toggle') }}" method="POST" style="flex:1;display:flex;">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $item->product->id }}">
                                <button type="submit" class="btn btn-danger btn-sm btn-block">إزالة</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endif
        @endforeach
    </div>
@else
    <div class="empty-state">
        <p>لا توجد منتجات في المفضلة بعد.</p>
        <a href="{{ route('store.home') }}" class="btn btn-primary">تصفح المنتجات</a>
    </div>
@endif
@endsection
