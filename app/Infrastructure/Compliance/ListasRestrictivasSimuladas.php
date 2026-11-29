<?php

namespace App\Infrastructure\Compliance;

use App\Domain\Customer\PuertoListasRestrictivas;
use App\Domain\Customer\ResultadoListasRestrictivas;

/**
 * Simulated screening against document lists configured in config/compliance.php.
 */
final class ListasRestrictivasSimuladas implements PuertoListasRestrictivas
{
    public function evaluar(string $numeroDocumento): ResultadoListasRestrictivas
    {
        $documento = trim($numeroDocumento);
        if (in_array($documento, array_map('strval', (array) config('compliance.lists.sanctions', [])), true)) {
            return ResultadoListasRestrictivas::Sanctioned;
        }
        if (in_array($documento, array_map('strval', (array) config('compliance.lists.pep', [])), true)) {
            return ResultadoListasRestrictivas::Pep;
        }

        return ResultadoListasRestrictivas::Clean;
    }
}
