<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-2">
        <div class="relative">
            <x-icon name="barcode" class="w-4 h-4 absolute top-1/2 -translate-y-1/2 start-3 text-muted"/>
            <input type="search" wire:model.live.debounce.300ms="search" class="input w-72 ps-9" placeholder="{{ __('Name, code or scan barcode') }}" autofocus>
        </div>
        <select wire:model.live="category" class="input w-48">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->label }}</option>@endforeach
        </select>
        <select wire:model.live="status" class="input w-36">
            <option value="active">{{ __('Active') }}</option><option value="inactive">{{ __('Inactive') }}</option><option value="all">{{ __('All') }}</option>
        </select>
        <div class="ms-auto flex gap-2">
            <a href="{{ route('export', 'products') }}" class="btn btn-secondary"><x-icon name="download" class="w-4 h-4"/>{{ __('Export') }}</a>
            @can('products.manage')
                <button type="button" wire:click="$set('showImport', true)" class="btn btn-secondary"><x-icon name="upload" class="w-4 h-4"/>{{ __('Import') }}</button>
                <button type="button" wire:click="create" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4"/>{{ __('New product') }}</button>
            @endcan
        </div>
    </div>

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th></th><th>{{ __('Code') }}</th><th>{{ __('Product') }}</th><th>{{ __('Category') }}</th><th class="text-end">{{ __('Purchase price') }}</th>
                <th class="text-end">{{ __('Selling price') }}</th><th class="text-end">{{ __('Wholesale') }}</th><th class="text-end">{{ __('VAT') }}</th>
                <th class="text-end">{{ __('Stock') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($products as $p)
                @php $low = (float) $p->stock <= max((float) $p->reorder_level, (float) $p->min_stock); @endphp
                <tr wire:key="p-{{ $p->id }}">
                    <td class="w-10">@if ($p->image_path)<img src="{{ $p->imageUrl() }}" class="w-8 h-8 rounded object-cover" alt="">@endif</td>
                    <td class="num">{{ $p->sku }}<div class="text-xs text-muted">{{ $p->barcode }}</div></td>
                    <td>{{ $p->display_name }}<div class="text-xs text-muted">{{ $p->brand?->label }}</div></td>
                    <td>{{ $p->category?->label }}</td>
                    <td class="text-end num">{{ money($p->purchase_price) }}</td>
                    <td class="text-end num">{{ money($p->selling_price) }}</td>
                    <td class="text-end num">{{ money($p->wholesale_price) }}</td>
                    <td class="text-end num">{{ rtrim(rtrim($p->effectiveVatRate(), '0'), '.') }}%</td>
                    <td class="text-end num {{ (float) $p->stock <= 0 ? 'text-danger-text font-semibold' : ($low ? 'text-warning-text font-semibold' : '') }}">{{ qty($p->stock) }} <span class="text-xs text-muted">{{ $p->unit?->label }}</span></td>
                    <td><span class="{{ $p->is_active ? 'badge-success' : 'badge-danger' }}">{{ $p->is_active ? __('Active') : __('Inactive') }}</span></td>
                    <td class="text-end whitespace-nowrap">
                        <a href="{{ route('inventory.stock', ['search' => $p->sku]) }}" class="btn btn-ghost btn-sm">{{ __('Batches') }}</a>
                        @can('products.manage')
                            <button type="button" wire:click="edit({{ $p->id }})" class="btn btn-ghost btn-sm"><x-icon name="pencil" class="w-4 h-4"/></button>
                            <button type="button" wire:click="toggleActive({{ $p->id }})" wire:confirm="{{ __('Change the status of this product?') }}" class="btn btn-ghost btn-sm">{{ $p->is_active ? __('Deactivate') : __('Activate') }}</button>
                        @endcan
                    </td>
                </tr>
            @empty
                <x-empty colspan="11"/>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links() }}

    <x-modal show="showForm" :title="$editingId ? __('Edit product') : __('New product')" width="max-w-4xl">
        <form wire:submit="save" id="product-form" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <x-field :label="__('Code / C.I.P').' *'" error="form.sku"><input type="text" wire:model="form.sku" class="input num"></x-field>
            <x-field :label="__('Barcode')" error="form.barcode"><input type="text" wire:model="form.barcode" class="input num"></x-field>
            <x-field :label="__('Name').' *'" error="form.name" class="md:col-span-2"><input type="text" wire:model="form.name" class="input"></x-field>
            <x-field :label="__('Arabic name')" error="form.name_ar"><input type="text" wire:model="form.name_ar" class="input" dir="rtl"></x-field>
            <x-field :label="__('English name')" error="form.name_en"><input type="text" wire:model="form.name_en" class="input" dir="ltr"></x-field>
            <x-field :label="__('French name')" error="form.name_fr" class="md:col-span-2"><input type="text" wire:model="form.name_fr" class="input" dir="ltr"></x-field>
            <x-field :label="__('Category')" error="form.product_category_id"><select wire:model="form.product_category_id" class="input"><option value="">—</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->label }}</option>@endforeach</select></x-field>
            <x-field :label="__('Brand')" error="form.brand_id"><select wire:model="form.brand_id" class="input"><option value="">—</option>@foreach ($brands as $c)<option value="{{ $c->id }}">{{ $c->label }}</option>@endforeach</select></x-field>
            <x-field :label="__('Unit')" error="form.unit_id"><select wire:model="form.unit_id" class="input"><option value="">—</option>@foreach ($units as $c)<option value="{{ $c->id }}">{{ $c->label }}</option>@endforeach</select></x-field>
            <x-field :label="__('VAT rate %')" error="form.vat_rate" :hint="__('Empty = default (:rate%)', ['rate' => setting('vat_rate', 18)])"><input type="number" step="any" wire:model="form.vat_rate" class="input num"></x-field>
            <x-field :label="__('Purchase price')" error="form.purchase_price"><input type="number" step="any" min="0" wire:model="form.purchase_price" class="input num"></x-field>
            <x-field :label="__('Selling price').' (HT)'" error="form.selling_price"><input type="number" step="any" min="0" wire:model="form.selling_price" class="input num"></x-field>
            <x-field :label="__('Wholesale price')" error="form.wholesale_price"><input type="number" step="any" min="0" wire:model="form.wholesale_price" class="input num"></x-field>
            <x-field :label="__('Retail price')" error="form.retail_price"><input type="number" step="any" min="0" wire:model="form.retail_price" class="input num"></x-field>
            <x-field :label="__('Minimum stock')" error="form.min_stock"><input type="number" step="any" min="0" wire:model="form.min_stock" class="input num"></x-field>
            <x-field :label="__('Maximum stock')" error="form.max_stock"><input type="number" step="any" min="0" wire:model="form.max_stock" class="input num"></x-field>
            <x-field :label="__('Reorder level')" error="form.reorder_level"><input type="number" step="any" min="0" wire:model="form.reorder_level" class="input num"></x-field>
            <x-field :label="__('Image')" error="image"><input type="file" wire:model="image" accept="image/*" class="input py-1.5"></x-field>
            <x-field :label="__('Description')" error="form.description" class="md:col-span-3"><textarea wire:model="form.description" rows="2" class="input"></textarea></x-field>
            <label class="flex items-center gap-2 text-sm self-end"><input type="checkbox" wire:model="form.is_active"> {{ __('Active') }}</label>
            <p class="md:col-span-4 text-xs text-muted">{{ __('Stock is never edited here. Use opening stock, purchases or stock adjustments.') }}</p>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Cancel') }}</button>
            <button type="submit" form="product-form" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Save') }}</button>
        </x-slot:footer>
    </x-modal>

    <x-modal show="showImport" :title="__('Import products (CSV)')">
        <div class="space-y-3 text-sm">
            <p class="text-muted">{{ __('Use the same columns as the export file. Existing products are matched by code (SKU) and updated. Stock quantities are not imported.') }}</p>
            <code class="block text-xs bg-page p-2 rounded num" dir="ltr">sku;barcode;name;name_ar;name_en;name_fr;category;brand;unit;purchase_price;selling_price;wholesale_price;retail_price;min_stock;reorder_level;vat_rate</code>
            <input type="file" wire:model="importFile" accept=".csv,.txt" class="input py-1.5">
            @error('importFile')<p class="error">{{ $message }}</p>@enderror
            @if ($importReport)
                <div class="alert-success">{{ __(':created created, :updated updated.', ['created' => $importReport['created'], 'updated' => $importReport['updated']]) }}</div>
                @foreach ($importReport['errors'] as $e)<div class="text-xs text-danger-text">{{ $e }}</div>@endforeach
            @endif
        </div>
        <x-slot:footer>
            <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Close') }}</button>
            <button type="button" wire:click="import" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Import') }}</button>
        </x-slot:footer>
    </x-modal>
</div>
