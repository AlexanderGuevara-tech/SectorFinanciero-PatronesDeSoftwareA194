<?php

namespace App\Application\Compliance\Aml;

use DateTimeImmutable;

/** Puerto de lectura de la actividad acumulada por cliente (excluye cuentas internas). */
interface ActividadAml
{
    /** @return list<PerfilClienteAml> */
    public function perfiles(): array;

    /** @return list<MovimientoAml> */
    public function movimientos(int $customerId, DateTimeImmutable $desde, DateTimeImmutable $hasta): array;
}
