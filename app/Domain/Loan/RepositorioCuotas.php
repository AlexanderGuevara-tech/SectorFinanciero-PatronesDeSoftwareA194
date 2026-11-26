<?php

namespace App\Domain\Loan;

interface RepositorioCuotas
{
    /** @param list<array{number: int, due_date: string, principal: string, interest: string}> $filas */
    public function crearCronograma(int $loanId, array $filas): void;

    /** @return list<Cuota> */
    public function porPrestamo(int $loanId): array;

    /** @return list<Cuota> */
    public function porPrestamoBloqueadas(int $loanId): array;

    public function guardar(Cuota $cuota): void;

    /** @return list<int> */
    public function prestamosConCuotasVencidasOEnMora(string $today): array;
}
