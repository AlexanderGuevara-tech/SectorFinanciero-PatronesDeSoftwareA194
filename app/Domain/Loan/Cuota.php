<?php

namespace App\Domain\Loan;

/**
 * One installment of a loan schedule; amounts are 2-decimal strings.
 */
final class Cuota
{
    public function __construct(
        public readonly int $id,
        public readonly int $loanId,
        public readonly int $number,
        public readonly string $dueDate,
        public readonly string $principal,
        public readonly string $interest,
        public string $lateInterest,
        public string $principalPaid,
        public string $interestPaid,
        public string $lateInterestPaid,
        public string $status,
    ) {}

    public function pendiente(): string
    {
        return bcadd(bcadd(bcsub($this->lateInterest, $this->lateInterestPaid, 2), bcsub($this->interest, $this->interestPaid, 2), 2), bcsub($this->principal, $this->principalPaid, 2), 2);
    }

    /** Unpaid principal + interest, the base for late interest. */
    public function capitalEInteresPendientes(): string
    {
        return bcadd(bcsub($this->interest, $this->interestPaid, 2), bcsub($this->principal, $this->principalPaid, 2), 2);
    }

    /** Applies a payment in the order late interest, interest, principal; returns the remainder. */
    public function aplicarPago(string $monto): string
    {
        foreach ([['lateInterest', 'lateInterestPaid'], ['interest', 'interestPaid'], ['principal', 'principalPaid']] as [$debido, $pagado]) {
            $aplicado = $this->minimo($monto, bcsub($this->{$debido}, $this->{$pagado}, 2));
            $this->{$pagado} = bcadd($this->{$pagado}, $aplicado, 2);
            $monto = bcsub($monto, $aplicado, 2);
        }
        if (bccomp($this->pendiente(), '0', 2) === 0) {
            $this->status = 'paid';
        }

        return $monto;
    }

    private function minimo(string $a, string $b): string
    {
        return bccomp($a, $b, 2) <= 0 ? $a : $b;
    }
}
