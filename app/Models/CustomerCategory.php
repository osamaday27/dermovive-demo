<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;

class CustomerCategory extends Model
{
    use HasLocalizedName;

    protected $table = 'customer_categories';

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];
}
