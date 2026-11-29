<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Expense;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class ExpenseService
{
    public function __construct(private DocumentNumberService $numbers, private TreasuryService $treasury)
    {
    }

    public function saveDraft(array $data, ?Expense $expense = null): Expense
    {
        if ($expense && $expense->status !== 'draft') {
            throw new BusinessException(__('Posted documents cannot be edited.'));
        }
        $amount = Money::round($data['amount'] ?? 0);
        $vatAmount = Money::round($data['vat_amount'] ?? 0);
        if (Money::cmp($amount, 0) <= 0) {
            throw new BusinessException(__('Amount must be greater than zero.'));
        }
        $values = [
            'date' => $data['date'],
            'expense_category_id' => $data['expense_category_id'],
            'expense_subcategory_id' => $data['expense_subcategory_id'] ?: null,
            'description' => $data['description'],
            'amount' => $amount,
            'vat_amount' => $vatAmount,
            'total' => Money::add($amount, $vatAmount),
            'payment_method_id' => $data['payment_method_id'] ?: null,
            'treasury_account_id' => $data['treasury_account_id'],
            'supplier_id' => $data['supplier_id'] ?: null,
            'payee' => $data['payee'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
        if ($expense) {
            $expense->update($values);

            return $expense;
        }

        return Expense::query()->create($values + ['status' => 'draft', 'created_by' => auth()->id()]);
    }

    /** Posting creates exactly one treasury outflow (unique per expense). */
    public function post(Expense $expense): Expense
    {
        return DB::transaction(function () use ($expense) {
            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->id);
            if ($expense->status !== 'draft') {
                throw new BusinessException(__('Only draft documents can be posted.'));
            }
            $number = $this->numbers->next('expense');
            $expense->update(['number' => $number, 'status' => 'posted', 'posted_at' => now()]);
            $this->treasury->record($expense->treasury_account_id, ['date' => $expense->date->toDateString(), 'type' => 'expense',
                'out' => $expense->total, 'source_type' => 'expense', 'source_id' => $expense->id, 'reference' => $number,
                'description' => $expense->description]);
            AuditService::log('expense.posted', $expense, null, $expense->only(['number', 'total']));

            return $expense;
        });
    }

    public function reverse(Expense $expense, string $reason): void
    {
        if (trim($reason) === '') {
            throw new BusinessException(__('A reason is required.'));
        }
        DB::transaction(function () use ($expense, $reason) {
            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->id);
            if ($expense->status !== 'posted') {
                throw new BusinessException(__('Only posted documents can be reversed.'));
            }
            $this->treasury->record($expense->treasury_account_id, ['date' => today()->toDateString(), 'type' => 'expense_reversal',
                'in' => $expense->total, 'source_type' => 'expense', 'source_id' => $expense->id, 'line_ref' => 'reverse',
                'reference' => $expense->number, 'description' => __('Reversal').': '.$reason]);
            $expense->update(['status' => 'reversed', 'reversed_at' => now(), 'reverse_reason' => $reason]);
            AuditService::log('expense.reversed', $expense, ['status' => 'posted'], ['status' => 'reversed'], $reason);
        });
    }
}
