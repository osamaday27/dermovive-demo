<div>
    <section class="space-y-4">
        <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-1.5 text-sm text-muted hover:text-primary print:hidden"><x-icon name="arrow-back" class="w-4 h-4 rtl:rotate-180"/>{{ __('Back to reports') }}</a>
        <div class="flex flex-wrap items-center gap-2 print:hidden">
            <h2 class="text-base font-semibold me-2">{{ __($available[$report][1] ?? '') }}</h2>
            @if (! in_array($report, ['valuation', 'low', 'expiring', 'expired', 'receivables', 'payables'], true))
                <div class="flex rounded-control border border-line bg-surface overflow-hidden">
                    @foreach (['today' => __('Today'), 'week' => __('This week'), 'month' => __('This month'), 'last_month' => __('Last month'), 'year' => __('This year')] as $k => $l)
                        <button type="button" wire:click="setPreset('{{ $k }}')" class="px-2.5 h-9 text-xs border-e border-line last:border-0 hover:bg-page">{{ $l }}</button>
                    @endforeach
                </div>
                <input type="date" wire:model.live="from" class="input w-auto"><input type="date" wire:model.live="to" class="input w-auto">
            @endif
            @if ($report === 'sales')
                <select wire:model.live="dimension" class="input w-48">
                    @foreach (['day' => __('By day'), 'month' => __('By month'), 'customer' => __('By customer'), 'product' => __('By product'), 'category' => __('By category'), 'salesperson' => __('By salesperson'), 'payment_method' => __('By payment method')] as $k => $l)
                        <option value="{{ $k }}">{{ $l }}</option>
                    @endforeach
                </select>
            @elseif ($report === 'purchases')
                <select wire:model.live="dimension" class="input w-48">
                    @foreach (['supplier' => __('By supplier'), 'product' => __('By product'), 'category' => __('By category'), 'month' => __('By month')] as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                </select>
            @endif
            <div class="ms-auto flex gap-2">
                @if ($report === 'sales')<a href="{{ route('export', ['sales-by', 'dimension' => $dimension, 'from' => $from, 'to' => $to]) }}" class="btn btn-secondary"><x-icon name="download" class="w-4 h-4"/>Excel (CSV)</a>@endif
                @if (in_array($report, ['outstanding', 'cancelled'], true))<a href="{{ route('export', ['invoices', 'from' => $from, 'to' => $to]) }}" class="btn btn-secondary"><x-icon name="download" class="w-4 h-4"/>Excel (CSV)</a>@endif
                @if (in_array($report, ['valuation', 'expiring', 'expired', 'low'], true))<a href="{{ route('export', 'stock') }}" class="btn btn-secondary"><x-icon name="download" class="w-4 h-4"/>Excel (CSV)</a>@endif
                @if ($report === 'expenses')<a href="{{ route('export', ['expenses', 'from' => $from, 'to' => $to]) }}" class="btn btn-secondary"><x-icon name="download" class="w-4 h-4"/>Excel (CSV)</a>@endif
                @if ($report === 'receivables')<a href="{{ route('export', 'customers') }}" class="btn btn-secondary"><x-icon name="download" class="w-4 h-4"/>Excel (CSV)</a>@endif
                @if ($report === 'payables')<a href="{{ route('export', 'suppliers') }}" class="btn btn-secondary"><x-icon name="download" class="w-4 h-4"/>Excel (CSV)</a>@endif
                <button type="button" onclick="window.print()" class="btn btn-secondary"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</button>
            </div>
        </div>

        <div class="hidden print:block mb-4">
            <img src="{{ company_logo_url() }}" class="h-14" alt="">
            <h2 class="text-lg font-semibold mt-2">{{ __($available[$report][1] ?? '') }}</h2>
            <p class="text-sm text-muted">{{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}</p>
        </div>

        @include('livewire.reports.partials.'.$report, ['data' => $data])
    </section>
</div>
