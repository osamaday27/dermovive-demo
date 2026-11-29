<?php

namespace App\Livewire\Products;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Index extends Component
{
    use InteractsWithUi, WithFileUploads, WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $status = 'active';

    public bool $showForm = false;

    public bool $showImport = false;

    public ?int $editingId = null;

    public array $form = [];

    public $image = null;

    public $importFile = null;

    public array $importReport = [];

    public function mount(): void
    {
        $this->resetForm();
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'category', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        Gate::authorize('products.manage');
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('products.manage');
        $p = Product::query()->findOrFail($id);
        $this->resetForm();
        $this->editingId = $p->id;
        foreach (array_keys($this->form) as $key) {
            $this->form[$key] = $p->{$key};
        }
        foreach (['purchase_price', 'selling_price', 'wholesale_price', 'retail_price', 'min_stock', 'max_stock', 'reorder_level'] as $n) {
            $this->form[$n] = (string) (float) $p->{$n};
        }
        $this->form['vat_rate'] = $p->vat_rate === null ? '' : (string) (float) $p->vat_rate;
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('products.manage');
        $data = $this->validate([
            'form.sku' => ['required', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($this->editingId)],
            'form.barcode' => ['nullable', 'string', 'max:60', Rule::unique('products', 'barcode')->ignore($this->editingId)],
            'form.name' => 'required|string|max:255',
            'form.name_ar' => 'nullable|string|max:255',
            'form.name_en' => 'nullable|string|max:255',
            'form.name_fr' => 'nullable|string|max:255',
            'form.description' => 'nullable|string|max:2000',
            'form.brand_id' => 'nullable|exists:brands,id',
            'form.product_category_id' => 'nullable|exists:product_categories,id',
            'form.unit_id' => 'nullable|exists:units,id',
            'form.purchase_price' => 'required|numeric|min:0',
            'form.selling_price' => 'required|numeric|min:0',
            'form.wholesale_price' => 'nullable|numeric|min:0',
            'form.retail_price' => 'nullable|numeric|min:0',
            'form.min_stock' => 'nullable|numeric|min:0',
            'form.max_stock' => 'nullable|numeric|min:0',
            'form.reorder_level' => 'nullable|numeric|min:0',
            'form.vat_rate' => 'nullable|numeric|min:0|max:100',
            'form.is_active' => 'boolean',
            'image' => 'nullable|image|max:2048',
        ])['form'];
        foreach (['brand_id', 'product_category_id', 'unit_id', 'barcode'] as $k) {
            $data[$k] = $data[$k] ?: null;
        }
        foreach (['wholesale_price', 'retail_price', 'min_stock', 'max_stock', 'reorder_level'] as $k) {
            $data[$k] = $data[$k] ?: 0;
        }
        $data['vat_rate'] = ($data['vat_rate'] ?? '') === '' ? null : $data['vat_rate'];
        if ($this->image) {
            $data['image_path'] = $this->image->store('products', 'public');
        }

        $this->attempt(function () use ($data) {
            if ($this->editingId) {
                $p = Product::query()->findOrFail($this->editingId);
                $old = $p->only(array_keys($data));
                $p->update($data);
                AuditService::log('product.updated', $p, $old, $data);
            } else {
                $p = Product::query()->create($data + ['created_by' => auth()->id()]);
                AuditService::log('product.created', $p, null, $data);
            }
            $this->showForm = false;
            $this->image = null;
        }, __('Product saved.'));
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('products.manage');
        $p = Product::query()->findOrFail($id);
        $p->update(['is_active' => ! $p->is_active]);
        AuditService::log($p->is_active ? 'product.activated' : 'product.deactivated', $p);
        $this->notify(__('Status updated.'));
    }

