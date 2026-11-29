<?php

namespace App\Support;

/**
 * Converts an integer amount to words (French or English) for the "Montant" line of invoices and receipts.
 * Example (fr): 397188 => "Trois-cent-quatre-vingt-dix-sept mille cent quatre-vingt-huit".
 */
final class AmountInWords
{
    private const FR_UNITS = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix',
        'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf'];

    private const FR_TENS = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante'];

    private const EN_UNITS = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten',
        'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];

    private const EN_TENS = [2 => 'twenty', 3 => 'thirty', 4 => 'forty', 5 => 'fifty', 6 => 'sixty', 7 => 'seventy', 8 => 'eighty', 9 => 'ninety'];

    public static function make(mixed $amount, string $locale = 'fr', ?string $currency = null): string
    {
        $value = (int) round((float) (string) Money::of($amount));
        $currency ??= (string) setting('currency_words', 'Francs CFA');
        $words = $locale === 'en' ? self::english($value) : self::french($value);

        return mb_strtoupper(mb_substr($words, 0, 1)).mb_substr($words, 1).($currency !== '' ? ' '.$currency : '');
    }

    public static function french(int $n): string
    {
        if ($n === 0) {
            return 'zéro';
        }
        if ($n < 0) {
            return 'moins '.self::french(-$n);
        }

        $parts = [];
        $scales = [1_000_000_000 => ['milliard', 'milliards'], 1_000_000 => ['million', 'millions']];
        foreach ($scales as $size => [$one, $many]) {
            if ($n >= $size) {
                $count = intdiv($n, $size);
                $parts[] = self::frBelowThousand($count, false).' '.($count > 1 ? $many : $one);
                $n %= $size;
            }
        }
        if ($n >= 1000) {
            $count = intdiv($n, 1000);
            $parts[] = $count === 1 ? 'mille' : self::frBelowThousand($count, false).' mille';
            $n %= 1000;
        }
        if ($n > 0) {
            $parts[] = self::frBelowThousand($n, true);
        }

        return implode(' ', $parts);
    }

    /** $final: true when nothing follows (controls the plural "s" of cent / quatre-vingt). */
    private static function frBelowThousand(int $n, bool $final): string
    {
        $hundreds = intdiv($n, 100);
        $rest = $n % 100;
        $out = [];
        if ($hundreds > 0) {
            if ($hundreds === 1) {
                $out[] = 'cent';
            } else {
                $out[] = self::FR_UNITS[$hundreds].'-'.($rest === 0 && $final ? 'cents' : 'cent');
            }
        }
        if ($rest > 0) {
            $out[] = self::frBelowHundred($rest, $final);
        }

        // Matches the company's invoices: "trois-cent-quatre-vingt-dix-sept" but "cent quatre-vingt-huit".
        return implode($hundreds === 1 ? ' ' : '-', $out);
    }

    private static function frBelowHundred(int $n, bool $final): string
    {
        if ($n < 20) {
            return self::FR_UNITS[$n];
        }
        $tens = intdiv($n, 10);
        $unit = $n % 10;

        if ($tens === 7 || $tens === 9) {
            $base = $tens === 7 ? 'soixante' : 'quatre-vingt';
            $sub = 10 + $unit;
            $joiner = ($tens === 7 && $unit === 1) ? '-et-' : '-';

            return $base.$joiner.self::FR_UNITS[$sub];
        }
        if ($tens === 8) {
            return $unit === 0 ? ($final ? 'quatre-vingts' : 'quatre-vingt') : 'quatre-vingt-'.self::FR_UNITS[$unit];
        }
        $word = self::FR_TENS[$tens];
        if ($unit === 0) {
            return $word;
        }

        return $word.($unit === 1 ? '-et-un' : '-'.self::FR_UNITS[$unit]);
    }

    public static function english(int $n): string
    {
        if ($n === 0) {
            return 'zero';
        }
        if ($n < 0) {
            return 'minus '.self::english(-$n);
        }
        $parts = [];
        foreach ([1_000_000_000 => 'billion', 1_000_000 => 'million', 1000 => 'thousand'] as $size => $word) {
            if ($n >= $size) {
                $parts[] = self::enBelowThousand(intdiv($n, $size)).' '.$word;
                $n %= $size;
            }
        }
        if ($n > 0) {
            $parts[] = self::enBelowThousand($n);
        }

        return implode(' ', $parts);
    }

    private static function enBelowThousand(int $n): string
    {
        $out = [];
        if ($n >= 100) {
            $out[] = self::EN_UNITS[intdiv($n, 100)].' hundred';
            $n %= 100;
        }
        if ($n >= 20) {
            $out[] = self::EN_TENS[intdiv($n, 10)].($n % 10 ? '-'.self::EN_UNITS[$n % 10] : '');
        } elseif ($n > 0) {
            $out[] = self::EN_UNITS[$n];
        }

        return implode(' ', $out);
    }
}
