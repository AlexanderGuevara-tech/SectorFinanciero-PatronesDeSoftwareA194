<?php

namespace App\Application\Fraud;

use App\Application\Account\TransferirFondosDTO;

/**
 * Scores a transfer synchronously by adding the points of every rule it triggers.
 */
final class MotorFraude
{
    /** @param list<ReglaFraude> $reglas */
    public function __construct(
        private array $reglas,
        private int $umbralAlerta,
        private int $umbralBloqueo,
    ) {}

    public function evaluar(TransferirFondosDTO $command, HistorialFraude $historial): EvaluacionFraude
    {
        $hallazgos = [];
        foreach ($this->reglas as $regla) {
            $hallazgo = $regla->evaluar($command, $historial);
            if ($hallazgo !== null) {
                $hallazgos[] = $hallazgo;
            }
        }

        $puntaje = array_sum(array_map(fn (HallazgoFraude $hallazgo): int => $hallazgo->puntos, $hallazgos));

        return new EvaluacionFraude($puntaje, $this->decidir($puntaje), $hallazgos);
    }

    private function decidir(int $puntaje): DecisionFraude
    {
        if ($puntaje >= $this->umbralBloqueo) {
            return DecisionFraude::Bloquear;
        }
        if ($puntaje >= $this->umbralAlerta) {
            return DecisionFraude::Alertar;
        }

        return DecisionFraude::Permitir;
    }
}
