<?php

namespace App\Services;

use App\Models\CustomerTransaction;
use App\Models\SupplierTransaction;
use App\Support\Money;

/**
 * Customer and supplier sub-ledgers: the single source of truth for party balances.
 * Customer: debit increases what the customer owes us. Supplier: credit increases what we owe the supplier.
 * A unique key on (source_type, source_id, line_ref) makes double posting impossible.
 */
class LedgerService
{
    public function customer(int $customerId, array $entry): CustomerTransaction
    {
        return CustomerTransaction::query()->create($this->row($entry) + ['customer_id' => $customerId]);
    }

    public function supplier(int $supplierId, array $entry): SupplierTransaction
    {
        return SupplierTransaction::query()->create($this->row($entry) + ['supplier_id' => $supplierId]);
    }

    /** Positive = customer owes us. */
    public function customerBalance(int $customerId, ?string $beforeDate = null): string
    {
        $q = CustomerTransaction::query()->where('customer_id', $customerId);
        if ($beforeDate) {
            $q->where('date', '<', $beforeDate);
        }

        return Money::sub((clone $q)->sum('debit'), (clone $q)->sum('credit'));
    }

    /** Positive = we owe the supplier. */
    public function supplierBalance(int $supplierId, ?string $beforeDate = null): string
    {
        $q = SupplierTransaction::query()->where('supplier_id', $supplierId);
        if ($beforeDate) {
            $q->where('date', '<', $beforeDate);
        }

        return Money::sub((clone $q)->sum('credit'), (clone $q)->sum('debit'));
    }

    private function row(array $entry): array
    {
        return [
            'date' => $entry['date'],
            'type' => $entry['type'],
            'source_type' => $entry['source_type'],
            'source_id' => $entry['source_id'],
            'line_ref' => $entry['line_ref'] ?? 'main',
            'reference' => $entry['reference'] ?? null,
            'debit' => Money::round($entry['debit'] ?? 0),
            'credit' => Money::round($entry['credit'] ?? 0),
            'description' => $entry['description'] ?? null,
            'created_by' => auth()->id(),
        ];
    }
}
