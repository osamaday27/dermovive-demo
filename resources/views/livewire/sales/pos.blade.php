<div class="grid grid-cols-1 xl:grid-cols-5 gap-4">
    {{-- Left: product catalogue --}}
    <div class="xl:col-span-3 space-y-3">
        <div class="flex flex-wrap gap-2">
            <div class="relative flex-1 min-w-64">
                <x-icon name="barcode" class="w-4 h-4 absolute top-1/2 -translate-y-1/2 start-3 text-muted"/>
                <input type="search" wire:model.live.debounce.250ms="search" wire:keydown.enter="scan" class="input ps-9 h-10" placeholder="{{ __('Scan barcode or search product (Enter to add)') }}" autofocus>
            </div>
            <select wire:model.live="category" class="input w-48 h-10">
                <option value="">{{ __('All categories') }}</option>
                @foreach ($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->label }}</option>@endforeach
            </select>
        </div>

        <div class="card overflow-hidden">
            <table class="table">
                <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Product') }}</th><th class="text-end">{{ __('Price') }}</th><th class="text-end">{{ __('Available') }}</th><th>{{ __('Nearest expiry') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($products as $p)
                    @php $stock = (float) $p->sellable_stock; $exp = $expiries[$p->id] ?? null; @endphp
                    <tr wire:key="pp-{{ $p->id }}" class="{{ $stock <= 0 ? 'opacity-50' : 'cursor-pointer' }}" @if ($stock > 0) wire:click="addProduct({{ $p->id }})" @endif>
                        <td class="num text-xs">{{ $p->sku }}</td>
                        <td>{{ $p->display_name }}</td>
                        <td class="text-end num">{{ money($p->priceFor($customer)) }}</td>
                        <td class="text-end num {{ $stock <= 0 ? 'text-danger-text' : ($stock <= (float) $p->reorder_level ? 'text-warning-text' : '') }}">{{ qty($stock) }}</td>
                        <td class="num text-xs">
                            @if ($exp)
                                @php $d = \Carbon\Carbon::parse($exp); @endphp
                                <span class="{{ $d->lte(today()->addDays((int) setting('expiry_alert_days', 90))) ? 'text-warning-text' : 'text-muted' }}">{{ $d->format('m/Y') }}</span>
                            @else — @endif
                        </td>
                        <td class="text-end">@if ($stock > 0)<span class="btn btn-ghost btn-sm"><x-icon name="plus" class="w-4 h-4"/></span>@endif</td>
                    </tr>
                @empty
                    <x-empty colspan="6"/>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Right: active invoice --}}
    <div class="xl:col-span-2 space-y-3">
        @if ($lastInvoice)
            <div class="alert-success space-y-2">
                <div class="font-medium">{{ __('Invoice :number posted.', ['number' => $lastInvoice->number]) }} — {{ money($lastInvoice->grand_total, true) }}</div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('documents.show', ['invoice', $lastInvoice->id, 'format' => 'a4', 'print' => 1]) }}" target="_blank" class="btn btn-secondary btn-sm"><x-icon name="printer" class="w-4 h-4"/>A4</a>
                    <a href="{{ route('documents.show', ['invoice', $lastInvoice->id, 'format' => 'thermal80', 'print' => 1]) }}" target="_blank" class="btn btn-secondary btn-sm">{{ __('Ticket 80mm') }}</a>
                    <a href="{{ route('documents.show', ['invoice', $lastInvoice->id, 'format' => 'thermal58', 'print' => 1]) }}" target="_blank" class="btn btn-secondary btn-sm">58mm</a>
                    <a href="{{ route('documents.show', ['invoice', $lastInvoice->id, 'format' => 'delivery', 'print' => 1]) }}" target="_blank" class="btn btn-secondary btn-sm">{{ __('Delivery note') }}</a>
                    <a href="{{ route('documents.show', ['invoice', $lastInvoice->id, 'pdf' => 1, 'download' => 1]) }}" class="btn btn-secondary btn-sm">PDF</a>
                    <a href="{{ route('invoices.show', $lastInvoice) }}" class="btn btn-secondary btn-sm">{{ __('Open') }}</a>
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-body space-y-3">
                <div class="relative" x-data="{ open: true }" @click.outside="open = false">
                    <label class="label">{{ __('Customer') }} *</label>
                    @if ($customer)
                        <div class="flex items-center justify-between gap-2 p-2 rounded-control border border-line bg-page">
                            <div>
                                <div class="text-sm font-medium">{{ $customer->name }} <span class="text-xs text-muted num">{{ $customer->code }}</span></div>
                                <div class="text-xs text-muted">{{ __('Balance') }}: <span class="num {{ (float) $customerBalance > 0 ? 'text-warning-text' : '' }}">{{ money($customerBalance) }}</span>
                                    @if ((float) $customer->credit_limit > 0) · {{ __('Limit') }}: <span class="num">{{ money($customer->credit_limit) }}</span>@endif</div>
                            </div>
                            <button type="button" wire:click="$set('customerId', null)" class="btn btn-ghost btn-sm">{{ __('Change') }}</button>
                        </div>
                    @else
                        <input type="search" wire:model.live.debounce.250ms="customerSearch" @focus="open = true" class="input" placeholder="{{ __('Search customer by name, code or phone') }}">
                        @if (count($customers))
                            <div x-show="open" class="absolute z-20 mt-1 w-full bg-surface border border-line rounded-card shadow-sm max-h-64 overflow-y-auto">
                                @foreach ($customers as $c)
                                    <button type="button" wire:click="selectCustomer({{ $c->id }})" class="block w-full text-start px-3 py-2 text-sm hover:bg-page">
                                        {{ $c->name }} <span class="text-xs text-muted num">{{ $c->code }} {{ $c->phone }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    @endif
                    @error('customerId')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-field :label="__('Date')" error="date"><input type="date" wire:model="date" class="input"></x-field>
                    <x-field :label="__('Order number')"><input type="text" wire:model="orderReference" class="input num" placeholder="{{ __('Optional') }}"></x-field>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>{{ __('Item') }}</th><th class="text-end w-20">{{ __('Qty') }}</th><th class="text-end w-28">{{ __('Unit price') }}</th><th class="text-end w-24">{{ __('Discount') }}</th><th class="text-end">{{ __('Total') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($cart as $i => $l)
                        @php $line = $totals['lines'][$i] ?? null; $over = (float) $l['quantity'] > (float) $l['available']; @endphp
                        <tr wire:key="cart-{{ $i }}-{{ $l['product_id'] }}">
                            <td>
                                <div class="text-sm">{{ $l['name'] }}</div>
                                <div class="text-xs text-muted num">{{ $l['sku'] }} · {{ __('VAT') }} {{ rtrim(rtrim($l['vat_rate'], '0'), '.') }}% · <span class="{{ $over ? 'text-danger-text font-medium' : '' }}">{{ __('Stock') }} {{ qty($l['available']) }}</span></div>
                            </td>
                            <td><input type="number" step="any" min="0" wire:model.live.debounce.400ms="cart.{{ $i }}.quantity" class="input num text-end h-8 px-2 {{ $over ? 'input-error' : '' }}"></td>
                            <td><input type="number" step="any" min="0" wire:model.live.debounce.400ms="cart.{{ $i }}.unit_price" class="input num text-end h-8 px-2" @disabled(! $canEditPrice)></td>
                            <td><input type="number" step="any" min="0" wire:model.live.debounce.400ms="cart.{{ $i }}.discount_amount" class="input num text-end h-8 px-2"></td>
                            <td class="text-end num">{{ $line ? money($line['line_total']) : '—' }}</td>
                            <td><button type="button" wire:click="removeLine({{ $i }})" class="btn btn-ghost btn-sm" aria-label="{{ __('Remove') }}"><x-icon name="trash" class="w-4 h-4"/></button></td>
                        </tr>
                    @empty
                        <x-empty colspan="6" :message="__('Click a product or scan a barcode to add it.')"/>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @error('cart')<p class="error px-3 pb-2">{{ $message }}</p>@enderror
        </div>

        <div class="card">
            <div class="card-body space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-muted">{{ __('Subtotal') }}</span><span class="num">{{ money($totals['subtotal'] ?? 0) }}</span></div>
                <div class="flex justify-between"><span class="text-muted">{{ __('Line discounts') }}</span><span class="num">{{ money($totals['line_discount_total'] ?? 0) }}</span></div>
                <div class="flex justify-between items-center gap-2"><span class="text-muted">{{ __('Invoice discount') }}</span>
                    <input type="number" step="any" min="0" wire:model.live.debounce.400ms="invoiceDiscount" class="input num text-end h-8 w-32"></div>
                <div class="flex justify-between"><span class="text-muted">{{ __('Total HT') }}</span><span class="num">{{ money($totals['taxable_total'] ?? 0) }}</span></div>
                <div class="flex justify-between"><span class="text-muted">{{ __('VAT') }}</span><span class="num">{{ money($totals['vat_total'] ?? 0) }}</span></div>
                <div class="flex justify-between text-lg font-semibold border-t border-line pt-2"><span>{{ __('Total TTC') }}</span><span class="num">{{ money($totals['grand_total'] ?? 0, true) }}</span></div>
                @if ($cart && ! $totals)<p class="error">{{ __('Check quantities, prices and discounts.') }}</p>@endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('Payment') }}</h3>
                <div class="flex gap-2">
                    <button type="button" wire:click="payFull" class="btn btn-secondary btn-sm">{{ __('Paid in full') }}</button>
                    <button type="button" wire:click="addPayment" class="btn btn-ghost btn-sm"><x-icon name="plus" class="w-4 h-4"/>{{ __('Split') }}</button>
                </div>
            </div>
            <div class="card-body space-y-2">
                @foreach ($payments as $i => $p)
                    <div class="grid grid-cols-12 gap-2" wire:key="pay-{{ $i }}">
                        <select wire:model="payments.{{ $i }}.payment_method_id" class="input col-span-5 h-9">
                            @foreach ($methods as $m)<option value="{{ $m->id }}">{{ $m->label }}</option>@endforeach
                        </select>
                        <input type="number" step="any" min="0" wire:model.live.debounce.400ms="payments.{{ $i }}.amount" class="input num text-end col-span-3">
                        <input type="text" wire:model="payments.{{ $i }}.reference" class="input col-span-3" placeholder="{{ __('Ref.') }}">
                        <button type="button" wire:click="removePayment({{ $i }})" class="btn btn-ghost btn-sm col-span-1"><x-icon name="x" class="w-4 h-4"/></button>
                    </div>
                @endforeach
                <div class="flex justify-between text-sm pt-1"><span class="text-muted">{{ __('Paid') }}</span><span class="num">{{ money($paid) }}</span></div>
                <div class="flex justify-between text-sm font-semibold"><span>{{ __('Remaining (on account)') }}</span>
                    <span class="num {{ (float) $remaining < 0 ? 'text-danger-text' : ((float) $remaining > 0 ? 'text-warning-text' : 'text-success-text') }}">{{ money($remaining) }}</span></div>
                <x-field :label="__('Notes')"><input type="text" wire:model="notes" class="input"></x-field>
            </div>
            <div class="flex gap-2 px-4 py-3 border-t border-line">
                <button type="button" wire:click="newSale" wire:confirm="{{ __('Clear the current sale?') }}" class="btn btn-ghost">{{ __('Clear') }}</button>
                <button type="button" wire:click="saveDraft" class="btn btn-secondary ms-auto" wire:loading.attr="disabled">{{ __('Save draft') }}</button>
                <button type="button" wire:click="checkout" class="btn btn-primary h-10 px-5" wire:loading.attr="disabled" wire:target="checkout" @disabled(! $cart)>
                    <span wire:loading.remove wire:target="checkout">{{ __('Complete sale') }}</span>
                    <span wire:loading wire:target="checkout">{{ __('Posting...') }}</span>
                </button>
            </div>
        </div>
    </div>
</div>
