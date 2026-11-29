<?php

namespace App\Infrastructure\Persistence;

use App\Application\Fraud\HistorialFraude;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class HistorialFraudeEloquent implements HistorialFraude
{
    public function transferenciasRecientes(int $cuentaOrigenId, int $minutos): int
    {
        return DB::table('transactions')
            ->where('kind', 'transfer')
            ->where('source_account_id', $cuentaOrigenId)
            ->where('created_at', '>=', now()->subMinutes($minutos))
            ->count();
    }

    public function montoPromedioSalidas(int $cuentaOrigenId, string $moneda): ?string
    {
        $promedio = $this->salidas($cuentaOrigenId, $moneda)->avg('ledger_lines.amount');

        return $promedio === null ? null : bcmul((string) $promedio, '-1', 2);
    }

    public function cantidadSalidas(int $cuentaOrigenId, string $moneda): int
    {
        return $this->salidas($cuentaOrigenId, $moneda)->count();
    }

    public function destinoConocido(int $cuentaOrigenId, int $cuentaDestinoId): bool
    {
        return DB::table('transactions')
            ->where('kind', 'transfer')
            ->where('source_account_id', $cuentaOrigenId)
            ->where('destination_account_id', $cuentaDestinoId)
            ->exists();
    }

    public function antiguedadCuentaDias(int $cuentaId): int
    {
        $creada = DB::table('accounts')->where('id', $cuentaId)->value('created_at');

        return $creada === null ? 0 : (int) floor(now()->diffInDays($creada, true));
    }

    private function salidas(int $cuentaOrigenId, string $moneda): Builder
    {
        return DB::table('ledger_lines')
            ->join('transactions', 'transactions.id', '=', 'ledger_lines.transaction_id')
            ->where('transactions.kind', 'transfer')
            ->where('ledger_lines.account_id', $cuentaOrigenId)
            ->where('ledger_lines.currency', $moneda)
            ->where('ledger_lines.amount', '<', 0);
    }
}
