<div class="space-y-4 max-w-6xl">
    <div class="card">
        <div class="card-body grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="relative md:col-span-2" x-data="{ open: true }" @click.outside="open = false">
                <label class="label">{{ __('Original purchase') }} *</label>
                @if ($p)
                    <div class="flex items-center justify-between p-2 rounded-control border border-line bg-page">
                        <span class="text-sm"><span class="num font-medium">{{ $p->number }}</span> — {{ $p->supplier?->name }} · <span class="num">{{ money($p->grand_total) }}</span></span>
                        <button type="button" wire:click="$set('purchase', null)" class="btn btn-ghost btn-sm">{{ __('Change') }}</button>
                    </div>
                @else
                    <input type="search" wire:model.live.debounce.250ms="purchaseSearch" @focus="open = true" class="input" placeholder="{{ __('Purchase number, supplier invoice or supplier') }}">
                    @if (count($results))
                        <div x-show="open" class="absolute z-20 mt-1 w-full bg-surface border border-line rounded-card shadow-sm max-h-64 overflow-y-auto">
                            @foreach ($results as $r)<button type="button" wire:click="loadPurchase({{ $r->id }})" class="block w-full text-start px-3 py-2 text-sm hover:bg-page"><span class="num">{{ $r->number }}</span> — {{ $r->supplier?->name }}</button>@endforeach
                        </div>
                    @endif
                @endif
                @error('purchase')<p class="error">{{ $message }}</p>@enderror
            </div>
            <x-field :label="__('Date')" error="date"><input type="date" wire:model="date" class="input"></x-field>
            <x-field :label="__('Reason').' *'" error="reasonId"><select wire:model="reasonId" class="input"><option value="">—</option>@foreach ($reasons as $r)<option value="{{ $r->id }}">{{ $r->label }}</option>@endforeach</select></x-field>
        </div>
    </div>
    @if ($p)
        <div class="card overflow-x-auto">
            <table class="table">
                <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Batch') }}</th><th class="text-end">{{ __('Purchased') }}</th><th class="text-end">{{ __('Already returned') }}</th><th class="text-end">{{ __('In stock (batch)') }}</th><th class="text-end">{{ __('Unit cost HT') }}</th><th class="text-end w-28">{{ __('Return qty') }}</th></tr></thead>
                <tbody>
                @foreach ($p->items as $item)
                    <tr wire:key="pri-{{ $item->id }}">
                        <td>{{ $item->product?->sku }} — {{ $item->product?->name }}</td><td class="num">{{ $item->batch_number }}</td>
                        <td class="text-end num">{{ qty($item->quantity) }}</td><td class="text-end num">{{ qty($item->returned_qty) }}</td>
                        <td class="text-end num">{{ qty($item->batch?->qty_on_hand ?? 0) }}</td><td class="text-end num">{{ money($item->unit_cost) }}</td>
                        <td><input type="number" step="any" min="0" wire:model="lines.{{ $item->id }}" class="input num text-end h-8"></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card">
            <div class="card-body grid grid-cols-1 md:grid-cols-3 gap-3">
                <x-field :label="__('Refund received now')" error="refundAmount" :hint="__('0 = reduce the amount we owe the supplier')"><input type="number" step="any" min="0" wire:model="refundAmount" class="input num"></x-field>
                <x-field :label="__('Into account')"><select wire:model="refundAccountId" class="input">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->label }}</option>@endforeach</select></x-field>
                <x-field :label="__('Notes')"><input type="text" wire:model="notes" class="input"></x-field>
            </div>
            <div class="flex justify-end gap-2 px-4 py-3 border-t border-line">
                <a href="{{ route('returns.purchases') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="button" wire:click="save" wire:confirm="{{ __('Post this return?') }}" class="btn btn-primary">{{ __('Post return') }}</button>
            </div>
        </div>
    @endif
</div>
