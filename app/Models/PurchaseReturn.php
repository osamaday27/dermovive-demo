<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseReturn extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
    ];

    public function purchaseInvoice()
    {
        return $this->belongsTo(PurchaseInvoice::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function reason()
    {
        return $this->belongsTo(ReturnReason::class, 'return_reason_id');
    }

    public function items()
    {
        return $this->hasMany(PurchaseReturnItem::class);
    }
}
