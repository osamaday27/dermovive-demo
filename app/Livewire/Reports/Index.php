<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\InteractsWithUi;
use App\Services\ReportService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use InteractsWithUi, WithPagination;

    public const REPORTS = [
        'sales' => ['reports.sales', 'Sales report'],
        'outstanding' => ['reports.sales', 'Outstanding invoices'],
        'cancelled' => ['reports.sales', 'Cancelled invoices'],
        'sales_returns' => ['reports.sales', 'Sales returns'],
        'purchases' => ['reports.financial', 'Purchases report'],
        'purchase_returns' => ['reports.financial', 'Purchase returns'],
        'valuation' => ['reports.inventory', 'Stock valuation'],
        'low' => ['reports.inventory', 'Low stock'],
        'expiring' => ['reports.inventory', 'Expiring products'],
        'expired' => ['reports.inventory', 'Expired products'],
        'adjustments' => ['reports.inventory', 'Stock adjustment report'],
        'receivables' => ['reports.financial', 'Customer receivables'],
        'payables' => ['reports.financial', 'Supplier payables'],
        'expenses' => ['reports.financial', 'Expense report'],
        'profit' => ['reports.financial', 'Profit and loss (estimate)'],
        'vat' => ['reports.financial', 'VAT summary'],
    ];

    /** Hub layout: group heading => [report key => [icon, description]]. */
    public const GROUPS = [
        'Sales reports' => [
            'sales' => ['chart', 'Analyse sales by day, month, customer, product or salesperson.'],
            'outstanding' => ['clock', 'Posted invoices that are unpaid or partially paid.'],
            'cancelled' => ['ban', 'Cancelled invoices with the date and reason of cancellation.'],
            'sales_returns' => ['undo', 'Goods returned by customers and the amounts refunded.'],
        ],
        'Purchase reports' => [
            'purchases' => ['truck', 'Analyse purchases by supplier, product, category or month.'],
            'purchase_returns' => ['undo', 'Goods returned to suppliers and the amounts recovered.'],
        ],
        'Inventory reports' => [
            'valuation' => ['archive', 'Value of stock on hand at cost, by product and category.'],
            'low' => ['alert', 'Products at or below their minimum or reorder level.'],
            'expiring' => ['clock', 'Batches that will expire within the alert period.'],
            'expired' => ['ban', 'Batches past their expiry date that are still in stock.'],
            'adjustments' => ['adjust', 'Stock count differences with their reasons and value.'],
        ],
        'Financial & tax reports' => [
            'receivables' => ['users', 'Outstanding customer balances and their credit limits.'],
            'payables' => ['building', 'Amounts owed to suppliers and the last transaction date.'],
            'expenses' => ['receipt', 'Expenses by category, subcategory and payment method.'],
            'profit' => ['trend', 'Estimated gross and net profit for the selected period.'],
            'vat' => ['percent', 'Output VAT on sales against input VAT on purchases and expenses (18%).'],
        ],
    ];

    #[Url]
    public string $report = '';

    #[Url]
    public string $dimension = 'day';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function mount(): void
    {
        $available = $this->available();
        abort_if(! $available, 403);
        if (! isset($available[$this->report])) {
            $this->report = ''; // no (or unauthorized) report selected: show the hub
        }
        $this->from = $this->from ?: now()->startOfMonth()->toDateString();
        $this->to = $this->to ?: today()->toDateString();
    }

    private function available(): array
    {
        return array_filter(self::REPORTS, fn ($r) => Gate::allows($r[0]));
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function setPreset(string $preset): void
    {
        [$this->from, $this->to] = $this->presetRange($preset);
    }

    public function render(ReportService $reports)
    {
        $available = $this->available();
        if (! isset($available[$this->report])) {
            $this->report = '';
            $groups = array_filter(array_map(fn ($g) => array_intersect_key($g, $available), self::GROUPS));

            return view('livewire.reports.hub', ['available' => $available, 'groups' => $groups])->title(__('Reports'));
        }
        Gate::authorize($available[$this->report][0]);
        $from = $this->from;
        $to = $this->to;
        $loc = in_array(app()->getLocale(), ['ar', 'en', 'fr'], true) ? app()->getLocale() : 'en';
        $data = [];

        switch ($this->report) {
            case 'sales':
                $data['summary'] = $reports->salesSummary($from, $to);
                $data['rows'] = $reports->salesBy($this->dimension, $from, $to);
                break;
            case 'outstanding':
                $data['rows'] = DB::table('invoices as v')->join('customers as c', 'c.id', '=', 'v.customer_id')->where('v.status', 'posted')
                    ->whereIn('v.payment_status', ['unpaid', 'partial'])->whereBetween('v.date', [$from, $to])->orderBy('v.date')
                    ->selectRaw('v.id, v.number, v.date, c.name, v.grand_total, v.paid_total, v.returned_total, (v.grand_total - v.returned_total - v.paid_total) due')
                    ->paginate(50);
                break;
            case 'cancelled':
                $data['rows'] = DB::table('invoices as v')->join('customers as c', 'c.id', '=', 'v.customer_id')->where('v.status', 'cancelled')
                    ->whereBetween('v.date', [$from, $to])->orderByDesc('v.cancelled_at')
                    ->select('v.id', 'v.number', 'v.date', 'c.name', 'v.grand_total', 'v.cancelled_at', 'v.cancel_reason')->paginate(50);
                break;
            case 'sales_returns':
                $data['rows'] = DB::table('sales_returns as r')->join('customers as c', 'c.id', '=', 'r.customer_id')->join('invoices as v', 'v.id', '=', 'r.invoice_id')
                    ->whereBetween('r.date', [$from, $to])->orderBy('r.date')
                    ->select('r.number', 'r.date', 'c.name', 'v.number as doc', 'r.subtotal', 'r.vat_total', 'r.total', 'r.refund_amount')->paginate(50);
                break;
            case 'purchase_returns':
                $data['rows'] = DB::table('purchase_returns as r')->join('suppliers as c', 'c.id', '=', 'r.supplier_id')->join('purchase_invoices as v', 'v.id', '=', 'r.purchase_invoice_id')
                    ->whereBetween('r.date', [$from, $to])->orderBy('r.date')
                    ->select('r.number', 'r.date', 'c.name', 'v.number as doc', 'r.subtotal', 'r.vat_total', 'r.total', 'r.refund_amount')->paginate(50);
                break;
            case 'purchases':
                $dim = in_array($this->dimension, ['supplier', 'product', 'category', 'month'], true) ? $this->dimension : 'supplier';
                $q = DB::table('purchase_invoices as v')->where('v.status', 'posted')->whereBetween('v.date', [$from, $to]);
                $data['rows'] = match ($dim) {
                    'product' => $q->join('purchase_invoice_items as i', 'i.purchase_invoice_id', '=', 'v.id')->join('products as p', 'p.id', '=', 'i.product_id')
                        ->groupBy('p.id', 'p.name')->orderByDesc('ht')->selectRaw('p.name label, SUM(i.quantity) n, SUM(i.line_subtotal) ht, SUM(i.line_total) ttc')->get(),
                    'category' => $q->join('purchase_invoice_items as i', 'i.purchase_invoice_id', '=', 'v.id')->join('products as p', 'p.id', '=', 'i.product_id')
                        ->leftJoin('product_categories as pc', 'pc.id', '=', 'p.product_category_id')->groupBy('pc.id', "pc.name_{$loc}")->orderByDesc('ht')
                        ->selectRaw("COALESCE(pc.name_{$loc}, '-') label, SUM(i.quantity) n, SUM(i.line_subtotal) ht, SUM(i.line_total) ttc")->get(),
                    'month' => collect($reports->monthlySeries('purchase_invoices', 'date', 'grand_total', $from, $to, ['status' => 'posted']))
                        ->map(fn ($v, $m) => (object) ['label' => $m, 'n' => null, 'ht' => null, 'ttc' => $v])->values(),
                    default => $q->join('suppliers as s', 's.id', '=', 'v.supplier_id')->groupBy('s.id', 's.name')->orderByDesc('ttc')
                        ->selectRaw('s.name label, COUNT(*) n, SUM(v.taxable_total) ht, SUM(v.grand_total) ttc')->get(),
                };
                $data['outstanding'] = DB::table('purchase_invoices')->where('status', 'posted')->whereIn('payment_status', ['unpaid', 'partial'])
                    ->selectRaw('COALESCE(SUM(grand_total - returned_total - paid_total),0) v')->value('v');
                $this->dimension = $dim;
                break;
            case 'valuation':
                $data['rows'] = DB::table('product_batches as b')->join('products as p', 'p.id', '=', 'b.product_id')
                    ->leftJoin('product_categories as pc', 'pc.id', '=', 'p.product_category_id')->where('b.qty_on_hand', '>', 0)
                    ->groupBy('p.id', 'p.sku', 'p.name', "pc.name_{$loc}")->orderBy('p.name')
                    ->selectRaw("p.sku, p.name, pc.name_{$loc} cat, SUM(b.qty_on_hand) qty, SUM(b.qty_on_hand * b.unit_cost) value, MIN(b.expiry_date) next_expiry")
                    ->paginate(50);
                $data['total'] = $reports->inventoryValue();
                break;
            case 'low':
                $data['rows'] = $reports->lowStockQuery()->orderBy('qty')->paginate(50);
                break;
            case 'expiring':
                $data['rows'] = $reports->expiringQuery((int) setting('expiry_alert_days', 90))->paginate(50);
                break;
            case 'expired':
                $data['rows'] = $reports->expiredQuery()->paginate(50);
                break;
            case 'adjustments':
                $data['rows'] = DB::table('stock_adjustment_items as i')->join('stock_adjustments as a', 'a.id', '=', 'i.stock_adjustment_id')
                    ->join('products as p', 'p.id', '=', 'i.product_id')->leftJoin('adjustment_reasons as r', 'r.id', '=', 'a.adjustment_reason_id')
                    ->whereBetween('a.date', [$from, $to])->orderByDesc('a.date')
                    ->selectRaw("a.number, a.date, a.kind, r.name_{$loc} reason, p.sku, p.name, i.batch_number, i.diff_qty, i.unit_cost, (i.diff_qty * i.unit_cost) value")
                    ->paginate(50);
                break;
            case 'receivables':
                $data['rows'] = DB::table('customer_transactions as t')->join('customers as c', 'c.id', '=', 't.customer_id')
                    ->groupBy('c.id', 'c.code', 'c.name', 'c.phone', 'c.credit_limit')->havingRaw('ABS(SUM(t.debit - t.credit)) > 0.009')
                    ->orderByRaw('SUM(t.debit - t.credit) DESC')
                    ->selectRaw('c.id, c.code, c.name, c.phone, c.credit_limit, SUM(t.debit - t.credit) balance, MAX(t.date) last_date')->paginate(50);
                $data['total'] = $reports->receivablesTotal();
                break;
            case 'payables':
                $data['rows'] = DB::table('supplier_transactions as t')->join('suppliers as s', 's.id', '=', 't.supplier_id')
                    ->groupBy('s.id', 's.code', 's.name', 's.phone')->havingRaw('ABS(SUM(t.credit - t.debit)) > 0.009')
                    ->orderByRaw('SUM(t.credit - t.debit) DESC')
                    ->selectRaw('s.id, s.code, s.name, s.phone, SUM(t.credit - t.debit) balance, MAX(t.date) last_date')->paginate(50);
                $data['total'] = $reports->payablesTotal();
                break;
            case 'expenses':
                $data['byCategory'] = DB::table('expenses as e')->join('expense_categories as c', 'c.id', '=', 'e.expense_category_id')
                    ->leftJoin('expense_subcategories as s', 's.id', '=', 'e.expense_subcategory_id')->where('e.status', 'posted')
                    ->whereBetween('e.date', [$from, $to])->groupBy('c.id', "c.name_{$loc}", 's.id', "s.name_{$loc}")->orderBy("c.name_{$loc}")
                    ->selectRaw("c.name_{$loc} cat, s.name_{$loc} sub, COUNT(*) n, SUM(e.amount) ht, SUM(e.vat_amount) vat, SUM(e.total) total")->get();
                $data['byMethod'] = DB::table('expenses as e')->leftJoin('payment_methods as m', 'm.id', '=', 'e.payment_method_id')->where('e.status', 'posted')
                    ->whereBetween('e.date', [$from, $to])->groupBy('m.id', "m.name_{$loc}")->selectRaw("COALESCE(m.name_{$loc}, '-') label, SUM(e.total) total")->get();
                $data['monthly'] = $reports->monthlySeries('expenses', 'date', 'total', $from, $to, ['status' => 'posted']);
                break;
            case 'profit':
                $data['profit'] = $reports->profit($from, $to);
                $data['summary'] = $reports->salesSummary($from, $to);
                break;
            case 'vat':
                $data['vat'] = $reports->vatSummary($from, $to);
                break;
        }

        return view('livewire.reports.index', [
            'available' => $available,
            'data' => $data,
        ])->title(__('Reports'));
    }
}
