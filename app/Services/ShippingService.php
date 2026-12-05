<?php

namespace App\Services;

class ShippingService
{
    public const FREE_SHIPPING_THRESHOLD = 300;

    /** Flat rates by city (net SAR), per the build spec. */
    public const CITY_RATES = [
        'Riyadh' => 20,
        'Jeddah' => 25,
        'Makkah' => 25,
        'Madinah' => 25,
        'Dammam' => 30,
        'Khobar' => 30,
        'Abha' => 35,
        'Tabuk' => 35,
        'Buraidah' => 30,
        'Taif' => 30,
    ];

    public const DEFAULT_RATE = 35;

    /** Arabic display names for the supported cities. */
    public const CITY_NAMES = [
        'Riyadh' => 'الرياض',
        'Jeddah' => 'جدة',
        'Makkah' => 'مكة المكرمة',
        'Madinah' => 'المدينة المنورة',
        'Dammam' => 'الدمام',
        'Khobar' => 'الخبر',
        'Abha' => 'أبها',
        'Tabuk' => 'تبوك',
        'Buraidah' => 'بريدة',
        'Taif' => 'الطائف',
    ];

    /** All cities the checkout form offers (English keys + Arabic labels). */
    public static function cities(): array
    {
        $cities = self::CITY_NAMES;
        $cities['other'] = 'مدينة أخرى';

        return $cities;
    }

    public static function rateForCity(string $city): float
    {
        $rates = config('commerce.shipping_rates', self::CITY_RATES);

        return (float) ($rates[$city] ?? $rates['other'] ?? self::DEFAULT_RATE);
    }

    public static function freeShippingThreshold(): float
    {
        return (float) config('commerce.free_shipping_threshold', self::FREE_SHIPPING_THRESHOLD);
    }

    /**
     * @return array<int, array{id: string, name: string, price: float, eta: string}>
     */
    public function methods(string $city, float $netSubtotal): array
    {
        return [
            [
                'id' => 'standard',
                'name' => 'الشحن العادي',
                'price' => $this->priceFor('standard', $city, $netSubtotal),
                'eta' => '2 - 4 أيام',
            ],
        ];
    }

    public function priceFor(string $methodId, string $city, float $netSubtotal): float
    {
        if ($methodId !== 'standard') {
            throw new \InvalidArgumentException("طريقة الشحن غير معروفة: {$methodId}");
        }

        // Free shipping when net subtotal (after discounts) reaches the threshold.
        if ($netSubtotal >= self::freeShippingThreshold()) {
            return 0.0;
        }

        return self::rateForCity($city);
    }
}
