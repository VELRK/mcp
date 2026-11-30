<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class InvoiceHelperTest extends TestCase
{
    public function testPublicTokenStableAndVerifiable(): void
    {
        $token = sk_invoice_public_token(101, 'ORD-101');
        $this->assertSame(32, strlen($token));
        $this->assertTrue(sk_invoice_verify_token(101, 'ORD-101', $token));
    }

    public function testVerifyRejectsWrongOrder(): void
    {
        $token = sk_invoice_public_token(101, 'ORD-101');
        $this->assertFalse(sk_invoice_verify_token(102, 'ORD-101', $token));
        $this->assertFalse(sk_invoice_verify_token(101, 'ORD-999', $token));
    }

    public function testVerifyRejectsEmptyAndGarbage(): void
    {
        $this->assertFalse(sk_invoice_verify_token(1, 'X', ''));
        $this->assertFalse(sk_invoice_verify_token(1, 'X', str_repeat('a', 32)));
    }

    public function testPdfEscape(): void
    {
        $this->assertSame('a\\\\b\\(c\\)', sk_invoice_pdf_escape('a\\b(c)'));
    }

    public function testPdfSanitizeReplacesCurrency(): void
    {
        $this->assertStringContainsString('Rs', sk_invoice_pdf_sanitize('Price ₹100'));
    }

    public function testTokenSecretUsesEncryptionKeyNotSiteName(): void
    {
        $secret = sk_invoice_token_secret();
        $this->assertSame(64, strlen($secret));
        $this->assertNotSame(hash('sha256', 'invoice|Talk AI Pilot'), $secret);
    }
}
