<?php

namespace App\Livewire\Returns;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\Invoice;
use App\Models\ReturnReason;
use App\Models\TreasuryAccount;
use App\Services\ReturnService;
use App\Support\Money;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SalesReturnForm extends Component
{
    use InteractsWithUi;

    #[Url]
    public ?int $invoice = null;

    public string $invoiceSearch = '';

    public string $date = '';

    public ?int $reasonId = null;

    public string $notes = '';

    /** [invoice_item_id => ['quantity' => '', 'condition' => 'resaleable']] */
    public array $lines = [];

    public string $refundAmount = '0';

    public ?int $refundAccountId = null;

    #[Locked]
    public string $idempotencyKey = '';

    public function mount(): void
    {
        Gate::authorize('returns.sales');
        $this->date = today()->toDateString();
        $this->idempotencyKey = (string) Str::uuid();
        $this->refundAccountId = TreasuryAccount::query()->active()->ordered()->value('id');
        if ($this->invoice) {
            $this->loadInvoice($this->invoice);
        }
    }

    public function loadInvoice(int $id): void
    {
        $inv = Invoice::query()->with('items')->find($id);
        if (! $inv || $inv->status !== 'posted') {
            $this->notify(__('Returns are only possible on posted invoices.'), 'error');
            $this->invoice = null;

            return;
        }
        $this->invoice = $inv->id;
        $this->invoiceSearch = '';
        $this->lines = [];
        foreach ($inv->items as $item) {
            $this->lines[$item->id] = ['quantity' => '', 'condition' => 'resaleable'];
        }
    }

    public function returnAll(): void
    {
        $inv = Invoice::query()->with('items')->find($this->invoice);
        foreach ($inv?->items ?? [] as $item) {
            $this->lines[$item->id]['quantity'] = (string) (float) $item->returnableQty();
        }
    }

    public function save(ReturnService $service)
    {
        Gate::authorize('returns.sales');
        $this->validate([
            'invoice' => 'required|exists:invoices,id',
            'date' => 'required|date',
            'reasonId' => 'required|exists:return_reasons,id',
            'lines.*.quantity' => 'nullable|numeric|min:0',
            'lines.*.condition' => 'required|in:resaleable,damaged',
            'refundAmount' => 'nullable|numeric|min:0',
            'refundAccountId' => 'nullable|exists:treasury_accounts,id',
        ], [], ['reasonId' => __('Reason')]);

        $items = [];
        foreach ($this->lines as $itemId => $l) {
            if ((float) ($l['quantity'] ?: 0) > 0) {
                $items[] = ['invoice_item_id' => (int) $itemId, 'quantity' => $l['quantity'], 'condition' => $l['condition']];
            }
        }

        $return = $this->attempt(fn () => $service->salesReturn([
            'invoice_id' => $this->invoice,
            'date' => $this->date,
            'return_reason_id' => $this->reasonId,
            'notes' => $this->notes ?: null,
            'refund_amount' => $this->refundAmount ?: 0,
            'refund_account_id' => $this->refundAccountId,
            'items' => $items,
        ], $this->idempotencyKey));

        if ($return) {
            session()->flash('success', __('Return :number posted.', ['number' => $return->number]));

            return redirect()->route('returns.sales', ['print' => $return->id]);
        }

        return null;
    }

    public function render()
    {
        $inv = $this->invoice ? Invoice::query()->with(['customer', 'items.product'])->find($this->invoice) : null;
        $results = [];
        if (! $inv && mb_strlen(trim($this->invoiceSearch)) >= 1) {
            $s = trim($this->invoiceSearch);
            $results = Invoice::query()->with('customer:id,name')->where('status', 'posted')->where('return_status', '!=', 'full')
                ->where(fn ($q) => $q->where('number', 'like', "%{$s}%")->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$s}%")))
                ->latest('date')->limit(10)->get();
        }
        $estimate = '0';
        if ($inv) {
            foreach ($inv->items as $item) {
                $q = (float) ($this->lines[$item->id]['quantity'] ?? 0);
                if ($q > 0 && (float) $item->quantity > 0) {
                    $estimate = Money::add($estimate, Money::round(Money::div(Money::mul($item->line_total, $q, 6), $item->quantity, 6)));
                }
            }
        }

        return view('livewire.returns.sales-return-form', [
            'inv' => $inv,
            'results' => $results,
            'estimate' => $estimate,
            'reasons' => ReturnReason::query()->active()->ordered()->get(),
            'accounts' => TreasuryAccount::query()->active()->ordered()->get(),
        ])->title(__('New sales return'));
    }
}
