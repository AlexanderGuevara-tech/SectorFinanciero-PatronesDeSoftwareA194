<?php

namespace App\Application\Account;

readonly class DepositarEfectivoDTO
{
    public function __construct(
        public int $actorId,
        public int $destinationAccountId,
        public string $currency,
        public string $amount,
        public string $receiptNumber,
        public string $requestKey,
    ) {}

    public function fingerprint(int $sourceAccountId): string
    {
        return hash('sha256', implode('|', [
            'cash_deposit', $this->actorId, $sourceAccountId, $this->destinationAccountId,
            $this->currency, $this->amount, $this->receiptNumber,
        ]));
    }
}
