<div class="space-y-4">
    @include('livewire.sales.tabs', ['active' => 'invoices'])
    <div class="flex flex-wrap items-center gap-2">
        <input type="search" wire:model.live.debounce.300ms="search" class="input w-60" placeholder="{{ __('Number, order or customer') }}">
        <input type="date" wire:model.live="from" class="input w-auto"><input type="date" wire:model.live="to" class="input w-auto">
        <select wire:model.live="status" class="input w-36">
            <option value="">{{ __('All statuses') }}</option>
            @foreach (['draft', 'posted', 'cancelled'] as $st)<option value="{{ $st }}">{{ __('labels.status.'.$st) }}</option>@endforeach
        </select>
        <select wire:model.live="payment" class="input w-36">
            <option value="">{{ __('Payment') }}</option>
            @foreach (['unpaid', 'partial', 'paid'] as $st)<option value="{{ $st }}">{{ __('labels.status.'.$st) }}</option>@endforeach
        </select>
        @if ($salespeople->isNotEmpty())
            <select wire:model.live="salesperson" class="input w-40"><option value="">{{ __('Salesperson') }}</option>
                @foreach ($salespeople as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
        @endif
        @can('sales.create')<a href="{{ route('pos') }}" class="btn btn-primary ms-auto"><x-icon name="plus" class="w-4 h-4"/>{{ __('New invoice') }}</a>@endcan
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="kpi"><span class="kpi-label">{{ __('Posted invoices') }}</span><span class="kpi-value">{{ $totals->n }}</span></div>
        <div class="kpi"><span class="kpi-label">{{ __('Total TTC') }}</span><span class="kpi-value">{{ money($totals->total) }}</span></div>
        <div class="kpi"><span class="kpi-label">{{ __('Paid') }}</span><span class="kpi-value">{{ money($totals->paid) }}</span></div>
        <div class="kpi"><span class="kpi-label">{{ __('Returned') }}</span><span class="kpi-value">{{ money($totals->returned) }}</span></div>
    </div>

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Salesperson') }}</th>
                <th class="text-end">{{ __('Total TTC') }}</th><th class="text-end">{{ __('Paid') }}</th><th class="text-end">{{ __('Remaining') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($invoices as $inv)
                <tr wire:key="inv-{{ $inv->id }}">
                    <td><a href="{{ route('invoices.show', $inv) }}" class="text-primary num">{{ $inv->number ?? __('Draft').' #'.$inv->id }}</a>
                        @if ($inv->order_reference)<div class="text-xs text-muted num">{{ __('Order') }} {{ $inv->order_reference }}</div>@endif</td>
                    <td class="num">{{ $inv->date->format('d/m/Y') }}</td>
                    <td>{{ $inv->customer?->name }}</td>
                    <td>{{ $inv->salesperson?->name }}</td>
                    <td class="text-end num">{{ money($inv->grand_total) }}</td>
                    <td class="text-end num">{{ money($inv->paid_total) }}</td>
                    <td class="text-end num">{{ $inv->status === 'posted' ? money($inv->balanceDue()) : '—' }}</td>
                    <td class="space-x-1 rtl:space-x-reverse whitespace-nowrap">
                        @if ($inv->status === 'posted')
                            <span class="{{ status_badge($inv->payment_status) }}">{{ __('labels.status.'.$inv->payment_status) }}</span>
                            @if ($inv->return_status !== 'none')<span class="badge-neutral">{{ __('labels.status.returned_'.$inv->return_status) }}</span>@endif
                        @else
                            <span class="{{ status_badge($inv->status) }}">{{ __('labels.status.'.$inv->status) }}</span>
                        @endif
                    </td>
                    <td class="text-end whitespace-nowrap">
                        @if ($inv->status === 'draft')
                            <a href="{{ route('pos.edit', $inv) }}" class="btn btn-ghost btn-sm"><x-icon name="pencil" class="w-4 h-4"/></a>
                        @else
                            <a href="{{ route('documents.show', ['invoice', $inv->id, 'print' => 1]) }}" target="_blank" class="btn btn-ghost btn-sm"><x-icon name="printer" class="w-4 h-4"/></a>
                        @endif
                    </td>
                </tr>
            @empty <x-empty colspan="9"/> @endforelse
            </tbody>
        </table>
    </div>
    {{ $invoices->links() }}
</div>
