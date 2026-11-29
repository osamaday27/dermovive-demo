<?php

namespace App\Livewire\Purchases;

use App\Models\PurchaseInvoice;
use Livewire\Component;

class Show extends Component
{
    public PurchaseInvoice $purchase;

    public function mount(PurchaseInvoice $purchase): void
    {
        if ($purchase->status === 'draft') {
            $this->redirectRoute('purchases.edit', $purchase);
        }
        $this->purchase = $purchase;
    }

    public function render()
    {
        $this->purchase->load(['supplier', 'items.product', 'items.batch', 'allocations.receipt.paymentMethod', 'creator']);

        return view('livewire.purchases.show', ['p' => $this->purchase])->title(__('Purchase').' '.$this->purchase->number);
    }
}
