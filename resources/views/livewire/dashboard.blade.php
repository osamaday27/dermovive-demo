<div class="space-y-4">
    {{-- Range filter --}}
    <div class="flex flex-wrap items-end gap-2">
        <div class="flex rounded-control border border-line bg-surface overflow-hidden">
            @foreach (['today' => __('Today'), 'week' => __('This week'), 'month' => __('This month'), 'year' => __('This year')] as $key => $label)
                <button type="button" wire:click="setPreset('{{ $key }}')" class="px-3 h-9 text-sm border-e border-line last:border-0 {{ $preset === $key ? 'bg-primary-soft text-primary font-medium' : 'text-muted hover:bg-page' }}">{{ $label }}</button>
            @endforeach
        </div>
        <input type="date" wire:model.live="from" class="input w-auto">
        <input type="date" wire:model.live="to" class="input w-auto">
        <span wire:loading class="text-xs text-muted">{{ __('Loading...') }}</span>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
        @foreach ($kpis as $kpi)
            <a href="{{ $kpi['url'] }}" class="kpi">
                <span class="kpi-label">{{ $kpi['label'] }}</span>
                <span class="kpi-value {{ \App\Support\Money::cmp($kpi['value'], 0) < 0 ? 'text-danger-text' : '' }}">{{ money($kpi['value']) }}</span>
            </a>
        @endforeach
        <a href="{{ route('inventory.stock', ['filter' => 'low']) }}" class="kpi">
            <span class="kpi-label">{{ __('Low stock products') }}</span>
            <span class="kpi-value {{ $lowCount ? 'text-warning-text' : '' }}">{{ $lowCount }}</span>
        </a>
        <a href="{{ route('inventory.stock', ['filter' => 'expiring']) }}" class="kpi">
            <span class="kpi-label">{{ __('Batches expiring in :days days', ['days' => $expiryDays]) }}</span>
            <span class="kpi-value {{ $expiringCount ? 'text-warning-text' : '' }}">{{ $expiringCount }}</span>
        </a>
    </div>

    {{-- Charts --}}
    @php
        $grid = [
            ['salesDay', __('Sales by day'), 'xl:col-span-2'],
            ['methods', __('Payments by method'), ''],
            ['salesMonth', __('Revenue by month (HT, net of returns)'), 'xl:col-span-2'],
            ['purchasesMonth', __('Purchases by month'), ''],
            ['revVsExp', __('Revenue vs expenses'), 'xl:col-span-2'],
            ['expCat', __('Expenses by category'), ''],
            ['profit', __('Net profit trend (estimate)'), 'xl:col-span-2'],
            ['invCat', __('Inventory value by category'), ''],
            ['topProducts', __('Top-selling products'), ''],
            ['topCustomers', __('Best customers'), ''],
            ['receivables', __('Customer receivables'), ''],
            ['payables', __('Supplier payables'), ''],
        ];
    @endphp
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        @foreach ($grid as [$key, $title, $span])
            <div class="card {{ $span }}" wire:key="chart-{{ $key }}-{{ $from }}-{{ $to }}">
                <div class="card-header"><h3 class="card-title">{{ $title }}</h3></div>
                <div class="card-body">
                    @if (empty($charts[$key]['labels']))
                        <div class="h-56 grid place-items-center text-sm text-muted">{{ __('No data for this period.') }}</div>
                    @else
                        <div class="h-56 cursor-pointer"><canvas x-data="chart(@js($charts[$key]))"></canvas></div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('Low stock') }}</h3>
                <a href="{{ route('inventory.stock', ['filter' => 'low']) }}" class="text-xs text-primary">{{ __('View all') }}</a>
            </div>
            <table class="table">
                <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Product') }}</th><th class="text-end">{{ __('Stock') }}</th><th class="text-end">{{ __('Reorder level') }}</th></tr></thead>
                <tbody>
                @forelse ($lowStock as $p)
                    <tr><td class="num">{{ $p->sku }}</td><td>{{ $p->name }}</td><td class="text-end num text-warning-text">{{ qty($p->qty) }}</td><td class="text-end num">{{ qty(max($p->reorder_level, $p->min_stock)) }}</td></tr>
                @empty
                    <x-empty colspan="4"/>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('Approaching expiry') }}</h3>
                <a href="{{ route('inventory.stock', ['filter' => 'expiring']) }}" class="text-xs text-primary">{{ __('View all') }}</a>
            </div>
            <table class="table">
                <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Batch') }}</th><th>{{ __('Expiry') }}</th><th class="text-end">{{ __('Quantity') }}</th></tr></thead>
                <tbody>
                @forelse ($expiring as $b)
                    <tr><td>{{ $b->name }}</td><td class="num">{{ $b->batch_number }}</td><td class="num">{{ \Carbon\Carbon::parse($b->expiry_date)->format('d/m/Y') }}</td><td class="text-end num">{{ qty($b->qty_on_hand) }}</td></tr>
                @empty
                    <x-empty colspan="4"/>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
