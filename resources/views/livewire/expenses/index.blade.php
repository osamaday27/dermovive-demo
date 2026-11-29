<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-2">
        <input type="search" wire:model.live.debounce.300ms="search" class="input w-56" placeholder="{{ __('Number, description, payee') }}">
        <select wire:model.live="category" class="input w-52"><option value="">{{ __('All categories') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->label }}</option>@endforeach</select>
        <select wire:model.live="status" class="input w-36"><option value="">{{ __('All statuses') }}</option>@foreach (['draft', 'posted', 'reversed'] as $st)<option value="{{ $st }}">{{ __('labels.status.'.$st) }}</option>@endforeach</select>
        <input type="date" wire:model.live="from" class="input w-auto"><input type="date" wire:model.live="to" class="input w-auto">
        <span class="text-sm text-muted">{{ __('Posted total') }}: <strong class="num text-ink">{{ money($total) }}</strong></span>
        <div class="ms-auto flex gap-2">
            <a href="{{ route('export', ['expenses', 'from' => $from, 'to' => $to]) }}" class="btn btn-secondary"><x-icon name="download" class="w-4 h-4"/>{{ __('Export') }}</a>
            @can('expenses.manage')<button type="button" wire:click="create" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New expense') }}</button>@endcan
        </div>
    </div>

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Category') }}</th><th>{{ __('Description') }}</th><th>{{ __('Account') }}</th>
                <th class="text-end">{{ __('Amount HT') }}</th><th class="text-end">{{ __('VAT') }}</th><th class="text-end">{{ __('Total') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($expenses as $e)
                <tr wire:key="e-{{ $e->id }}">
                    <td class="num">{{ $e->number ?? '—' }}</td>
                    <td class="num">{{ $e->date->format('d/m/Y') }}</td>
                    <td>{{ $e->category?->label }}<div class="text-xs text-muted">{{ $e->subcategory?->label }}</div></td>
                    <td>{{ $e->description }}@if ($e->payee)<div class="text-xs text-muted">{{ $e->payee }}</div>@endif
                        @foreach ($e->attachments as $a)<a href="{{ route('attachments.download', $a) }}" class="text-xs text-primary block">📎 {{ $a->original_name }}</a>@endforeach</td>
                    <td>{{ $e->account?->label }}</td>
                    <td class="text-end num">{{ money($e->amount) }}</td><td class="text-end num">{{ money($e->vat_amount) }}</td><td class="text-end num font-medium">{{ money($e->total) }}</td>
                    <td><span class="{{ status_badge($e->status) }}" title="{{ $e->reverse_reason }}">{{ __('labels.status.'.$e->status) }}</span></td>
                    <td class="text-end whitespace-nowrap">
                        @if ($e->status === 'draft')
                            @can('expenses.manage')
                                <button type="button" wire:click="post({{ $e->id }})" wire:confirm="{{ __('Post this expense? The treasury account will be debited.') }}" class="btn btn-ghost btn-sm text-success-text">{{ __('Post') }}</button>
                                <button type="button" wire:click="edit({{ $e->id }})" class="btn btn-ghost btn-sm"><x-icon name="pencil" class="w-4 h-4"/></button>
                                <button type="button" wire:click="deleteDraft({{ $e->id }})" wire:confirm="{{ __('Delete this draft?') }}" class="btn btn-ghost btn-sm"><x-icon name="trash" class="w-4 h-4"/></button>
                            @endcan
                        @else
                            <a href="{{ route('documents.show', ['expense', $e->id, 'print' => 1]) }}" target="_blank" class="btn btn-ghost btn-sm"><x-icon name="printer" class="w-4 h-4"/></a>
                            @if ($e->status === 'posted')@can('expenses.reverse')<button type="button" wire:click="askReverse({{ $e->id }})" class="btn btn-ghost btn-sm text-danger-text">{{ __('Reverse') }}</button>@endcan @endif
                        @endif
                    </td>
                </tr>
            @empty <x-empty colspan="10"/> @endforelse
            </tbody>
        </table>
    </div>
    {{ $expenses->links() }}

    <x-modal show="showForm" :title="$editingId ? __('Edit expense') : __('New expense')" width="max-w-3xl">
        <form wire:submit="save" id="expense-form" class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <x-field :label="__('Date')" error="form.date"><input type="date" wire:model="form.date" class="input"></x-field>
            <x-field :label="__('Category').' *'" error="form.expense_category_id">
                <select wire:model.live="form.expense_category_id" class="input"><option value="">—</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->label }}</option>@endforeach</select>
            </x-field>
            <x-field :label="__('Subcategory')" error="form.expense_subcategory_id">
                <select wire:model="form.expense_subcategory_id" class="input"><option value="">—</option>@foreach ($subcategories as $c)<option value="{{ $c->id }}">{{ $c->label }}</option>@endforeach</select>
            </x-field>
            <x-field :label="__('Description').' *'" error="form.description" class="md:col-span-3"><input type="text" wire:model="form.description" class="input"></x-field>
            <x-field :label="__('Amount HT').' *'" error="form.amount"><input type="number" step="any" min="0" wire:model="form.amount" class="input num"></x-field>
            <x-field :label="__('VAT amount')" error="form.vat_amount"><input type="number" step="any" min="0" wire:model="form.vat_amount" class="input num"></x-field>
            <x-field :label="__('Payment method')" error="form.payment_method_id"><select wire:model.live="form.payment_method_id" class="input">@foreach ($methods as $m)<option value="{{ $m->id }}">{{ $m->label }}</option>@endforeach</select></x-field>
            <x-field :label="__('Treasury account').' *'" error="form.treasury_account_id"><select wire:model="form.treasury_account_id" class="input">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->label }}</option>@endforeach</select></x-field>
            <x-field :label="__('Supplier (optional)')" error="form.supplier_id"><select wire:model="form.supplier_id" class="input"><option value="">—</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></x-field>
            <x-field :label="__('Payee')" error="form.payee"><input type="text" wire:model="form.payee" class="input"></x-field>
            <x-field :label="__('Receipts / attachments')" error="files.*" class="md:col-span-2"><input type="file" wire:model="files" multiple accept=".pdf,image/*" class="input py-1.5"></x-field>
            <x-field :label="__('Notes')" error="form.notes"><input type="text" wire:model="form.notes" class="input"></x-field>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Cancel') }}</button>
            <button type="submit" form="expense-form" class="btn btn-secondary">{{ __('Save draft') }}</button>
            <button type="button" wire:click="saveAndPost" wire:confirm="{{ __('Post this expense? The treasury account will be debited.') }}" class="btn btn-primary">{{ __('Save and post') }}</button>
        </x-slot:footer>
    </x-modal>

    <x-modal show="showReverse" :title="__('Reverse expense')">
        <x-field :label="__('Reason').' *'" error="reverseReason"><textarea wire:model="reverseReason" rows="3" class="input"></textarea></x-field>
        <x-slot:footer>
            <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Close') }}</button>
            <button type="button" wire:click="reverse" class="btn btn-danger">{{ __('Reverse') }}</button>
        </x-slot:footer>
    </x-modal>
</div>
