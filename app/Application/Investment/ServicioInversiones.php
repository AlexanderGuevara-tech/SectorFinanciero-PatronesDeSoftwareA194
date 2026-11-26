<?php

namespace App\Application\Investment;

use App\Application\Account\RepositorioIdempotencia;
use App\Application\Account\RepositorioLedger;
use App\Application\Account\RepositorioOperaciones;
use App\Application\Account\UnidadDeTrabajo;
use App\Domain\Account\RepositorioCuentas;
use App\Domain\Investment\CalculadoraInteresPlazoFijo;
use App\Domain\Investment\Inversion;
use App\Domain\Investment\RepositorioInversiones;
use Carbon\CarbonImmutable;

/**
 * Fixed-term deposits (CDT): opening, settlement at maturity and early cancellation against the ledger.
 */
final class ServicioInversiones
{
    public function __construct(
        private RepositorioInversiones $investments,
        private RepositorioCuentas $accounts,
        private UnidadDeTrabajo $unit,
        private RepositorioOperaciones $operations,
        private RepositorioLedger $ledger,
        private RepositorioIdempotencia $idempotency,
        private CalculadoraInteresPlazoFijo $calculator,
    ) {}

    public function abrir(int $actorId, int $customerId, int $sourceAccountId, string $amount, int $termDays, string $requestKey): Inversion
    {
        $rate = config('inversiones.rates.'.$termDays);
        if (! preg_match('/^\d{1,16}\.\d{2}$/', $amount) || bccomp($amount, (string) config('inversiones.min_amount'), 2) < 0
            || $rate === null || $requestKey === '' || strlen($requestKey) > 150) {
            throw new \InvalidArgumentException('Monto, plazo o clave de solicitud inválidos.');
        }
        $rate = bcadd((string) $rate, '0', 4);

        return $this->unit->ejecutar(function () use ($actorId, $customerId, $sourceAccountId, $amount, $termDays, $rate, $requestKey): Inversion {
            $key = 'investment-open:'.$requestKey;
            $fingerprint = hash('sha256', implode('|', [$key, $customerId, $sourceAccountId, $amount, $termDays, $actorId]));
            $existing = $this->idempotency->buscar($key);
            if ($existing !== null) {
                $investment = $this->investments->porClaveSolicitud($key);
                if ($existing['payload_fingerprint'] !== $fingerprint || $investment === null) {
                    throw new \RuntimeException('Conflicto de idempotencia en la apertura.');
                }

                return $investment;
            }
            $internalId = (int) config('inversiones.account_id');
            $currency = (string) config('inversiones.currency');
            $transactionId = $this->mover($sourceAccountId, $internalId, $amount, $currency, $actorId, 'investment_open', $customerId);
            $opened = CarbonImmutable::now()->startOfDay();
            $id = $this->investments->crear([
                'customer_id' => $customerId, 'source_account_id' => $sourceAccountId, 'opened_by' => $actorId,
                'currency' => $currency, 'principal' => $amount, 'annual_rate' => $rate, 'term_days' => $termDays,
                'opened_on' => $opened->toDateString(), 'maturity_date' => $opened->addDays($termDays)->toDateString(),
                'expected_interest' => $this->calculator->interes($amount, $rate, $termDays),
                'request_key' => $key, 'open_transaction_id' => $transactionId,
            ]);
            $this->idempotency->guardar($key, $fingerprint, $transactionId);

            return $this->investments->porId($id);
        });
    }

    /** @return int number of investments settled */
    public function liquidarVencidas(?CarbonImmutable $today = null): int
    {
        $today = ($today ?? CarbonImmutable::now())->startOfDay();
        $settled = 0;
        foreach ($this->investments->activasVencidas($today->toDateString()) as $id) {
            $settled += $this->unit->ejecutar(function () use ($id, $today): int {
                $investment = $this->investments->porIdBloqueada($id);
                if ($investment === null || $investment->status !== 'active' || $investment->maturityDate > $today->toDateString()) {
                    return 0;
                }
                $this->cerrar($investment, 'matured', $investment->expectedInterest, $investment->openedBy, 'investment_settle');

                return 1;
            });
        }

        return $settled;
    }

