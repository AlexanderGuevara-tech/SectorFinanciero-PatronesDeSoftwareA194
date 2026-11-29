<?php

namespace App\Application\Compliance\Aml;

use DateTimeImmutable;

final readonly class HallazgoAml
{
    /** @param array<string, mixed> $detalles */
    public function __construct(
        public string $codigo,
        public string $descripcion,
        public string $monto,
        public string $moneda,
        public DateTimeImmutable $desde,
        public DateTimeImmutable $hasta,
        public array $detalles = [],
    ) {}
}
