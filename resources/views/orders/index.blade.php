@extends('layouts.store')

@section('title', 'طلباتي — متجر براعة')

@section('content')
<div class="account-orders-page">
    <h1>طلباتي</h1>

    @if ($orders->isEmpty())
        <p>لا توجد طلبات بعد.</p>
    @else
        <table class="table">
            <thead>
                <tr><th>رقم الطلب</th><th>التاريخ</th><th>الحالة</th><th>الدفع</th><th>الإجمالي</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td>{{ $order->number }}</td>
                        <td>{{ $order->created_at->format('Y-m-d') }}</td>
                        <td>{{ \App\Models\Order::statusLabel($order->status) }}</td>
                        <td>{{ \App\Models\Order::paymentStatusLabel($order->payment_status) }}</td>
                        <td>{{ number_format($order->total, 2) }} ر.س</td>
                        <td>
                            <a href="{{ route('orders.show', $order) }}">عرض</a>
                            |
                            <a href="{{ route('orders.invoice', $order) }}">الفاتورة</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $orders->links() }}
    @endif
</div>
@endsection
