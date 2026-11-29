<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;

class ExpenseCategory extends Model
{
    use HasLocalizedName;

    protected $table = 'expense_categories';

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function subcategories()
    {
        return $this->hasMany(ExpenseSubcategory::class);
    }
}
