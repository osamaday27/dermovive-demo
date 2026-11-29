<?php

namespace App\Services;

use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Aggregate queries for the dashboard and the reports centre. Everything is computed in SQL
 * (no loading of transaction tables into memory).
 *
 * Definitions:
 *  - Revenue (net sales) = taxable (HT) total of posted invoices - HT of sales returns.
 *  - COGS = cost of FEFO-allocated batches on posted invoices - cost of returned items.
 *  - Gross profit = revenue - COGS.  Net profit = gross profit - posted expenses (HT) - damaged write-offs.
 *  - Collections (cash received) are NOT revenue and never enter profit.
 */
class ReportService
{
    public function salesSummary(string $from, string $to): array
    {
        $inv = DB::table('invoices')->where('status', 'posted')->whereBetween('date', [$from, $to])
            ->selectRaw('COUNT(*) n, COALESCE(SUM(taxable_total),0) ht, COALESCE(SUM(vat_total),0) vat, COALESCE(SUM(grand_total),0) ttc,
                COALESCE(SUM(line_discount_total + invoice_discount),0) disc')->first();
        $ret = DB::table('sales_returns')->whereBetween('date', [$from, $to])
            ->selectRaw('COALESCE(SUM(subtotal),0) ht, COALESCE(SUM(vat_total),0) vat, COALESCE(SUM(total),0) ttc, COALESCE(SUM(cost_total),0) cost')->first();

        return [
            'count' => (int) $inv->n,
            'gross_ht' => (string) $inv->ht,
            'vat' => (string) $inv->vat,
            'ttc' => (string) $inv->ttc,
            'discounts' => (string) $inv->disc,
            'returns_ht' => (string) $ret->ht,
            'returns_vat' => (string) $ret->vat,
            'returns_ttc' => (string) $ret->ttc,
            'returns_cost' => (string) $ret->cost,
            'net_ht' => Money::sub($inv->ht, $ret->ht),
            'net_ttc' => Money::sub($inv->ttc, $ret->ttc),
        ];
    }

    public function cogs(string $from, string $to): string
    {
        $sold = DB::table('invoice_item_batches as b')
            ->join('invoice_items as i', 'i.id', '=', 'b.invoice_item_id')
            ->join('invoices as v', 'v.id', '=', 'i.invoice_id')
            ->where('v.status', 'posted')->whereBetween('v.date', [$from, $to])
            ->selectRaw('COALESCE(SUM(b.quantity * b.unit_cost),0) c')->value('c');
        $returned = DB::table('sales_returns')->whereBetween('date', [$from, $to])->sum('cost_total');

        return Money::sub($sold, $returned);
    }

    public function profit(string $from, string $to): array
    {
        $sales = $this->salesSummary($from, $to);
        $cogs = $this->cogs($from, $to);
        $expenses = (string) DB::table('expenses')->where('status', 'posted')->whereBetween('date', [$from, $to])->sum('amount');
        $writeOffs = (string) DB::table('stock_movements')->whereIn('type', ['damaged_write_off', 'adjustment_out'])
            ->whereBetween('date', [$from, $to])->selectRaw('COALESCE(SUM(-quantity * unit_cost),0) v')->value('v');
        $writeIns = (string) DB::table('stock_movements')->where('type', 'adjustment_in')
            ->whereBetween('date', [$from, $to])->selectRaw('COALESCE(SUM(quantity * unit_cost),0) v')->value('v');
        $inventoryLoss = Money::sub($writeOffs, $writeIns);
        $gross = Money::sub($sales['net_ht'], $cogs);

        return [
            'revenue' => $sales['net_ht'],
            'cogs' => Money::round($cogs),
            'gross_profit' => Money::round($gross),
            'expenses' => $expenses,
            'inventory_loss' => Money::round($inventoryLoss),
            'net_profit' => Money::round(Money::sub(Money::sub($gross, $expenses), $inventoryLoss)),
            'collections' => (string) DB::table('receipts')->whereIn('type', ['sale_payment', 'collection'])->where('status', 'posted')
                ->whereBetween('date', [$from, $to])->sum('amount'),
        ];
    }

    public function vatSummary(string $from, string $to): array
    {
        $salesVat = (string) DB::table('invoices')->where('status', 'posted')->whereBetween('date', [$from, $to])->sum('vat_total');
        $salesReturnVat = (string) DB::table('sales_returns')->whereBetween('date', [$from, $to])->sum('vat_total');
        $purchaseVat = (string) DB::table('purchase_invoices')->where('status', 'posted')->whereBetween('date', [$from, $to])->sum('vat_total');
        $purchaseReturnVat = (string) DB::table('purchase_returns')->whereBetween('date', [$from, $to])->sum('vat_total');
        $expenseVat = (string) DB::table('expenses')->where('status', 'posted')->whereBetween('date', [$from, $to])->sum('vat_amount');
        $output = Money::sub($salesVat, $salesReturnVat);
        $input = Money::add(Money::sub($purchaseVat, $purchaseReturnVat), $expenseVat);

        return [
            'sales_vat' => $salesVat, 'sales_return_vat' => $salesReturnVat, 'output_vat' => $output,
            'purchase_vat' => $purchaseVat, 'purchase_return_vat' => $purchaseReturnVat, 'expense_vat' => $expenseVat,
            'input_vat' => $input, 'net_vat' => Money::sub($output, $input),
        ];
    }

    /** Sales grouped by a dimension. */
    public function salesBy(string $dimension, string $from, string $to, int $limit = 0): array
    {
        $q = DB::table('invoices as v')->where('v.status', 'posted')->whereBetween('v.date', [$from, $to]);
        switch ($dimension) {
            case 'day':
                $q->selectRaw('v.date as label, COUNT(*) n, SUM(v.taxable_total) ht, SUM(v.grand_total) ttc')->groupBy('v.date')->orderBy('v.date');
                break;
            case 'month':
                $expr = DB::getDriverName() === 'sqlite' ? "strftime('%Y-%m', v.date)" : "DATE_FORMAT(v.date, '%Y-%m')";
                $q->selectRaw("{$expr} as label, COUNT(*) n, SUM(v.taxable_total) ht, SUM(v.grand_total) ttc")->groupByRaw($expr)->orderByRaw($expr);
                break;
            case 'customer':
                $q->join('customers as c', 'c.id', '=', 'v.customer_id')
                    ->selectRaw('c.name as label, COUNT(*) n, SUM(v.taxable_total) ht, SUM(v.grand_total) ttc')->groupBy('c.id', 'c.name')->orderByDesc('ttc');
                break;
            case 'salesperson':
                $q->leftJoin('users as u', 'u.id', '=', 'v.salesperson_id')
                    ->selectRaw("COALESCE(u.name, '-') as label, COUNT(*) n, SUM(v.taxable_total) ht, SUM(v.grand_total) ttc")->groupBy('u.id', 'u.name')->orderByDesc('ttc');
                break;
            case 'product':
                $q->join('invoice_items as i', 'i.invoice_id', '=', 'v.id')->join('products as p', 'p.id', '=', 'i.product_id')
                    ->selectRaw('p.name as label, SUM(i.quantity) n, SUM(i.line_subtotal) ht, SUM(i.line_total) ttc')->groupBy('p.id', 'p.name')->orderByDesc('ht');
                break;
            case 'category':
                $col = 'pc.name_'.(in_array(app()->getLocale(), ['ar', 'en', 'fr'], true) ? app()->getLocale() : 'en');
                $q->join('invoice_items as i', 'i.invoice_id', '=', 'v.id')->join('products as p', 'p.id', '=', 'i.product_id')
                    ->leftJoin('product_categories as pc', 'pc.id', '=', 'p.product_category_id')
                    ->selectRaw("COALESCE({$col}, '-') as label, SUM(i.quantity) n, SUM(i.line_subtotal) ht, SUM(i.line_total) ttc")->groupBy('pc.id', $col)->orderByDesc('ht');
                break;
            case 'payment_method':
                $col = 'pm.name_'.(in_array(app()->getLocale(), ['ar', 'en', 'fr'], true) ? app()->getLocale() : 'en');
                $q = DB::table('receipts as r')->whereIn('r.type', ['sale_payment', 'collection'])->where('r.status', 'posted')
                    ->whereBetween('r.date', [$from, $to])->leftJoin('payment_methods as pm', 'pm.id', '=', 'r.payment_method_id')
                    ->selectRaw("COALESCE({$col}, '-') as label, COUNT(*) n, SUM(r.amount) ht, SUM(r.amount) ttc")->groupBy('pm.id', $col)->orderByDesc('ttc');
                break;
            default:
                return [];
        }
        if ($limit > 0) {
            $q->limit($limit);
        }

        return $q->get()->map(fn ($r) => (array) $r)->all();
    }

    public function monthlySeries(string $table, string $dateColumn, string $sumExpr, string $from, string $to, array $where = []): array
    {
        $expr = DB::getDriverName() === 'sqlite' ? "strftime('%Y-%m', {$dateColumn})" : "DATE_FORMAT({$dateColumn}, '%Y-%m')";
        $q = DB::table($table)->whereBetween($dateColumn, [$from, $to]);
        foreach ($where as $col => $val) {
            is_array($val) ? $q->whereIn($col, $val) : $q->where($col, $val);
        }

        return $q->selectRaw("{$expr} as m, COALESCE(SUM({$sumExpr}),0) v")->groupByRaw($expr)->pluck('v', 'm')->map(fn ($v) => (float) $v)->all();
    }

    public function inventoryValue(): string
    {
        return (string) DB::table('product_batches')->where('qty_on_hand', '>', 0)->selectRaw('COALESCE(SUM(qty_on_hand * unit_cost),0) v')->value('v');
    }

    public function receivablesTotal(): string
    {
        return (string) DB::table('customer_transactions')->selectRaw('COALESCE(SUM(debit - credit),0) v')->value('v');
    }

    public function payablesTotal(): string
    {
        return (string) DB::table('supplier_transactions')->selectRaw('COALESCE(SUM(credit - debit),0) v')->value('v');
    }

    public function treasuryBalances(): array
    {
        return DB::table('treasury_accounts as a')->leftJoin('treasury_transactions as t', 't.treasury_account_id', '=', 'a.id')
            ->where('a.is_active', true)
            ->groupBy('a.id', 'a.type', 'a.name_ar', 'a.name_en', 'a.name_fr', 'a.sort_order')
            ->orderBy('a.sort_order')
            ->selectRaw('a.id, a.type, a.name_ar, a.name_en, a.name_fr, COALESCE(SUM(t.amount_in - t.amount_out),0) balance')
            ->get()->map(fn ($r) => (array) $r)->all();
    }

    public function lowStockQuery()
    {
        $stock = DB::table('product_batches')->selectRaw('product_id, SUM(qty_on_hand) qty')->groupBy('product_id');

        return DB::table('products as p')->whereNull('p.deleted_at')->where('p.is_active', true)
            ->leftJoinSub($stock, 's', 's.product_id', '=', 'p.id')
            ->whereRaw('COALESCE(s.qty,0) <= CASE WHEN p.reorder_level > p.min_stock THEN p.reorder_level ELSE p.min_stock END')
            ->selectRaw('p.id, p.sku, p.name, p.min_stock, p.reorder_level, COALESCE(s.qty,0) qty');
    }

    public function expiringQuery(int $days)
    {
        return DB::table('product_batches as b')->join('products as p', 'p.id', '=', 'b.product_id')
            ->where('b.qty_on_hand', '>', 0)->whereNotNull('b.expiry_date')
            ->whereBetween('b.expiry_date', [today()->toDateString(), today()->addDays($days)->toDateString()])
            ->orderBy('b.expiry_date')
            ->select('b.id', 'p.sku', 'p.name', 'b.batch_number', 'b.expiry_date', 'b.qty_on_hand');
    }

    public function expiredQuery()
    {
        return DB::table('product_batches as b')->join('products as p', 'p.id', '=', 'b.product_id')
            ->where('b.qty_on_hand', '>', 0)->whereNotNull('b.expiry_date')->where('b.expiry_date', '<', today()->toDateString())
            ->orderBy('b.expiry_date')
            ->select('b.id', 'p.sku', 'p.name', 'b.batch_number', 'b.expiry_date', 'b.qty_on_hand', 'b.unit_cost');
    }
}
