<?php

namespace Tests\Feature;

use App\Exceptions\BusinessException;
use App\Models\ExpenseCategory;
use App\Models\ProductBatch;
use App\Models\TreasuryAccount;
use App\Models\TreasuryTransaction;
use App\Services\ExpenseService;
use App\Services\LedgerService;
use App\Services\PurchaseService;
use App\Services\ReturnService;
use App\Services\StockAdjustmentService;
use App\Services\TreasuryService;
use Tests\TestCase;

class PurchasesExpensesTreasuryTest extends TestCase
{
    public function test_purchase_posting_creates_batch_and_supplier_payable(): void
    {
        $s = $this->supplier();
        $p = $this->product();
        $service = app(PurchaseService::class);
        $draft = $service->saveDraft(['supplier_id' => $s->id, 'date' => today()->toDateString(), 'items' => [
            ['product_id' => $p->id, 'quantity' => 100, 'unit_cost' => 3000, 'vat_rate' => 18, 'batch_number' => 'L1', 'expiry_date' => today()->addYear()->toDateString()],
        ]]);
        $posted = $service->post($draft, ['amount' => 100000, 'treasury_account_id' => $this->cash()->id]);

        $this->assertSame('posted', $posted->status);
        $this->assertEquals(100, (float) ProductBatch::query()->where('batch_number', 'L1')->value('qty_on_hand'));
        $this->assertEquals(3000, (float) ProductBatch::query()->where('batch_number', 'L1')->value('unit_cost'));
        $this->assertEquals(354000 - 100000, (float) app(LedgerService::class)->supplierBalance($s->id));
        $this->assertSame('partial', $posted->fresh()->payment_status);

        app(ReturnService::class)->purchaseReturn(['purchase_invoice_id' => $posted->id, 'date' => today()->toDateString(),
            'items' => [['purchase_invoice_item_id' => $posted->items->first()->id, 'quantity' => 10]]]);
        $this->assertEquals(90, (float) ProductBatch::query()->where('batch_number', 'L1')->value('qty_on_hand'));
        $this->assertEquals(254000 - 35400, (float) app(LedgerService::class)->supplierBalance($s->id));
    }

    public function test_expense_posts_one_outflow_and_can_be_reversed(): void
    {
        $service = app(ExpenseService::class);
        $cash = $this->cash();
        $expense = $service->saveDraft(['date' => today()->toDateString(), 'expense_category_id' => ExpenseCategory::query()->value('id'),
            'expense_subcategory_id' => null, 'description' => 'Loyer', 'amount' => 150000, 'vat_amount' => 0,
            'payment_method_id' => null, 'treasury_account_id' => $cash->id, 'supplier_id' => null]);
        $service->post($expense);

        try {
            $service->post($expense->fresh());
        } catch (BusinessException) {
        }
        $this->assertSame(1, TreasuryTransaction::query()->where('source_type', 'expense')->count());
        $this->assertEquals(-150000, (float) app(TreasuryService::class)->balance($cash->id));

        $service->reverse($expense->fresh(), 'Erreur');
        $this->assertEquals(0, (float) app(TreasuryService::class)->balance($cash->id));
    }

    public function test_transfer_moves_money_atomically(): void
    {
        $treasury = app(TreasuryService::class);
        $cash = $this->cash();
        $bank = TreasuryAccount::query()->where('code', 'BANK')->first();
        $treasury->entry($cash->id, 'opening', 500000, today()->toDateString(), 'Ouverture');
        $treasury->transfer($cash->id, $bank->id, 200000, today()->toDateString());

        $this->assertEquals(300000, (float) $treasury->balance($cash->id));
        $this->assertEquals(200000, (float) $treasury->balance($bank->id));

        $this->expectException(BusinessException::class);
        $treasury->transfer($cash->id, $cash->id, 1, today()->toDateString());
    }

    public function test_stock_adjustment_requires_reason_and_records_difference(): void
    {
        $p = $this->product();
        $this->stock($p, 'A', 10, 1000);
        $batch = ProductBatch::query()->where('batch_number', 'A')->first();
        $reason = \App\Models\AdjustmentReason::query()->value('id');
        $adj = app(StockAdjustmentService::class)->adjust(today()->toDateString(), $reason, 'Inventaire', [['product_batch_id' => $batch->id, 'new_qty' => 7]]);

        $this->assertEquals(-3, (float) $adj->items->first()->diff_qty);
        $this->assertEquals(7, (float) $batch->fresh()->qty_on_hand);

        $this->expectException(BusinessException::class);
        app(StockAdjustmentService::class)->adjust(today()->toDateString(), 0, 'x', [['product_batch_id' => $batch->id, 'new_qty' => 1]]);
    }

    public function test_document_numbers_are_sequential(): void
    {
        $numbers = app(\App\Services\DocumentNumberService::class);
        [$a, $b] = \Illuminate\Support\Facades\DB::transaction(fn () => [$numbers->next('expense'), $numbers->next('expense')]);
        $this->assertSame('DEP-00001', $a);
        $this->assertSame('DEP-00002', $b);
    }
}
