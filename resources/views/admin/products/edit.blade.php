@extends('layouts.admin')

@section('content')
    <h1>تعديل منتج: {{ $product->name }}</h1>

    @if ($errors->any())
        <ul style="color: red;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('admin.products.update', $product) }}" method="POST">
        @csrf
        @method('PUT')

        <p>
            <label>الاسم *<br>
                <input type="text" name="name" value="{{ old('name', $product->name) }}" required>
            </label>
        </p>
        <p>
            <label>الرابط (slug) *<br>
                <input type="text" name="slug" value="{{ old('slug', $product->slug) }}" required dir="ltr">
            </label>
        </p>
        <p>
            <label>التصنيف *<br>
                <select name="category_id" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>
                            {{ $category->parent ? $category->parent->name . ' / ' : '' }}{{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </label>
        </p>
        <p>
            <label>الوصف<br>
                <textarea name="description" rows="4">{{ old('description', $product->description) }}</textarea>
            </label>
        </p>
        <p>
            <label>السعر (بدون ضريبة) *<br>
                <input type="number" name="price" step="0.01" min="0" value="{{ old('price', $product->price) }}" required> ر.س
            </label>
        </p>
        <p>
            <label>السعر قبل الخصم<br>
                <input type="number" name="compare_price" step="0.01" min="0" value="{{ old('compare_price', $product->compare_price) }}"> ر.س
            </label>
        </p>
        <p>
            <label>رمز المنتج (SKU) *<br>
                <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" required dir="ltr">
            </label>
        </p>
        <p>
            <label>المخزون (يُستخدم عند عدم وجود متغيرات)<br>
                <input type="number" name="stock" min="0" value="{{ old('stock', $product->stock) }}">
            </label>
        </p>
        <p>
            <label><input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }}> نشط</label>
            <label><input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }}> مميز</label>
        </p>
        <p>
            <label>عنوان SEO<br>
                <input type="text" name="meta_title" value="{{ old('meta_title', $product->meta_title) }}">
            </label>
        </p>
        <p>
            <label>وصف SEO<br>
                <textarea name="meta_description" rows="2">{{ old('meta_description', $product->meta_description) }}</textarea>
            </label>
        </p>

        <h2>المتغيرات (مقاس / لون)</h2>
        <p><small>اترك صفًا فارغًا لتجاهله. المتغيرات غير المذكورة هنا تُحذف.</small></p>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr><th>الاسم</th><th>SKU</th><th>السعر</th><th>المخزون</th><th>نشط</th></tr>
            </thead>
            <tbody>
                @foreach ($product->variants as $i => $variant)
                    <tr>
                        <td>
                            <input type="hidden" name="variants[{{ $i }}][id]" value="{{ $variant->id }}">
                            <input type="text" name="variants[{{ $i }}][name]" value="{{ $variant->name }}">
                        </td>
                        <td><input type="text" name="variants[{{ $i }}][sku]" value="{{ $variant->sku }}" dir="ltr"></td>
                        <td><input type="number" name="variants[{{ $i }}][price]" step="0.01" min="0" value="{{ $variant->price }}"></td>
                        <td><input type="number" name="variants[{{ $i }}][stock]" min="0" value="{{ $variant->stock }}"></td>
                        <td><input type="checkbox" name="variants[{{ $i }}][is_active]" value="1" {{ $variant->is_active ? 'checked' : '' }}></td>
                    </tr>
                @endforeach
                @for ($i = $product->variants->count(); $i < $product->variants->count() + 2; $i++)
                    <tr>
                        <td><input type="text" name="variants[{{ $i }}][name]" value=""></td>
                        <td><input type="text" name="variants[{{ $i }}][sku]" value="" dir="ltr"></td>
                        <td><input type="number" name="variants[{{ $i }}][price]" step="0.01" min="0" value=""></td>
                        <td><input type="number" name="variants[{{ $i }}][stock]" min="0" value="0"></td>
                        <td><input type="checkbox" name="variants[{{ $i }}][is_active]" value="1" checked></td>
                    </tr>
                @endfor
            </tbody>
        </table>

        <p>
            <button type="submit">حفظ التعديلات</button>
            <a href="{{ route('admin.products.index') }}">إلغاء</a>
        </p>
    </form>
@endsection
