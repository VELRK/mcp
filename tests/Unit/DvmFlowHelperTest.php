<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class DvmFlowHelperTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once APPPATH . 'helpers/sk_wa_flow_studio_helper.php';
        require_once APPPATH . 'helpers/sk_wa_flow_tracking_helper.php';
        require_once APPPATH . 'helpers/sk_wa_dvm_flow_helper.php';
    }

    protected function setUp(): void
    {
        putenv('WA_CLOUD_APP_SECRET=phpunit-wa-app-secret-32chars!!!!');
        $_ENV['WA_CLOUD_APP_SECRET'] = 'phpunit-wa-app-secret-32chars!!!!';
    }

    public function testFlowBuilderProducesValidMetaFlowJson(): void
    {
        $builder = sk_wa_dvm_flow_builder();
        $this->assertSame('7.0', $builder['version']);
        $this->assertSame('3.0', $builder['data_api_version']);
        $this->assertStringContainsString('shopkart-api/whatsapp/flow/dvm', (string)$builder['endpoint_uri']);

        $generated = sk_wa_flow_studio_generate_json($builder);
        $this->assertTrue($generated['ok'], 'Generator errors: ' . implode('; ', (array)($generated['errors'] ?? [])));
        $this->assertCount(5, $generated['json']['screens']);
        $screenIds = array_column($generated['json']['screens'], 'id');
        $this->assertSame(
            ['LOCATION_SELECT', 'PROJECT_LIST', 'PROJECT_DETAILS', 'ENQUIRY_FORM', 'ENQUIRY_CONFIRM'],
            $screenIds
        );
    }

    public function testPingAndInitScreens(): void
    {
        $ping = sk_wa_dvm_flow_handle(['action' => 'ping'], false);
        $this->assertSame(['version' => '3.0', 'data' => ['status' => 'active']], $ping);

        $init = sk_wa_dvm_flow_handle(['action' => 'INIT'], false);
        $this->assertSame('LOCATION_SELECT', $init['screen']);
        $this->assertFalse($init['data']['has_error']);
        $this->assertCount(11, $init['data']['locations']);
    }

    public function testFiveScreenNavigationAndBackTransitions(): void
    {
        // Step 1: Select location -> PROJECT_LIST
        $step2 = sk_wa_dvm_flow_handle([
            'action' => 'data_exchange',
            'screen' => 'LOCATION_SELECT',
            'data'   => [
                'screen_action' => 'select_location',
                'location_id'   => 'kovilpalayam',
            ],
        ], false);
        $this->assertSame('PROJECT_LIST', $step2['screen']);
        $this->assertSame('kovilpalayam', $step2['data']['location_id']);
        $this->assertNotEmpty($step2['data']['projects']);

        // Step 2: Select project -> PROJECT_DETAILS
        $firstProjectId = (string)$step2['data']['projects'][0]['id'];
        $step3 = sk_wa_dvm_flow_handle([
            'action' => 'data_exchange',
            'screen' => 'PROJECT_LIST',
            'data'   => [
                'screen_action' => 'select_project',
                'location_id'   => 'kovilpalayam',
                'project_id'    => $firstProjectId,
            ],
        ], false);
        $this->assertSame('PROJECT_DETAILS', $step3['screen']);
        $this->assertSame($firstProjectId, $step3['data']['project_id']);

        // BACK from PROJECT_DETAILS returns to PROJECT_LIST
        $backToList = sk_wa_dvm_flow_handle([
            'action' => 'BACK',
            'screen' => 'PROJECT_DETAILS',
            'data'   => ['location_id' => 'kovilpalayam'],
        ], false);
        $this->assertSame('PROJECT_LIST', $backToList['screen']);

        // Open enquiry form -> ENQUIRY_FORM
        $step4 = sk_wa_dvm_flow_handle([
            'action' => 'data_exchange',
            'screen' => 'PROJECT_DETAILS',
            'data'   => [
                'screen_action' => 'open_enquiry',
                'location_id'   => 'kovilpalayam',
                'project_id'    => $firstProjectId,
            ],
        ], false);
        $this->assertSame('ENQUIRY_FORM', $step4['screen']);
        $this->assertSame($firstProjectId, $step4['data']['project_id']);
    }

    public function testEnquiryValidationRejectsBadInputAndConfirmsValidInput(): void
    {
        $invalid = sk_wa_dvm_flow_handle([
            'action' => 'data_exchange',
            'screen' => 'ENQUIRY_FORM',
            'data'   => [
                'screen_action' => 'submit_enquiry',
                'location_id'   => 'kovilpalayam',
                'project_id'    => 'royal-dream-city-kovilpalayam',
                'full_name'     => 'Karthik',
                'mobile_number' => 'not-a-phone',
            ],
        ], false);
        $this->assertSame('ENQUIRY_FORM', $invalid['screen']);
        $this->assertTrue($invalid['data']['has_error']);
        $this->assertStringContainsString('Mobile Number', (string)$invalid['data']['error_message']);

        $valid = sk_wa_dvm_flow_handle([
            'action' => 'data_exchange',
            'screen' => 'ENQUIRY_FORM',
            'data'   => [
                'screen_action'       => 'submit_enquiry',
                'location_id'         => 'kovilpalayam',
                'project_id'          => 'royal-dream-city-kovilpalayam',
                'full_name'           => 'Karthik Subramanian',
                'mobile_number'       => '9876543210',
                'email'               => 'karthik@example.com',
                'preferred_plot_size' => '1500 sq.ft',
                'budget'              => '₹15 Lakhs - ₹30 Lakhs',
                'purchase_purpose'    => 'Home Construction',
            ],
        ], false);
        $this->assertSame('ENQUIRY_CONFIRM', $valid['screen']);
        $this->assertMatchesRegularExpression('/^DVM-\d{4}-[A-F0-9]{6}$/', (string)$valid['data']['enquiry_ref']);
        $this->assertSame('Karthik Subramanian', $valid['data']['customer_name']);
        $this->assertSame('9876543210', $valid['data']['mobile_number']);
        $this->assertStringContainsString('Kovilpalayam', (string)$valid['data']['confirmation_summary']);
    }

    public function testCorrelationContextResolvesSignedFlowTokenWithoutDb(): void
    {
        $token = sk_wa_flow_build_correlation_token(4, 19, 88, '919876543210', 205);
        $ctx = sk_wa_dvm_resolve_correlation_context($token, ['wa_phone' => '+91 98765 43210']);

        $this->assertSame(4, $ctx['tenant_id']);
        $this->assertSame(19, $ctx['campaign_id']);
        $this->assertSame(88, $ctx['flow_id']);
        $this->assertSame('919876543210', $ctx['wa_phone']);

        $legacyCtx = sk_wa_dvm_resolve_correlation_context('fs|4|919876543210|abc123');
        $this->assertSame(4, $legacyCtx['tenant_id']);
        $this->assertSame('919876543210', $legacyCtx['wa_phone']);

        $this->assertNull(sk_wa_dvm_sync_enquiry_from_webhook(['foo' => 'bar'], ['tenant_id' => 4]));
    }

    public function testRoutesAndEndpointsWiredCleanly(): void
    {
        $routes = (string)file_get_contents(APPPATH . 'config/routes.php');
        $this->assertStringContainsString("shopkart-api/whatsapp/flow/dvm", $routes);
        $this->assertStringContainsString("admin/whatsapp/flow-studio/seed-dvm-flow", $routes);
        $this->assertStringContainsString("admin/whatsapp/dvm-enquiries", $routes);
        $this->assertStringContainsString("shopkart/whatsapp/dvm-enquiries", $routes);

        $flowCtrl = (string)file_get_contents(APPPATH . 'controllers/api/Sk_Whatsapp_flow.php');
        $this->assertStringContainsString('public function dvm(): void', $flowCtrl);
        $this->assertStringContainsString('sk_wa_dvm_flow_handle($data, true)', $flowCtrl);

        $webhookCtrl = (string)file_get_contents(APPPATH . 'controllers/api/Sk_Whatsapp_webhook.php');
        $this->assertStringContainsString('sk_wa_dvm_sync_enquiry_from_webhook', $webhookCtrl);
    }
}
