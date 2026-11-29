<div class="space-y-4 max-w-6xl">
    <div class="card">
        <div class="card-body grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="relative md:col-span-2" x-data="{ open: true }" @click.outside="open = false">
                <label class="label">{{ __('Original invoice') }} *</label>
                @if ($inv)
                    <div class="flex items-center justify-between p-2 rounded-control border border-line bg-page">
                        <span class="text-sm"><span class="num font-medium">{{ $inv->number }}</span> — {{ $inv->customer?->name }} · {{ $inv->date->format('d/m/Y') }} · <span class="num">{{ money($inv->grand_total) }}</span></span>
                        <button type="button" wire:click="$set('invoice', null)" class="btn btn-ghost btn-sm">{{ __('Change') }}</button>
                    </div>
                @else
                    <input type="search" wire:model.live.debounce.250ms="invoiceSearch" @focus="open = true" class="input" placeholder="{{ __('Invoice number or customer') }}">
                    @if (count($results))
                        <div x-show="open" class="absolute z-20 mt-1 w-full bg-surface border border-line rounded-card shadow-sm max-h-64 overflow-y-auto">
                            @foreach ($results as $r)<button type="button" wire:click="loadInvoice({{ $r->id }})" class="block w-full text-start px-3 py-2 text-sm hover:bg-page"><span class="num">{{ $r->number }}</span> — {{ $r->customer?->name }} <span class="text-muted num">{{ $r->date->format('d/m/Y') }}</span></button>@endforeach
                        </div>
                    @endif
                @endif
                @error('invoice')<p class="error">{{ $message }}</p>@enderror
            </div>
            <x-field :label="__('Date')" error="date"><input type="date" wire:model="date" class="input"></x-field>
            <x-field :label="__('Reason').' *'" error="reasonId"><select wire:model="reasonId" class="input"><option value="">—</option>@foreach ($reasons as $r)<option value="{{ $r->id }}">{{ $r->label }}</option>@endforeach</select></x-field>
        </div>
    </div>

    @if ($inv)
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('Returned items') }}</h3><button type="button" wire:click="returnAll" class="btn btn-secondary btn-sm">{{ __('Return everything') }}</button></div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>{{ __('Product') }}</th><th class="text-end">{{ __('Sold') }}</th><th class="text-end">{{ __('Already returned') }}</th><th class="text-end">{{ __('Returnable') }}</th>
                        <th class="text-end">{{ __('Unit price HT') }}</th><th class="text-end w-28">{{ __('Return qty') }}</th><th>{{ __('Condition') }}</th></tr></thead>
                    <tbody>
                    @foreach ($inv->items as $item)
                        <tr wire:key="sri-{{ $item->id }}">
                            <td>{{ $item->product?->sku }} — {{ $item->description }}</td>
                            <td class="text-end num">{{ qty($item->quantity) }}</td>
                            <td class="text-end num">{{ qty($item->returned_qty) }}</td>
                            <td class="text-end num font-medium">{{ qty($item->returnableQty()) }}</td>
                            <td class="text-end num">{{ money($item->unit_price) }}</td>
                            <td><input type="number" step="any" min="0" max="{{ (float) $item->returnableQty() }}" wire:model.live.debounce.400ms="lines.{{ $item->id }}.quantity" class="input num text-end h-8" @disabled((float) $item->returnableQty() <= 0)></td>
                            <td><select wire:model="lines.{{ $item->id }}.condition" class="input h-8">
                                <option value="resaleable">{{ __('Resaleable (restock)') }}</option>
                                <option value="damaged">{{ __('Damaged / expired (write off)') }}</option></select></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <div class="card-body grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <div><div class="label">{{ __('Return value (TTC, estimate)') }}</div><div class="text-lg font-semibold num">{{ money($estimate, true) }}</div></div>
                <x-field :label="__('Refund paid now')" error="refundAmount" :hint="__('0 = credit stays on the customer account')"><input type="number" step="any" min="0" wire:model="refundAmount" class="input num"></x-field>
                <x-field :label="__('Refund from account')" error="refundAccountId"><select wire:model="refundAccountId" class="input">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->label }}</option>@endforeach</select></x-field>
                <x-field :label="__('Notes')"><input type="text" wire:model="notes" class="input"></x-field>
            </div>
            <div class="flex justify-end gap-2 px-4 py-3 border-t border-line">
                <a href="{{ route('returns.sales') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="button" wire:click="save" wire:confirm="{{ __('Post this return?') }}" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Post return') }}</button>
            </div>
        </div>
    @endif
</div>
