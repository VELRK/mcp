<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ApiResponseHelperTest extends TestCase
{
    public function testSuccessShape(): void
    {
        $res = api_response(true, 'ok', ['id' => 1], 200);
        $this->assertTrue($res['status']);
        $this->assertSame('ok', $res['message']);
        $this->assertSame(['id' => 1], $res['data']);
        $this->assertSame(200, $res['http_code']);
    }

    public function testErrorShape(): void
    {
        $res = api_response(false, 'fail', [], 400);
        $this->assertFalse($res['status']);
        $this->assertSame(400, $res['http_code']);
        $this->assertSame([], $res['data']);
    }

    public function testStatusCastToBool(): void
    {
        $res = api_response(1, 'yes');
        $this->assertTrue($res['status']);
        $res = api_response(0, 'no');
        $this->assertFalse($res['status']);
    }
}
