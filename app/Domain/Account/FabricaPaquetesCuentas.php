<?php

namespace App\Domain\Account;

/**
 * Fábrica de paquetes de cuentas.
 * Encargada de crear paquetes de cuentas según la familia y el tipo de cuenta.
 */
interface FabricaPaquetesCuentas
{
    public function crear(string $familia, string $tipo): PaqueteCuenta;
}
