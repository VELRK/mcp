<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class WhatsappOwnerPhonesTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once APPPATH . 'helpers/sk_whatsapp_cloud_helper.php';
        require_once APPPATH . 'helpers/sk_whatsapp_helper.php';
    }

    public function testParseOwnerPhonesFromCommaList(): void
    {
        $phones = sk_whatsapp_parse_owner_phones('919876543210, 918765432109');
        $this->assertSame(['919876543210', '918765432109'], $phones);
    }

    public function testParseOwnerPhonesFromJson(): void
    {
        $phones = sk_whatsapp_parse_owner_phones('["919111111111","919222222222"]');
        $this->assertSame(['919111111111', '919222222222'], $phones);
    }

    public function testParseOwnerPhonesDedupesAndDropsEmpty(): void
    {
        $phones = sk_whatsapp_parse_owner_phones(["919876543210", '', '919876543210', '  ']);
        $this->assertSame(['919876543210'], $phones);
    }

    public function testHelperDefinesSaveAndSchemaHelpers(): void
    {
        $this->assertTrue(function_exists('sk_whatsapp_ensure_owner_phones_schema'));
        $this->assertTrue(function_exists('sk_whatsapp_save_owner_phones'));
        $this->assertTrue(function_exists('sk_whatsapp_configured_owner_phones'));
        $this->assertTrue(function_exists('sk_whatsapp_owner_phones'));
    }
}
