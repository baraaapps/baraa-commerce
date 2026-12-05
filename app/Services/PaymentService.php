<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Services\Payments\ApplePayDriver;
use App\Services\Payments\CodDriver;
use App\Services\Payments\MadaDriver;
use App\Services\Payments\MockPaymentDriver;

class PaymentService
{
    public function driver(string $method): MockPaymentDriver
    {
        return match ($method) {
            'mada' => new MadaDriver,
            'apple_pay' => new ApplePayDriver,
            'cod' => new CodDriver,
            default => throw new \InvalidArgumentException("طريقة الدفع غير معروفة: {$method}"),
        };
    }

    /**
     * Charge the order through the local mock driver, record the payment and
     * update the order's payment status. Returns the created OrderPayment.
     */
    public function pay(Order $order, string $method, array $data): OrderPayment
    {
        $result = $this->driver($method)->charge($order, $data);

        $isCod = $method === 'cod' || ($result['status'] ?? null) === 'pending_payment';

        $payment = OrderPayment::create([
            'order_id' => $order->id,
            'method' => $method,
            'reference' => $result['reference'],
            'amount' => $order->total,
            'status' => $isCod ? 'pending' : 'success',
        ]);

        $order->update([
            'payment_status' => $isCod ? 'pending_cod' : 'paid',
        ]);

        return $payment;
    }
}
