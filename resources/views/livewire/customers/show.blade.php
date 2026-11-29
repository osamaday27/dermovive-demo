<div class="space-y-4">
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-4">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="text-base font-semibold">{{ $customer->name }}</h2>
                    <div class="text-xs text-muted num">{{ $customer->code }} · {{ $customer->category?->label }}</div>
                </div>
                <span class="{{ $customer->is_active ? 'badge-success' : 'badge-danger' }}">{{ $customer->is_active ? __('Active') : __('Inactive') }}</span>
            </div>
            <dl class="card-body grid grid-cols-2 gap-3 text-sm">
                <div><dt class="text-muted text-xs">{{ __('Phone') }}</dt><dd class="num" dir="ltr">{{ $customer->phone ?: '—' }} {{ $customer->phone2 ? ' / '.$customer->phone2 : '' }}</dd></div>
                <div><dt class="text-muted text-xs">{{ __('Email') }}</dt><dd>{{ $customer->email ?: '—' }}</dd></div>
                <div><dt class="text-muted text-xs">{{ __('Address') }}</dt><dd>{{ trim($customer->address.' '.$customer->city) ?: '—' }}</dd></div>
                <div><dt class="text-muted text-xs">{{ __('Tax number (NINEA)') }}</dt><dd class="num">{{ $customer->tax_number ?: '—' }}</dd></div>
            </dl>
        </div>
        <div class="kpi">
            <span class="kpi-label">{{ __('Balance') }}</span>
            <span class="kpi-value {{ (float) $balance > 0 ? 'text-warning-text' : 'text-success-text' }}">{{ money($balance) }}</span>
            <span class="text-xs text-muted">{{ __('Credit limit') }}: {{ (float) $customer->credit_limit > 0 ? money($customer->credit_limit) : __('No limit') }}</span>
            @if ((float) $customer->credit_limit > 0 && (float) $balance > (float) $customer->credit_limit)
                <span class="badge-danger self-start">{{ __('Credit limit exceeded') }}</span>
            @endif
        </div>
        <div class="kpi">
            <span class="kpi-label">{{ __('Total sales') }}</span>
            <span class="kpi-value">{{ money($stats->total) }}</span>
            <span class="text-xs text-muted">{{ $stats->n }} {{ __('invoices') }} · {{ __('Last') }}: {{ $stats->last_date ? \Carbon\Carbon::parse($stats->last_date)->format('d/m/Y') : '—' }}</span>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        @can('sales.create')<a href="{{ route('pos', ['customer' => $customer->id]) }}" class="btn btn-primary">{{ __('New invoice') }}</a>@endcan
        @can('receipts.create')<a href="{{ route('receipts.create', ['type' => 'collection', 'party' => $customer->id]) }}" class="btn btn-secondary">{{ __('Record collection') }}</a>@endcan
        @can('statements.customers')<a href="{{ route('statements', ['type' => 'customers', 'party' => $customer->id]) }}" class="btn btn-secondary">{{ __('Account statement') }}</a>@endcan
    </div>

    <div class="card">
        <div class="flex border-b border-line px-2">
            @foreach (['invoices' => __('Sales history'), 'receipts' => __('Payments and collections'), 'returns' => __('Returns')] as $key => $label)
                <button type="button" wire:click="setTab('{{ $key }}')" class="tab {{ $tab === $key ? 'active' : '' }}">{{ $label }}</button>
            @endforeach
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                @if ($tab === 'receipts')
                    <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Method') }}</th><th class="text-end">{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($rows as $r)
                        <tr><td class="num">{{ $r->number }}</td><td class="num">{{ $r->date->format('d/m/Y') }}</td><td>{{ __('labels.receipt_type.'.$r->type) }}</td>
                            <td>{{ $r->paymentMethod?->label }}</td><td class="text-end num">{{ money($r->amount) }}</td>
                            <td><span class="{{ status_badge($r->status) }}">{{ __('labels.status.'.$r->status) }}</span></td>
                            <td class="text-end"><a href="{{ route('documents.show', ['receipt', $r->id]) }}" target="_blank" class="btn btn-ghost btn-sm"><x-icon name="printer" class="w-4 h-4"/></a></td></tr>
                    @empty <x-empty colspan="7"/> @endforelse
                    </tbody>
                @elseif ($tab === 'returns')
                    <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Invoice') }}</th><th class="text-end">{{ __('Total') }}</th><th class="text-end">{{ __('Refund') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($rows as $r)
                        <tr><td class="num">{{ $r->number }}</td><td class="num">{{ $r->date->format('d/m/Y') }}</td><td class="num">{{ $r->invoice?->number }}</td>
                            <td class="text-end num">{{ money($r->total) }}</td><td class="text-end num">{{ money($r->refund_amount) }}</td>
                            <td class="text-end"><a href="{{ route('documents.show', ['sales-return', $r->id]) }}" target="_blank" class="btn btn-ghost btn-sm"><x-icon name="printer" class="w-4 h-4"/></a></td></tr>
                    @empty <x-empty colspan="6"/> @endforelse
                    </tbody>
                @else
                    <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th class="text-end">{{ __('Total') }}</th><th class="text-end">{{ __('Paid') }}</th><th class="text-end">{{ __('Remaining') }}</th><th>{{ __('Status') }}</th></tr></thead>
                    <tbody>
                    @forelse ($rows as $i)
                        <tr><td><a href="{{ route('invoices.show', $i) }}" class="text-primary num">{{ $i->number }}</a></td><td class="num">{{ $i->date->format('d/m/Y') }}</td>
                            <td class="text-end num">{{ money($i->grand_total) }}</td><td class="text-end num">{{ money($i->paid_total) }}</td>
                            <td class="text-end num">{{ money($i->balanceDue()) }}</td>
                            <td>@if ($i->status === 'cancelled')<span class="badge-danger">{{ __('labels.status.cancelled') }}</span>@else<span class="{{ status_badge($i->payment_status) }}">{{ __('labels.status.'.$i->payment_status) }}</span>@endif</td></tr>
                    @empty <x-empty colspan="6"/> @endforelse
                    </tbody>
                @endif
            </table>
        </div>
        <div class="p-3">{{ $rows->links() }}</div>
    </div>
</div>
