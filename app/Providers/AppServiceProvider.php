<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\Events\CacheFailedOver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach ([
            \App\Services\DocumentNumberService::class, \App\Services\InventoryService::class, \App\Services\LedgerService::class,
            \App\Services\TreasuryService::class, \App\Services\ReceiptService::class, \App\Services\SalesInvoiceService::class,
            \App\Services\PurchaseService::class, \App\Services\ReturnService::class, \App\Services\ExpenseService::class,
            \App\Services\StockAdjustmentService::class, \App\Services\PartyService::class, \App\Services\StatementService::class,
            \App\Services\ReportService::class, \App\Services\BackupService::class,
        ] as $service) {
            $this->app->singleton($service);
        }
    }

    public function boot(): void
    {
        Model::shouldBeStrict(false);
        Paginator::useTailwind();

        // Role-based permissions: every ability name is a permission key stored on the user's role.
        Gate::before(function (User $user, string $ability) {
            return $user->hasPermission($ability) ? true : null;
        });

        $this->configureCacheCircuitBreaker();
    }

    /**
     * Circuit breaker for CACHE_STORE=failover: when Redis fails, stop trying it (this request and
     * the next REDIS_RETRY_AFTER seconds) so the app does not wait on a connection timeout per cache call.
     */
    private function configureCacheCircuitBreaker(): void
    {
        if (config('cache.default') !== 'failover') {
            return;
        }

        $marker = 'cache_store_down:redis';
        $skipRedis = function () {
            config(['cache.stores.failover.stores' => array_values(array_diff((array) config('cache.stores.failover.stores'), ['redis'])) ?: ['file']]);
            Cache::forgetDriver('failover');
        };

        try {
            if (Cache::store('file')->has($marker)) {
                $skipRedis();
            }
        } catch (\Throwable) {
            // File cache unreadable: keep the default failover order.
        }

        Event::listen(CacheFailedOver::class, function (CacheFailedOver $event) use ($marker, $skipRedis) {
            if ($event->storeName !== 'redis') {
                return;
            }
            Log::warning('Redis cache unavailable, using fallback store', ['error' => $event->exception->getMessage()]);
            try {
                Cache::store('file')->put($marker, true, (int) config('cache.stores.failover.retry_after', 30));
            } catch (\Throwable) {
            }
            $skipRedis();
        });
    }
}
