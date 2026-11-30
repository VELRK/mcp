<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use Sk_JWT;

/**
 * End-to-end style JWT auth token lifecycle without HTTP/DB.
 */
final class JwtAuthFlowTest extends TestCase
{
    public function testLoginStyleTokenCanAuthorizeSubsequentRequestPayload(): void
    {
        $jwt = new Sk_JWT([
            'secret' => getenv('JWT_SECRET') ?: 'phpunit-test-jwt-secret-key-32chars!!',
            'expire' => 3600,
            'check_blacklist' => false,
        ]);

        // Simulate login issuing a token
        $issued = $jwt->encode([
            'user_id' => 15,
            'email' => 'buyer@example.com',
            'role' => 'customer',
        ]);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $issued);

        // Simulate API reading Authorization Bearer token
        $payload = $jwt->decode($issued);
        $this->assertNotNull($payload);
        $this->assertSame(15, $payload['user_id']);
        $this->assertSame('buyer@example.com', $payload['email']);
        $this->assertGreaterThan(time(), $payload['exp']);
    }

    public function testForgedTokenWithKnownOldDefaultSecretFailsAgainstStrongSecret(): void
    {
        $attacker = new Sk_JWT([
            'secret' => 'ShopKart_JWT_S3cr3t_2024!',
            'expire' => 3600,
            'check_blacklist' => false,
        ]);
        $forged = $attacker->encode(['user_id' => 1, 'role' => 'admin']);

        $server = new Sk_JWT([
            'secret' => getenv('JWT_SECRET') ?: 'phpunit-test-jwt-secret-key-32chars!!',
            'expire' => 3600,
            'check_blacklist' => false,
        ]);
        $this->assertNull($server->decode($forged));
    }
}
