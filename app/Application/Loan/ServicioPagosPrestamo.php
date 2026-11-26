<?php

namespace App\Application\Loan;

use App\Application\Account\RepositorioIdempotencia;
use App\Application\Account\RepositorioLedger;
use App\Application\Account\RepositorioOperaciones;
use App\Application\Account\UnidadDeTrabajo;
use App\Domain\Account\RepositorioCuentas;
use App\Domain\Loan\CalculadoraAmortizacionFrancesa;
use App\Domain\Loan\Cuota;
use App\Domain\Loan\Prestamo;
use App\Domain\Loan\RepositorioCuotas;
use App\Domain\Loan\RepositorioPrestamos;
use Carbon\CarbonImmutable;

/**
 * Loan repayments against the ledger and daily late-interest accrual.
 */
final class ServicioPagosPrestamo
{
    public function __construct(
        private RepositorioPrestamos $loans,
        private RepositorioCuotas $installments,
        private RepositorioCuentas $accounts,
        private UnidadDeTrabajo $unit,
        private RepositorioOperaciones $operations,
        private RepositorioLedger $ledger,
        private RepositorioIdempotencia $idempotency,
        private CalculadoraAmortizacionFrancesa $calculator,
    ) {}

    public function pagar(int $loanId, int $actorId, int $customerId, int $sourceAccountId, string $amount, string $requestKey): Prestamo
    {
        if (! preg_match('/^\d{1,16}\.\d{2}$/', $amount) || bccomp($amount, '0.00', 2) <= 0
            || $requestKey === '' || strlen($requestKey) > 150) {
            throw new \InvalidArgumentException('A positive amount and valid payment key are required.');
        }

        return $this->unit->ejecutar(function () use ($loanId, $actorId, $customerId, $sourceAccountId, $amount, $requestKey): Prestamo {
            $loan = $this->loans->porIdBloqueado($loanId);
            if ($loan === null || $loan->borrowerId !== $customerId) {
                throw new \RuntimeException('Only the borrower can pay this loan.');
            }
            $key = 'loan-payment:'.$requestKey;
            $fingerprint = hash('sha256', implode('|', [$key, $loanId, $sourceAccountId, $amount, $actorId]));
            $existing = $this->idempotency->buscar($key);
            if ($existing !== null) {
                if ($existing['payload_fingerprint'] !== $fingerprint) {
                    throw new \RuntimeException('Payment idempotency conflict.');
                }

                return $loan;
            }
            if (! in_array($loan->status, ['disbursed', 'overdue'], true)) {
                throw new \RuntimeException('Loan does not accept payments.');
            }
            $fundingId = (int) config('loans.funding_account_id');
            $cuotas = $this->installments->porPrestamoBloqueadas($loanId);
            $outstanding = array_reduce($cuotas, fn (string $sum, Cuota $c): string => bcadd($sum, $c->pendiente(), 2), '0.00');
            if (bccomp($amount, $outstanding, 2) > 0) {
                throw new \RuntimeException('Payment exceeds the outstanding balance.');
            }
            $byId = [];
            foreach ($this->accounts->porIdsBloqueadas([$sourceAccountId, $fundingId]) as $account) {
                $byId[$account->id()] = $account;
            }
            $source = $byId[$sourceAccountId] ?? null;
            $funding = $byId[$fundingId] ?? null;
            $currency = $loan->producto->currency;
            if ($source === null || $funding === null || $sourceAccountId === $fundingId || $source->esInterna()
                || $source->customerId() !== $loan->borrowerId || ! $funding->esInterna()
                || $source->moneda()->codigo() !== $currency || $funding->moneda()->codigo() !== $currency
                || ! $source->estado()->permiteEscritura() || ! $funding->estado()->permiteEscritura()
                || bccomp($source->saldo(), $amount, 2) < 0) {
                throw new \RuntimeException('Source account is ineligible or has insufficient funds.');
            }
            $source->aplicarSaldo('-'.$amount);
            $funding->aplicarSaldo($amount);
            $this->accounts->guardar($source);
            $this->accounts->guardar($funding);
            $transactionId = $this->operations->crear([
                'kind' => 'loan_payment', 'currency' => $currency, 'actor_id' => $actorId,
                'source_account_id' => $sourceAccountId, 'destination_account_id' => $fundingId,
            ]);
            $this->ledger->guardarDosLineas($transactionId, [
                ['account_id' => $sourceAccountId, 'amount' => '-'.$amount, 'currency' => $currency, 'actor_id' => $actorId],
                ['account_id' => $fundingId, 'amount' => $amount, 'currency' => $currency, 'actor_id' => $actorId],
            ]);
            $remaining = $amount;
            foreach ($cuotas as $cuota) {
                if ($cuota->status === 'paid' || bccomp($remaining, '0', 2) === 0) {
                    continue;
                }
                $remaining = $cuota->aplicarPago($remaining);
                $this->installments->guardar($cuota);
            }
            $this->idempotency->guardar($key, $fingerprint, $transactionId);
            $this->actualizarEstadoPrestamo($loan, $cuotas);

            return $this->loans->porIdBloqueado($loanId);
        });
    }

    /** @return int number of loans evaluated */
    public function marcarVencidos(?CarbonImmutable $today = null): int
    {
        $today = ($today ?? CarbonImmutable::now())->startOfDay();
        $loanIds = $this->installments->prestamosConCuotasVencidasOEnMora($today->toDateString());
        foreach ($loanIds as $loanId) {
            $this->unit->ejecutar(function () use ($loanId, $today): void {
                $loan = $this->loans->porIdBloqueado($loanId);
                if ($loan === null || ! in_array($loan->status, ['disbursed', 'overdue'], true)) {
                    return;
                }
                $cuotas = $this->installments->porPrestamoBloqueadas($loanId);
                foreach ($cuotas as $cuota) {
                    $due = CarbonImmutable::parse($cuota->dueDate)->startOfDay();
                    if ($cuota->status === 'paid' || $due->greaterThanOrEqualTo($today)) {
                        continue;
                    }
                    $accrued = $this->calculator->interesMoratorio($cuota->capitalEInteresPendientes(), $loan->producto->annualRate, (int) $due->diffInDays($today));
                    // Recomputed from the due date each run so daily re-execution never double-accrues.
                    if (bccomp($accrued, $cuota->lateInterest, 2) > 0) {
                        $cuota->lateInterest = $accrued;
                    }
                    $cuota->status = 'overdue';
                    $this->installments->guardar($cuota);
                }
                $this->actualizarEstadoPrestamo($loan, $cuotas);
            });
        }

        return count($loanIds);
    }

    /** @param list<Cuota> $cuotas */
    private function actualizarEstadoPrestamo(Prestamo $loan, array $cuotas): void
    {
        $statuses = array_map(fn (Cuota $c): string => $c->status, $cuotas);
        $status = match (true) {
            $statuses !== [] && array_unique($statuses) === ['paid'] => 'paid',
            in_array('overdue', $statuses, true) => 'overdue',
            default => 'disbursed',
        };
        if ($status !== $loan->status) {
            $this->loans->actualizarEstado($loan->id, $status, $loan->approvedBy, $loan->transactionId);
        }
    }
}
