<?php

namespace App\Application\Fraud\Reglas;

use App\Application\Account\TransferirFondosDTO;
use App\Application\Fraud\HallazgoFraude;
use App\Application\Fraud\HistorialFraude;
use App\Application\Fraud\ReglaFraude;

final class MontoInusual implements ReglaFraude
{
    public function __construct(private string $multiplicador, private int $minimoHistorial, private int $puntos) {}

    public function evaluar(TransferirFondosDTO $command, HistorialFraude $historial): ?HallazgoFraude
    {
        if ($historial->cantidadSalidas($command->sourceAccountId, $command->currency) < $this->minimoHistorial) {
            return null;
        }
        $promedio = $historial->montoPromedioSalidas($command->sourceAccountId, $command->currency);
        if ($promedio === null || bccomp($promedio, '0.00', 2) <= 0) {
            return null;
        }
        if (bccomp($command->amount, bcmul($promedio, $this->multiplicador, 2), 2) < 0) {
            return null;
        }

        return new HallazgoFraude('unusual_amount', $this->puntos, "Monto al menos {$this->multiplicador} veces el promedio histórico ({$promedio} {$command->currency}).");
    }
}
