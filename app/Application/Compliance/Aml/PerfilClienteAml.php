<?php

namespace App\Application\Compliance\Aml;

final readonly class PerfilClienteAml
{
    public function __construct(
        public int $customerId,
        public string $nivelRiesgo,
        public ?string $ingresoMensual,
        public string $monedaIngreso,
    ) {}
}