    public function cancelar(int $investmentId, int $actorId, int $customerId): Inversion
    {
        return $this->unit->ejecutar(function () use ($investmentId, $actorId, $customerId): Inversion {
            $investment = $this->investments->porIdBloqueada($investmentId);
            if ($investment === null || $investment->customerId !== $customerId) {
                throw new \RuntimeException('Solo el titular puede cancelar esta inversión.');
            }
            if ($investment->status !== 'active') {
                throw new \RuntimeException('La inversión no está activa.');
            }
            $today = CarbonImmutable::now()->startOfDay();
            if ($investment->maturityDate <= $today->toDateString()) {
                throw new \RuntimeException('La inversión ya venció; se liquida al vencimiento.');
            }
            $days = (int) CarbonImmutable::parse($investment->openedOn)->diffInDays($today);
            $interest = $this->calculator->interesCancelacion($investment->principal, $investment->annualRate, $days);
            $this->cerrar($investment, 'cancelled', $interest, $actorId, 'investment_cancel');

            return $this->investments->porId($investmentId);
        });
    }

    private function cerrar(Inversion $investment, string $status, string $interest, int $actorId, string $kind): void
    {
        $key = 'investment-close:'.$investment->id;
        $payout = bcadd($investment->principal, $interest, 2);
        $transactionId = $this->mover((int) config('inversiones.account_id'), $investment->sourceAccountId, $payout, $investment->currency, $actorId, $kind, null);
        $this->investments->cerrar($investment->id, $status, $interest, $transactionId);
        $this->idempotency->guardar($key, hash('sha256', implode('|', [$key, $status, $payout])), $transactionId);
    }

    /**
     * Balanced two-line ledger movement; accounts are locked in id order. When $ownerId is set the
     * source must be that customer's non-internal account and the destination the internal account.
     */
    private function mover(int $fromId, int $toId, string $amount, string $currency, int $actorId, string $kind, ?int $ownerId): int
    {
        $internalId = (int) config('inversiones.account_id');
        $byId = [];
        foreach ($this->accounts->porIdsBloqueadas([$fromId, $toId]) as $account) {
            $byId[$account->id()] = $account;
        }
        $from = $byId[$fromId] ?? null;
        $to = $byId[$toId] ?? null;
        $customerAccount = $fromId === $internalId ? $to : $from;
        $internal = $fromId === $internalId ? $from : $to;
        if ($from === null || $to === null || $fromId === $toId || $internal === null || ! $internal->esInterna()
            || $customerAccount === null || $customerAccount->esInterna()
            || ($ownerId !== null && $customerAccount->customerId() !== $ownerId)
            || $from->moneda()->codigo() !== $currency || $to->moneda()->codigo() !== $currency
            || ! $from->estado()->permiteEscritura() || ! $to->estado()->permiteEscritura()
            || bccomp($from->saldo(), $amount, 2) < 0) {
            throw new \RuntimeException('Cuenta no elegible o con fondos insuficientes.');
        }
        $from->aplicarSaldo('-'.$amount);
        $to->aplicarSaldo($amount);
        $this->accounts->guardar($from);
        $this->accounts->guardar($to);
        $transactionId = $this->operations->crear([
            'kind' => $kind, 'currency' => $currency, 'actor_id' => $actorId,
            'source_account_id' => $fromId, 'destination_account_id' => $toId,
        ]);
        $this->ledger->guardarDosLineas($transactionId, [
            ['account_id' => $fromId, 'amount' => '-'.$amount, 'currency' => $currency, 'actor_id' => $actorId],
            ['account_id' => $toId, 'amount' => $amount, 'currency' => $currency, 'actor_id' => $actorId],
        ]);

        return $transactionId;
    }
}
