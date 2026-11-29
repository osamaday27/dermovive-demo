<div class="space-y-4">
    @include('livewire.purchases.tabs', ['active' => 'purchases'])
    <div class="flex flex-wrap items-center gap-2">
        <input type="search" wire:model.live.debounce.300ms="search" class="input w-60" placeholder="{{ __('Number, supplier invoice, supplier') }}">
        <select wire:model.live="status" class="input w-40">
            <option value="">{{ __('All statuses') }}</option>
            @foreach (['draft', 'unpaid', 'partial', 'paid'] as $st)<option value="{{ $st }}">{{ __('labels.status.'.$st) }}</option>@endforeach
        </select>
        <input type="date" wire:model.live="from" class="input w-auto"><input type="date" wire:model.live="to" class="input w-auto">
        @can('purchases.manage')<a href="{{ route('purchases.create') }}" class="btn btn-primary ms-auto"><x-icon name="plus" class="w-4 h-4"/>{{ __('New purchase invoice') }}</a>@endcan
    </div>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Supplier invoice') }}</th><th>{{ __('Date') }}</th><th>{{ __('Supplier') }}</th>
                <th class="text-end">{{ __('Total TTC') }}</th><th class="text-end">{{ __('Paid') }}</th><th class="text-end">{{ __('Remaining') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($purchases as $p)
                <tr wire:key="pu-{{ $p->id }}">
                    <td><a href="{{ $p->status === 'draft' ? route('purchases.edit', $p) : route('purchases.show', $p) }}" class="text-primary num">{{ $p->number ?? __('Draft').' #'.$p->id }}</a></td>
                    <td class="num">{{ $p->supplier_invoice_number }}</td>
                    <td class="num">{{ $p->date->format('d/m/Y') }}</td>
                    <td>{{ $p->supplier?->name }}</td>
                    <td class="text-end num">{{ money($p->grand_total) }}</td>
                    <td class="text-end num">{{ money($p->paid_total) }}</td>
                    <td class="text-end num">{{ $p->status === 'posted' ? money($p->balanceDue()) : '—' }}</td>
                    <td>@php $st = $p->status === 'posted' ? $p->payment_status : $p->status; @endphp<span class="{{ status_badge($st) }}">{{ __('labels.status.'.$st) }}</span>
                        @if ($p->return_status !== 'none')<span class="badge-neutral">{{ __('labels.status.returned_'.$p->return_status) }}</span>@endif</td>
                    <td class="text-end whitespace-nowrap">
                        @if ($p->status === 'draft')
                            @can('purchases.manage')<button type="button" wire:click="deleteDraft({{ $p->id }})" wire:confirm="{{ __('Delete this draft?') }}" class="btn btn-ghost btn-sm"><x-icon name="trash" class="w-4 h-4"/></button>@endcan
                        @else
                            <a href="{{ route('documents.show', ['purchase', $p->id, 'print' => 1]) }}" target="_blank" class="btn btn-ghost btn-sm"><x-icon name="printer" class="w-4 h-4"/></a>
                        @endif
                    </td>
                </tr>
            @empty <x-empty colspan="9"/> @endforelse
            </tbody>
        </table>
    </div>
    {{ $purchases->links() }}
</div>
