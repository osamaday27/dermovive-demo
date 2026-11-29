<div class="space-y-4" x-data="{ online: navigator.onLine }" @online.window="online = true" @offline.window="online = false">
    <div class="flex flex-wrap items-center gap-2">
        <h2 class="text-lg font-semibold num">{{ $inv->number ?? __('Draft').' #'.$inv->id }}</h2>
        @if ($inv->status === 'posted')
            <span class="{{ status_badge($inv->payment_status) }}">{{ __('labels.status.'.$inv->payment_status) }}</span>
            @if ($inv->return_status !== 'none')<span class="badge-neutral">{{ __('labels.status.returned_'.$inv->return_status) }}</span>@endif
        @else
            <span class="{{ status_badge($inv->status) }}">{{ __('labels.status.'.$inv->status) }}</span>
        @endif

        <div class="ms-auto flex flex-wrap gap-2">
            @if ($inv->status === 'draft')
                @can('sales.create')
                    <a href="{{ route('pos.edit', $inv) }}" class="btn btn-primary">{{ __('Edit and post') }}</a>
                    <button type="button" wire:click="deleteDraft" wire:confirm="{{ __('Delete this draft?') }}" class="btn btn-secondary">{{ __('Delete draft') }}</button>
                @endcan
            @else
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" class="btn btn-secondary" @click="open = !open"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</button>
                    <div x-show="open" x-cloak class="absolute end-0 mt-1 w-56 bg-surface border border-line rounded-card shadow-sm z-20 py-1">
                        <a href="{{ route('documents.show', ['invoice', $inv->id, 'format' => 'a4', 'print' => 1]) }}" target="_blank" class="block px-3 py-2 text-sm hover:bg-page">{{ __('A4 invoice') }}</a>
                        <a href="{{ route('documents.show', ['invoice', $inv->id, 'format' => 'thermal80', 'print' => 1]) }}" target="_blank" class="block px-3 py-2 text-sm hover:bg-page">{{ __('Thermal ticket 80mm') }}</a>
                        <a href="{{ route('documents.show', ['invoice', $inv->id, 'format' => 'thermal58', 'print' => 1]) }}" target="_blank" class="block px-3 py-2 text-sm hover:bg-page">{{ __('Thermal ticket 58mm') }}</a>
                        <a href="{{ route('documents.show', ['invoice', $inv->id, 'format' => 'delivery', 'print' => 1]) }}" target="_blank" class="block px-3 py-2 text-sm hover:bg-page">{{ __('Delivery note') }}</a>
                        <a href="{{ route('documents.show', ['invoice', $inv->id, 'format' => 'a4']) }}" target="_blank" class="block px-3 py-2 text-sm hover:bg-page">{{ __('Print preview') }}</a>
                    </div>
                </div>
                <a href="{{ route('documents.show', ['invoice', $inv->id, 'pdf' => 1, 'download' => 1]) }}" class="btn btn-secondary"><x-icon name="download" class="w-4 h-4"/>PDF</a>
                <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-secondary" :class="online ? '' : 'opacity-50 pointer-events-none'"><x-icon name="whatsapp" class="w-4 h-4"/>WhatsApp</a>
                @if ($inv->status === 'posted')
                    @can('receipts.create')
                        @if ((float) $inv->balanceDue() > 0)
                            <a href="{{ route('receipts.create', ['type' => 'collection', 'party' => $inv->customer_id, 'invoice' => $inv->id]) }}" class="btn btn-primary">{{ __('Record payment') }}</a>
                        @endif
                    @endcan
                    @can('returns.sales')
                        @if ($inv->return_status !== 'full')
                            <a href="{{ route('returns.sales.create', ['invoice' => $inv->id]) }}" class="btn btn-secondary">{{ __('Return') }}</a>
                        @endif
                    @endcan
                    @can('sales.cancel')
                        <button type="button" wire:click="$set('showCancel', true)" class="btn btn-danger">{{ __('Cancel invoice') }}</button>
                    @endcan
                @endif
            @endif
        </div>
    </div>

    <div x-show="!online" x-cloak class="alert-warning">{{ __('You are offline. Printing and PDF work normally; WhatsApp and public links need internet.') }}</div>
    @if ($inv->status === 'cancelled')
        <div class="alert-danger">{{ __('Cancelled on :date', ['date' => $inv->cancelled_at?->format('d/m/Y H:i')]) }} — {{ $inv->cancel_reason }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="card lg:col-span-2 overflow-x-auto">
            <table class="table">
                <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Designation') }}</th><th>{{ __('Batches') }}</th><th class="text-end">{{ __('Qty') }}</th><th class="text-end">{{ __('Unit price HT') }}</th>
                    <th class="text-end">{{ __('Discount') }}</th><th class="text-end">{{ __('VAT') }}</th><th class="text-end">{{ __('Total HT') }}</th><th class="text-end">{{ __('Returned') }}</th></tr></thead>
                <tbody>
                @foreach ($inv->items as $item)
                    <tr>
                        <td class="num text-xs">{{ $item->product?->sku }}</td>
                        <td>{{ $item->description }}</td>
                        <td class="text-xs num">@foreach ($item->batches as $b)<div>{{ $b->batch?->batch_number }} × {{ qty($b->quantity) }} @if ($b->batch?->expiry_date)<span class="text-muted">({{ $b->batch->expiry_date->format('m/Y') }})</span>@endif</div>@endforeach</td>
                        <td class="text-end num">{{ qty($item->quantity) }}</td>
                        <td class="text-end num">{{ money($item->unit_price) }}</td>
                        <td class="text-end num">{{ money((float) $item->discount_amount + (float) $item->invoice_discount_share) }}</td>
                        <td class="text-end num">{{ rtrim(rtrim($item->vat_rate, '0'), '.') }}%</td>
                        <td class="text-end num">{{ money($item->line_subtotal) }}</td>
                        <td class="text-end num">{{ (float) $item->returned_qty > 0 ? qty($item->returned_qty) : '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="space-y-4">
            <div class="card">
                <dl class="card-body text-sm space-y-2">
                    <div class="flex justify-between"><dt class="text-muted">{{ __('Customer') }}</dt><dd><a href="{{ route('customers.show', $inv->customer_id) }}" class="text-primary">{{ $inv->customer?->name }}</a></dd></div>
                    <div class="flex justify-between"><dt class="text-muted">{{ __('Date') }}</dt><dd class="num">{{ $inv->date->format('d/m/Y') }}</dd></div>
                    @if ($inv->order_reference)<div class="flex justify-between"><dt class="text-muted">{{ __('Order number') }}</dt><dd class="num">{{ $inv->order_reference }}</dd></div>@endif
                    <div class="flex justify-between"><dt class="text-muted">{{ __('Salesperson') }}</dt><dd>{{ $inv->salesperson?->name }}</dd></div>
                    <div class="border-t border-line pt-2 flex justify-between"><dt class="text-muted">{{ __('Subtotal') }}</dt><dd class="num">{{ money($inv->subtotal) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">{{ __('Discounts') }}</dt><dd class="num">{{ money((float) $inv->line_discount_total + (float) $inv->invoice_discount) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">{{ __('Total HT') }}</dt><dd class="num">{{ money($inv->taxable_total) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">{{ __('VAT') }}</dt><dd class="num">{{ money($inv->vat_total) }}</dd></div>
                    <div class="flex justify-between font-semibold text-base"><dt>{{ __('Total TTC') }}</dt><dd class="num">{{ money($inv->grand_total, true) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">{{ __('Paid') }}</dt><dd class="num">{{ money($inv->paid_total) }}</dd></div>
                    @if ((float) $inv->returned_total > 0)<div class="flex justify-between"><dt class="text-muted">{{ __('Returned') }}</dt><dd class="num">{{ money($inv->returned_total) }}</dd></div>@endif
                    <div class="flex justify-between font-semibold"><dt>{{ __('Remaining') }}</dt><dd class="num">{{ money($inv->balanceDue()) }}</dd></div>
                </dl>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('Payments') }}</h3></div>
                <div class="card-body text-sm space-y-2">
                    @forelse ($inv->allocations as $a)
                        <div class="flex justify-between gap-2">
                            <a href="{{ route('documents.show', ['receipt', $a->receipt_id]) }}" target="_blank" class="text-primary num">{{ $a->receipt?->number }}</a>
                            <span class="text-muted">{{ $a->receipt?->date->format('d/m/Y') }} · {{ $a->receipt?->paymentMethod?->label }}</span>
                            <span class="num {{ $a->receipt?->status === 'reversed' ? 'line-through text-muted' : '' }}">{{ money($a->amount) }}</span>
                        </div>
                    @empty
                        <p class="text-muted">{{ __('No payments yet.') }}</p>
                    @endforelse
                </div>
            </div>

            @if ($inv->status === 'posted')
                <div class="card">
                    <div class="card-header"><h3 class="card-title">{{ __('Electronic sharing') }}</h3></div>
                    <div class="card-body text-sm space-y-2">
                        @if (! $publicConfigured)
                            <p class="text-muted">{{ __('Public links are disabled: this installation is local only. Set PUBLIC_SHARE_URL once the app is reachable from the internet (domain or secure tunnel). Use PDF or WhatsApp text meanwhile.') }}</p>
                        @elseif ($publicUrl)
                            <input type="text" readonly value="{{ $publicUrl }}" class="input num text-xs" dir="ltr" onclick="this.select()">
                            <div class="text-xs text-muted">{{ $inv->public_token_expires_at ? __('Expires on :date', ['date' => $inv->public_token_expires_at->format('d/m/Y')]) : '' }}</div>
                            <button type="button" wire:click="revokePublicLink" class="btn btn-secondary btn-sm">{{ __('Revoke link') }}</button>
                        @else
                            <button type="button" wire:click="createPublicLink" class="btn btn-secondary btn-sm">{{ __('Create share link') }}</button>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    <x-modal show="showCancel" :title="__('Cancel invoice')">
        <div class="space-y-3 text-sm">
            <div class="alert-warning">{{ __('Cancelling restocks all items, credits the customer and reverses the payments taken at the point of sale. This cannot be undone.') }}</div>
            <x-field :label="__('Reason').' *'" error="cancelReason"><textarea wire:model="cancelReason" rows="3" class="input"></textarea></x-field>
        </div>
        <x-slot:footer>
            <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Close') }}</button>
            <button type="button" wire:click="cancel" class="btn btn-danger" wire:loading.attr="disabled">{{ __('Cancel invoice') }}</button>
        </x-slot:footer>
    </x-modal>
</div>
