<?php

namespace App\Domain\Customer;

interface PuertoListasRestrictivas
{
    public function evaluar(string $numeroDocumento): ResultadoListasRestrictivas;
}
