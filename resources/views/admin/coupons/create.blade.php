@extends('layouts.admin')

@section('title', 'كوبون جديد')

@section('content')
<div class="container-fluid" dir="rtl">
    <h1 class="mb-4">كوبون جديد</h1>

    <form method="POST" action="{{ route('admin.coupons.store') }}">
        @csrf
        @include('admin.coupons._form')
        <button type="submit" class="btn btn-primary">حفظ</button>
        <a href="{{ route('admin.coupons') }}" class="btn btn-outline-secondary">إلغاء</a>
    </form>
</div>
@endsection
