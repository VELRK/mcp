<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class WaAddressFlowHelperTest extends TestCase
{
    protected function setUp(): void
    {
        putenv('WA_CLOUD_APP_SECRET=phpunit-wa-app-secret-32chars!!!!');
        $_ENV['WA_CLOUD_APP_SECRET'] = 'phpunit-wa-app-secret-32chars!!!!';
    }

    public function testTokenRoundTrip(): void
    {
        $token = sk_wa_address_flow_token(5, '+91 98765 43210', 'create', 0);
        $this->assertNotSame('', $token);
        $parsed = sk_wa_address_flow_token_parse($token);
        $this->assertSame(5, $parsed['vendor_id']);
        $this->assertSame('919876543210', $parsed['peer']);
        $this->assertSame('create', $parsed['mode']);
        $this->assertSame(0, $parsed['address_id']);
    }

    public function testEditModePreserved(): void
    {
        $token = sk_wa_address_flow_token(3, '919999999999', 'edit', 12);
        $parsed = sk_wa_address_flow_token_parse($token);
        $this->assertSame('edit', $parsed['mode']);
        $this->assertSame(12, $parsed['address_id']);
    }

    public function testRejectsTamperedToken(): void
    {
        $token = sk_wa_address_flow_token(1, '911111111111', 'create', 0);
        $parts = explode('|', $token);
        $parts[0] = '99';
        $this->assertSame([], sk_wa_address_flow_token_parse(implode('|', $parts)));
    }

    public function testRejectsEmptySecret(): void
    {
        $prevWa = getenv('WA_CLOUD_APP_SECRET');
        $prevEnc = getenv('ENCRYPTION_KEY');
        $prevJwt = getenv('JWT_SECRET');
        try {
            putenv('WA_CLOUD_APP_SECRET');
            putenv('ENCRYPTION_KEY');
            putenv('JWT_SECRET');
            unset($_ENV['WA_CLOUD_APP_SECRET'], $_ENV['ENCRYPTION_KEY'], $_ENV['JWT_SECRET']);
            unset($_SERVER['WA_CLOUD_APP_SECRET'], $_SERVER['ENCRYPTION_KEY'], $_SERVER['JWT_SECRET']);
            $this->assertSame('', sk_wa_flow_token_secret());
            $this->assertSame('', sk_wa_address_flow_token(1, '91', 'create'));
        } finally {
            if ($prevWa !== false) {
                putenv('WA_CLOUD_APP_SECRET=' . $prevWa);
                $_ENV['WA_CLOUD_APP_SECRET'] = $prevWa;
            }
            if ($prevEnc !== false) {
                putenv('ENCRYPTION_KEY=' . $prevEnc);
                $_ENV['ENCRYPTION_KEY'] = $prevEnc;
            }
            if ($prevJwt !== false) {
                putenv('JWT_SECRET=' . $prevJwt);
                $_ENV['JWT_SECRET'] = $prevJwt;
            }
        }
    }
}
