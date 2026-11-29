<?php

namespace App\Application\Account;

use App\Domain\Account\Cuenta;

/**
 * Decide si un actor puede usar una cuenta como origen o destino de una transferencia.
 */
interface AlcanceCuentasTransferencia
{
    public function permiteOrigen(int $actorId, Cuenta $cuenta): bool;

    public function permiteDestino(int $actorId, Cuenta $cuenta): bool;
}
