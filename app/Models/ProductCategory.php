<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;

class ProductCategory extends Model
{
    use HasLocalizedName;

    protected $table = 'product_categories';

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];
}
