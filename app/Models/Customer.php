<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'credit_limit' => 'decimal:2',
    ];

    public function category()
    {
        return $this->belongsTo(CustomerCategory::class, 'customer_category_id');
    }

    public function transactions()
    {
        return $this->hasMany(CustomerTransaction::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function receipts()
    {
        return $this->hasMany(Receipt::class);
    }

    public function salesReturns()
    {
        return $this->hasMany(SalesReturn::class);
    }

    /** Adds a computed `balance` column (debit - credit) using one aggregate sub-query. */
    public function scopeWithBalance($query)
    {
        return $query->addSelect(['balance' => CustomerTransaction::query()
            ->selectRaw('COALESCE(SUM(debit - credit), 0)')
            ->whereColumn('customer_id', 'customers.id')]);
    }

    public function getDisplayNameAttribute(): string
    {
        $locale = app()->getLocale();
        if ($locale === 'ar' && $this->name_ar) {
            return $this->name_ar;
        }
        if ($locale !== 'ar' && $this->name_en && $locale === 'en') {
            return $this->name_en;
        }

        return $this->name;
    }
}
