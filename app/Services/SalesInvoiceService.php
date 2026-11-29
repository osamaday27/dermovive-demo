<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItemBatch;
use App\Models\Product;
use App\Models\Receipt;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SalesInvoiceService
{
    public function __construct(
        private DocumentNumberService $numbers,
        private InventoryService $inventory,
        private LedgerService $ledger,
        private ReceiptService $receipts,
    ) {
    }

    /**
     * Save (or replace) a draft. Drafts have no number and no effect on stock, ledgers or treasury.
     *
     * @param  array{customer_id:int, date:string, order_reference?:?string, notes?:?string, invoice_discount?:mixed,
     *               salesperson_id?:?int, items:array<int, array{product_id:int, quantity:mixed, unit_price:mixed, discount_amount?:mixed}>}  $data
     */
    public function saveDraft(array $data, ?Invoice $invoice = null): Invoice
    {
        return DB::transaction(fn () => $this->writeDraft($data, $invoice, null));
    }

    /** POS checkout: create and post in one atomic, idempotent operation. */
    public function createAndPost(array $data, array $payments, string $idempotencyKey): Invoice
    {
        return DB::transaction(function () use ($data, $payments, $idempotencyKey) {
            if ($existing = Invoice::query()->where('idempotency_key', $idempotencyKey)->first()) {
                return $existing;
            }
            $invoice = $this->writeDraft($data, null, $idempotencyKey);
            $this->postInternal($invoice, $payments);

            return $invoice->fresh(['items', 'customer']);
        }, 3);
    }

    public function post(Invoice $invoice, array $payments = []): Invoice
    {
        return DB::transaction(function () use ($invoice, $payments) {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($locked->status !== 'draft') {
                throw new BusinessException(__('Only draft invoices can be posted.'));
            }
            $this->postInternal($locked, $payments);

            return $locked->fresh(['items', 'customer']);
        }, 3);
    }

    public function deleteDraft(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($locked->status !== 'draft') {
                throw new BusinessException(__('Posted documents cannot be deleted. Cancel or return them instead.'));
            }
            $locked->items()->delete();
            $locked->delete();
        });
    }

    /**
     * Cancel a posted invoice: restock every allocated batch, credit the customer and reverse the payments
     * taken at the point of sale. Not allowed once a return or a later collection exists.
     */
    public function cancel(Invoice $invoice, string $reason): void
    {
        if (trim($reason) === '') {
            throw new BusinessException(__('A reason is required.'));
        }

        DB::transaction(function () use ($invoice, $reason) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->status !== 'posted') {
                throw new BusinessException(__('Only posted invoices can be cancelled.'));
            }
            if ($invoice->returns()->exists()) {
                throw new BusinessException(__('This invoice has returns and cannot be cancelled.'));
            }

            $receiptIds = $invoice->allocations()->pluck('receipt_id')->unique();
            $receipts = Receipt::query()->whereIn('id', $receiptIds)->where('status', 'posted')->get();
            foreach ($receipts as $receipt) {
                if ($receipt->type !== 'sale_payment' || $receipt->allocations()->where('allocatable_id', '!=', $invoice->id)->exists()) {
                    throw new BusinessException(__('Reverse receipt :number before cancelling this invoice.', ['number' => $receipt->number]));
                }
            }
            foreach ($receipts as $receipt) {
                $this->receipts->reverseInternal($receipt, __('Invoice cancelled').': '.$reason);
            }

            $date = today()->toDateString();
            foreach ($invoice->items()->with('batches.batch')->get() as $item) {
                foreach ($item->batches as $alloc) {
                    $this->inventory->restock($alloc->batch, $alloc->quantity, [
                        'type' => 'sale_cancel', 'source_type' => 'invoice', 'source_id' => $invoice->id,
                        'line_ref' => 'cancel-a'.$alloc->id, 'date' => $date, 'reference' => $invoice->number,
                    ], $alloc->unit_cost);
                }
            }

            $this->ledger->customer($invoice->customer_id, ['date' => $date, 'type' => 'invoice_cancel', 'credit' => $invoice->grand_total,
                'source_type' => 'invoice', 'source_id' => $invoice->id, 'line_ref' => 'cancel', 'reference' => $invoice->number,
                'description' => __('Invoice cancelled').': '.$reason]);

            $invoice->refresh();
            $invoice->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => $reason, 'cancelled_by' => auth()->id()]);
            AuditService::log('invoice.cancelled', $invoice, ['status' => 'posted'], ['status' => 'cancelled'], $reason);
        }, 3);
    }

    private function writeDraft(array $data, ?Invoice $invoice, ?string $idempotencyKey): Invoice
    {
        if ($invoice && $invoice->status !== 'draft') {
            throw new BusinessException(__('Posted documents cannot be edited.'));
        }
        $customer = Customer::query()->find($data['customer_id'] ?? 0);
        if (! $customer) {
            throw new BusinessException(__('Please select a customer.'));
        }
        if (empty($data['items'])) {
            throw new BusinessException(__('Add at least one item.'));
        }

        $lines = [];
        foreach (array_values($data['items']) as $row) {
            $product = Product::query()->find($row['product_id'] ?? 0);
            if (! $product || ! $product->is_active) {
                throw new BusinessException(__('One of the products is not available.'));
            }
            $lines[] = [
                'product_id' => $product->id,
                'description' => $row['description'] ?? $product->name,
                'quantity' => $row['quantity'],
                'unit_price' => $row['unit_price'],
                'discount_amount' => $row['discount_amount'] ?? 0,
                'vat_rate' => $product->effectiveVatRate(),
            ];
        }
        $calc = DocumentCalculator::calculate($lines, $data['invoice_discount'] ?? 0);

        $header = [
            'date' => $data['date'],
            'customer_id' => $customer->id,
            'salesperson_id' => $data['salesperson_id'] ?? auth()->id(),
            'order_reference' => $data['order_reference'] ?? null,
            'notes' => $data['notes'] ?? null,
            'subtotal' => $calc['subtotal'],
            'line_discount_total' => $calc['line_discount_total'],
            'invoice_discount' => $calc['invoice_discount'],
            'taxable_total' => $calc['taxable_total'],
            'vat_total' => $calc['vat_total'],
            'grand_total' => $calc['grand_total'],
        ];

        if ($invoice) {
            $invoice->update($header);
            $invoice->items()->delete();
        } else {
            $invoice = Invoice::query()->create($header + [
                'status' => 'draft',
                'idempotency_key' => $idempotencyKey,
                'created_by' => auth()->id(),
            ]);
        }

        foreach ($calc['lines'] as $line) {
            $invoice->items()->create([
                'product_id' => $line['product_id'],
                'description' => $line['description'],
                'quantity' => $line['quantity'],
                'unit_price' => Money::round($line['unit_price'], 2),
                'discount_amount' => $line['discount_amount'],
                'invoice_discount_share' => $line['invoice_discount_share'],
                'vat_rate' => $line['vat_rate'],
                'line_subtotal' => $line['line_subtotal'],
                'vat_amount' => $line['vat_amount'],
                'line_total' => $line['line_total'],
            ]);
        }

        return $invoice;
    }

    private function postInternal(Invoice $invoice, array $payments): void
    {
        $customer = Customer::query()->lockForUpdate()->findOrFail($invoice->customer_id);
        if (! $customer->is_active) {
            throw new BusinessException(__('This customer is inactive.'));
        }

        // Re-freeze VAT rates and totals at posting time; the posted values never change afterwards.
        $items = $invoice->items()->with('product')->orderBy('product_id')->get();
        if ($items->isEmpty()) {
            throw new BusinessException(__('Add at least one item.'));
        }
        $calc = DocumentCalculator::calculate($items->map(fn ($i) => [
            'id' => $i->id,
            'quantity' => $i->quantity,
            'unit_price' => $i->unit_price,
            'discount_amount' => $i->discount_amount,
            'vat_rate' => $i->product->effectiveVatRate(),
        ])->all(), $invoice->invoice_discount);

        $paid = '0';
        foreach ($payments as $p) {
            if (Money::cmp($p['amount'] ?? 0, 0) < 0) {
                throw new BusinessException(__('Amount cannot be negative.'));
            }
            $paid = Money::add($paid, Money::round($p['amount'] ?? 0));
        }
        if (Money::cmp($paid, $calc['grand_total']) > 0) {
            throw new BusinessException(__('Paid amount cannot exceed the invoice total.'));
        }

        if (Money::cmp($customer->credit_limit, 0) > 0) {
            $exposure = Money::add($this->ledger->customerBalance($customer->id), Money::sub($calc['grand_total'], $paid));
            if (Money::cmp($exposure, $customer->credit_limit) > 0 && ! Gate::allows('credit.override')) {
                throw new BusinessException(__('Credit limit exceeded for :customer (limit :limit, new balance :balance).', [
                    'customer' => $customer->name,
                    'limit' => money($customer->credit_limit),
                    'balance' => money($exposure),
                ]));
            }
        }

        $number = $this->numbers->next('sales_invoice');
        $date = $invoice->date->toDateString();

        foreach ($items as $index => $item) {
            $line = $calc['lines'][$index];
            $allocations = $this->inventory->allocateFefo($item->product_id, $item->quantity);
            $costValue = '0';
            foreach ($allocations as $alloc) {
                $batch = $alloc['batch'];
                $record = InvoiceItemBatch::query()->create([
                    'invoice_item_id' => $item->id,
                    'product_batch_id' => $batch->id,
                    'quantity' => $alloc['quantity'],
                    'unit_cost' => $batch->unit_cost,
                ]);
                $this->inventory->issue($batch, $alloc['quantity'], [
                    'type' => 'sale_out', 'source_type' => 'invoice', 'source_id' => $invoice->id,
                    'line_ref' => 'a'.$record->id, 'date' => $date, 'reference' => $number,
                ]);
                $costValue = Money::add($costValue, Money::mul($alloc['quantity'], $batch->unit_cost, 4));
            }
            $item->update([
                'vat_rate' => $line['vat_rate'],
                'invoice_discount_share' => $line['invoice_discount_share'],
                'line_subtotal' => $line['line_subtotal'],
                'vat_amount' => $line['vat_amount'],
                'line_total' => $line['line_total'],
                'unit_cost' => Money::div($costValue, $item->quantity, 4),
            ]);
        }

        $invoice->fill([
            'number' => $number,
            'status' => 'posted',
            'posted_at' => now(),
            'subtotal' => $calc['subtotal'],
            'line_discount_total' => $calc['line_discount_total'],
            'taxable_total' => $calc['taxable_total'],
            'vat_total' => $calc['vat_total'],
            'grand_total' => $calc['grand_total'],
            'paid_total' => 0,
        ]);
        ReceiptService::refreshPaymentStatus($invoice);
        $invoice->save();

        $this->ledger->customer($customer->id, ['date' => $date, 'type' => 'sales_invoice', 'debit' => $calc['grand_total'],
            'source_type' => 'invoice', 'source_id' => $invoice->id, 'reference' => $number,
            'description' => __('Sales invoice').' '.$number]);

        foreach ($payments as $i => $p) {
            if (Money::cmp($p['amount'] ?? 0, 0) <= 0) {
                continue;
            }
            $this->receipts->recordInternal([
                'type' => 'sale_payment',
                'customer_id' => $customer->id,
                'date' => $date,
                'amount' => $p['amount'],
                'payment_method_id' => $p['payment_method_id'] ?? null,
                'treasury_account_id' => $p['treasury_account_id'] ?? null,
                'reference' => $p['reference'] ?? null,
                'description' => __('Payment of invoice').' '.$number,
                'allocations' => [['id' => $invoice->id, 'amount' => $p['amount']]],
            ]);
        }

        AuditService::log('invoice.posted', $invoice, null, $invoice->only(['number', 'grand_total', 'vat_total', 'customer_id']));
    }
}
