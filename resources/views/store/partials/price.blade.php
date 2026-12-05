{{-- Price display: $net is VAT-exclusive from the DB. --}}
@php $gross = app(\App\Services\VatService::class)->grossFromNet((float) $net); @endphp
<span class="price-now">{{ number_format($gross, 2) }} ر.س</span>
<span class="vat-note">شامل الضريبة</span>
