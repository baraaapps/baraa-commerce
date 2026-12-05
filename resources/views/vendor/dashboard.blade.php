@extends('layouts.admin')

@section('title', 'لوحة تحكم البائع')

@section('content')
<div class="container-fluid" dir="rtl">
    <h1 class="mb-1">لوحة تحكم البائع</h1>
    <p class="text-muted mb-4">{{ $vendor->name }}
        @if(! $vendor->is_approved)
            <span class="badge bg-warning text-dark">بانتظار موافقة الإدارة</span>
        @endif
    </p>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card"><div class="card-body">
                <h6 class="text-muted">الإيرادات</h6>
                <h4>{{ number_format($revenue, 2) }} ر.س</h4>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card"><div class="card-body">
                <h6 class="text-muted">عدد الطلبات</h6>
                <h4>{{ $ordersCount }}</h4>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card"><div class="card-body">
                <h6 class="text-muted">العمولة المستحقة</h6>
                <h4>{{ number_format($commissionOwed, 2) }} ر.س</h4>
                <small class="text-muted">إجمالي العمولة: {{ number_format($commissionEarned, 2) }} ر.س</small>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card"><div class="card-body">
                <h6 class="text-muted">المدفوعات المستلمة</h6>
                <h4>{{ number_format($payoutsTotal, 2) }} ر.س</h4>
            </div></div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <a href="{{ route('vendor.products') }}" class="btn btn-primary">منتجاتي</a>
        <a href="{{ route('vendor.orders') }}" class="btn btn-outline-primary">طلباتي</a>
        <a href="{{ route('vendor.payouts') }}" class="btn btn-outline-primary">مدفوعاتي</a>
    </div>
</div>
@endsection
