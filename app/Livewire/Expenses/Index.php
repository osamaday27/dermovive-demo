<?php

namespace App\Livewire\Expenses;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\ExpenseSubcategory;
use App\Models\PaymentMethod;
use App\Models\Supplier;
use App\Models\TreasuryAccount;
use App\Services\ExpenseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
    public string $status = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public array $files = [];

    public bool $showReverse = false;

    public ?int $reverseId = null;

    public string $reverseReason = '';

    public function mount(): void
    {
        $this->from = $this->from ?: now()->startOfMonth()->toDateString();
        $this->to = $this->to ?: today()->toDateString();
        $this->resetForm();
    }

    public function updating($name): void
    {
        if (! str_starts_with((string) $name, 'form') && $name !== 'files') {
            $this->resetPage();
        }
    }

    public function updatedFormPaymentMethodId($value): void
    {
        $this->form['treasury_account_id'] = PaymentMethod::query()->find($value)?->treasury_account_id ?? $this->form['treasury_account_id'];
    }

    public function updatedFormExpenseCategoryId(): void
    {
        $this->form['expense_subcategory_id'] = '';
    }

    public function create(): void
    {
        Gate::authorize('expenses.manage');
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('expenses.manage');
        $e = Expense::query()->findOrFail($id);
        abort_unless($e->status === 'draft', 403);
        $this->resetForm();
        $this->editingId = $e->id;
        $this->form = array_merge($this->form, $e->only(['expense_category_id', 'expense_subcategory_id', 'description', 'payment_method_id',
            'treasury_account_id', 'supplier_id', 'payee', 'notes']));
        $this->form['date'] = $e->date->toDateString();
        $this->form['amount'] = (string) (float) $e->amount;
        $this->form['vat_amount'] = (string) (float) $e->vat_amount;
        $this->showForm = true;
    }

    public function save(ExpenseService $service, bool $post = false): void
    {
        Gate::authorize('expenses.manage');
        $data = $this->validate([
            'form.date' => 'required|date',
            'form.expense_category_id' => 'required|exists:expense_categories,id',
            'form.expense_subcategory_id' => 'nullable|exists:expense_subcategories,id',
            'form.description' => 'required|string|max:255',
            'form.amount' => 'required|numeric|gt:0',
            'form.vat_amount' => 'nullable|numeric|min:0',
            'form.payment_method_id' => 'nullable|exists:payment_methods,id',
            'form.treasury_account_id' => 'required|exists:treasury_accounts,id',
            'form.supplier_id' => 'nullable|exists:suppliers,id',
            'form.payee' => 'nullable|string|max:255',
            'form.notes' => 'nullable|string|max:2000',
            'files.*' => 'file|max:5120|mimes:pdf,jpg,jpeg,png,webp',
        ])['form'];

        $expense = $this->attempt(function () use ($service, $data, $post) {
            return DB::transaction(function () use ($service, $data, $post) {
                $expense = $service->saveDraft($data, $this->editingId ? Expense::query()->find($this->editingId) : null);
                foreach ($this->files as $file) {
                    $expense->attachments()->create(['path' => $file->store('expense-attachments'), 'original_name' => $file->getClientOriginalName()]);
                }
                if ($post) {
                    $expense = $service->post($expense);
                }

                return $expense;
            });
        }, $post ? __('Expense posted.') : __('Draft saved.'));
        if ($expense) {
            $this->showForm = false;
            $this->files = [];
        }
    }

    public function saveAndPost(ExpenseService $service): void
    {
        $this->save($service, true);
    }

    public function post(int $id, ExpenseService $service): void
    {
        Gate::authorize('expenses.manage');
        $this->attempt(fn () => $service->post(Expense::query()->findOrFail($id)), __('Expense posted.'));
    }

    public function deleteDraft(int $id): void
    {
        Gate::authorize('expenses.manage');
        $e = Expense::query()->findOrFail($id);
        if ($e->status === 'draft') {
            $e->attachments()->delete();
            $e->delete();
            $this->notify(__('Draft deleted.'));
        }
    }

    public function askReverse(int $id): void
    {
        Gate::authorize('expenses.reverse');
        $this->reverseId = $id;
        $this->reverseReason = '';
        $this->showReverse = true;
    }

    public function reverse(ExpenseService $service): void
    {
        Gate::authorize('expenses.reverse');
        $this->validate(['reverseReason' => 'required|string|min:3|max:1000']);
        if ($this->attempt(fn () => $service->reverse(Expense::query()->findOrFail($this->reverseId), $this->reverseReason) ?? true, __('Expense reversed.'))) {
            $this->showReverse = false;
        }
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->files = [];
        $method = PaymentMethod::query()->active()->ordered()->first();
        $this->form = ['date' => today()->toDateString(), 'expense_category_id' => '', 'expense_subcategory_id' => '', 'description' => '',
            'amount' => '', 'vat_amount' => '0', 'payment_method_id' => $method?->id, 'treasury_account_id' => $method?->treasury_account_id,
            'supplier_id' => '', 'payee' => '', 'notes' => ''];
    }

    public function render()
    {
        $s = trim($this->search);
        $base = Expense::query()->whereBetween('date', [$this->from, $this->to])
            ->when($this->category !== '', fn ($q) => $q->where('expense_category_id', $this->category))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', "%{$s}%")->orWhere('description', 'like', "%{$s}%")->orWhere('payee', 'like', "%{$s}%")));

        $total = (clone $base)->where('status', 'posted')->sum('total');
        $expenses = $base->with(['category', 'subcategory', 'account', 'attachments'])->orderByDesc('date')->orderByDesc('id')->paginate(30);

        return view('livewire.expenses.index', [
            'expenses' => $expenses,
            'total' => $total,
            'categories' => ExpenseCategory::query()->active()->ordered()->get(),
            'subcategories' => $this->form['expense_category_id'] ? ExpenseSubcategory::query()->active()->ordered()->where('expense_category_id', $this->form['expense_category_id'])->get() : collect(),
            'methods' => PaymentMethod::query()->active()->ordered()->get(),
            'accounts' => TreasuryAccount::query()->active()->ordered()->get(),
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
        ])->title(__('Expenses'));
    }
}
