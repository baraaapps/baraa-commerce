<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'vendor_id',
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'compare_price',
        'sku',
        'stock',
        'is_active',
        'is_featured',
        'meta_title',
        'meta_description',
        'image',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_price' => 'decimal:2',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'stock' => 'integer',
        ];
    }

    /** Stock is never allowed below zero, even on direct model use. */
    public function setStockAttribute($value): void
    {
        $this->attributes['stock'] = max(0, (int) $value);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function vendor(): BelongsTo
    {
        // Vendor model is owned by worker 4; relation resolves once it exists.
        return $this->belongsTo(Vendor::class);
    }

    /** Min active variant price when variants exist, otherwise base price. */
    public function effectivePrice(): float
    {
        $min = $this->variants()->where('is_active', true)->min('price');

        return $min !== null ? (float) $min : (float) $this->price;
    }

    /** Sum of active variant stock when variants exist, otherwise base stock. */
    public function availableStock(): int
    {
        if ($this->variants()->exists()) {
            return (int) $this->variants()->where('is_active', true)->sum('stock');
        }

        return max(0, (int) $this->stock);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }
}
