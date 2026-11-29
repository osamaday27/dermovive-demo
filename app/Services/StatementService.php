<?php

namespace App\Services;

use App\Models\CustomerTransaction;
use App\Models\SupplierTransaction;
use App\Models\TreasuryTransaction;
use App\Support\Money;

/**
 * Account statements with opening balance, period lines, running balance and totals.
 * Customer: balance = debit - credit. Supplier: balance = credit - debit. Treasury: in - out.
 */
class StatementService
{
    public function party(string $partyType, int $partyId, string $from, string $to, ?string $search = null): array
    {
        $model = $partyType === 'customer' ? CustomerTransaction::class : SupplierTransaction::class;
        $column = $partyType === 'customer' ? 'customer_id' : 'supplier_id';
        $sign = $partyType === 'customer' ? 1 : -1;

        $before = $model::query()->where($column, $partyId)->where('date', '<', $from)
            ->selectRaw('COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c')->first();
        $opening = $sign === 1 ? Money::sub($before->d, $before->c) : Money::sub($before->c, $before->d);

        $query = $model::query()->where($column, $partyId)->whereBetween('date', [$from, $to])->orderBy('date')->orderBy('id');
        if ($search) {
            $query->where(fn ($q) => $q->where('reference', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
        }

        $running = $opening;
        $totalDebit = '0';
        $totalCredit = '0';
        $rows = [];
        foreach ($query->cursor() as $tx) {
            $running = $sign === 1
                ? Money::add($running, Money::sub($tx->debit, $tx->credit))
                : Money::add($running, Money::sub($tx->credit, $tx->debit));
            $totalDebit = Money::add($totalDebit, $tx->debit);
            $totalCredit = Money::add($totalCredit, $tx->credit);
            $rows[] = [
                'date' => $tx->date->toDateString(),
                'reference' => $tx->reference,
                'type' => $tx->type,
                'source_type' => $tx->source_type,
                'source_id' => $tx->source_id,
                'description' => $tx->description,
                'debit' => $tx->debit,
                'credit' => $tx->credit,
                'balance' => $running,
            ];
        }

        return [
            'opening' => $opening,
            'rows' => $rows,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'closing' => $running,
        ];
    }

    public function treasury(int $accountId, string $from, string $to): array
    {
        $before = TreasuryTransaction::query()->where('treasury_account_id', $accountId)->where('date', '<', $from)
            ->selectRaw('COALESCE(SUM(amount_in),0) i, COALESCE(SUM(amount_out),0) o')->first();
        $opening = Money::sub($before->i, $before->o);
        $running = $opening;
        $in = '0';
        $out = '0';
        $rows = [];
        $query = TreasuryTransaction::query()->where('treasury_account_id', $accountId)->whereBetween('date', [$from, $to])
            ->orderBy('date')->orderBy('id');
        foreach ($query->cursor() as $tx) {
            $running = Money::add($running, Money::sub($tx->amount_in, $tx->amount_out));
            $in = Money::add($in, $tx->amount_in);
            $out = Money::add($out, $tx->amount_out);
            $rows[] = ['date' => $tx->date->toDateString(), 'reference' => $tx->reference, 'type' => $tx->type,
                'description' => $tx->description, 'in' => $tx->amount_in, 'out' => $tx->amount_out, 'balance' => $running];
        }

        return ['opening' => $opening, 'rows' => $rows, 'total_in' => $in, 'total_out' => $out, 'closing' => $running];
    }
}
