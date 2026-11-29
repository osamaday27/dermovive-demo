<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    use HasLocalizedName;

    protected $table = 'brands';

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];
}
