<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SlugHelperTest extends TestCase
{
    public function testGenerateSlugBasic(): void
    {
        $this->assertSame('hello-world', generate_slug('Hello World'));
    }

    public function testGenerateSlugStripsSpecialChars(): void
    {
        $this->assertSame('shop-kart-2024', generate_slug('Shop Kart @ 2024!!!'));
    }

    public function testGenerateSlugCollapsesHyphens(): void
    {
        $this->assertSame('a-b-c', generate_slug('a---b__c'));
    }

    public function testGenerateSlugTrimsEdges(): void
    {
        $this->assertSame('edge', generate_slug('---edge---'));
    }

    public function testFormatPriceIndianCrore(): void
    {
        $this->assertSame('₹1.5 Crore', format_price_indian(15000000));
    }

    public function testFormatPriceIndianLakh(): void
    {
        $this->assertSame('₹2.5 Lakh', format_price_indian(250000));
    }

    public function testFormatPriceIndianSmall(): void
    {
        $this->assertSame('₹50,000', format_price_indian(50000));
    }

    public function testFormatPriceIndianZero(): void
    {
        $this->assertSame('₹0', format_price_indian(0));
    }
}
