<?php

namespace App\Services\Payments;

use App\Models\Order;

/** Local mock driver for Apple Pay — no HTTP calls, always approves. */
class ApplePayDriver extends BaseMockDriver
{
    public function charge(Order $order, array $data): array
    {
        return [
            'status' => 'success',
            'reference' => $this->reference('APPLEPAY'),
        ];
    }
}
