<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(
        private DocumentNumberService $numbers,
        private InventoryService $inventory,
        private LedgerService $ledger,
        private ReceiptService $receipts,
    ) {
    }

    /**
     * @param  array{supplier_id:int, date:string, supplier_invoice_number?:?string, notes?:?string, discount?:mixed,
     *               items:array<int, array{product_id:int, quantity:mixed, unit_cost:mixed, discount_amount?:mixed,
     *               vat_rate?:mixed, batch_number?:?string, expiry_date?:?string, manufacture_date?:?string}>}  $data
     */
    public function saveDraft(array $data, ?PurchaseInvoice $purchase = null): PurchaseInvoice
    {
        return DB::transaction(function () use ($data, $purchase) {
            if ($purchase && $purchase->status !== 'draft') {
                throw new BusinessException(__('Posted documents cannot be edited.'));
            }
            $supplier = Supplier::query()->find($data['supplier_id'] ?? 0);
            if (! $supplier) {
                throw new BusinessException(__('Please select a supplier.'));
            }
            if (empty($data['items'])) {
                throw new BusinessException(__('Add at least one item.'));
            }

            $lines = [];
            foreach (array_values($data['items']) as $row) {
                $product = Product::query()->find($row['product_id'] ?? 0);
                if (! $product) {
                    throw new BusinessException(__('One of the products is not available.'));
                }
                $lines[] = [
                    'product_id' => $product->id,
                    'quantity' => $row['quantity'],
                    'unit_price' => $row['unit_cost'],
                    'discount_amount' => $row['discount_amount'] ?? 0,
                    'vat_rate' => ($row['vat_rate'] ?? '') === '' ? $product->effectiveVatRate() : $row['vat_rate'],
                    'batch_number' => trim((string) ($row['batch_number'] ?? '')),
                    'expiry_date' => ($row['expiry_date'] ?? null) ?: null,
                    'manufacture_date' => ($row['manufacture_date'] ?? null) ?: null,
                ];
            }
            $calc = DocumentCalculator::calculate($lines, $data['discount'] ?? 0);

            $header = [
                'supplier_id' => $supplier->id,
                'date' => $data['date'],
                'supplier_invoice_number' => $data['supplier_invoice_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'subtotal' => $calc['subtotal'],
                'discount_total' => $calc['discount_total'],
                'taxable_total' => $calc['taxable_total'],
                'vat_total' => $calc['vat_total'],
                'grand_total' => $calc['grand_total'],
            ];
            if ($purchase) {
                $purchase->update($header);
                $purchase->items()->delete();
            } else {
                $purchase = PurchaseInvoice::query()->create($header + ['status' => 'draft', 'created_by' => auth()->id()]);
            }

            foreach ($calc['lines'] as $line) {
                $purchase->items()->create([
                    'product_id' => $line['product_id'],
                    'batch_number' => $line['batch_number'],
                    'expiry_date' => $line['expiry_date'],
                    'manufacture_date' => $line['manufacture_date'],
                    'quantity' => $line['quantity'],
                    'unit_cost' => Money::round($line['unit_price'], 2),
                    'discount_amount' => Money::add($line['discount_amount'], $line['invoice_discount_share']),
                    'vat_rate' => $line['vat_rate'],
                    'line_subtotal' => $line['line_subtotal'],
                    'vat_amount' => $line['vat_amount'],
                    'line_total' => $line['line_total'],
                ]);
            }

            return $purchase;
        });
    }

    /**
     * Post: create/extend batches, increase stock, credit the supplier, optionally pay. One transaction.
     *
     * @param  array{amount?:mixed, payment_method_id?:?int, treasury_account_id?:?int, reference?:?string}|null  $payment
     */
    public function post(PurchaseInvoice $purchase, ?array $payment = null): PurchaseInvoice
    {
        return DB::transaction(function () use ($purchase, $payment) {
            $purchase = PurchaseInvoice::query()->lockForUpdate()->findOrFail($purchase->id);
            if ($purchase->status !== 'draft') {
                throw new BusinessException(__('Only draft documents can be posted.'));
            }
            $supplier = Supplier::query()->lockForUpdate()->findOrFail($purchase->supplier_id);
            $items = $purchase->items()->orderBy('product_id')->get();
            if ($items->isEmpty()) {
                throw new BusinessException(__('Add at least one item.'));
            }

            $number = $this->numbers->next('purchase_invoice');
            $date = $purchase->date->toDateString();

            foreach ($items as $item) {
                $batchNumber = $item->batch_number ?: ($number.'-'.$item->id);
                // Net unit cost (after discounts, excluding recoverable VAT) is the inventory cost.
                $unitCost = Money::div($item->line_subtotal, $item->quantity, 4);
                $batch = $this->inventory->receive([
                    'product_id' => $item->product_id,
                    'batch_number' => $batchNumber,
                    'quantity' => $item->quantity,
                    'unit_cost' => $unitCost,
                    'expiry_date' => $item->expiry_date?->toDateString(),
                    'manufacture_date' => $item->manufacture_date?->toDateString(),
                    'supplier_id' => $supplier->id,
                    'purchase_invoice_id' => $purchase->id,
                    'type' => 'purchase_in',
                    'source_type' => 'purchase_invoice',
                    'source_id' => $purchase->id,
                    'line_ref' => 'i'.$item->id,
                    'date' => $date,
                    'reference' => $number,
                ]);
                $item->update(['product_batch_id' => $batch->id, 'batch_number' => $batchNumber]);
                Product::query()->whereKey($item->product_id)->update(['purchase_price' => Money::round($item->unit_cost, 2)]);
            }

            $purchase->update(['number' => $number, 'status' => 'posted', 'posted_at' => now(), 'paid_total' => 0, 'payment_status' => 'unpaid']);

            $this->ledger->supplier($supplier->id, ['date' => $date, 'type' => 'purchase_invoice', 'credit' => $purchase->grand_total,
                'source_type' => 'purchase_invoice', 'source_id' => $purchase->id, 'reference' => $number,
                'description' => __('Purchase invoice').' '.$number.($purchase->supplier_invoice_number ? ' ('.$purchase->supplier_invoice_number.')' : '')]);

            if ($payment && Money::cmp($payment['amount'] ?? 0, 0) > 0) {
                $this->receipts->recordInternal([
                    'type' => 'supplier_payment',
                    'supplier_id' => $supplier->id,
                    'date' => $date,
                    'amount' => $payment['amount'],
                    'payment_method_id' => $payment['payment_method_id'] ?? null,
                    'treasury_account_id' => $payment['treasury_account_id'] ?? null,
                    'reference' => $payment['reference'] ?? null,
                    'description' => __('Payment of purchase').' '.$number,
                    'allocations' => [['id' => $purchase->id, 'amount' => $payment['amount']]],
                ]);
            }

            AuditService::log('purchase.posted', $purchase, null, $purchase->only(['number', 'grand_total', 'supplier_id']));

            return $purchase->fresh('items');
        }, 3);
    }

    public function deleteDraft(PurchaseInvoice $purchase): void
    {
        if ($purchase->status !== 'draft') {
            throw new BusinessException(__('Posted documents cannot be deleted. Cancel or return them instead.'));
        }
        DB::transaction(function () use ($purchase) {
            $purchase->items()->delete();
            $purchase->delete();
        });
    }
}
