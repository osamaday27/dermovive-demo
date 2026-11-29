<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    protected $guarded = ['id'];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function batches()
    {
        return $this->hasMany(InvoiceItemBatch::class);
    }

    public function returnableQty(): string
    {
        return \App\Support\Money::sub($this->quantity, $this->returned_qty, 3);
    }
}
