<?php

namespace App\Domain\Investment;

/**
 * Simple interest for fixed-term deposits (CDT) on a 360-day year, in bcmath strings.
 */
final class CalculadoraInteresPlazoFijo
{
    private const ESCALA = 20;

    public const FACTOR_CANCELACION = '0.5';

    public function interes(string $principal, string $annualRate, int $days): string
    {
        $diaria = bcdiv($annualRate, '360', self::ESCALA);

        return $this->redondear(bcmul(bcmul($principal, $diaria, self::ESCALA), (string) max(0, $days), self::ESCALA));
    }

    /** Early cancellation forfeits half of the interest accrued to date. */
    public function interesCancelacion(string $principal, string $annualRate, int $daysElapsed): string
    {
        $diaria = bcdiv($annualRate, '360', self::ESCALA);
        $causado = bcmul(bcmul($principal, $diaria, self::ESCALA), (string) max(0, $daysElapsed), self::ESCALA);

        return $this->redondear(bcmul($causado, self::FACTOR_CANCELACION, self::ESCALA));
    }

    private function redondear(string $valor): string
    {
        return bcadd($valor, str_starts_with($valor, '-') ? '-0.005' : '0.005', 2);
    }
}
