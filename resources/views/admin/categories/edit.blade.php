@extends('layouts.admin')

@section('content')
    <h1>تعديل تصنيف: {{ $category->name }}</h1>

    @if ($errors->any())
        <ul style="color: red;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('admin.categories.update', $category) }}" method="POST">
        @csrf
        @method('PUT')

        <p>
            <label>الاسم *<br>
                <input type="text" name="name" value="{{ old('name', $category->name) }}" required>
            </label>
        </p>
        <p>
            <label>الرابط (slug) *<br>
                <input type="text" name="slug" value="{{ old('slug', $category->slug) }}" required dir="ltr">
            </label>
        </p>
        <p>
            <label>التصنيف الأب<br>
                <select name="parent_id">
                    <option value="">— بدون أب (تصنيف رئيسي) —</option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}" {{ old('parent_id', $category->parent_id) == $parent->id ? 'selected' : '' }}>{{ $parent->name }}</option>
                    @endforeach
                </select>
            </label>
        </p>
        <p>
            <label>الوصف<br>
                <textarea name="description" rows="3">{{ old('description', $category->description) }}</textarea>
            </label>
        </p>
        <p>
            <label>الترتيب<br>
                <input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order) }}">
            </label>
        </p>
        <p>
            <label><input type="checkbox" name="is_active" value="1" {{ old('is_active', $category->is_active) ? 'checked' : '' }}> نشط</label>
        </p>

        <p>
            <button type="submit">حفظ التعديلات</button>
            <a href="{{ route('admin.categories.index') }}">إلغاء</a>
        </p>
    </form>
@endsection
