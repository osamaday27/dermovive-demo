<div class="space-y-4 max-w-6xl">
    @include('livewire.inventory.tabs', ['active' => ''])

    <div class="card">
        <div class="card-body grid grid-cols-1 md:grid-cols-4 gap-3">
            <x-field :label="__('Date')" error="date"><input type="date" wire:model="date" class="input"></x-field>
            @if ($kind === 'adjustment')
                <x-field :label="__('Reason').' *'" error="reasonId">
                    <select wire:model="reasonId" class="input"><option value="">—</option>
                        @foreach ($reasons as $r)<option value="{{ $r->id }}">{{ $r->label }}</option>@endforeach</select>
                </x-field>
            @endif
            <x-field :label="__('Notes').($kind === 'adjustment' ? ' *' : '')" error="notes" class="{{ $kind === 'adjustment' ? 'md:col-span-2' : 'md:col-span-3' }}">
                <input type="text" wire:model="notes" class="input" placeholder="{{ __('Explain the reason for this change') }}">
            </x-field>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="relative w-96" x-data="{ open: true }" @click.outside="open = false">
                <input type="search" wire:model.live.debounce.250ms="productSearch" @focus="open = true" class="input" placeholder="{{ __('Add product: name, code or barcode') }}">
                @if (count($results))
                    <div x-show="open" class="absolute z-20 mt-1 w-full bg-surface border border-line rounded-card shadow-sm max-h-72 overflow-y-auto">
                        @foreach ($results as $p)
                            <button type="button" wire:click="addProduct({{ $p->id }})" class="block w-full text-start px-3 py-2 text-sm hover:bg-page">
                                <span class="num text-muted">{{ $p->sku }}</span> {{ $p->name }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
            <span class="text-xs text-muted">{{ $kind === 'opening' ? __('Each line creates or extends a batch with its cost and expiry date.') : __('Enter the counted quantity. The difference is posted as a movement.') }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                @if ($kind === 'opening')
                    <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Batch number') }} *</th><th>{{ __('Expiry date') }}</th><th class="text-end">{{ __('Quantity') }} *</th><th class="text-end">{{ __('Unit cost') }} *</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($lines as $i => $l)
                        <tr wire:key="ol-{{ $i }}">
                            <td>{{ $l['product'] }}</td>
                            <td><input type="text" wire:model="lines.{{ $i }}.batch_number" class="input num w-36">@error("lines.$i.batch_number")<p class="error">{{ $message }}</p>@enderror</td>
                            <td><input type="date" wire:model="lines.{{ $i }}.expiry_date" class="input w-40"></td>
                            <td><input type="number" step="any" min="0" wire:model="lines.{{ $i }}.quantity" class="input num w-28 text-end">@error("lines.$i.quantity")<p class="error">{{ $message }}</p>@enderror</td>
                            <td><input type="number" step="any" min="0" wire:model="lines.{{ $i }}.unit_cost" class="input num w-32 text-end"></td>
                            <td><button type="button" wire:click="removeLine({{ $i }})" class="btn btn-ghost btn-sm"><x-icon name="trash" class="w-4 h-4"/></button></td>
                        </tr>
                    @empty <x-empty colspan="6" :message="__('Search and add products above.')"/> @endforelse
                    </tbody>
                @else
                    <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Batch') }}</th><th>{{ __('Expiry') }}</th><th class="text-end">{{ __('Current quantity') }}</th><th class="text-end">{{ __('New quantity') }}</th><th class="text-end">{{ __('Difference') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($lines as $i => $l)
                        @php $diff = (float) ($l['new_qty'] === '' ? 0 : $l['new_qty']) - (float) str_replace(',', '', $l['current']); @endphp
                        <tr wire:key="al-{{ $i }}">
                            <td>{{ $l['product'] }}</td><td class="num">{{ $l['batch_number'] }}</td><td class="num">{{ $l['expiry'] ?? '—' }}</td>
                            <td class="text-end num">{{ $l['current'] }}</td>
                            <td class="text-end"><input type="number" step="any" min="0" wire:model.live.debounce.400ms="lines.{{ $i }}.new_qty" class="input num w-28 text-end ms-auto">@error("lines.$i.new_qty")<p class="error">{{ $message }}</p>@enderror</td>
                            <td class="text-end num font-medium {{ $diff < 0 ? 'text-danger-text' : ($diff > 0 ? 'text-success-text' : 'text-muted') }}">{{ $diff > 0 ? '+' : '' }}{{ qty($diff) }}</td>
                            <td><button type="button" wire:click="removeLine({{ $i }})" class="btn btn-ghost btn-sm"><x-icon name="trash" class="w-4 h-4"/></button></td>
                        </tr>
                    @empty <x-empty colspan="7" :message="__('Search and add products above.')"/> @endforelse
                    </tbody>
                @endif
            </table>
        </div>
        @error('lines')<p class="error px-4 pb-2">{{ $message }}</p>@enderror
        <div class="flex justify-end gap-2 px-4 py-3 border-t border-line">
            <a href="{{ route('inventory.stock') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
            <button type="button" wire:click="save" wire:confirm="{{ __('Post this stock document? It cannot be edited afterwards.') }}" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Post') }}</button>
        </div>
    </div>
</div>
