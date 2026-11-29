<?php

namespace App\Application\Account;

use App\Infrastructure\Persistence\RepositorioCuentasEloquent;

final class DepositarEfectivo
{
    public function __construct(
        private UnidadDeTrabajo $unit,
        private RepositorioCuentasEloquent $accounts,
        private RepositorioOperaciones $operations,
        private RepositorioLedger $ledger,
        private RepositorioIdempotencia $idempotency,
        private PuertoKycCuenta $kyc,
    ) {}

    public function ejecutar(DepositarEfectivoDTO $command): ResultadoOperacion
    {
        return $this->unit->ejecutar(function () use ($command): ResultadoOperacion {
            $configuredFundingAccountId = config('loans.funding_account_id');
            if (is_int($configuredFundingAccountId) && $configuredFundingAccountId > 0) {
                $sourceAccountId = $configuredFundingAccountId;
            } elseif (
                is_string($configuredFundingAccountId)
                && preg_match('/^[1-9][0-9]*$/D', $configuredFundingAccountId) === 1
                && filter_var($configuredFundingAccountId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false
            ) {
                $sourceAccountId = (int) $configuredFundingAccountId;
            } else {
                return ResultadoOperacion::rejected(TipoFalloOperacion::InvalidFundingAccount);
            }

            $fingerprint = $command->fingerprint($sourceAccountId);
            $existing = $this->idempotency->buscar($command->requestKey);
            if ($existing !== null) {
                return $existing['payload_fingerprint'] === $fingerprint
                    ? ResultadoOperacion::committed($existing['transaction_id'])
                    : ResultadoOperacion::rejected(TipoFalloOperacion::IdempotencyConflict);
            }

            if (! $this->kyc->titularVerificado($command->destinationAccountId)) {
                return ResultadoOperacion::rejected(TipoFalloOperacion::KycRejected);
            }

            $failure = $this->accounts->debitarYAbonarEfectivo(
                $sourceAccountId,
                $command->destinationAccountId,
                $command->amount,
                $command->currency,
            );
            if ($failure !== null) {
                return ResultadoOperacion::rejected($failure);
            }

            $transactionId = $this->operations->crear([
                'kind' => 'cash_deposit',
                'currency' => $command->currency,
                'actor_id' => $command->actorId,
                'source_account_id' => $sourceAccountId,
                'destination_account_id' => $command->destinationAccountId,
                'receipt_number' => $command->receiptNumber,
            ]);
            $this->ledger->guardarDosLineas($transactionId, [
                ['account_id' => $sourceAccountId, 'amount' => '-'.$command->amount, 'currency' => $command->currency, 'actor_id' => $command->actorId],
                ['account_id' => $command->destinationAccountId, 'amount' => $command->amount, 'currency' => $command->currency, 'actor_id' => $command->actorId],
            ]);
            $this->idempotency->guardar($command->requestKey, $fingerprint, $transactionId);

            return ResultadoOperacion::committed($transactionId);
        });
    }
}
