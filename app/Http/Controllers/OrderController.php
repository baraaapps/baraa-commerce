<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\ZatcaService;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class OrderController extends Controller
{
    public function show(Order $order)
    {
        return view('orders.show', ['order' => $order->load('items', 'payments')]);
    }

    public function accountOrders(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('orders.index', ['orders' => $orders]);
    }

    public function invoice(Order $order)
    {
        $tlv = $this->zatcaTlv($order);
        $qrSvg = $this->zatcaQrSvg($tlv);

        return view('orders.invoice', [
            'order' => $order->load('items', 'payments'),
            'tlvBase64' => $tlv,
            'qrSvg' => $qrSvg,
        ]);
    }

    /**
     * ZATCA QR payload (base64 TLV, tags 1–5, lengths in bytes).
     * Uses worker 5's ZatcaService when it exists; otherwise the same TLV
     * rule is implemented inline here so the invoice works standalone.
     */
    protected function zatcaTlv(Order $order): string
    {
        $sellerName = config('commerce.store.name', 'متجر براعة');
        $vatNumber = config('commerce.store.vat_number', '300000000000003');
        $timestamp = $order->created_at->toIso8601String();
        $totalInclVat = (float) $order->total;
        $vatAmount = (float) $order->vat_amount;

        if (class_exists(ZatcaService::class)) {
            return app(ZatcaService::class)->tlv($sellerName, $vatNumber, $timestamp, $totalInclVat, $vatAmount);
        }

        $values = [
            1 => $sellerName,
            2 => $vatNumber,
            3 => $timestamp,
            4 => number_format($totalInclVat, 2, '.', ''),
            5 => number_format($vatAmount, 2, '.', ''),
        ];

        $binary = '';
        foreach ($values as $tag => $value) {
            $binary .= chr($tag).chr(strlen($value)).$value;
        }

        return base64_encode($binary);
    }

    protected function zatcaQrSvg(string $tlvBase64): string
    {
        if (class_exists(ZatcaService::class)) {
            return app(ZatcaService::class)->qrSvg($tlvBase64);
        }

        try {
            return QrCode::size(200)->generate($tlvBase64);
        } catch (\Throwable) {
            return '';
        }
    }
}
