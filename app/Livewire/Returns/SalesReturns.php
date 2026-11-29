<?php

namespace App\Livewire\Returns;

use App\Models\SalesReturn;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class SalesReturns extends Component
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
        $returns = SalesReturn::query()->with(['customer:id,name', 'invoice:id,number', 'reason'])
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', "%{$s}%")
                ->orWhereHas('invoice', fn ($i) => $i->where('number', 'like', "%{$s}%"))
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$s}%"))))
            ->latest('date')->latest('id')->paginate(30);

        return view('livewire.returns.list', [
            'returns' => $returns,
            'kind' => 'sales',
        ])->title(__('Sales Returns'));
    }
}
