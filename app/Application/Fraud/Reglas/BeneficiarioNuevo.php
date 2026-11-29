<?php

namespace App\Application\Fraud\Reglas;

use App\Application\Account\TransferirFondosDTO;
use App\Application\Fraud\HallazgoFraude;
use App\Application\Fraud\HistorialFraude;
use App\Application\Fraud\ReglaFraude;

final class BeneficiarioNuevo implements ReglaFraude
{
    /** @param array<string, string> $umbralPorMoneda */
    public function __construct(private array $umbralPorMoneda, private int $puntos) {}

    public function evaluar(TransferirFondosDTO $command, HistorialFraude $historial): ?HallazgoFraude
    {
        $umbral = $this->umbralPorMoneda[$command->currency] ?? null;
        if ($umbral === null || bccomp($command->amount, $umbral, 2) < 0) {
            return null;
        }
        if ($historial->destinoConocido($command->sourceAccountId, $command->destinationAccountId)) {
            return null;
        }

        return new HallazgoFraude('new_beneficiary', $this->puntos, 'Primera transferencia a este beneficiario con un monto significativo.');
    }
}
