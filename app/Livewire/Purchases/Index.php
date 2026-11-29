<?php

namespace App\Livewire\Purchases;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\PurchaseInvoice;
use App\Services\PurchaseService;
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
    public string $status = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function mount(): void
    {
        $this->from = $this->from ?: now()->startOfYear()->toDateString();
        $this->to = $this->to ?: today()->toDateString();
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function deleteDraft(int $id, PurchaseService $service): void
    {
        Gate::authorize('purchases.manage');
        $this->attempt(fn () => $service->deleteDraft(PurchaseInvoice::query()->findOrFail($id)) ?? true, __('Draft deleted.'));
    }

    public function render()
    {
        $s = trim($this->search);
        $purchases = PurchaseInvoice::query()->with('supplier:id,name')
            ->whereBetween('date', [$this->from, $this->to])
            ->when($this->status === 'draft', fn ($q) => $q->where('status', 'draft'))
            ->when(in_array($this->status, ['unpaid', 'partial', 'paid'], true), fn ($q) => $q->where('status', 'posted')->where('payment_status', $this->status))
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', "%{$s}%")->orWhere('supplier_invoice_number', 'like', "%{$s}%")
                ->orWhereHas('supplier', fn ($x) => $x->where('name', 'like', "%{$s}%"))))
            ->orderByDesc('date')->orderByDesc('id')->paginate(30);

        return view('livewire.purchases.index', compact('purchases'))->title(__('Purchases'));
    }
}
