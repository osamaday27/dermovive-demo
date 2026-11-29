<?php

namespace App\Livewire\Suppliers;

use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\Receipt;
use App\Models\Supplier;
use App\Services\LedgerService;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Show extends Component
{
    use WithPagination;

    public Supplier $supplier;

    #[Url]
    public string $tab = 'purchases';

    public function mount(Supplier $supplier): void
    {
        $this->supplier = $supplier;
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->resetPage();
    }

    public function render(LedgerService $ledger)
    {
        $balance = $ledger->supplierBalance($this->supplier->id);
        $rows = match ($this->tab) {
            'payments' => Receipt::query()->with('paymentMethod')->where('supplier_id', $this->supplier->id)->latest('date')->latest('id')->paginate(20),
            'returns' => PurchaseReturn::query()->with('purchaseInvoice:id,number')->where('supplier_id', $this->supplier->id)->latest('date')->paginate(20),
            default => PurchaseInvoice::query()->where('supplier_id', $this->supplier->id)->latest('date')->latest('id')->paginate(20),
        };

        return view('livewire.suppliers.show', compact('balance', 'rows'))->title($this->supplier->name);
    }
}
