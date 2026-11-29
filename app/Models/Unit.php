<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    use HasLocalizedName;

    protected $table = 'units';

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];
}
