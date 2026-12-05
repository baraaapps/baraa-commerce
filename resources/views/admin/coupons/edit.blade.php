@extends('layouts.admin')

@section('title', 'تعديل الكوبون')

@section('content')
<div class="container-fluid" dir="rtl">
    <h1 class="mb-4">تعديل الكوبون: {{ $coupon->code }}</h1>

    <form method="POST" action="{{ route('admin.coupons.update', $coupon) }}">
        @csrf
        @method('PUT')
        @include('admin.coupons._form', ['coupon' => $coupon])
        <button type="submit" class="btn btn-primary">حفظ التغييرات</button>
        <a href="{{ route('admin.coupons') }}" class="btn btn-outline-secondary">إلغاء</a>
    </form>
</div>
@endsection
