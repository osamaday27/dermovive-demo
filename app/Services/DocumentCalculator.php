<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Support\Money;
use Brick\Math\BigDecimal;

/**
 * Line and document totals for sales and purchase documents. Used by the POS screen (preview)
 * and by the posting services (authoritative), so both always agree.
 *
 * Per line: gross = qty x price; net = gross - line discount; the document-level discount is spread over lines
 * in proportion to their net amount (the last line absorbs rounding); taxable (HT) = net - share;
 * VAT = taxable x rate; total (TTC) = taxable + VAT. All amounts are rounded to the currency precision.
 */
class DocumentCalculator
{
    /**
     * @param  array<int, array{quantity:mixed, unit_price:mixed, discount_amount?:mixed, vat_rate:mixed}>  $lines
     */
    public static function calculate(array $lines, mixed $documentDiscount = 0): array
    {
        $out = [];
        $subtotal = BigDecimal::zero();
        $lineDiscounts = BigDecimal::zero();
        $netTotal = BigDecimal::zero();

        foreach ($lines as $i => $line) {
            $qty = Money::of($line['quantity'] ?? 0);
            $price = Money::of($line['unit_price'] ?? 0);
            $discount = Money::of(Money::round($line['discount_amount'] ?? 0));
            if ($qty->isNegativeOrZero()) {
                throw new BusinessException(__('Quantity must be greater than zero.'));
            }
            if ($price->isNegative()) {
                throw new BusinessException(__('Price cannot be negative.'));
            }
            $gross = Money::of(Money::round($qty->multipliedBy($price)));
            if ($discount->isNegative() || $discount->isGreaterThan($gross)) {
                throw new BusinessException(__('Line discount must be between zero and the line amount.'));
            }
            $net = $gross->minus($discount);
            $out[$i] = $line + [
                'gross' => (string) $gross,
                'discount_amount' => (string) $discount,
                'net' => (string) $net,
            ];
            $subtotal = $subtotal->plus($gross);
            $lineDiscounts = $lineDiscounts->plus($discount);
            $netTotal = $netTotal->plus($net);
        }

        $docDiscount = Money::of(Money::round($documentDiscount ?: 0));
        if ($docDiscount->isNegative() || $docDiscount->isGreaterThan($netTotal)) {
            throw new BusinessException(__('Invoice discount must be between zero and the invoice amount.'));
        }

        // Spread the document discount proportionally; last line with a net amount takes the rounding remainder.
        $remaining = $docDiscount;
        $keys = array_keys($out);
        $lastKey = null;
        foreach ($keys as $k) {
            if (Money::of($out[$k]['net'])->isPositive()) {
                $lastKey = $k;
            }
        }

        $taxableTotal = BigDecimal::zero();
        $vatTotal = BigDecimal::zero();
        foreach ($keys as $k) {
            $net = Money::of($out[$k]['net']);
            if ($k === $lastKey) {
                $share = $remaining;
            } elseif ($netTotal->isZero()) {
                $share = BigDecimal::zero();
            } else {
                $share = Money::of(Money::round($docDiscount->multipliedBy($net)->dividedBy($netTotal, 8, \Brick\Math\RoundingMode::HALF_UP)));
                $remaining = $remaining->minus($share);
            }
            $taxable = $net->minus($share);
            $vat = Money::of(Money::percent($taxable, $out[$k]['vat_rate'] ?? 0));
            $out[$k]['invoice_discount_share'] = (string) $share;
            $out[$k]['line_subtotal'] = (string) $taxable;
            $out[$k]['vat_amount'] = (string) $vat;
            $out[$k]['line_total'] = (string) $taxable->plus($vat);
            $taxableTotal = $taxableTotal->plus($taxable);
            $vatTotal = $vatTotal->plus($vat);
        }

        return [
            'lines' => $out,
            'subtotal' => (string) $subtotal,
            'line_discount_total' => (string) $lineDiscounts,
            'invoice_discount' => (string) $docDiscount,
            'discount_total' => (string) $lineDiscounts->plus($docDiscount),
            'taxable_total' => (string) $taxableTotal,
            'vat_total' => (string) $vatTotal,
            'grand_total' => (string) $taxableTotal->plus($vatTotal),
        ];
    }
}
