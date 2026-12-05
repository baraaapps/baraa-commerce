<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Services\OrderService;
use App\Services\ShippingService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected ShippingService $shipping,
        protected OrderService $orders,
    ) {
    }

    /** Payment methods offered at checkout (key => Arabic label). */
    public const PAYMENT_METHODS = [
        'mada' => 'مدى',
        'apple_pay' => 'Apple Pay',
        'cod' => 'الدفع عند الاستلام',
    ];

    public function show()
    {
        $items = $this->cart->items();

        if ($items->isEmpty()) {
            return redirect()->route('store.cart')
                ->with('error', 'سلتك فارغة، أضف منتجات أولاً.');
        }

        $netSubtotal = $this->cart->subtotalNet();

        return view('checkout.show', [
            'items' => $items,
            'netSubtotal' => $netSubtotal,
            'vat' => round($netSubtotal * OrderService::VAT_RATE, 2),
            'cities' => ShippingService::cities(),
            'shippingMethods' => $this->shipping->methods('Riyadh', $netSubtotal),
            'paymentMethods' => self::PAYMENT_METHODS,
        ]);
    }

    public function place(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:500'],
            'shipping_method' => ['required', 'string', 'in:standard'],
            'payment_method' => ['required', 'string', 'in:mada,apple_pay,cod'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $order = $this->orders->createFromCart(
                $validated,
                $validated['city'],
                $validated['shipping_method'],
                $validated['payment_method'],
                $validated['coupon_code'] ?? null,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['cart' => $e->getMessage()]);
        }

        return redirect()->route('orders.show', $order)
            ->with('success', "تم إنشاء طلبك بنجاح. رقم الطلب: {$order->number}");
    }
}
