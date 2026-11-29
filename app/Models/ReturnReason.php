<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;

class ReturnReason extends Model
{
    use HasLocalizedName;

    protected $table = 'return_reasons';

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];
}
