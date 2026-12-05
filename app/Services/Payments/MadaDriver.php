<?php

namespace App\Services\Payments;

use App\Models\Order;

/** Local mock driver for mada card payments — no HTTP calls, always approves. */
class MadaDriver extends BaseMockDriver
{
    public function charge(Order $order, array $data): array
    {
        return [
            'status' => 'success',
            'reference' => $this->reference('MADA'),
        ];
    }
}
