@extends('layouts.admin')

@section('title', 'البائعون')

@section('content')
    <h1>البائعون</h1>

    <div class="panel">
        @if ($vendors->isEmpty())
            <p class="empty">لا يوجد بائعون بعد.</p>
        @else
            <table>
                <thead>
                    <tr><th>اسم المتجر</th><th>صاحب المتجر</th><th>العمولة</th><th>الحالة</th><th>إجراءات</th></tr>
                </thead>
                <tbody>
                    @foreach ($vendors as $vendor)
                        <tr>
                            <td>{{ $vendor->name }}</td>
                            <td>{{ $vendor->user->name ?? '—' }} ({{ $vendor->user->email ?? '—' }})</td>
                            <td>{{ number_format($vendor->commission_rate * 100, 0) }}%</td>
                            <td>
                                @if ($vendor->is_approved)
                                    <span class="badge badge-green">معتمد</span>
                                @else
                                    <span class="badge badge-amber">بانتظار الاعتماد</span>
                                @endif
                            </td>
                            <td>
                                @if (! $vendor->is_approved)
                                    <form method="POST" action="{{ route('admin.vendors.approve', $vendor) }}" style="display:inline;">
                                        @csrf
                                        <button type="submit" class="btn">اعتماد</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.vendors.reject', $vendor) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-danger">رفض</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if (method_exists($vendors, 'links'))
                <div style="margin-top: 14px;">{{ $vendors->links() }}</div>
            @endif
        @endif
    </div>
@endsection
