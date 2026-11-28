<?php

namespace App\Domain\Customer;

/**
 * Colombian tax identification number (NIT) helpers.
 */
final class Nit
{
    /** @var list<int> DIAN weights applied from the rightmost digit. */
    private const PESOS = [3, 7, 13, 17, 19, 23, 29, 37, 41, 43, 47, 53, 59, 67, 71];

    /**
     * Computes the DIAN check digit (dígito de verificación) for a digits-only NIT.
     */
    public static function digitoVerificacion(string $nit): int
    {
        $suma = 0;
        foreach (array_reverse(str_split($nit)) as $posicion => $digito) {
            $suma += (int) $digito * self::PESOS[$posicion];
        }
        $residuo = $suma % 11;

        return $residuo >= 2 ? 11 - $residuo : $residuo;
    }
}
