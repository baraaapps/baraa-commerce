@extends('layouts.store')

@section('title', 'فاتورة ' . $order->number . ' — متجر براعة')

@section('content')
<div class="invoice-page">
    <h1>فاتورة ضريبية</h1>
    <p><strong>متجر براعة</strong> — الرياض، المملكة العربية السعودية</p>
    <p>الرقم الضريبي: 300000000000003</p>

    <dl class="invoice-meta">
        <div><dt>رقم الطلب / الفاتورة</dt><dd>{{ $order->number }}</dd></div>
        <div><dt>التاريخ</dt><dd>{{ $order->created_at->format('Y-m-d') }}</dd></div>
        <div><dt>العميل</dt><dd>{{ $order->customer_name }}</dd></div>
        <div><dt>البريد الإلكتروني</dt><dd>{{ $order->customer_email }}</dd></div>
        <div><dt>الجوال</dt><dd>{{ $order->customer_phone }}</dd></div>
        <div><dt>المدينة</dt><dd>{{ $order->city }} — {{ $order->address }}</dd></div>
    </dl>

    <table class="table">
        <thead>
            <tr><th>المنتج</th><th>السعر (بدون ضريبة)</th><th>الكمية</th><th>الصافي</th><th>الضريبة 15%</th><th>الإجمالي</th></tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ number_format($item->price, 2) }} ر.س</td>
                    <td>{{ $item->qty }}</td>
                    <td>{{ number_format($item->line_net, 2) }} ر.س</td>
                    <td>{{ number_format($item->vat_amount, 2) }} ر.س</td>
                    <td>{{ number_format($item->line_total, 2) }} ر.س</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <dl class="summary-totals">
        <div><dt>المجموع (بدون ضريبة)</dt><dd>{{ number_format($order->subtotal_net, 2) }} ر.س</dd></div>
        @if ($order->discount > 0)
            <div><dt>الخصم {{ $order->coupon_code ? '(' . $order->coupon_code . ')' : '' }}</dt><dd>− {{ number_format($order->discount, 2) }} ر.س</dd></div>
        @endif
        <div><dt>ضريبة القيمة المضافة (15%)</dt><dd>{{ number_format($order->vat_amount, 2) }} ر.س</dd></div>
        <div><dt>الشحن</dt><dd>{{ $order->shipping_cost == 0 ? 'مجاني' : number_format($order->shipping_cost, 2) . ' ر.س' }}</dd></div>
        <div class="grand-total"><dt>الإجمالي شامل الضريبة</dt><dd>{{ number_format($order->total, 2) }} ر.س</dd></div>
    </dl>

    <div class="zatca-qr">
        <h2>رمز الاستجابة السريعة (هيئة الزكاة والضريبة والجمارك)</h2>
        @if ($qrSvg)
            <div class="qr-code">{!! $qrSvg !!}</div>
        @endif
        <p class="tlv"><small>{{ $tlvBase64 }}</small></p>
    </div>

    <p><a href="{{ route('orders.show', $order) }}">العودة إلى الطلب</a></p>
</div>
@endsection
