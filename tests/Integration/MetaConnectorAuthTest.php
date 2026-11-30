<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * Meta Business Agent connector authentication contract.
 */
final class MetaConnectorAuthTest extends TestCase
{
    public function testOnlyMatchingApiKeyPasses(): void
    {
        $cfg = sk_meta_ba_config_array();
        $key = (string)$cfg['connector_api_key'];
        $this->assertNotSame('', $key, 'META_BA_CONNECTOR_API_KEY must be set for tests');

        $this->assertTrue(sk_meta_ba_connector_auth_ok($key));
        $this->assertTrue(sk_meta_ba_connector_auth_ok('  ' . $key . '  '));
        $this->assertFalse(sk_meta_ba_connector_auth_ok($key . 'x'));
        $this->assertFalse(sk_meta_ba_connector_auth_ok(strtoupper($key) === $key ? strtolower($key) . 'x' : $key . '!'));
    }

    public function testQueryStringApiKeyIsNoLongerAcceptedInHelper(): void
    {
        $src = file_get_contents(APPPATH . 'helpers/sk_meta_business_agent_helper.php');
        $this->assertStringNotContainsString("input->get('api_key'", $src);
        $this->assertStringNotContainsString("input->get('token'", $src);
        $this->assertStringContainsString('X-Api-Key', $src);
        $this->assertStringContainsString('Bearer ', $src);
    }
}
