<?php

namespace App\Livewire\Purchases;

use App\Exceptions\BusinessException;
use App\Livewire\Concerns\InteractsWithUi;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use App\Models\TreasuryAccount;
use App\Services\DocumentCalculator;
use App\Services\PurchaseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Form extends Component
{
    use InteractsWithUi;

    #[Locked]
    public ?int $purchaseId = null;

    public ?int $supplierId = null;

    public string $supplierSearch = '';

    public string $date = '';

    public string $supplierInvoiceNumber = '';

    public string $notes = '';

    public string $discount = '0';

    public string $productSearch = '';

    public array $items = [];

    public string $payAmount = '0';

    public ?int $paymentMethodId = null;

    public ?int $accountId = null;

    public string $payReference = '';

    public function mount(?PurchaseInvoice $purchase = null): void
    {
        Gate::authorize('purchases.manage');
        $this->date = today()->toDateString();
        $method = PaymentMethod::query()->active()->ordered()->first();
        $this->paymentMethodId = $method?->id;
        $this->accountId = $method?->treasury_account_id;

        if ($purchase && $purchase->exists) {
            abort_unless($purchase->status === 'draft', 404);
            $this->purchaseId = $purchase->id;
            $this->supplierId = $purchase->supplier_id;
            $this->date = $purchase->date->toDateString();
            $this->supplierInvoiceNumber = (string) $purchase->supplier_invoice_number;
            $this->notes = (string) $purchase->notes;
            foreach ($purchase->items()->with('product')->get() as $i) {
                $this->items[] = ['product_id' => $i->product_id, 'label' => $i->product?->sku.' — '.$i->product?->name,
                    'quantity' => (string) (float) $i->quantity, 'unit_cost' => (string) (float) $i->unit_cost,
                    'discount_amount' => (string) (float) $i->discount_amount, 'vat_rate' => (string) (float) $i->vat_rate,
                    'batch_number' => (string) $i->batch_number, 'expiry_date' => $i->expiry_date?->toDateString() ?? '',
                    'manufacture_date' => $i->manufacture_date?->toDateString() ?? ''];
            }
        }
    }

    public function updatedPaymentMethodId($value): void
    {
        $this->accountId = PaymentMethod::query()->find($value)?->treasury_account_id ?? $this->accountId;
    }

    public function selectSupplier(int $id): void
    {
        $this->supplierId = $id;
        $this->supplierSearch = '';
    }

    public function addProduct(int $id): void
    {
        $p = Product::query()->findOrFail($id);
        $this->items[] = ['product_id' => $p->id, 'label' => $p->sku.' — '.$p->name, 'quantity' => '1',
            'unit_cost' => (string) (float) $p->purchase_price, 'discount_amount' => '0', 'vat_rate' => $p->effectiveVatRate(),
            'batch_number' => '', 'expiry_date' => '', 'manufacture_date' => ''];
        $this->productSearch = '';
    }

    public function removeItem(int $i): void
    {
        unset($this->items[$i]);
        $this->items = array_values($this->items);
    }

    private function payload(): array
    {
        return [
            'supplier_id' => $this->supplierId,
            'date' => $this->date,
            'supplier_invoice_number' => $this->supplierInvoiceNumber ?: null,
            'notes' => $this->notes ?: null,
            'discount' => $this->discount ?: 0,
            'items' => $this->items,
        ];
    }

    private function validateForm(): void
    {
        $this->validate([
            'supplierId' => 'required|exists:suppliers,id',
            'date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
            'items.*.vat_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.expiry_date' => 'nullable|date',
            'items.*.manufacture_date' => 'nullable|date',
            'discount' => 'nullable|numeric|min:0',
            'payAmount' => 'nullable|numeric|min:0',
        ], [], ['supplierId' => __('Supplier')]);
    }

    public function saveDraft(PurchaseService $service)
    {
        $this->validateForm();
        $purchase = $this->attempt(fn () => $service->saveDraft($this->payload(), $this->purchaseId ? PurchaseInvoice::query()->find($this->purchaseId) : null), __('Draft saved.'));
        if ($purchase) {
            $this->purchaseId = $purchase->id;
        }
    }

    public function post(PurchaseService $service)
    {
        $this->validateForm();
        foreach ($this->items as $i => $item) {
            if (trim((string) $item['batch_number']) === '' && empty($item['expiry_date'])) {
                // Allowed (a batch number is generated), but warn for expiring goods.
                continue;
            }
        }
        $purchase = $this->attempt(function () use ($service) {
            return DB::transaction(function () use ($service) {
                $draft = $service->saveDraft($this->payload(), $this->purchaseId ? PurchaseInvoice::query()->find($this->purchaseId) : null);

                return $service->post($draft, (float) $this->payAmount > 0 ? [
                    'amount' => $this->payAmount, 'payment_method_id' => $this->paymentMethodId,
                    'treasury_account_id' => $this->accountId, 'reference' => $this->payReference ?: null,
                ] : null);
            });
        });
        if ($purchase) {
            session()->flash('success', __('Purchase :number posted.', ['number' => $purchase->number]));

            return redirect()->route('purchases.show', $purchase);
        }

        return null;
    }

    public function render()
    {
        $suppliers = [];
        if (! $this->supplierId && mb_strlen(trim($this->supplierSearch)) >= 1) {
            $s = trim($this->supplierSearch);
            $suppliers = Supplier::query()->where('is_active', true)->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "{$s}%"))
                ->orderBy('name')->limit(10)->get(['id', 'code', 'name']);
        }
        $products = [];
        if (mb_strlen(trim($this->productSearch)) >= 1) {
            $s = trim($this->productSearch);
            $products = Product::query()->where('is_active', true)->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "{$s}%")->orWhere('barcode', $s))
                ->orderBy('name')->limit(10)->get(['id', 'sku', 'name']);
        }
        $totals = null;
        if ($this->items) {
            try {
                $totals = DocumentCalculator::calculate(array_map(fn ($i) => ['quantity' => $i['quantity'] ?: 0, 'unit_price' => $i['unit_cost'] ?: 0,
                    'discount_amount' => $i['discount_amount'] ?: 0, 'vat_rate' => $i['vat_rate'] ?: 0], $this->items), $this->discount ?: 0);
            } catch (BusinessException) {
                $totals = null;
            }
        }

        return view('livewire.purchases.form', [
            'supplier' => $this->supplierId ? Supplier::query()->find($this->supplierId) : null,
            'suppliers' => $suppliers,
            'products' => $products,
            'totals' => $totals,
            'methods' => PaymentMethod::query()->active()->ordered()->get(),
            'accounts' => TreasuryAccount::query()->active()->ordered()->get(),
        ])->title($this->purchaseId ? __('Edit purchase draft') : __('New purchase invoice'));
    }
}
