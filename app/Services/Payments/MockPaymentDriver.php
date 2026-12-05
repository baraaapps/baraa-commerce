<?php

namespace App\Services\Payments;

use App\Models\Order;

interface MockPaymentDriver
{
    /**
     * @return array{status: string, reference: string}
     *         status is 'success' for an approved charge, 'pending_payment' for COD.
     */
    public function charge(Order $order, array $data): array;
}
