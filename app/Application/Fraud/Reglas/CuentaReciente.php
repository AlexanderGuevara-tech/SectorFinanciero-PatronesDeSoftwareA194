<?php

namespace App\Application\Fraud\Reglas;

use App\Application\Account\TransferirFondosDTO;
use App\Application\Fraud\HallazgoFraude;
use App\Application\Fraud\HistorialFraude;
use App\Application\Fraud\ReglaFraude;

final class CuentaReciente implements ReglaFraude
{
    public function __construct(private int $diasMinimos, private int $puntos) {}

    public function evaluar(TransferirFondosDTO $command, HistorialFraude $historial): ?HallazgoFraude
    {
        $antiguedad = $historial->antiguedadCuentaDias($command->sourceAccountId);
        if ($antiguedad >= $this->diasMinimos) {
            return null;
        }

        return new HallazgoFraude('recent_account', $this->puntos, "Cuenta origen abierta hace {$antiguedad} días.");
    }
}
