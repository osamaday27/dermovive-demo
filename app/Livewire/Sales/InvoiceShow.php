<?php

namespace App\Livewire\Sales;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\Invoice;
use App\Services\AuditService;
use App\Services\SalesInvoiceService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Component;

class InvoiceShow extends Component
{
    use InteractsWithUi;

    public Invoice $invoice;

    public bool $showCancel = false;

    public string $cancelReason = '';

    public function mount(Invoice $invoice): void
    {
        $user = auth()->user();
        $own = (int) $invoice->created_by === (int) $user->id || (int) $invoice->salesperson_id === (int) $user->id;
        abort_unless($user->hasPermission('sales.view_all') || ($own && $user->hasPermission('sales.create')), 403);
        $this->invoice = $invoice;
    }

    public function cancel(SalesInvoiceService $service): void
    {
        Gate::authorize('sales.cancel');
        $this->validate(['cancelReason' => 'required|string|min:3|max:1000']);
        if ($this->attempt(fn () => $service->cancel($this->invoice, $this->cancelReason) ?? true, __('Invoice cancelled.'))) {
            $this->showCancel = false;
            $this->invoice->refresh();
        }
    }

    public function deleteDraft(SalesInvoiceService $service)
    {
        Gate::authorize('sales.create');
        if ($this->attempt(fn () => $service->deleteDraft($this->invoice) ?? true)) {
            session()->flash('success', __('Draft deleted.'));

            return redirect()->route('invoices.index');
        }

        return null;
    }

    public function createPublicLink(): void
    {
        Gate::authorize('sales.create');
        abort_if($this->invoice->status === 'draft', 403);
        $days = (int) setting('public_links_days', 30);
        $this->invoice->update([
            'public_token' => Str::random(48),
            'public_token_expires_at' => $days > 0 ? now()->addDays($days) : null,
        ]);
        AuditService::log('invoice.public_link_created', $this->invoice);
        $this->notify(__('Share link created.'));
    }

    public function revokePublicLink(): void
    {
        Gate::authorize('sales.create');
        $this->invoice->update(['public_token' => null, 'public_token_expires_at' => null]);
        AuditService::log('invoice.public_link_revoked', $this->invoice);
        $this->notify(__('Share link revoked.'));
    }

    public function render()
    {
        $this->invoice->load(['customer', 'salesperson', 'creator', 'items.product', 'items.batches.batch',
            'allocations.receipt.paymentMethod', 'returns']);
        $inv = $this->invoice;

        $publicUrl = $inv->publicUrl();
        $message = __('Invoice').' '.$inv->number."\n".setting('company_name')."\n"
            .__('Customer').': '.$inv->customer?->name."\n"
            .__('Total TTC').': '.money($inv->grand_total, true)."\n"
            .__('Remaining').': '.money($inv->balanceDue(), true)
            .($publicUrl ? "\n".$publicUrl : '');
        $phone = preg_replace('/\D+/', '', (string) $inv->customer?->phone);
        $whatsapp = 'https://wa.me/'.($phone ?: '').'?text='.rawurlencode($message);

        return view('livewire.sales.invoice-show', [
            'inv' => $inv,
            'publicUrl' => $publicUrl,
            'publicConfigured' => (string) config('dermovive.public_share_url') !== '',
            'whatsapp' => $whatsapp,
        ])->title(__('Invoice').' '.($inv->number ?? __('Draft')));
    }
}
