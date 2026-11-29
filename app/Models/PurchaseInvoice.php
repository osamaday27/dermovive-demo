<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseInvoice extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
        'posted_at' => 'datetime',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function items()
    {
        return $this->hasMany(PurchaseInvoiceItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function allocations()
    {
        return $this->hasMany(ReceiptAllocation::class, 'allocatable_id')->where('allocatable_type', 'purchase_invoice');
    }

    public function balanceDue(): string
    {
        $due = \App\Support\Money::sub(\App\Support\Money::sub($this->grand_total, $this->returned_total), $this->paid_total);

        return \App\Support\Money::cmp($due, 0) > 0 ? $due : '0.00';
    }
}
