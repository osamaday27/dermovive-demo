<?php

namespace App\Livewire\Inventory;

use App\Models\StockMovement;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Movements extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $type = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function mount(): void
    {
        $this->from = $this->from ?: now()->startOfMonth()->toDateString();
        $this->to = $this->to ?: today()->toDateString();
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $s = trim($this->search);
        $movements = StockMovement::query()->with(['product:id,sku,name', 'batch:id,batch_number', 'user:id,name'])
            ->whereBetween('date', [$this->from, $this->to])
            ->when($this->type !== '', fn ($q) => $q->where('type', $this->type))
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('reference', 'like', "%{$s}%")
                ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "{$s}%"))))
            ->orderByDesc('date')->orderByDesc('id')->paginate(40);

        $types = ['opening', 'purchase_in', 'sale_out', 'sale_cancel', 'sales_return_in', 'damaged_write_off', 'purchase_return_out', 'adjustment_in', 'adjustment_out'];

        return view('livewire.inventory.movements', compact('movements', 'types'))->title(__('Stock movements'));
    }
}
