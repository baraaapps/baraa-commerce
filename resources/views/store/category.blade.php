@extends('layouts.store')

@section('title', $category->name . ' — متجر براعة')

@section('content')
<div class="section-head">
    <h2>{{ $category->name }}</h2>
    <span>{{ $products->total() }} منتج</span>
</div>

@if($category->description)
    <p style="color: var(--muted); margin-top: -8px;">{{ $category->description }}</p>
@endif

@if($products->isNotEmpty())
    <div class="product-grid">
        @foreach($products as $product)
            @include('store.partials.product-card', ['product' => $product])
        @endforeach
    </div>
    {{ $products->links() }}
@else
    <div class="empty-state">لا توجد منتجات في هذه الفئة بعد.</div>
@endif
@endsection
