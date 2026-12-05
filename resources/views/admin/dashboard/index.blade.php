@extends('layouts.admin')

@section('title', 'لوحة التحكم')

@section('content')
    <h1>لوحة التحكم</h1>

    <div class="cards">
        <div class="card">
            <div class="label">إجمالي الإيرادات</div>
            <div class="value">{{ number_format($revenue, 2) }} ر.س</div>
        </div>
        <div class="card">
            <div class="label">عدد الطلبات</div>
            <div class="value">{{ $ordersCount }}</div>
        </div>
        <div class="card">
            <div class="label">عدد العملاء</div>
            <div class="value">{{ $customersCount }}</div>
        </div>
        <div class="card">
            <div class="label">عدد البائعين</div>
            <div class="value">{{ $vendorsCount }}</div>
        </div>
    </div>

    <div class="panel">
        <h2>أحدث الطلبات</h2>
        @if ($recentOrders->isEmpty())
            <p class="empty">لا توجد طلبات بعد.</p>
        @else
            <table>
                <thead>
                    <tr><th>رقم الطلب</th><th>العميل</th><th>الحالة</th><th>الإجمالي</th><th>التاريخ</th></tr>
                </thead>
                <tbody>
                    @foreach ($recentOrders as $order)
                        <tr>
                            <td>{{ $order->number }}</td>
                            <td>{{ $order->customer_name }}</td>
                            <td><span class="badge">{{ \App\Models\Order::statusLabel($order->status) }}</span></td>
                            <td>{{ number_format($order->total, 2) }} ر.س</td>
                            <td>{{ $order->created_at->format('Y-m-d') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="panel">
        <h2>أكثر المنتجات مبيعًا</h2>
        @if ($topProducts->isEmpty())
            <p class="empty">لا توجد مبيعات بعد.</p>
        @else
            <table>
                <thead>
                    <tr><th>المنتج</th><th>الكمية المباعة</th><th>إجمالي المبيعات</th></tr>
                </thead>
                <tbody>
                    @foreach ($topProducts as $product)
                        <tr>
                            <td>{{ $product->name }}</td>
                            <td>{{ $product->total_qty }}</td>
                            <td>{{ number_format($product->total_sales, 2) }} ر.س</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="panel">
        <h2>منتجات منخفضة المخزون (5 أو أقل)</h2>
        @if ($lowStock->isEmpty())
            <p class="empty">لا توجد منتجات منخفضة المخزون.</p>
        @else
            <table>
                <thead>
                    <tr><th>المنتج</th><th>المخزون</th><th>السعر</th></tr>
                </thead>
                <tbody>
                    @foreach ($lowStock as $product)
                        <tr>
                            <td>{{ $product->name }}</td>
                            <td><span class="badge badge-red">{{ $product->availableStock() }}</span></td>
                            <td>{{ number_format($product->price, 2) }} ر.س</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
