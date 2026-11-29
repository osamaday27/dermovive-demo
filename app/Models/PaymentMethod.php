<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    use HasLocalizedName;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function treasuryAccount()
    {
        return $this->belongsTo(TreasuryAccount::class);
    }
}
