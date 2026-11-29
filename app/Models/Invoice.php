<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
        'posted_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'public_token_expires_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function salesperson()
    {
        return $this->belongsTo(User::class, 'salesperson_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function allocations()
    {
        return $this->hasMany(ReceiptAllocation::class, 'allocatable_id')->where('allocatable_type', 'invoice');
    }

    public function returns()
    {
        return $this->hasMany(SalesReturn::class);
    }

    /** Amount still owed on this invoice (never negative). */
    public function balanceDue(): string
    {
        $due = \App\Support\Money::sub(\App\Support\Money::sub($this->grand_total, $this->returned_total), $this->paid_total);

        return \App\Support\Money::cmp($due, 0) > 0 ? $due : '0.00';
    }

    public function isPosted(): bool
    {
        return $this->status === 'posted';
    }

    public function publicUrl(): ?string
    {
        $base = rtrim((string) config('dermovive.public_share_url'), '/');
        if ($base === '' || ! $this->public_token) {
            return null;
        }
        if ($this->public_token_expires_at && $this->public_token_expires_at->isPast()) {
            return null;
        }

        return $base.'/i/'.$this->public_token;
    }
}
