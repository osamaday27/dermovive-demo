<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TreasuryTransaction extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
    ];

    public function account()
    {
        return $this->belongsTo(TreasuryAccount::class, 'treasury_account_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
