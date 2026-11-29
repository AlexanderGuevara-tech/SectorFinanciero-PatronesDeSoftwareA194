<?php

namespace App\Application\Compliance\Aml\Reglas;

use App\Application\Compliance\Aml\ActividadAml;
use App\Application\Compliance\Aml\HallazgoAml;
use App\Application\Compliance\Aml\PerfilClienteAml;
use App\Application\Compliance\Aml\PeriodoAml;
use App\Application\Compliance\Aml\ReglaAml;
use DateTimeImmutable;

/** Entradas totales de la ventana mayores que multiplicador × ingreso mensual declarado. */
final class IngresoInconsistente implements ReglaAml
{
    public function __construct(private string $multiplicador, private int $ventanaDias) {}

    public function evaluar(PerfilClienteAml $perfil, ActividadAml $actividad, DateTimeImmutable $fin): array
    {
        if ($perfil->ingresoMensual === null || bccomp($perfil->ingresoMensual, '0', 2) <= 0) {
            return [];
        }
        [$desde, $hasta] = PeriodoAml::ventana($fin, $this->ventanaDias);
        $total = '0.00';
        foreach ($actividad->movimientos($perfil->customerId, $desde, $hasta) as $movimiento) {
            if ($movimiento->esEntrada() && $movimiento->moneda === $perfil->monedaIngreso) {
                $total = bcadd($total, $movimiento->monto, 2);
            }
        }
        $limite = bcmul($perfil->ingresoMensual, $this->multiplicador, 2);
        if (bccomp($total, $limite, 2) <= 0) {
            return [];
        }

        return [new HallazgoAml(
            'income_mismatch',
            "Entradas de {$total} {$perfil->monedaIngreso} en {$this->ventanaDias} días superan {$this->multiplicador} veces el ingreso mensual declarado ({$perfil->ingresoMensual}).",
            $total, $perfil->monedaIngreso, $desde, $hasta,
            ['monthly_income' => $perfil->ingresoMensual, 'multiplier' => $this->multiplicador, 'limit' => $limite, 'window_days' => $this->ventanaDias],
        )];
    }
}
