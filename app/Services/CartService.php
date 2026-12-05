<?php

namespace App\Services;

use App\Models\ProductVariant;
use Illuminate\Support\Collection;

/**
 * Session cart. Shape: [variant_id => qty], stored under session key `cart`.
 * Line prices are VAT-exclusive (net); views display VAT-inclusive.
 */
class CartService
{
    public const SESSION_KEY = 'cart';

    /** @return array<int, int> [variant_id => qty] */
    public function raw(): array
    {
        return session()->get(self::SESSION_KEY, []);
    }

    protected function save(array $cart): void
    {
        session()->put(self::SESSION_KEY, $cart);
    }

    public function add(int $variantId, int $qty): void
    {
        $variant = $this->findActiveVariant($variantId);

        if ($qty < 1) {
            throw new \InvalidArgumentException('الكمية يجب أن تكون 1 على الأقل.');
        }

        $cart = $this->raw();
        $newQty = ($cart[$variantId] ?? 0) + $qty;

        if ($newQty > $variant->stock) {
            throw new \InvalidArgumentException('الكمية المطلوبة غير متوفرة في المخزون.');
        }

        $cart[$variantId] = $newQty;
        $this->save($cart);
    }

    public function update(int $variantId, int $qty): void
    {
        $cart = $this->raw();

        if (! isset($cart[$variantId])) {
            return;
        }

        if ($qty <= 0) {
            $this->remove($variantId);

            return;
        }

        $variant = $this->findActiveVariant($variantId);

        if ($qty > $variant->stock) {
            throw new \InvalidArgumentException('الكمية المطلوبة غير متوفرة في المخزون.');
        }

        $cart[$variantId] = $qty;
        $this->save($cart);
    }

    public function remove(int $variantId): void
    {
        $cart = $this->raw();
        unset($cart[$variantId]);
        $this->save($cart);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * Each item: ['variant' => ProductVariant, 'qty' => int, 'line_net' => float].
     * Stale lines (variant deleted) are pruned.
     */
    public function items(): Collection
    {
        $cart = $this->raw();

        if (empty($cart)) {
            return collect();
        }

        $variants = ProductVariant::with('product')
            ->whereIn('id', array_keys($cart))
            ->get()
            ->keyBy('id');

        $items = collect();
        $dirty = false;

        foreach ($cart as $variantId => $qty) {
            $variant = $variants->get($variantId);

            if (! $variant) {
                $dirty = true;
                continue;
            }

            $items->push([
                'variant' => $variant,
                'qty' => (int) $qty,
                'line_net' => round((float) $variant->price * (int) $qty, 2),
            ]);
        }

        if ($dirty) {
            $this->save($items->mapWithKeys(fn ($item) => [$item['variant']->id => $item['qty']])->all());
        }

        return $items;
    }

    /** Net (VAT-exclusive) subtotal in SAR. */
    public function subtotalNet(): float
    {
        return round($this->items()->sum('line_net'), 2);
    }

    /** Total quantity of units in the cart. */
    public function count(): int
    {
        return array_sum($this->raw());
    }

    protected function findActiveVariant(int $variantId): ProductVariant
    {
        $variant = ProductVariant::find($variantId);

        if (! $variant || ! $variant->is_active) {
            throw new \InvalidArgumentException('هذا المنتج غير متوفر حالياً.');
        }

        return $variant;
    }
}
