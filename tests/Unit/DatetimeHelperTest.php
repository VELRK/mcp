<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class DatetimeHelperTest extends TestCase
{
    public function testEmptyValues(): void
    {
        $this->assertSame('—', sk_format_datetime(null));
        $this->assertSame('—', sk_format_datetime(''));
        $this->assertSame('—', sk_format_datetime('0000-00-00 00:00:00'));
        $this->assertNull(sk_api_datetime(null));
        $this->assertNull(sk_api_datetime(''));
    }

    public function testFormatDatetime(): void
    {
        $out = sk_format_datetime('2026-03-15 14:30:00', 'Y-m-d H:i');
        $this->assertSame('2026-03-15 14:30', $out);
    }

    public function testFormatDate(): void
    {
        $this->assertSame('15 Mar 2026', sk_format_date('2026-03-15 14:30:00'));
    }

    public function testApiDatetimeIso(): void
    {
        $iso = sk_api_datetime('2026-03-15 14:30:00');
        $this->assertNotNull($iso);
        $this->assertMatchesRegularExpression('/^2026-03-15T14:30:00/', $iso);
    }

    public function testAppTimezoneNonEmpty(): void
    {
        $this->assertNotSame('', sk_app_timezone());
    }
}
