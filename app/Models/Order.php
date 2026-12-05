<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'number',
        'user_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'city',
        'address',
        'shipping_method',
        'shipping_cost',
        'payment_method',
        'payment_status',
        'status',
        'subtotal_net',
        'discount',
        'vat_amount',
        'total',
        'coupon_code',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'shipping_cost' => 'decimal:2',
            'subtotal_net' => 'decimal:2',
            'discount' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    /** Statuses (stored as plain strings). */
    public const STATUSES = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled', 'returned'];

    /** Payment statuses (stored as plain strings). */
    public const PAYMENT_STATUSES = ['unpaid', 'paid', 'pending_cod'];

    /** Arabic labels for display — never show the raw English codes in the UI. */
    public static function statusLabel(string $status): string
    {
        return [
            'pending' => 'قيد الانتظار',
            'confirmed' => 'مؤكد',
            'shipped' => 'تم الشحن',
            'delivered' => 'تم التوصيل',
            'cancelled' => 'ملغي',
            'returned' => 'مرتجع',
        ][$status] ?? $status;
    }

    public static function paymentStatusLabel(string $status): string
    {
        return [
            'unpaid' => 'غير مدفوع',
            'paid' => 'مدفوع',
            'pending_cod' => 'عند الاستلام',
        ][$status] ?? $status;
    }

    public static function shippingMethodLabel(string $method): string
    {
        return [
            'standard' => 'توصيل قياسي',
            'express' => 'توصيل سريع',
        ][$method] ?? $method;
    }

    public static function paymentMethodLabel(string $method): string
    {
        return [
            'mada' => 'مدى',
            'apple_pay' => 'Apple Pay',
            'cod' => 'الدفع عند الاستلام',
        ][$method] ?? $method;
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Net subtotal after discount (what VAT and the free-shipping threshold use). */
    public function netAfterDiscount(): float
    {
        return round((float) $this->subtotal_net - (float) $this->discount, 2);
    }

    /** Latest payment record, if any. */
    public function latestPayment(): ?OrderPayment
    {
        return $this->payments()->latest()->first();
    }
}
