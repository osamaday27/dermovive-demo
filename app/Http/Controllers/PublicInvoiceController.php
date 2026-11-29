<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\DocumentRenderer;

/**
 * Read-only public view of one invoice through an unguessable token (no internal IDs exposed).
 * Only reachable from outside when the application is deployed on a public domain or secure tunnel.
 */
class PublicInvoiceController extends Controller
{
    public function __construct(private DocumentRenderer $renderer)
    {
    }

    public function show(string $token)
    {
        $invoice = $this->find($token);

        return $this->renderer->html('print.invoice-a4', ['invoice' => $invoice, 'printMode' => true, 'autoPrint' => false, 'publicMode' => true]);
    }

    public function pdf(string $token)
    {
        $invoice = $this->find($token);

        return $this->renderer->pdfResponse('print.invoice-a4', ['invoice' => $invoice, 'publicMode' => true], 'facture-'.$invoice->number, true);
    }

    private function find(string $token): Invoice
    {
        abort_if(strlen($token) < 32, 404);
        $invoice = Invoice::query()->with(['customer', 'items.product.unit', 'allocations.receipt.paymentMethod'])
            ->where('public_token', $token)->where('status', '!=', 'draft')->first();
        abort_unless($invoice, 404);
        abort_if($invoice->public_token_expires_at && $invoice->public_token_expires_at->isPast(), 410);

        return $invoice;
    }
}
