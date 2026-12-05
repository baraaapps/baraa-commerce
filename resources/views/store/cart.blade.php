@extends('layouts.store')

@section('title', 'سلة التسوق — متجر براعة')

@section('content')
<div class="section-head">
    <h2>سلة التسوق</h2>
    <span>{{ $items->sum('qty') }} قطعة</span>
</div>

@if($items->isNotEmpty())
    <table class="cart-table">
        <thead>
            <tr>
                <th>المنتج</th>
                <th>سعر الوحدة (بدون ضريبة)</th>
                <th>الكمية</th>
                <th>الإجمالي (بدون ضريبة)</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
                @php $variant = $item['variant']; $product = $variant->product; @endphp
                <tr>
                    <td data-label="المنتج">
                        <span class="cart-line-thumb">{{ $product ? mb_substr($product->name, 0, 1) : '؟' }}</span>
                        @if($product)
                            <a href="{{ route('store.product', $product->slug) }}">{{ $product->name }}</a>
                        @else
                            منتج محذوف
                        @endif
                        <br><small style="color: var(--muted);">{{ $variant->name }} — {{ $variant->sku }}</small>
                    </td>
                    <td data-label="سعر الوحدة">{{ number_format($variant->price, 2) }} ر.س</td>
                    <td data-label="الكمية">
                        <form action="{{ route('cart.update') }}" method="POST" style="display:flex;gap:6px;">
                            @csrf
                            <input type="hidden" name="variant_id" value="{{ $variant->id }}">
                            <input type="number" name="qty" value="{{ $item['qty'] }}" min="0" max="99" class="form-control" style="width: 80px;">
                            <button type="submit" class="btn btn-outline btn-sm">تحديث</button>
                        </form>
                    </td>
                    <td data-label="الإجمالي">{{ number_format($item['line_net'], 2) }} ر.س</td>
                    <td data-label="حذف">
                        <form action="{{ route('cart.remove') }}" method="POST">
                            @csrf
                            <input type="hidden" name="variant_id" value="{{ $variant->id }}">
                            <button type="submit" class="btn btn-danger btn-sm">حذف</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="cart-summary">
        <div class="summary-row"><span>المجموع الفرعي (بدون ضريبة)</span><span>{{ number_format($subtotalNet, 2) }} ر.س</span></div>
        <div class="summary-row"><span>ضريبة القيمة المضافة (15%)</span><span>{{ number_format($vat, 2) }} ر.س</span></div>
        <div class="summary-row total"><span>الإجمالي (شامل الضريبة)</span><span>{{ number_format($total, 2) }} ر.س</span></div>
        <p style="font-size: 13px; color: var(--muted); margin: 8px 0 0;">
            @if($subtotalNet >= 300)
                🎉 طلبك مؤهل للشحن المجاني (المجموع الصافي 300 ر.س فأكثر).
            @else
                أضف منتجات بقيمة {{ number_format(300 - $subtotalNet, 2) }} ر.س (صافي) للحصول على شحن مجاني.
            @endif
        </p>
    </div>

    <div class="cart-actions">
        <a href="{{ route('store.home') }}" class="btn btn-outline">متابعة التسوق</a>
        @if(\Illuminate\Support\Facades\Route::has('checkout.show'))
            <a href="{{ route('checkout.show') }}" class="btn btn-primary">إتمام الطلب</a>
        @else
            <button type="button" class="btn btn-primary" disabled>إتمام الطلب (قريباً)</button>
        @endif
    </div>
@else
    <div class="empty-state">
        <p>سلتك فارغة.</p>
        <a href="{{ route('store.home') }}" class="btn btn-primary">تصفح المنتجات</a>
    </div>
@endif
@endsection
