<?php

namespace App\Services\Payments;

use App\Models\Order;

abstract class BaseMockDriver implements MockPaymentDriver
{
    protected function reference(string $driver): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $suffix = '';

        for ($i = 0; $i < 8; $i++) {
            $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return "PAY-{$driver}-{$suffix}";
    }
}
