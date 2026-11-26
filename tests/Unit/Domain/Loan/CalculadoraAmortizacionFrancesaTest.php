<?php

namespace Tests\Unit\Domain\Loan;

use App\Domain\Loan\CalculadoraAmortizacionFrancesa;
use PHPUnit\Framework\TestCase;

final class CalculadoraAmortizacionFrancesaTest extends TestCase
{
    public function test_fixed_installment_and_principal_sum_matches_exactly(): void
    {
        $calculadora = new CalculadoraAmortizacionFrancesa;

        $cronograma = $calculadora->cronograma('1000000.00', '0.1200', 12);

        $this->assertSame('88848.79', $calculadora->cuota('1000000.00', '0.1200', 12));
        $this->assertCount(12, $cronograma);
        $this->assertSame(['number' => 1, 'principal' => '78848.79', 'interest' => '10000.00'], $cronograma[0]);
        $suma = array_reduce($cronograma, fn (string $total, array $fila): string => bcadd($total, $fila['principal'], 2), '0.00');
        $this->assertSame('1000000.00', $suma);
        foreach (array_slice($cronograma, 0, 11) as $fila) {
            $this->assertSame('88848.79', bcadd($fila['principal'], $fila['interest'], 2));
        }
    }

    public function test_late_interest_formula(): void
    {
        // 88848.79 x (0.12 x 1.5) / 360 x 10 = 444.24395 -> 444.24
        $this->assertSame('444.24', (new CalculadoraAmortizacionFrancesa)->interesMoratorio('88848.79', '0.1200', 10));
    }
}
