<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

/**
 * Health check for the Redis cache: connection, round-trip read/write and the active cache store.
 * Read-only apart from one short-lived probe key.
 */
class RedisStatusCommand extends Command
{
    protected $signature = 'dermovive:redis-status';

    protected $description = 'Check the Redis connection and which cache store the application is using';

    public function handle(): int
    {
        $store = (string) config('cache.default');
        $this->line('Cache store: <info>'.$store.'</info>'.($store === 'failover' ? ' ('.implode(' → ', (array) config('cache.stores.failover.stores')).')' : ''));
        $this->line('Redis client: <info>'.config('database.redis.client').'</info>  host: '.config('database.redis.cache.host').':'.config('database.redis.cache.port'));

        try {
            $started = microtime(true);
            $pong = Redis::connection('cache')->ping();
            $ms = round((microtime(true) - $started) * 1000, 1);
            $info = Redis::connection('cache')->info('server');
            $version = $info['Server']['redis_version'] ?? $info['redis_version'] ?? '?';
            $this->info("Redis reachable (PING: ".(is_object($pong) ? (string) $pong : var_export($pong, true)).", {$ms} ms, version {$version})");
        } catch (\Throwable $e) {
            $this->error('Redis is NOT reachable: '.$e->getMessage());
            $this->warn($store === 'failover' ? 'The application keeps working on the fallback store.' : 'The cache store depends on Redis — the application will fail until Redis is started.');

            return self::FAILURE;
        }

        $key = 'healthcheck:'.Str::random(8);
        Cache::store('redis')->put($key, 'ok', 10);
        $ok = Cache::store('redis')->pull($key) === 'ok';
        $ok ? $this->info('Cache read/write through Redis: OK') : $this->error('Cache read/write through Redis failed');

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
