@extends('layouts.store')

@section('title', 'الطلب ' . $order->number . ' — متجر براعة')

@section('content')
<div class="order-page">
    <h1>الطلب {{ $order->number }}</h1>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="order-meta">
        <p><strong>الحالة:</strong> {{ \App\Models\Order::statusLabel($order->status) }}</p>
        <p><strong>حالة الدفع:</strong> {{ \App\Models\Order::paymentStatusLabel($order->payment_status) }}</p>
        <p><strong>التاريخ:</strong> {{ $order->created_at->format('Y-m-d') }}</p>
        <p><strong>العميل:</strong> {{ $order->customer_name }} — {{ $order->customer_phone }}</p>
        <p><strong>المدينة:</strong> {{ $order->city }} — {{ $order->address }}</p>
        <p><strong>طريقة الشحن:</strong> {{ \App\Models\Order::shippingMethodLabel($order->shipping_method) }}</p>
        <p><strong>طريقة الدفع:</strong> {{ \App\Models\Order::paymentMethodLabel($order->payment_method) }}</p>
        @if ($order->coupon_code)
            <p><strong>الكوبون:</strong> {{ $order->coupon_code }}</p>
        @endif
    </div>

    <h2>المنتجات</h2>
    <table class="table">
        <thead>
            <tr><th>المنتج</th><th>السعر</th><th>الكمية</th><th>الإجمالي (بدون ضريبة)</th><th>الضريبة</th><th>الإجمالي</th></tr>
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
            <div><dt>الخصم</dt><dd>− {{ number_format($order->discount, 2) }} ر.س</dd></div>
        @endif
        <div><dt>ضريبة القيمة المضافة (15%)</dt><dd>{{ number_format($order->vat_amount, 2) }} ر.س</dd></div>
        <div><dt>الشحن</dt><dd>{{ $order->shipping_cost == 0 ? 'مجاني' : number_format($order->shipping_cost, 2) . ' ر.س' }}</dd></div>
        <div class="grand-total"><dt>الإجمالي</dt><dd>{{ number_format($order->total, 2) }} ر.س</dd></div>
    </dl>

    <h2>المدفوعات</h2>
    <ul>
        @forelse ($order->payments as $payment)
            <li>{{ \App\Models\Order::paymentMethodLabel($payment->method) }} — {{ $payment->reference }} — {{ number_format($payment->amount, 2) }} ر.س — {{ ['success' => 'ناجح', 'pending' => 'قيد الانتظار', 'failed' => 'فاشل'][$payment->status] ?? $payment->status }}</li>
        @empty
            <li>لا توجد مدفوعات مسجلة.</li>
        @endforelse
    </ul>

    <p><a href="{{ route('orders.invoice', $order) }}" class="btn btn-primary">عرض الفاتورة</a></p>
</div>
@endsection
