<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Guards against regressions of known insecure defaults.
 */
final class SecurityHardeningTest extends TestCase
{
    public function testWhatsappHelperHasNoHardcodedVerifyToken(): void
    {
        $src = file_get_contents(APPPATH . 'helpers/sk_whatsapp_cloud_helper.php');
        $this->assertIsString($src);
        $this->assertStringNotContainsString('Velmurugn0071@!!!', $src);
    }

    public function testJwtLibraryHasNoHardcodedProductionSecretFallback(): void
    {
        $src = file_get_contents(APPPATH . 'libraries/Sk_JWT.php');
        $this->assertIsString($src);
        // Weak secret may still appear in the denylist, but must not be assigned as default.
        $this->assertDoesNotMatchRegularExpression(
            '/\$this->secret\s*=\s*[\'"]ShopKart_JWT_S3cr3t_2024![\'"]/',
            $src
        );
        $this->assertStringContainsString('is_weak_secret', $src);
    }

    public function testEcommerceConfigHasNoChangeMeDefault(): void
    {
        $src = file_get_contents(APPPATH . 'config/ecommerce.php');
        $this->assertIsString($src);
        $this->assertStringNotContainsString("'change-me'", $src);
    }

    public function testInvoiceHelperDoesNotFallbackToSiteNameForMinting(): void
    {
        $src = file_get_contents(APPPATH . 'helpers/sk_invoice_pdf_helper.php');
        $this->assertIsString($src);
        // Minting secret must not use public site_name (legacy verify-only may still mention it).
        if (preg_match('/function sk_invoice_token_secret\(\): string \{(.*?)\n\}/s', $src, $m)) {
            $this->assertStringNotContainsString("settings['site_name']", $m[1]);
            $this->assertStringContainsString('ENCRYPTION_KEY', $m[1]);
        } else {
            $this->fail('sk_invoice_token_secret not found');
        }
    }

    public function testWaFlowHasNoHardcodedFallbackSecret(): void
    {
        $src = file_get_contents(APPPATH . 'helpers/sk_wa_address_flow_helper.php');
        $this->assertIsString($src);
        $this->assertStringNotContainsString("'wa-flow-address'", $src);
    }

    public function testDeployWebhookRejectsBodyToken(): void
    {
        $src = file_get_contents(FCPATH . 'deploy-webhook.php');
        $this->assertIsString($src);
        $this->assertStringNotContainsString("\$_POST['token']", $src);
        $this->assertStringContainsString('HTTP_X_DEPLOY_TOKEN', $src);
        $this->assertStringContainsString('hash_equals', $src);
    }

    public function testWebhookControllerRequiresAppSecret(): void
    {
        $src = file_get_contents(APPPATH . 'controllers/api/Sk_Whatsapp_webhook.php');
        $this->assertIsString($src);
        $this->assertStringContainsString('Webhook not configured', $src);
        $this->assertStringContainsString('X-Hub-Signature-256', $src);
    }

    public function testOpsScriptsBlockedByHtaccess(): void
    {
        $this->assertFileExists(APPPATH . 'tests/.htaccess');
        $this->assertFileExists(FCPATH . 'scratch/.htaccess');
        $root = file_get_contents(FCPATH . '.htaccess');
        $this->assertStringContainsString('application/tests', $root);
        $this->assertStringContainsString('scratch', $root);
    }
}
