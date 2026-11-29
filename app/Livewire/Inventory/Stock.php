<?php

namespace App\Livewire\Inventory;

use App\Services\ReportService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Stock extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $filter = 'all'; // all | low | out | expiring | expired

    #[Url]
    public string $view = 'batches'; // batches | products

    public function updating($name): void
    {
        $this->resetPage();
    }

    public function render(ReportService $reports)
    {
        $days = (int) setting('expiry_alert_days', 90);
        $s = trim($this->search);
        $today = today()->toDateString();

        if ($this->view === 'products' || in_array($this->filter, ['low', 'out'], true)) {
            $stock = DB::table('product_batches')->selectRaw('product_id, SUM(qty_on_hand) qty, SUM(qty_on_hand * unit_cost) value')->groupBy('product_id');
            $rows = DB::table('products as p')->whereNull('p.deleted_at')
                ->leftJoinSub($stock, 's', 's.product_id', '=', 'p.id')
                ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('p.name', 'like', "%{$s}%")->orWhere('p.sku', 'like', "{$s}%")->orWhere('p.barcode', $s)))
                ->when($this->filter === 'low', fn ($q) => $q->where('p.is_active', true)->whereRaw('COALESCE(s.qty,0) > 0')
                    ->whereRaw('COALESCE(s.qty,0) <= CASE WHEN p.reorder_level > p.min_stock THEN p.reorder_level ELSE p.min_stock END'))
                ->when($this->filter === 'out', fn ($q) => $q->where('p.is_active', true)->whereRaw('COALESCE(s.qty,0) <= 0'))
                ->orderBy('p.name')
                ->selectRaw('p.id, p.sku, p.name, p.min_stock, p.reorder_level, COALESCE(s.qty,0) qty, COALESCE(s.value,0) value')
                ->paginate(30);
            $mode = 'products';
        } else {
            $rows = DB::table('product_batches as b')->join('products as p', 'p.id', '=', 'b.product_id')
                ->leftJoin('suppliers as su', 'su.id', '=', 'b.supplier_id')
                ->where('b.qty_on_hand', '>', 0)
                ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('p.name', 'like', "%{$s}%")->orWhere('p.sku', 'like', "{$s}%")
                    ->orWhere('p.barcode', $s)->orWhere('b.batch_number', 'like', "%{$s}%")))
                ->when($this->filter === 'expiring', fn ($q) => $q->whereBetween('b.expiry_date', [$today, today()->addDays($days)->toDateString()]))
                ->when($this->filter === 'expired', fn ($q) => $q->where('b.expiry_date', '<', $today))
                ->orderBy('p.name')->orderByRaw('CASE WHEN b.expiry_date IS NULL THEN 1 ELSE 0 END')->orderBy('b.expiry_date')
                ->select('b.id', 'p.sku', 'p.name', 'b.batch_number', 'b.expiry_date', 'b.manufacture_date', 'b.qty_on_hand', 'b.unit_cost', 'su.name as supplier')
                ->paginate(30);
            $mode = 'batches';
        }

        return view('livewire.inventory.stock', [
            'rows' => $rows,
            'mode' => $mode,
            'days' => $days,
            'totalValue' => $reports->inventoryValue(),
        ])->title(__('Inventory'));
    }
}
