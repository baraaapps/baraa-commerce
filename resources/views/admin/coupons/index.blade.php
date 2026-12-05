@extends('layouts.admin')

@section('title', 'الكوبونات')

@section('content')
<div class="container-fluid" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>الكوبونات</h1>
        <a href="{{ route('admin.coupons.create') }}" class="btn btn-primary">كوبون جديد</a>
    </div>

    @if($coupons->isEmpty())
        <div class="alert alert-info">لا توجد كوبونات بعد.</div>
    @else
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>الكود</th>
                    <th>النوع</th>
                    <th>القيمة</th>
                    <th>الحد الأدنى</th>
                    <th>البائع</th>
                    <th>الاستخدام</th>
                    <th>ينتهي في</th>
                    <th>الحالة</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @foreach($coupons as $coupon)
                    <tr>
                        <td><strong>{{ $coupon->code }}</strong></td>
                        <td>
                            @if($coupon->type === 'percent') نسبة %
                            @elseif($coupon->type === 'fixed') مبلغ ثابت
                            @else شحن مجاني @endif
                        </td>
                        <td>{{ number_format($coupon->value, 2) }}{{ $coupon->type === 'percent' ? ' %' : ' ر.س' }}</td>
                        <td>{{ number_format($coupon->min_order, 2) }} ر.س</td>
                        <td>{{ $coupon->vendor?->name ?? 'كل المتجر' }}</td>
                        <td>{{ $coupon->used_count }}{{ $coupon->usage_limit ? ' / '.$coupon->usage_limit : '' }}</td>
                        <td>{{ $coupon->expires_at ? $coupon->expires_at->format('Y-m-d') : '—' }}</td>
                        <td>{{ $coupon->is_active ? 'نشط' : 'غير نشط' }}</td>
                        <td class="d-flex gap-1">
                            <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-sm btn-outline-primary">تعديل</a>
                            <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" onsubmit="return confirm('حذف هذا الكوبون؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">حذف</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $coupons->links() }}
    @endif
</div>
@endsection
