<?php

namespace App\Infrastructure\Persistence;

use App\Application\Account\TransferirFondosDTO;
use App\Application\Fraud\EvaluacionFraude;
use App\Application\Fraud\HallazgoFraude;
use App\Application\Fraud\RepositorioAlertasFraude;
use Illuminate\Support\Facades\DB;

final class RepositorioAlertasFraudeEloquent implements RepositorioAlertasFraude
{
    public function existeParaSolicitud(string $requestKey): bool
    {
        return DB::table('fraud_alerts')->where('request_key', $requestKey)->exists();
    }

    public function registrar(TransferirFondosDTO $command, EvaluacionFraude $evaluacion): int
    {
        return (int) DB::table('fraud_alerts')->insertGetId([
            'actor_id' => $command->actorId,
            'source_account_id' => $command->sourceAccountId,
            'destination_account_id' => $command->destinationAccountId,
            'currency' => $command->currency,
            'amount' => $command->amount,
            'request_key' => $command->requestKey,
            'score' => $evaluacion->puntaje,
            'decision' => $evaluacion->decision->value,
            'findings' => json_encode(array_map(fn (HallazgoFraude $hallazgo): array => $hallazgo->aArreglo(), $evaluacion->hallazgos), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
