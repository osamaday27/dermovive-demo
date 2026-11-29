<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasLocalizedName;

    protected $guarded = ['id'];

    protected $casts = ['permissions' => 'array', 'is_system' => 'boolean'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function allows(string $permission): bool
    {
        $permissions = $this->permissions ?? [];

        return in_array('*', $permissions, true) || in_array($permission, $permissions, true);
    }

    public function getNameAttribute(): string
    {
        return $this->label;
    }
}
