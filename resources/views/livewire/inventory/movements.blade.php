<div class="space-y-4">
    @include('livewire.inventory.tabs', ['active' => 'movements'])
    <div class="flex flex-wrap items-center gap-2">
        <input type="search" wire:model.live.debounce.300ms="search" class="input w-64" placeholder="{{ __('Product or reference') }}">
        <select wire:model.live="type" class="input w-52">
            <option value="">{{ __('All types') }}</option>
            @foreach ($types as $t)<option value="{{ $t }}">{{ __('labels.movement.'.$t) }}</option>@endforeach
        </select>
        <input type="date" wire:model.live="from" class="input w-auto"><input type="date" wire:model.live="to" class="input w-auto">
        <a href="{{ route('export', ['movements', 'from' => $from, 'to' => $to]) }}" class="btn btn-secondary ms-auto"><x-icon name="download" class="w-4 h-4"/>{{ __('Export') }}</a>
    </div>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Reference') }}</th><th>{{ __('Product') }}</th><th>{{ __('Batch') }}</th>
                <th class="text-end">{{ __('Quantity') }}</th><th class="text-end">{{ __('Unit cost') }}</th><th>{{ __('User') }}</th><th>{{ __('Notes') }}</th></tr></thead>
            <tbody>
            @forelse ($movements as $m)
                <tr>
                    <td class="num">{{ $m->date->format('d/m/Y') }}</td>
                    <td><span class="{{ (float) $m->quantity >= 0 ? 'badge-success' : 'badge-warning' }}">{{ __('labels.movement.'.$m->type) }}</span></td>
                    <td class="num">{{ $m->reference }}</td>
                    <td>{{ $m->product?->name }} <span class="text-xs text-muted num">{{ $m->product?->sku }}</span></td>
                    <td class="num">{{ $m->batch?->batch_number }}</td>
                    <td class="text-end num font-medium {{ (float) $m->quantity < 0 ? 'text-danger-text' : 'text-success-text' }}">{{ (float) $m->quantity > 0 ? '+' : '' }}{{ qty($m->quantity) }}</td>
                    <td class="text-end num">{{ money($m->unit_cost) }}</td>
                    <td>{{ $m->user?->name }}</td>
                    <td class="text-xs text-muted">{{ $m->notes }}</td>
                </tr>
            @empty <x-empty colspan="9"/> @endforelse
            </tbody>
        </table>
    </div>
    {{ $movements->links() }}
</div>
