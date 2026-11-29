<?php

namespace App\Livewire\Settings;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\ExpenseCategory;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Generic manager for the configurable lists (categories, brands, units, reasons, payment methods, accounts...). */
class Lookups extends Component
{
    use InteractsWithUi;

    public const LISTS = [
        'customer_categories' => 'Customer categories',
        'supplier_categories' => 'Supplier categories',
        'product_categories' => 'Product categories',
        'brands' => 'Brands',
        'units' => 'Units',
        'expense_categories' => 'Expense categories',
        'expense_subcategories' => 'Expense subcategories',
        'payment_methods' => 'Payment methods',
        'treasury_accounts' => 'Treasury accounts',
        'return_reasons' => 'Return reasons',
        'adjustment_reasons' => 'Stock adjustment reasons',
    ];

    #[Locked]
    public string $list = 'product_categories';

    public ?int $editingId = null;

    public array $form = [];

    public function mount(?string $list = null): void
    {
        Gate::authorize('settings.manage');
        $this->list = $list && isset(self::LISTS[$list]) ? $list : 'product_categories';
        $this->resetForm();
    }

    public function switchList(string $list): void
    {
        if (isset(self::LISTS[$list])) {
            $this->list = $list;
            $this->resetForm();
        }
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['name_fr' => '', 'name_en' => '', 'name_ar' => '', 'sort_order' => '0', 'is_active' => true,
            'code' => '', 'type' => 'cash', 'account_number' => '', 'treasury_account_id' => '', 'expense_category_id' => ''];
    }

    public function edit(int $id): void
    {
        $row = (array) DB::table($this->list)->find($id);
        $this->resetForm();
        $this->editingId = $id;
        foreach ($this->form as $k => $v) {
            if (array_key_exists($k, $row)) {
                $this->form[$k] = $k === 'is_active' ? (bool) $row[$k] : (string) $row[$k];
            }
        }
    }

    public function save(): void
    {
        Gate::authorize('settings.manage');
        $rules = [
            'form.name_fr' => 'required|string|max:255',
            'form.name_en' => 'required|string|max:255',
            'form.name_ar' => 'required|string|max:255',
            'form.sort_order' => 'nullable|integer|min:0',
            'form.is_active' => 'boolean',
        ];
        if (in_array($this->list, ['payment_methods', 'treasury_accounts'], true)) {
            $rules['form.code'] = ['required', 'alpha_dash', 'max:30', Rule::unique($this->list, 'code')->ignore($this->editingId)];
        }
        if ($this->list === 'payment_methods') {
            $rules['form.treasury_account_id'] = 'required|exists:treasury_accounts,id';
        }
        if ($this->list === 'treasury_accounts') {
            $rules['form.type'] = 'required|in:cash,bank,mobile';
            $rules['form.account_number'] = 'nullable|string|max:100';
        }
        if ($this->list === 'expense_subcategories') {
            $rules['form.expense_category_id'] = 'required|exists:expense_categories,id';
        }
        $data = $this->validate($rules)['form'];
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['updated_at'] = now();

        if ($this->editingId) {
            DB::table($this->list)->where('id', $this->editingId)->update($data);
        } else {
            DB::table($this->list)->insert($data + ['created_at' => now()]);
        }
        AuditService::log('lookup.saved', null, null, ['list' => $this->list, 'id' => $this->editingId] + $data);
        $this->resetForm();
        $this->notify(__('Saved.'));
    }

    public function toggle(int $id): void
    {
        Gate::authorize('settings.manage');
        DB::table($this->list)->where('id', $id)->update(['is_active' => DB::raw('CASE WHEN is_active = 1 THEN 0 ELSE 1 END'), 'updated_at' => now()]);
        $this->notify(__('Status updated.'));
    }

    public function render()
    {
        $loc = in_array(app()->getLocale(), ['ar', 'en', 'fr'], true) ? app()->getLocale() : 'en';

        return view('livewire.settings.lookups', [
            'lists' => self::LISTS,
            'rows' => DB::table($this->list)->orderBy('sort_order')->orderBy('id')->get(),
            'accounts' => DB::table('treasury_accounts')->orderBy('sort_order')->get(['id', "name_{$loc} as name"]),
            'expenseCategories' => ExpenseCategory::query()->ordered()->get(),
            'loc' => $loc,
        ])->title(__('Master data lists'));
    }
}
