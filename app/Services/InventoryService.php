<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockMovement;
use App\Support\Money;

/**
 * The only place where stock quantities change. Every change writes a stock_movements row
 * (unique per source document line) and updates the batch projection in the same transaction.
 *
 * Costing method: actual batch cost. Each batch keeps its own unit cost (weighted inside the batch if the
 * same batch number is received twice). Sales are costed with the cost of the FEFO-allocated batches.
 */
class InventoryService
{
    /**
     * Receive stock into a batch (purchase, opening balance, positive adjustment into a new batch).
     *
     * @param  array{product_id:int, batch_number:string, quantity:mixed, unit_cost:mixed, expiry_date?:?string,
     *               manufacture_date?:?string, supplier_id?:?int, purchase_invoice_id?:?int, type:string,
     *               source_type:string, source_id:int, line_ref:string, date:string, reference?:?string, notes?:?string}  $data
     */
    public function receive(array $data): ProductBatch
    {
        $qty = Money::of($data['quantity']);
        if ($qty->isNegativeOrZero()) {
            throw new BusinessException(__('Quantity must be greater than zero.'));
        }
        $batchNumber = trim((string) $data['batch_number']);
        if ($batchNumber === '') {
            throw new BusinessException(__('Batch number is required.'));
        }

        $batch = ProductBatch::query()
            ->where('product_id', $data['product_id'])
            ->where('batch_number', $batchNumber)
            ->where('warehouse', 'MAIN')
            ->lockForUpdate()
            ->first();

        if (! $batch) {
            $batch = ProductBatch::query()->create([
                'product_id' => $data['product_id'],
                'batch_number' => $batchNumber,
                'warehouse' => 'MAIN',
                'supplier_id' => $data['supplier_id'] ?? null,
                'purchase_invoice_id' => $data['purchase_invoice_id'] ?? null,
                'manufacture_date' => $data['manufacture_date'] ?? null,
                'expiry_date' => $data['expiry_date'] ?? null,
                'unit_cost' => Money::round($data['unit_cost'], 4),
                'qty_received' => 0,
                'qty_on_hand' => 0,
            ]);
        } elseif (! empty($data['expiry_date']) && $batch->expiry_date
            && $batch->expiry_date->toDateString() !== (string) $data['expiry_date']) {
            throw new BusinessException(__('Batch :batch already exists with a different expiry date.', ['batch' => $batchNumber]));
        }

        $this->increase($batch, (string) $qty, (string) $data['unit_cost']);
        $batch->qty_received = Money::add($batch->qty_received, $qty);
        $batch->save();

        $this->movement($batch, (string) $qty, (string) $data['unit_cost'], $data);

        return $batch;
    }

    /**
     * Lock and pick sellable batches of a product in FEFO order (first expired, first out).
     * Expired batches are never sold. Throws when there is not enough sellable stock.
     *
     * @return array<int, array{batch: ProductBatch, quantity: string}>
     */
    public function allocateFefo(int $productId, mixed $quantity): array
    {
        $needed = Money::of($quantity);
        if ($needed->isNegativeOrZero()) {
            throw new BusinessException(__('Quantity must be greater than zero.'));
        }

        $batches = ProductBatch::query()
            ->where('product_id', $productId)
            ->where('qty_on_hand', '>', 0)
            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()->toDateString()))
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $allocations = [];
        foreach ($batches as $batch) {
            if ($needed->isZero()) {
                break;
            }
            $take = Money::of(Money::min($batch->qty_on_hand, $needed));
            if ($take->isPositive()) {
                $allocations[] = ['batch' => $batch, 'quantity' => (string) $take->toScale(3)];
                $needed = $needed->minus($take);
            }
        }

        if ($needed->isPositive()) {
            $product = Product::withTrashed()->find($productId);
            $available = Money::sub($quantity, $needed, 3);
            throw new BusinessException(__('Insufficient stock for :product. Available (not expired): :available', [
                'product' => $product?->name ?? '#'.$productId,
                'available' => Money::qty($available),
            ]));
        }

        return $allocations;
    }

    /** Remove stock from a locked batch. */
    public function issue(ProductBatch $batch, mixed $quantity, array $meta): StockMovement
    {
        $qty = Money::of($quantity);
        if ($qty->isNegativeOrZero()) {
            throw new BusinessException(__('Quantity must be greater than zero.'));
        }
        if (Money::cmp($batch->qty_on_hand, $qty) < 0) {
            throw new BusinessException(__('Insufficient stock in batch :batch. Available: :available', [
                'batch' => $batch->batch_number,
                'available' => Money::qty($batch->qty_on_hand),
            ]));
        }

        $batch->qty_on_hand = Money::sub($batch->qty_on_hand, $qty, 3);
        $batch->save();

        return $this->movement($batch, (string) $qty->negated(), (string) $batch->unit_cost, $meta);
    }

    /** Put stock back into an existing batch (sales return, cancellation, positive adjustment). */
    public function restock(ProductBatch $batch, mixed $quantity, array $meta, mixed $unitCost = null): StockMovement
    {
        $qty = Money::of($quantity);
        if ($qty->isNegativeOrZero()) {
            throw new BusinessException(__('Quantity must be greater than zero.'));
        }
        $locked = ProductBatch::query()->lockForUpdate()->findOrFail($batch->id);
        $cost = $unitCost !== null ? (string) $unitCost : (string) $locked->unit_cost;
        $this->increase($locked, (string) $qty, $cost);
        $locked->save();
        $batch->setRawAttributes($locked->getAttributes(), true);

        return $this->movement($locked, (string) $qty, $cost, $meta);
    }

    /** Recompute a batch's quantity from its movements (used by the reconciliation command). */
    public function movementSum(int $batchId): string
    {
        return (string) Money::of(StockMovement::query()->where('product_batch_id', $batchId)->sum('quantity'));
    }

    private function increase(ProductBatch $batch, string $qty, string $unitCost): void
    {
        $oldQty = Money::of($batch->qty_on_hand);
        $newQty = $oldQty->plus(Money::of($qty));
        if ($oldQty->isPositive() && $newQty->isPositive()) {
            $value = $oldQty->multipliedBy(Money::of($batch->unit_cost))->plus(Money::of($qty)->multipliedBy(Money::of($unitCost)));
            $batch->unit_cost = Money::div($value, $newQty, 4);
        } else {
            $batch->unit_cost = Money::round($unitCost, 4);
        }
        $batch->qty_on_hand = (string) $newQty->toScale(3);
    }

    private function movement(ProductBatch $batch, string $signedQty, string $unitCost, array $meta): StockMovement
    {
        foreach (['type', 'source_type', 'source_id', 'line_ref'] as $key) {
            if (! isset($meta[$key])) {
                throw new \InvalidArgumentException("Stock movement meta '{$key}' is required.");
            }
        }

        return StockMovement::query()->create([
            'product_id' => $batch->product_id,
            'product_batch_id' => $batch->id,
            'date' => $meta['date'] ?? today()->toDateString(),
            'type' => $meta['type'],
            'quantity' => $signedQty,
            'unit_cost' => Money::round($unitCost, 4),
            'source_type' => $meta['source_type'],
            'source_id' => $meta['source_id'],
            'line_ref' => $meta['line_ref'],
            'reference' => $meta['reference'] ?? null,
            'notes' => $meta['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);
    }
}
