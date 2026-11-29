<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Integrity check: compares every stored projection with the records it is derived from.
 * Read-only; reports differences so they can be investigated.
 */
class ReconcileCommand extends Command
{
    protected $signature = 'dermovive:reconcile';

    protected $description = 'Check stock, invoice payments and document balances against their source records';

    public function handle(): int
    {
        $problems = 0;

        $batches = DB::table('product_batches as b')
            ->leftJoinSub(DB::table('stock_movements')->selectRaw('product_batch_id, SUM(quantity) q')->groupBy('product_batch_id'), 'm', 'm.product_batch_id', '=', 'b.id')
            ->whereRaw('ABS(b.qty_on_hand - COALESCE(m.q, 0)) > 0.0005')
            ->select('b.id', 'b.batch_number', 'b.qty_on_hand', DB::raw('COALESCE(m.q,0) as movements'))->get();
        foreach ($batches as $b) {
            $this->error("Batch #{$b->id} {$b->batch_number}: on hand {$b->qty_on_hand} but movements sum to {$b->movements}");
            $problems++;
        }

        foreach (['invoice' => 'invoices', 'purchase_invoice' => 'purchase_invoices'] as $type => $table) {
            $rows = DB::table("{$table} as d")
                ->leftJoinSub(DB::table('receipt_allocations as a')->join('receipts as r', 'r.id', '=', 'a.receipt_id')->where('r.status', 'posted')
                    ->where('a.allocatable_type', $type)->selectRaw('a.allocatable_id, SUM(a.amount) s')->groupBy('a.allocatable_id'), 'x', 'x.allocatable_id', '=', 'd.id')
                ->where('d.status', '!=', 'draft')
                ->whereRaw('ABS(d.paid_total - COALESCE(x.s, 0)) > 0.005')
                ->select('d.id', 'd.number', 'd.paid_total', DB::raw('COALESCE(x.s,0) as allocated'))->get();
            foreach ($rows as $r) {
                $this->error("{$table} {$r->number}: paid_total {$r->paid_total} but active allocations = {$r->allocated}");
                $problems++;
            }
        }

        $ledgerMissing = DB::table('invoices as v')->where('v.status', '!=', 'draft')
            ->whereNotExists(fn ($q) => $q->from('customer_transactions as t')->whereColumn('t.source_id', 'v.id')->where('t.source_type', 'invoice')->where('t.line_ref', 'main'))
            ->pluck('number');
        foreach ($ledgerMissing as $n) {
            $this->error("Invoice {$n} has no customer ledger entry");
            $problems++;
        }

        if ($problems === 0) {
            $this->info('All checks passed: stock, payments and ledgers are consistent.');

            return self::SUCCESS;
        }
        $this->warn("{$problems} problem(s) found.");

        return self::FAILURE;
    }
}
