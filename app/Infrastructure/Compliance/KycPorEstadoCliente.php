<?php

namespace App\Infrastructure\Compliance;

use App\Application\Account\PuertoKycCuenta;
use App\Application\Account\PuertoKycTransferencia;
use App\Application\Account\TransferirFondosDTO;
use App\Domain\Customer\EstadoKyc;
use Illuminate\Support\Facades\DB;

/**
 * Checks the KYC status of the owner customer of each account. Accounts without customer (internal) are exempt;
 * unknown accounts are left for the account checks to reject.
 */
final class KycPorEstadoCliente implements PuertoKycCuenta, PuertoKycTransferencia
{
    public function aprobado(TransferirFondosDTO $command): bool
    {
        return $this->verificados([$command->sourceAccountId, $command->destinationAccountId]);
    }

    public function titularVerificado(int $accountId): bool
    {
        return $this->verificados([$accountId]);
    }

    /** @param list<int> $accountIds */
    private function verificados(array $accountIds): bool
    {
        return ! DB::table('accounts')
            ->join('customers', 'customers.id', '=', 'accounts.customer_id')
            ->whereIn('accounts.id', $accountIds)
            ->where('customers.kyc_status', '!=', EstadoKyc::Verified->value)
            ->exists();
    }
}
