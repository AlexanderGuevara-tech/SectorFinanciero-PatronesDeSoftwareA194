<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Loan\Cuota;
use App\Domain\Loan\RepositorioCuotas;
use Illuminate\Support\Facades\DB;

final class RepositorioCuotasEloquent implements RepositorioCuotas
{
    public function crearCronograma(int $loanId, array $filas): void
    {
        DB::table('loan_installments')->insert(array_map(fn (array $fila): array => [
            ...$fila, 'loan_id' => $loanId, 'status' => 'pending',
            'created_at' => now(), 'updated_at' => now(),
        ], $filas));
    }

    public function porPrestamo(int $loanId): array
    {
        return $this->hidratar(DB::table('loan_installments')->where('loan_id', $loanId)->orderBy('number')->get()->all());
    }

    public function porPrestamoBloqueadas(int $loanId): array
    {
        return $this->hidratar(DB::table('loan_installments')->where('loan_id', $loanId)->orderBy('number')->lockForUpdate()->get()->all());
    }

    public function guardar(Cuota $cuota): void
    {
        DB::table('loan_installments')->where('id', $cuota->id)->update([
            'late_interest' => $cuota->lateInterest, 'principal_paid' => $cuota->principalPaid,
            'interest_paid' => $cuota->interestPaid, 'late_interest_paid' => $cuota->lateInterestPaid,
            'status' => $cuota->status, 'updated_at' => now(),
        ]);
    }

    public function prestamosConCuotasVencidasOEnMora(string $today): array
    {
        return DB::table('loan_installments')
            ->where(fn ($query) => $query->where('status', 'overdue')->orWhere(fn ($q) => $q->where('status', 'pending')->where('due_date', '<', $today)))
            ->distinct()->orderBy('loan_id')->pluck('loan_id')->map(fn ($id): int => (int) $id)->all();
    }

    /** @return list<Cuota> */
    private function hidratar(array $registros): array
    {
        return array_map(fn (object $r): Cuota => new Cuota(
            (int) $r->id, (int) $r->loan_id, (int) $r->number, substr((string) $r->due_date, 0, 10),
            bcadd((string) $r->principal, '0', 2), bcadd((string) $r->interest, '0', 2),
            bcadd((string) $r->late_interest, '0', 2), bcadd((string) $r->principal_paid, '0', 2),
            bcadd((string) $r->interest_paid, '0', 2), bcadd((string) $r->late_interest_paid, '0', 2), $r->status,
        ), $registros);
    }
}
