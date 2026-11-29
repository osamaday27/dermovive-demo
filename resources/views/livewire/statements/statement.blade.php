<div class="space-y-4">
    <div class="card">
        <div class="card-body flex flex-wrap items-end gap-3">
            <div class="relative w-80" x-data="{ open: true }" @click.outside="open = false">
                <label class="label">{{ $isCustomer ? __('Customer') : __('Supplier') }}</label>
                @if ($partyModel)
                    <div class="flex items-center justify-between p-2 rounded-control border border-line bg-page h-9">
                        <span class="text-sm truncate">{{ $partyModel->name }} <span class="text-xs text-muted num">{{ $partyModel->code }}</span></span>
                        <button type="button" wire:click="$set('party', null)" class="btn btn-ghost btn-sm">{{ __('Change') }}</button>
                    </div>
                @else
                    <input type="search" wire:model.live.debounce.250ms="partySearch" @focus="open = true" class="input" placeholder="{{ __('Search by name, code or phone') }}">
                    @if (count($results))
                        <div x-show="open" class="absolute z-20 mt-1 w-full bg-surface border border-line rounded-card shadow-sm max-h-64 overflow-y-auto">
                            @foreach ($results as $r)<button type="button" wire:click="selectParty({{ $r->id }})" class="block w-full text-start px-3 py-2 text-sm hover:bg-page">{{ $r->name }} <span class="text-xs text-muted num">{{ $r->code }}</span></button>@endforeach
                        </div>
                    @endif
                @endif
            </div>
            <x-field :label="__('From')"><input type="date" wire:model.live="from" class="input"></x-field>
            <x-field :label="__('To')"><input type="date" wire:model.live="to" class="input"></x-field>
            <x-field :label="__('Search')"><input type="search" wire:model.live.debounce.300ms="search" class="input w-48" placeholder="{{ __('Reference or description') }}"></x-field>
            @if ($partyModel)
                <div class="ms-auto flex flex-wrap gap-2">
                    <a href="{{ route('documents.show', [$isCustomer ? 'customer-statement' : 'supplier-statement', $partyModel->id, 'from' => $from, 'to' => $to, 'print' => 1]) }}" target="_blank" class="btn btn-secondary"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</a>
                    <a href="{{ route('documents.show', [$isCustomer ? 'customer-statement' : 'supplier-statement', $partyModel->id, 'from' => $from, 'to' => $to, 'pdf' => 1, 'download' => 1]) }}" class="btn btn-secondary">PDF</a>
                    @if ($whatsapp)<a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-secondary"><x-icon name="whatsapp" class="w-4 h-4"/>WhatsApp</a>@endif
                    @can('ledger.adjust')<button type="button" wire:click="$set('showAdjust', true)" class="btn btn-secondary">{{ __('Debit / credit note') }}</button>@endcan
                </div>
            @endif
        </div>
    </div>

    @if ($statement)
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="kpi"><span class="kpi-label">{{ __('Opening balance') }}</span><span class="kpi-value">{{ money($statement['opening']) }}</span></div>
            <div class="kpi"><span class="kpi-label">{{ __('Total debit') }}</span><span class="kpi-value">{{ money($statement['total_debit']) }}</span></div>
            <div class="kpi"><span class="kpi-label">{{ __('Total credit') }}</span><span class="kpi-value">{{ money($statement['total_credit']) }}</span></div>
            <div class="kpi"><span class="kpi-label">{{ __('Closing balance') }}</span><span class="kpi-value {{ (float) $statement['closing'] > 0 ? 'text-warning-text' : 'text-success-text' }}">{{ money($statement['closing']) }}</span></div>
        </div>
        <div class="card overflow-x-auto">
            <table class="table">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Number') }}</th><th>{{ __('Type') }}</th><th>{{ __('Description') }}</th><th class="text-end">{{ __('Debit') }}</th><th class="text-end">{{ __('Credit') }}</th><th class="text-end">{{ __('Balance') }}</th></tr></thead>
                <tbody>
                <tr class="bg-page"><td colspan="6" class="font-medium">{{ __('Opening balance') }}</td><td class="text-end num font-medium">{{ money($statement['opening']) }}</td></tr>
                @forelse ($statement['rows'] as $row)
                    <tr>
                        <td class="num">{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}</td>
                        <td class="num">
                            @if ($row['source_type'] === 'invoice')<a href="{{ route('invoices.show', $row['source_id']) }}" class="text-primary">{{ $row['reference'] }}</a>
                            @elseif ($row['source_type'] === 'purchase_invoice')<a href="{{ route('purchases.show', $row['source_id']) }}" class="text-primary">{{ $row['reference'] }}</a>
                            @else{{ $row['reference'] }}@endif
                        </td>
                        <td>{{ __('labels.ledger.'.$row['type']) }}</td>
                        <td class="text-xs">{{ $row['description'] }}</td>
                        <td class="text-end num">{{ (float) $row['debit'] ? money($row['debit']) : '' }}</td>
                        <td class="text-end num">{{ (float) $row['credit'] ? money($row['credit']) : '' }}</td>
                        <td class="text-end num font-medium">{{ money($row['balance']) }}</td>
                    </tr>
                @empty <x-empty colspan="7" :message="__('No transactions in this period.')"/> @endforelse
                </tbody>
                <tfoot><tr><td colspan="4">{{ __('Totals') }}</td><td class="text-end num">{{ money($statement['total_debit']) }}</td><td class="text-end num">{{ money($statement['total_credit']) }}</td><td class="text-end num">{{ money($statement['closing']) }}</td></tr></tfoot>
            </table>
        </div>
        <p class="text-xs text-muted">{{ $isCustomer ? __('Convention: debit increases what the customer owes; credit decreases it. Positive balance = amount due by the customer.') : __('Convention: credit increases what we owe the supplier; debit decreases it. Positive balance = amount we owe.') }}</p>
    @else
        <div class="card card-body text-sm text-muted">{{ __('Select a party to display the statement.') }}</div>
    @endif

    <x-modal show="showAdjust" :title="__('Debit / credit note')">
        <div class="grid grid-cols-2 gap-3 text-sm">
            <x-field :label="__('Type')" error="adj.direction">
                <select wire:model="adj.direction" class="input">
                    <option value="credit">{{ __('Credit (reduce balance)') }}</option>
                    <option value="debit">{{ __('Debit (increase balance)') }}</option>
                </select>
            </x-field>
            <x-field :label="__('Amount')" error="adj.amount"><input type="number" step="any" min="0" wire:model="adj.amount" class="input num"></x-field>
            <x-field :label="__('Date')" error="adj.date"><input type="date" wire:model="adj.date" class="input"></x-field>
            <x-field :label="__('Reason').' *'" error="adj.reason" class="col-span-2"><textarea wire:model="adj.reason" rows="2" class="input"></textarea></x-field>
        </div>
        <x-slot:footer>
            <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Cancel') }}</button>
            <button type="button" wire:click="saveAdjustment" class="btn btn-primary">{{ __('Post') }}</button>
        </x-slot:footer>
    </x-modal>
</div>
