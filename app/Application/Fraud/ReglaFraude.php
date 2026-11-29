<?php

namespace App\Application\Fraud;

use App\Application\Account\TransferirFondosDTO;

interface ReglaFraude
{
    public function evaluar(TransferirFondosDTO $command, HistorialFraude $historial): ?HallazgoFraude;
}
