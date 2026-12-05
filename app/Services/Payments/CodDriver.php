<?php

namespace App\Services\Payments;

use App\Models\Order;

/**
 * Cash on delivery — no charge is made. Returns 'pending_payment' semantics:
 * the order stays `pending` with payment status `pending_cod` until confirmed.
 */
class CodDriver extends BaseMockDriver
{
    public function charge(Order $order, array $data): array
    {
        return [
            'status' => 'pending_payment',
            'reference' => $this->reference('COD'),
        ];
    }
}
