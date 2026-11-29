<?php

namespace App\Livewire\Concerns;

use App\Exceptions\BusinessException;
use Illuminate\Support\Facades\Gate;

trait InteractsWithUi
{
    protected function notify(string $message, string $type = 'success'): void
    {
        $this->dispatch('notify', type: $type, message: $message);
    }

    /**
     * Run a business action and turn rule violations into a visible error message instead of a crash.
     * Returns the action's result, or null when it failed.
     */
    protected function attempt(callable $action, ?string $success = null): mixed
    {
        try {
            $result = $action();
            if ($success) {
                $this->notify($success);
            }

            return $result;
        } catch (BusinessException $e) {
            $this->notify($e->getMessage(), 'error');
        } catch (\Illuminate\Database\QueryException $e) {
            report($e);
            $this->notify(str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getMessage(), 'UNIQUE')
                ? __('This operation was already recorded.')
                : __('A database error occurred. Nothing was saved.'), 'error');
        }

        return null;
    }

    protected function authorizeAbility(string $ability): void
    {
        Gate::authorize($ability);
    }

    /** Date range presets used by dashboards and reports. */
    protected function presetRange(string $preset): array
    {
        return match ($preset) {
            'today' => [today()->toDateString(), today()->toDateString()],
            'week' => [now()->startOfWeek()->toDateString(), today()->toDateString()],
            'year' => [now()->startOfYear()->toDateString(), today()->toDateString()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            default => [now()->startOfMonth()->toDateString(), today()->toDateString()],
        };
    }
}
