<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 max-w-7xl">
    <div class="card lg:col-span-1">
        <div class="card-body space-y-3">
            <div class="relative" x-data="{ open: true }" @click.outside="open = false">
                <label class="label">{{ $isSupplier ? __('Supplier') : __('Customer') }} *</label>
                @if ($partyModel)
                    <div class="flex items-center justify-between gap-2 p-2 rounded-control border border-line bg-page">
                        <div>
                            <div class="text-sm font-medium">{{ $partyModel->name }}</div>
                            <div class="text-xs text-muted">{{ $isSupplier ? __('We owe') : __('Balance') }}: <span class="num">{{ money($balance) }}</span></div>
                        </div>
                        <button type="button" wire:click="$set('party', null)" class="btn btn-ghost btn-sm">{{ __('Change') }}</button>
                    </div>
                @else
                    <input type="search" wire:model.live.debounce.250ms="partySearch" @focus="open = true" class="input" placeholder="{{ __('Search by name, code or phone') }}">
                    @if (count($results))
                        <div x-show="open" class="absolute z-20 mt-1 w-full bg-surface border border-line rounded-card shadow-sm max-h-64 overflow-y-auto">
                            @foreach ($results as $r)
                                <button type="button" wire:click="selectParty({{ $r->id }})" class="block w-full text-start px-3 py-2 text-sm hover:bg-page">{{ $r->name }} <span class="text-xs text-muted num">{{ $r->code }}</span></button>
                            @endforeach
                        </div>
                    @endif
                @endif
                @error('party')<p class="error">{{ $message }}</p>@enderror
            </div>
            <x-field :label="__('Date')" error="date"><input type="date" wire:model="date" class="input"></x-field>
            <x-field :label="__('Amount').' *'" error="amount"><input type="number" step="any" min="0" wire:model.live.debounce.400ms="amount" class="input num text-lg h-11"></x-field>
            <x-field :label="__('Payment method')" error="paymentMethodId">
                <select wire:model.live="paymentMethodId" class="input">@foreach ($methods as $m)<option value="{{ $m->id }}">{{ $m->label }}</option>@endforeach</select>
            </x-field>
            <x-field :label="__('Treasury account')" error="accountId">
                <select wire:model="accountId" class="input">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->label }}</option>@endforeach</select>
            </x-field>
            <x-field :label="__('Reference (cheque, transfer, transaction ID)')"><input type="text" wire:model="reference" class="input num"></x-field>
            <x-field :label="__('Description')"><input type="text" wire:model="description" class="input"></x-field>
            <x-field :label="__('Notes')"><textarea wire:model="notes" rows="2" class="input"></textarea></x-field>
        </div>
    </div>

    <div class="card lg:col-span-2">
        <div class="card-header">
            <h3 class="card-title">{{ __('Allocate to open invoices') }}</h3>
            <button type="button" wire:click="autoAllocate" class="btn btn-secondary btn-sm" @disabled(! $partyModel)>{{ __('Allocate oldest first') }}</button>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th class="text-end">{{ __('Total') }}</th><th class="text-end">{{ __('Due') }}</th><th class="text-end w-40">{{ __('Allocate') }}</th></tr></thead>
                <tbody>
                @forelse ($documents as $d)
                    <tr wire:key="d-{{ $d->id }}">
                        <td class="num">{{ $d->number }}</td><td class="num">{{ $d->date->format('d/m/Y') }}</td>
                        <td class="text-end num">{{ money($d->grand_total) }}</td><td class="text-end num">{{ money($d->balanceDue()) }}</td>
                        <td><input type="number" step="any" min="0" wire:model.live.debounce.400ms="alloc.{{ $d->id }}" class="input num text-end h-8"></td>
                    </tr>
                @empty
                    <x-empty colspan="5" :message="$partyModel ? __('No open invoices. The amount will be recorded as an advance.') : __('Select a party first.')"/>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body text-sm space-y-1 border-t border-line">
            <div class="flex justify-between"><span class="text-muted">{{ __('Allocated') }}</span><span class="num">{{ money($allocated) }}</span></div>
            <div class="flex justify-between"><span class="text-muted">{{ __('Unallocated (advance on account)') }}</span>
                <span class="num {{ (float) $unallocated < 0 ? 'text-danger-text' : '' }}">{{ money($unallocated) }}</span></div>
        </div>
        <div class="flex justify-end gap-2 px-4 py-3 border-t border-line">
            <a href="{{ route('receipts.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
            <button type="button" wire:click="save" wire:confirm="{{ __('Record this receipt?') }}" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Record receipt') }}</button>
        </div>
    </div>
</div>
