<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-2">
        <input type="search" wire:model.live.debounce.300ms="search" class="input w-64" placeholder="{{ __('Search') }}">
        <select wire:model.live="status" class="input w-36">
            <option value="active">{{ __('Active') }}</option>
            <option value="inactive">{{ __('Inactive') }}</option>
            <option value="all">{{ __('All') }}</option>
        </select>
        <div class="ms-auto flex gap-2">
            <a href="{{ route('export', 'suppliers') }}" class="btn btn-secondary"><x-icon name="download" class="w-4 h-4"/>{{ __('Export') }}</a>
            @can('suppliers.manage')
                <button type="button" wire:click="create" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New supplier') }}</button>
            @endcan
        </div>
    </div>

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Name') }}</th><th>{{ __('Contact person') }}</th><th>{{ __('Phone') }}</th>
                <th>{{ __('Payment terms') }}</th><th class="text-end">{{ __('Balance (we owe)') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($suppliers as $s)
                <tr wire:key="s-{{ $s->id }}">
                    <td class="num">{{ $s->code }}</td>
                    <td><a href="{{ route('suppliers.show', $s) }}" class="text-primary hover:underline">{{ $s->name }}</a></td>
                    <td>{{ $s->contact_person }}</td>
                    <td class="num" dir="ltr">{{ $s->phone }}</td>
                    <td>{{ $s->payment_terms }}</td>
                    <td class="text-end num {{ (float) $s->balance > 0 ? 'text-warning-text' : '' }}">{{ money($s->balance) }}</td>
                    <td><span class="{{ $s->is_active ? 'badge-success' : 'badge-danger' }}">{{ $s->is_active ? __('Active') : __('Inactive') }}</span></td>
                    <td class="text-end whitespace-nowrap">
                        <a href="{{ route('statements', ['type' => 'suppliers', 'party' => $s->id]) }}" class="btn btn-ghost btn-sm">{{ __('Statement') }}</a>
                        @can('suppliers.manage')
                            <button type="button" wire:click="edit({{ $s->id }})" class="btn btn-ghost btn-sm"><x-icon name="pencil" class="w-4 h-4"/></button>
                            <button type="button" wire:click="toggleActive({{ $s->id }})" wire:confirm="{{ __('Change the status of this supplier?') }}" class="btn btn-ghost btn-sm">{{ $s->is_active ? __('Deactivate') : __('Activate') }}</button>
                        @endcan
                    </td>
                </tr>
            @empty
                <x-empty colspan="8"/>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $suppliers->links() }}

    <x-modal show="showForm" :title="$editingId ? __('Edit supplier') : __('New supplier')" width="max-w-3xl">
        <form wire:submit="save" id="supplier-form" class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <x-field :label="__('Code')" error="form.code"><input type="text" wire:model="form.code" class="input num"></x-field>
            <x-field :label="__('Name').' *'" error="form.name" class="md:col-span-2"><input type="text" wire:model="form.name" class="input"></x-field>
            <x-field :label="__('Arabic name')" error="form.name_ar"><input type="text" wire:model="form.name_ar" class="input" dir="rtl"></x-field>
            <x-field :label="__('English name')" error="form.name_en"><input type="text" wire:model="form.name_en" class="input" dir="ltr"></x-field>
            <x-field :label="__('Category')" error="form.supplier_category_id">
                <select wire:model="form.supplier_category_id" class="input"><option value="">—</option>
                    @foreach ($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->label }}</option>@endforeach</select>
            </x-field>
            <x-field :label="__('Contact person')" error="form.contact_person"><input type="text" wire:model="form.contact_person" class="input"></x-field>
            <x-field :label="__('Phone')" error="form.phone"><input type="text" wire:model="form.phone" class="input num" dir="ltr"></x-field>
            <x-field :label="__('Alternative phone')" error="form.phone2"><input type="text" wire:model="form.phone2" class="input num" dir="ltr"></x-field>
            <x-field :label="__('Email')" error="form.email"><input type="email" wire:model="form.email" class="input" dir="ltr"></x-field>
            <x-field :label="__('Address')" error="form.address" class="md:col-span-2"><input type="text" wire:model="form.address" class="input"></x-field>
            <x-field :label="__('Tax number')" error="form.tax_number"><input type="text" wire:model="form.tax_number" class="input num"></x-field>
            <x-field :label="__('Payment terms')" error="form.payment_terms"><input type="text" wire:model="form.payment_terms" class="input" placeholder="{{ __('e.g. 30 days') }}"></x-field>
            <x-field :label="__('Opening balance')" error="form.opening_balance" :hint="__('Positive = we owe the supplier.')"><input type="number" step="any" wire:model="form.opening_balance" class="input num"></x-field>
            <x-field :label="__('Notes')" error="form.notes" class="md:col-span-3"><textarea wire:model="form.notes" rows="2" class="input"></textarea></x-field>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active"> {{ __('Active') }}</label>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Cancel') }}</button>
            <button type="submit" form="supplier-form" class="btn btn-primary">{{ __('Save') }}</button>
        </x-slot:footer>
    </x-modal>
</div>
