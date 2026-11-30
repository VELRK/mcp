<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * Public invoice link mint + verify flow (HMAC tokens).
 */
final class InvoiceAccessFlowTest extends TestCase
{
    public function testCustomerInvoiceLinkLifecycle(): void
    {
        $orderId = 5001;
        $orderNumber = 'SK-5001';

        $token = sk_invoice_public_token($orderId, $orderNumber);
        $this->assertTrue(sk_invoice_verify_token($orderId, $orderNumber, $token));

        // Attacker changes order id in URL but keeps token
        $this->assertFalse(sk_invoice_verify_token($orderId + 1, $orderNumber, $token));

        // Attacker tries truncated / altered token
        $this->assertFalse(sk_invoice_verify_token($orderId, $orderNumber, substr($token, 0, 31) . '0'));
    }

    public function testTokensDifferAcrossOrders(): void
    {
        $a = sk_invoice_public_token(1, 'A');
        $b = sk_invoice_public_token(2, 'B');
        $this->assertNotSame($a, $b);
    }
}
