<?php

namespace App\Infrastructure\Persistence;

use App\Application\Compliance\Aml\HallazgoAml;
use App\Application\Compliance\Aml\RepositorioCasosAml;
use Illuminate\Support\Facades\DB;

final class RepositorioCasosAmlEloquent implements RepositorioCasosAml
{
    /** El índice único (cliente, regla, moneda, período) impide duplicados aun con ejecuciones concurrentes. */
    public function registrarSiNoExiste(int $customerId, HallazgoAml $hallazgo): bool
    {
        return DB::table('aml_cases')->insertOrIgnore([
            'customer_id' => $customerId,
            'rule_code' => $hallazgo->codigo,
            'description' => mb_substr($hallazgo->descripcion, 0, 500),
            'amount' => $hallazgo->monto,
            'currency' => $hallazgo->moneda,
            'period_start' => $hallazgo->desde->format('Y-m-d'),
            'period_end' => $hallazgo->hasta->format('Y-m-d'),
            'status' => 'open',
            'details' => json_encode($hallazgo->detalles, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]) === 1;
    }
}
