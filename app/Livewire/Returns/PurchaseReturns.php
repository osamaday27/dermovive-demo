<?php

namespace App\Livewire\Returns;

use App\Models\PurchaseReturn;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class PurchaseReturns extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $s = trim($this->search);
        $returns = PurchaseReturn::query()->with(['supplier:id,name', 'purchaseInvoice:id,number', 'reason'])
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', "%{$s}%")
                ->orWhereHas('purchaseInvoice', fn ($i) => $i->where('number', 'like', "%{$s}%"))
                ->orWhereHas('supplier', fn ($c) => $c->where('name', 'like', "%{$s}%"))))
            ->latest('date')->latest('id')->paginate(30);

        return view('livewire.returns.list', [
            'returns' => $returns,
            'kind' => 'purchase',
        ])->title(__('Purchase Returns'));
    }
}
