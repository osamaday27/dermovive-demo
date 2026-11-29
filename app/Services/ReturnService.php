<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceItemBatch;
use App\Models\ProductBatch;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\PurchaseReturn;
use App\Models\SalesReturn;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Full and partial returns against an original posted document.
 * Returned quantity is limited to (sold - already returned). Values are taken pro-rata from the original
 * line (after discounts, with its frozen VAT rate), so a full return exactly reverses the invoice.
 */
class ReturnService
{
    public function __construct(
        private DocumentNumberService $numbers,
        private InventoryService $inventory,
        private LedgerService $ledger,
        private TreasuryService $treasury,
    ) {
    }

    /**
     * @param  array{invoice_id:int, date:string, return_reason_id?:?int, notes?:?string, refund_amount?:mixed,
     *               refund_account_id?:?int, items:array<int, array{invoice_item_id:int, quantity:mixed, condition?:string}>}  $data
     */
    public function salesReturn(array $data, ?string $idempotencyKey = null): SalesReturn
    {
        return DB::transaction(function () use ($data, $idempotencyKey) {
            if ($idempotencyKey && ($existing = SalesReturn::query()->where('idempotency_key', $idempotencyKey)->first())) {
                return $existing;
            }
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($data['invoice_id']);
            if ($invoice->status !== 'posted') {
                throw new BusinessException(__('Returns are only possible on posted invoices.'));
            }

            $rows = array_values(array_filter($data['items'] ?? [], fn ($r) => Money::cmp($r['quantity'] ?? 0, 0) > 0));
            if (! $rows) {
                throw new BusinessException(__('Enter a quantity for at least one item.'));
            }

            $return = SalesReturn::query()->create([
                'number' => $this->numbers->next('sales_return'),
                'date' => $data['date'],
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'return_reason_id' => $data['return_reason_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'idempotency_key' => $idempotencyKey,
                'created_by' => auth()->id(),
            ]);

            $subtotal = '0';
            $vat = '0';
            $cost = '0';
            foreach ($rows as $row) {
                $item = InvoiceItem::query()->lockForUpdate()->findOrFail($row['invoice_item_id']);
                if ((int) $item->invoice_id !== (int) $invoice->id) {
                    throw new BusinessException(__('Item does not belong to this invoice.'));
                }
                $qty = Money::round($row['quantity'], 3);
                if (Money::cmp($qty, $item->returnableQty()) > 0) {
                    throw new BusinessException(__('Returned quantity exceeds the returnable quantity (:qty) for :product.', [
                        'qty' => qty($item->returnableQty()), 'product' => $item->description,
                    ]));
                }
                $condition = ($row['condition'] ?? 'resaleable') === 'damaged' ? 'damaged' : 'resaleable';
                $isFull = Money::cmp(Money::add($item->returned_qty, $qty), $item->quantity) === 0;

                // Pro-rata values; the line that completes the return takes the exact remainder.
                if ($isFull) {
                    $done = $return->newQuery()->getConnection()->table('sales_return_items')
                        ->where('invoice_item_id', $item->id)->selectRaw('COALESCE(SUM(line_subtotal),0) s, COALESCE(SUM(vat_amount),0) v')->first();
                    $lineSub = Money::sub($item->line_subtotal, $done->s);
                    $lineVat = Money::sub($item->vat_amount, $done->v);
                } else {
                    $lineSub = Money::round(Money::div(Money::mul($item->line_subtotal, $qty, 6), $item->quantity, 6));
                    $lineVat = Money::round(Money::div(Money::mul($item->vat_amount, $qty, 6), $item->quantity, 6));
                }

                // Put quantities back on the batches they were sold from.
                $left = $qty;
                $lineCost = '0';
                $allocs = InvoiceItemBatch::query()->where('invoice_item_id', $item->id)->lockForUpdate()->orderByDesc('id')->get();
                foreach ($allocs as $alloc) {
                    if (Money::cmp($left, 0) <= 0) {
                        break;
                    }
                    $available = Money::sub($alloc->quantity, $alloc->returned_qty, 3);
                    $take = Money::min($available, $left);
                    if (Money::cmp($take, 0) <= 0) {
                        continue;
                    }
                    $batch = ProductBatch::query()->findOrFail($alloc->product_batch_id);
                    $meta = ['source_type' => 'sales_return', 'source_id' => $return->id, 'date' => $data['date'], 'reference' => $return->number];
                    $this->inventory->restock($batch, $take, $meta + ['type' => 'sales_return_in', 'line_ref' => 'a'.$alloc->id], $alloc->unit_cost);
                    if ($condition === 'damaged') {
                        // Recorded separately: back in, then written off, so the loss is traceable and not resold.
                        $this->inventory->issue($batch->fresh(), $take, $meta + ['type' => 'damaged_write_off', 'line_ref' => 'w'.$alloc->id,
                            'notes' => __('Damaged / expired return')]);
                    }
                    $alloc->returned_qty = Money::add($alloc->returned_qty, $take);
                    $alloc->save();
                    $lineCost = Money::add($lineCost, Money::mul($take, $alloc->unit_cost, 4));
                    $left = Money::sub($left, $take, 3);
                }

                $return->items()->create([
                    'invoice_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'quantity' => $qty,
                    'unit_price' => $item->unit_price,
                    'vat_rate' => $item->vat_rate,
                    'line_subtotal' => $lineSub,
                    'vat_amount' => $lineVat,
                    'line_total' => Money::add($lineSub, $lineVat),
                    'unit_cost' => Money::div($lineCost, $qty, 4),
                    'condition' => $condition,
                ]);
                $item->returned_qty = Money::add($item->returned_qty, $qty);
                $item->save();

                $subtotal = Money::add($subtotal, $lineSub);
                $vat = Money::add($vat, $lineVat);
                $cost = Money::add($cost, $lineCost);
            }

            $total = Money::add($subtotal, $vat);
            $refund = Money::round($data['refund_amount'] ?? 0);
            if (Money::cmp($refund, $total) > 0) {
                throw new BusinessException(__('Refund cannot exceed the return total.'));
            }
            if (Money::cmp($refund, 0) > 0 && empty($data['refund_account_id'])) {
                throw new BusinessException(__('Please select a treasury account.'));
            }

            $return->update([
                'subtotal' => $subtotal, 'vat_total' => $vat, 'total' => $total, 'cost_total' => Money::round($cost, 2),
                'refund_amount' => $refund, 'refund_account_id' => Money::cmp($refund, 0) > 0 ? $data['refund_account_id'] : null,
            ]);

            $invoice->returned_total = Money::add($invoice->returned_total, $total);
            $allReturned = ! InvoiceItem::query()->where('invoice_id', $invoice->id)->whereColumn('returned_qty', '<', 'quantity')->exists();
            $invoice->return_status = $allReturned ? 'full' : 'partial';
            ReceiptService::refreshPaymentStatus($invoice);
            $invoice->save();

            $this->ledger->customer($invoice->customer_id, ['date' => $data['date'], 'type' => 'sales_return', 'credit' => $total,
                'source_type' => 'sales_return', 'source_id' => $return->id, 'reference' => $return->number,
                'description' => __('Sales return').' '.$return->number.' / '.$invoice->number]);

            if (Money::cmp($refund, 0) > 0) {
                $this->ledger->customer($invoice->customer_id, ['date' => $data['date'], 'type' => 'refund', 'debit' => $refund,
                    'source_type' => 'sales_return', 'source_id' => $return->id, 'line_ref' => 'refund', 'reference' => $return->number,
                    'description' => __('Refund paid')]);
                $this->treasury->record((int) $data['refund_account_id'], ['date' => $data['date'], 'type' => 'customer_refund', 'out' => $refund,
                    'source_type' => 'sales_return', 'source_id' => $return->id, 'reference' => $return->number,
                    'description' => __('Refund paid').' - '.$invoice->number]);
            }

            AuditService::log('sales_return.posted', $return, null, $return->only(['number', 'total', 'refund_amount']), $data['notes'] ?? null);

            return $return->fresh('items');
        }, 3);
    }

    /**
     * @param  array{purchase_invoice_id:int, date:string, return_reason_id?:?int, notes?:?string, refund_amount?:mixed,
     *               refund_account_id?:?int, items:array<int, array{purchase_invoice_item_id:int, quantity:mixed}>}  $data
     */
    public function purchaseReturn(array $data, ?string $idempotencyKey = null): PurchaseReturn
    {
        return DB::transaction(function () use ($data, $idempotencyKey) {
            if ($idempotencyKey && ($existing = PurchaseReturn::query()->where('idempotency_key', $idempotencyKey)->first())) {
                return $existing;
            }
            $purchase = PurchaseInvoice::query()->lockForUpdate()->findOrFail($data['purchase_invoice_id']);
            if ($purchase->status !== 'posted') {
                throw new BusinessException(__('Returns are only possible on posted invoices.'));
            }
            $rows = array_values(array_filter($data['items'] ?? [], fn ($r) => Money::cmp($r['quantity'] ?? 0, 0) > 0));
            if (! $rows) {
                throw new BusinessException(__('Enter a quantity for at least one item.'));
            }

            $return = PurchaseReturn::query()->create([
                'number' => $this->numbers->next('purchase_return'),
                'date' => $data['date'],
                'purchase_invoice_id' => $purchase->id,
                'supplier_id' => $purchase->supplier_id,
                'return_reason_id' => $data['return_reason_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'idempotency_key' => $idempotencyKey,
                'created_by' => auth()->id(),
            ]);

            $subtotal = '0';
            $vat = '0';
            foreach ($rows as $row) {
                $item = PurchaseInvoiceItem::query()->lockForUpdate()->findOrFail($row['purchase_invoice_item_id']);
                if ((int) $item->purchase_invoice_id !== (int) $purchase->id) {
                    throw new BusinessException(__('Item does not belong to this invoice.'));
                }
                $qty = Money::round($row['quantity'], 3);
                $returnable = Money::sub($item->quantity, $item->returned_qty, 3);
                if (Money::cmp($qty, $returnable) > 0) {
                    throw new BusinessException(__('Returned quantity exceeds the returnable quantity (:qty) for :product.', [
                        'qty' => qty($returnable), 'product' => $item->product?->name,
                    ]));
                }
                $batch = ProductBatch::query()->lockForUpdate()->findOrFail($item->product_batch_id);
                $this->inventory->issue($batch, $qty, ['type' => 'purchase_return_out', 'source_type' => 'purchase_return',
                    'source_id' => $return->id, 'line_ref' => 'i'.$item->id, 'date' => $data['date'], 'reference' => $return->number]);

                $isFull = Money::cmp($qty, $returnable) === 0;
                if ($isFull) {
                    $done = $return->newQuery()->getConnection()->table('purchase_return_items')
                        ->where('purchase_invoice_item_id', $item->id)->selectRaw('COALESCE(SUM(line_subtotal),0) s, COALESCE(SUM(vat_amount),0) v')->first();
                    $lineSub = Money::sub($item->line_subtotal, $done->s);
                    $lineVat = Money::sub($item->vat_amount, $done->v);
                } else {
                    $lineSub = Money::round(Money::div(Money::mul($item->line_subtotal, $qty, 6), $item->quantity, 6));
                    $lineVat = Money::round(Money::div(Money::mul($item->vat_amount, $qty, 6), $item->quantity, 6));
                }

                $return->items()->create([
                    'purchase_invoice_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_batch_id' => $batch->id,
                    'quantity' => $qty,
                    'unit_cost' => $item->unit_cost,
                    'vat_rate' => $item->vat_rate,
                    'line_subtotal' => $lineSub,
                    'vat_amount' => $lineVat,
                    'line_total' => Money::add($lineSub, $lineVat),
                ]);
                $item->returned_qty = Money::add($item->returned_qty, $qty);
                $item->save();
                $subtotal = Money::add($subtotal, $lineSub);
                $vat = Money::add($vat, $lineVat);
            }

            $total = Money::add($subtotal, $vat);
            $refund = Money::round($data['refund_amount'] ?? 0);
            if (Money::cmp($refund, $total) > 0) {
                throw new BusinessException(__('Refund cannot exceed the return total.'));
            }
            if (Money::cmp($refund, 0) > 0 && empty($data['refund_account_id'])) {
                throw new BusinessException(__('Please select a treasury account.'));
            }
            $return->update(['subtotal' => $subtotal, 'vat_total' => $vat, 'total' => $total, 'refund_amount' => $refund,
                'refund_account_id' => Money::cmp($refund, 0) > 0 ? $data['refund_account_id'] : null]);

            $purchase->returned_total = Money::add($purchase->returned_total, $total);
            $allReturned = ! PurchaseInvoiceItem::query()->where('purchase_invoice_id', $purchase->id)->whereColumn('returned_qty', '<', 'quantity')->exists();
            $purchase->return_status = $allReturned ? 'full' : 'partial';
            ReceiptService::refreshPaymentStatus($purchase);
            $purchase->save();

            $this->ledger->supplier($purchase->supplier_id, ['date' => $data['date'], 'type' => 'purchase_return', 'debit' => $total,
                'source_type' => 'purchase_return', 'source_id' => $return->id, 'reference' => $return->number,
                'description' => __('Purchase return').' '.$return->number.' / '.$purchase->number]);

            if (Money::cmp($refund, 0) > 0) {
                $this->ledger->supplier($purchase->supplier_id, ['date' => $data['date'], 'type' => 'supplier_refund', 'credit' => $refund,
                    'source_type' => 'purchase_return', 'source_id' => $return->id, 'line_ref' => 'refund', 'reference' => $return->number,
                    'description' => __('Refund received')]);
                $this->treasury->record((int) $data['refund_account_id'], ['date' => $data['date'], 'type' => 'supplier_refund', 'in' => $refund,
                    'source_type' => 'purchase_return', 'source_id' => $return->id, 'reference' => $return->number,
                    'description' => __('Refund received').' - '.$purchase->number]);
            }

            AuditService::log('purchase_return.posted', $return, null, $return->only(['number', 'total', 'refund_amount']), $data['notes'] ?? null);

            return $return->fresh('items');
        }, 3);
    }
}
