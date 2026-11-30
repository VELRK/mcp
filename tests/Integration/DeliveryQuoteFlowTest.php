<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * Multi-step cart shipping quote flow (platform rules, vendor_id=0 — no DB).
 */
final class DeliveryQuoteFlowTest extends TestCase
{
    public function testCartShippingProgressionToFreeDelivery(): void
    {
        $settings = [
            'shipping_charge' => 49,
            'free_shipping_above' => 999,
            'currency_symbol' => '₹',
            'currency_code' => 'INR',
        ];

        $small = sk_delivery_quote(200.0, $settings, 0, '');
        $this->assertSame(49.0, $small['shipping']);
        $this->assertFalse($small['free']);
        $this->assertSame(799.0, $small['amount_remaining']);
        $this->assertStringContainsString('799.00', $small['message']);

        $edge = sk_delivery_quote(998.99, $settings, 0, '');
        $this->assertSame(49.0, $edge['shipping']);

        $free = sk_delivery_quote(999.0, $settings, 0, '');
        $this->assertSame(0.0, $free['shipping']);
        $this->assertTrue($free['free']);
        $this->assertStringContainsString('free delivery', strtolower($free['message']));
    }

    public function testEmptyCartHasNoShippingMessage(): void
    {
        $settings = ['shipping_charge' => 49, 'free_shipping_above' => 999];
        $q = sk_delivery_quote(0.0, $settings, 0, '');
        $this->assertSame(0.0, $q['shipping']);
        $this->assertSame('', $q['message']);
    }
}
