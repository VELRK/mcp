<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once APPPATH . 'helpers/sk_wa_coexistence_helper.php';

final class WhatsappCoexistenceTest extends TestCase
{
    public function testOldBusinessAppNumberUsesCoexistenceAndNewNumberUsesCloud(): void
    {
        $this->assertSame(
            'coexistence',
            sk_wa_coexistence_onboarding_mode('FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING', false)
        );
        $this->assertSame('coexistence', sk_wa_coexistence_onboarding_mode('FINISH', true));
        $this->assertSame('coexistence', sk_wa_coexistence_onboarding_mode('', 'true'));
        $this->assertSame('cloud', sk_wa_coexistence_onboarding_mode('FINISH', false));
        $this->assertSame('cloud', sk_wa_coexistence_onboarding_mode('', null));
    }

    public function testPickPrefersTheExistingAdminNumberThenABizAppNumber(): void
    {
        $phones = [
            [
                'id' => '111',
                'display_phone_number' => '+1 555-0100',
                'is_on_biz_app' => false,
                'platform_type' => 'CLOUD_API',
            ],
            [
                'id' => '222',
                'display_phone_number' => '+91 98765 43210',
                'is_on_biz_app' => true,
                'platform_type' => 'CLOUD_API',
            ],
        ];

        $old = sk_wa_coexistence_pick_phone($phones, [
            'event' => 'FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING',
        ], [
            'phone_number_id' => '222',
            'display_phone' => '9876543210',
        ]);
        $this->assertSame('222', $old['phone_number_id']);

        $byDisplay = sk_wa_coexistence_pick_phone($phones, [
            'event' => 'FINISH',
            'display_phone_number' => '+91 98765 43210',
        ]);
        $this->assertSame('222', $byDisplay['phone_number_id']);

        $biz = sk_wa_coexistence_pick_phone($phones, [
            'event' => 'FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING',
        ]);
        $this->assertSame('222', $biz['phone_number_id']);

        $fresh = sk_wa_coexistence_pick_phone($phones, ['event' => 'FINISH']);
        $this->assertSame('111', $fresh['phone_number_id']);
    }

    public function testHistoryDirectionAndDeclinedSync(): void
    {
        $out = sk_wa_coexistence_history_message_target([
            'from' => '15550783881',
            'type' => 'text',
        ], '16505551234', '+1 555-078-3881');
        $this->assertSame('out', $out['direction']);
        $this->assertSame('16505551234', $out['peer']);

        $in = sk_wa_coexistence_history_message_target([
            'from' => '16505551234',
            'type' => 'text',
            'text' => ['body' => 'Thanks!'],
        ], '16505551234', '15550783881');
        $this->assertSame('in', $in['direction']);
        $this->assertSame('16505551234', $in['peer']);

        $reply = sk_wa_coexistence_history_message_target([
            'from' => '15559990000',
            'type' => 'text',
            'text' => ['body' => 'Shop reply 😀'],
        ], '16505551234', '');
        $this->assertSame('out', $reply['direction']);
        $this->assertSame('16505551234', $reply['peer']);

        $body = sk_wa_coexistence_message_body([
            'type' => 'media_placeholder',
            'history_context' => ['status' => 'played'],
        ]);
        $this->assertSame('[Media]', $body['body']);
        $this->assertSame('read', sk_wa_coexistence_message_status([
            'history_context' => ['status' => 'played'],
        ], 'out'));

        $declined = [
            'history' => [[
                'errors' => [[
                    'code' => 2593109,
                    'title' => 'History sync is turned off by the business from the WhatsApp Business App',
                ]],
            ]],
        ];
        $this->assertTrue(sk_wa_coexistence_history_declined($declined));
        $this->assertNull(sk_wa_coexistence_history_progress($declined));
        $this->assertSame(55, sk_wa_coexistence_history_progress([
            'history' => [['metadata' => ['phase' => 0, 'chunk_order' => 1, 'progress' => 55]]],
        ]));
    }

    public function testContactsAndOffboardEvents(): void
    {
        $rows = sk_wa_coexistence_contact_rows([
            'state_sync' => [[
                'type' => 'contact',
                'action' => 'remove',
                'contact' => [
                    'full_name' => 'Pablo Morales',
                    'phone_number' => '16505551234',
                ],
                'metadata' => ['timestamp' => '1738346006'],
            ]],
        ]);
        $this->assertCount(1, $rows);
        $this->assertSame('remove', $rows[0]['action']);
        $this->assertSame('16505551234', $rows[0]['phone']);

        $off = sk_wa_coexistence_account_update([
            'event' => 'PARTNER_REMOVED',
            'waba_info' => ['waba_id' => '102290129340398'],
            'disconnection_info' => ['reason' => 'PRIMARY_INACTIVITY', 'initiated_by' => 'SYSTEM'],
        ], '2949482758682047');
        $this->assertSame('offboard', $off['kind']);
        $this->assertSame('102290129340398', $off['waba_id']);

        $re = sk_wa_coexistence_account_update(['event' => 'ACCOUNT_RECONNECTED'], '862475293675413');
        $this->assertSame('reconnect', $re['kind']);
        $this->assertSame('862475293675413', $re['waba_id']);

        $split = sk_wa_coexistence_split_message_edits([
            ['type' => 'text', 'id' => 'a'],
            ['type' => 'revoke', 'id' => 'b'],
        ]);
        $this->assertCount(1, $split['messages']);
        $this->assertCount(1, $split['edits']);
    }

    public function testAdminButtonsKeepTheOldEmbedFlow(): void
    {
        $pending = file_get_contents(APPPATH . 'views/admin/whatsapp_requests/pending.php');
        $vendor = file_get_contents(APPPATH . 'views/admin/vendors/view.php');
        $this->assertIsString($pending);
        $this->assertIsString($vendor);

        $this->assertStringContainsString("featureType: ''", $pending);
        $this->assertStringContainsString("featureType: 'whatsapp_business_app_onboarding'", $pending);
        $this->assertStringContainsString("version: 'v4'", $pending);
        $this->assertStringContainsString('wa-embed-btn', $pending);
        $this->assertStringContainsString('wa-coex-btn', $pending);
        $this->assertStringContainsString('admin/whatsapp_requests/exchange', $pending);
        $this->assertStringContainsString('admin/whatsapp_requests/coexistence_exchange', $pending);

        $this->assertStringContainsString("featureType: ''", $vendor);
        $this->assertStringContainsString("featureType: 'whatsapp_business_app_onboarding'", $vendor);
        $this->assertStringContainsString("version: 'v4'", $vendor);
        $this->assertStringContainsString('wa-vendor-embed-btn', $vendor);
        $this->assertStringContainsString('wa-vendor-coex-btn', $vendor);
    }
}
