<div class="grid grid-cols-1 lg:grid-cols-4 gap-4">
    <aside class="card p-2 h-fit">
        <a href="{{ route('settings.index') }}" class="block px-3 py-2 text-sm text-primary">← {{ __('Settings') }}</a>
        @foreach ($lists as $key => $label)
            <button type="button" wire:click="switchList('{{ $key }}')" class="w-full text-start px-3 py-2 text-sm rounded-control {{ $list === $key ? 'bg-primary-soft text-primary font-medium' : 'hover:bg-page' }}">{{ __($label) }}</button>
        @endforeach
    </aside>
    <section class="lg:col-span-3 space-y-4">
        <form wire:submit="save" class="card">
            <div class="card-header"><h3 class="card-title">{{ $editingId ? __('Edit') : __('Add') }} — {{ __($lists[$list]) }}</h3></div>
            <div class="card-body grid grid-cols-1 md:grid-cols-4 gap-3">
                <x-field :label="__('Name (FR)')" error="form.name_fr"><input type="text" wire:model="form.name_fr" class="input"></x-field>
                <x-field :label="__('Name (EN)')" error="form.name_en"><input type="text" wire:model="form.name_en" class="input"></x-field>
                <x-field :label="__('Name (AR)')" error="form.name_ar"><input type="text" wire:model="form.name_ar" class="input" dir="rtl"></x-field>
                <x-field :label="__('Order')" error="form.sort_order"><input type="number" min="0" wire:model="form.sort_order" class="input num"></x-field>
                @if (in_array($list, ['payment_methods', 'treasury_accounts'], true))
                    <x-field :label="__('Code')" error="form.code"><input type="text" wire:model="form.code" class="input num" dir="ltr"></x-field>
                @endif
                @if ($list === 'payment_methods')
                    <x-field :label="__('Default treasury account')" error="form.treasury_account_id"><select wire:model="form.treasury_account_id" class="input"><option value="">—</option>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></x-field>
                @endif
                @if ($list === 'treasury_accounts')
                    <x-field :label="__('Type')" error="form.type"><select wire:model="form.type" class="input"><option value="cash">{{ __('Cash') }}</option><option value="bank">{{ __('Bank') }}</option><option value="mobile">{{ __('Mobile money') }}</option></select></x-field>
                    <x-field :label="__('Account number')"><input type="text" wire:model="form.account_number" class="input num"></x-field>
                @endif
                @if ($list === 'expense_subcategories')
                    <x-field :label="__('Expense category')" error="form.expense_category_id"><select wire:model="form.expense_category_id" class="input"><option value="">—</option>@foreach ($expenseCategories as $c)<option value="{{ $c->id }}">{{ $c->label }}</option>@endforeach</select></x-field>
                @endif
                <label class="flex items-center gap-2 text-sm self-end pb-2"><input type="checkbox" wire:model="form.is_active"> {{ __('Active') }}</label>
            </div>
            <div class="flex justify-end gap-2 px-4 py-3 border-t border-line">
                @if ($editingId)<button type="button" wire:click="$set('editingId', null)" class="btn btn-secondary">{{ __('Cancel') }}</button>@endif
                <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
            </div>
        </form>
        <div class="card overflow-x-auto">
            <table class="table">
                <thead><tr><th>#</th><th>{{ __('Name (FR)') }}</th><th>{{ __('Name (EN)') }}</th><th>{{ __('Name (AR)') }}</th>@if (isset($rows[0]->code))<th>{{ __('Code') }}</th>@endif<th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($rows as $r)
                    <tr>
                        <td class="num text-muted">{{ $r->sort_order }}</td><td>{{ $r->name_fr }}</td><td>{{ $r->name_en }}</td><td dir="rtl">{{ $r->name_ar }}</td>
                        @if (isset($r->code))<td class="num">{{ $r->code }}</td>@endif
                        <td><span class="{{ $r->is_active ? 'badge-success' : 'badge-danger' }}">{{ $r->is_active ? __('Active') : __('Inactive') }}</span></td>
                        <td class="text-end whitespace-nowrap">
                            <button type="button" wire:click="edit({{ $r->id }})" class="btn btn-ghost btn-sm"><x-icon name="pencil" class="w-4 h-4"/></button>
                            <button type="button" wire:click="toggle({{ $r->id }})" class="btn btn-ghost btn-sm">{{ $r->is_active ? __('Deactivate') : __('Activate') }}</button>
                        </td>
                    </tr>
                @empty <x-empty colspan="7"/> @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-xs text-muted">{{ __('Items used by documents are deactivated instead of deleted, so history stays intact.') }}</p>
    </section>
</div>
