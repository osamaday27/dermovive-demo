<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PaymentMethod;
use App\Models\PurchaseInvoice;
use App\Models\Receipt;
use App\Models\ReceiptAllocation;
use App\Models\Supplier;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Customer payments / collections and supplier payments.
 * One receipt = one treasury movement + one ledger line + optional allocations to open invoices.
 * Any unallocated part stays on the party account as an advance (credit balance).
 */
class ReceiptService
{
    public const CUSTOMER_TYPES = ['sale_payment', 'collection'];

    public function __construct(
        private DocumentNumberService $numbers,
        private LedgerService $ledger,
        private TreasuryService $treasury,
    ) {
    }

    public function record(array $data, ?string $idempotencyKey = null): Receipt
    {
        return DB::transaction(fn () => $this->recordInternal($data, $idempotencyKey), 3);
    }

    /**
     * @param  array{type:string, customer_id?:?int, supplier_id?:?int, date:string, amount:mixed, payment_method_id?:?int,
     *               treasury_account_id?:?int, reference?:?string, description?:?string, notes?:?string,
     *               allocations?:array<int, array{id:int, amount:mixed}>, auto_allocate?:bool}  $data
     */
    public function recordInternal(array $data, ?string $idempotencyKey = null): Receipt
    {
        if ($idempotencyKey && ($existing = Receipt::query()->where('idempotency_key', $idempotencyKey)->first())) {
            return $existing;
        }

        $type = $data['type'];
        $isCustomer = in_array($type, self::CUSTOMER_TYPES, true);
        if (! $isCustomer && $type !== 'supplier_payment') {
            throw new BusinessException(__('Invalid receipt type.'));
        }
        $amount = Money::round($data['amount'] ?? 0);
        if (Money::cmp($amount, 0) <= 0) {
            throw new BusinessException(__('Amount must be greater than zero.'));
        }

        $partyId = (int) ($isCustomer ? ($data['customer_id'] ?? 0) : ($data['supplier_id'] ?? 0));
        $party = $isCustomer ? Customer::query()->find($partyId) : Supplier::query()->find($partyId);
        if (! $party) {
            throw new BusinessException($isCustomer ? __('Please select a customer.') : __('Please select a supplier.'));
        }

        $accountId = $data['treasury_account_id'] ?? null;
        if (! $accountId && ! empty($data['payment_method_id'])) {
            $accountId = PaymentMethod::query()->find($data['payment_method_id'])?->treasury_account_id;
        }
        if (! $accountId) {
            throw new BusinessException(__('Please select a treasury account.'));
        }

        $receipt = Receipt::query()->create([
            'number' => $this->numbers->next($isCustomer ? 'customer_receipt' : 'supplier_payment'),
            'type' => $type,
            'date' => $data['date'],
            'customer_id' => $isCustomer ? $partyId : null,
            'supplier_id' => $isCustomer ? null : $partyId,
            'amount' => $amount,
            'payment_method_id' => $data['payment_method_id'] ?? null,
            'treasury_account_id' => $accountId,
            'reference' => $data['reference'] ?? null,
            'description' => $data['description'] ?? null,
            'notes' => $data['notes'] ?? null,
            'idempotency_key' => $idempotencyKey,
            'created_by' => auth()->id(),
        ]);

        $this->allocate($receipt, $isCustomer, $partyId, $amount, $data['allocations'] ?? [], (bool) ($data['auto_allocate'] ?? false));

        $description = $data['description'] ?? ($isCustomer ? __('Payment received') : __('Payment to supplier'));
        if ($isCustomer) {
            $this->ledger->customer($partyId, ['date' => $receipt->date->toDateString(), 'type' => $type, 'credit' => $amount,
                'source_type' => 'receipt', 'source_id' => $receipt->id, 'reference' => $receipt->number, 'description' => $description]);
            $this->treasury->record($accountId, ['date' => $receipt->date->toDateString(), 'type' => $type, 'in' => $amount,
                'source_type' => 'receipt', 'source_id' => $receipt->id, 'reference' => $receipt->number,
                'description' => $description.' - '.$party->name]);
        } else {
            $this->ledger->supplier($partyId, ['date' => $receipt->date->toDateString(), 'type' => $type, 'debit' => $amount,
                'source_type' => 'receipt', 'source_id' => $receipt->id, 'reference' => $receipt->number, 'description' => $description]);
            $this->treasury->record($accountId, ['date' => $receipt->date->toDateString(), 'type' => $type, 'out' => $amount,
                'source_type' => 'receipt', 'source_id' => $receipt->id, 'reference' => $receipt->number,
                'description' => $description.' - '.$party->name]);
        }

        AuditService::log('receipt.posted', $receipt, null, $receipt->only(['number', 'type', 'amount']));

        return $receipt;
    }

    public function reverse(Receipt $receipt, string $reason): void
    {
        DB::transaction(fn () => $this->reverseInternal($receipt, $reason), 3);
    }

