<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Receipt;
use App\Models\SalesReturn;
use App\Services\LedgerService;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Show extends Component
{
    use WithPagination;

    public Customer $customer;

    #[Url]
    public string $tab = 'invoices';

    public function mount(Customer $customer): void
    {
        $this->customer = $customer->load('category');
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->resetPage();
    }

    public function render(LedgerService $ledger)
    {
        $balance = $ledger->customerBalance($this->customer->id);
        $stats = Invoice::query()->where('customer_id', $this->customer->id)->where('status', 'posted')
            ->selectRaw('COUNT(*) n, COALESCE(SUM(grand_total),0) total, MAX(date) last_date')->first();

        $rows = match ($this->tab) {
            'receipts' => Receipt::query()->with('paymentMethod')->where('customer_id', $this->customer->id)->latest('date')->latest('id')->paginate(20),
            'returns' => SalesReturn::query()->with('invoice:id,number')->where('customer_id', $this->customer->id)->latest('date')->latest('id')->paginate(20),
            default => Invoice::query()->where('customer_id', $this->customer->id)->where('status', '!=', 'draft')->latest('date')->latest('id')->paginate(20),
        };

        return view('livewire.customers.show', compact('balance', 'stats', 'rows'))->title($this->customer->name);
    }
}
