<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-2">
        <input type="search" wire:model.live.debounce.300ms="search" class="input w-64" placeholder="{{ __('Search by name, code, phone, tax number') }}">
        <select wire:model.live="category" class="input w-48">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->label }}</option>@endforeach
        </select>
        <select wire:model.live="status" class="input w-36">
            <option value="active">{{ __('Active') }}</option>
            <option value="inactive">{{ __('Inactive') }}</option>
            <option value="all">{{ __('All') }}</option>
        </select>
        <div class="ms-auto flex gap-2">
            <a href="{{ route('export', 'customers') }}" class="btn btn-secondary"><x-icon name="download" class="w-4 h-4"/>{{ __('Export') }}</a>
            @can('customers.manage')
                <button type="button" wire:click="create" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New customer') }}</button>
            @endcan
        </div>
    </div>

    <div class="card overflow-x-auto">
        <table class="table">
            <thead>
            <tr>
                <th>{{ __('Code') }}</th><th>{{ __('Name') }}</th><th>{{ __('Phone') }}</th><th>{{ __('City') }}</th>
                <th>{{ __('Category') }}</th><th class="text-end">{{ __('Credit limit') }}</th><th class="text-end">{{ __('Balance') }}</th>
                <th>{{ __('Status') }}</th><th></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($customers as $c)
                <tr wire:key="c-{{ $c->id }}">
                    <td class="num">{{ $c->code }}</td>
                    <td><a href="{{ route('customers.show', $c) }}" class="text-primary hover:underline">{{ $c->name }}</a>
                        @if ($c->name_ar)<div class="text-xs text-muted">{{ $c->name_ar }}</div>@endif</td>
                    <td class="num">{{ $c->phone }}</td>
                    <td>{{ $c->city }}</td>
                    <td>{{ $c->category?->label }}</td>
                    <td class="text-end num">{{ (float) $c->credit_limit > 0 ? money($c->credit_limit) : '—' }}</td>
                    @php $over = (float) $c->credit_limit > 0 && (float) $c->balance > (float) $c->credit_limit; @endphp
                    <td class="text-end num {{ $over ? 'text-danger-text font-semibold' : ((float) $c->balance < 0 ? 'text-success-text' : '') }}">{{ money($c->balance) }}</td>
                    <td><span class="{{ $c->is_active ? 'badge-success' : 'badge-danger' }}">{{ $c->is_active ? __('Active') : __('Inactive') }}</span></td>
                    <td class="text-end whitespace-nowrap">
                        <a href="{{ route('statements', ['type' => 'customers', 'party' => $c->id]) }}" class="btn btn-ghost btn-sm">{{ __('Statement') }}</a>
                        @can('customers.manage')
                            <button type="button" wire:click="edit({{ $c->id }})" class="btn btn-ghost btn-sm"><x-icon name="pencil" class="w-4 h-4"/></button>
                            <button type="button" wire:click="toggleActive({{ $c->id }})" wire:confirm="{{ __('Change the status of this customer?') }}" class="btn btn-ghost btn-sm">{{ $c->is_active ? __('Deactivate') : __('Activate') }}</button>
                        @endcan
                    </td>
                </tr>
            @empty
                <x-empty colspan="9"/>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $customers->links() }}

    <x-modal show="showForm" :title="$editingId ? __('Edit customer') : __('New customer')" width="max-w-3xl">
        <form wire:submit="save" id="customer-form" class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <x-field :label="__('Code')" error="form.code"><input type="text" wire:model="form.code" class="input num"></x-field>
            <x-field :label="__('Name').' *'" error="form.name" class="md:col-span-2"><input type="text" wire:model="form.name" class="input"></x-field>
            <x-field :label="__('Arabic name')" error="form.name_ar"><input type="text" wire:model="form.name_ar" class="input" dir="rtl"></x-field>
            <x-field :label="__('English name')" error="form.name_en"><input type="text" wire:model="form.name_en" class="input" dir="ltr"></x-field>
            <x-field :label="__('Category')" error="form.customer_category_id">
                <select wire:model="form.customer_category_id" class="input">
                    <option value="">—</option>
                    @foreach ($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->label }}</option>@endforeach
                </select>
            </x-field>
            <x-field :label="__('Phone')" error="form.phone"><input type="text" wire:model="form.phone" class="input num" dir="ltr"></x-field>
            <x-field :label="__('Alternative phone')" error="form.phone2"><input type="text" wire:model="form.phone2" class="input num" dir="ltr"></x-field>
            <x-field :label="__('Email')" error="form.email"><input type="email" wire:model="form.email" class="input" dir="ltr"></x-field>
            <x-field :label="__('Address')" error="form.address" class="md:col-span-2"><input type="text" wire:model="form.address" class="input"></x-field>
            <x-field :label="__('City')" error="form.city"><input type="text" wire:model="form.city" class="input"></x-field>
            <x-field :label="__('Tax number (NINEA)')" error="form.tax_number"><input type="text" wire:model="form.tax_number" class="input num"></x-field>
            <x-field :label="__('Price list')" error="form.price_tier">
                <select wire:model="form.price_tier" class="input">
                    <option value="selling">{{ __('Selling price') }}</option>
                    <option value="wholesale">{{ __('Wholesale price') }}</option>
                    <option value="retail">{{ __('Retail price') }}</option>
                </select>
            </x-field>
            <x-field :label="__('Credit limit')" error="form.credit_limit" :hint="__('0 = no limit')"><input type="number" step="any" min="0" wire:model="form.credit_limit" class="input num"></x-field>
            <x-field :label="__('Opening balance')" error="form.opening_balance" :hint="__('Positive = customer owes us. Locked once transactions exist.')">
                <input type="number" step="any" wire:model="form.opening_balance" class="input num">
            </x-field>
            <x-field :label="__('Notes')" error="form.notes" class="md:col-span-2"><textarea wire:model="form.notes" rows="2" class="input"></textarea></x-field>
            <label class="flex items-center gap-2 text-sm md:col-span-3"><input type="checkbox" wire:model="form.is_active"> {{ __('Active') }}</label>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Cancel') }}</button>
            <button type="submit" form="customer-form" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Save') }}</button>
        </x-slot:footer>
    </x-modal>
</div>
