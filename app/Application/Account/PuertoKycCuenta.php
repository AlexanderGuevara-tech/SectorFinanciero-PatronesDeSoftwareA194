<?php

namespace App\Application\Account;

interface PuertoKycCuenta
{
    /**
     * True when the account has no owner customer (internal) or its owner is KYC verified.
     */
    public function titularVerificado(int $accountId): bool;
}
