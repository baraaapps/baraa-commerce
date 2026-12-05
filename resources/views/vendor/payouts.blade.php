@extends('layouts.admin')

@section('title', 'مدفوعاتي')

@section('content')
<div class="container-fluid" dir="rtl">
    <h1 class="mb-4">مدفوعاتي — {{ $vendor->name }}</h1>

    @if($payouts->isEmpty())
        <div class="alert alert-info">لا توجد مدفوعات بعد.</div>
    @else
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>المبلغ</th>
                    <th>الحالة</th>
                    <th>تاريخ الدفع</th>
                    <th>ملاحظات</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payouts as $payout)
                    <tr>
                        <td>{{ number_format($payout->amount, 2) }} ر.س</td>
                        <td>{{ $payout->status === 'paid' ? 'مدفوع' : 'قيد الانتظار' }}</td>
                        <td>{{ $payout->paid_at ? $payout->paid_at->format('Y-m-d') : '—' }}</td>
                        <td>{{ $payout->notes ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $payouts->links() }}
    @endif
</div>
@endsection
