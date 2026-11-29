<?php

namespace App\Models\Concerns;

/**
 * For tables with name_ar / name_en / name_fr columns: exposes ->label in the current locale.
 */
trait HasLocalizedName
{
    public function getLabelAttribute(): string
    {
        $locale = app()->getLocale();
        $value = $this->{'name_'.$locale} ?? null;

        return (string) ($value ?: ($this->name_en ?: ($this->name_fr ?: $this->name_ar)));
    }

    public function scopeActive($query)
    {
        return $query->where($this->getTable().'.is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
