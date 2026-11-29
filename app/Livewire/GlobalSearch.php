<?php

namespace App\Livewire;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $q = '';

    public function render()
    {
        $results = [];
        $term = trim($this->q);
        $user = auth()->user();
        if (mb_strlen($term) >= 2) {
            if ($user->hasPermission('customers.view')) {
                foreach (Customer::query()->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%"))->limit(5)->get(['id', 'name', 'code']) as $c) {
                    $results[] = ['group' => __('Customers'), 'label' => $c->name, 'sub' => $c->code, 'url' => route('customers.show', $c)];
                }
            }
            if ($user->hasPermission('products.view')) {
                foreach (Product::query()->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "{$term}%")
                    ->orWhere('barcode', $term))->limit(5)->get(['id', 'name', 'sku']) as $p) {
                    $results[] = ['group' => __('Products'), 'label' => $p->name, 'sub' => $p->sku, 'url' => route('products.index', ['search' => $p->sku])];
                }
            }
            if ($user->hasPermission('sales.view_all') || $user->hasPermission('sales.create')) {
                $q = Invoice::query()->with('customer:id,name')->where('number', 'like', "%{$term}%");
                if (! $user->hasPermission('sales.view_all')) {
                    $q->where('created_by', $user->id);
                }
                foreach ($q->limit(5)->get(['id', 'number', 'customer_id']) as $i) {
                    $results[] = ['group' => __('Invoices'), 'label' => $i->number, 'sub' => $i->customer?->name, 'url' => route('invoices.show', $i)];
                }
            }
        }

        return view('livewire.global-search', ['results' => $results]);
    }
}
