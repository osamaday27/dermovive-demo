<?php

namespace App\Livewire;

use App\Services\ReportService;
use Livewire\Component;

class Notifications extends Component
{
    public function placeholder()
    {
        return '<div class="w-8 h-8"></div>';
    }

    public function render(ReportService $reports)
    {
        $items = [];
        if (auth()->user()->hasPermission('inventory.view')) {
            $low = $reports->lowStockQuery()->count();
            $days = (int) setting('expiry_alert_days', 90);
            $expiring = $reports->expiringQuery($days)->count();
            $expired = $reports->expiredQuery()->count();
            if ($low) {
                $items[] = ['label' => __(':count products at or below reorder level', ['count' => $low]), 'url' => route('inventory.stock', ['filter' => 'low']), 'type' => 'warning'];
            }
            if ($expiring) {
                $items[] = ['label' => __(':count batches expire within :days days', ['count' => $expiring, 'days' => $days]), 'url' => route('inventory.stock', ['filter' => 'expiring']), 'type' => 'warning'];
            }
            if ($expired) {
                $items[] = ['label' => __(':count expired batches still in stock', ['count' => $expired]), 'url' => route('inventory.stock', ['filter' => 'expired']), 'type' => 'danger'];
            }
        }
        if (auth()->user()->hasPermission('backups.manage')) {
            $last = \App\Models\BackupLog::query()->where('status', 'success')->latest('id')->first();
            if (! $last || $last->created_at->lt(now()->subDay())) {
                $items[] = ['label' => __('No successful backup in the last 24 hours'), 'url' => route('backups.index'), 'type' => 'danger'];
            } elseif (empty($last->copies)) {
                $items[] = ['label' => __('Last backup exists only on this disk. Configure an external drive.'), 'url' => route('backups.index'), 'type' => 'warning'];
            }
        }

        return view('livewire.notifications', ['items' => $items]);
    }
}