    public function reverseInternal(Receipt $receipt, string $reason): void
    {
        if (trim($reason) === '') {
            throw new BusinessException(__('A reason is required.'));
        }
        $receipt = Receipt::query()->lockForUpdate()->findOrFail($receipt->id);
        if ($receipt->status !== 'posted') {
            throw new BusinessException(__('This document is already reversed.'));
        }

        foreach ($receipt->allocations as $allocation) {
            $doc = $this->lockDocument($allocation->allocatable_type, $allocation->allocatable_id);
            $doc->paid_total = Money::sub($doc->paid_total, $allocation->amount);
            self::refreshPaymentStatus($doc);
            $doc->save();
        }

        $date = today()->toDateString();
        $text = __('Reversal').' '.$receipt->number.': '.$reason;
        if ($receipt->isCustomer()) {
            $this->ledger->customer($receipt->customer_id, ['date' => $date, 'type' => 'receipt_reversal', 'debit' => $receipt->amount,
                'source_type' => 'receipt', 'source_id' => $receipt->id, 'line_ref' => 'reverse', 'reference' => $receipt->number, 'description' => $text]);
            $this->treasury->record($receipt->treasury_account_id, ['date' => $date, 'type' => 'receipt_reversal', 'out' => $receipt->amount,
                'source_type' => 'receipt', 'source_id' => $receipt->id, 'line_ref' => 'reverse', 'reference' => $receipt->number, 'description' => $text]);
        } else {
            $this->ledger->supplier($receipt->supplier_id, ['date' => $date, 'type' => 'payment_reversal', 'credit' => $receipt->amount,
                'source_type' => 'receipt', 'source_id' => $receipt->id, 'line_ref' => 'reverse', 'reference' => $receipt->number, 'description' => $text]);
            $this->treasury->record($receipt->treasury_account_id, ['date' => $date, 'type' => 'payment_reversal', 'in' => $receipt->amount,
                'source_type' => 'receipt', 'source_id' => $receipt->id, 'line_ref' => 'reverse', 'reference' => $receipt->number, 'description' => $text]);
        }

        $receipt->update(['status' => 'reversed', 'reversed_at' => now(), 'reverse_reason' => $reason, 'reversed_by' => auth()->id()]);
        AuditService::log('receipt.reversed', $receipt, ['status' => 'posted'], ['status' => 'reversed'], $reason);
    }

    public static function refreshPaymentStatus(Model $doc): void
    {
        $due = Money::sub(Money::sub($doc->grand_total, $doc->returned_total), $doc->paid_total);
        if (Money::cmp($due, 0) <= 0) {
            $doc->payment_status = 'paid';
        } elseif (Money::cmp($doc->paid_total, 0) > 0) {
            $doc->payment_status = 'partial';
        } else {
            $doc->payment_status = 'unpaid';
        }
    }

    private function allocate(Receipt $receipt, bool $isCustomer, int $partyId, string $amount, array $allocations, bool $auto): void
    {
        $docType = $isCustomer ? 'invoice' : 'purchase_invoice';
        $left = $amount;

        if ($auto) {
            $model = $isCustomer ? Invoice::class : PurchaseInvoice::class;
            $partyColumn = $isCustomer ? 'customer_id' : 'supplier_id';
            $allocations = [];
            $open = $model::query()->where($partyColumn, $partyId)->where('status', 'posted')
                ->whereIn('payment_status', ['unpaid', 'partial'])->orderBy('date')->orderBy('id')->get(['id']);
            foreach ($open as $doc) {
                $allocations[] = ['id' => $doc->id, 'amount' => null];
            }
        }

        foreach ($allocations as $row) {
            if (Money::cmp($left, 0) <= 0) {
                break;
            }
            $doc = $this->lockDocument($docType, (int) $row['id']);
            $partyColumn = $isCustomer ? 'customer_id' : 'supplier_id';
            if ((int) $doc->{$partyColumn} !== $partyId || $doc->status !== 'posted') {
                throw new BusinessException(__('Document :number cannot receive this payment.', ['number' => $doc->number]));
            }
            $due = $doc->balanceDue();
            $requested = $row['amount'] === null || $row['amount'] === '' ? Money::min($due, $left) : Money::round($row['amount']);
            if (Money::cmp($requested, 0) <= 0) {
                continue;
            }
            if (Money::cmp($requested, $due) > 0) {
                throw new BusinessException(__('Allocation exceeds the amount due on :number.', ['number' => $doc->number]));
            }
            if (Money::cmp($requested, $left) > 0) {
                throw new BusinessException(__('Allocations exceed the receipt amount.'));
            }

            ReceiptAllocation::query()->create([
                'receipt_id' => $receipt->id,
                'allocatable_type' => $docType,
                'allocatable_id' => $doc->id,
                'amount' => $requested,
            ]);
            $doc->paid_total = Money::add($doc->paid_total, $requested);
            self::refreshPaymentStatus($doc);
            $doc->save();
            $left = Money::sub($left, $requested);
        }
    }

    private function lockDocument(string $type, int $id): Invoice|PurchaseInvoice
    {
        $model = $type === 'invoice' ? Invoice::class : PurchaseInvoice::class;

        return $model::query()->lockForUpdate()->findOrFail($id);
    }
}
