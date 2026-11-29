<?php

namespace App\Application\Compliance\Aml;

use DateTimeImmutable;

final class PeriodoAml
{
    /** @return array{0: DateTimeImmutable, 1: DateTimeImmutable} Ventana de N días calendario que termina en $fin (inclusive). */
    public static function ventana(DateTimeImmutable $fin, int $dias): array
    {
        $hasta = $fin->setTime(23, 59, 59);
        $desde = $fin->setTime(0, 0, 0)->modify('-'.max(0, $dias - 1).' days');

        return [$desde, $hasta];
    }
}
