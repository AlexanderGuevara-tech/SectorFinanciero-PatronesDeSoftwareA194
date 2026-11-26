<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Investment\Inversion;
use App\Domain\Investment\RepositorioInversiones;
use Illuminate\Support\Facades\DB;

final class RepositorioInversionesEloquent implements RepositorioInversiones
{
    public function crear(array $datos): int
    {
        return (int) DB::table('investments')->insertGetId([
            ...$datos, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function porId(int $id): ?Inversion
    {
        return $this->hidratar(DB::table('investments')->where('id', $id)->first());
    }

    public function porIdBloqueada(int $id): ?Inversion
    {
        return $this->hidratar(DB::table('investments')->where('id', $id)->lockForUpdate()->first());
    }

    public function porClaveSolicitud(string $requestKey): ?Inversion
    {
        return $this->hidratar(DB::table('investments')->where('request_key', $requestKey)->first());
    }

    public function listarPorCliente(int $customerId): array
    {
        return DB::table('investments')->where('customer_id', $customerId)->orderByDesc('id')->get()
            ->map(fn (object $r): Inversion => $this->hidratar($r))->all();
    }

    public function activasVencidas(string $today): array
    {
        return DB::table('investments')->where('status', 'active')->where('maturity_date', '<=', $today)
            ->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    public function cerrar(int $id, string $status, string $paidInterest, int $transactionId): void
    {
        DB::table('investments')->where('id', $id)->update([
            'status' => $status, 'paid_interest' => $paidInterest, 'close_transaction_id' => $transactionId, 'updated_at' => now(),
        ]);
    }

    private function hidratar(?object $r): ?Inversion
    {
        return $r === null ? null : new Inversion(
            (int) $r->id, (int) $r->customer_id, (int) $r->source_account_id, (int) $r->opened_by, $r->currency,
            bcadd((string) $r->principal, '0', 2), bcadd((string) $r->annual_rate, '0', 4), (int) $r->term_days,
            substr((string) $r->opened_on, 0, 10), substr((string) $r->maturity_date, 0, 10),
            bcadd((string) $r->expected_interest, '0', 2),
            $r->paid_interest === null ? null : bcadd((string) $r->paid_interest, '0', 2),
            $r->status, (int) $r->open_transaction_id,
            $r->close_transaction_id === null ? null : (int) $r->close_transaction_id,
        );
    }
}
