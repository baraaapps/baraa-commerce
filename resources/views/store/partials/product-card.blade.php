<article class="product-card">
    <a href="{{ route('store.product', $product->slug) }}" class="product-thumb" aria-label="{{ $product->name }}">
        <span>{{ mb_substr($product->name, 0, 1) }}</span>
    </a>
    <div class="product-body">
        @if($product->category)
            <span class="product-cat">{{ $product->category->name }}</span>
        @endif
        <h3 class="product-name">
            <a href="{{ route('store.product', $product->slug) }}">{{ $product->name }}</a>
        </h3>
        <div class="product-price">
            @include('store.partials.price', ['net' => $product->effectivePrice()])
            @if($product->compare_price && $product->compare_price > $product->effectivePrice())
                <span class="price-old">{{ number_format(app(\App\Services\VatService::class)->grossFromNet($product->compare_price), 2) }} ر.س</span>
            @endif
        </div>
        <div class="product-actions">
            <a href="{{ route('store.product', $product->slug) }}" class="btn btn-outline btn-sm">التفاصيل</a>
            @if($product->variants->isNotEmpty())
                <form action="{{ route('cart.add') }}" method="POST" style="flex:1;display:flex;">
                    @csrf
                    <input type="hidden" name="variant_id" value="{{ $product->variants->firstWhere('is_active', true)?->id ?? $product->variants->first()->id }}">
                    <button type="submit" class="btn btn-primary btn-sm btn-block">أضف للسلة</button>
                </form>
            @else
                <form action="{{ route('cart.add') }}" method="POST" style="flex:1;display:flex;">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <button type="submit" class="btn btn-primary btn-sm btn-block">أضف للسلة</button>
                </form>
            @endif
        </div>
    </div>
</article>
