@php $coupon = $coupon ?? null; @endphp

<div class="mb-3">
    <label for="code" class="form-label">الكود</label>
    <input type="text" name="code" id="code" class="form-control" value="{{ old('code', $coupon?->code) }}" required>
</div>
<div class="mb-3">
    <label for="type" class="form-label">النوع</label>
    <select name="type" id="type" class="form-select" required>
        <option value="percent" {{ old('type', $coupon?->type) === 'percent' ? 'selected' : '' }}>نسبة مئوية %</option>
        <option value="fixed" {{ old('type', $coupon?->type) === 'fixed' ? 'selected' : '' }}>مبلغ ثابت (ر.س)</option>
        <option value="free_shipping" {{ old('type', $coupon?->type) === 'free_shipping' ? 'selected' : '' }}>شحن مجاني</option>
    </select>
</div>
<div class="mb-3">
    <label for="value" class="form-label">القيمة</label>
    <input type="number" step="0.01" min="0" name="value" id="value" class="form-control" value="{{ old('value', $coupon?->value ?? 0) }}" required>
</div>
<div class="mb-3">
    <label for="min_order" class="form-label">الحد الأدنى للطلب (ر.س)</label>
    <input type="number" step="0.01" min="0" name="min_order" id="min_order" class="form-control" value="{{ old('min_order', $coupon?->min_order ?? 0) }}">
</div>
<div class="mb-3">
    <label for="vendor_id" class="form-label">البائع (اتركه فارغاً ليكون كوبوناً عاماً لكل المتجر)</label>
    <select name="vendor_id" id="vendor_id" class="form-select">
        <option value="">كل المتجر</option>
        @foreach($vendors as $vendor)
            <option value="{{ $vendor->id }}" {{ (string) old('vendor_id', $coupon?->vendor_id ?? '') === (string) $vendor->id ? 'selected' : '' }}>{{ $vendor->name }}</option>
        @endforeach
    </select>
</div>
<div class="mb-3">
    <label for="usage_limit" class="form-label">حد الاستخدام (اتركه فارغاً بلا حد)</label>
    <input type="number" min="1" name="usage_limit" id="usage_limit" class="form-control" value="{{ old('usage_limit', $coupon?->usage_limit) }}">
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label for="starts_at" class="form-label">يبدأ في</label>
        <input type="datetime-local" name="starts_at" id="starts_at" class="form-control" value="{{ old('starts_at', $coupon?->starts_at?->format('Y-m-d\TH:i')) }}">
    </div>
    <div class="col-md-6 mb-3">
        <label for="expires_at" class="form-label">ينتهي في</label>
        <input type="datetime-local" name="expires_at" id="expires_at" class="form-control" value="{{ old('expires_at', $coupon?->expires_at?->format('Y-m-d\TH:i')) }}">
    </div>
</div>
<div class="form-check mb-3">
    <input type="checkbox" name="is_active" id="is_active" class="form-check-input" value="1" {{ old('is_active', $coupon?->is_active ?? true) ? 'checked' : '' }}>
    <label for="is_active" class="form-check-label">نشط</label>
</div>
