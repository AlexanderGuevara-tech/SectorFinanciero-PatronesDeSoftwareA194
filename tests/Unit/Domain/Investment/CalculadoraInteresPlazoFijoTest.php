<?php

namespace Tests\Unit\Domain\Investment;

use App\Domain\Investment\CalculadoraInteresPlazoFijo;
use PHPUnit\Framework\TestCase;

final class CalculadoraInteresPlazoFijoTest extends TestCase
{
    public function test_simple_interest_over_360_day_year(): void
    {
        $calculadora = new CalculadoraInteresPlazoFijo;

        $this->assertSame('50000.00', $calculadora->interes('1000000.00', '0.1000', 180));
        $this->assertSame('22500.00', $calculadora->interes('1000000.00', '0.0900', 90));
        $this->assertSame('0.00', $calculadora->interes('1000000.00', '0.1000', 0));
    }

    public function test_rounds_half_up_to_two_decimals(): void
    {
        $calculadora = new CalculadoraInteresPlazoFijo;

        // 100000.10 x 0.09 x 1/360 = 25.0000250 -> 25.00; 123456.78 x 0.11 x 7/360 = 264.0601...
        $this->assertSame('25.00', $calculadora->interes('100000.10', '0.0900', 1));
        $this->assertSame('264.06', $calculadora->interes('123456.78', '0.1100', 7));
        $this->assertSame('0.01', $calculadora->interes('100000.00', '0.000018', 1));
    }

    public function test_early_cancellation_pays_half_of_accrued_interest(): void
    {
        $this->assertSame('12500.00', (new CalculadoraInteresPlazoFijo)->interesCancelacion('1000000.00', '0.1000', 90));
    }
}
