<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class WhatsappFlowTemplateTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once APPPATH . 'helpers/sk_whatsapp_cloud_helper.php';
    }

    public function testFlowButtonEmitsSubTypeFlowWithTokenAndData(): void
    {
        $template = [
            'vendor_id'     => 2,
            'name'          => 'flow_seo_report',
            'kind'          => 'image',
            'body_text'     => 'Hi {{1}}, tap below to open your report.',
            'variable_map'  => json_encode(['1' => 'customer_name']),
            'buttons_json'  => json_encode([
                [
                    'type'            => 'FLOW',
                    'text'            => 'Open Report',
                    'flow_id'         => '1234567890',
                    'navigate_screen' => 'DETAILS',
                ],
            ]),
        ];
        $context = [
            'customer_name'        => 'Ravi',
            'customer_phone'       => '919876543210',
            '_wa_media_id'         => '99887766',
            '_wa_flow_token'       => 'fs|2|919876543210|abc123',
            '_wa_flow_action_data' => [
                'client_name'   => 'Ravi',
                'pdf_url'       => 'https://talkaipilot.com/assets/uploads/report.pdf',
                '_wa_media_id'  => 'should_be_ignored',
            ],
        ];

        $built = sk_wa_cloud_send_components($template, $context);
        $components = $built['components'];

        $this->assertCount(3, $components);
        $this->assertSame('header', $components[0]['type']);
        $this->assertSame('99887766', $components[0]['parameters'][0]['image']['id']);

        $this->assertSame('body', $components[1]['type']);
        $this->assertSame('Ravi', $components[1]['parameters'][0]['text']);

        $flowBtn = $components[2];
        $this->assertSame('button', $flowBtn['type']);
        $this->assertSame('flow', $flowBtn['sub_type']);
        $this->assertSame('0', $flowBtn['index']);
        $this->assertSame('action', $flowBtn['parameters'][0]['type']);
        $action = $flowBtn['parameters'][0]['action'];
        $this->assertSame('fs|2|919876543210|abc123', $action['flow_token']);
        $this->assertSame([
            'client_name' => 'Ravi',
            'pdf_url'     => 'https://talkaipilot.com/assets/uploads/report.pdf',
        ], $action['flow_action_data']);
    }

    public function testFlowButtonRespectsIndexAndOmitsEmptyFlowActionData(): void
    {
        $template = [
            'vendor_id'    => 2,
            'name'         => 'promo_with_flow_btn',
            'kind'         => 'text',
            'body_text'    => 'Choose an option below.',
            'buttons_json'  => json_encode([
                ['type' => 'QUICK_REPLY', 'text' => 'Call me'],
                ['type' => 'FLOW', 'text' => 'Open Form', 'flow_id' => '987654321'],
            ]),
        ];

        $built = sk_wa_cloud_send_components($template, ['phone' => '917598933686']);
        $components = $built['components'];

        $this->assertCount(1, $components);
        $btn = $components[0];
        $this->assertSame('button', $btn['type']);
        $this->assertSame('flow', $btn['sub_type']);
        $this->assertSame('1', $btn['index']);
        $action = $btn['parameters'][0]['action'];
        $this->assertStringStartsWith('tpl|2|917598933686|', $action['flow_token']);
        $this->assertArrayNotHasKey('flow_action_data', $action);
    }

    public function testStandardTemplateWithoutFlowButtonUnchanged(): void
    {
        $template = [
            'vendor_id'    => 1,
            'name'         => 'order_placed',
            'kind'         => 'text',
            'body_text'    => 'Hello {{1}}, order {{2}} confirmed.',
            'variable_map'  => json_encode(['1' => 'customer_name', '2' => 'order_id']),
            'buttons_json'  => json_encode([['type' => 'URL', 'text' => 'Track', 'url' => 'https://example.com']]),
        ];

        $built = sk_wa_cloud_send_components($template, ['customer_name' => 'Sam', 'order_id' => 'ORD-10']);
        $this->assertCount(1, $built['components']);
        $this->assertSame('body', $built['components'][0]['type']);
        $this->assertSame(['1' => 'Sam', '2' => 'ORD-10'], $built['resolved']);
    }

    public function testPrepareImageUploadConvertsWebpToJpegWhenGdSupportsIt(): void
    {
        if (!function_exists('imagewebp') || !function_exists('imagecreatefromwebp')) {
            $this->markTestSkipped('GD WebP support not enabled in this PHP runtime.');
        }

        $tmpWebp = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'phpunit_test_flow_' . uniqid() . '.jpg';
        $im = imagecreatetruecolor(16, 16);
        imagewebp($im, $tmpWebp);
        imagedestroy($im);

        $prepared = sk_wa_cloud_prepare_image_upload($tmpWebp, 'image/jpeg');
        try {
            $this->assertSame('image/jpeg', $prepared['mime']);
            $this->assertNotSame('', $prepared['tmp']);
            $this->assertFileExists($prepared['path']);
        } finally {
            @unlink($tmpWebp);
            if ($prepared['tmp'] !== '' && is_file($prepared['tmp'])) {
                @unlink($prepared['tmp']);
            }
        }
    }

    public function testMultiScreenFlowGeneratesStaticAndEndpointJsonCleanly(): void
    {
        require_once APPPATH . 'helpers/sk_wa_flow_studio_helper.php';
        $builder = [
            'version' => '7.0',
            'screens' => [
                [
                    'id' => 'SCREEN_ONE',
                    'title' => 'Step 1',
                    'layout' => ['type' => 'SingleColumnLayout', 'children' => [
                        ['type' => 'TextInput', 'name' => 'full_name', 'label' => 'Name', 'helper-text' => '', 'required' => true],
                        ['type' => 'Footer', 'label' => 'Next', 'on-click-action' => ['name' => 'navigate', 'next' => ['type' => 'screen', 'name' => 'SCREEN_TWO'], 'payload' => new \stdClass()]],
                    ]],
                ],
                [
                    'id' => 'SCREEN_TWO',
                    'title' => 'Step 2',
                    'layout' => ['type' => 'SingleColumnLayout', 'children' => [
                        ['type' => 'TextInput', 'name' => 'email', 'label' => 'Email', 'required' => false],
                        ['type' => 'Footer', 'label' => 'Next', 'on-click-action' => ['name' => 'navigate', 'next' => ['type' => 'screen', 'name' => 'SCREEN_THREE'], 'payload' => new \stdClass()]],
                    ]],
                ],
                [
                    'id' => 'SCREEN_THREE',
                    'title' => 'Step 3',
                    'terminal' => true,
                    'layout' => ['type' => 'SingleColumnLayout', 'children' => [
                        ['type' => 'TextArea', 'name' => 'notes', 'label' => 'Notes', 'required' => false],
                        ['type' => 'Footer', 'label' => 'Submit', 'on-click-action' => ['name' => 'complete', 'payload' => new \stdClass()]],
                    ]],
                ],
            ],
        ];

        $staticRes = sk_wa_flow_studio_generate_json($builder);
        $this->assertTrue($staticRes['ok']);
        $this->assertArrayNotHasKey('helper-text', $staticRes['json']['screens'][0]['layout']['children'][0]);
        $this->assertArrayNotHasKey('data_api_version', $staticRes['json']);
        $this->assertCount(3, $staticRes['json']['screens']);
        $this->assertSame(['SCREEN_TWO'], $staticRes['json']['routing_model']['SCREEN_ONE']);
        $this->assertSame(['SCREEN_THREE'], $staticRes['json']['routing_model']['SCREEN_TWO']);
        $this->assertTrue($staticRes['json']['screens'][2]['terminal']);

        $builder['data_api_version'] = '3.0';
        $apiRes = sk_wa_flow_studio_generate_json($builder);
        $this->assertTrue($apiRes['ok']);
        $this->assertSame('3.0', $apiRes['json']['data_api_version']);
    }

    public function testEvaluate24hWindowOpenClosedAndMissing(): void
    {
        $nowTs = strtotime('2026-12-12 15:00:00 UTC');

        // 1. No incoming message -> closed
        $none = sk_wa_cloud_evaluate_24h_window(null, $nowTs);
        $this->assertFalse($none['window_open']);
        $this->assertSame('no_inbound', $none['status']);

        // 2. Inbound 2 hours before now -> OPEN with 22h 0m left
        $inOpen = gmdate('Y-m-d H:i:s', $nowTs - 7200) . '+00:00';
        $open = sk_wa_cloud_evaluate_24h_window($inOpen, $nowTs);
        $this->assertTrue($open['window_open']);
        $this->assertSame('open', $open['status']);
        $this->assertSame('22h 0m', $open['remaining_human']);
        $this->assertStringContainsString('Standalone Interactive Flow', implode(' | ', $open['available_methods']));

        // 3. Inbound 7 days before now -> CLOSED with exact expiry +24h
        $inOld = '2026-12-05 11:24:53+05:30';
        $closed = sk_wa_cloud_evaluate_24h_window($inOld, $nowTs);
        $this->assertFalse($closed['window_open']);
        $this->assertSame('closed', $closed['status']);
        $this->assertSame('2026-12-06 11:24:53', $closed['window_expires_at']);
        $this->assertStringContainsString('#131047', $closed['reason']);
    }

    public function testFlowButtonMetaPayloadOmitsFlowNameWhenFlowIdPresent(): void
    {
        $withId = sk_wa_cloud_meta_buttons_payload([
            [
                'type' => 'FLOW',
                'text' => 'Connect',
                'flow_id' => '4764651980425164',
                'flow_name' => 'NEWFLOWTE',
            ],
        ]);
        $this->assertCount(1, $withId);
        $this->assertSame('FLOW', $withId[0]['type']);
        $this->assertSame('Connect', $withId[0]['text']);
        $this->assertSame('4764651980425164', $withId[0]['flow_id']);
        $this->assertArrayNotHasKey('flow_name', $withId[0]);

        $nameOnly = sk_wa_cloud_meta_buttons_payload([
            [
                'type' => 'FLOW',
                'text' => 'Open Flow',
                'flow_id' => '',
                'flow_name' => 'NEWFLOWTE',
                'navigate_screen' => 'WELCOME',
            ],
        ]);
        $this->assertCount(1, $nameOnly);
        $this->assertArrayNotHasKey('flow_id', $nameOnly[0]);
        $this->assertSame('NEWFLOWTE', $nameOnly[0]['flow_name']);
        $this->assertSame('WELCOME', $nameOnly[0]['navigate_screen']);
    }
}
