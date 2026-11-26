<?php

namespace App\Domain\Loan;

/**
 * French amortization (fixed installment) and late-interest arithmetic, in bcmath strings.
 */
final class CalculadoraAmortizacionFrancesa
{
    private const ESCALA = 20;

    public const FACTOR_MORA = '1.5';

    public function cuota(string $principal, string $annualRate, int $months): string
    {
        $i = bcdiv($annualRate, '12', self::ESCALA);
        if (bccomp($i, '0', self::ESCALA) === 0) {
            return $this->redondear(bcdiv($principal, (string) $months, self::ESCALA));
        }
        $factor = bcpow(bcadd('1', $i, self::ESCALA), (string) $months, self::ESCALA);

        return $this->redondear(bcdiv(bcmul(bcmul($principal, $i, self::ESCALA), $factor, self::ESCALA), bcsub($factor, '1', self::ESCALA), self::ESCALA));
    }

    /** @return list<array{number: int, principal: string, interest: string}> */
    public function cronograma(string $principal, string $annualRate, int $months): array
    {
        $i = bcdiv($annualRate, '12', self::ESCALA);
        $cuota = $this->cuota($principal, $annualRate, $months);
        $saldo = bcadd($principal, '0', 2);
        $filas = [];
        for ($n = 1; $n <= $months; $n++) {
            $interes = $this->redondear(bcmul($saldo, $i, self::ESCALA));
            // The last installment absorbs the accumulated rounding difference.
            $capital = $n === $months ? $saldo : bcsub($cuota, $interes, 2);
            $saldo = bcsub($saldo, $capital, 2);
            $filas[] = ['number' => $n, 'principal' => $capital, 'interest' => $interes];
        }

        return $filas;
    }

    public function interesMoratorio(string $unpaid, string $annualRate, int $daysPastDue): string
    {
        $tasaDiaria = bcdiv(bcmul($annualRate, self::FACTOR_MORA, self::ESCALA), '360', self::ESCALA);

        return $this->redondear(bcmul(bcmul($unpaid, $tasaDiaria, self::ESCALA), (string) max(0, $daysPastDue), self::ESCALA));
    }

    private function redondear(string $valor): string
    {
        return bcadd($valor, str_starts_with($valor, '-') ? '-0.005' : '0.005', 2);
    }
}
