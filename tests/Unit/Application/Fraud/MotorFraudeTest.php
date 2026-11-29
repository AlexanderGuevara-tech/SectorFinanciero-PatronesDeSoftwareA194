<?php

namespace Tests\Unit\Application\Fraud;

use App\Application\Account\TransferirFondosDTO;
use App\Application\Fraud\DecisionFraude;
use App\Application\Fraud\HistorialFraude;
use App\Application\Fraud\MotorFraude;
use App\Application\Fraud\Reglas\BeneficiarioNuevo;
use App\Application\Fraud\Reglas\CuentaReciente;
use App\Application\Fraud\Reglas\MontoAlto;
use App\Application\Fraud\Reglas\MontoInusual;
use App\Application\Fraud\Reglas\VelocidadTransferencias;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class MotorFraudeTest extends TestCase
{
    #[Test]
    public function it_allows_a_transfer_that_triggers_no_rule(): void
    {
        $evaluacion = $this->motor()->evaluar($this->command('100.00'), $this->historial());

        $this->assertSame(0, $evaluacion->puntaje);
        $this->assertSame(DecisionFraude::Permitir, $evaluacion->decision);
        $this->assertSame([], $evaluacion->hallazgos);
    }

    #[Test]
    public function high_amount_alone_generates_an_alert(): void
    {
        $evaluacion = $this->motor()->evaluar($this->command('5000000.00'), $this->historial());

        $this->assertSame(40, $evaluacion->puntaje);
        $this->assertSame(DecisionFraude::Alertar, $evaluacion->decision);
        $this->assertSame(['high_amount'], $evaluacion->codigos());
    }

    #[Test]
    public function high_amount_is_measured_per_currency(): void
    {
        $evaluacion = $this->motor()->evaluar($this->command('5000000.00', 'USD'), $this->historial());

        $this->assertSame(['high_amount'], $evaluacion->codigos());
        $this->assertSame([], $this->motor()->evaluar($this->command('999.99', 'USD'), $this->historial())->codigos());
    }

    #[Test]
    public function velocity_counts_recent_transfers_from_the_source_account(): void
    {
        $this->assertSame([], $this->motor()->evaluar($this->command('100.00'), $this->historial(recientes: 4))->codigos());
        $this->assertSame(['velocity'], $this->motor()->evaluar($this->command('100.00'), $this->historial(recientes: 5))->codigos());
    }

    #[Test]
    public function unusual_amount_requires_enough_history_and_a_multiple_of_the_average(): void
    {
        $this->assertSame([], $this->motor()->evaluar($this->command('1000.00'), $this->historial(promedio: '100.00', previas: 2))->codigos());
        $this->assertSame([], $this->motor()->evaluar($this->command('499.99'), $this->historial(promedio: '100.00', previas: 3))->codigos());
        $this->assertSame(['unusual_amount'], $this->motor()->evaluar($this->command('500.00'), $this->historial(promedio: '100.00', previas: 3))->codigos());
    }

    #[Test]
    public function new_beneficiary_only_counts_above_its_amount_threshold(): void
    {
        $this->assertSame([], $this->motor()->evaluar($this->command('999999.99'), $this->historial(destinoConocido: false))->codigos());
        $this->assertSame(['new_beneficiary'], $this->motor()->evaluar($this->command('1000000.00'), $this->historial(destinoConocido: false))->codigos());
    }

    #[Test]
    public function recently_opened_source_account_adds_points(): void
    {
        $this->assertSame(['recent_account'], $this->motor()->evaluar($this->command('100.00'), $this->historial(antiguedadDias: 6))->codigos());
        $this->assertSame([], $this->motor()->evaluar($this->command('100.00'), $this->historial(antiguedadDias: 7))->codigos());
    }

    #[Test]
    public function combined_findings_reaching_the_block_threshold_block_the_transfer(): void
    {
        $evaluacion = $this->motor()->evaluar($this->command('5000000.00'), $this->historial(recientes: 5));

        $this->assertSame(80, $evaluacion->puntaje);
        $this->assertSame(DecisionFraude::Bloquear, $evaluacion->decision);
        $this->assertSame(['high_amount', 'velocity'], $this->sorted($evaluacion->codigos()));
    }

    private function motor(): MotorFraude
    {
        return new MotorFraude([
            new MontoAlto(['COP' => '5000000.00', 'USD' => '1000.00'], 40),
            new VelocidadTransferencias(5, 10, 40),
            new MontoInusual('5', 3, 30),
            new BeneficiarioNuevo(['COP' => '1000000.00', 'USD' => '250.00'], 20),
            new CuentaReciente(7, 10),
        ], umbralAlerta: 30, umbralBloqueo: 70);
    }

    private function historial(int $recientes = 0, ?string $promedio = null, int $previas = 0, bool $destinoConocido = true, int $antiguedadDias = 365): HistorialFraude
    {
        return new class($recientes, $promedio, $previas, $destinoConocido, $antiguedadDias) implements HistorialFraude
        {
            public function __construct(private int $recientes, private ?string $promedio, private int $previas, private bool $destinoConocido, private int $antiguedadDias) {}

            public function transferenciasRecientes(int $cuentaOrigenId, int $minutos): int
            {
                return $this->recientes;
            }

            public function montoPromedioSalidas(int $cuentaOrigenId, string $moneda): ?string
            {
                return $this->promedio;
            }

            public function cantidadSalidas(int $cuentaOrigenId, string $moneda): int
            {
                return $this->previas;
            }

            public function destinoConocido(int $cuentaOrigenId, int $cuentaDestinoId): bool
            {
                return $this->destinoConocido;
            }

            public function antiguedadCuentaDias(int $cuentaId): int
            {
                return $this->antiguedadDias;
            }
        };
    }

    private function command(string $amount, string $currency = 'COP'): TransferirFondosDTO
    {
        return new TransferirFondosDTO(7, 10, 20, $currency, $amount, 'key-1');
    }

    /** @param list<string> $codigos @return list<string> */
    private function sorted(array $codigos): array
    {
        sort($codigos);

        return $codigos;
    }
}
