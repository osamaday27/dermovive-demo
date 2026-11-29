<div class="space-y-4">
    <div class="card">
        <div class="card-body grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="relative md:col-span-2" x-data="{ open: true }" @click.outside="open = false">
                <label class="label">{{ __('Supplier') }} *</label>
                @if ($supplier)
                    <div class="flex items-center justify-between p-2 rounded-control border border-line bg-page">
                        <span class="text-sm font-medium">{{ $supplier->name }} <span class="text-xs text-muted num">{{ $supplier->code }}</span></span>
                        <button type="button" wire:click="$set('supplierId', null)" class="btn btn-ghost btn-sm">{{ __('Change') }}</button>
                    </div>
                @else
                    <input type="search" wire:model.live.debounce.250ms="supplierSearch" @focus="open = true" class="input" placeholder="{{ __('Search supplier') }}">
                    @if (count($suppliers))
                        <div x-show="open" class="absolute z-20 mt-1 w-full bg-surface border border-line rounded-card shadow-sm">
                            @foreach ($suppliers as $s)<button type="button" wire:click="selectSupplier({{ $s->id }})" class="block w-full text-start px-3 py-2 text-sm hover:bg-page">{{ $s->name }} <span class="text-xs text-muted num">{{ $s->code }}</span></button>@endforeach
                        </div>
                    @endif
                @endif
                @error('supplierId')<p class="error">{{ $message }}</p>@enderror
            </div>
            <x-field :label="__('Date')" error="date"><input type="date" wire:model="date" class="input"></x-field>
            <x-field :label="__('Supplier invoice number')"><input type="text" wire:model="supplierInvoiceNumber" class="input num"></x-field>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="relative w-96" x-data="{ open: true }" @click.outside="open = false">
                <input type="search" wire:model.live.debounce.250ms="productSearch" @focus="open = true" class="input" placeholder="{{ __('Add product: name, code or barcode') }}">
                @if (count($products))
                    <div x-show="open" class="absolute z-20 mt-1 w-full bg-surface border border-line rounded-card shadow-sm max-h-72 overflow-y-auto">
                        @foreach ($products as $p)<button type="button" wire:click="addProduct({{ $p->id }})" class="block w-full text-start px-3 py-2 text-sm hover:bg-page"><span class="num text-muted">{{ $p->sku }}</span> {{ $p->name }}</button>@endforeach
                    </div>
                @endif
            </div>
            <span class="text-xs text-muted">{{ __('Enter the batch number and expiry date printed on the packaging.') }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Batch number') }}</th><th>{{ __('Expiry date') }}</th><th class="text-end">{{ __('Qty') }}</th>
                    <th class="text-end">{{ __('Unit cost HT') }}</th><th class="text-end">{{ __('Discount') }}</th><th class="text-end">{{ __('VAT %') }}</th><th class="text-end">{{ __('Total HT') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($items as $i => $it)
                    <tr wire:key="pi-{{ $i }}">
                        <td class="text-sm">{{ $it['label'] }}</td>
                        <td><input type="text" wire:model="items.{{ $i }}.batch_number" class="input num h-8 w-32" placeholder="{{ __('Auto') }}"></td>
                        <td><input type="date" wire:model="items.{{ $i }}.expiry_date" class="input h-8 w-36"></td>
                        <td><input type="number" step="any" min="0" wire:model.live.debounce.400ms="items.{{ $i }}.quantity" class="input num text-end h-8 w-24">@error("items.$i.quantity")<p class="error">{{ $message }}</p>@enderror</td>
                        <td><input type="number" step="any" min="0" wire:model.live.debounce.400ms="items.{{ $i }}.unit_cost" class="input num text-end h-8 w-28"></td>
                        <td><input type="number" step="any" min="0" wire:model.live.debounce.400ms="items.{{ $i }}.discount_amount" class="input num text-end h-8 w-24"></td>
                        <td><input type="number" step="any" min="0" wire:model.live.debounce.400ms="items.{{ $i }}.vat_rate" class="input num text-end h-8 w-20"></td>
                        <td class="text-end num">{{ isset($totals['lines'][$i]) ? money($totals['lines'][$i]['line_subtotal']) : '—' }}</td>
                        <td><button type="button" wire:click="removeItem({{ $i }})" class="btn btn-ghost btn-sm"><x-icon name="trash" class="w-4 h-4"/></button></td>
                    </tr>
                @empty <x-empty colspan="9" :message="__('Search and add products above.')"/> @endforelse
                </tbody>
            </table>
        </div>
        @error('items')<p class="error px-4 pb-2">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('Payment now (optional)') }}</h3></div>
            <div class="card-body grid grid-cols-2 gap-3">
                <x-field :label="__('Amount paid')" error="payAmount"><input type="number" step="any" min="0" wire:model="payAmount" class="input num"></x-field>
                <x-field :label="__('Payment method')"><select wire:model.live="paymentMethodId" class="input">@foreach ($methods as $m)<option value="{{ $m->id }}">{{ $m->label }}</option>@endforeach</select></x-field>
                <x-field :label="__('Treasury account')"><select wire:model="accountId" class="input">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->label }}</option>@endforeach</select></x-field>
                <x-field :label="__('Reference')"><input type="text" wire:model="payReference" class="input num"></x-field>
                <x-field :label="__('Notes')" class="col-span-2"><textarea wire:model="notes" rows="2" class="input"></textarea></x-field>
            </div>
        </div>
        <div class="card">
            <div class="card-body text-sm space-y-2">
                <div class="flex justify-between"><span class="text-muted">{{ __('Subtotal') }}</span><span class="num">{{ money($totals['subtotal'] ?? 0) }}</span></div>
                <div class="flex justify-between items-center"><span class="text-muted">{{ __('Invoice discount') }}</span><input type="number" step="any" min="0" wire:model.live.debounce.400ms="discount" class="input num text-end h-8 w-32"></div>
                <div class="flex justify-between"><span class="text-muted">{{ __('Total HT') }}</span><span class="num">{{ money($totals['taxable_total'] ?? 0) }}</span></div>
                <div class="flex justify-between"><span class="text-muted">{{ __('VAT') }}</span><span class="num">{{ money($totals['vat_total'] ?? 0) }}</span></div>
                <div class="flex justify-between text-lg font-semibold border-t border-line pt-2"><span>{{ __('Total TTC') }}</span><span class="num">{{ money($totals['grand_total'] ?? 0, true) }}</span></div>
            </div>
            <div class="flex justify-end gap-2 px-4 py-3 border-t border-line">
                <a href="{{ route('purchases.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="button" wire:click="saveDraft" class="btn btn-secondary">{{ __('Save draft') }}</button>
                <button type="button" wire:click="post" wire:confirm="{{ __('Post this purchase? Stock and the supplier account will be updated.') }}" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Post purchase') }}</button>
            </div>
        </div>
    </div>
</div>
