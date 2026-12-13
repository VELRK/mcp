<?php

use PHPUnit\Framework\TestCase;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class WaBillingModelTest extends TestCase {

    protected function setUp(): void {
        if (!defined('BASEPATH')) {
            define('BASEPATH', __DIR__ . '/../../system/');
        }
        if (!class_exists('CI_Model')) {
            require_once __DIR__ . '/../../system/core/Model.php';
        }
        require_once __DIR__ . '/../../application/models/Sk_Wa_Billing_model.php';
    }

    public function testCalculateAiCostStandardAndCached(): void {
        // 1,000,000 input (200,000 cached), 500,000 output
        // Non-cached input: 0.8M * $0.15 = $0.12
        // Cached input: 0.2M * $0.075 = $0.015
        // Output: 0.5M * $0.60 = $0.30
        // Total = $0.435
        $cost = Sk_Wa_Billing_model::calculate_ai_cost(1000000, 500000, 0.15, 0.60, 200000, 0.075);
        $this->assertSame(0.435, $cost);
    }

    public function testCalculateAiCostZeroTokens(): void {
        $this->assertSame(0.0, Sk_Wa_Billing_model::calculate_ai_cost(0, 0, 2.50, 10.00));
    }

    public function testComputeOperatingTotal(): void {
        $total = Sk_Wa_Billing_model::compute_operating_total(120.50, 45.25, 18.10, 5.00);
        $this->assertSame(188.85, $total);
    }

    public function testNormalizePricingCategory(): void {
        $this->assertSame('marketing', Sk_Wa_Billing_model::normalize_pricing_category('MARKETING'));
        $this->assertSame('utility', Sk_Wa_Billing_model::normalize_pricing_category('utility'));
        $this->assertSame('authentication', Sk_Wa_Billing_model::normalize_pricing_category('auth_intl'));
        $this->assertSame('service', Sk_Wa_Billing_model::normalize_pricing_category('unknown'));
    }

    public function testOutOfOrderStatusProtection(): void {
        $this->assertTrue(Sk_Wa_Billing_model::should_advance_status('sent', 'delivered'));
        $this->assertTrue(Sk_Wa_Billing_model::should_advance_status('delivered', 'read'));
        $this->assertTrue(Sk_Wa_Billing_model::should_advance_status('read', 'played'));
        // Out-of-order / duplicate must not downgrade
        $this->assertFalse(Sk_Wa_Billing_model::should_advance_status('read', 'delivered'));
        $this->assertFalse(Sk_Wa_Billing_model::should_advance_status('delivered', 'sent'));
        $this->assertFalse(Sk_Wa_Billing_model::should_advance_status('delivered', 'delivered'));
        $this->assertFalse(Sk_Wa_Billing_model::should_advance_status('delivered', 'failed'));
        $this->assertTrue(Sk_Wa_Billing_model::should_advance_status('sent', 'failed'));
    }

    public function testComputeDeliveryRates(): void {
        $rates = Sk_Wa_Billing_model::compute_delivery_rates(144, 144, 100, 0);
        $this->assertSame(100.0, $rates['delivery_rate']);
        $this->assertSame(69.44, $rates['read_rate']);
        $this->assertSame(0.0, $rates['failure_rate']);
    }
}
