<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\ProductBatch;
use App\Models\StockAdjustment;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class StockAdjustmentService
{
    public function __construct(private DocumentNumberService $numbers, private InventoryService $inventory)
    {
    }

    /**
     * Count-based adjustment: the user enters the counted quantity per batch; the difference is posted.
     *
     * @param  array<int, array{product_batch_id:int, new_qty:mixed}>  $items
     */
    public function adjust(string $date, int $reasonId, ?string $notes, array $items): StockAdjustment
    {
        if (! $reasonId) {
            throw new BusinessException(__('An adjustment reason is required.'));
        }
        if (! $items) {
            throw new BusinessException(__('Add at least one item.'));
        }

        return DB::transaction(function () use ($date, $reasonId, $notes, $items) {
            $adjustment = StockAdjustment::query()->create([
                'number' => $this->numbers->next('stock_adjustment'),
                'kind' => 'adjustment',
                'date' => $date,
                'adjustment_reason_id' => $reasonId,
                'notes' => $notes,
                'created_by' => auth()->id(),
            ]);

            usort($items, fn ($a, $b) => $a['product_batch_id'] <=> $b['product_batch_id']);
            foreach ($items as $row) {
                $batch = ProductBatch::query()->lockForUpdate()->findOrFail($row['product_batch_id']);
                $new = Money::round($row['new_qty'], 3);
                if (Money::cmp($new, 0) < 0) {
                    throw new BusinessException(__('Quantity cannot be negative.'));
                }
                $current = Money::round($batch->qty_on_hand, 3);
                $diff = Money::sub($new, $current, 3);
                $item = $adjustment->items()->create([
                    'product_id' => $batch->product_id,
                    'product_batch_id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                    'current_qty' => $current,
                    'new_qty' => $new,
                    'diff_qty' => $diff,
                    'unit_cost' => $batch->unit_cost,
                ]);
                $meta = ['source_type' => 'stock_adjustment', 'source_id' => $adjustment->id, 'line_ref' => 'i'.$item->id,
                    'date' => $date, 'reference' => $adjustment->number, 'notes' => $notes];
                if (Money::cmp($diff, 0) > 0) {
                    $this->inventory->restock($batch, $diff, $meta + ['type' => 'adjustment_in']);
                } elseif (Money::cmp($diff, 0) < 0) {
                    $this->inventory->issue($batch, Money::sub(0, $diff, 3), $meta + ['type' => 'adjustment_out']);
                }
            }
            AuditService::log('stock.adjusted', $adjustment, null, ['items' => count($items)], $notes);

            return $adjustment->fresh('items');
        });
    }

    /**
     * Opening stock / stock-in without a purchase: creates batches with their cost and expiry.
     *
     * @param  array<int, array{product_id:int, batch_number:string, quantity:mixed, unit_cost:mixed, expiry_date?:?string}>  $items
     */
    public function opening(string $date, ?string $notes, array $items): StockAdjustment
    {
        if (! $items) {
            throw new BusinessException(__('Add at least one item.'));
        }

        return DB::transaction(function () use ($date, $notes, $items) {
            $adjustment = StockAdjustment::query()->create([
                'number' => $this->numbers->next('stock_adjustment'),
                'kind' => 'opening',
                'date' => $date,
                'notes' => $notes,
                'created_by' => auth()->id(),
            ]);
            foreach ($items as $row) {
                $item = $adjustment->items()->create([
                    'product_id' => $row['product_id'],
                    'batch_number' => $row['batch_number'],
                    'expiry_date' => ($row['expiry_date'] ?? null) ?: null,
                    'current_qty' => 0,
                    'new_qty' => $row['quantity'],
                    'diff_qty' => $row['quantity'],
                    'unit_cost' => Money::round($row['unit_cost'], 4),
                ]);
                $batch = $this->inventory->receive([
                    'product_id' => $row['product_id'],
                    'batch_number' => $row['batch_number'],
                    'quantity' => $row['quantity'],
                    'unit_cost' => $row['unit_cost'],
                    'expiry_date' => ($row['expiry_date'] ?? null) ?: null,
                    'type' => 'opening',
                    'source_type' => 'stock_adjustment',
                    'source_id' => $adjustment->id,
                    'line_ref' => 'i'.$item->id,
                    'date' => $date,
                    'reference' => $adjustment->number,
                ]);
                $item->update(['product_batch_id' => $batch->id]);
            }
            AuditService::log('stock.opening', $adjustment, null, ['items' => count($items)], $notes);

            return $adjustment->fresh('items');
        });
    }
}
