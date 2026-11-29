<?php

namespace App\Livewire\Inventory;

use App\Models\StockAdjustment;
use Livewire\Component;
use Livewire\WithPagination;

class Adjustments extends Component
{
    use WithPagination;

    public ?int $openId = null;

    public function toggle(int $id): void
    {
        $this->openId = $this->openId === $id ? null : $id;
    }

    public function render()
    {
        return view('livewire.inventory.adjustments', [
            'adjustments' => StockAdjustment::query()->with(['reason', 'user:id,name'])->withCount('items')->latest('date')->latest('id')->paginate(25),
            'detail' => $this->openId ? StockAdjustment::query()->with('items.product:id,sku,name')->find($this->openId) : null,
        ])->title(__('Adjustments'));
    }
}
