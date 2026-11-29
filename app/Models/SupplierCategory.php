<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;

class SupplierCategory extends Model
{
    use HasLocalizedName;

    protected $table = 'supplier_categories';

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];
}
