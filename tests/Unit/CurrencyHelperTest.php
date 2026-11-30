<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CurrencyHelperTest extends TestCase
{
    public function testSymbolFromCode(): void
    {
        $this->assertSame('$', sk_currency_symbol(['currency_code' => 'USD']));
        $this->assertSame('₹', sk_currency_symbol(['currency_code' => 'INR']));
        $this->assertSame('€', sk_currency_symbol(['currency_code' => 'EUR']));
    }

    public function testExplicitSymbolWins(): void
    {
        $this->assertSame('Rs', sk_currency_symbol([
            'currency_symbol' => 'Rs',
            'currency_code' => 'USD',
        ]));
    }

    public function testDefaultSymbolIsInr(): void
    {
        $this->assertSame('₹', sk_currency_symbol([]));
    }

    public function testCurrencyCodeNormalizesRm(): void
    {
        $this->assertSame('MYR', sk_currency_code(['currency_code' => 'RM']));
    }

    public function testCurrencyCodeDefault(): void
    {
        $this->assertSame('INR', sk_currency_code([]));
    }

    public function testMoneyFormat(): void
    {
        $this->assertSame('$1,234.50', sk_money(1234.5, ['currency_code' => 'USD']));
    }
}
