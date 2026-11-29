<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TreasuryEntry extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
        'reversed_at' => 'datetime',
    ];

    public function account()
    {
        return $this->belongsTo(TreasuryAccount::class, 'treasury_account_id');
    }
}
