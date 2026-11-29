<div class="space-y-4">
    @if (request('print'))
        <div class="alert-success flex flex-wrap items-center gap-2">
            <span>{{ __('Receipt recorded. Print it now:') }}</span>
            <a href="{{ route('documents.show', ['receipt', (int) request('print'), 'print' => 1]) }}" target="_blank" class="btn btn-secondary btn-sm">A4</a>
            <a href="{{ route('documents.show', ['receipt', (int) request('print'), 'format' => 'thermal80', 'print' => 1]) }}" target="_blank" class="btn btn-secondary btn-sm">80mm</a>
            <a href="{{ route('documents.show', ['receipt', (int) request('print'), 'pdf' => 1, 'download' => 1]) }}" class="btn btn-secondary btn-sm">PDF</a>
        </div>
    @endif
    <div class="flex flex-wrap items-center gap-2">
        <input type="search" wire:model.live.debounce.300ms="search" class="input w-60" placeholder="{{ __('Number, party, reference, amount') }}">
        <select wire:model.live="type" class="input w-52">
            <option value="">{{ __('All types') }}</option>
            @foreach (['sale_payment', 'collection', 'supplier_payment'] as $t)<option value="{{ $t }}">{{ __('labels.receipt_type.'.$t) }}</option>@endforeach
        </select>
        <input type="date" wire:model.live="from" class="input w-auto"><input type="date" wire:model.live="to" class="input w-auto">
        @can('receipts.create')
            <div class="ms-auto flex gap-2">
                <a href="{{ route('receipts.create', ['type' => 'supplier_payment']) }}" class="btn btn-secondary">{{ __('Pay supplier') }}</a>
                <a href="{{ route('receipts.create', ['type' => 'collection']) }}" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('Customer collection') }}</a>
            </div>
        @endcan
    </div>

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Customer / Supplier') }}</th><th>{{ __('Method') }}</th>
                <th>{{ __('Account') }}</th><th>{{ __('Reference') }}</th><th class="text-end">{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($receipts as $r)
                <tr wire:key="r-{{ $r->id }}">
                    <td class="num">{{ $r->number }}</td>
                    <td class="num">{{ $r->date->format('d/m/Y') }}</td>
                    <td>{{ __('labels.receipt_type.'.$r->type) }}</td>
                    <td>{{ $r->partyName() }}</td>
                    <td>{{ $r->paymentMethod?->label }}</td>
                    <td>{{ $r->account?->label }}</td>
                    <td class="num text-xs">{{ $r->reference }}</td>
                    <td class="text-end num font-medium {{ $r->type === 'supplier_payment' ? 'text-danger-text' : 'text-success-text' }}">{{ money($r->amount) }}</td>
                    <td><span class="{{ status_badge($r->status) }}" title="{{ $r->reverse_reason }}">{{ __('labels.status.'.$r->status) }}</span></td>
                    <td class="text-end whitespace-nowrap">
                        <a href="{{ route('documents.show', ['receipt', $r->id, 'print' => 1]) }}" target="_blank" class="btn btn-ghost btn-sm" title="A4"><x-icon name="printer" class="w-4 h-4"/></a>
                        <a href="{{ route('documents.show', ['receipt', $r->id, 'format' => 'thermal80', 'print' => 1]) }}" target="_blank" class="btn btn-ghost btn-sm">80mm</a>
                        <a href="{{ route('documents.show', ['receipt', $r->id, 'pdf' => 1, 'download' => 1]) }}" class="btn btn-ghost btn-sm">PDF</a>
                        @can('receipts.reverse')
                            @if ($r->status === 'posted')
                                <button type="button" wire:click="askReverse({{ $r->id }})" class="btn btn-ghost btn-sm text-danger-text">{{ __('Reverse') }}</button>
                            @endif
                        @endcan
                    </td>
                </tr>
            @empty <x-empty colspan="10"/> @endforelse
            </tbody>
        </table>
    </div>
    {{ $receipts->links() }}

    <x-modal show="showReverse" :title="__('Reverse receipt')">
        <div class="space-y-3 text-sm">
            <div class="alert-warning">{{ __('The receipt stays in history. A reversal entry is posted to the party account and the treasury, and invoice allocations are released.') }}</div>
            <x-field :label="__('Reason').' *'" error="reverseReason"><textarea wire:model="reverseReason" rows="3" class="input"></textarea></x-field>
        </div>
        <x-slot:footer>
            <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Close') }}</button>
            <button type="button" wire:click="reverse" class="btn btn-danger">{{ __('Reverse') }}</button>
        </x-slot:footer>
    </x-modal>
</div>
