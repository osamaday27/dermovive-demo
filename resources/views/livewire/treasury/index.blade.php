@php
    $sectionTitles = [
        'statement' => __('Treasury & accounts statement'),
        'transfers' => __('Transfer between accounts'),
        'daily' => __('Daily cash movement'),
        'entries' => __('Manual entries'),
        'accounts' => __('Cash & wallet accounts'),
    ];
    $typeLabels = ['cash' => __('Cash'), 'bank' => __('Bank'), 'mobile' => __('Mobile wallet')];
@endphp

<div>
    @if ($section === '')
        {{-- ===== Hub ===== --}}
        <header class="mb-8 pb-5 border-b border-line">
            <h2 class="text-2xl font-bold text-ink">{{ __('Treasury & financial accounts') }}</h2>
            <p class="text-sm text-muted mt-1.5">{{ __('Monitor cash, bank and wallet balances and run treasury operations.') }}</p>
        </header>

        <section class="mb-10">
            <div class="flex items-center justify-between gap-3 mb-3">
                <h3 class="text-sm font-semibold text-muted">{{ __('Current balances') }}</h3>
                <span class="text-sm text-muted">{{ __('Total') }}: <strong class="num tabular-nums text-ink">{{ money($balances->sum('balance')) }}</strong></span>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-px bg-line border border-line rounded-2xl overflow-hidden">
                @foreach ($accounts as $a)
                    @php $bal = (float) ($balances[$a->id]['balance'] ?? 0); @endphp
                    <button type="button" wire:click="openStatement({{ $a->id }})" class="bg-surface px-5 py-4 text-start hover:bg-page transition-colors" title="{{ __('View statement') }}">
                        <span class="block text-xs text-muted truncate">{{ $a->label }}</span>
                        <span class="block mt-1.5 text-lg font-semibold num tabular-nums {{ $bal < 0 ? 'text-danger-text' : 'text-ink' }}">{{ money($bal) }}</span>
                    </button>
                @endforeach
            </div>
        </section>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <x-module-card icon="book" :href="route('treasury.index', ['section' => 'statement'])"
                :title="__('Treasury & accounts statement')"
                :description="__('Review inflows, outflows and the opening balance with date filters, PDF export and printing.')"
                :action="__('View statement')"/>
            @can('treasury.manage')
                <x-module-card icon="cash" click="openEntry"
                    :title="__('Cash in / out')"
                    :description="__('Post a direct deposit or withdrawal on the cash box or an e-wallet.')"
                    :action="__('New cash entry')"/>
            @endcan
            <x-module-card icon="arrows" :href="route('treasury.index', ['section' => 'transfers'])"
                :title="__('Transfer between accounts')"
                :description="__('Move money between the cash box, the bank and e-wallets, and follow recent transfers.')"
                :action="__('Open transfers')"/>
            <x-module-card icon="chart" :href="route('treasury.index', ['section' => 'daily'])"
                :title="__('Daily cash movement')"
                :description="__('Monitor daily cash inflows and outflows, excluding internal transfers.')"
                :action="__('View cash movement')"/>
            <x-module-card icon="pencil" :href="route('treasury.index', ['section' => 'entries'])"
                :title="__('Manual entries')"
                :description="__('Record and review manual treasury entries and financial adjustments.')"
                :action="__('View entries')"/>
            <x-module-card icon="bank" :href="route('treasury.index', ['section' => 'accounts'])"
                :title="__('Cash & wallet accounts')"
                :description="__('Details of all cash and electronic accounts with their opening and current balances.')"
                :action="__('View accounts')"/>
        </div>
    @else
        {{-- ===== Section pages ===== --}}
        <a href="{{ route('treasury.index') }}" class="inline-flex items-center gap-1.5 text-sm text-muted hover:text-primary"><x-icon name="arrow-back" class="w-4 h-4 rtl:rotate-180"/>{{ __('Back to treasury') }}</a>
        <header class="mt-3 mb-6 pb-4 border-b border-line flex flex-wrap items-center gap-3">
            <h2 class="text-xl font-bold text-ink">{{ $sectionTitles[$section] }}</h2>
            <div class="ms-auto flex flex-wrap items-center gap-2">
                @if (in_array($section, ['statement', 'daily'], true))
                    <select wire:model.live="account" class="input w-52">
                        @foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->label }}</option>@endforeach
                    </select>
                    <input type="date" wire:model.live="from" class="input w-auto"><input type="date" wire:model.live="to" class="input w-auto">
                @endif
                @if ($section === 'statement' && $account)
                    <a href="{{ route('documents.show', ['treasury-statement', $account, 'from' => $from, 'to' => $to, 'print' => 1]) }}" target="_blank" class="btn btn-secondary"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</a>
                    <a href="{{ route('documents.show', ['treasury-statement', $account, 'from' => $from, 'to' => $to, 'pdf' => 1, 'download' => 1]) }}" class="btn btn-secondary"><x-icon name="download" class="w-4 h-4"/>PDF</a>
                @endif
                @can('treasury.manage')
                    @if ($section === 'transfers')
                        <button type="button" wire:click="openTransfer" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New transfer') }}</button>
                    @elseif ($section === 'entries')
                        <button type="button" wire:click="openEntry" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('Cash in / out') }}</button>
                    @endif
                @endcan
                @if ($section === 'accounts')
                    @can('settings.manage')
                        <a href="{{ route('settings.lookups', 'treasury_accounts') }}" class="btn btn-secondary"><x-icon name="cog" class="w-4 h-4"/>{{ __('Manage accounts') }}</a>
                    @endcan
                @endif
            </div>
        </header>

        @if ($section === 'statement')
            @if ($statement)
                <div class="card overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Reference') }}</th><th>{{ __('Type') }}</th><th>{{ __('Description') }}</th><th class="text-end">{{ __('In') }}</th><th class="text-end">{{ __('Out') }}</th><th class="text-end">{{ __('Balance') }}</th></tr></thead>
                        <tbody>
                        <tr class="bg-page"><td colspan="6">{{ __('Opening balance') }}</td><td class="text-end num font-medium">{{ money($statement['opening']) }}</td></tr>
                        @forelse ($statement['rows'] as $r)
                            <tr><td class="num">{{ \Carbon\Carbon::parse($r['date'])->format('d/m/Y') }}</td><td class="num">{{ $r['reference'] }}</td><td>{{ __('labels.treasury.'.$r['type']) }}</td>
                                <td class="text-xs">{{ $r['description'] }}</td>
                                <td class="text-end num text-success-text">{{ (float) $r['in'] ? money($r['in']) : '' }}</td>
                                <td class="text-end num text-danger-text">{{ (float) $r['out'] ? money($r['out']) : '' }}</td>
                                <td class="text-end num font-medium">{{ money($r['balance']) }}</td></tr>
                        @empty <x-empty colspan="7"/> @endforelse
                        </tbody>
                        <tfoot><tr><td colspan="4">{{ __('Totals') }}</td><td class="text-end num">{{ money($statement['total_in']) }}</td><td class="text-end num">{{ money($statement['total_out']) }}</td><td class="text-end num">{{ money($statement['closing']) }}</td></tr></tfoot>
                    </table>
                </div>
            @else
                <p class="text-sm text-muted">{{ __('No records found.') }}</p>
            @endif

        @elseif ($section === 'daily')
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <div class="card xl:col-span-2">
                    <div class="card-header"><h3 class="card-title">{{ __('Daily cash movement (excluding transfers)') }}</h3></div>
                    <div class="card-body">
                        @if ($chart['labels'])<div class="h-72" wire:key="tchart-{{ $account }}-{{ $from }}-{{ $to }}"><canvas x-data="chart(@js($chart))"></canvas></div>
                        @else<p class="text-sm text-muted">{{ __('No data for this period.') }}</p>@endif
                    </div>
                </div>
                <div class="card overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>{{ __('Date') }}</th><th class="text-end">{{ __('Inflows') }}</th><th class="text-end">{{ __('Outflows') }}</th><th class="text-end">{{ __('Net') }}</th></tr></thead>
                        <tbody>
                        @forelse ($daily as $d)
                            <tr><td class="num">{{ \Carbon\Carbon::parse($d->date)->format('d/m/Y') }}</td>
                                <td class="text-end num text-success-text">{{ money($d->i) }}</td>
                                <td class="text-end num text-danger-text">{{ money($d->o) }}</td>
                                <td class="text-end num font-medium">{{ money($d->i - $d->o) }}</td></tr>
                        @empty <x-empty colspan="4"/> @endforelse
                        </tbody>
                        @if ($daily->isNotEmpty())
                            <tfoot><tr><td>{{ __('Totals') }}</td><td class="text-end num">{{ money($daily->sum('i')) }}</td><td class="text-end num">{{ money($daily->sum('o')) }}</td><td class="text-end num">{{ money($daily->sum('i') - $daily->sum('o')) }}</td></tr></tfoot>
                        @endif
                    </table>
                </div>
            </div>

        @elseif ($section === 'transfers')
            <div class="card overflow-x-auto">
                <div class="card-header"><h3 class="card-title">{{ __('Recent transfers') }}</h3></div>
                <table class="table">
                    <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('From account') }}</th><th>{{ __('To account') }}</th><th>{{ __('Notes') }}</th><th class="text-end">{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($transfers as $t)
                        <tr><td class="num">{{ $t->number }}</td><td class="num">{{ \Carbon\Carbon::parse($t->date)->format('d/m/Y') }}</td>
                            <td>{{ $t->fromAccount?->label }}</td><td>{{ $t->toAccount?->label }}</td><td class="text-xs">{{ $t->notes }}</td>
                            <td class="text-end num {{ $t->status === 'reversed' ? 'line-through text-muted' : '' }}">{{ money($t->amount) }}</td>
                            <td><span class="{{ $t->status === 'reversed' ? 'badge-neutral' : 'badge-success' }}">{{ __('labels.status.'.$t->status) }}</span></td>
                            <td class="text-end">@if ($t->status === 'posted')@can('treasury.manage')<button type="button" wire:click="askReverse('transfer', {{ $t->id }})" class="btn btn-ghost btn-sm">{{ __('Reverse') }}</button>@endcan @endif</td></tr>
                    @empty <x-empty colspan="8"/> @endforelse
                    </tbody>
                </table>
            </div>

        @elseif ($section === 'entries')
            <div class="card overflow-x-auto">
                <table class="table">
                    <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Account') }}</th><th>{{ __('Description') }}</th><th class="text-end">{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($entries as $e)
                        <tr><td class="num">{{ $e->number }}</td><td class="num">{{ \Carbon\Carbon::parse($e->date)->format('d/m/Y') }}</td>
                            <td>{{ __('labels.treasury.'.$e->kind) }}</td><td>{{ $e->account?->label }}</td><td class="text-xs">{{ $e->description }}</td>
                            <td class="text-end num {{ $e->status === 'reversed' ? 'line-through text-muted' : '' }}">{{ money($e->amount) }}</td>
                            <td><span class="{{ $e->status === 'reversed' ? 'badge-neutral' : 'badge-success' }}">{{ __('labels.status.'.$e->status) }}</span></td>
                            <td class="text-end">@if ($e->status === 'posted')@can('treasury.manage')<button type="button" wire:click="askReverse('entry', {{ $e->id }})" class="btn btn-ghost btn-sm">{{ __('Reverse') }}</button>@endcan @endif</td></tr>
                    @empty <x-empty colspan="8"/> @endforelse
                    </tbody>
                </table>
            </div>

        @elseif ($section === 'accounts')
            <div class="card overflow-x-auto">
                <table class="table">
                    <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Account') }}</th><th>{{ __('Type') }}</th><th>{{ __('Account number') }}</th><th class="text-end">{{ __('Opening balance') }}</th><th class="text-end">{{ __('Current balance') }}</th><th>{{ __('Last movement') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($accountRows as $r)
                        <tr><td class="num">{{ $r->code }}</td><td class="font-medium">{{ $allAccounts[$r->id]?->label }}</td>
                            <td>{{ $typeLabels[$r->type] ?? $r->type }}</td><td class="num">{{ $r->account_number ?: '—' }}</td>
                            <td class="text-end num">{{ money($r->opening) }}</td>
                            <td class="text-end num font-semibold {{ (float) $r->balance < 0 ? 'text-danger-text' : '' }}">{{ money($r->balance) }}</td>
                            <td class="num">{{ $r->last_date ? \Carbon\Carbon::parse($r->last_date)->format('d/m/Y') : '—' }}</td>
                            <td><span class="{{ $r->is_active ? 'badge-success' : 'badge-neutral' }}">{{ $r->is_active ? __('Active') : __('Inactive') }}</span></td>
                            <td class="text-end">@if ($r->is_active)<button type="button" wire:click="openStatement({{ $r->id }})" class="btn btn-ghost btn-sm">{{ __('View statement') }}</button>@endif</td></tr>
                    @empty <x-empty colspan="9"/> @endforelse
                    </tbody>
                    @if ($accountRows->isNotEmpty())
                        <tfoot><tr><td colspan="4">{{ __('Totals') }}</td><td class="text-end num">{{ money($accountRows->sum('opening')) }}</td><td class="text-end num">{{ money($accountRows->sum('balance')) }}</td><td colspan="3"></td></tr></tfoot>
                    @endif
                </table>
            </div>
        @endif
    @endif

    {{-- Modals: unchanged logic, available from the hub and every section. --}}
    <x-modal show="showTransfer" :title="__('Transfer between accounts')">
        <div class="grid grid-cols-2 gap-3">
            <x-field :label="__('From account')" error="transfer.from"><select wire:model="transfer.from" class="input">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->label }}</option>@endforeach</select></x-field>
            <x-field :label="__('To account')" error="transfer.to"><select wire:model="transfer.to" class="input"><option value="">—</option>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->label }}</option>@endforeach</select></x-field>
            <x-field :label="__('Amount')" error="transfer.amount"><input type="number" step="any" min="0" wire:model="transfer.amount" class="input num"></x-field>
            <x-field :label="__('Date')" error="transfer.date"><input type="date" wire:model="transfer.date" class="input"></x-field>
            <x-field :label="__('Notes')" class="col-span-2"><input type="text" wire:model="transfer.notes" class="input"></x-field>
            <p class="col-span-2 text-xs text-muted">{{ __('Transfers move money between your own accounts. They are not income or expenses.') }}</p>
        </div>
        <x-slot:footer>
            <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Cancel') }}</button>
            <button type="button" wire:click="saveTransfer" class="btn btn-primary">{{ __('Post transfer') }}</button>
        </x-slot:footer>
    </x-modal>

    <x-modal show="showEntry" :title="__('Cash in / out')">
        <div class="grid grid-cols-2 gap-3">
            <x-field :label="__('Account')" error="entry.account"><select wire:model="entry.account" class="input">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->label }}</option>@endforeach</select></x-field>
            <x-field :label="__('Type')" error="entry.kind"><select wire:model="entry.kind" class="input">
                <option value="cash_in">{{ __('labels.treasury.cash_in') }}</option><option value="cash_out">{{ __('labels.treasury.cash_out') }}</option><option value="opening">{{ __('labels.treasury.opening') }}</option></select></x-field>
            <x-field :label="__('Amount')" error="entry.amount"><input type="number" step="any" min="0" wire:model="entry.amount" class="input num"></x-field>
            <x-field :label="__('Date')" error="entry.date"><input type="date" wire:model="entry.date" class="input"></x-field>
            <x-field :label="__('Description / reason').' *'" error="entry.description" class="col-span-2"><input type="text" wire:model="entry.description" class="input"></x-field>
        </div>
        <x-slot:footer>
            <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Cancel') }}</button>
            <button type="button" wire:click="saveEntry" class="btn btn-primary">{{ __('Post') }}</button>
        </x-slot:footer>
    </x-modal>

    <x-modal show="showReverse" :title="__('Reverse')">
        <x-field :label="__('Reason').' *'" error="reverseReason"><textarea wire:model="reverseReason" rows="3" class="input"></textarea></x-field>
        <x-slot:footer>
            <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Close') }}</button>
            <button type="button" wire:click="reverse" class="btn btn-danger">{{ __('Reverse') }}</button>
        </x-slot:footer>
    </x-modal>
</div>
