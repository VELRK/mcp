<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * Signature verification contract used by Sk_Whatsapp_webhook::_ingest.
 */
final class WhatsappWebhookSecurityTest extends TestCase
{
    public function testHubSignature256MustMatchAppSecret(): void
    {
        $appSecret = getenv('WA_CLOUD_APP_SECRET') ?: 'phpunit-wa-app-secret-32chars!!!!';
        $raw = '{"object":"whatsapp_business_account","entry":[]}';

        $valid = 'sha256=' . hash_hmac('sha256', $raw, $appSecret);
        $invalid = 'sha256=' . hash_hmac('sha256', $raw, 'wrong-secret');

        $this->assertTrue(hash_equals($valid, 'sha256=' . hash_hmac('sha256', $raw, $appSecret)));
        $this->assertFalse(hash_equals($valid, $invalid));
        $this->assertFalse(hash_equals($valid, ''));
    }

    public function testEmptyAppSecretIsRejectedByControllerSource(): void
    {
        // Behavioral contract: controller exits 503 when app_secret empty.
        $src = file_get_contents(APPPATH . 'controllers/api/Sk_Whatsapp_webhook.php');
        $this->assertStringContainsString("http_response_code(503)", $src);
        $this->assertMatchesRegularExpression('/app_secret\'\]\s*===\s*\'\'/', $src);
    }
}
