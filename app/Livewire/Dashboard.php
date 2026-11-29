<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithUi;
use App\Services\ReportService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    use InteractsWithUi;

    #[Url]
    public string $preset = 'month';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function mount(): void
    {
        if (! Gate::allows('dashboard.view')) {
            $this->redirectRoute(Gate::allows('sales.create') ? 'pos' : 'products.index');

            return;
        }
        if (! $this->from || ! $this->to) {
            [$this->from, $this->to] = $this->presetRange($this->preset);
        }
    }

    public function setPreset(string $preset): void
    {
        $this->preset = $preset;
        [$this->from, $this->to] = $this->presetRange($preset);
    }

    public function updatedFrom(): void
    {
        $this->preset = 'custom';
    }

    public function updatedTo(): void
    {
        $this->preset = 'custom';
    }

    public function render(ReportService $reports)
    {
        $from = $this->from ?: today()->toDateString();
        $to = $this->to ?: today()->toDateString();
        $today = today()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $loc = in_array(app()->getLocale(), ['ar', 'en', 'fr'], true) ? app()->getLocale() : 'en';

        $range = $reports->salesSummary($from, $to);
        $profit = $reports->profit($from, $to);
        $balances = $reports->treasuryBalances();
        $cash = '0';
        $bank = '0';
        foreach ($balances as $b) {
            $b['type'] === 'bank' ? $bank = Money::add($bank, $b['balance']) : $cash = Money::add($cash, $b['balance']);
        }

        $kpis = [
            ['label' => __('Sales today'), 'value' => $reports->salesSummary($today, $today)['net_ttc'], 'url' => route('invoices.index', ['from' => $today, 'to' => $today])],
            ['label' => __('Sales this month'), 'value' => $reports->salesSummary($monthStart, $today)['net_ttc'], 'url' => route('invoices.index', ['from' => $monthStart, 'to' => $today])],
            ['label' => __('Sales (period)'), 'value' => $range['net_ttc'], 'url' => route('reports.index', ['report' => 'sales', 'from' => $from, 'to' => $to])],
            ['label' => __('Purchases (period)'), 'value' => (string) DB::table('purchase_invoices')->where('status', 'posted')->whereBetween('date', [$from, $to])->sum('grand_total'), 'url' => route('purchases.index')],
            ['label' => __('Expenses (period)'), 'value' => (string) DB::table('expenses')->where('status', 'posted')->whereBetween('date', [$from, $to])->sum('total'), 'url' => route('expenses.index')],
            ['label' => __('Collections (period)'), 'value' => $profit['collections'], 'url' => route('receipts.index', ['from' => $from, 'to' => $to])],
            ['label' => __('Customer receivables'), 'value' => $reports->receivablesTotal(), 'url' => route('reports.index', ['report' => 'receivables'])],
            ['label' => __('Supplier payables'), 'value' => $reports->payablesTotal(), 'url' => route('reports.index', ['report' => 'payables'])],
            ['label' => __('Inventory value (cost)'), 'value' => $reports->inventoryValue(), 'url' => route('reports.index', ['report' => 'valuation'])],
            ['label' => __('Cash & mobile balance'), 'value' => $cash, 'url' => route('treasury.index')],
            ['label' => __('Bank balance'), 'value' => $bank, 'url' => route('treasury.index')],
            ['label' => __('Net profit estimate (period)'), 'value' => $profit['net_profit'], 'url' => route('reports.index', ['report' => 'profit', 'from' => $from, 'to' => $to])],
        ];
        $lowCount = $reports->lowStockQuery()->count();
        $expiryDays = (int) setting('expiry_alert_days', 90);
        $expiringCount = $reports->expiringQuery($expiryDays)->count();

        // 12-month series
        $yearFrom = now()->subMonths(11)->startOfMonth()->toDateString();
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $months[] = now()->subMonthsNoOverflow($i)->format('Y-m');
        }
        $salesM = $reports->monthlySeries('invoices', 'date', 'taxable_total', $yearFrom, $today, ['status' => 'posted']);
        $retM = $reports->monthlySeries('sales_returns', 'date', 'subtotal', $yearFrom, $today);
        $purM = $reports->monthlySeries('purchase_invoices', 'date', 'grand_total', $yearFrom, $today, ['status' => 'posted']);
        $expM = $reports->monthlySeries('expenses', 'date', 'amount', $yearFrom, $today, ['status' => 'posted']);
        $cogsM = $this->monthlyCogs($yearFrom, $today);
        $revenue = array_map(fn ($m) => ($salesM[$m] ?? 0) - ($retM[$m] ?? 0), $months);
        $expenses = array_map(fn ($m) => $expM[$m] ?? 0, $months);
        $profitSeries = array_map(fn ($m, $i) => round($revenue[$i] - ($cogsM[$m] ?? 0) - $expenses[$i], 2), $months, array_keys($months));

        $byDay = $reports->salesBy('day', $from, $to);
        $topProducts = $reports->salesBy('product', $from, $to, 8);
        $topCustomers = $reports->salesBy('customer', $from, $to, 8);
        $byMethod = $reports->salesBy('payment_method', $from, $to);
        $expByCat = DB::table('expenses as e')->join('expense_categories as c', 'c.id', '=', 'e.expense_category_id')
            ->where('e.status', 'posted')->whereBetween('e.date', [$from, $to])
            ->groupBy('c.id', "c.name_{$loc}")->selectRaw("c.name_{$loc} as label, SUM(e.total) v")->get();
        $invByCat = DB::table('product_batches as b')->join('products as p', 'p.id', '=', 'b.product_id')
            ->leftJoin('product_categories as c', 'c.id', '=', 'p.product_category_id')->where('b.qty_on_hand', '>', 0)
            ->groupBy('c.id', "c.name_{$loc}")->selectRaw("COALESCE(c.name_{$loc}, '-') as label, SUM(b.qty_on_hand * b.unit_cost) v")->get();
        $receivables = DB::table('customer_transactions as t')->join('customers as c', 'c.id', '=', 't.customer_id')
            ->groupBy('c.id', 'c.name')->havingRaw('SUM(t.debit - t.credit) > 0')->orderByRaw('SUM(t.debit - t.credit) DESC')->limit(8)
            ->selectRaw('c.name as label, SUM(t.debit - t.credit) v')->get();
        $payables = DB::table('supplier_transactions as t')->join('suppliers as s', 's.id', '=', 't.supplier_id')
            ->groupBy('s.id', 's.name')->havingRaw('SUM(t.credit - t.debit) > 0')->orderByRaw('SUM(t.credit - t.debit) DESC')->limit(8)
            ->selectRaw('s.name as label, SUM(t.credit - t.debit) v')->get();

        $monthLabels = array_map(fn ($m) => \Carbon\Carbon::createFromFormat('Y-m', $m)->locale(app()->getLocale())->translatedFormat('M y'), $months);
        $charts = [
            'salesDay' => ['type' => 'bar', 'labels' => array_column($byDay, 'label'), 'datasets' => [['label' => __('Sales TTC'), 'data' => array_map('floatval', array_column($byDay, 'ttc'))]], 'link' => route('reports.index', ['report' => 'sales', 'dimension' => 'day'])],
            'salesMonth' => ['type' => 'bar', 'labels' => $monthLabels, 'datasets' => [['label' => __('Revenue HT'), 'data' => $revenue]], 'link' => route('reports.index', ['report' => 'sales', 'dimension' => 'month'])],
            'purchasesMonth' => ['type' => 'bar', 'labels' => $monthLabels, 'datasets' => [['label' => __('Purchases'), 'data' => array_map(fn ($m) => $purM[$m] ?? 0, $months), 'color' => '#163E3D']], 'link' => route('purchases.index')],
            'revVsExp' => ['type' => 'line', 'labels' => $monthLabels, 'datasets' => [['label' => __('Revenue HT'), 'data' => $revenue], ['label' => __('Expenses'), 'data' => $expenses, 'color' => '#EE7782']]],
            'profit' => ['type' => 'line', 'labels' => $monthLabels, 'datasets' => [['label' => __('Net profit estimate'), 'data' => $profitSeries, 'color' => '#15803D']], 'link' => route('reports.index', ['report' => 'profit'])],
            'expCat' => ['type' => 'doughnut', 'labels' => $expByCat->pluck('label')->all(), 'datasets' => [['label' => __('Expenses'), 'data' => $expByCat->pluck('v')->map(fn ($v) => (float) $v)->all()]], 'link' => route('expenses.index')],
            'methods' => ['type' => 'doughnut', 'labels' => array_column($byMethod, 'label'), 'datasets' => [['label' => __('Payments'), 'data' => array_map('floatval', array_column($byMethod, 'ttc'))]], 'link' => route('receipts.index')],
            'topProducts' => ['type' => 'bar', 'horizontal' => true, 'labels' => array_column($topProducts, 'label'), 'datasets' => [['label' => __('Sales HT'), 'data' => array_map('floatval', array_column($topProducts, 'ht'))]], 'link' => route('reports.index', ['report' => 'sales', 'dimension' => 'product'])],
            'topCustomers' => ['type' => 'bar', 'horizontal' => true, 'labels' => array_column($topCustomers, 'label'), 'datasets' => [['label' => __('Sales TTC'), 'data' => array_map('floatval', array_column($topCustomers, 'ttc')), 'color' => '#163E3D']], 'link' => route('reports.index', ['report' => 'sales', 'dimension' => 'customer'])],
            'invCat' => ['type' => 'doughnut', 'labels' => $invByCat->pluck('label')->all(), 'datasets' => [['label' => __('Inventory value'), 'data' => $invByCat->pluck('v')->map(fn ($v) => round((float) $v, 2))->all()]], 'link' => route('reports.index', ['report' => 'valuation'])],
            'receivables' => ['type' => 'bar', 'horizontal' => true, 'labels' => $receivables->pluck('label')->all(), 'datasets' => [['label' => __('Receivable'), 'data' => $receivables->pluck('v')->map(fn ($v) => (float) $v)->all(), 'color' => '#B45309']], 'link' => route('reports.index', ['report' => 'receivables'])],
            'payables' => ['type' => 'bar', 'horizontal' => true, 'labels' => $payables->pluck('label')->all(), 'datasets' => [['label' => __('Payable'), 'data' => $payables->pluck('v')->map(fn ($v) => (float) $v)->all(), 'color' => '#B91C1C']], 'link' => route('reports.index', ['report' => 'payables'])],
        ];

        return view('livewire.dashboard', [
            'kpis' => $kpis,
            'charts' => $charts,
            'lowStock' => $reports->lowStockQuery()->orderBy('qty')->limit(8)->get(),
            'expiring' => $reports->expiringQuery($expiryDays)->limit(8)->get(),
            'lowCount' => $lowCount,
            'expiringCount' => $expiringCount,
            'expiryDays' => $expiryDays,
        ])->title(__('Dashboard'));
    }

    private function monthlyCogs(string $from, string $to): array
    {
        $expr = DB::getDriverName() === 'sqlite' ? "strftime('%Y-%m', v.date)" : "DATE_FORMAT(v.date, '%Y-%m')";
        $sold = DB::table('invoice_item_batches as b')->join('invoice_items as i', 'i.id', '=', 'b.invoice_item_id')
            ->join('invoices as v', 'v.id', '=', 'i.invoice_id')->where('v.status', 'posted')->whereBetween('v.date', [$from, $to])
            ->selectRaw("{$expr} m, SUM(b.quantity * b.unit_cost) c")->groupByRaw($expr)->pluck('c', 'm')->all();
        $retExpr = str_replace('v.date', 'date', $expr);
        $ret = DB::table('sales_returns')->whereBetween('date', [$from, $to])->selectRaw("{$retExpr} m, SUM(cost_total) c")->groupByRaw($retExpr)->pluck('c', 'm')->all();
        $out = [];
        foreach ($sold as $m => $c) {
            $out[$m] = (float) $c - (float) ($ret[$m] ?? 0);
        }

        return $out;
    }
}
