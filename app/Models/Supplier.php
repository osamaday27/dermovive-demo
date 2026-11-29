<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(SupplierCategory::class, 'supplier_category_id');
    }

    public function transactions()
    {
        return $this->hasMany(SupplierTransaction::class);
    }

    public function purchaseInvoices()
    {
        return $this->hasMany(PurchaseInvoice::class);
    }

    /** Adds a computed `balance` column (credit - debit = amount we owe). */
    public function scopeWithBalance($query)
    {
        return $query->addSelect(['balance' => SupplierTransaction::query()
            ->selectRaw('COALESCE(SUM(credit - debit), 0)')
            ->whereColumn('supplier_id', 'suppliers.id')]);
    }

    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'ar' && $this->name_ar ? $this->name_ar : $this->name;
    }
}
