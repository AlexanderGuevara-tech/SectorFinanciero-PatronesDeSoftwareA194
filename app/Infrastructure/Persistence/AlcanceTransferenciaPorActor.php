<?php

namespace App\Infrastructure\Persistence;

use App\Application\Account\AlcanceClientes;
use App\Application\Account\AlcanceCuentasTransferencia;
use App\Application\Account\AlcanceTransferenciaPorClientes;
use App\Domain\Account\Cuenta;
use App\Models\User;

/**
 * Operadores (manage-accounts) conservan el alcance por clientes operados.
 * Clientes solo pueden usar como origen sus propias cuentas y transferir a cualquier cuenta existente.
 */
final class AlcanceTransferenciaPorActor implements AlcanceCuentasTransferencia
{
    public function __construct(private AlcanceClientes $scope) {}

    public function permiteOrigen(int $actorId, Cuenta $cuenta): bool
    {
        $actor = User::find($actorId);

        if ($actor === null) {
            return false;
        }

        if ($actor->can('manage-accounts')) {
            return (new AlcanceTransferenciaPorClientes($this->scope))->permiteOrigen($actorId, $cuenta);
        }

        return $actor->customer_id !== null && (int) $actor->customer_id === $cuenta->customerId();
    }

    public function permiteDestino(int $actorId, Cuenta $cuenta): bool
    {
        $actor = User::find($actorId);

        if ($actor === null) {
            return false;
        }

        if ($actor->can('manage-accounts')) {
            return (new AlcanceTransferenciaPorClientes($this->scope))->permiteDestino($actorId, $cuenta);
        }

        return $actor->customer_id !== null;
    }
}
