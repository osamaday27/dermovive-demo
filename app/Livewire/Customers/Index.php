<?php

namespace App\Livewire\Customers;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\Customer;
use App\Models\CustomerCategory;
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
    public string $category = '';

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
        if (in_array($name, ['search', 'category', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        Gate::authorize('customers.manage');
        $this->resetForm();
        $this->form['code'] = $this->nextCode();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('customers.manage');
        $c = Customer::query()->findOrFail($id);
        $this->resetValidation();
        $this->editingId = $c->id;
        $this->form = $c->only(['code', 'name', 'name_ar', 'name_en', 'phone', 'phone2', 'email', 'address', 'city',
            'customer_category_id', 'price_tier', 'tax_number', 'credit_limit', 'notes', 'is_active']);
        $this->form['credit_limit'] = (string) (float) $c->credit_limit;
        $this->form['opening_balance'] = (string) (float) app(PartyService::class)->openingOf('customer', $c->id);
        $this->showForm = true;
    }

    public function save(PartyService $parties): void
    {
        Gate::authorize('customers.manage');
        $data = $this->validate([
            'form.code' => ['required', 'string', 'max:30', Rule::unique('customers', 'code')->ignore($this->editingId)],
            'form.name' => 'required|string|max:255',
            'form.name_ar' => 'nullable|string|max:255',
            'form.name_en' => 'nullable|string|max:255',
            'form.phone' => 'nullable|string|max:40',
            'form.phone2' => 'nullable|string|max:40',
            'form.email' => 'nullable|email|max:255',
            'form.address' => 'nullable|string|max:255',
            'form.city' => 'nullable|string|max:100',
            'form.customer_category_id' => 'nullable|exists:customer_categories,id',
            'form.price_tier' => 'required|in:selling,wholesale,retail',
            'form.tax_number' => 'nullable|string|max:60',
            'form.credit_limit' => 'nullable|numeric|min:0',
            'form.opening_balance' => 'nullable|numeric',
            'form.notes' => 'nullable|string|max:2000',
            'form.is_active' => 'boolean',
        ])['form'];
        $opening = $data['opening_balance'] ?? 0;
        unset($data['opening_balance']);
        $data['credit_limit'] = $data['credit_limit'] ?: 0;
        $data['customer_category_id'] = $data['customer_category_id'] ?: null;

        $this->attempt(function () use ($data, $opening, $parties) {
            DB::transaction(function () use ($data, $opening, $parties) {
                if ($this->editingId) {
                    $customer = Customer::query()->findOrFail($this->editingId);
                    $old = $customer->only(array_keys($data));
                    $customer->update($data);
                    AuditService::log('customer.updated', $customer, $old, $data);
                } else {
                    $customer = Customer::query()->create($data + ['created_by' => auth()->id()]);
                    AuditService::log('customer.created', $customer, null, $data);
                }
                if ((string) (float) $opening !== (string) (float) $parties->openingOf('customer', $customer->id)) {
                    $parties->setCustomerOpening($customer, $opening ?: 0, today()->toDateString());
                }
            });
            $this->showForm = false;
        }, __('Customer saved.'));
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('customers.manage');
        $c = Customer::query()->findOrFail($id);
        $c->update(['is_active' => ! $c->is_active]);
        AuditService::log($c->is_active ? 'customer.activated' : 'customer.deactivated', $c);
        $this->notify(__('Status updated.'));
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['code' => '', 'name' => '', 'name_ar' => '', 'name_en' => '', 'phone' => '', 'phone2' => '', 'email' => '',
            'address' => '', 'city' => '', 'customer_category_id' => '', 'price_tier' => 'selling', 'tax_number' => '',
            'credit_limit' => '0', 'opening_balance' => '0', 'notes' => '', 'is_active' => true];
    }

    private function nextCode(): string
    {
        $last = Customer::withTrashed()->where('code', 'like', 'C%')->orderByDesc('id')->value('code');
        $n = $last && preg_match('/(\d+)$/', $last, $m) ? ((int) $m[1] + 1) : 1;

        return 'C'.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public function render()
    {
        $customers = Customer::query()->select('customers.*')->withBalance()->with('category')
            ->when($this->search !== '', function ($q) {
                $s = trim($this->search);
                $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('name_ar', 'like', "%{$s}%")
                    ->orWhere('code', 'like', "{$s}%")->orWhere('phone', 'like', "%{$s}%")->orWhere('tax_number', 'like', "{$s}%"));
            })
            ->when($this->category !== '', fn ($q) => $q->where('customer_category_id', $this->category))
            ->when($this->status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(25);

        return view('livewire.customers.index', [
            'customers' => $customers,
            'categories' => CustomerCategory::query()->active()->ordered()->get(),
        ])->title(__('Customers'));
    }
}
