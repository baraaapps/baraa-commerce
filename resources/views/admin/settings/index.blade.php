@extends('layouts.admin')

@section('title', 'الإعدادات')

@section('content')
    <h1>إعدادات المتجر</h1>

    <div class="panel">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            <div class="form-group">
                <label for="store_name">اسم المتجر</label>
                <input type="text" id="store_name" name="store_name" value="{{ old('store_name', $settings['store.name']) }}" required>
            </div>
            <div class="form-group">
                <label for="store_vat_number">الرقم الضريبي</label>
                <input type="text" id="store_vat_number" name="store_vat_number" value="{{ old('store_vat_number', $settings['store.vat_number']) }}" required>
            </div>
            <div class="form-group">
                <label for="store_city">المدينة</label>
                <input type="text" id="store_city" name="store_city" value="{{ old('store_city', $settings['store.city']) }}" required>
            </div>
            <div class="form-group">
                <label for="store_currency">العملة</label>
                <input type="text" id="store_currency" name="store_currency" value="{{ old('store_currency', $settings['store.currency']) }}" required>
            </div>
            <div class="form-group">
                <label for="free_shipping_threshold">حد الشحن المجاني (ر.س — صافي بعد الخصم)</label>
                <input type="number" step="0.01" min="0" id="free_shipping_threshold" name="free_shipping_threshold" value="{{ old('free_shipping_threshold', $settings['store.free_shipping_threshold']) }}" required>
            </div>
            <p style="color: var(--muted); font-size: 14px; margin-bottom: 16px;">
                نسبة ضريبة القيمة المضافة: {{ number_format(config('commerce.vat_rate') * 100, 0) }}% — تُضبط من ملف الإعدادات <code>config/commerce.php</code>.
            </p>
            <button type="submit" class="btn">حفظ الإعدادات</button>
        </form>
    </div>
@endsection
