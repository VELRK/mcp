<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * Contracts for multi-vendor DB-driven AI sales (source + pure helpers).
 */
final class AiSalesWorkflowContractTest extends TestCase
{
    public function testMetaSalesSkillsUseWorkflowHelper(): void
    {
        $src = file_get_contents(APPPATH . 'helpers/sk_meta_business_agent_helper.php');
        $this->assertStringContainsString('sk_ai_workflow_build_skill_instructions', $src);
        $this->assertStringNotContainsString("STEP 9 — PAYMENT & ORDER CONFIRMATION: Confirm the whole basket", $src);
    }

    public function testProductModelStrictVendorFilter(): void
    {
        $src = file_get_contents(APPPATH . 'models/Sk_Product_model.php');
        $this->assertStringContainsString("->where('p.vendor_id', \$vId)", $src);
        $this->assertStringNotContainsString("or_where('p.vendor_id IS NULL'", $src);
    }

    public function testPaymentLinkRequiresConfirmationCode(): void
    {
        $src = file_get_contents(APPPATH . 'helpers/sk_mcp_tool_helper.php');
        $this->assertStringContainsString('confirm_order_summary', $src);
        $this->assertStringContainsString('CONFIRMATION_REQUIRED', $src);
        $this->assertStringContainsString('sk_ai_payment_gateway_settings', $src);
    }

    public function testAdminRoutesExist(): void
    {
        $routes = file_get_contents(APPPATH . 'config/routes.php');
        $this->assertStringContainsString('ai-sales-steps', $routes);
        $this->assertStringContainsString('payment-connect', $routes);
        $this->assertStringContainsString('confirm_order_summary', $routes);
    }

    public function testPaymentConnectMasksSecretsInView(): void
    {
        $view = file_get_contents(APPPATH . 'views/admin/whatsapp/payment_connect.php');
        $this->assertStringContainsString('leave blank to keep', $view);
        $this->assertStringNotContainsString("\$g['key_secret'] ?? ''", $view);
    }

    public function testSkillInstructionsFailClosedWithoutVendor(): void
    {
        $text = sk_ai_workflow_build_skill_instructions(0, 'Test Shop');
        $this->assertStringContainsString('handover_to_human', $text);
        $this->assertStringContainsString('Do NOT sell', $text);
    }

    public function testMetaConnectorToolDefsIncludeConfirmOrder(): void
    {
        $src = file_get_contents(APPPATH . 'helpers/sk_meta_business_agent_helper.php');
        $this->assertStringContainsString("tool('confirm_order_summary'", $src);
        $this->assertStringContainsString('confirmation_code', $src);
    }

    public function testDeploySchemaBootstrapExists(): void
    {
        $this->assertFileExists(FCPATH . 'scripts/ensure_schema.php');
        $deploy = file_get_contents(FCPATH . 'deploy-webhook.php');
        $this->assertStringContainsString('ensure_schema.php', $deploy);
        $helper = file_get_contents(APPPATH . 'helpers/sk_ai_workflow_helper.php');
        $this->assertStringContainsString('function sk_app_ensure_deploy_schema', $helper);
    }

    public function testLocalWaAiUsesDbWorkflow(): void
    {
        $src = file_get_contents(APPPATH . 'helpers/sk_wa_ai_helper.php');
        $this->assertStringContainsString('sk_ai_workflow_build_skill_instructions', $src);
        $this->assertStringContainsString('confirm_order_summary', $src);
    }

    public function testPaymentApiUsesVendorGateway(): void
    {
        $src = file_get_contents(APPPATH . 'controllers/api/Sk_Payment.php');
        $this->assertStringContainsString('sk_ai_payment_gateway_settings', $src);
    }
}
