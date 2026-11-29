<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;

class AdjustmentReason extends Model
{
    use HasLocalizedName;

    protected $table = 'adjustment_reasons';

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];
}
