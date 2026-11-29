<?php

namespace App\Application\Compliance\Aml\Reglas;

use App\Application\Compliance\Aml\ActividadAml;
use App\Application\Compliance\Aml\HallazgoAml;
use App\Application\Compliance\Aml\MovimientoAml;
use App\Application\Compliance\Aml\PerfilClienteAml;
use App\Application\Compliance\Aml\PeriodoAml;
use App\Application\Compliance\Aml\ReglaAml;
use DateTimeImmutable;

/** Structuring: N o más entradas justo por debajo del umbral de reporte dentro de la ventana. */
final class Fraccionamiento implements ReglaAml
{
    /** @param array<string, string> $umbralPorMoneda */
    public function __construct(
        private array $umbralPorMoneda,
        private string $margenPorcentaje,
        private int $cantidadMinima,
        private int $ventanaDias,
    ) {}

    public function evaluar(PerfilClienteAml $perfil, ActividadAml $actividad, DateTimeImmutable $fin): array
    {
        [$desde, $hasta] = PeriodoAml::ventana($fin, $this->ventanaDias);
        $porMoneda = [];
        foreach ($actividad->movimientos($perfil->customerId, $desde, $hasta) as $movimiento) {
            if ($this->esJustoDebajo($movimiento)) {
                $porMoneda[$movimiento->moneda][] = $movimiento->monto;
            }
        }

        $hallazgos = [];
        foreach ($porMoneda as $moneda => $montos) {
            if (count($montos) < $this->cantidadMinima) {
                continue;
            }
            $total = array_reduce($montos, fn (string $suma, string $monto): string => bcadd($suma, $monto, 2), '0.00');
            $umbral = $this->umbralPorMoneda[$moneda];
            $hallazgos[] = new HallazgoAml(
                'structuring',
                count($montos)." entradas justo por debajo del umbral de {$umbral} {$moneda} en {$this->ventanaDias} días.",
                $total, $moneda, $desde, $hasta,
                ['count' => count($montos), 'threshold' => $umbral, 'window_days' => $this->ventanaDias],
            );
        }

        return $hallazgos;
    }

    private function esJustoDebajo(MovimientoAml $movimiento): bool
    {
        $umbral = $this->umbralPorMoneda[$movimiento->moneda] ?? null;
        if ($umbral === null || ! $movimiento->esEntrada()) {
            return false;
        }
        $minimo = bcdiv(bcmul($umbral, bcsub('100', $this->margenPorcentaje, 4), 4), '100', 2);

        return bccomp($movimiento->monto, $minimo, 2) >= 0 && bccomp($movimiento->monto, $umbral, 2) < 0;
    }
}
