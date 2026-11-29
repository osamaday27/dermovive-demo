<div class="space-y-4">
    @include($kind === 'sales' ? 'livewire.sales.tabs' : 'livewire.purchases.tabs', ['active' => 'returns'])
    @if (request('print'))
        <div class="alert-success flex items-center gap-2">{{ __('Return posted.') }}
            <a href="{{ route('documents.show', [$kind === 'sales' ? 'sales-return' : 'purchase-return', (int) request('print'), 'print' => 1]) }}" target="_blank" class="btn btn-secondary btn-sm">{{ __('Print credit note') }}</a></div>
    @endif
    <div class="flex flex-wrap items-center gap-2">
        <input type="search" wire:model.live.debounce.300ms="search" class="input w-64" placeholder="{{ __('Return number, invoice or party') }}">
        <a href="{{ $kind === 'sales' ? route('returns.sales.create') : route('returns.purchases.create') }}" class="btn btn-primary ms-auto"><x-icon name="plus" class="w-4 h-4"/>{{ $kind === 'sales' ? __('New sales return') : __('New purchase return') }}</a>
    </div>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ $kind === 'sales' ? __('Customer') : __('Supplier') }}</th><th>{{ __('Original document') }}</th>
                <th>{{ __('Reason') }}</th><th class="text-end">{{ __('Total TTC') }}</th><th class="text-end">{{ __('Refund') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($returns as $r)
                <tr>
                    <td class="num">{{ $r->number }}</td><td class="num">{{ $r->date->format('d/m/Y') }}</td>
                    <td>{{ $kind === 'sales' ? $r->customer?->name : $r->supplier?->name }}</td>
                    <td class="num">
                        @if ($kind === 'sales')<a href="{{ route('invoices.show', $r->invoice_id) }}" class="text-primary">{{ $r->invoice?->number }}</a>
                        @else<a href="{{ route('purchases.show', $r->purchase_invoice_id) }}" class="text-primary">{{ $r->purchaseInvoice?->number }}</a>@endif
                    </td>
                    <td>{{ $r->reason?->label }}</td>
                    <td class="text-end num">{{ money($r->total) }}</td><td class="text-end num">{{ money($r->refund_amount) }}</td>
                    <td class="text-end"><a href="{{ route('documents.show', [$kind === 'sales' ? 'sales-return' : 'purchase-return', $r->id, 'print' => 1]) }}" target="_blank" class="btn btn-ghost btn-sm"><x-icon name="printer" class="w-4 h-4"/></a></td>
                </tr>
            @empty <x-empty colspan="8"/> @endforelse
            </tbody>
        </table>
    </div>
    {{ $returns->links() }}
</div>
