<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\VatService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected VatService $vat = new VatService,
    ) {
    }

    public function show()
    {
        $items = $this->cart->items();
        $subtotalNet = $this->cart->subtotalNet();
        $vat = $this->vat->vatOnNet($subtotalNet);
        $total = $this->vat->grossFromNet($subtotalNet);

        return view('store.cart', compact('items', 'subtotalNet', 'vat', 'total'));
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $variant = null;

        if (! empty($data['variant_id'])) {
            $variant = ProductVariant::findOrFail($data['variant_id']);
        } elseif (! empty($data['product_id'])) {
            // Products without variants are sold through a lazily created
            // default variant so the cart stays variant-keyed per the spec.
            $variant = $this->defaultVariantFor((int) $data['product_id']);
        } else {
            return back()->with('error', 'حدد المنتج أولاً.');
        }

        try {
            $this->cart->add($variant->id, (int) ($data['qty'] ?? 1));
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'count' => $this->cart->count()]);
        }

        return back()->with('success', 'تمت إضافة المنتج إلى السلة.');
    }

    protected function defaultVariantFor(int $productId): ProductVariant
    {
        $product = \App\Models\Product::with('variants')->findOrFail($productId);

        $existing = $product->variants->firstWhere('is_active', true)
            ?? $product->variants->first();

        if ($existing) {
            return $existing;
        }

        return ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $product->sku.'-STD',
            'name' => 'افتراضي',
            'price' => $product->price,
            'stock' => $product->stock,
            'is_active' => true,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'qty' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        try {
            $this->cart->update($data['variant_id'], (int) $data['qty']);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم تحديث السلة.');
    }

    public function remove(Request $request)
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer'],
        ]);

        $this->cart->remove((int) $data['variant_id']);

        return back()->with('success', 'تم حذف المنتج من السلة.');
    }
}
