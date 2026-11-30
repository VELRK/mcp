<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class MetaBaHelperTest extends TestCase
{
    protected function setUp(): void
    {
        putenv('META_BA_ENABLED=1');
        putenv('META_BA_CONNECTOR_API_KEY=phpunit-connector-api-key-32chars');
        $_ENV['META_BA_ENABLED'] = '1';
        $_ENV['META_BA_CONNECTOR_API_KEY'] = 'phpunit-connector-api-key-32chars';
        // Reset static config cache by reloading helper is not possible; config is static.
        // sk_meta_ba_config_array caches on first call — ensure env is set before first use in process.
    }

    public function testConnectorAuthOk(): void
    {
        // Force config via env path (get_instance returns null in bootstrap).
        $cfg = sk_meta_ba_config_array();
        $expected = $cfg['connector_api_key'];
        $this->assertNotSame('', $expected);
        $this->assertTrue(sk_meta_ba_connector_auth_ok($expected));
        $this->assertFalse(sk_meta_ba_connector_auth_ok('wrong-key'));
        $this->assertFalse(sk_meta_ba_connector_auth_ok(''));
        $this->assertFalse(sk_meta_ba_connector_auth_ok(null));
    }

    public function testPlatformReadyRequiresKey(): void
    {
        $cfg = sk_meta_ba_config_array();
        if ($cfg['enabled'] && $cfg['connector_api_key'] !== '') {
            $this->assertTrue(sk_meta_ba_is_platform_ready());
        } else {
            $this->assertFalse(sk_meta_ba_is_platform_ready());
        }
    }
}
