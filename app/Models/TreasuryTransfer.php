<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TreasuryTransfer extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
        'reversed_at' => 'datetime',
    ];

    public function fromAccount()
    {
        return $this->belongsTo(TreasuryAccount::class, 'from_account_id');
    }

    public function toAccount()
    {
        return $this->belongsTo(TreasuryAccount::class, 'to_account_id');
    }
}
