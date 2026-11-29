<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\TreasuryAccount;
use App\Models\TreasuryEntry;
use App\Models\TreasuryTransaction;
use App\Models\TreasuryTransfer;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Cash / bank / mobile-money movements. Every inflow or outflow is one treasury_transactions row linked to its
 * source document. Transfers between accounts are typed transfer_in / transfer_out and excluded from income
 * and expense reports.
 */
class TreasuryService
{
    public function __construct(private DocumentNumberService $numbers)
    {
    }

    public function record(int $accountId, array $entry): TreasuryTransaction
    {
        $account = TreasuryAccount::query()->find($accountId);
        if (! $account || ! $account->is_active) {
            throw new BusinessException(__('The selected treasury account is not available.'));
        }

        return TreasuryTransaction::query()->create([
            'treasury_account_id' => $accountId,
            'date' => $entry['date'],
            'type' => $entry['type'],
            'amount_in' => Money::round($entry['in'] ?? 0),
            'amount_out' => Money::round($entry['out'] ?? 0),
            'source_type' => $entry['source_type'],
            'source_id' => $entry['source_id'],
            'line_ref' => $entry['line_ref'] ?? 'main',
            'reference' => $entry['reference'] ?? null,
            'description' => $entry['description'] ?? null,
            'created_by' => auth()->id(),
        ]);
    }

    public function balance(int $accountId, ?string $beforeDate = null): string
    {
        $q = TreasuryTransaction::query()->where('treasury_account_id', $accountId);
        if ($beforeDate) {
            $q->where('date', '<', $beforeDate);
        }

        return Money::sub((clone $q)->sum('amount_in'), (clone $q)->sum('amount_out'));
    }

    public function transfer(int $fromId, int $toId, mixed $amount, string $date, ?string $notes = null): TreasuryTransfer
    {
        if ($fromId === $toId) {
            throw new BusinessException(__('Choose two different accounts.'));
        }
        if (Money::cmp($amount, 0) <= 0) {
            throw new BusinessException(__('Amount must be greater than zero.'));
        }

        return DB::transaction(function () use ($fromId, $toId, $amount, $date, $notes) {
            $transfer = TreasuryTransfer::query()->create([
                'number' => $this->numbers->next('treasury_transfer'),
                'date' => $date,
                'from_account_id' => $fromId,
                'to_account_id' => $toId,
                'amount' => Money::round($amount),
                'notes' => $notes,
                'created_by' => auth()->id(),
            ]);
            $this->record($fromId, ['date' => $date, 'type' => 'transfer_out', 'out' => $amount, 'source_type' => 'treasury_transfer',
                'source_id' => $transfer->id, 'line_ref' => 'out', 'reference' => $transfer->number, 'description' => $notes]);
            $this->record($toId, ['date' => $date, 'type' => 'transfer_in', 'in' => $amount, 'source_type' => 'treasury_transfer',
                'source_id' => $transfer->id, 'line_ref' => 'in', 'reference' => $transfer->number, 'description' => $notes]);
            AuditService::log('treasury.transfer', $transfer, null, $transfer->only(['number', 'amount', 'from_account_id', 'to_account_id']));

            return $transfer;
        });
    }

    public function reverseTransfer(TreasuryTransfer $transfer, string $reason): void
    {
        DB::transaction(function () use ($transfer, $reason) {
            $transfer = TreasuryTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            if ($transfer->status !== 'posted') {
                throw new BusinessException(__('This document is already reversed.'));
            }
            $date = today()->toDateString();
            $this->record($transfer->from_account_id, ['date' => $date, 'type' => 'transfer_in', 'in' => $transfer->amount,
                'source_type' => 'treasury_transfer', 'source_id' => $transfer->id, 'line_ref' => 'rev-out', 'reference' => $transfer->number,
                'description' => __('Reversal').': '.$reason]);
            $this->record($transfer->to_account_id, ['date' => $date, 'type' => 'transfer_out', 'out' => $transfer->amount,
                'source_type' => 'treasury_transfer', 'source_id' => $transfer->id, 'line_ref' => 'rev-in', 'reference' => $transfer->number,
                'description' => __('Reversal').': '.$reason]);
            $transfer->update(['status' => 'reversed', 'reversed_at' => now(), 'reverse_reason' => $reason]);
            AuditService::log('treasury.transfer_reversed', $transfer, null, null, $reason);
        });
    }

    /** Opening balance / manual cash in / manual cash out (requires treasury.manage). */
    public function entry(int $accountId, string $kind, mixed $amount, string $date, string $description): TreasuryEntry
    {
        if (! in_array($kind, ['opening', 'cash_in', 'cash_out'], true)) {
            throw new BusinessException(__('Invalid entry type.'));
        }
        if (Money::cmp($amount, 0) <= 0) {
            throw new BusinessException(__('Amount must be greater than zero.'));
        }

        return DB::transaction(function () use ($accountId, $kind, $amount, $date, $description) {
            $entry = TreasuryEntry::query()->create([
                'number' => $this->numbers->next('treasury_entry'),
                'date' => $date,
                'treasury_account_id' => $accountId,
                'kind' => $kind,
                'amount' => Money::round($amount),
                'description' => $description,
                'created_by' => auth()->id(),
            ]);
            $isOut = $kind === 'cash_out';
            $this->record($accountId, ['date' => $date, 'type' => $kind, 'in' => $isOut ? 0 : $amount, 'out' => $isOut ? $amount : 0,
                'source_type' => 'treasury_entry', 'source_id' => $entry->id, 'reference' => $entry->number, 'description' => $description]);
            AuditService::log('treasury.entry', $entry, null, $entry->only(['number', 'kind', 'amount']), $description);

            return $entry;
        });
    }

    public function reverseEntry(TreasuryEntry $entry, string $reason): void
    {
        DB::transaction(function () use ($entry, $reason) {
            $entry = TreasuryEntry::query()->lockForUpdate()->findOrFail($entry->id);
            if ($entry->status !== 'posted') {
                throw new BusinessException(__('This document is already reversed.'));
            }
            $wasOut = $entry->kind === 'cash_out';
            $this->record($entry->treasury_account_id, ['date' => today()->toDateString(), 'type' => $entry->kind.'_reversal',
                'in' => $wasOut ? $entry->amount : 0, 'out' => $wasOut ? 0 : $entry->amount, 'source_type' => 'treasury_entry',
                'source_id' => $entry->id, 'line_ref' => 'reverse', 'reference' => $entry->number, 'description' => __('Reversal').': '.$reason]);
            $entry->update(['status' => 'reversed', 'reversed_at' => now(), 'reverse_reason' => $reason]);
            AuditService::log('treasury.entry_reversed', $entry, null, null, $reason);
        });
    }
}
