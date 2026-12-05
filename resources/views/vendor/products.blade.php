@extends('layouts.admin')

@section('title', 'منتجاتي')

@section('content')
<div class="container-fluid" dir="rtl">
    <h1 class="mb-4">منتجاتي — {{ $vendor->name }}</h1>

    @if($products->isEmpty())
        <div class="alert alert-info">لا توجد منتجات بعد.</div>
    @else
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>المنتج</th>
                    <th>السعر (بدون ضريبة)</th>
                    <th>المخزون</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                @foreach($products as $product)
                    <tr>
                        <td>{{ $product->name }}</td>
                        <td>{{ number_format($product->price, 2) }} ر.س</td>
                        <td>{{ $product->availableStock() }}</td>
                        <td>{{ $product->is_active ? 'نشط' : 'غير نشط' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if(method_exists($products, 'links'))
            {{ $products->links() }}
        @endif
    @endif
</div>
@endsection
