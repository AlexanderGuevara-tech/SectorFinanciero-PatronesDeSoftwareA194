<?php

namespace Tests\Feature;

use App\Application\Account\AlcanceClientes;
use App\Application\Account\PoliticaAutorizacion;
use App\Application\Account\PoliticaTransferencia;
use App\Application\Account\PuertoLimiteTransferencia;
use App\Application\Account\ResultadoOperacion;
use App\Application\Account\TipoFalloOperacion;
use App\Application\Account\TransferirFondos;
use App\Application\Account\TransferirFondosDTO;
use App\Domain\Account\FabricaPaquetesCuentas;
use App\Events\AlertaFraudeGenerada;
use App\Infrastructure\Account\LimiteSimulado;
use App\Infrastructure\Persistence\Cliente;
use App\Infrastructure\Persistence\RepositorioCuentasEloquent;
use App\Infrastructure\Persistence\RepositorioIdempotenciaEloquent;
use App\Infrastructure\Persistence\RepositorioLedgerEloquent;
use App\Infrastructure\Persistence\RepositorioOperacionesEloquent;
use App\Infrastructure\Persistence\UnidadDeTrabajoEloquent;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class FraudDetectionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_normal_transfer_commits_without_creating_an_alert(): void
    {
        Event::fake([AlertaFraudeGenerada::class]);
        [$actor, $source, $destination] = $this->accounts();

        $result = $this->transfer(new TransferirFondosDTO($actor, $source, $destination, 'COP', '25.00', 'normal'));

        $this->assertTrue($result->isCommitted());
        $this->assertSame(0, DB::table('fraud_alerts')->count());
        Event::assertNotDispatched(AlertaFraudeGenerada::class);
    }

    #[Test]
    public function a_suspicious_transfer_commits_and_records_an_open_alert(): void
    {
        Event::fake([AlertaFraudeGenerada::class]);
        config(['fraud.rules.high_amount.thresholds.COP' => '50.00']);
        [$actor, $source, $destination] = $this->accounts();

        $result = $this->transfer(new TransferirFondosDTO($actor, $source, $destination, 'COP', '60.00', 'suspicious'));

        $this->assertTrue($result->isCommitted());
        $this->assertSame('40.00', $this->balance($source));
        $alert = DB::table('fraud_alerts')->sole();
        $this->assertSame('alert', $alert->decision);
        $this->assertSame('open', $alert->status);
        $this->assertSame(50, (int) $alert->score);
        $this->assertSame('60.00', bcadd((string) $alert->amount, '0', 2));
        $this->assertSame([$actor, $source, $destination, 'COP'], [(int) $alert->actor_id, (int) $alert->source_account_id, (int) $alert->destination_account_id, $alert->currency]);
        $codes = array_column(json_decode($alert->findings, true), 'code');
        sort($codes);
        $this->assertSame(['high_amount', 'recent_account'], $codes);
        Event::assertDispatched(AlertaFraudeGenerada::class, fn (AlertaFraudeGenerada $event): bool => $event->alertaId === (int) $alert->id && $event->decision === 'alert');
    }

    #[Test]
    public function a_high_risk_transfer_is_blocked_without_moving_money_but_keeps_the_alert(): void
    {
        Event::fake([AlertaFraudeGenerada::class]);
        config(['fraud.rules.high_amount.thresholds.COP' => '50.00', 'fraud.rules.new_beneficiary.thresholds.COP' => '50.00', 'fraud.thresholds.block' => 70]);
        [$actor, $source, $destination] = $this->accounts();
        $this->previousTransfers($actor, $source, 5);

        $result = $this->transfer(new TransferirFondosDTO($actor, $source, $destination, 'COP', '60.00', 'blocked'));

        $this->assertSame(TipoFalloOperacion::FraudSuspected, $result->failure);
        $this->assertSame('100.00', $this->balance($source));
        $this->assertSame('0.00', $this->balance($destination));
        $this->assertSame(5, DB::table('transactions')->count());
        $this->assertSame(0, DB::table('ledger_lines')->count());
        $this->assertSame(0, DB::table('idempotency_keys')->count());
        $alert = DB::table('fraud_alerts')->sole();
        $this->assertSame('block', $alert->decision);
        $this->assertGreaterThanOrEqual(70, (int) $alert->score);
        Event::assertDispatched(AlertaFraudeGenerada::class, fn (AlertaFraudeGenerada $event): bool => $event->decision === 'block');
    }

    #[Test]
    public function a_transfer_rejected_by_the_limit_does_not_leave_a_fraud_alert(): void
    {
        Event::fake([AlertaFraudeGenerada::class]);
        config(['fraud.rules.high_amount.thresholds.COP' => '50.00']);
        $this->app->instance(PuertoLimiteTransferencia::class, new LimiteSimulado(['COP' => '55.00']));
        [$actor, $source, $destination] = $this->accounts();

        $result = $this->transfer(new TransferirFondosDTO($actor, $source, $destination, 'COP', '60.00', 'limit'));

        $this->assertSame(TipoFalloOperacion::TransferLimitExceeded, $result->failure);
        $this->assertSame(0, DB::table('fraud_alerts')->count());
        Event::assertNotDispatched(AlertaFraudeGenerada::class);
    }

    #[Test]
    public function retrying_a_blocked_transfer_with_the_same_request_key_keeps_a_single_alert(): void
    {
        Event::fake([AlertaFraudeGenerada::class]);
        config(['fraud.rules.high_amount.thresholds.COP' => '50.00', 'fraud.thresholds.block' => 50]);
        [$actor, $source, $destination] = $this->accounts();
        $command = new TransferirFondosDTO($actor, $source, $destination, 'COP', '60.00', 'retry-blocked');

        $first = $this->transfer($command);
        $retry = $this->transfer($command);

        $this->assertSame(TipoFalloOperacion::FraudSuspected, $first->failure);
        $this->assertSame(TipoFalloOperacion::FraudSuspected, $retry->failure);
        $this->assertSame(1, DB::table('fraud_alerts')->count());
        Event::assertDispatchedTimes(AlertaFraudeGenerada::class, 1);
    }

    #[Test]
    public function the_alert_event_is_dispatched_only_after_the_transaction_commits(): void
    {
        $this->assertInstanceOf(ShouldDispatchAfterCommit::class, new AlertaFraudeGenerada(1, 'alert', 40));
    }

    private function transfer(TransferirFondosDTO $command): ResultadoOperacion
    {
        return (new TransferirFondos(
            new UnidadDeTrabajoEloquent,
            new RepositorioCuentasEloquent(app()->make(FabricaPaquetesCuentas::class)),
            new class implements PoliticaAutorizacion
            {
                public function autorizar(int $actorId): void {}
            },
            new class implements AlcanceClientes
            {
                public function contiene(int $actorId, int $customerId): bool
                {
                    return true;
                }
            },
            new RepositorioOperacionesEloquent,
            new RepositorioLedgerEloquent,
            new RepositorioIdempotenciaEloquent,
            app(PoliticaTransferencia::class),
        ))->ejecutar($command);
    }

    /** @return array{int, int, int} */
    private function accounts(): array
    {
        $actor = User::factory()->create();
        $insert = static fn (int $customerId, string $balance): int => DB::table('accounts')->insertGetId([
            'saldo' => $balance, 'moneda' => 'COP', 'estado' => 'activa', 'tipo' => 'savings', 'familia' => 'personal',
            'customer_id' => $customerId, 'operado_por' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return [$actor->id, $insert(Cliente::factory()->create()->id, '100.00'), $insert(Cliente::factory()->create()->id, '0.00')];
    }

    private function previousTransfers(int $actor, int $source, int $count): void
    {
        $other = DB::table('accounts')->insertGetId([
            'saldo' => '0.00', 'moneda' => 'COP', 'estado' => 'activa', 'tipo' => 'savings', 'familia' => 'personal',
            'customer_id' => Cliente::factory()->create()->id, 'operado_por' => $actor, 'created_at' => now(), 'updated_at' => now(),
        ]);
        for ($i = 0; $i < $count; $i++) {
            DB::table('transactions')->insert([
                'kind' => 'transfer', 'currency' => 'COP', 'actor_id' => $actor, 'source_account_id' => $source,
                'destination_account_id' => $other, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function balance(int $accountId): string
    {
        return bcadd((string) DB::table('accounts')->where('id', $accountId)->value('saldo'), '0', 2);
    }
}
