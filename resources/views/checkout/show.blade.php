@extends('layouts.store')

@section('title', 'إتمام الشراء — متجر براعة')

@section('content')
<div class="checkout-page">
    <h1>إتمام الشراء</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="checkout-grid">
        <form method="POST" action="{{ route('checkout.place') }}" class="checkout-form">
            @csrf

            <h2>بيانات العميل</h2>
            <div class="form-group">
                <label for="customer_name">الاسم الكامل</label>
                <input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name', auth()->user()->name ?? '') }}" required>
            </div>
            <div class="form-group">
                <label for="customer_email">البريد الإلكتروني</label>
                <input type="email" id="customer_email" name="customer_email" value="{{ old('customer_email', auth()->user()->email ?? '') }}" required>
            </div>
            <div class="form-group">
                <label for="customer_phone">رقم الجوال</label>
                <input type="tel" id="customer_phone" name="customer_phone" value="{{ old('customer_phone') }}" dir="ltr" placeholder="05xxxxxxxx" required>
            </div>

            <h2>عنوان التوصيل</h2>
            <div class="form-group">
                <label for="city">المدينة</label>
                <select id="city" name="city" required>
                    @foreach ($cities as $key => $label)
                        <option value="{{ $key }}" @selected(old('city') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="address">العنوان التفصيلي</label>
                <textarea id="address" name="address" rows="2" required>{{ old('address') }}</textarea>
            </div>

            <h2>طريقة الشحن</h2>
            @foreach ($shippingMethods as $method)
                <label class="radio-option">
                    <input type="radio" name="shipping_method" value="{{ $method['id'] }}" @checked($loop->first)>
                    {{ $method['name'] }} — {{ $method['eta'] }} —
                    @if ($method['price'] == 0)
                        <strong>مجاني</strong>
                    @else
                        {{ number_format($method['price'], 2) }} ر.س
                    @endif
                </label>
            @endforeach

            <h2>طريقة الدفع</h2>
            @foreach ($paymentMethods as $key => $label)
                <label class="radio-option">
                    <input type="radio" name="payment_method" value="{{ $key }}" @checked($loop->first)>
                    {{ $label }}
                </label>
            @endforeach

            <h2>كوبون الخصم</h2>
            <div class="form-group">
                <label for="coupon_code">كود الكوبون (اختياري)</label>
                <input type="text" id="coupon_code" name="coupon_code" value="{{ old('coupon_code') }}" dir="ltr" placeholder="مثال: WELCOME10">
            </div>

            <div class="form-group">
                <label for="notes">ملاحظات (اختياري)</label>
                <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-lg">تأكيد الطلب — {{ number_format($netSubtotal + $vat, 2) }} ر.س</button>
        </form>

        <aside class="order-summary">
            <h2>ملخص الطلب</h2>
            <ul class="summary-items">
                @foreach ($items as $item)
                    <li>
                        <span>{{ $item['variant']->product->name ?? $item['variant']->name }} × {{ $item['qty'] }}</span>
                        <span>{{ number_format($item['line_net'], 2) }} ر.س</span>
                    </li>
                @endforeach
            </ul>
            <dl class="summary-totals">
                <div><dt>المجموع (بدون ضريبة)</dt><dd>{{ number_format($netSubtotal, 2) }} ر.س</dd></div>
                <div><dt>ضريبة القيمة المضافة (15%)</dt><dd>{{ number_format($vat, 2) }} ر.س</dd></div>
                <div><dt>الشحن</dt><dd>يُحسب حسب المدينة — مجاني للطلبات من 300 ر.س فأكثر</dd></div>
            </dl>
        </aside>
    </div>
</div>
@endsection
