<?php

namespace App\Livewire\Returns;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\PurchaseInvoice;
use App\Models\ReturnReason;
use App\Models\TreasuryAccount;
use App\Services\ReturnService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PurchaseReturnForm extends Component
{
    use InteractsWithUi;

    #[Url]
    public ?int $purchase = null;

    public string $purchaseSearch = '';

    public string $date = '';

    public ?int $reasonId = null;

    public string $notes = '';

    public array $lines = [];

    public string $refundAmount = '0';

    public ?int $refundAccountId = null;

    #[Locked]
    public string $idempotencyKey = '';

    public function mount(): void
    {
        Gate::authorize('returns.purchases');
        $this->date = today()->toDateString();
        $this->idempotencyKey = (string) Str::uuid();
        $this->refundAccountId = TreasuryAccount::query()->active()->ordered()->value('id');
        if ($this->purchase) {
            $this->loadPurchase($this->purchase);
        }
    }

    public function loadPurchase(int $id): void
    {
        $p = PurchaseInvoice::query()->with('items')->find($id);
        if (! $p || $p->status !== 'posted') {
            $this->notify(__('Returns are only possible on posted invoices.'), 'error');
            $this->purchase = null;

            return;
        }
        $this->purchase = $p->id;
        $this->purchaseSearch = '';
        $this->lines = [];
        foreach ($p->items as $item) {
            $this->lines[$item->id] = '';
        }
    }

    public function save(ReturnService $service)
    {
        Gate::authorize('returns.purchases');
        $this->validate([
            'purchase' => 'required|exists:purchase_invoices,id',
            'date' => 'required|date',
            'reasonId' => 'required|exists:return_reasons,id',
            'lines.*' => 'nullable|numeric|min:0',
            'refundAmount' => 'nullable|numeric|min:0',
        ], [], ['reasonId' => __('Reason')]);

        $items = [];
        foreach ($this->lines as $itemId => $q) {
            if ((float) ($q ?: 0) > 0) {
                $items[] = ['purchase_invoice_item_id' => (int) $itemId, 'quantity' => $q];
            }
        }
        $return = $this->attempt(fn () => $service->purchaseReturn([
            'purchase_invoice_id' => $this->purchase,
            'date' => $this->date,
            'return_reason_id' => $this->reasonId,
            'notes' => $this->notes ?: null,
            'refund_amount' => $this->refundAmount ?: 0,
            'refund_account_id' => $this->refundAccountId,
            'items' => $items,
        ], $this->idempotencyKey));

        if ($return) {
            session()->flash('success', __('Return :number posted.', ['number' => $return->number]));

            return redirect()->route('returns.purchases');
        }

        return null;
    }

    public function render()
    {
        $p = $this->purchase ? PurchaseInvoice::query()->with(['supplier', 'items.product', 'items.batch'])->find($this->purchase) : null;
        $results = [];
        if (! $p && mb_strlen(trim($this->purchaseSearch)) >= 1) {
            $s = trim($this->purchaseSearch);
            $results = PurchaseInvoice::query()->with('supplier:id,name')->where('status', 'posted')->where('return_status', '!=', 'full')
                ->where(fn ($q) => $q->where('number', 'like', "%{$s}%")->orWhere('supplier_invoice_number', 'like', "%{$s}%")
                    ->orWhereHas('supplier', fn ($c) => $c->where('name', 'like', "%{$s}%")))
                ->latest('date')->limit(10)->get();
        }

        return view('livewire.returns.purchase-return-form', [
            'p' => $p,
            'results' => $results,
            'reasons' => ReturnReason::query()->active()->ordered()->get(),
            'accounts' => TreasuryAccount::query()->active()->ordered()->get(),
        ])->title(__('New purchase return'));
    }
}
