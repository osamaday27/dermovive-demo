<?php

namespace App\Livewire\Sales;

use App\Exceptions\BusinessException;
use App\Livewire\Concerns\InteractsWithUi;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\DocumentCalculator;
use App\Services\LedgerService;
use App\Services\SalesInvoiceService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class Pos extends Component
{
    use InteractsWithUi;

    #[Locked]
    public ?int $draftId = null;

    #[Url(as: 'customer')]
    public ?int $customerId = null;

    public string $customerSearch = '';

    public string $date = '';

    public string $orderReference = '';

    public string $notes = '';

    public string $invoiceDiscount = '0';

    public string $search = '';

    public string $category = '';

    /** @var array<int, array{product_id:int, sku:string, name:string, quantity:string, unit_price:string, discount_amount:string, vat_rate:string, available:string}> */
    public array $cart = [];

    /** @var array<int, array{payment_method_id:?int, amount:string, reference:string}> */
    public array $payments = [];

    #[Locked]
    public string $idempotencyKey = '';

    public ?int $lastInvoiceId = null;

    public function mount(?Invoice $invoice = null): void
    {
        Gate::authorize('sales.create');
        $this->date = today()->toDateString();
        $this->idempotencyKey = (string) Str::uuid();
        $this->customerId = $this->customerId ?: ((int) setting('default_customer_id') ?: null);
        $this->resetPayments();

        if ($invoice && $invoice->exists) {
            abort_unless($invoice->status === 'draft', 404);
            $this->draftId = $invoice->id;
            $this->customerId = $invoice->customer_id;
            $this->date = $invoice->date->toDateString();
            $this->orderReference = (string) $invoice->order_reference;
            $this->notes = (string) $invoice->notes;
            $this->invoiceDiscount = (string) (float) $invoice->invoice_discount;
            foreach ($invoice->items()->with('product')->get() as $item) {
                $this->cart[] = $this->line($item->product, (string) (float) $item->quantity, (string) (float) $item->unit_price, (string) (float) $item->discount_amount);
            }
        }
    }

    private function resetPayments(): void
    {
        $cash = PaymentMethod::query()->active()->ordered()->value('id');
        $this->payments = [['payment_method_id' => $cash, 'amount' => '0', 'reference' => '']];
    }

    private function line(Product $product, string $qty = '1', ?string $price = null, string $discount = '0'): array
    {
        $customer = $this->customerId ? Customer::query()->find($this->customerId) : null;
        $available = (string) Product::query()->whereKey($product->id)->withSellableStock()->value('sellable_stock');

        return [
            'product_id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->display_name,
            'quantity' => $qty,
            'unit_price' => $price ?? (string) (float) $product->priceFor($customer),
            'discount_amount' => $discount,
            'vat_rate' => $product->effectiveVatRate(),
            'available' => (string) (float) $available,
        ];
    }

    public function addProduct(int $productId): void
    {
        $product = Product::query()->where('is_active', true)->find($productId);
        if (! $product) {
            return;
        }
        foreach ($this->cart as $i => $l) {
            if ((int) $l['product_id'] === $product->id) {
                $this->cart[$i]['quantity'] = (string) ((float) $l['quantity'] + 1);
                $this->checkStock($i);

                return;
            }
        }
        $line = $this->line($product);
        if ((float) $line['available'] <= 0) {
            $this->notify(__(':product is out of stock.', ['product' => $product->name]), 'error');

            return;
        }
        $this->cart[] = $line;
    }

    /** Enter in the search box: exact barcode / code match adds the product directly (barcode scanners send Enter). */
    public function scan(): void
    {
        $code = trim($this->search);
        if ($code === '') {
            return;
        }
        $product = Product::query()->where('is_active', true)->where(fn ($q) => $q->where('barcode', $code)->orWhere('sku', $code))->first();
        if ($product) {
            $this->addProduct($product->id);
            $this->search = '';
        } else {
            $this->notify(__('No product with this barcode or code.'), 'warning');
        }
    }

    public function updatedCart($value, $key): void
    {
        [$index, $field] = array_pad(explode('.', (string) $key), 2, null);
        if ($field === 'quantity' && isset($this->cart[$index])) {
            $this->checkStock((int) $index);
        }
    }

    private function checkStock(int $i): void
    {
        if ((float) $this->cart[$i]['quantity'] > (float) $this->cart[$i]['available']) {
            $this->notify(__('Only :qty available (not expired) for :product.', ['qty' => qty($this->cart[$i]['available']), 'product' => $this->cart[$i]['name']]), 'warning');
        }
    }

    public function removeLine(int $i): void
    {
        unset($this->cart[$i]);
        $this->cart = array_values($this->cart);
    }

    public function selectCustomer(int $id): void
    {
        $this->customerId = $id;
        $this->customerSearch = '';
        $customer = Customer::query()->find($id);
        foreach ($this->cart as $i => $l) {
            $p = Product::query()->find($l['product_id']);
            if ($p && ! Gate::allows('discount.override')) {
                $this->cart[$i]['unit_price'] = (string) (float) $p->priceFor($customer);
            }
        }
    }

    public function addPayment(): void
    {
        $this->payments[] = ['payment_method_id' => PaymentMethod::query()->active()->ordered()->value('id'), 'amount' => '0', 'reference' => ''];
    }

    public function removePayment(int $i): void
    {
        unset($this->payments[$i]);
        $this->payments = array_values($this->payments) ?: [['payment_method_id' => null, 'amount' => '0', 'reference' => '']];
    }

    public function payFull(): void
    {
        $totals = $this->totals();
        if (! $totals) {
            return;
        }
        $other = '0';
        foreach (array_slice($this->payments, 1) as $p) {
            $other = Money::add($other, $p['amount'] ?: 0);
        }
        $this->payments[0]['amount'] = (string) (float) Money::sub($totals['grand_total'], $other);
    }

    public function newSale(): void
    {
        $this->reset(['cart', 'orderReference', 'notes', 'search', 'draftId', 'lastInvoiceId']);
        $this->invoiceDiscount = '0';
        $this->date = today()->toDateString();
        $this->customerId = (int) setting('default_customer_id') ?: null;
        $this->idempotencyKey = (string) Str::uuid();
        $this->resetPayments();
    }

    private function data(): array
    {
        return [
            'customer_id' => $this->customerId,
            'date' => $this->date,
            'order_reference' => $this->orderReference ?: null,
            'notes' => $this->notes ?: null,
            'invoice_discount' => $this->invoiceDiscount ?: 0,
            'salesperson_id' => auth()->id(),
            'items' => array_map(fn ($l) => [
                'product_id' => $l['product_id'],
                'quantity' => $l['quantity'],
                'unit_price' => $l['unit_price'],
                'discount_amount' => $l['discount_amount'] ?: 0,
            ], $this->cart),
        ];
    }

    private function validateCart(): bool
    {
        $this->validate([
            'customerId' => 'required|exists:customers,id',
            'date' => 'required|date',
            'cart' => 'required|array|min:1',
            'cart.*.quantity' => 'required|numeric|gt:0',
            'cart.*.unit_price' => 'required|numeric|min:0',
            'cart.*.discount_amount' => 'nullable|numeric|min:0',
            'invoiceDiscount' => 'nullable|numeric|min:0',
            'payments.*.amount' => 'nullable|numeric|min:0',
        ], [], ['customerId' => __('Customer'), 'cart' => __('Items')]);

        if (! Gate::allows('discount.override')) {
            $max = (float) setting('max_discount_percent', 10);
            foreach ($this->cart as $l) {
                $product = Product::query()->find($l['product_id']);
                $customer = Customer::query()->find($this->customerId);
                if ($product && Money::cmp($l['unit_price'], $product->priceFor($customer)) !== 0) {
                    $this->notify(__('You are not allowed to change prices.'), 'error');

                    return false;
                }
                $gross = (float) $l['quantity'] * (float) $l['unit_price'];
                if ($gross > 0 && ((float) ($l['discount_amount'] ?: 0)) / $gross * 100 > $max + 0.0001) {
                    $this->notify(__('Discount above :max% requires a manager.', ['max' => $max]), 'error');

                    return false;
                }
            }
            $totals = $this->totals();
            $base = $totals ? (float) $totals['subtotal'] - (float) $totals['line_discount_total'] : 0;
            if ($base > 0 && (float) ($this->invoiceDiscount ?: 0) / $base * 100 > $max + 0.0001) {
                $this->notify(__('Discount above :max% requires a manager.', ['max' => $max]), 'error');

                return false;
            }
        }

        return true;
    }

    public function checkout(SalesInvoiceService $service): void
    {
        Gate::authorize('sales.create');
        if (! $this->validateCart()) {
            return;
        }
        $payments = array_values(array_filter($this->payments, fn ($p) => (float) ($p['amount'] ?: 0) > 0));
        foreach ($payments as $p) {
            if (empty($p['payment_method_id'])) {
                $this->notify(__('Choose a payment method.'), 'error');

                return;
            }
        }

        $invoice = $this->attempt(function () use ($service, $payments) {
            if ($this->draftId) {
                return DB::transaction(function () use ($service, $payments) {
                    $draft = Invoice::query()->findOrFail($this->draftId);
                    $service->saveDraft($this->data(), $draft);

                    return $service->post($draft, $payments);
                });
            }

            return $service->createAndPost($this->data(), $payments, $this->idempotencyKey);
        });

        if ($invoice) {
            $this->notify(__('Invoice :number posted.', ['number' => $invoice->number]));
            $keepCustomer = $this->customerId;
            $this->newSale();
            $this->lastInvoiceId = $invoice->id;
            $this->customerId = $keepCustomer;
        }
    }

    public function saveDraft(SalesInvoiceService $service): void
    {
        if (! $this->validateCart()) {
            return;
        }
        $draft = $this->attempt(fn () => $service->saveDraft($this->data(), $this->draftId ? Invoice::query()->find($this->draftId) : null), __('Draft saved.'));
        if ($draft) {
            $this->draftId = $draft->id;
        }
    }

    private function totals(): ?array
    {
        if (! $this->cart) {
            return null;
        }
        try {
            return DocumentCalculator::calculate(array_map(fn ($l) => [
                'quantity' => $l['quantity'] === '' ? 0 : $l['quantity'],
                'unit_price' => $l['unit_price'] === '' ? 0 : $l['unit_price'],
                'discount_amount' => $l['discount_amount'] ?: 0,
                'vat_rate' => $l['vat_rate'],
            ], $this->cart), $this->invoiceDiscount ?: 0);
        } catch (BusinessException) {
            return null;
        }
    }

    public function render(LedgerService $ledger)
    {
        $s = trim($this->search);
        $products = Product::query()->select('products.*')->withSellableStock()->where('is_active', true)
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('name_ar', 'like', "%{$s}%")
                ->orWhere('sku', 'like', "{$s}%")->orWhere('barcode', $s)))
            ->when($this->category !== '', fn ($q) => $q->where('product_category_id', $this->category))
            ->orderBy('name')->limit(30)->get();

        // Nearest expiry per product (FEFO hint) in one query.
        $expiries = DB::table('product_batches')->whereIn('product_id', $products->pluck('id'))->where('qty_on_hand', '>', 0)
            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()->toDateString()))
            ->groupBy('product_id')->selectRaw('product_id, MIN(expiry_date) e')->pluck('e', 'product_id');

        $customers = [];
        if (mb_strlen(trim($this->customerSearch)) >= 1) {
            $cs = trim($this->customerSearch);
            $customers = Customer::query()->where('is_active', true)
                ->where(fn ($q) => $q->where('name', 'like', "%{$cs}%")->orWhere('code', 'like', "{$cs}%")->orWhere('phone', 'like', "%{$cs}%"))
                ->orderBy('name')->limit(10)->get(['id', 'code', 'name', 'phone']);
        }
        $customer = $this->customerId ? Customer::query()->find($this->customerId) : null;
        $totals = $this->totals();
        $paid = '0';
        foreach ($this->payments as $p) {
            $paid = Money::add($paid, is_numeric($p['amount']) ? $p['amount'] : 0);
        }

        return view('livewire.sales.pos', [
            'products' => $products,
            'expiries' => $expiries,
            'categories' => ProductCategory::query()->active()->ordered()->get(),
            'customers' => $customers,
            'customer' => $customer,
            'customerBalance' => $customer ? $ledger->customerBalance($customer->id) : '0',
            'totals' => $totals,
            'paid' => $paid,
            'remaining' => $totals ? Money::sub($totals['grand_total'], $paid) : '0',
            'methods' => PaymentMethod::query()->active()->ordered()->get(),
            'canEditPrice' => Gate::allows('discount.override'),
            'lastInvoice' => $this->lastInvoiceId ? Invoice::query()->with('customer')->find($this->lastInvoiceId) : null,
        ])->title(__('Sales POS'));
    }
}
