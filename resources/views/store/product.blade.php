@extends('layouts.store')

@section('title', $product->name . ' — متجر براعة')

@section('content')
<div class="product-page">
    <div class="product-gallery">
        <div class="product-thumb"><span>{{ mb_substr($product->name, 0, 1) }}</span></div>
    </div>

    <div class="product-info">
        @if($product->category)
            <a class="product-cat" href="{{ route('store.category', $product->category->slug) }}">{{ $product->category->name }}</a>
        @endif
        <h1>{{ $product->name }}</h1>

        <div class="product-price">
            @include('store.partials.price', ['net' => $product->effectivePrice()])
            @if($product->compare_price && $product->compare_price > $product->effectivePrice())
                <span class="price-old">{{ number_format(app(\App\Services\VatService::class)->grossFromNet($product->compare_price), 2) }} ر.س</span>
            @endif
        </div>

        <div class="product-meta">
            <span>رمز المنتج: {{ $product->sku }}</span>
            @if($product->availableStock() > 0)
                <span class="stock-ok">متوفر ({{ $product->availableStock() }} قطعة)</span>
            @else
                <span class="stock-out">غير متوفر حالياً</span>
            @endif
        </div>

        @if($product->description)
            <p class="product-desc">{{ $product->description }}</p>
        @endif

        <form action="{{ route('cart.add') }}" method="POST">
            @csrf
            @if($product->variants->isNotEmpty())
                <div class="form-group">
                    <label>اختر النوع / المقاس</label>
                    <div class="variant-list">
                        @foreach($product->variants as $variant)
                            <label>
                                <input type="radio" name="variant_id" value="{{ $variant->id }}" {{ $loop->first ? 'checked' : '' }}>
                                {{ $variant->name }} — {{ number_format(app(\App\Services\VatService::class)->grossFromNet($variant->price), 2) }} ر.س
                                @if($variant->stock <= 0) (غير متوفر) @endif
                            </label>
                        @endforeach
                    </div>
                </div>
            @else
                <input type="hidden" name="product_id" value="{{ $product->id }}">
            @endif

            <div class="qty-row">
                <label for="qty">الكمية</label>
                <input type="number" id="qty" name="qty" value="1" min="1" max="99" class="form-control">
            </div>

            <button type="submit" class="btn btn-primary" {{ $product->availableStock() <= 0 ? 'disabled' : '' }}>أضف إلى السلة</button>
        </form>

        @auth
        <form action="{{ route('wishlist.toggle') }}" method="POST" style="margin-top: 12px;">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <button type="submit" class="btn btn-outline">♥ إضافة إلى المفضلة</button>
        </form>
        @endauth
    </div>
</div>

@if($related->isNotEmpty())
<section class="section" style="margin-top: 36px;">
    <div class="section-head"><h2>منتجات مشابهة</h2></div>
    <div class="product-grid">
        @foreach($related as $relatedProduct)
            @include('store.partials.product-card', ['product' => $relatedProduct])
        @endforeach
    </div>
</section>
@endif
@endsection
