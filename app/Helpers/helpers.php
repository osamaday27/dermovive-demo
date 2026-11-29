<?php

use App\Models\Setting;
use App\Support\Money;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('money')) {
    function money(mixed $value, bool $withCurrency = false): string
    {
        return Money::format($value, $withCurrency);
    }
}

if (! function_exists('qty')) {
    function qty(mixed $value): string
    {
        return Money::qty($value);
    }
}

if (! function_exists('is_rtl')) {
    function is_rtl(): bool
    {
        return app()->getLocale() === 'ar';
    }
}

if (! function_exists('company_logo_url')) {
    function company_logo_url(): string
    {
        $path = setting('company_logo');

        return $path ? asset('storage/'.$path) : asset('images/logo.png');
    }
}

if (! function_exists('company_logo_path')) {
    /** Absolute file path of the logo (used by the PDF engine, which works offline from disk). */
    function company_logo_path(): string
    {
        $path = setting('company_logo');
        if ($path && is_file(storage_path('app/public/'.$path))) {
            return storage_path('app/public/'.$path);
        }

        return public_path('images/logo.png');
    }
}

if (! function_exists('status_badge')) {
    /** CSS class for a status pill using the success / warning / danger palette. */
    function status_badge(?string $status): string
    {
        return match ($status) {
            'paid', 'posted', 'success', 'verified', 'active' => 'badge-success',
            'partial', 'draft', 'warning' => 'badge-warning',
            'unpaid', 'cancelled', 'reversed', 'failed', 'expired', 'inactive' => 'badge-danger',
            default => 'badge-neutral',
        };
    }
}
