@extends('layouts.admin')

@section('content')
    <h1>إضافة منتج</h1>

    @if ($errors->any())
        <ul style="color: red;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('admin.products.store') }}" method="POST">
        @csrf

        <p>
            <label>الاسم *<br>
                <input type="text" name="name" value="{{ old('name') }}" required>
            </label>
        </p>
        <p>
            <label>الرابط (slug) *<br>
                <input type="text" name="slug" value="{{ old('slug') }}" required dir="ltr">
            </label>
        </p>
        <p>
            <label>التصنيف *<br>
                <select name="category_id" required>
                    <option value="">— اختر التصنيف —</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                            {{ $category->parent ? $category->parent->name . ' / ' : '' }}{{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </label>
        </p>
        <p>
            <label>الوصف<br>
                <textarea name="description" rows="4">{{ old('description') }}</textarea>
            </label>
        </p>
        <p>
            <label>السعر (بدون ضريبة) *<br>
                <input type="number" name="price" step="0.01" min="0" value="{{ old('price') }}" required> ر.س
            </label>
        </p>
        <p>
            <label>السعر قبل الخصم<br>
                <input type="number" name="compare_price" step="0.01" min="0" value="{{ old('compare_price') }}"> ر.س
            </label>
        </p>
        <p>
            <label>رمز المنتج (SKU) *<br>
                <input type="text" name="sku" value="{{ old('sku') }}" required dir="ltr">
            </label>
        </p>
        <p>
            <label>المخزون (يُستخدم عند عدم وجود متغيرات)<br>
                <input type="number" name="stock" min="0" value="{{ old('stock', 0) }}">
            </label>
        </p>
        <p>
            <label><input type="checkbox" name="is_active" value="1" {{ old('is_active', 1) ? 'checked' : '' }}> نشط</label>
            <label><input type="checkbox" name="is_featured" value="1" {{ old('is_featured') ? 'checked' : '' }}> مميز</label>
        </p>
        <p>
            <label>عنوان SEO<br>
                <input type="text" name="meta_title" value="{{ old('meta_title') }}">
            </label>
        </p>
        <p>
            <label>وصف SEO<br>
                <textarea name="meta_description" rows="2">{{ old('meta_description') }}</textarea>
            </label>
        </p>

        <p>
            <button type="submit">حفظ المنتج</button>
            <a href="{{ route('admin.products.index') }}">إلغاء</a>
        </p>
    </form>
@endsection
