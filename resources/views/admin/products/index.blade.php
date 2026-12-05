@extends('layouts.admin')

@section('content')
    <h1>المنتجات</h1>

    @if (session('success'))
        <p style="color: green;">{{ session('success') }}</p>
    @endif

    <p><a href="{{ route('admin.products.create') }}">+ إضافة منتج</a></p>

    <table border="1" cellpadding="8" cellspacing="0" style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th>المنتج</th>
                <th>التصنيف</th>
                <th>السعر (بدون ضريبة)</th>
                <th>السعر الفعّال</th>
                <th>المخزون المتاح</th>
                <th>الحالة</th>
                <th>إجراءات</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                <tr>
                    <td>{{ $product->name }}<br><small>{{ $product->sku }}</small></td>
                    <td>{{ $product->category->name ?? '—' }}</td>
                    <td>{{ number_format($product->price, 2) }} ر.س</td>
                    <td>{{ number_format($product->effectivePrice(), 2) }} ر.س</td>
                    <td>{{ $product->availableStock() }}</td>
                    <td>{{ $product->is_active ? 'نشط' : 'غير نشط' }}</td>
                    <td>
                        <a href="{{ route('admin.products.edit', $product) }}">تعديل</a>
                        <form action="{{ route('admin.products.destroy', $product) }}" method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا المنتج؟');">
                            @csrf
                            @method('DELETE')
                            <button type="submit">حذف</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">لا توجد منتجات بعد.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 16px;">
        {{ $products->links() }}
    </div>
@endsection
