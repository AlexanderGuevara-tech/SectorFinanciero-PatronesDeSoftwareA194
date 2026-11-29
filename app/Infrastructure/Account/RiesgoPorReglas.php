<?php

namespace App\Infrastructure\Account;

use App\Application\Account\PuertoRiesgoTransferencia;
use App\Application\Account\TransferirFondosDTO;
use App\Application\Fraud\DecisionFraude;
use App\Application\Fraud\HistorialFraude;
use App\Application\Fraud\MotorFraude;
use App\Application\Fraud\RepositorioAlertasFraude;
use App\Events\AlertaFraudeGenerada;

/**
 * Real-time risk adapter: scores the transfer, records an alert when suspicious
 * and rejects it when the score reaches the block threshold.
 */
final class RiesgoPorReglas implements PuertoRiesgoTransferencia
{
    public function __construct(
        private MotorFraude $motor,
        private HistorialFraude $historial,
        private RepositorioAlertasFraude $alertas,
    ) {}

    public function seguro(TransferirFondosDTO $command): bool
    {
        $evaluacion = $this->motor->evaluar($command, $this->historial);
        if ($evaluacion->decision === DecisionFraude::Permitir) {
            return true;
        }

        // A retried request (same idempotency key) must not raise a second alert.
        if (! $this->alertas->existeParaSolicitud($command->requestKey)) {
            $alertaId = $this->alertas->registrar($command, $evaluacion);
            AlertaFraudeGenerada::dispatch($alertaId, $evaluacion->decision->value, $evaluacion->puntaje);
        }

        return $evaluacion->decision !== DecisionFraude::Bloquear;
    }
}
