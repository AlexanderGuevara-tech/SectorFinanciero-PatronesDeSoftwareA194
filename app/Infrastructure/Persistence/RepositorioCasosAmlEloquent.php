<?php

namespace App\Infrastructure\Persistence;

use App\Application\Compliance\Aml\HallazgoAml;
use App\Application\Compliance\Aml\RepositorioCasosAml;
use Illuminate\Support\Facades\DB;

final class RepositorioCasosAmlEloquent implements RepositorioCasosAml
{
    /**
     * No crea el caso si ya existe uno abierto del mismo cliente, regla y moneda cuyo período se solapa con el nuevo
     * (la ventana se desliza a diario). La fila del cliente se bloquea para serializar ejecuciones concurrentes; el
     * índice único (cliente, regla, moneda, período) sigue protegiendo el período exacto.
     */
    public function registrarSiNoExiste(int $customerId, HallazgoAml $hallazgo): bool
    {
        $desde = $hallazgo->desde->format('Y-m-d');
        $hasta = $hallazgo->hasta->format('Y-m-d');

        return DB::transaction(function () use ($customerId, $hallazgo, $desde, $hasta): bool {
            DB::table('customers')->where('id', $customerId)->lockForUpdate()->first(['id']);

            $abiertoSolapado = DB::table('aml_cases')
                ->where('customer_id', $customerId)
                ->where('rule_code', $hallazgo->codigo)
                ->where('currency', $hallazgo->moneda)
                ->where('status', 'open')
                ->whereDate('period_start', '<=', $hasta)
                ->whereDate('period_end', '>=', $desde)
                ->lockForUpdate()
                ->exists();

            if ($abiertoSolapado) {
                return false;
            }

            return DB::table('aml_cases')->insertOrIgnore([
                'customer_id' => $customerId,
                'rule_code' => $hallazgo->codigo,
                'description' => mb_substr($hallazgo->descripcion, 0, 500),
                'amount' => $hallazgo->monto,
                'currency' => $hallazgo->moneda,
                'period_start' => $desde,
                'period_end' => $hasta,
                'status' => 'open',
                'details' => json_encode($hallazgo->detalles, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]) === 1;
        });
    }
}
