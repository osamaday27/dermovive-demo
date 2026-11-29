<?php

namespace Tests\Feature;

use App\Exceptions\BusinessException;
use App\Models\Invoice;
use App\Models\PaymentMethod;
use App\Models\ProductBatch;
use App\Models\StockMovement;
use App\Services\LedgerService;
use App\Services\ReceiptService;
use App\Services\ReturnService;
use App\Services\SalesInvoiceService;
use App\Services\TreasuryService;
use Tests\TestCase;

class SalesFlowTest extends TestCase
{
    private function sell($customer, $product, $qty, array $payments = [], string $key = 'k1'): Invoice
    {
        return app(SalesInvoiceService::class)->createAndPost([
            'customer_id' => $customer->id, 'date' => today()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => $qty, 'unit_price' => 4950]],
        ], $payments, $key);
    }

    public function test_fefo_allocates_earliest_expiry_and_skips_expired(): void
    {
        $p = $this->product();
        $this->stock($p, 'LATE', 10, 3000, today()->addYear()->toDateString());
        $this->stock($p, 'SOON', 5, 2800, today()->addMonth()->toDateString());
        $expired = ProductBatch::query()->create(['product_id' => $p->id, 'batch_number' => 'OLD', 'expiry_date' => today()->subDay(), 'unit_cost' => 1, 'qty_on_hand' => 0]);
        $expired->update(['qty_on_hand' => 0]);

        $invoice = $this->sell($this->customer(), $p, 7);

        $this->assertEquals(0, (float) ProductBatch::query()->where('batch_number', 'SOON')->value('qty_on_hand'));
        $this->assertEquals(8, (float) ProductBatch::query()->where('batch_number', 'LATE')->value('qty_on_hand'));
        $item = $invoice->items()->first();
        // cost = (5 x 2800 + 2 x 3000) / 7
        $this->assertEqualsWithDelta(2857.1429, (float) $item->unit_cost, 0.001);
        $this->assertSame(2, StockMovement::query()->where('type', 'sale_out')->count());
    }

    public function test_negative_stock_is_prevented_and_nothing_is_written(): void
    {
        $p = $this->product();
        $this->stock($p, 'A', 3, 1000);
        try {
            $this->sell($this->customer(), $p, 5);
            $this->fail('Expected insufficient stock');
        } catch (BusinessException) {
        }
        $this->assertSame(0, Invoice::query()->count());
        $this->assertEquals(3, (float) ProductBatch::query()->where('batch_number', 'A')->value('qty_on_hand'));
    }

    public function test_partial_payment_updates_ledger_treasury_and_status(): void
    {
        $p = $this->product();
        $this->stock($p, 'A', 100, 3000);
        $c = $this->customer();
        $cash = PaymentMethod::query()->where('code', 'CASH')->first();

        $invoice = $this->sell($c, $p, 68, [['amount' => 100000, 'payment_method_id' => $cash->id]]);

        $this->assertEquals(397188, (float) $invoice->grand_total);
        $this->assertSame('partial', $invoice->payment_status);
        $this->assertEquals(297188, (float) app(LedgerService::class)->customerBalance($c->id));
        $this->assertEquals(100000, (float) app(TreasuryService::class)->balance($cash->treasury_account_id));
        $this->assertNotNull($invoice->number);
    }

    public function test_duplicate_submission_returns_the_same_invoice(): void
    {
        $p = $this->product();
        $this->stock($p, 'A', 100, 3000);
        $c = $this->customer();
        $first = $this->sell($c, $p, 2, [], 'same-key');
        $second = $this->sell($c, $p, 2, [], 'same-key');
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Invoice::query()->count());
        $this->assertEquals(98, (float) ProductBatch::query()->sum('qty_on_hand'));
    }

    public function test_cancel_restocks_and_reverses_payment(): void
    {
        $p = $this->product();
        $this->stock($p, 'A', 10, 3000);
        $c = $this->customer();
        $cash = PaymentMethod::query()->where('code', 'CASH')->first();
        $invoice = $this->sell($c, $p, 4, [['amount' => 5000, 'payment_method_id' => $cash->id]]);

        app(SalesInvoiceService::class)->cancel($invoice, 'Erreur de saisie');

        $this->assertSame('cancelled', $invoice->fresh()->status);
        $this->assertEquals(10, (float) ProductBatch::query()->sum('qty_on_hand'));
        $this->assertEquals(0, (float) app(LedgerService::class)->customerBalance($c->id));
        $this->assertEquals(0, (float) app(TreasuryService::class)->balance($cash->treasury_account_id));
    }

    public function test_collection_allocation_and_reversal(): void
    {
        $p = $this->product();
        $this->stock($p, 'A', 10, 3000);
        $c = $this->customer();
        $invoice = $this->sell($c, $p, 1);
        $receipts = app(ReceiptService::class);

        $receipt = $receipts->record(['type' => 'collection', 'customer_id' => $c->id, 'date' => today()->toDateString(),
            'amount' => $invoice->grand_total, 'treasury_account_id' => $this->cash()->id, 'auto_allocate' => true], 'rk1');
        $this->assertSame('paid', $invoice->fresh()->payment_status);
        $this->assertEquals(0, (float) app(LedgerService::class)->customerBalance($c->id));

        $receipts->reverse($receipt, 'Chèque rejeté');
        $this->assertSame('unpaid', $invoice->fresh()->payment_status);
        $this->assertEquals((float) $invoice->grand_total, (float) app(LedgerService::class)->customerBalance($c->id));
    }

    public function test_partial_and_excessive_returns(): void
    {
        $p = $this->product();
        $this->stock($p, 'A', 10, 3000);
        $c = $this->customer();
        $invoice = $this->sell($c, $p, 4);
        $item = $invoice->items()->first();
        $returns = app(ReturnService::class);

        $returns->salesReturn(['invoice_id' => $invoice->id, 'date' => today()->toDateString(),
            'items' => [['invoice_item_id' => $item->id, 'quantity' => 1]]]);
        $returns->salesReturn(['invoice_id' => $invoice->id, 'date' => today()->toDateString(),
            'items' => [['invoice_item_id' => $item->id, 'quantity' => 1, 'condition' => 'damaged']]]);

        // 6 left + 1 resaleable back; the damaged unit is written off.
        $this->assertEquals(7, (float) ProductBatch::query()->sum('qty_on_hand'));
        $this->assertSame('partial', $invoice->fresh()->return_status);

        $this->expectException(BusinessException::class);
        $returns->salesReturn(['invoice_id' => $invoice->id, 'date' => today()->toDateString(),
            'items' => [['invoice_item_id' => $item->id, 'quantity' => 3]]]);
    }

    public function test_full_return_exactly_reverses_the_invoice(): void
    {
        $p = $this->product();
        $this->stock($p, 'A', 10, 3000);
        $c = $this->customer();
        $invoice = $this->sell($c, $p, 3);
        $item = $invoice->items()->first();
        $return = app(ReturnService::class)->salesReturn(['invoice_id' => $invoice->id, 'date' => today()->toDateString(),
            'items' => [['invoice_item_id' => $item->id, 'quantity' => 3]]]);

        $this->assertEquals((float) $invoice->grand_total, (float) $return->total);
        $this->assertSame('full', $invoice->fresh()->return_status);
        $this->assertEquals(0, (float) app(LedgerService::class)->customerBalance($c->id));
    }

    public function test_vat_rate_is_frozen_on_posted_invoice(): void
    {
        $p = $this->product();
        $this->stock($p, 'A', 10, 3000);
        $invoice = $this->sell($this->customer(), $p, 1);
        \App\Models\Setting::put(['vat_rate' => '20']);
        $this->assertEquals(18, (float) $invoice->fresh()->items()->first()->vat_rate);
    }
}
