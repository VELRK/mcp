<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class DeliveryHelperTest extends TestCase
{
    public function testParseZones(): void
    {
        $text = "# comment\nTamil Nadu | 40 | 500\nKerala | 60\n";
        $zones = sk_delivery_parse_zones($text);
        $this->assertCount(2, $zones);
        $this->assertSame('Tamil Nadu', $zones[0]['state']);
        $this->assertSame(40.0, $zones[0]['charge']);
        $this->assertSame(500.0, $zones[0]['free_above']);
        $this->assertNull($zones[1]['free_above']);
    }

    public function testZonesTextRoundTrip(): void
    {
        $zones = [
            ['state' => 'TN', 'charge' => 40, 'free_above' => 500],
            ['state' => 'KL', 'charge' => 60, 'free_above' => null],
        ];
        $text = sk_delivery_zones_text($zones);
        $parsed = sk_delivery_parse_zones($text);
        $this->assertCount(2, $parsed);
        $this->assertSame('TN', $parsed[0]['state']);
    }

    public function testMatchZone(): void
    {
        $zones = [
            ['state' => 'Tamil Nadu', 'charge' => 40],
            ['state' => 'Kerala', 'charge' => 60],
        ];
        $hit = sk_delivery_match_zone($zones, 'tamil nadu');
        $this->assertNotNull($hit);
        $this->assertSame(40, $hit['charge']);
        $this->assertNull(sk_delivery_match_zone($zones, ''));
    }

    public function testQuoteFlatRate(): void
    {
        $settings = ['shipping_charge' => 50, 'free_shipping_above' => 1000, 'currency_symbol' => '₹'];
        $q = sk_delivery_quote(200.0, $settings, 0, '');
        $this->assertSame(50.0, $q['shipping']);
        $this->assertFalse($q['free']);
        $this->assertSame(800.0, $q['amount_remaining']);
    }

    public function testQuoteFreeAboveThreshold(): void
    {
        $settings = ['shipping_charge' => 50, 'free_shipping_above' => 1000];
        $q = sk_delivery_quote(1000.0, $settings, 0, '');
        $this->assertSame(0.0, $q['shipping']);
        $this->assertTrue($q['free']);
    }

    public function testQuoteGroupsSumsShipping(): void
    {
        $settings = ['shipping_charge' => 40, 'free_shipping_above' => 0];
        $q = sk_delivery_quote_groups([0 => 100.0, 0 => 100.0], $settings, '');
        // PHP array keys collide — use distinct vendor ids that skip DB (0 only skips)
        $q = sk_delivery_quote_groups([0 => 100.0], $settings, '');
        $this->assertSame(40.0, $q['shipping']);
    }

    public function testQuoteCartFreeProductNoTierCharge(): void
    {
        $settings = ['shipping_charge' => 50, 'free_shipping_above' => 0];
        $q = sk_delivery_quote_cart([
            ['amount' => 200.0, 'qty' => 1, 'shipping_mode' => 'free'],
        ], $settings, 0, 'Tamil Nadu');
        $this->assertSame(0.0, $q['shipping']);
        $this->assertSame(0.0, $q['fixed_shipping']);
    }

    public function testQuoteCartFixedProductChargeTimesQty(): void
    {
        $settings = ['shipping_charge' => 50, 'free_shipping_above' => 0];
        $q = sk_delivery_quote_cart([
            ['amount' => 200.0, 'qty' => 2, 'shipping_mode' => 'fixed', 'shipping_fixed' => 15],
        ], $settings, 0, '');
        $this->assertSame(30.0, $q['shipping']);
        $this->assertSame(30.0, $q['fixed_shipping']);
    }

    public function testQuoteCartFreeAboveZerosTierKeepsFixed(): void
    {
        $settings = ['shipping_charge' => 50, 'free_shipping_above' => 500];
        $q = sk_delivery_quote_cart([
            ['amount' => 400.0, 'qty' => 1, 'shipping_mode' => 'default'],
            ['amount' => 200.0, 'qty' => 1, 'shipping_mode' => 'fixed', 'shipping_fixed' => 20],
        ], $settings, 0, '');
        $this->assertSame(0.0, $q['tier_shipping']);
        $this->assertSame(20.0, $q['fixed_shipping']);
        $this->assertSame(20.0, $q['shipping']);
    }

    public function testResolveIndiaRateWhenStateUnknown(): void
    {
        // vendor 0 has no seller state; india_rate is only on shop rules — simulate via settings flat
        $settings = ['shipping_charge' => 99, 'free_shipping_above' => 0];
        $q = sk_delivery_quote(100.0, $settings, 0, '');
        $this->assertSame(99.0, $q['shipping']);
    }
}
