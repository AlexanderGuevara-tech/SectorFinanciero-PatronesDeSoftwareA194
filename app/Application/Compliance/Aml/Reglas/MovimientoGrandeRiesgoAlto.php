<?php

namespace App\Application\Compliance\Aml\Reglas;

use App\Application\Compliance\Aml\ActividadAml;
use App\Application\Compliance\Aml\HallazgoAml;
use App\Application\Compliance\Aml\PerfilClienteAml;
use App\Application\Compliance\Aml\PeriodoAml;
use App\Application\Compliance\Aml\ReglaAml;
use DateTimeImmutable;

/** Cliente de riesgo alto con movimientos (entrada o salida) iguales o superiores al umbral. */
final class MovimientoGrandeRiesgoAlto implements ReglaAml
{
    /** @param array<string, string> $umbralPorMoneda */
    public function __construct(private array $umbralPorMoneda, private int $ventanaDias) {}

    public function evaluar(PerfilClienteAml $perfil, ActividadAml $actividad, DateTimeImmutable $fin): array
    {
        if ($perfil->nivelRiesgo !== 'high') {
            return [];
        }
        [$desde, $hasta] = PeriodoAml::ventana($fin, $this->ventanaDias);
        $porMoneda = [];
        foreach ($actividad->movimientos($perfil->customerId, $desde, $hasta) as $movimiento) {
            $umbral = $this->umbralPorMoneda[$movimiento->moneda] ?? null;
            if ($umbral !== null && bccomp($movimiento->montoAbsoluto(), $umbral, 2) >= 0) {
                $porMoneda[$movimiento->moneda][] = $movimiento->montoAbsoluto();
            }
        }

        $hallazgos = [];
        foreach ($porMoneda as $moneda => $montos) {
            $total = array_reduce($montos, fn (string $suma, string $monto): string => bcadd($suma, $monto, 2), '0.00');
            $umbral = $this->umbralPorMoneda[$moneda];
            $hallazgos[] = new HallazgoAml(
                'high_risk_large_movement',
                count($montos)." movimiento(s) de {$umbral} {$moneda} o más de un cliente de riesgo alto en {$this->ventanaDias} días.",
                $total, $moneda, $desde, $hasta,
                ['count' => count($montos), 'threshold' => $umbral, 'window_days' => $this->ventanaDias],
            );
        }

        return $hallazgos;
    }
}
