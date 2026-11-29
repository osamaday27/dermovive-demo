<?php

namespace App\Livewire\Inventory;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\AdjustmentReason;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Services\StockAdjustmentService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

class Adjust extends Component
{
    use InteractsWithUi;

    public string $kind = 'adjustment'; // adjustment | opening

    #[Url]
    public ?int $batch = null;

    public string $date = '';

    public ?int $reasonId = null;

    public string $notes = '';

    public string $productSearch = '';

    /** adjustment: [{batch_id, product, batch_number, expiry, current, new_qty}] ; opening: [{product_id, product, batch_number, expiry_date, quantity, unit_cost}] */
    public array $lines = [];

    public function mount(string $kind = 'adjustment'): void
    {
        Gate::authorize('inventory.adjust');
        $this->kind = $kind === 'opening' ? 'opening' : 'adjustment';
        $this->date = today()->toDateString();
        if ($this->batch && $this->kind === 'adjustment') {
            $b = ProductBatch::query()->with('product')->find($this->batch);
            if ($b) {
                $this->addBatchLine($b);
            }
        }
    }

    public function addProduct(int $productId): void
    {
        $product = Product::query()->findOrFail($productId);
        if ($this->kind === 'opening') {
            $this->lines[] = ['product_id' => $product->id, 'product' => $product->sku.' — '.$product->name, 'batch_number' => '',
                'expiry_date' => '', 'quantity' => '', 'unit_cost' => (string) (float) $product->purchase_price];
        } else {
            $batches = ProductBatch::query()->where('product_id', $product->id)->where(fn ($q) => $q->where('qty_on_hand', '>', 0)
                ->orWhere('updated_at', '>=', now()->subYear()))->orderBy('expiry_date')->get();
            if ($batches->isEmpty()) {
                $this->notify(__('This product has no batches yet. Use opening stock / stock in.'), 'warning');
            }
            foreach ($batches as $b) {
                $b->setRelation('product', $product);
                $this->addBatchLine($b);
            }
        }
        $this->productSearch = '';
    }

    private function addBatchLine(ProductBatch $b): void
    {
        foreach ($this->lines as $l) {
            if (($l['batch_id'] ?? null) === $b->id) {
                return;
            }
        }
        $this->lines[] = ['batch_id' => $b->id, 'product' => $b->product->sku.' — '.$b->product->name, 'batch_number' => $b->batch_number,
            'expiry' => $b->expiry_date?->format('d/m/Y'), 'current' => qty($b->qty_on_hand), 'new_qty' => qty($b->qty_on_hand)];
    }

    public function removeLine(int $i): void
    {
        unset($this->lines[$i]);
        $this->lines = array_values($this->lines);
    }

    public function save(StockAdjustmentService $service)
    {
        Gate::authorize('inventory.adjust');
        if ($this->kind === 'opening') {
            $this->validate([
                'date' => 'required|date',
                'lines' => 'required|array|min:1',
                'lines.*.batch_number' => 'required|string|max:60',
                'lines.*.expiry_date' => 'nullable|date',
                'lines.*.quantity' => 'required|numeric|gt:0',
                'lines.*.unit_cost' => 'required|numeric|min:0',
            ]);
            $result = $this->attempt(fn () => $service->opening($this->date, $this->notes ?: null, array_map(fn ($l) => [
                'product_id' => $l['product_id'], 'batch_number' => $l['batch_number'], 'quantity' => $l['quantity'],
                'unit_cost' => $l['unit_cost'], 'expiry_date' => $l['expiry_date'] ?: null,
            ], $this->lines)));
        } else {
            $this->validate([
                'date' => 'required|date',
                'reasonId' => 'required|exists:adjustment_reasons,id',
                'notes' => 'required|string|min:3|max:1000',
                'lines' => 'required|array|min:1',
                'lines.*.new_qty' => 'required|numeric|min:0',
            ]);
            $changed = array_values(array_filter($this->lines, fn ($l) => (float) $l['new_qty'] !== (float) str_replace(',', '', $l['current'])));
            if (! $changed) {
                $this->notify(__('No quantity was changed.'), 'warning');

                return null;
            }
            $result = $this->attempt(fn () => $service->adjust($this->date, (int) $this->reasonId, $this->notes,
                array_map(fn ($l) => ['product_batch_id' => $l['batch_id'], 'new_qty' => $l['new_qty']], $changed)));
        }

        if ($result) {
            session()->flash('success', __('Stock document :number posted.', ['number' => $result->number]));

            return redirect()->route('inventory.adjustments');
        }

        return null;
    }

    public function render()
    {
        $results = [];
        $s = trim($this->productSearch);
        if (mb_strlen($s) >= 1) {
            $results = Product::query()->where('is_active', true)
                ->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "{$s}%")->orWhere('barcode', $s))
                ->orderBy('name')->limit(10)->get(['id', 'sku', 'name']);
        }

        return view('livewire.inventory.adjust', [
            'results' => $results,
            'reasons' => AdjustmentReason::query()->active()->ordered()->get(),
        ])->title($this->kind === 'opening' ? __('Opening stock / stock in') : __('Stock adjustment'));
    }
}
