<?php

namespace App\Livewire\Sales;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Invoices extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $payment = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $salesperson = '';

    public function mount(): void
    {
        abort_unless(Gate::any(['sales.view_all', 'sales.create']), 403);
        $this->from = $this->from ?: now()->startOfMonth()->toDateString();
        $this->to = $this->to ?: today()->toDateString();
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $user = auth()->user();
        $s = trim($this->search);
        $base = Invoice::query()
            ->when(! $user->hasPermission('sales.view_all'), fn ($q) => $q->where(fn ($w) => $w->where('created_by', $user->id)->orWhere('salesperson_id', $user->id)))
            ->whereBetween('date', [$this->from, $this->to])
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', "%{$s}%")->orWhere('order_reference', 'like', "%{$s}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "{$s}%"))))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->payment !== '', fn ($q) => $q->where('status', 'posted')->where('payment_status', $this->payment))
            ->when($this->salesperson !== '', fn ($q) => $q->where('salesperson_id', $this->salesperson));

        $totals = (clone $base)->where('status', 'posted')
            ->selectRaw('COUNT(*) n, COALESCE(SUM(grand_total),0) total, COALESCE(SUM(paid_total),0) paid, COALESCE(SUM(returned_total),0) returned')->first();
        $invoices = $base->with(['customer:id,name,code', 'salesperson:id,name'])->orderByDesc('date')->orderByDesc('id')->paginate(30);

        return view('livewire.sales.invoices', [
            'invoices' => $invoices,
            'totals' => $totals,
            'salespeople' => $user->hasPermission('sales.view_all') ? User::query()->orderBy('name')->get(['id', 'name']) : collect(),
        ])->title(__('Sales Invoices'));
    }
}
