<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $guarded = ['id'];

    private static ?array $loaded = null;

    public static function allCached(): array
    {
        if (self::$loaded !== null) {
            return self::$loaded;
        }

        try {
            $cached = Cache::get('app_settings');
            if (is_array($cached) && $cached !== []) {
                return self::$loaded = $cached;
            }
            // Never cache an empty result (e.g. before migrations ran).
            if (! Schema::hasTable('settings')) {
                return self::$loaded = [];
            }
            self::$loaded = self::query()->pluck('value', 'key')->all();
            if (self::$loaded !== []) {
                // Finite TTL: if a change is saved while Redis is down (failover to file),
                // the stale copy left in Redis expires on its own instead of living forever.
                Cache::put('app_settings', self::$loaded, now()->addHour());
            }
        } catch (\Throwable) {
            self::$loaded = [];
        }

        return self::$loaded;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::allCached();

        return array_key_exists($key, $all) && $all[$key] !== null ? $all[$key] : $default;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            self::query()->updateOrCreate(['key' => $key], ['value' => is_bool($value) ? ($value ? '1' : '0') : $value]);
        }
        self::flush();
    }

    public static function flush(): void
    {
        Cache::forget('app_settings');
        self::$loaded = null;
    }
}
