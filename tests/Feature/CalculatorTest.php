<?php

namespace Tests\Feature;

use App\Exceptions\BusinessException;
use App\Services\DocumentCalculator;
use Tests\TestCase;

class CalculatorTest extends TestCase
{
    public function test_vat_and_totals_match_the_sample_invoice(): void
    {
        // 68 x 4 950 = 336 600 HT; TVA 18% = 60 588; TTC = 397 188 (Facture N° 1036).
        $r = DocumentCalculator::calculate([['quantity' => 68, 'unit_price' => 4950, 'vat_rate' => 18]]);
        $this->assertEquals(336600, (float) $r['taxable_total']);
        $this->assertEquals(60588, (float) $r['vat_total']);
        $this->assertEquals(397188, (float) $r['grand_total']);
    }

    public function test_invoice_discount_is_spread_and_rounding_absorbed(): void
    {
        $r = DocumentCalculator::calculate([
            ['quantity' => 1, 'unit_price' => 1000, 'vat_rate' => 18],
            ['quantity' => 1, 'unit_price' => 2000, 'vat_rate' => 18],
            ['quantity' => 1, 'unit_price' => 3001, 'vat_rate' => 0],
        ], 100);
        $shares = array_sum(array_map(fn ($l) => (float) $l['invoice_discount_share'], $r['lines']));
        $this->assertEquals(100, $shares);
        $this->assertEquals(5901, (float) $r['taxable_total']);
        $this->assertEquals((float) $r['taxable_total'] + (float) $r['vat_total'], (float) $r['grand_total']);
    }

    public function test_line_discount_cannot_exceed_line_amount(): void
    {
        $this->expectException(BusinessException::class);
        DocumentCalculator::calculate([['quantity' => 1, 'unit_price' => 100, 'discount_amount' => 150, 'vat_rate' => 18]]);
    }
}
