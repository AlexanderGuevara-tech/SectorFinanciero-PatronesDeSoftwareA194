<?php

namespace App\Application\Fraud;

/**
 * Read-only view of past activity the fraud rules use as signals.
 */
interface HistorialFraude
{
    public function transferenciasRecientes(int $cuentaOrigenId, int $minutos): int;

    public function montoPromedioSalidas(int $cuentaOrigenId, string $moneda): ?string;

    public function cantidadSalidas(int $cuentaOrigenId, string $moneda): int;

    public function destinoConocido(int $cuentaOrigenId, int $cuentaDestinoId): bool;

    public function antiguedadCuentaDias(int $cuentaId): int;
}
