@extends('layouts.admin')

@section('title', 'العملاء')

@section('content')
    <h1>العملاء</h1>

    <div class="panel">
        @if ($customers->isEmpty())
            <p class="empty">لا يوجد عملاء بعد.</p>
        @else
            <table>
                <thead>
                    <tr><th>الاسم</th><th>البريد الإلكتروني</th><th>تاريخ التسجيل</th></tr>
                </thead>
                <tbody>
                    @foreach ($customers as $customer)
                        <tr>
                            <td>{{ $customer->name }}</td>
                            <td>{{ $customer->email }}</td>
                            <td>{{ $customer->created_at->format('Y-m-d') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div style="margin-top: 14px;">{{ $customers->links() }}</div>
        @endif
    </div>
@endsection
