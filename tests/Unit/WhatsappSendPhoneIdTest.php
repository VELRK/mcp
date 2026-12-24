<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once APPPATH . 'helpers/sk_whatsapp_cloud_helper.php';

final class WhatsappSendPhoneIdTest extends TestCase
{
    public function testStaleChatPhoneIdFallsBackToTheReconnectedNumber(): void
    {
        $this->assertSame(
            '1550987008089757',
            sk_wa_cloud_pick_send_phone_id('1297724416767553', false, '1550987008089757')
        );
    }

    public function testActiveChatPhoneIdStaysOnThatNumber(): void
    {
        $this->assertSame(
            '1389144424278347',
            sk_wa_cloud_pick_send_phone_id('1389144424278347', true, '1550987008089757')
        );
    }

    public function testHintIsKeptWhenNoActiveNumberIsResolved(): void
    {
        $this->assertSame(
            '1297724416767553',
            sk_wa_cloud_pick_send_phone_id('1297724416767553', false, '')
        );
    }
}
