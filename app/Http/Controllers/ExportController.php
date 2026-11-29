<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Excel-compatible CSV exports (UTF-8 with BOM so Excel shows Arabic and accents correctly).
 * Large tables are streamed with cursor()/lazy() so memory stays flat.
 */
class ExportController extends Controller
{
    public function export(Request $request, string $what, ReportService $reports): StreamedResponse
    {
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', today()->toDateString());

        [$headers, $rows] = match ($what) {
            'products' => $this->products(),
            'customers' => $this->customers(),
            'suppliers' => $this->suppliers(),
            'stock' => $this->stock(),
            'sales-by' => $this->salesBy($reports, $request->query('dimension', 'day'), $from, $to),
            'invoices' => $this->invoices($from, $to),
            'expenses' => $this->expenses($from, $to),
            'movements' => $this->movements($from, $to),
            default => abort(404),
        };

        $filename = $what.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ';');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function products(): array
    {
        Gate::authorize('products.view');
        $rows = (function () {
            foreach (Product::query()->withStock()->with(['category', 'brand', 'unit'])->orderBy('name')->lazy(500) as $p) {
                yield [$p->sku, $p->barcode, $p->name, $p->name_ar, $p->name_en, $p->name_fr, $p->category?->label, $p->brand?->label,
                    $p->unit?->label, $p->purchase_price, $p->selling_price, $p->wholesale_price, $p->retail_price, $p->min_stock,
                    $p->reorder_level, $p->vat_rate, $p->stock, $p->is_active ? 1 : 0];
            }
        })();

        return [['sku', 'barcode', 'name', 'name_ar', 'name_en', 'name_fr', 'category', 'brand', 'unit', 'purchase_price', 'selling_price',
            'wholesale_price', 'retail_price', 'min_stock', 'reorder_level', 'vat_rate', 'stock', 'active'], $rows];
    }

    private function customers(): array
    {
        Gate::authorize('customers.view');
        $rows = (function () {
            foreach (Customer::query()->select('customers.*')->withBalance()->with('category')->orderBy('name')->lazy(500) as $c) {
                yield [$c->code, $c->name, $c->phone, $c->email, $c->city, $c->category?->label, $c->tax_number, $c->credit_limit, $c->balance];
            }
        })();

        return [[__('Code'), __('Name'), __('Phone'), __('Email'), __('City'), __('Category'), __('Tax number'), __('Credit limit'), __('Balance')], $rows];
    }

    private function suppliers(): array
    {
        Gate::authorize('suppliers.view');
        $rows = (function () {
            foreach (Supplier::query()->select('suppliers.*')->withBalance()->orderBy('name')->lazy(500) as $s) {
                yield [$s->code, $s->name, $s->contact_person, $s->phone, $s->email, $s->tax_number, $s->balance];
            }
        })();

        return [[__('Code'), __('Name'), __('Contact person'), __('Phone'), __('Email'), __('Tax number'), __('Balance')], $rows];
    }

    private function stock(): array
    {
        Gate::authorize('inventory.view');
        $rows = (function () {
            $q = DB::table('product_batches as b')->join('products as p', 'p.id', '=', 'b.product_id')->where('b.qty_on_hand', '>', 0)
                ->orderBy('p.name')->orderBy('b.expiry_date')->select('p.sku', 'p.name', 'b.batch_number', 'b.expiry_date', 'b.qty_on_hand', 'b.unit_cost');
            foreach ($q->cursor() as $r) {
                yield [$r->sku, $r->name, $r->batch_number, $r->expiry_date, $r->qty_on_hand, $r->unit_cost, round($r->qty_on_hand * $r->unit_cost, 2)];
            }
        })();

        return [[__('Code'), __('Product'), __('Batch'), __('Expiry'), __('Quantity'), __('Unit cost'), __('Value')], $rows];
    }

    private function salesBy(ReportService $reports, string $dimension, string $from, string $to): array
    {
        Gate::authorize('reports.sales');

        return [[__('Label'), __('Count / Qty'), __('Total HT'), __('Total TTC')],
            array_map(fn ($r) => [$r['label'], $r['n'], $r['ht'], $r['ttc']], $reports->salesBy($dimension, $from, $to))];
    }

    private function invoices(string $from, string $to): array
    {
        Gate::authorize('reports.sales');
        $rows = (function () use ($from, $to) {
            $q = DB::table('invoices as v')->join('customers as c', 'c.id', '=', 'v.customer_id')->where('v.status', '!=', 'draft')
                ->whereBetween('v.date', [$from, $to])->orderBy('v.date')
                ->select('v.number', 'v.date', 'c.name', 'v.status', 'v.payment_status', 'v.taxable_total', 'v.vat_total', 'v.grand_total', 'v.paid_total', 'v.returned_total');
            foreach ($q->cursor() as $r) {
                yield [$r->number, $r->date, $r->name, $r->status, $r->payment_status, $r->taxable_total, $r->vat_total, $r->grand_total, $r->paid_total, $r->returned_total];
            }
        })();

        return [[__('Number'), __('Date'), __('Customer'), __('Status'), __('Payment'), __('Total HT'), __('VAT'), __('Total TTC'), __('Paid'), __('Returned')], $rows];
    }

    private function expenses(string $from, string $to): array
    {
        Gate::authorize('expenses.view');
        $col = 'name_'.app()->getLocale();
        $rows = (function () use ($from, $to, $col) {
            $q = DB::table('expenses as e')->join('expense_categories as c', 'c.id', '=', 'e.expense_category_id')->where('e.status', 'posted')
                ->whereBetween('e.date', [$from, $to])->orderBy('e.date')->select('e.number', 'e.date', "c.{$col} as cat", 'e.description', 'e.amount', 'e.vat_amount', 'e.total');
            foreach ($q->cursor() as $r) {
                yield [$r->number, $r->date, $r->cat, $r->description, $r->amount, $r->vat_amount, $r->total];
            }
        })();

        return [[__('Number'), __('Date'), __('Category'), __('Description'), __('Amount'), __('VAT'), __('Total')], $rows];
    }

    private function movements(string $from, string $to): array
    {
        Gate::authorize('inventory.view');
        $rows = (function () use ($from, $to) {
            $q = DB::table('stock_movements as m')->join('products as p', 'p.id', '=', 'm.product_id')->join('product_batches as b', 'b.id', '=', 'm.product_batch_id')
                ->whereBetween('m.date', [$from, $to])->orderBy('m.date')->orderBy('m.id')
                ->select('m.date', 'm.type', 'm.reference', 'p.sku', 'p.name', 'b.batch_number', 'm.quantity', 'm.unit_cost');
            foreach ($q->cursor() as $r) {
                yield [$r->date, $r->type, $r->reference, $r->sku, $r->name, $r->batch_number, $r->quantity, $r->unit_cost];
            }
        })();

        return [[__('Date'), __('Type'), __('Reference'), __('Code'), __('Product'), __('Batch'), __('Quantity'), __('Unit cost')], $rows];
    }
}
