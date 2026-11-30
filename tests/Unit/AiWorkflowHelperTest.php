<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AiWorkflowHelperTest extends TestCase
{
    public function testCanonicalStepsIncludeConfirmBeforePay(): void
    {
        $steps = sk_ai_workflow_canonical_steps();
        $this->assertArrayHasKey('greeting', $steps);
        $this->assertArrayHasKey('confirm_order', $steps);
        $this->assertArrayHasKey('payment', $steps);
        $this->assertSame(1, $steps['confirm_order']['mandatory']);
        $this->assertSame(1, $steps['payment']['mandatory']);
    }

    public function testIndustryTemplatesAreNeutralAndVaried(): void
    {
        $tpl = sk_ai_workflow_industry_templates();
        $this->assertArrayHasKey('generic', $tpl);
        $this->assertArrayHasKey('jewellery', $tpl);
        $this->assertArrayHasKey('grocery', $tpl);
        $this->assertArrayHasKey('electronics', $tpl);
        $this->assertArrayHasKey('saree', $tpl);
        $this->assertSame('jewellery', $tpl['jewellery']['product_label']);
        $this->assertSame('items', $tpl['grocery']['product_label']);
    }

    public function testValidateRequiresConfirmBeforePayment(): void
    {
        $workflow = [
            'id' => 1,
            'is_active' => 1,
            'require_confirm_before_pay' => 1,
        ];
        $steps = [
            ['step_key' => 'greeting', 'enabled' => 1, 'sort_order' => 0],
            ['step_key' => 'payment', 'enabled' => 1, 'sort_order' => 1],
            ['step_key' => 'confirm_order', 'enabled' => 1, 'sort_order' => 2],
        ];
        $bad = sk_ai_workflow_validate($workflow, $steps);
        $this->assertFalse($bad['ok']);
        $this->assertSame('CONFIRM_MUST_PRECEDE_PAYMENT', $bad['error']);

        $steps[1]['sort_order'] = 3;
        $steps[2]['sort_order'] = 2;
        $good = sk_ai_workflow_validate($workflow, $steps);
        $this->assertTrue($good['ok']);
    }

    public function testValidateFailsWhenMandatoryMissing(): void
    {
        $workflow = ['id' => 1, 'is_active' => 1, 'require_confirm_before_pay' => 1];
        $steps = [
            ['step_key' => 'greeting', 'enabled' => 1, 'sort_order' => 0],
            ['step_key' => 'payment', 'enabled' => 1, 'sort_order' => 2],
        ];
        $res = sk_ai_workflow_validate($workflow, $steps);
        $this->assertFalse($res['ok']);
        $this->assertStringContainsString('MANDATORY_STEP_MISSING', (string)$res['error']);
    }

    public function testConfirmationCodeIncludesVendor(): void
    {
        $code = sk_ai_workflow_make_confirmation_code(42, 100);
        $this->assertStringStartsWith('C42-100-', $code);
        $this->assertGreaterThanOrEqual(12, strlen($code));
    }

    public function testInactiveWorkflowRejected(): void
    {
        $res = sk_ai_workflow_validate(['id' => 1, 'is_active' => 0], [
            ['step_key' => 'greeting', 'enabled' => 1, 'sort_order' => 0],
            ['step_key' => 'confirm_order', 'enabled' => 1, 'sort_order' => 1],
            ['step_key' => 'payment', 'enabled' => 1, 'sort_order' => 2],
        ]);
        $this->assertFalse($res['ok']);
        $this->assertSame('WORKFLOW_INACTIVE', $res['error']);
    }
}
