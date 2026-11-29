<?php

namespace App\Application\Fraud\Reglas;

use App\Application\Account\TransferirFondosDTO;
use App\Application\Fraud\HallazgoFraude;
use App\Application\Fraud\HistorialFraude;
use App\Application\Fraud\ReglaFraude;

final class VelocidadTransferencias implements ReglaFraude
{
    public function __construct(private int $maximoPrevias, private int $ventanaMinutos, private int $puntos) {}

    public function evaluar(TransferirFondosDTO $command, HistorialFraude $historial): ?HallazgoFraude
    {
        $recientes = $historial->transferenciasRecientes($command->sourceAccountId, $this->ventanaMinutos);
        if ($recientes < $this->maximoPrevias) {
            return null;
        }

        return new HallazgoFraude('velocity', $this->puntos, "{$recientes} transferencias desde la cuenta origen en los últimos {$this->ventanaMinutos} minutos.");
    }
}
