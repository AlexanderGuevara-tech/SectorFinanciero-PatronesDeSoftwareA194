<?php

namespace App\Application\Account\Especificaciones;

use App\Application\Account\ContextoValidacionTransferencia;
use App\Application\Account\EspecificacionTransferencia;
use App\Application\Account\TipoFalloOperacion;

final class AlcanceDeCuentas implements EspecificacionTransferencia
{
    public function fallo(ContextoValidacionTransferencia $contexto): ?TipoFalloOperacion
    {
        $source = $contexto->cuentaOrigen();
        $destination = $contexto->cuentaDestino();

        $alcance = $contexto->alcanceTransferencia();

        return $alcance->permiteOrigen($contexto->command->actorId, $source)
            && $alcance->permiteDestino($contexto->command->actorId, $destination)
            ? null
            : TipoFalloOperacion::OutOfScope;
    }
}
