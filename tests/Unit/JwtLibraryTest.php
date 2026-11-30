<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sk_JWT;

final class JwtLibraryTest extends TestCase
{
    private function jwt(): Sk_JWT
    {
        return new Sk_JWT([
            'secret' => 'phpunit-test-jwt-secret-key-32chars!!',
            'expire' => 3600,
            'check_blacklist' => false,
        ]);
    }

    public function testEncodeDecodeRoundTrip(): void
    {
        $jwt = $this->jwt();
        $token = $jwt->encode(['user_id' => 42, 'role' => 'customer']);
        $payload = $jwt->decode($token);
        $this->assertIsArray($payload);
        $this->assertSame(42, $payload['user_id']);
        $this->assertSame('customer', $payload['role']);
        $this->assertArrayHasKey('exp', $payload);
        $this->assertArrayHasKey('iat', $payload);
    }

    public function testRejectsTamperedToken(): void
    {
        $jwt = $this->jwt();
        $token = $jwt->encode(['user_id' => 1]);
        $parts = explode('.', $token);
        $parts[1] = rtrim(strtr(base64_encode(json_encode(['user_id' => 999, 'exp' => time() + 1000])), '+/', '-_'), '=');
        $this->assertNull($jwt->decode(implode('.', $parts)));
    }

    public function testRejectsMalformedToken(): void
    {
        $jwt = $this->jwt();
        $this->assertNull($jwt->decode('not.a.jwt.token'));
        $this->assertNull($jwt->decode(''));
        $this->assertNull($jwt->decode('only-one-part'));
    }

    public function testRejectsExpiredToken(): void
    {
        $jwt = new Sk_JWT([
            'secret' => 'phpunit-test-jwt-secret-key-32chars!!',
            'expire' => -10,
            'check_blacklist' => false,
        ]);
        $token = $jwt->encode(['user_id' => 1]);
        $this->assertNull($jwt->decode($token));
    }

    public function testWeakSecretDetection(): void
    {
        $this->assertTrue(Sk_JWT::is_weak_secret(''));
        $this->assertTrue(Sk_JWT::is_weak_secret('change-me'));
        $this->assertTrue(Sk_JWT::is_weak_secret('ShopKart_JWT_S3cr3t_2024!'));
        $this->assertTrue(Sk_JWT::is_weak_secret('short'));
        $this->assertFalse(Sk_JWT::is_weak_secret('phpunit-test-jwt-secret-key-32chars!!'));
    }

    public function testDifferentSecretsDoNotVerify(): void
    {
        $a = new Sk_JWT(['secret' => str_repeat('a', 32), 'expire' => 3600, 'check_blacklist' => false]);
        $b = new Sk_JWT(['secret' => str_repeat('b', 32), 'expire' => 3600, 'check_blacklist' => false]);
        $token = $a->encode(['user_id' => 7]);
        $this->assertNull($b->decode($token));
    }
}
