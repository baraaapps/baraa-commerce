@extends('layouts.admin')

@section('title', 'التسجيل كبائع')

@section('content')
<div class="container-fluid" dir="rtl">
    <h1 class="mb-4">التسجيل كبائع</h1>

    <form method="POST" action="{{ route('vendor.register') }}">
        @csrf
        <div class="mb-3">
            <label for="name" class="form-label">اسم المتجر</label>
            <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
        </div>
        <div class="mb-3">
            <label for="slug" class="form-label">المعرّف (slug)</label>
            <input type="text" name="slug" id="slug" class="form-control" value="{{ old('slug') }}" required>
            <small class="text-muted">أحرف إنجليزية وأرقام وشرطات فقط، مثال: my-store</small>
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">وصف المتجر</label>
            <textarea name="description" id="description" class="form-control" rows="3">{{ old('description') }}</textarea>
        </div>
        <button type="submit" class="btn btn-primary">إرسال الطلب</button>
    </form>
</div>
@endsection
