<?php

namespace App\Application\Account;

use App\Domain\Account\Cuenta;

/**
 * Alcance de operador: ambas cuentas deben pertenecer a clientes dentro del alcance del actor.
 */
final class AlcanceTransferenciaPorClientes implements AlcanceCuentasTransferencia
{
    public function __construct(private AlcanceClientes $scope) {}

    public function permiteOrigen(int $actorId, Cuenta $cuenta): bool
    {
        return $this->scope->contiene($actorId, $cuenta->customerId());
    }

    public function permiteDestino(int $actorId, Cuenta $cuenta): bool
    {
        return $this->scope->contiene($actorId, $cuenta->customerId());
    }
}
