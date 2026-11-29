<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Exact decimal arithmetic for money and quantities (no floats).
 * All methods accept strings/ints/numeric values and return normalized strings.
 */
final class Money
{
    public static function of(mixed $value): BigDecimal
    {
        if ($value instanceof BigDecimal) {
            return $value;
        }
        if ($value === null || $value === '') {
            return BigDecimal::zero();
        }
        if (is_float($value)) {
            $value = number_format($value, 6, '.', '');
        }

        $value = str_replace(["\u{00A0}", ' '], '', trim((string) $value));
        if (preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $value) === 1) {
            $value = str_replace(',', '', $value);   // thousands separator: 4,950 or 1,234,567.50
        } elseif (preg_match('/^-?\d+,\d+$/', $value) === 1) {
            $value = str_replace(',', '.', $value); // decimal comma: 12,5
        }

        return BigDecimal::of($value === '' || $value === '-' ? '0' : $value);
    }

    /** Number of decimals used for amounts of the configured currency (Francs CFA = 0). */
    public static function decimals(): int
    {
        return (int) setting('money_decimals', '0');
    }

    /** Round an amount to the currency precision. */
    public static function round(mixed $value, ?int $scale = null): string
    {
        $scale ??= self::decimals();

        return (string) self::of($value)->toScale($scale, RoundingMode::HALF_UP)->toScale(max($scale, 2));
    }

    public static function add(mixed ...$values): string
    {
        $sum = BigDecimal::zero();
        foreach ($values as $v) {
            $sum = $sum->plus(self::of($v));
        }

        return (string) ($sum->getScale() < 2 ? $sum->toScale(2) : $sum);
    }

    public static function sub(mixed $a, mixed $b, int $scale = 2): string
    {
        return (string) self::of($a)->minus(self::of($b))->toScale($scale, RoundingMode::HALF_UP);
    }

    public static function mul(mixed $a, mixed $b, int $scale = 2): string
    {
        return (string) self::of($a)->multipliedBy(self::of($b))->toScale($scale, RoundingMode::HALF_UP);
    }

    public static function div(mixed $a, mixed $b, int $scale = 4): string
    {
        $divisor = self::of($b);
        if ($divisor->isZero()) {
            return (string) BigDecimal::zero()->toScale($scale);
        }

        return (string) self::of($a)->dividedBy($divisor, $scale, RoundingMode::HALF_UP);
    }

    /** amount * rate / 100, rounded to currency precision. */
    public static function percent(mixed $amount, mixed $rate): string
    {
        return self::round(self::of($amount)->multipliedBy(self::of($rate))->dividedBy(100, 6, RoundingMode::HALF_UP));
    }

    public static function cmp(mixed $a, mixed $b): int
    {
        return self::of($a)->compareTo(self::of($b));
    }

    public static function isZero(mixed $v): bool
    {
        return self::of($v)->isZero();
    }

    public static function max(mixed $a, mixed $b): string
    {
        return self::cmp($a, $b) >= 0 ? (string) self::of($a) : (string) self::of($b);
    }

    public static function min(mixed $a, mixed $b): string
    {
        return self::cmp($a, $b) <= 0 ? (string) self::of($a) : (string) self::of($b);
    }

    /** Display an amount using currency decimals and thousands separator from settings. */
    public static function format(mixed $value, bool $withCurrency = false): string
    {
        $decimals = self::decimals();
        $rounded = self::of($value)->toScale($decimals, RoundingMode::HALF_UP);
        $text = number_format((float) (string) $rounded, $decimals, setting('decimal_separator', '.'), setting('thousands_separator', ','));

        return $withCurrency ? $text.' '.setting('currency_symbol', 'FCFA') : $text;
    }

    /** Display a quantity without useless trailing zeros. */
    public static function qty(mixed $value): string
    {
        $v = self::of($value)->stripTrailingZeros();

        return $v->getScale() <= 0 ? (string) $v->toScale(0) : (string) $v;
    }
}
