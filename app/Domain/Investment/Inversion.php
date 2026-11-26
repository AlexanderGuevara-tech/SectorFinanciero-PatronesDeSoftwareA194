<?php

namespace App\Domain\Investment;

final readonly class Inversion
{
    public function __construct(
        public int $id,
        public int $customerId,
        public int $sourceAccountId,
        public int $openedBy,
        public string $currency,
        public string $principal,
        public string $annualRate,
        public int $termDays,
        public string $openedOn,
        public string $maturityDate,
        public string $expectedInterest,
        public ?string $paidInterest,
        public string $status,
        public int $openTransactionId,
        public ?int $closeTransactionId,
    ) {}
}
