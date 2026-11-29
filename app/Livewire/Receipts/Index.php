<?php

namespace App\Livewire\Receipts;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\Receipt;
use App\Services\ReceiptService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use InteractsWithUi, WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $type = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public bool $showReverse = false;

    public ?int $reverseId = null;

    public string $reverseReason = '';

    public function mount(): void
    {
        $this->from = $this->from ?: now()->startOfMonth()->toDateString();
        $this->to = $this->to ?: today()->toDateString();
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function askReverse(int $id): void
    {
        Gate::authorize('receipts.reverse');
        $this->reverseId = $id;
        $this->reverseReason = '';
        $this->showReverse = true;
    }

    public function reverse(ReceiptService $service): void
    {
        Gate::authorize('receipts.reverse');
        $this->validate(['reverseReason' => 'required|string|min:3|max:1000']);
        $receipt = Receipt::query()->findOrFail($this->reverseId);
        if ($this->attempt(fn () => $service->reverse($receipt, $this->reverseReason) ?? true, __('Receipt reversed.'))) {
            $this->showReverse = false;
        }
    }

    public function render()
    {
        $s = trim($this->search);
        $receipts = Receipt::query()->with(['customer:id,name', 'supplier:id,name', 'paymentMethod', 'account'])
            ->whereBetween('date', [$this->from, $this->to])
            ->when($this->type !== '', fn ($q) => $q->where('type', $this->type))
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', "%{$s}%")->orWhere('reference', 'like', "%{$s}%")
                ->orWhere('amount', $s)
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$s}%"))
                ->orWhereHas('supplier', fn ($c) => $c->where('name', 'like', "%{$s}%"))))
            ->orderByDesc('date')->orderByDesc('id')->paginate(30);

        return view('livewire.receipts.index', compact('receipts'))->title(__('Receipts'));
    }
}
