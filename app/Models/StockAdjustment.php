<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
    ];

    public function items()
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }

    public function reason()
    {
        return $this->belongsTo(AdjustmentReason::class, 'adjustment_reason_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
