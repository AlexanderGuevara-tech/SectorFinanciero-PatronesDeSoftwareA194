<?php

namespace Tests\Unit\Application\Compliance;

use App\Application\Compliance\Aml\ActividadAml;
use App\Application\Compliance\Aml\HallazgoAml;
use App\Application\Compliance\Aml\MonitorAml;
use App\Application\Compliance\Aml\MovimientoAml;
use App\Application\Compliance\Aml\PerfilClienteAml;
use App\Application\Compliance\Aml\Reglas\Fraccionamiento;
use App\Application\Compliance\Aml\Reglas\IngresoInconsistente;
use App\Application\Compliance\Aml\Reglas\MovimientoGrandeRiesgoAlto;
use App\Application\Compliance\Aml\RepositorioCasosAml;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ReglasAmlTest extends TestCase
{
    #[Test]
    public function structuring_triggers_at_the_minimum_count_of_deposits_just_below_the_threshold(): void
    {
        $actividad = $this->actividad([1 => ['9000.00', '9500.00', '9999.99']]);

        $hallazgos = $this->fraccionamiento()->evaluar($this->perfil(1), $actividad, $this->fin());

        $this->assertCount(1, $hallazgos);
        $this->assertSame('structuring', $hallazgos[0]->codigo);
        $this->assertSame('28499.99', $hallazgos[0]->monto);
        $this->assertSame('COP', $hallazgos[0]->moneda);
        $this->assertSame('2026-11-23', $hallazgos[0]->desde->format('Y-m-d'));
        $this->assertSame('2026-11-29', $hallazgos[0]->hasta->format('Y-m-d'));
    }

    #[Test]
    public function structuring_does_not_trigger_below_the_count_or_outside_the_band(): void
    {
        $regla = $this->fraccionamiento();

        $this->assertSame([], $regla->evaluar($this->perfil(1), $this->actividad([1 => ['9000.00', '9500.00']]), $this->fin()));
        $this->assertSame([], $regla->evaluar($this->perfil(1), $this->actividad([1 => ['8999.99', '10000.00', '9500.00', '-9500.00']]), $this->fin()));
    }

    #[Test]
    public function income_mismatch_triggers_only_above_multiplier_times_declared_income(): void
    {
        $regla = new IngresoInconsistente('3', 30);
        $perfil = $this->perfil(1, ingreso: '1000.00');

        $this->assertSame([], $regla->evaluar($perfil, $this->actividad([1 => ['2000.00', '1000.00', '-5000.00']]), $this->fin()));

        $hallazgos = $regla->evaluar($perfil, $this->actividad([1 => ['2000.00', '1000.01']]), $this->fin());
        $this->assertCount(1, $hallazgos);
        $this->assertSame('income_mismatch', $hallazgos[0]->codigo);
        $this->assertSame('3000.01', $hallazgos[0]->monto);
        $this->assertSame('2026-10-31', $hallazgos[0]->desde->format('Y-m-d'));
    }

    #[Test]
    public function income_mismatch_skips_customers_without_declared_income(): void
    {
        $this->assertSame([], (new IngresoInconsistente('3', 30))->evaluar($this->perfil(1), $this->actividad([1 => ['999999.00']]), $this->fin()));
    }

    #[Test]
    public function high_risk_large_movement_triggers_at_threshold_for_high_risk_only(): void
    {
        $regla = new MovimientoGrandeRiesgoAlto(['COP' => '20000.00'], 30);
        $actividad = $this->actividad([1 => ['-20000.00', '19999.99']]);

        $hallazgos = $regla->evaluar($this->perfil(1, riesgo: 'high'), $actividad, $this->fin());
        $this->assertCount(1, $hallazgos);
        $this->assertSame('high_risk_large_movement', $hallazgos[0]->codigo);
        $this->assertSame('20000.00', $hallazgos[0]->monto);

        $this->assertSame([], $regla->evaluar($this->perfil(1, riesgo: 'medium'), $actividad, $this->fin()));
        $this->assertSame([], $regla->evaluar($this->perfil(1, riesgo: 'high'), $this->actividad([1 => ['19999.99']]), $this->fin()));
    }

    #[Test]
    public function the_monitor_runs_every_rule_for_every_customer_and_counts_only_new_cases(): void
    {
        $actividad = $this->actividad([1 => ['9000.00', '9500.00', '9999.99'], 2 => ['100.00']], [$this->perfil(1), $this->perfil(2)]);
        $casos = new class implements RepositorioCasosAml
        {
            /** @var array<string, true> */
            public array $claves = [];

            public function registrarSiNoExiste(int $customerId, HallazgoAml $hallazgo): bool
            {
                $clave = $customerId.$hallazgo->codigo.$hallazgo->desde->format('Ymd');
                if (isset($this->claves[$clave])) {
                    return false;
                }
                $this->claves[$clave] = true;

                return true;
            }
        };
        $monitor = new MonitorAml([$this->fraccionamiento()], $actividad, $casos);

        $this->assertSame(1, $monitor->ejecutar($this->fin()));
        $this->assertSame(0, $monitor->ejecutar($this->fin()));
    }

    private function fraccionamiento(): Fraccionamiento
    {
        return new Fraccionamiento(['COP' => '10000.00'], '10', 3, 7);
    }

    private function fin(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-11-29 10:00:00');
    }

    private function perfil(int $id, string $riesgo = 'low', ?string $ingreso = null): PerfilClienteAml
    {
        return new PerfilClienteAml($id, $riesgo, $ingreso, 'COP');
    }

    /**
     * @param  array<int, list<string>>  $montosPorCliente
     * @param  list<PerfilClienteAml>  $perfiles
     */
    private function actividad(array $montosPorCliente, array $perfiles = []): ActividadAml
    {
        return new class($montosPorCliente, $perfiles) implements ActividadAml
        {
            /**
             * @param  array<int, list<string>>  $montos
             * @param  list<PerfilClienteAml>  $perfiles
             */
            public function __construct(private array $montos, private array $perfiles) {}

            public function perfiles(): array
            {
                return $this->perfiles;
            }

            public function movimientos(int $customerId, DateTimeImmutable $desde, DateTimeImmutable $hasta): array
            {
                return array_map(fn (string $monto): MovimientoAml => new MovimientoAml('cash_deposit', $monto, 'COP', $hasta), $this->montos[$customerId] ?? []);
            }
        };
    }
}
