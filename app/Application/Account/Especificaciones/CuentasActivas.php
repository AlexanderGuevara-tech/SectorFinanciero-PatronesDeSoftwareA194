<?php

namespace App\Application\Account\Especificaciones;

use App\Application\Account\ContextoValidacionTransferencia;
use App\Application\Account\EspecificacionTransferencia;
use App\Application\Account\TipoFalloOperacion;

final class CuentasActivas implements EspecificacionTransferencia
{
    public function fallo(ContextoValidacionTransferencia $contexto): ?TipoFalloOperacion
    {
        return $contexto->cuentaOrigen()->estado()->permiteEscritura() && $contexto->cuentaDestino()->estado()->permiteEscritura()
            ? null
            : TipoFalloOperacion::AccountNotActive;
    }
}
