<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class TaxHelperTest extends TestCase
{
    public function testSameStateSplitsCgstSgst(): void
    {
        $settings = ['tax_rate' => 18, 'state_code' => 'TN', 'tax_extras' => []];
        $q = sk_tax_quote(1000.0, $settings, 0, 'Tamil Nadu');
        $this->assertTrue($q['same_state']);
        $this->assertSame(180.0, $q['tax']);
        $this->assertSame(90.0, $q['cgst']);
        $this->assertSame(90.0, $q['sgst']);
        $this->assertSame(0.0, $q['igst']);
    }

    public function testOtherStateUsesIgst(): void
    {
        $settings = ['tax_rate' => 18, 'state_code' => 'TN', 'tax_extras' => []];
        $q = sk_tax_quote(1000.0, $settings, 0, 'Kerala');
        $this->assertFalse($q['same_state']);
        $this->assertSame(180.0, $q['tax']);
        $this->assertSame(0.0, $q['cgst']);
        $this->assertSame(0.0, $q['sgst']);
        $this->assertSame(180.0, $q['igst']);
    }

    public function testExtrasAddToTax(): void
    {
        $settings = [
            'tax_rate' => 10,
            'state_code' => 'TN',
            'tax_extras' => "Cess | 1 | goods\n",
        ];
        $q = sk_tax_quote(1000.0, $settings, 0, 'TN');
        $this->assertSame(110.0, $q['tax']); // 100 GST + 10 cess
        $this->assertCount(1, $q['extras']);
        $this->assertSame(10.0, $q['extras_total']);
    }

    public function testProductTaxRateOverride(): void
    {
        $settings = ['tax_rate' => 18, 'state_code' => 'KA'];
        $q = sk_tax_quote(100.0, $settings, 0, 'KA', [
            ['amount' => 100.0, 'tax_rate' => 5],
        ]);
        $this->assertSame(5.0, $q['rate']);
        $this->assertSame(5.0, $q['tax']);
    }

    public function testParseExtrasText(): void
    {
        $rows = sk_tax_parse_extras("A | 2 | goods\n# skip\nB | 1.5 | order");
        $this->assertCount(2, $rows);
        $this->assertSame('A', $rows[0]['name']);
        $this->assertSame('order', $rows[1]['scope']);
    }
}
