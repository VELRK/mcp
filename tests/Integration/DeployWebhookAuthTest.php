<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * Deploy webhook auth contract (subprocess-free source + token rules).
 */
final class DeployWebhookAuthTest extends TestCase
{
    public function testTokenMustBeLongAndComparedSafely(): void
    {
        $src = file_get_contents(FCPATH . 'deploy-webhook.php');
        $this->assertStringContainsString('strlen($expected) < 24', $src);
        $this->assertStringContainsString('hash_equals($expected, $token)', $src);
        $this->assertStringContainsString("REQUEST_METHOD'] ?? 'GET') !== 'POST'", $src);
    }

    public function testShellCommandsAreFixedAllowlist(): void
    {
        $src = file_get_contents(FCPATH . 'deploy-webhook.php');
        $this->assertStringContainsString('git fetch origin main', $src);
        $this->assertStringContainsString('git reset --hard origin/main', $src);
        // No request data interpolated into exec
        $this->assertStringNotContainsString('$_GET', $src);
        $this->assertStringNotContainsString('$_POST', $src);
        $this->assertStringNotContainsString('$_REQUEST', $src);
    }

    public function testExampleSecretDocumentsArrayForm(): void
    {
        $example = file_get_contents(APPPATH . 'config/deploy_webhook_secret.php.example');
        $this->assertStringContainsString('allowed_ips', $example);
        $this->assertStringContainsString('token', $example);
    }
}
