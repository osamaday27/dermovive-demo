<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\Receipt;
use App\Models\SalesReturn;
use App\Models\Supplier;
use App\Models\TreasuryAccount;
use App\Services\DocumentRenderer;
use App\Services\StatementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Printable documents. The same Blade template is used for the browser print preview and the PDF,
 * so printed and exported documents are identical. Works fully offline.
 */
class DocumentController extends Controller
{
    public function __construct(private DocumentRenderer $renderer)
    {
    }

    public function show(Request $request, string $type, int $id)
    {
        [$view, $data, $filename] = $this->resolve($request, $type, $id);

        if ($request->boolean('pdf')) {
            return $this->renderer->pdfResponse($view, $data, $filename, $request->boolean('download'));
        }

        return $this->renderer->html($view, $data + ['printMode' => true, 'autoPrint' => $request->boolean('print')]);
    }

    private function resolve(Request $request, string $type, int $id): array
    {
        $format = $request->query('format', setting('default_print_format', 'a4'));

        switch ($type) {
            case 'invoice':
                $invoice = Invoice::query()->with(['customer', 'items.product.unit', 'salesperson', 'allocations.receipt.paymentMethod'])->findOrFail($id);
                $this->authorizeInvoice($invoice);
                $view = match ($format) {
                    'thermal58', 'thermal80' => 'print.invoice-thermal',
                    'delivery' => 'print.delivery-note',
                    default => 'print.invoice-a4',
                };

                return [$view, ['invoice' => $invoice, 'width' => $format === 'thermal58' ? 58 : 80], 'facture-'.($invoice->number ?? 'brouillon')];

            case 'receipt':
                $receipt = Receipt::query()->with(['customer', 'supplier', 'paymentMethod', 'account', 'allocations', 'creator'])->findOrFail($id);
                Gate::authorize('receipts.view');
                $view = str_starts_with($format, 'thermal') ? 'print.receipt-thermal' : 'print.receipt-a4';
                $isCustomer = $receipt->type !== 'supplier_payment';
                $ids = $receipt->allocations->pluck('allocatable_id');
                $docs = $isCustomer ? Invoice::query()->whereIn('id', $ids)->pluck('number', 'id') : PurchaseInvoice::query()->whereIn('id', $ids)->pluck('number', 'id');
                $ledger = app(\App\Services\LedgerService::class);
                $balance = $isCustomer ? $ledger->customerBalance((int) $receipt->customer_id) : $ledger->supplierBalance((int) $receipt->supplier_id);

                return [$view, ['receipt' => $receipt, 'docs' => $docs, 'balance' => $balance, 'width' => $format === 'thermal58' ? 58 : 80], 'recu-'.$receipt->number];

            case 'purchase':
                Gate::authorize('purchases.view');
                $purchase = PurchaseInvoice::query()->with(['supplier', 'items.product'])->findOrFail($id);

                return ['print.purchase-a4', ['purchase' => $purchase], 'achat-'.($purchase->number ?? 'brouillon')];

            case 'expense':
                Gate::authorize('expenses.view');
                $expense = Expense::query()->with(['category', 'subcategory', 'account', 'paymentMethod', 'supplier', 'creator'])->findOrFail($id);

                return ['print.expense-voucher', ['expense' => $expense], 'depense-'.($expense->number ?? 'brouillon')];

            case 'sales-return':
                Gate::authorize('returns.sales');
                $return = SalesReturn::query()->with(['customer', 'invoice', 'items.product', 'reason'])->findOrFail($id);

                return ['print.return-a4', ['return' => $return, 'kind' => 'sales'], 'avoir-'.$return->number];

            case 'purchase-return':
                Gate::authorize('returns.purchases');
                $return = PurchaseReturn::query()->with(['supplier', 'purchaseInvoice', 'items.product', 'reason'])->findOrFail($id);

                return ['print.return-a4', ['return' => $return, 'kind' => 'purchase'], 'retour-'.$return->number];

            case 'customer-statement':
            case 'supplier-statement':
                $isCustomer = $type === 'customer-statement';
                Gate::authorize($isCustomer ? 'statements.customers' : 'statements.suppliers');
                $party = $isCustomer ? Customer::withTrashed()->findOrFail($id) : Supplier::withTrashed()->findOrFail($id);
                $from = $request->query('from', now()->startOfYear()->toDateString());
                $to = $request->query('to', today()->toDateString());
                $statement = app(StatementService::class)->party($isCustomer ? 'customer' : 'supplier', $party->id, $from, $to);

                return ['print.statement', compact('party', 'from', 'to', 'statement', 'isCustomer'), 'releve-'.$party->code];

            case 'treasury-statement':
                Gate::authorize('treasury.view');
                $account = TreasuryAccount::query()->findOrFail($id);
                $from = $request->query('from', now()->startOfMonth()->toDateString());
                $to = $request->query('to', today()->toDateString());
                $statement = app(StatementService::class)->treasury($account->id, $from, $to);

                return ['print.treasury-statement', compact('account', 'from', 'to', 'statement'), 'tresorerie-'.$account->code];
        }

        abort(404);
    }

    private function authorizeInvoice(Invoice $invoice): void
    {
        $user = auth()->user();
        $own = (int) $invoice->created_by === (int) $user->id || (int) $invoice->salesperson_id === (int) $user->id;
        abort_unless($user->hasPermission('sales.view_all') || ($own && $user->hasPermission('sales.create')), 403);
    }
}
