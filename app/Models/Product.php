<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'vat_rate' => 'decimal:2',
    ];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function batches()
    {
        return $this->hasMany(ProductBatch::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    /** Adds `stock` = sum of on-hand quantities of all batches. */
    public function scopeWithStock($query)
    {
        return $query->addSelect(['stock' => ProductBatch::query()
            ->selectRaw('COALESCE(SUM(qty_on_hand), 0)')
            ->whereColumn('product_id', 'products.id')]);
    }

    /** Adds `sellable_stock` = on-hand quantity of non-expired batches. */
    public function scopeWithSellableStock($query)
    {
        return $query->addSelect(['sellable_stock' => ProductBatch::query()
            ->selectRaw('COALESCE(SUM(qty_on_hand), 0)')
            ->whereColumn('product_id', 'products.id')
            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', now()->toDateString()))]);
    }

    public function getDisplayNameAttribute(): string
    {
        $value = $this->{'name_'.app()->getLocale()} ?? null;

        return $value ?: $this->name;
    }

    public function effectiveVatRate(): string
    {
        if (! setting('vat_enabled', '1')) {
            return '0';
        }

        return (string) ($this->vat_rate ?? setting('vat_rate', '18'));
    }

    public function priceFor(?Customer $customer): string
    {
        $tier = $customer?->price_tier ?? 'selling';
        $price = match ($tier) {
            'wholesale' => $this->wholesale_price,
            'retail' => $this->retail_price,
            default => $this->selling_price,
        };

        return (string) ((float) $price > 0 ? $price : $this->selling_price);
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('storage/'.$this->image_path) : null;
    }
}
