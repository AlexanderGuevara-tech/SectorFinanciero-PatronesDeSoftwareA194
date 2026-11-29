<?php

namespace App\Application\Fraud\Reglas;

use App\Application\Account\TransferirFondosDTO;
use App\Application\Fraud\HallazgoFraude;
use App\Application\Fraud\HistorialFraude;
use App\Application\Fraud\ReglaFraude;

final class MontoAlto implements ReglaFraude
{
    /** @param array<string, string> $umbralPorMoneda */
    public function __construct(private array $umbralPorMoneda, private int $puntos) {}

    public function evaluar(TransferirFondosDTO $command, HistorialFraude $historial): ?HallazgoFraude
    {
        $umbral = $this->umbralPorMoneda[$command->currency] ?? null;
        if ($umbral === null || bccomp($command->amount, $umbral, 2) < 0) {
            return null;
        }

        return new HallazgoFraude('high_amount', $this->puntos, "Monto igual o superior a {$umbral} {$command->currency}.");
    }
}
