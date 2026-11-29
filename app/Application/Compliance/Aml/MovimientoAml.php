<?php

namespace App\Application\Compliance\Aml;

use DateTimeImmutable;

/** Línea de ledger de una cuenta de cliente: monto positivo = entrada, negativo = salida. */
final readonly class MovimientoAml
{
    public function __construct(
        public string $tipo,
        public string $monto,
        public string $moneda,
        public DateTimeImmutable $ocurridoEn,
    ) {}

    public function esEntrada(): bool
    {
        return bccomp($this->monto, '0', 2) > 0;
    }

    public function montoAbsoluto(): string
    {
        return ltrim($this->monto, '-');
    }
}
