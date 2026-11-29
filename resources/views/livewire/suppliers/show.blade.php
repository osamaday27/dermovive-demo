<div class="space-y-4">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <div><h2 class="text-base font-semibold">{{ $supplier->name }}</h2><div class="text-xs text-muted num">{{ $supplier->code }}</div></div>
                <span class="{{ $supplier->is_active ? 'badge-success' : 'badge-danger' }}">{{ $supplier->is_active ? __('Active') : __('Inactive') }}</span>
            </div>
            <dl class="card-body grid grid-cols-2 gap-3 text-sm">
                <div><dt class="text-muted text-xs">{{ __('Contact person') }}</dt><dd>{{ $supplier->contact_person ?: '—' }}</dd></div>
                <div><dt class="text-muted text-xs">{{ __('Phone') }}</dt><dd class="num" dir="ltr">{{ $supplier->phone ?: '—' }}</dd></div>
                <div><dt class="text-muted text-xs">{{ __('Email') }}</dt><dd>{{ $supplier->email ?: '—' }}</dd></div>
                <div><dt class="text-muted text-xs">{{ __('Payment terms') }}</dt><dd>{{ $supplier->payment_terms ?: '—' }}</dd></div>
            </dl>
        </div>
        <div class="kpi">
            <span class="kpi-label">{{ __('Balance (we owe)') }}</span>
            <span class="kpi-value {{ (float) $balance > 0 ? 'text-warning-text' : '' }}">{{ money($balance) }}</span>
            <div class="flex gap-2 mt-2">
                @can('receipts.create')<a href="{{ route('receipts.create', ['type' => 'supplier_payment', 'party' => $supplier->id]) }}" class="btn btn-primary btn-sm">{{ __('Pay supplier') }}</a>@endcan
                @can('statements.suppliers')<a href="{{ route('statements', ['type' => 'suppliers', 'party' => $supplier->id]) }}" class="btn btn-secondary btn-sm">{{ __('Statement') }}</a>@endcan
            </div>
        </div>
    </div>

    <div class="card">
        <div class="flex border-b border-line px-2">
            @foreach (['purchases' => __('Purchase history'), 'payments' => __('Payments'), 'returns' => __('Returns')] as $key => $label)
                <button type="button" wire:click="setTab('{{ $key }}')" class="tab {{ $tab === $key ? 'active' : '' }}">{{ $label }}</button>
            @endforeach
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                @if ($tab === 'payments')
                    <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Method') }}</th><th class="text-end">{{ __('Amount') }}</th><th>{{ __('Status') }}</th></tr></thead>
                    <tbody>@forelse ($rows as $r)
                        <tr><td class="num">{{ $r->number }}</td><td class="num">{{ $r->date->format('d/m/Y') }}</td><td>{{ $r->paymentMethod?->label }}</td>
                            <td class="text-end num">{{ money($r->amount) }}</td><td><span class="{{ status_badge($r->status) }}">{{ __('labels.status.'.$r->status) }}</span></td></tr>
                    @empty <x-empty colspan="5"/> @endforelse</tbody>
                @elseif ($tab === 'returns')
                    <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Purchase') }}</th><th class="text-end">{{ __('Total') }}</th></tr></thead>
                    <tbody>@forelse ($rows as $r)
                        <tr><td class="num">{{ $r->number }}</td><td class="num">{{ $r->date->format('d/m/Y') }}</td><td class="num">{{ $r->purchaseInvoice?->number }}</td><td class="text-end num">{{ money($r->total) }}</td></tr>
                    @empty <x-empty colspan="4"/> @endforelse</tbody>
                @else
                    <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Supplier invoice') }}</th><th>{{ __('Date') }}</th><th class="text-end">{{ __('Total') }}</th><th class="text-end">{{ __('Remaining') }}</th><th>{{ __('Status') }}</th></tr></thead>
                    <tbody>@forelse ($rows as $p)
                        <tr><td><a href="{{ route('purchases.show', $p) }}" class="text-primary num">{{ $p->number ?? __('Draft') }}</a></td><td class="num">{{ $p->supplier_invoice_number }}</td>
                            <td class="num">{{ $p->date->format('d/m/Y') }}</td><td class="text-end num">{{ money($p->grand_total) }}</td><td class="text-end num">{{ money($p->balanceDue()) }}</td>
                            <td><span class="{{ status_badge($p->status === 'posted' ? $p->payment_status : $p->status) }}">{{ __('labels.status.'.($p->status === 'posted' ? $p->payment_status : $p->status)) }}</span></td></tr>
                    @empty <x-empty colspan="6"/> @endforelse</tbody>
                @endif
            </table>
        </div>
        <div class="p-3">{{ $rows->links() }}</div>
    </div>
</div>
