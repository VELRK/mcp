<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SiteEnquiryLeadTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once APPPATH . 'helpers/template_helper.php';
    }

    public function testCleanNameCollapsesSpaceAndKeepsUnicode(): void
    {
        $this->assertSame('Rahul Sharma', site_enquiry_clean_name('  Rahul   Sharma  '));
        $this->assertSame('José García', site_enquiry_clean_name('José García'));
        $this->assertSame("Mary-Jane O'Neil", site_enquiry_clean_name("Mary-Jane O'Neil"));
    }

    public function testCleanNameRejectsShortOrNonLetters(): void
    {
        $this->assertSame('', site_enquiry_clean_name('A'));
        $this->assertSame('', site_enquiry_clean_name('John2'));
        $this->assertSame('', site_enquiry_clean_name('<script>'));
        $this->assertSame('', site_enquiry_clean_name(''));
    }

    public function testNormalizePhoneKeepsOptionalCountryCode(): void
    {
        $this->assertSame('+919876543210', site_enquiry_normalize_phone('+91 98765 43210'));
        $this->assertSame('+919876543210', site_enquiry_normalize_phone('(+91) 98765-43210'));
        $this->assertSame('9876543210', site_enquiry_normalize_phone('98765 43210'));
    }

    public function testNormalizePhoneRejectsBadNumbers(): void
    {
        $this->assertSame('', site_enquiry_normalize_phone('12345'));
        $this->assertSame('', site_enquiry_normalize_phone('++919876543210'));
        $this->assertSame('', site_enquiry_normalize_phone('98765+43210'));
        $this->assertSame('', site_enquiry_normalize_phone('00000000'));
        $this->assertSame('', site_enquiry_normalize_phone('call me'));
        $this->assertSame('', site_enquiry_normalize_phone('1234567890123456'));
    }

    public function testPhoneOnlyEmailIsRecognized(): void
    {
        $this->assertTrue(site_enquiry_is_phone_only_email(site_enquiry_phone_only_email()));
        $this->assertTrue(site_enquiry_is_phone_only_email('  WhatsApp-Only@Leads.Invalid '));
        $this->assertFalse(site_enquiry_is_phone_only_email('rahul@example.com'));
    }
}
