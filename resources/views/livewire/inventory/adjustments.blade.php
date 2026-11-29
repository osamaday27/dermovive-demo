<div class="space-y-4">
    @include('livewire.inventory.tabs', ['active' => 'adjustments'])
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Notes') }}</th><th class="text-end">{{ __('Lines') }}</th><th>{{ __('User') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($adjustments as $a)
                <tr class="{{ $openId === $a->id ? 'selected' : '' }}">
                    <td class="num">{{ $a->number }}</td><td class="num">{{ $a->date->format('d/m/Y') }}</td>
                    <td><span class="{{ $a->kind === 'opening' ? 'badge-success' : 'badge-warning' }}">{{ $a->kind === 'opening' ? __('Opening stock / stock in') : __('Stock adjustment') }}</span></td>
                    <td>{{ $a->reason?->label }}</td><td class="text-xs">{{ $a->notes }}</td><td class="text-end num">{{ $a->items_count }}</td><td>{{ $a->user?->name }}</td>
                    <td class="text-end"><button type="button" wire:click="toggle({{ $a->id }})" class="btn btn-ghost btn-sm">{{ __('Details') }}</button></td>
                </tr>
                @if ($detail && $detail->id === $a->id)
                    <tr><td colspan="8" class="bg-page">
                        <table class="table bg-surface">
                            <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Batch') }}</th><th class="text-end">{{ __('Before') }}</th><th class="text-end">{{ __('After') }}</th><th class="text-end">{{ __('Difference') }}</th><th class="text-end">{{ __('Unit cost') }}</th></tr></thead>
                            <tbody>
                            @foreach ($detail->items as $it)
                                <tr><td>{{ $it->product?->sku }} — {{ $it->product?->name }}</td><td class="num">{{ $it->batch_number }}</td>
                                    <td class="text-end num">{{ qty($it->current_qty) }}</td><td class="text-end num">{{ qty($it->new_qty) }}</td>
                                    <td class="text-end num {{ (float) $it->diff_qty < 0 ? 'text-danger-text' : 'text-success-text' }}">{{ qty($it->diff_qty) }}</td>
                                    <td class="text-end num">{{ money($it->unit_cost) }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </td></tr>
                @endif
            @empty <x-empty colspan="8"/> @endforelse
            </tbody>
        </table>
    </div>
    {{ $adjustments->links() }}
</div>
