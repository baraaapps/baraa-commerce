@extends('layouts.admin')

@section('title', 'طلباتي')

@section('content')
<div class="container-fluid" dir="rtl">
    <h1 class="mb-4">طلباتي — {{ $vendor->name }}</h1>

    @if($orders->isEmpty())
        <div class="alert alert-info">لا توجد طلبات بعد.</div>
    @else
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>رقم الطلب</th>
                    <th>العميل</th>
                    <th>الإجمالي</th>
                    <th>الحالة</th>
                    <th>التاريخ</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $order)
                    <tr>
                        <td>{{ $order->number }}</td>
                        <td>{{ $order->customer_name }}</td>
                        <td>{{ number_format($order->total, 2) }} ر.س</td>
                        <td>{{ \App\Models\Order::statusLabel($order->status) }}</td>
                        <td>{{ $order->created_at->format('Y-m-d') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if(method_exists($orders, 'links'))
            {{ $orders->links() }}
        @endif
    @endif
</div>
@endsection
