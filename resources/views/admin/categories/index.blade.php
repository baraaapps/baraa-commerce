@extends('layouts.admin')

@section('content')
    <h1>التصنيفات</h1>

    @if (session('success'))
        <p style="color: green;">{{ session('success') }}</p>
    @endif

    <p><a href="{{ route('admin.categories.create') }}">+ إضافة تصنيف</a></p>

    <table border="1" cellpadding="8" cellspacing="0" style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th>التصنيف</th>
                <th>التصنيف الأب</th>
                <th>الترتيب</th>
                <th>الحالة</th>
                <th>إجراءات</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($categories as $category)
                <tr>
                    <td>{{ $category->name }}<br><small>{{ $category->slug }}</small></td>
                    <td>{{ $category->parent->name ?? '—' }}</td>
                    <td>{{ $category->sort_order }}</td>
                    <td>{{ $category->is_active ? 'نشط' : 'غير نشط' }}</td>
                    <td>
                        <a href="{{ route('admin.categories.edit', $category) }}">تعديل</a>
                        <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا التصنيف؟');">
                            @csrf
                            @method('DELETE')
                            <button type="submit">حذف</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">لا توجد تصنيفات بعد.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 16px;">
        {{ $categories->links() }}
    </div>
@endsection
