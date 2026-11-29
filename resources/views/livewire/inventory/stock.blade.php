<div class="space-y-4">
    @include('livewire.inventory.tabs', ['active' => 'stock'])

    <div class="flex flex-wrap items-center gap-2">
        <input type="search" wire:model.live.debounce.300ms="search" class="input w-72" placeholder="{{ __('Product, code, barcode or batch') }}">
        <div class="flex rounded-control border border-line bg-surface overflow-hidden">
            @foreach (['all' => __('All batches'), 'expiring' => __('Expiring'), 'expired' => __('Expired'), 'low' => __('Low stock'), 'out' => __('Out of stock')] as $key => $label)
                <button type="button" wire:click="$set('filter', '{{ $key }}')" class="px-3 h-9 text-sm border-e border-line last:border-0 {{ $filter === $key ? 'bg-primary-soft text-primary font-medium' : 'text-muted hover:bg-page' }}">{{ $label }}</button>
            @endforeach
        </div>
        <select wire:model.live="view" class="input w-40">
            <option value="batches">{{ __('By batch') }}</option>
            <option value="products">{{ __('By product') }}</option>
        </select>
        <div class="ms-auto flex items-center gap-3">
            <span class="text-sm text-muted">{{ __('Inventory value (cost)') }}: <strong class="num text-ink">{{ money($totalValue) }}</strong></span>
            <a href="{{ route('export', 'stock') }}" class="btn btn-secondary"><x-icon name="download" class="w-4 h-4"/>{{ __('Export') }}</a>
        </div>
    </div>

    <div class="card overflow-x-auto">
        <table class="table">
            @if ($mode === 'products')
                <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Product') }}</th><th class="text-end">{{ __('Stock') }}</th><th class="text-end">{{ __('Minimum') }}</th><th class="text-end">{{ __('Reorder level') }}</th><th class="text-end">{{ __('Value (cost)') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @forelse ($rows as $r)
                    @php $q = (float) $r->qty; $lvl = max((float) $r->reorder_level, (float) $r->min_stock); @endphp
                    <tr>
                        <td class="num">{{ $r->sku }}</td><td>{{ $r->name }}</td>
                        <td class="text-end num font-medium">{{ qty($r->qty) }}</td><td class="text-end num">{{ qty($r->min_stock) }}</td>
                        <td class="text-end num">{{ qty($r->reorder_level) }}</td><td class="text-end num">{{ money($r->value) }}</td>
                        <td>
                            @if ($q <= 0)<span class="badge-danger">{{ __('Out of stock') }}</span>
                            @elseif ($q <= $lvl)<span class="badge-warning">{{ __('Low stock') }}</span>
                            @else<span class="badge-success">{{ __('Available') }}</span>@endif
                        </td>
                    </tr>
                @empty <x-empty colspan="7"/> @endforelse
                </tbody>
            @else
                <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Product') }}</th><th>{{ __('Batch') }}</th><th>{{ __('Supplier') }}</th><th>{{ __('Expiry') }}</th>
                    <th class="text-end">{{ __('Quantity') }}</th><th class="text-end">{{ __('Unit cost') }}</th><th class="text-end">{{ __('Value') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($rows as $r)
                    @php
                        $exp = $r->expiry_date ? \Carbon\Carbon::parse($r->expiry_date) : null;
                        $expired = $exp && $exp->lt(today());
                        $soon = $exp && ! $expired && $exp->lte(today()->addDays($days));
                    @endphp
                    <tr>
                        <td class="num">{{ $r->sku }}</td><td>{{ $r->name }}</td><td class="num">{{ $r->batch_number }}</td><td>{{ $r->supplier }}</td>
                        <td class="num">{{ $exp?->format('d/m/Y') ?? '—' }}</td>
                        <td class="text-end num font-medium">{{ qty($r->qty_on_hand) }}</td>
                        <td class="text-end num">{{ money($r->unit_cost) }}</td>
                        <td class="text-end num">{{ money((float) $r->qty_on_hand * (float) $r->unit_cost) }}</td>
                        <td>
                            @if ($expired)<span class="badge-danger">{{ __('Expired') }}</span>
                            @elseif ($soon)<span class="badge-warning">{{ __('Expires soon') }}</span>
                            @else<span class="badge-success">{{ __('Sellable') }}</span>@endif
                        </td>
                        <td class="text-end">
                            @can('inventory.adjust')
                                <a href="{{ route('inventory.adjust', ['kind' => 'adjustment', 'batch' => $r->id]) }}" class="btn btn-ghost btn-sm">{{ __('Adjust') }}</a>
                            @endcan
                        </td>
                    </tr>
                @empty <x-empty colspan="10"/> @endforelse
                </tbody>
            @endif
        </table>
    </div>
    {{ $rows->links() }}
</div>
