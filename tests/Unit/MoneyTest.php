<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_formats_piastres_as_pounds(): void
    {
        $this->assertSame('1,250.75 EGP', Money::format(125075));
        $this->assertSame('0.05 EGP', Money::format(5));
        $this->assertSame('-12.00 EGP', Money::format(-1200));
        $this->assertSame('99.00', Money::format(9900, false));
    }

    public function test_it_parses_decimal_amounts(): void
    {
        $this->assertSame(125075, Money::parse('1,250.75'));
        $this->assertSame(45000, Money::parse('450'));
        $this->assertSame(45050, Money::parse('450.5'));
        $this->assertSame(0, Money::parse('0.00'));
    }

    public function test_it_rejects_amounts_it_cannot_read(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::parse('12.345');
    }

    public function test_it_round_trips_through_decimal_strings(): void
    {
        $this->assertSame('1250.75', Money::toDecimal(125075));
        $this->assertSame('0.09', Money::toDecimal(9));
        $this->assertSame(125075, Money::parse(Money::toDecimal(125075)));
    }

    public function test_it_applies_basis_points_with_rounding(): void
    {
        $this->assertSame(375, Money::bps(25000, 150));
        $this->assertSame(1, Money::bps(3, 2000));
        $this->assertSame(0, Money::bps(0, 500));
    }
}
