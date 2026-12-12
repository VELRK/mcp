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

        $dvmHelper = (string)file_get_contents(APPPATH . 'helpers/sk_wa_dvm_flow_helper.php');
        $this->assertStringContainsString('v.business_name', $dvmHelper);
        $this->assertStringNotContainsString('v.name AS tenant_name', $dvmHelper);
    }

    public function testFlowTemplateButtonsSupportDataExchangeAndNavigateFallback(): void
    {
        require_once APPPATH . 'helpers/sk_whatsapp_cloud_helper.php';

        $decoded = sk_wa_cloud_decode_buttons([
            [
                'type'            => 'FLOW',
                'text'            => 'Connect',
                'flow_id'         => '4168776863258721',
                'flow_action'     => 'data_exchange',
                'navigate_screen' => 'LOCATION_SELECT',
            ],
        ]);
        $this->assertCount(1, $decoded);
        $this->assertSame('data_exchange', $decoded[0]['flow_action']);
        $this->assertArrayNotHasKey('navigate_screen', $decoded[0]);

        $metaBtns = sk_wa_cloud_meta_buttons_payload($decoded);
        $this->assertSame('data_exchange', $metaBtns[0]['flow_action']);
        $this->assertArrayNotHasKey('navigate_screen', $metaBtns[0]);

        // Approved navigate-mode template fallback automatically supplies Coimbatore locations.
        $navTemplate = [
            'vendor_id'    => 2,
            'name'         => 'tempdvmflow',
            'kind'         => 'text',
            'body_text'    => 'Hello {{1}}',
            'variable_map' => json_encode(['1' => 'customer_name']),
            'buttons_json' => json_encode([
                ['type' => 'FLOW', 'text' => 'Connect', 'flow_id' => '4168776863258721'],
            ]),
        ];
        $builtNav = sk_wa_cloud_send_components($navTemplate, [
            'customer_name'  => 'Vel',
            'customer_phone' => '917598933686',
            '_wa_dvm_flow'   => true,
        ]);
        $actionNav = $builtNav['components'][1]['parameters'][0]['action'];
        $this->assertArrayHasKey('flow_action_data', $actionNav);
        $this->assertCount(11, $actionNav['flow_action_data']['locations']);
        $this->assertFalse($actionNav['flow_action_data']['has_error']);

        // Data-exchange template must NOT attach conflicting flow_action_data on send.
        $dxTemplate = $navTemplate;
        $dxTemplate['buttons_json'] = json_encode([
            ['type' => 'FLOW', 'text' => 'Connect', 'flow_id' => '4168776863258721', 'flow_action' => 'data_exchange'],
        ]);
        $builtDx = sk_wa_cloud_send_components($dxTemplate, [
            'customer_name'  => 'Vel',
            'customer_phone' => '917598933686',
            '_wa_dvm_flow'   => true,
        ]);
        $actionDx = $builtDx['components'][1]['parameters'][0]['action'];
        $this->assertArrayNotHasKey('flow_action_data', $actionDx);
    }

    public function testBroadcastCampaignFlowAndResponseTrackingWired(): void
    {
        $trackingModel = (string)file_get_contents(APPPATH . 'models/Sk_Flow_tracking_model.php');
        $this->assertStringContainsString('function sync_from_broadcast_campaign(', $trackingModel);
        $this->assertStringContainsString('function sync_broadcast_flow_campaigns(', $trackingModel);
        $this->assertStringContainsString('function list_campaign_responses_for_broadcast(', $trackingModel);
        $this->assertStringContainsString('function get_broadcast_campaign_response_counts(', $trackingModel);
        $this->assertStringContainsString('WA-CMP-', $trackingModel);
        $this->assertStringContainsString('wa_cloud_campaign_recipients', $trackingModel);

        $waCtrl = (string)file_get_contents(APPPATH . 'controllers/admin/Whatsapp.php');
        $this->assertStringContainsString('get_broadcast_campaign_response_counts', $waCtrl);
        $this->assertStringContainsString('list_campaign_responses_for_broadcast', $waCtrl);
        $this->assertStringContainsString('sync_from_broadcast_campaign', $waCtrl);

        $campView = (string)file_get_contents(APPPATH . 'views/admin/whatsapp/campaign_view.php');
        $this->assertStringContainsString('waCampResponses', $campView);
        $this->assertStringContainsString('admin/whatsapp/flow-responses/view/', $campView);

        $campList = (string)file_get_contents(APPPATH . 'views/admin/whatsapp/campaigns.php');
        $this->assertStringContainsString('<th>Responses</th>', $campList);

        $respDetail = (string)file_get_contents(APPPATH . 'views/admin/whatsapp_flow_studio/response_detail.php');
        $this->assertStringContainsString('WA-CMP-', $respDetail);
    }
}
