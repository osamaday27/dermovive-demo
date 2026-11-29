<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\CustomerTransaction;
use App\Models\LedgerAdjustment;
use App\Models\Supplier;
use App\Models\SupplierTransaction;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/** Opening balances and authorised debit/credit adjustments on customer and supplier accounts. */
class PartyService
{
    public function __construct(private LedgerService $ledger, private DocumentNumberService $numbers)
    {
    }

    /** Positive opening = customer owes us. Can only be set while the customer has no other transactions. */
    public function setCustomerOpening(Customer $customer, mixed $amount, string $date): void
    {
        DB::transaction(function () use ($customer, $amount, $date) {
            $others = CustomerTransaction::query()->where('customer_id', $customer->id)->where('source_type', '!=', 'customer_opening')->exists();
            $existing = CustomerTransaction::query()->where('source_type', 'customer_opening')->where('source_id', $customer->id)->first();
            if ($others && $existing) {
                throw new BusinessException(__('The opening balance cannot be changed after transactions exist. Use an adjustment.'));
            }
            $existing?->delete();
            if (Money::isZero($amount)) {
                return;
            }
            $positive = Money::cmp($amount, 0) > 0;
            $abs = $positive ? Money::round($amount) : Money::sub(0, $amount);
            $this->ledger->customer($customer->id, ['date' => $date, 'type' => 'opening_balance', 'debit' => $positive ? $abs : 0,
                'credit' => $positive ? 0 : $abs, 'source_type' => 'customer_opening', 'source_id' => $customer->id,
                'description' => __('Opening balance')]);
            AuditService::log('customer.opening_balance', $customer, null, ['amount' => $amount]);
        });
    }

    /** Positive opening = we owe the supplier. */
    public function setSupplierOpening(Supplier $supplier, mixed $amount, string $date): void
    {
        DB::transaction(function () use ($supplier, $amount, $date) {
            $others = SupplierTransaction::query()->where('supplier_id', $supplier->id)->where('source_type', '!=', 'supplier_opening')->exists();
            $existing = SupplierTransaction::query()->where('source_type', 'supplier_opening')->where('source_id', $supplier->id)->first();
            if ($others && $existing) {
                throw new BusinessException(__('The opening balance cannot be changed after transactions exist. Use an adjustment.'));
            }
            $existing?->delete();
            if (Money::isZero($amount)) {
                return;
            }
            $positive = Money::cmp($amount, 0) > 0;
            $abs = $positive ? Money::round($amount) : Money::sub(0, $amount);
            $this->ledger->supplier($supplier->id, ['date' => $date, 'type' => 'opening_balance', 'credit' => $positive ? $abs : 0,
                'debit' => $positive ? 0 : $abs, 'source_type' => 'supplier_opening', 'source_id' => $supplier->id,
                'description' => __('Opening balance')]);
            AuditService::log('supplier.opening_balance', $supplier, null, ['amount' => $amount]);
        });
    }

    public function openingOf(string $partyType, int $id): string
    {
        $model = $partyType === 'customer' ? CustomerTransaction::class : SupplierTransaction::class;
        $row = $model::query()->where('source_type', $partyType.'_opening')->where('source_id', $id)->first();
        if (! $row) {
            return '0';
        }

        return $partyType === 'customer' ? Money::sub($row->debit, $row->credit) : Money::sub($row->credit, $row->debit);
    }

    /** Debit or credit note on a party account (requires ledger.adjust permission and a reason). */
    public function adjust(string $partyType, int $partyId, string $direction, mixed $amount, string $date, string $reason): LedgerAdjustment
    {
        if (! in_array($partyType, ['customer', 'supplier'], true) || ! in_array($direction, ['debit', 'credit'], true)) {
            throw new BusinessException(__('Invalid adjustment.'));
        }
        if (Money::cmp($amount, 0) <= 0) {
            throw new BusinessException(__('Amount must be greater than zero.'));
        }
        if (trim($reason) === '') {
            throw new BusinessException(__('A reason is required.'));
        }

        return DB::transaction(function () use ($partyType, $partyId, $direction, $amount, $date, $reason) {
            $adjustment = LedgerAdjustment::query()->create([
                'number' => $this->numbers->next('ledger_adjustment'),
                'party_type' => $partyType,
                'party_id' => $partyId,
                'date' => $date,
                'direction' => $direction,
                'amount' => Money::round($amount),
                'reason' => $reason,
                'created_by' => auth()->id(),
            ]);
            $entry = ['date' => $date, 'type' => $direction.'_adjustment', $direction => $amount, 'source_type' => 'ledger_adjustment',
                'source_id' => $adjustment->id, 'reference' => $adjustment->number, 'description' => $reason];
            $partyType === 'customer' ? $this->ledger->customer($partyId, $entry) : $this->ledger->supplier($partyId, $entry);
            AuditService::log('ledger.adjustment', $adjustment, null, $adjustment->only(['number', 'direction', 'amount']), $reason);

            return $adjustment;
        });
    }
}
