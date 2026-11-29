<?php

namespace App\Livewire\Receipts;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PaymentMethod;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use App\Models\TreasuryAccount;
use App\Services\LedgerService;
use App\Services\ReceiptService;
use App\Support\Money;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Create extends Component
{
    use InteractsWithUi;

    #[Locked]
    public string $type = 'collection'; // collection | supplier_payment

    #[Url]
    public ?int $party = null;

    #[Url]
    public ?int $invoice = null;

    public string $partySearch = '';

    public string $date = '';

    public string $amount = '';

    public ?int $paymentMethodId = null;

    public ?int $accountId = null;

    public string $reference = '';

    public string $description = '';

    public string $notes = '';

    /** [doc_id => amount] */
    public array $alloc = [];

    #[Locked]
    public string $idempotencyKey = '';

    public function mount(string $type = 'collection'): void
    {
        Gate::authorize('receipts.create');
        $this->type = $type === 'supplier_payment' ? 'supplier_payment' : 'collection';
        $this->date = today()->toDateString();
        $this->idempotencyKey = (string) Str::uuid();
        $method = PaymentMethod::query()->active()->ordered()->first();
        $this->paymentMethodId = $method?->id;
        $this->accountId = $method?->treasury_account_id;
        if ($this->invoice && $this->type === 'collection') {
            $inv = Invoice::query()->find($this->invoice);
            if ($inv && $inv->status === 'posted') {
                $this->party = $inv->customer_id;
                $this->amount = (string) (float) $inv->balanceDue();
                $this->alloc[$inv->id] = $this->amount;
            }
        }
    }

    public function updatedPaymentMethodId($value): void
    {
        $this->accountId = PaymentMethod::query()->find($value)?->treasury_account_id ?? $this->accountId;
    }

    public function selectParty(int $id): void
    {
        $this->party = $id;
        $this->partySearch = '';
        $this->alloc = [];
    }

    /** Spread the amount over open documents, oldest first. */
    public function autoAllocate(): void
    {
        $left = Money::round($this->amount ?: 0);
        $this->alloc = [];
        foreach ($this->openDocuments() as $doc) {
            if (Money::cmp($left, 0) <= 0) {
                break;
            }
            $take = Money::min($doc->balanceDue(), $left);
            $this->alloc[$doc->id] = (string) (float) $take;
            $left = Money::sub($left, $take);
        }
    }

    private function openDocuments()
    {
        if (! $this->party) {
            return collect();
        }
        $model = $this->type === 'supplier_payment' ? PurchaseInvoice::class : Invoice::class;
        $col = $this->type === 'supplier_payment' ? 'supplier_id' : 'customer_id';

        return $model::query()->where($col, $this->party)->where('status', 'posted')->whereIn('payment_status', ['unpaid', 'partial'])
            ->orderBy('date')->orderBy('id')->limit(200)->get();
    }

    public function save(ReceiptService $service)
    {
        Gate::authorize('receipts.create');
        $this->validate([
            'party' => 'required|integer',
            'date' => 'required|date',
            'amount' => 'required|numeric|gt:0',
            'paymentMethodId' => 'required|exists:payment_methods,id',
            'accountId' => 'required|exists:treasury_accounts,id',
            'alloc.*' => 'nullable|numeric|min:0',
        ], [], ['party' => $this->type === 'supplier_payment' ? __('Supplier') : __('Customer')]);

        $allocations = [];
        $sum = '0';
        foreach ($this->alloc as $id => $value) {
            if ((float) $value > 0) {
                $allocations[] = ['id' => (int) $id, 'amount' => $value];
                $sum = Money::add($sum, $value);
            }
        }
        if (Money::cmp($sum, $this->amount) > 0) {
            $this->notify(__('Allocations exceed the receipt amount.'), 'error');

            return null;
        }

        $isSupplier = $this->type === 'supplier_payment';
        $receipt = $this->attempt(fn () => $service->record([
            'type' => $this->type,
            'customer_id' => $isSupplier ? null : $this->party,
            'supplier_id' => $isSupplier ? $this->party : null,
            'date' => $this->date,
            'amount' => $this->amount,
            'payment_method_id' => $this->paymentMethodId,
            'treasury_account_id' => $this->accountId,
            'reference' => $this->reference ?: null,
            'description' => $this->description ?: null,
            'notes' => $this->notes ?: null,
            'allocations' => $allocations,
        ], $this->idempotencyKey));

        if ($receipt) {
            session()->flash('success', __('Receipt :number recorded.', ['number' => $receipt->number]));

            return redirect()->route('receipts.index', ['print' => $receipt->id]);
        }

        return null;
    }

    public function render(LedgerService $ledger)
    {
        $isSupplier = $this->type === 'supplier_payment';
        $model = $isSupplier ? Supplier::class : Customer::class;
        $results = [];
        if (! $this->party && mb_strlen(trim($this->partySearch)) >= 1) {
            $s = trim($this->partySearch);
            $results = $model::query()->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "{$s}%")->orWhere('phone', 'like', "%{$s}%"))
                ->orderBy('name')->limit(10)->get(['id', 'code', 'name']);
        }
        $partyModel = $this->party ? $model::query()->find($this->party) : null;
        $balance = $partyModel ? ($isSupplier ? $ledger->supplierBalance($partyModel->id) : $ledger->customerBalance($partyModel->id)) : '0';
        $allocated = '0';
        foreach ($this->alloc as $v) {
            $allocated = Money::add($allocated, is_numeric($v) ? $v : 0);
        }

        return view('livewire.receipts.create', [
            'isSupplier' => $isSupplier,
            'results' => $results,
            'partyModel' => $partyModel,
            'balance' => $balance,
            'documents' => $this->openDocuments(),
            'allocated' => $allocated,
            'unallocated' => Money::sub($this->amount ?: 0, $allocated),
            'methods' => PaymentMethod::query()->active()->ordered()->get(),
            'accounts' => TreasuryAccount::query()->active()->ordered()->get(),
        ])->title($isSupplier ? __('Supplier payment') : __('Customer collection'));
    }
}
