<?php

namespace App\Application\Fraud;

use App\Application\Account\TransferirFondosDTO;

interface RepositorioAlertasFraude
{
    public function registrar(TransferirFondosDTO $command, EvaluacionFraude $evaluacion): int;
}
