<?php

namespace Tests\Unit;

use App\Support\AmountInWords;
use PHPUnit\Framework\TestCase;

class AmountInWordsTest extends TestCase
{
    public function test_french_words_match_the_invoice_example(): void
    {
        $this->assertSame('trois-cent-quatre-vingt-dix-sept mille cent quatre-vingt-huit', AmountInWords::french(397188));
    }

    public function test_french_special_cases(): void
    {
        $this->assertSame('zéro', AmountInWords::french(0));
        $this->assertSame('vingt-et-un', AmountInWords::french(21));
        $this->assertSame('soixante-et-onze', AmountInWords::french(71));
        $this->assertSame('quatre-vingts', AmountInWords::french(80));
        $this->assertSame('quatre-vingt-un', AmountInWords::french(81));
        $this->assertSame('quatre-vingt-dix-neuf', AmountInWords::french(99));
        $this->assertSame('deux-cents', AmountInWords::french(200));
        $this->assertSame('deux-cent-un', AmountInWords::french(201));
        $this->assertSame('mille', AmountInWords::french(1000));
        $this->assertSame('deux-cent mille', AmountInWords::french(200000));
        $this->assertSame('un million deux-cent mille', AmountInWords::french(1200000));
        $this->assertSame('deux millions', AmountInWords::french(2000000));
    }

    public function test_english_words(): void
    {
        $this->assertSame('three hundred ninety-seven thousand one hundred eighty-eight', AmountInWords::english(397188));
    }
}
