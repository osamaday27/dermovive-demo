<?php

namespace App\Livewire\Suppliers;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\Supplier;
use App\Models\SupplierCategory;
use App\Services\AuditService;
use App\Services\PartyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use InteractsWithUi, WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = 'active';

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        $this->resetForm();
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        Gate::authorize('suppliers.manage');
        $this->resetForm();
        $last = Supplier::withTrashed()->where('code', 'like', 'S%')->orderByDesc('id')->value('code');
        $n = $last && preg_match('/(\d+)$/', $last, $m) ? ((int) $m[1] + 1) : 1;
        $this->form['code'] = 'S'.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('suppliers.manage');
        $s = Supplier::query()->findOrFail($id);
        $this->resetValidation();
        $this->editingId = $s->id;
        $this->form = $s->only(['code', 'name', 'name_ar', 'name_en', 'contact_person', 'phone', 'phone2', 'email', 'address',
            'supplier_category_id', 'tax_number', 'payment_terms', 'notes', 'is_active']);
        $this->form['opening_balance'] = (string) (float) app(PartyService::class)->openingOf('supplier', $s->id);
        $this->showForm = true;
    }

    public function save(PartyService $parties): void
    {
        Gate::authorize('suppliers.manage');
        $data = $this->validate([
            'form.code' => ['required', 'string', 'max:30', Rule::unique('suppliers', 'code')->ignore($this->editingId)],
            'form.name' => 'required|string|max:255',
            'form.name_ar' => 'nullable|string|max:255',
            'form.name_en' => 'nullable|string|max:255',
            'form.contact_person' => 'nullable|string|max:255',
            'form.phone' => 'nullable|string|max:40',
            'form.phone2' => 'nullable|string|max:40',
            'form.email' => 'nullable|email|max:255',
            'form.address' => 'nullable|string|max:255',
            'form.supplier_category_id' => 'nullable|exists:supplier_categories,id',
            'form.tax_number' => 'nullable|string|max:60',
            'form.payment_terms' => 'nullable|string|max:255',
            'form.opening_balance' => 'nullable|numeric',
            'form.notes' => 'nullable|string|max:2000',
            'form.is_active' => 'boolean',
        ])['form'];
        $opening = $data['opening_balance'] ?? 0;
        unset($data['opening_balance']);
        $data['supplier_category_id'] = $data['supplier_category_id'] ?: null;

        $this->attempt(function () use ($data, $opening, $parties) {
            DB::transaction(function () use ($data, $opening, $parties) {
                if ($this->editingId) {
                    $supplier = Supplier::query()->findOrFail($this->editingId);
                    $old = $supplier->only(array_keys($data));
                    $supplier->update($data);
                    AuditService::log('supplier.updated', $supplier, $old, $data);
                } else {
                    $supplier = Supplier::query()->create($data + ['created_by' => auth()->id()]);
                    AuditService::log('supplier.created', $supplier, null, $data);
                }
                if ((string) (float) $opening !== (string) (float) $parties->openingOf('supplier', $supplier->id)) {
                    $parties->setSupplierOpening($supplier, $opening ?: 0, today()->toDateString());
                }
            });
            $this->showForm = false;
        }, __('Supplier saved.'));
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('suppliers.manage');
        $s = Supplier::query()->findOrFail($id);
        $s->update(['is_active' => ! $s->is_active]);
        AuditService::log($s->is_active ? 'supplier.activated' : 'supplier.deactivated', $s);
        $this->notify(__('Status updated.'));
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['code' => '', 'name' => '', 'name_ar' => '', 'name_en' => '', 'contact_person' => '', 'phone' => '', 'phone2' => '',
            'email' => '', 'address' => '', 'supplier_category_id' => '', 'tax_number' => '', 'payment_terms' => '', 'opening_balance' => '0',
            'notes' => '', 'is_active' => true];
    }

    public function render()
    {
        $suppliers = Supplier::query()->select('suppliers.*')->withBalance()
            ->when($this->search !== '', function ($q) {
                $s = trim($this->search);
                $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")->orWhere('contact_person', 'like', "%{$s}%"));
            })
            ->when($this->status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')->paginate(25);

        return view('livewire.suppliers.index', [
            'suppliers' => $suppliers,
            'categories' => SupplierCategory::query()->active()->ordered()->get(),
        ])->title(__('Suppliers'));
    }
}
