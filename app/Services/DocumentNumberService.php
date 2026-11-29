<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

/**
 * Gap-free sequential numbering. Must be called inside the posting transaction:
 * the sequence row is locked (SELECT ... FOR UPDATE) until commit, so two users can never get the same number,
 * and a rolled-back posting releases its number.
 */
class DocumentNumberService
{
    public const TYPES = [
        'sales_invoice', 'purchase_invoice', 'customer_receipt', 'supplier_payment', 'expense',
        'sales_return', 'purchase_return', 'stock_adjustment', 'treasury_transfer', 'treasury_entry', 'ledger_adjustment',
    ];

    public function next(string $type): string
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Document numbers must be generated inside a database transaction.');
        }

        $sequence = DocumentSequence::query()->where('type', $type)->lockForUpdate()->first();
        if (! $sequence) {
            throw new BusinessException(__('Numbering sequence ":type" is not configured.', ['type' => $type]));
        }

        $number = $sequence->next_number;
        $sequence->next_number = $number + 1;
        $sequence->save();

        return $sequence->prefix.str_pad((string) $number, (int) $sequence->padding, '0', STR_PAD_LEFT);
    }
}
