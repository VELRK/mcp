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
}