    /** CSV import (same columns as the export). Upserts by SKU; never changes stock. */
    public function import(): void
    {
        Gate::authorize('products.manage');
        $this->validate(['importFile' => 'required|file|mimes:csv,txt|max:10240']);
        $handle = fopen($this->importFile->getRealPath(), 'r');
        $first = fgets($handle);
        $delimiter = substr_count((string) $first, ';') >= substr_count((string) $first, ',') ? ';' : ',';
        $headers = array_map(fn ($h) => strtolower(trim(str_replace("\xEF\xBB\xBF", '', $h))), str_getcsv((string) $first, $delimiter));
        $lookup = function (string $model, ?string $value) {
            $value = trim((string) $value);
            if ($value === '') {
                return null;
            }

            return $model::query()->where('name_fr', $value)->orWhere('name_en', $value)->orWhere('name_ar', $value)->value('id');
        };
        $created = 0;
        $updated = 0;
        $errors = [];
        $line = 1;
        DB::transaction(function () use ($handle, $delimiter, $headers, $lookup, &$created, &$updated, &$errors, &$line) {
            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $line++;
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }
                $r = array_combine($headers, array_pad(array_slice($row, 0, count($headers)), count($headers), null));
                if (empty($r['sku']) || empty($r['name'])) {
                    $errors[] = __('Line :line: SKU and name are required.', ['line' => $line]);

                    continue;
                }
                $num = fn ($k) => isset($r[$k]) && $r[$k] !== '' ? str_replace([' ', ','], ['', '.'], $r[$k]) : null;
                $values = array_filter([
                    'barcode' => ($r['barcode'] ?? '') ?: null,
                    'name' => $r['name'],
                    'name_ar' => $r['name_ar'] ?? null,
                    'name_en' => $r['name_en'] ?? null,
                    'name_fr' => $r['name_fr'] ?? null,
                    'product_category_id' => $lookup(ProductCategory::class, $r['category'] ?? null),
                    'brand_id' => $lookup(Brand::class, $r['brand'] ?? null),
                    'unit_id' => $lookup(Unit::class, $r['unit'] ?? null),
                    'purchase_price' => $num('purchase_price'),
                    'selling_price' => $num('selling_price'),
                    'wholesale_price' => $num('wholesale_price'),
                    'retail_price' => $num('retail_price'),
                    'min_stock' => $num('min_stock'),
                    'reorder_level' => $num('reorder_level'),
                    'vat_rate' => $num('vat_rate'),
                ], fn ($v) => $v !== null);
                $existing = Product::withTrashed()->where('sku', trim($r['sku']))->first();
                if ($existing) {
                    $existing->update($values);
                    $updated++;
                } else {
                    Product::query()->create($values + ['sku' => trim($r['sku']), 'is_active' => true, 'created_by' => auth()->id()]);
                    $created++;
                }
            }
        });
        fclose($handle);
        AuditService::log('product.import', null, null, ['created' => $created, 'updated' => $updated]);
        $this->importReport = ['created' => $created, 'updated' => $updated, 'errors' => array_slice($errors, 0, 50)];
        $this->importFile = null;
        $this->notify(__(':created created, :updated updated.', ['created' => $created, 'updated' => $updated]));
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->image = null;
        $this->form = ['sku' => '', 'barcode' => '', 'name' => '', 'name_ar' => '', 'name_en' => '', 'name_fr' => '', 'description' => '',
            'brand_id' => '', 'product_category_id' => '', 'unit_id' => '', 'purchase_price' => '0', 'selling_price' => '0',
            'wholesale_price' => '0', 'retail_price' => '0', 'min_stock' => '0', 'max_stock' => '0', 'reorder_level' => '0',
            'vat_rate' => '', 'is_active' => true];
    }

    public function render()
    {
        $products = Product::query()->select('products.*')->withStock()->with(['category', 'brand', 'unit'])
            ->when($this->search !== '', function ($q) {
                $s = trim($this->search);
                $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('name_ar', 'like', "%{$s}%")
                    ->orWhere('sku', 'like', "{$s}%")->orWhere('barcode', $s));
            })
            ->when($this->category !== '', fn ($q) => $q->where('product_category_id', $this->category))
            ->when($this->status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')->paginate(25);

        return view('livewire.products.index', [
            'products' => $products,
            'categories' => ProductCategory::query()->active()->ordered()->get(),
            'brands' => Brand::query()->active()->ordered()->get(),
            'units' => Unit::query()->active()->ordered()->get(),
        ])->title(__('Products'));
    }
}
