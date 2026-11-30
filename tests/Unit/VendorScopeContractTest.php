<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class VendorScopeContractTest extends TestCase
{
    public function testMcpFindProductsDropsOtherVendors(): void
    {
        $src = file_get_contents(APPPATH . 'helpers/sk_mcp_tool_helper.php');
        $this->assertStringContainsString('Strict vendor isolation', $src);
        $this->assertStringContainsString('$pVendor !== $tenantId', $src);
    }

    public function testInteractiveListIsIndustryNeutral(): void
    {
        $src = file_get_contents(APPPATH . 'helpers/sk_mcp_tool_helper.php');
        $this->assertStringContainsString('function sk_mcp_tool_build_product_interactive_list', $src);
        $this->assertStringContainsString('string $productLabel = \'products\'', $src);
        $this->assertStringNotContainsString("Browse Sarees'; // 16 chars <= 20", $src);
        $this->assertStringNotContainsString('Available Sarees', $src);
        $this->assertStringNotContainsString('Silk & Festive Sarees', $src);
    }

    public function testWebhookCustomerCopyIsNotSareeOnly(): void
    {
        $src = file_get_contents(APPPATH . 'controllers/api/Sk_Whatsapp_webhook.php');
        $this->assertStringContainsString('_product_label', $src);
        $this->assertStringNotContainsString('Add a saree to start an order', $src);
        $this->assertStringNotContainsString('browse our sarees!', $src);
        $this->assertStringNotContainsString('Saree Order #', $src);
    }

    public function testMetaSearchDefaultNotHardcodedSaree(): void
    {
        $src = file_get_contents(APPPATH . 'controllers/api/Sk_Meta_agent_connectors.php');
        $this->assertStringNotContainsString("\$query = 'saree';", $src);
        $this->assertStringContainsString('sk_ai_workflow_for_vendor', $src);
    }
}
