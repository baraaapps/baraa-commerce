<?php

namespace App\Services;

/**
 * VAT helpers. Prices in the DB are VAT-exclusive (net).
 * VAT rate = 0.15. Rounding half-up, 2 decimals, everywhere.
 */
class VatService
{
    public const RATE = 0.15;

    public function netFromGross(float $gross): float
    {
        return round($gross / (1 + self::RATE), 2);
    }

    public function vatOnNet(float $net): float
    {
        return round($net * self::RATE, 2);
    }

    public function grossFromNet(float $net): float
    {
        return round($net + $this->vatOnNet($net), 2);
    }

    /**
     * @return array{net: float, vat: float, gross: float}
     */
    public function split(float $gross): array
    {
        $net = $this->netFromGross($gross);
        $vat = round($gross - $net, 2);

        return ['net' => $net, 'vat' => $vat, 'gross' => round($gross, 2)];
    }
}
